<?php
declare(strict_types=1);
/* ============================================================
   Пошаговый веб-установщик CMS «Студия НОВА».
   Откройте:  http://ваш-сайт/install.php
   Шаги:  1) проверки сервера и прав  →  2) данные MySQL  →
          3) создание таблиц + перенос контента + админ  →  4) готово.
   После установки файл нужно удалить (кнопка на последнем шаге).
   ============================================================ */

$ROOT = dirname(__DIR__);
require_once $ROOT . '/bin/install.php';   /* сам подключает src/Db.php и даёт функцию install() */

session_start();
if (empty($_SESSION['inst_key'])) $_SESSION['inst_key'] = bin2hex(random_bytes(16));
$step = isset($_GET['step']) ? max(1, min(4, (int)$_GET['step'])) : 1;
$errors = [];
$logLines = [];

/* автопереход: если параметры БД уже проверены и сохранены в сессии — показываем шаг 3 */
if ($step < 3 && !empty($_SESSION['inst_db']['name'])) $step = 3;

/* уже установлено? */
$installed = is_file($ROOT . '/config/database.php') && Db::ok()
    && (int)@Db::val('SELECT COUNT(*) FROM pages') > 0;

/* ------------------------------------------------------- проверки */
function checks(string $ROOT): array
{
    $out = [];
    $phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
    $out[] = ['PHP ≥ 8.1', $phpOk, PHP_VERSION];
    foreach (['pdo_mysql', 'mbstring', 'json', 'session'] as $ext) {
        $out[] = ['Расширение «' . $ext . '»', extension_loaded($ext), extension_loaded($ext) ? 'загружено' : 'не найдено'];
    }
    $cfgF = $ROOT . '/config/database.php';
    $out[] = ['Файл config/database.php', true, is_file($cfgF) ? 'уже существует — будет перезаписан' : 'будет создан установщиком'];

    $writable = [
        $ROOT . '/config', $ROOT . '/var', $ROOT . '/var/cache', $ROOT . '/var/logs',
        $ROOT . '/var/leads', $ROOT . '/var/rl', $ROOT . '/public/uploads',
        $ROOT . '/public/uploads/img', $ROOT . '/public/uploads/doc',
    ];
    $badDirs = [];
    foreach ($writable as $d) {
        if (!is_dir($d)) @mkdir($d, 0775, true);
        @chmod($d, 0775);
        if (!is_writable($d)) $badDirs[] = str_replace($ROOT . '/', '', $d);
    }
    $out[] = ['Каталоги var/, config/, public/uploads/ доступны для записи', !$badDirs,
        $badDirs ? 'нет прав на: ' . implode(', ', $badDirs) . '  →  выполните: chown -R www-data:www-data ' . $ROOT . '/var ' . $ROOT . '/config ' . $ROOT . '/public/uploads && chmod -R 775 там же' : 'ok'];
    return $out;
}

