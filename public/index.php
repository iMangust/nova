<?php
declare(strict_types=1);
/* Единая точка входа сайта «Студия НОВА». */

$ROOT = dirname(__DIR__);

/* Автозагрузчик: любой класс App\... или «голое» имя X ищет src/X.php.
   Защита от «Class not found», если на сервере не все файлы require-ованы вручную. */
spl_autoload_register(static function (string $class) use ($ROOT): void {
    $name = substr(strrchr('\\' . $class, '\\'), 1);
    if ($name !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
        $f = $ROOT . '/src/' . $name . '.php';
        if (is_file($f)) require_once $f;
    }
});

require_once $ROOT . '/src/Db.php';
require_once $ROOT . '/src/Content.php';

$CFG     = require $ROOT . '/src/config.php';   /* базовые значения по умолчанию */
$DATA    = Content::get();                      /* контент из MySQL (или резервная копия) */
if (!empty($DATA['cfg']) && is_array($DATA['cfg'])) {
    $CFG = array_replace_recursive($CFG, $DATA['cfg']);
}
unset($DATA['cfg']);
require $ROOT . '/src/render.php';

date_default_timezone_set((string)($CFG['tz'] ?? 'Asia/Kamchatka'));
error_reporting(E_ALL);
ini_set('display_errors', !empty($CFG['debug']) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $ROOT . '/var/logs/php.log');
foreach (['logs', 'leads', 'rl', 'cache'] as $dir) {
    if (!is_dir($ROOT . '/var/' . $dir)) @mkdir($ROOT . '/var/' . $dir, 0770, true);
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
if (!empty($CFG['debug'])) header('Cache-Control: no-store');

$path   = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path   = '/' . trim($path, '/');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

$oldUrls = [
    '/internet'                 => '/internet/tarify/mkd',
    '/internet/tarify'          => '/internet/tarify/mkd',
    '/internet/chastnyy-sektor' => '/internet/tarify/chastnyy-sektor',
    '/internet/yurlicam'        => '/internet/tarify/yurlicam',
    '/internet/real-ip'         => '/internet/tarify/mkd',
    '/real-ip'                  => '/internet/tarify/mkd',
    '/oplata'                   => '/abonentam/oplata',
    '/karta-seti'               => '/internet/pokrytie',
    '/digital-tv'               => '/tv/iptv',
    '/iptv'                     => '/tv/iptv',
    '/tv/kanaly'                => '/tv/kabelnoe',
    '/tv/teleprogramma'         => '/tv',
    '/tv/cable'                 => '/tv/kabelnoe',
    '/televidenie'              => '/tv',
    '/vakansii'                 => '/company/vakansii',
    '/job'                      => '/company/vakansii',
    '/company/licenzii'         => '/company',
];
if (isset($oldUrls[$path])) { header('Location: ' . $oldUrls[$path], true, 301); exit; }

/* ---------------------------- заявка на подключение --------------------- */
$GLOBALS['form'] = ['in' => [], 'err' => []];
$page = null;

if ($method === 'POST' && $path === '/zayavka') {
    $in = [];
    foreach ($_POST as $k => $v) { $in[(string)$k] = is_string($v) ? trim($v) : ''; }

    $err   = [];
    $name  = (string)($in['name'] ?? '');
    $phone = preg_replace('/\D+/', '', (string)($in['phone'] ?? '')) ?? '';
    $addr  = (string)($in['addr'] ?? '');
    $ip    = (string)($_SERVER['REMOTE_ADDR'] ?? '0');
    /* антибот: honeypot-поле + возраст формы; окно всего 1 сек — живые люди не попадают */
    $bot   = (($in['website'] ?? '') !== '') || (time() - (int)($in['ts'] ?? 0) < 1);

    if (!preg_match('/^.{2,80}$/us', $name))           $err['name']    = 'Укажите имя (2–80 символов)';
    if (strlen($phone) < 10 || strlen($phone) > 15)    $err['phone']   = 'Телефон: от 10 до 15 цифр';
    if (!preg_match('/^.{3,200}$/us', $addr))          $err['addr']    = 'Укажите населённый пункт, улицу и дом';
    if (empty($in['consent']))                         $err['consent'] = 'Отметьте согласие на обработку данных';
    if (strlen((string)($in['comment'] ?? '')) > 1000) $err['comment'] = 'Комментарий слишком длинный';

    if (!$err && !$bot) {
        $rlFile = $ROOT . '/var/rl/' . sha1('lead' . $ip) . '.json';
        $rl = @json_decode((string)@file_get_contents($rlFile), true) ?: ['n' => 0, 't' => time()];
        if (time() - (int)$rl['t'] > 3600) $rl = ['n' => 0, 't' => time()];
        $rl['n']++;
        @file_put_contents($rlFile, json_encode($rl), LOCK_EX);
        if ($rl['n'] > 10) $err['form'] = 'Слишком много заявок с этого адреса. Позвоните нам: ' . $CFG['phones'][1]['label'];
    }

    if (!$err && !$bot) {
        $rec = [
            'ts' => date('c'), 'ip' => $ip, 'name' => $name, 'phone' => $phone, 'addr' => $addr,
            'tariff' => (string)($in['tariff'] ?? ''), 'comment' => (string)($in['comment'] ?? ''),
            'consent' => date('c'), 'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
        ];
        $saved = false;
        try {
            Db::insert('leads', [
                'ip' => $ip, 'name' => $name, 'phone' => $phone, 'addr' => $addr,
                'tariff' => $rec['tariff'], 'comment' => $rec['comment'],
                'source' => (string)($in['source'] ?? $path),
            ]);
            $saved = true;
        } catch (Throwable $e) {
            /* нет базы — пишем в файлы; причину ошибки логируем */
            @file_put_contents($ROOT . '/var/logs/php.log', date('c') . ' lead-insert: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
        if (!$saved) {
            @file_put_contents($ROOT . '/var/leads/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json',
                json_encode($rec, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
        }
        @file_put_contents($ROOT . '/var/logs/leads.log', date('c') . ' ' . $phone . ' ' . $addr . PHP_EOL, FILE_APPEND | LOCK_EX);
        $GLOBALS['lead'] = $rec;
        $page = ['title' => 'Заявка принята', 'view' => 'message', 'ok' => true, 'h' => 'Заявка принята',
                 'p' => 'Отправьте её нам в MAX — текст уже подготовлен, кнопка ниже скопирует его и откроет чат.'];
    } elseif ($bot) {
        /* бот притворился человеком — показываем «успех», но ничего не сохраняем */
        $page = ['title' => 'Заявка принята', 'view' => 'message', 'ok' => true, 'h' => 'Заявка принята',
                 'p' => 'Мы свяжемся с вами в ближайшее время.'];
    } else {
        $GLOBALS['form'] = ['in' => $in, 'err' => $err];
        $path = '/podklyuchenie';
    }
}

/* --------------------------------- маршруты ----------------------------- */
if ($page === null) {
    if ($path === '/') {
        $page = ['title' => 'Интернет и телевидение в Елизово — Студия НОВА', 'view' => 'home',
                 'desc' => 'Домашний интернет до 500 Мбит/с, кабельное ТВ более 50 каналов и интерактивное ТВ IPTVPORTAL без авторизации на любом тарифе. Елизово и Елизовский район.'];
    } elseif (preg_match('~^/news/([a-z0-9\-\.]+)$~', $path, $m)) {
        $item = null;
        foreach ((array)$DATA['news'] as $n) if (($n['slug'] ?? '') === $m[1]) { $item = $n; break; }
        if ($item) {
            try { Db::run('UPDATE news SET views = views + 1 WHERE slug=?', [$m[1]]); } catch (Throwable) {}
            $page = ['title' => (string)$item['title'], 'view' => 'section', 'crumb' => 'Новости',
                     'desc' => (string)$item['lead'], 'lead' => (string)$item['lead'], 'news' => true,
                     'blocks' => [['t' => 'article', 'n' => $item]]];
        }
    }
    if ($page === null && isset($DATA['sections'][$path])) {
        $page = $DATA['sections'][$path];
        if (($page['view'] ?? 'section') !== 'home') $page['view'] = 'section';
        if ($path === '/news') $page['news'] = true;
    }
    if ($page === null) {
        http_response_code(404);
        $page = ['title' => 'Страница не найдена', 'view' => 'message', 'h' => 'Страница не найдена',
                 'p' => 'Возможно, адрес изменился. Начните с главной или позвоните нам: ' . $CFG['phones'][0]['label'] . '.'];
    }
}
$page['path'] = $path;

/* Диагностика вместо «белого экрана» / фатальных ошибок: показывает, чего не хватает. */
set_exception_handler(static function (Throwable $e) use ($ROOT): void {
    http_response_code(500);
    $hint = '';
    if (str_contains($e->getMessage(), 'not found')) {
        $hint = "\nПроверьте, что все файлы из каталога src/ присутствуют на сервере:\n"
              . implode("\n", array_map(fn($f) => '  - ' . $f, glob($ROOT . '/src/*.php') ?: []));
    }
    echo '<!doctype html><meta charset="utf-8"><title>Ошибка сайта</title>'
       . '<div style="font:14px/1.6 monospace;max-width:900px;margin:40px auto;padding:20px;'
       . 'border:1px solid #d33;border-radius:8px;color:#a00;background:#fff8f8">'
       . '<b>Ошибка PHP:</b> ' . htmlspecialchars($e->getMessage())
       . '<br><b>Файл:</b> ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine()
       . ($hint ? '<pre>' . htmlspecialchars($hint) . '</pre>' : '')
       . '</div>';
});

$body = tpl($page['view'], ['page' => $page]);
echo tpl('layout', ['body' => $body, 'page' => $page, 'path' => $path]);