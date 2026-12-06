<?php
declare(strict_types=1);
/* Общие хелперы: CSRF, транзитная загрузка файлов, ЧПУ-слаг, аудит. */

final class Site
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
        return $_SESSION['csrf'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::csrfToken()) . '">';
    }

    public static function checkCsrf(): void
    {
        self::startSession();
        $t = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($t === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $t)) {
            http_response_code(419);
            exit('CSRF-проверка не пройдена. Обновите страницу.');
        }
    }

    public static function slug(string $s): string
    {
        $map = ['а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
                'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
                'х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'];
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = strtr($s, $map);
        $s = preg_replace('~[^a-z0-9]+~', '-', $s) ?? '';
        return trim($s, '-') ?: 'page';
    }

    /** Загрузка файла в public/uploads с проверками. Возвращает [filename, mime, size, kind] или ошибку. */
    public static function saveUpload(array $file, int $maxMb = 25): array
    {
        if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) return [null, 'Файл не загружен (код ' . (int)($file['error'] ?? -1) . ').'];
        if ((int)$file['size'] > $maxMb * 1024 * 1024) return [null, "Файл больше {$maxMb} МБ."];

        $orig = (string)basename(str_replace('\\', '/', (string)$file['name']));
        $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $mimeMime = function_exists('mime_content_type') ? (string)@mime_content_type($file['tmp_name']) : '';
        if (!function_exists('mime_content_type') && class_exists('FINfo')) {
            $fi = new FINfo(FILEINFO_MIME_TYPE);
            $mimeMime = (string)$fi->file($file['tmp_name']);
        }

        $imageExts = ['jpg','jpeg','png','gif','webp','svg','avif'];
        $docExts   = ['pdf','doc','docx','xls','xlsx','ppt','pptx','rtf','odt','ods','txt','zip','rar','7z'];
        if (in_array($ext, $imageExts, true)) {
            $kind = 'image';
            if ($ext !== 'svg' && @getimagesize($file['tmp_name']) === false) return [null, 'Это не изображение.'];
            if ($ext === 'svg') {
                $body = (string)file_get_contents($file['tmp_name']);
                if (preg_match('~<script|onload\s*=|javascript:~i', $body)) return [null, 'SVG со скриптами запрещён.'];
            }
        } elseif (in_array($ext, $docExts, true)) {
            $kind = 'doc';
        } else {
            return [null, 'Недопустимый тип файла: .' . $ext];
        }

        $dir = dirname(__DIR__) . '/public/uploads';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = date('Ymd-His') . '-' . self::slug(pathinfo($orig, PATHINFO_FILENAME)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) return [null, 'Не удалось сохранить файл на сервере.'];
        @chmod($dest, 0644);
        return [[ 'filename' => $name, 'orig' => $orig, 'mime' => $mimeMime ?: 'application/octet-stream',
                  'size' => (int)$file['size'], 'kind' => $kind ], null];
    }

    /** Журнал изменений в var/logs/changes.log */
    public static function audit(int $userId, string $action): void
    {
        $dir = dirname(__DIR__) . '/var/logs';
        if (!is_dir($dir)) @mkdir($dir, 0770, true);
        @file_put_contents($dir . '/changes.log',
            date('c') . " user=$userId $action\n", FILE_APPEND | LOCK_EX);
    }

    /* ---------- простой кэш страниц для публичной части ---------- */
    public static function cacheFile(string $key): string
    {
        return dirname(__DIR__) . '/var/cache/page-' . sha1($key) . '.html';
    }

    public static function cacheGet(string $key, int $ttl = 300): ?string
    {
        $f = self::cacheFile($key);
        if ($ttl > 0 && is_file($f) && filemtime($f) + $ttl > time()) return (string)file_get_contents($f);
        return null;
    }

    public static function cachePut(string $key, string $html): void
    {
        $dir = dirname(__DIR__) . '/var/cache';
        if (!is_dir($dir)) @mkdir($dir, 0770, true);
        @file_put_contents(self::cacheFile($key), $html, LOCK_EX);
    }

    public static function cacheClear(): int
    {
        $n = 0;
        foreach (glob(dirname(__DIR__) . '/var/cache/*.html') ?: [] as $f) { @unlink($f); $n++; }
        return $n;
    }
}

/** Фильтр строк таблицы в админке. */
function adminFilterJs(): string
{
    return '<script>function filterRows(inp){const q=inp.value.toLowerCase();'
        .'inp.closest(".row")?.parentElement?.querySelectorAll("#ftable tr:not(:first-child)").forEach(tr=>{'
        .'tr.style.display=tr.textContent.toLowerCase().includes(q)?"":"none"})}</script>';
}