/* ------------------------------------------------------- сохранение конфига / запуск */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["k"], $_SESSION["inst_key"]) && hash_equals($_SESSION["inst_key"], (string)$_POST["k"])) {
    $act = $_POST['act'] ?? '';

    if ($act === 'testdb') {
        $conf = db_from_post();
        try {
            $pdo = test_connect($conf);
            $ver = (string)$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            /* параметры сохраняем в сессии сервера — надёжнее cookie */
            $_SESSION['inst_db'] = $conf;
            setcookie('nova_inst_db', json_encode($conf, JSON_UNESCAPED_UNICODE), ['httponly' => true, 'samesite' => 'Lax']);
            $_COOKIE['nova_inst_db'] = json_encode($conf, JSON_UNESCAPED_UNICODE);
            $logLines[] = '✅ Подключение успешно (' . $ver . '). Переходим к шагу 3…';
            $step = 3;   /* автопереход: на шаге 2 ничего не «происходило» без этого */
        } catch (Throwable $e) {
            $errors[] = 'Не удалось подключиться: ' . friendly_db_error($e);
            $step = 2;
        }
    }

    if ($act === 'run') {
        $conf = db_from_post();
        $pass = trim((string)($_POST['admin_pass'] ?? ''));
        if (strlen($pass) < 6) $errors[] = 'Пароль администратора — минимум 6 символов.';
        if (!$errors) {
            try {
                test_connect($conf);                       /* ещё раз убеждаемся */
                putenv('NOVA_ADMIN_PASS=' . $pass);         /* install() читает его */
                $logLines = install(null, $conf);           /* схема + контент + admin */
                /* пишем config/database.php */
                $php = "<?php\nreturn " . var_export($conf, true) . ";\n";
                if (file_put_contents($ROOT . '/config/database.php', $php) === false) {
                    $errors[] = 'Не удалось записать config/database.php — проверьте права на каталог config/.';
                } else {
                    @chmod($ROOT . '/config/database.php', 0640);
                    /* сброс кэша контента */
                    @unlink($ROOT . '/var/cache/data.json');
                    $logLines[] = '✅ Конфиг записан: config/database.php';
                    $logLines[] = 'Установка завершена. Перейдите на сайт или в админку.';
                    $step = 4;
                }
            } catch (Throwable $e) {
                $errors[] = 'Ошибка установки: ' . friendly_db_error($e);
                $step = 2;
            }
        }
    }
}

function post_key_ok(): bool
{
    return isset($_POST['k']) && hash_equals($_SESSION['inst_key'] ?? '', (string)$_POST['k']);
}

function db_from_post(): array
{
    return [
        'host' => trim((string)($_POST['db_host'] ?? '127.0.0.1')) ?: '127.0.0.1',
        'port' => (int)($_POST['db_port'] ?? 3306) ?: 3306,
        'name' => trim((string)($_POST['db_name'] ?? 'nova')),
        'user' => trim((string)($_POST['db_user'] ?? 'nova')),
        'pass' => (string)($_POST['db_pass'] ?? ''),
    ];
}

function saved_db_conf(): array
{
    /* приоритет: сессия сервера → cookie → config/database.php → дефолты */
    if (isset($_SESSION['inst_db']) && is_array($_SESSION['inst_db'])) {
        $a = $_SESSION['inst_db'];
        return ['host' => $a['host'] ?? '127.0.0.1', 'port' => (int)($a['port'] ?? 3306),
                'name' => $a['name'] ?? 'nova', 'user' => $a['user'] ?? 'nova', 'pass' => (string)($a['pass'] ?? '')];
    }
    $raw = $_COOKIE['nova_inst_db'] ?? '';
    $a = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($a) && isset($a['name'], $a['user'])) {
        return ['host' => $a['host'] ?? '127.0.0.1', 'port' => (int)($a['port'] ?? 3306),
                'name' => $a['name'], 'user' => $a['user'], 'pass' => (string)($a['pass'] ?? '')];
    }
    $f = dirname(__DIR__) . '/config/database.php';
    if (is_file($f)) { $c = (array)require $f; if ($c) return $c; }
    return ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'nova', 'user' => 'nova', 'pass' => ''];
}

function test_connect(array $conf): PDO
{
    /* host=localhost в MySQL — это Unix-сокет (пользователь 'u'@'localhost'),
       а 127.0.0.1 — TCP. Нормализуем: если пользователь указал localhost и у нас
       есть сокет — идём через него; иначе строго TCP на host:port. */
    $host = strtolower(trim($conf['host']));
    $sock = @ini_get('pdo_mysql.default_socket') ?: '/var/run/mysqld/mysqld.sock';
    if ($host === 'localhost' && $sock && @file_exists($sock) && is_dir(dirname($sock))) {
        $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $sock, $conf['name']);
    } else {
        if ($host === 'localhost') $host = '127.0.0.1';
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, (int)$conf['port'], $conf['name']);
    }
    return new PDO($dsn, $conf['user'], $conf['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

function friendly_db_error(Throwable $e): string
{
    $m = $e->getMessage();
    if (str_contains($m, 'Access denied')) {
        return 'доступ запрещён (1045). Проверьте логин/пароль и что пользователю разрешено подключение с хоста "'
            . htmlspecialchars($_POST['db_host'] ?? '127.0.0.1') . '" (не только localhost): GRANT ALL ON база.* TO \'user\'@\'127.0.0.1\'; FLUSH PRIVILEGES;';
    }
    if (str_contains($m, 'Unknown database')) return 'база с таким именем не существует — создайте её: CREATE DATABASE `имя` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;';
    if (str_contains($m, 'Connection refused') || str_contains($m, 'No such file')) return 'MySQL не отвечает на указанном host:port — проверьте, что сервис запущен (systemctl status mysql) и port верный (обычно 3306).';
    return htmlspecialchars($m);
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES); }

/* ------------------------------------------------------- оформление */
header('Content-Type: text/html; charset=utf-8');
$saved = saved_db_conf();
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Установка — Студия НОВА CMS</title>
<style>
:root{--bg:#0f1420;--card:#171e2e;--line:#26304a;--tx:#e8edf7;--mut:#8b97b0;--acc:#4f8cff;--ok:#3ecf8e;--er:#ff6b6b;--wn:#ffb454}
*{box-sizing:border-box}body{margin:0;font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:var(--bg);color:var(--tx)}
.wrap{max-width:760px;margin:0 auto;padding:32px 20px 64px}
h1{font-size:22px;margin:0 0 4px}h1 b{color:var(--acc)}.sub{color:var(--mut);margin-bottom:24px}
.steps{display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap}
.steps span{padding:6px 14px;border-radius:999px;border:1px solid var(--line);color:var(--mut);font-size:13px}
.steps span.on{border-color:var(--acc);color:var(--tx);background:rgba(79,140,255,.12)}
.steps span.done{border-color:var(--ok);color:var(--ok)}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:18px}
.row{display:flex;justify-content:space-between;gap:14px;padding:9px 0;border-bottom:1px dashed var(--line);align-items:baseline}
.row:last-child{border-bottom:0}.row b.ok{color:var(--ok)}.row b.no{color:var(--er)}
.row small{display:block;color:var(--mut);max-width:420px}
label{display:block;margin:14px 0 4px;color:var(--mut);font-size:13px}
input[type=text],input[type=password],input[type=number]{width:100%;padding:10px 12px;border-radius:9px;border:1px solid var(--line);background:#0d1220;color:var(--tx);font-size:15px}
input:focus{outline:none;border-color:var(--acc)}
.grid2{display:grid;grid-template-columns:2fr 1fr;gap:0 14px}
.btn{display:inline-block;padding:11px 22px;border-radius:10px;border:0;background:var(--acc);color:#fff;font-size:15px;cursor:pointer;text-decoration:none}
.btn.g{background:transparent;border:1px solid var(--line);color:var(--tx)}
.btn.d{background:var(--er)}
.err{background:rgba(255,107,107,.12);border:1px solid rgba(255,107,107,.5);color:#ffd0d0;padding:12px 14px;border-radius:10px;margin-bottom:14px}
.err code{color:#fff}
.log{background:#0d1220;border:1px solid var(--line);border-radius:10px;padding:14px;font:13px/1.7 ui-monospace,Consolas,monospace;white-space:pre-wrap;color:#b9c6de}
.hint{color:var(--mut);font-size:13px;margin-top:12px}
code{background:#0d1220;border:1px solid var(--line);border-radius:6px;padding:1px 6px;font-size:12.5px}
.big{text-align:center;padding:34px 20px}.big .t{font-size:34px;margin-bottom:6px}
.actions{display:flex;gap:12px;margin-top:20px;flex-wrap:wrap}
.sqlbox{background:#0d1220;border:1px solid var(--line);border-radius:10px;padding:14px;font:13px/1.7 ui-monospace,Consolas,monospace;color:#b9c6de;overflow:auto;white-space:pre}
</style>
</head>
<body>
<div class="wrap">
<h1><b>NOVA</b> · установка CMS</h1>
<p class="sub">База данных MySQL · перенос контента · создание администратора</p>

<div class="steps">
  <span class="<?= $step == 1 ? 'on' : ($step > 1 ? 'done' : '') ?>">1 · Проверки</span>
  <span class="<?= $step == 2 ? 'on' : ($step > 2 ? 'done' : '') ?>">2 · Параметры MySQL</span>
  <span class="<?= $step == 3 ? 'on' : ($step > 3 ? 'done' : '') ?>">3 · Установка</span>
  <span class="<?= $step == 4 ? 'on' : '' ?>">4 · Готово</span>
</div>

<?php foreach ($errors as $er): ?><div class="err"><?= $er ?></div><?php endforeach; ?>

<?php if ($step === 1): $rows = checks($ROOT); $allOk = true; foreach ($rows as $r) if (!$r[1]) $allOk = false; ?>
<div class="card">
  <?php foreach ($rows as [$t, $ok, $note]): ?>
  <div class="row"><span><?= e($t) ?></span><b class="<?= $ok ? 'ok' : 'no' ?>"><?= $ok ? 'OK' : '✗' ?></b></div>
  <?php if (!$ok && $note !== 'ok'): ?><small style="color:var(--wn)"><?= e($note) ?></small><?php endif; ?>
  <?php endforeach; ?>
  <?php if ($installed): ?>
    <div class="err" style="margin-top:14px">Похоже, система уже установлена (есть config/database.php и наполненные таблицы).
    Можно перейти к шагу 3 — установка идемпотентна и существующие данные не перезапишет.</div>
  <?php endif; ?>
  <div class="actions">
    <?php if ($allOk || $installed): ?><a class="btn" href="?step=2">Далее: параметры MySQL →</a>
    <?php else: ?><button class="btn g" onclick="location.reload()">Повторить проверки</button><?php endif; ?>
  </div>
</div>

<?php elseif ($step === 2): ?>
<div class="card">
  <p style="margin-top:0">Если базы ещё нет — создайте её и пользователя в MySQL (выполните как root, подставив свой пароль):</p>
  <div class="sqlbox">CREATE DATABASE `nova` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nova'@'localhost' IDENTIFIED BY 'ВАШ_ПАРОЛЬ';
CREATE USER 'nova'@'127.0.0.1' IDENTIFIED BY 'ВАШ_ПАРОЛЬ';   -- важно: PHP ходит на 127.0.0.1
GRANT ALL PRIVILEGES ON nova.* TO 'nova'@'localhost';
GRANT ALL PRIVILEGES ON nova.* TO 'nova'@'127.0.0.1';
FLUSH PRIVILEGES;</div>
  <form method="post">
    <input type="hidden" name="k" value="<?= e($_SESSION['inst_key']) ?>">
    <input type="hidden" name="act" value="testdb">
    <div class="grid2">
      <div><label>Хост</label><input type="text" name="db_host" value="<?= e($saved['host']) ?>"></div>
      <div><label>Порт</label><input type="number" name="db_port" value="<?= (int)$saved['port'] ?>"></div>
    </div>
    <label>Имя базы</label><input type="text" name="db_name" value="<?= e($saved['name']) ?>">
    <label>Пользователь</label><input type="text" name="db_user" value="<?= e($saved['user']) ?>">
    <label>Пароль</label><input type="password" name="db_pass" value="" autocomplete="off" placeholder="••••••••">
    <div class="actions">
      <button class="btn" type="submit">Проверить подключение</button>
      <a class="btn g" href="?step=1">← Назад</a>
    </div>
    <p class="hint">После успешной проверки параметры запомнятся в этой сессии браузера и перейдут на шаг 3 автоматически.</p>
  </form>
</div>

<?php elseif ($step === 3): ?>
<form method="post" action="?step=3">
<input type="hidden" name="k" value="<?= e($_SESSION['inst_key']) ?>">
<input type="hidden" name="act" value="run">
<input type="hidden" name="db_host" value="<?= e($saved['host']) ?>">
<input type="hidden" name="db_port" value="<?= (int)$saved['port'] ?>">
<input type="hidden" name="db_name" value="<?= e($saved['name']) ?>">
<input type="hidden" name="db_user" value="<?= e($saved['user']) ?>">
<input type="hidden" name="db_pass" value="<?= e($saved['pass']) ?>">
<div class="card">
  <p style="margin-top:0">Будет выполнено:</p>
  <ul style="color:var(--mut);padding-left:20px;margin:0">
    <li>создание таблиц схемы CMS в базе <b style="color:var(--tx)"><?= e($saved['name']) ?></b>;</li>
    <li>перенос всего демонстрационного контента (страницы, новости, тарифы, покрытие, настройки);</li>
    <li>создание единственного администратора <b style="color:var(--tx)">admin</b> с вашим паролем;</li>
    <li>запись <code>config/database.php</code>.</li>
  </ul>
  <label>Пароль администратора (минимум 6 символов)</label>
  <input type="password" name="admin_pass" required minlength="6" autocomplete="new-password" placeholder="Придумайте надёжный пароль">
  <p class="hint">Установка безопасна для повторного запуска: существующие записи не перезаписываются.</p>
  <div class="actions">
    <button class="btn" type="submit">Запустить установку</button>
    <a class="btn g" href="?step=2">← Изменить параметры</a>
  </div>
</div>
</form>

<?php else: /* step 4 */ ?>
<div class="card big">
  <div class="t">🎉 Сайт установлен!</div>
  <p style="color:var(--mut)">Админка: <a href="/admin/" style="color:var(--acc)">/admin/</a> · логин <b>admin</b> · пароль — тот, что вы задали.<br>
  Не забудьте сменить пароль при первом входе, если использовали временный.</p>
  <div class="actions" style="justify-content:center">
    <a class="btn" href="/">Открыть сайт</a>
    <a class="btn g" href="/admin/">В админку</a>
  </div>
</div>
<div class="card">
  <b style="color:var(--wn)">⚠️ Удалите установщик</b>
  <p style="color:var(--mut)">В целях безопасности файл <code>public/install.php</code> нужно удалить с сервера:</p>
  <div class="sqlbox">rm <?= e($ROOT) ?>/public/install.php</div>
  <?php if (is_writable($ROOT . '/public/install.php')): ?>
  <form method="post" onsubmit="return confirm('Удалить install.php с сервера?')">
    <input type="hidden" name="k" value="<?= e($_SESSION['inst_key']) ?>">
    <input type="hidden" name="act" value="selfremove">
    <button class="btn d" type="submit">🗑 Удалить установщик автоматически</button>
  </form>
  <?php else: ?>
  <p class="hint">Автосаморазрушение недоступно (нет прав на запись в public/) — удалите вручную через SSH.</p>
  <?php endif; ?>
</div>
<div class="card"><b>Журнал установки</b><div class="log"><?php
foreach ($logLines as $l) echo e($l), "\n"; ?></div></div>
<?php endif; ?>

<p class="hint">«Студия НОВА» · v1.0 · этот помощник доступен до удаления файла install.php</p>
</div>
<?php
/* саморазрушение */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_key_ok() && ($_POST['act'] ?? '') === 'selfremove') {
    @unlink(__FILE__);
    echo '<script>alert("install.php удалён.");location.href="/";</script>';
}
?>
</body>
</html>
