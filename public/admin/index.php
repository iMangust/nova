<?php
declare(strict_types=1);
/* Админка CMS «Студия НОВА» /admin */

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$ROOT = dirname(__DIR__, 2);

/* Если классы не найдены — понятная диагностика вместо фатальной ошибки */
if (!class_exists('Db')) {
    $f = $ROOT . '/src/Db.php';
    if (is_file($f)) require_once $f;
}
if (!class_exists('Content')) {
    $f = $ROOT . '/src/Content.php';
    if (is_file($f)) require_once $f;
}
if (!class_exists('Db') || !class_exists('Content')) {
    http_response_code(500);
    exit('<h3>Ошибка установки</h3><p>Не найден каталог <code>' . htmlspecialchars($ROOT)
       . '/src/</code> или файлы <code>Db.php</code>/<code>Content.php</code> в нём. '
       . 'Проверьте, что репозиторий склонирован полностью (<code>git clone https://github.com/iMangust/nova.git</code>).</p>');
}

require_once $ROOT . '/src/Db.php';
require_once $ROOT . '/src/Content.php';
require_once $ROOT . '/src/Site.php';
require_once $ROOT . '/src/render.php';   /* e(), ic() и т.д. */

Site::startSession();

/* ЧПУ-маршруты админки: /admin/login, /admin/news, /admin/pages/5 …  →  ?a=…
   (nginx ведёт все пути /admin/* на этот файл; старый вариант ?a= тоже работает) */
if (!isset($_GET['a'])) {
    $path   = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $seg    = array_values(array_filter(explode('/', $path), static fn($s) => $s !== ''));
    array_shift($seg);                       /* убираем "admin" */
    $_GET['a'] = ($seg[0] ?? '') !== '' ? $seg[0] : 'dashboard';
    for ($i = 1; $i < count($seg); $i++) {   /* /admin/pages/5  →  id=5 */
        if (ctype_digit($seg[$i]) && !isset($_GET['id'])) $_GET['id'] = $seg[$i];
    }
}

$act    = (string)($_GET['a'] ?? 'dashboard');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$flash  = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function redirect(string $to): never { header('Location: ' . $to); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }
function post(string $k, string $d = ''): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $d; }
function postId(): int { return (int)($_POST['id'] ?? $_GET['id'] ?? 0); }

/* ------------------------------------------------------ авторизация --- */
$user = null;
if (!empty($_SESSION['uid'])) {
    try { $user = Db::one('SELECT * FROM users WHERE id=?', [(int)$_SESSION['uid']]); } catch (Throwable) {}
}

if ($method === 'POST' && $act === 'login') {
    Site::checkCsrf();
    try { $u = Db::one('SELECT * FROM users WHERE login=?', [post('login')]); } catch (Throwable) { $u = null; }
    if ($u && password_verify(post('pass'), $u['pass_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        Db::run('UPDATE users SET last_login=NOW() WHERE id=?', [(int)$u['id']]);
        Site::audit((int)$u['id'], 'login');
        redirect('/admin/');
    }
    flash('Неверный логин или пароль.', 'err');
    redirect('/admin/login');
}
if ($act === 'logout') {
    unset($_SESSION['uid']);
    redirect('/admin/login');
}

if (!$user && $act !== 'login') redirect('/admin/login');
$isAdmin = ($user['role'] ?? '') === 'admin';

try { $dbOk = Db::ok(); } catch (Throwable) { $dbOk = false; }

/* ------------------------------------------------------- действия ----- */
if ($method === 'POST') Site::checkCsrf();

$reorder = static function (string $table): void {
    $ids = array_map('intval', (array)($_POST['order'] ?? []));
    foreach ($ids as $i => $id) if ($id) Db::run("UPDATE `$table` SET sort=$i WHERE id=?", [$id]);
};

try {
switch ($act) {

/* ============================================================== ДАШБОРД */
case 'dashboard': break;

/* =============================================================== НОВОСТИ */
case 'news-save': {
    $id    = postId();
    $title = post('title');
    if ($title === '') { flash('Укажите заголовок.', 'err'); redirect('/admin/news' . ($id ? "?edit=$id" : '?edit')); }
    $kind  = post('kind', 'news');
    $body  = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', post('body')))), static fn($x) => $x !== ''));
    $slug  = post('slug') ?: date('Y-m-d') . '-' . Site::slug($title);
    $slug  = Site::slug($slug);
    /* уникальность slug */
    $dup = Db::val('SELECT id FROM news WHERE slug=? AND id<>?', [$slug, $id]);
    if ($dup) $slug .= '-' . substr(sha1($title . microtime()), 0, 5);

    $imageId = (int)post('image_id');
    /* транзитная загрузка обложки прямо из формы */
    if (!empty($_FILES['cover']['name'])) {
        [$up, $err] = Site::saveUpload($_FILES['cover']);
        if ($err) { flash($err, 'err'); redirect('/admin/news' . ($id ? "?edit=$id" : '?edit')); }
        $imageId = Db::insert('media', ['filename' => $up['filename'], 'orig_name' => $up['orig'],
            'mime' => $up['mime'], 'kind' => 'image', 'size' => $up['size'], 'title' => $up['orig']]);
    }

    $data = [
        'slug' => $slug, 'title' => $title, 'kind' => $kind,
        'news_date' => post('date') ?: date('Y-m-d'), 'lead_txt' => post('lead'),
        'body' => json_encode($body, JSON_UNESCAPED_UNICODE),
        'image_id' => $imageId ?: null, 'pinned' => isset($_POST['pinned']) ? 1 : 0,
        'status' => post('status') === 'draft' ? 'draft' : 'published',
    ];
    if ($id) { Db::update('news', $data, $id); Site::audit((int)$user['id'], "news update #$id"); }
    else     { $id = Db::insert('news', $data); Site::audit((int)$user['id'], "news create #$id"); }
    flash('Новость сохранена.');
    redirect('/admin/news');
}
case 'news-delete': {
    $id = postId();
    Db::delete('news', $id);
    Site::audit((int)$user['id'], "news delete #$id");
    flash('Новость удалена.');
    redirect('/admin/news');
}
case 'kinds-save': {
    $id = postId();
    $data = ['slug' => Site::slug(post('slug') ?: post('label')), 'label' => post('label'), 'tone' => post('tone', 'ok')];
    if ($id) Db::update('news_kinds', $data, $id); else Db::insert('news_kinds', $data + ['sort' => 99]);
    flash('Категория сохранена.');
    redirect('/admin/news#kinds');
}
case 'kinds-delete': Db::delete('news_kinds', postId()); flash('Категория удалена.'); redirect('/admin/news#kinds');
case 'kinds-order':  $reorder('news_kinds'); redirect('/admin/news#kinds');

/* ============================================================= СТРАНИЦЫ */
case 'pages-save': {
    $id    = postId();
    $title = post('title');
    $path  = '/' . ltrim(post('path'), '/');
    if ($title === '' || $path === '/') { flash('Заполните заголовок и адрес страницы (адрес не может быть пустым).', 'err'); redirect('/admin/pages' . ($id ? "?edit=$id" : '?edit')); }
    $blocksRaw = post('blocks');
    $blocks = json_decode($blocksRaw, true);
    if ($blocksRaw !== '' && !is_array($blocks)) { flash('Blocks: некорректный JSON.', 'err'); redirect('/admin/pages?edit=' . $id); }
    $data = [
        'path' => $path, 'title' => $title, 'crumb' => post('crumb'),
        'menu_label' => post('menu_label'), 'parent_id' => (int)post('parent_id') ?: null,
        'sort' => (int)post('sort'), 'show_in_menu' => isset($_POST['show_in_menu']) ? 1 : 0,
        'in_header' => isset($_POST['in_header']) ? 1 : 0, 'is_home' => isset($_POST['is_home']) ? 1 : 0,
        'seg' => Site::slug(post('seg')), 'description' => post('description'), 'lead_txt' => post('lead'),
        'blocks' => $blocksRaw !== '' ? json_encode($blocks, JSON_UNESCAPED_UNICODE) : null,
        'status' => post('status') === 'draft' ? 'draft' : 'published',
    ];
    if ($data['is_home']) Db::run('UPDATE pages SET is_home=0 WHERE id<>?', [$id ?: 0]);
    try {
        if ($id) { Db::update('pages', $data, $id); Site::audit((int)$user['id'], "page update #$id {$data['path']}"); }
        else     { $id = Db::insert('pages', $data); Site::audit((int)$user['id'], "page create #$id {$data['path']}"); }
    } catch (PDOException $e) {
        flash('Страница с таким адресом уже существует.', 'err');
        redirect('/admin/pages?edit=' . $id);
    }
    flash('Страница сохранена. Не забудьте обновить кэш.');
    redirect('/admin/pages');
}
case 'pages-delete': {
    $id = postId();
    Db::run('UPDATE pages SET parent_id=NULL WHERE parent_id=?', [$id]);
    Db::delete('pages', $id);
    Site::audit((int)$user['id'], "page delete #$id");
    flash('Страница удалена (вложенные стали корневыми).');
    redirect('/admin/pages');
}
case 'pages-order': $reorder('pages'); redirect('/admin/pages');

/* ======================================================== РЕДАКТОР БЛОКОВ */
case 'block-save': {
    $pid    = postId();
    $index  = (int)post('block_index', -1);
    $block  = json_decode((string)post('block_json'), true);
    if (!is_array($block) || empty($block['t'])) { flash('Некорректный блок.', 'err'); redirect('/admin/blocks?id=' . $pid); }
    $page = Db::one('SELECT * FROM pages WHERE id=?', [$pid]);
    $list = $page ? (json_decode((string)$page['blocks'], true) ?: []) : [];
    if ($index >= 0 && $index < count($list)) $list[$index] = $block; else $list[] = $block;
    Db::update('pages', ['blocks' => json_encode($list, JSON_UNESCAPED_UNICODE)], $pid);
    echo json_encode(['ok' => true, 'count' => count($list), 'index' => $index >= 0 ? $index : count($list) - 1],
        JSON_UNESCAPED_UNICODE);
    exit;
}
case 'block-move': {
    $pid = postId(); $index = (int)post('block_index'); $dir = post('dir') === 'up' ? -1 : 1;
    $page = Db::one('SELECT * FROM pages WHERE id=?', [$pid]);
    $list = $page ? (json_decode((string)$page['blocks'], true) ?: []) : [];
    $to = $index + $dir;
    if (isset($list[$index], $list[$to])) { $tmp = $list[$index]; $list[$index] = $list[$to]; $list[$to] = $tmp; }
    Db::update('pages', ['blocks' => json_encode($list, JSON_UNESCAPED_UNICODE)], $pid);
    redirect('/admin/blocks?id=' . $pid);
}
case 'block-delete': {
    $pid = postId(); $index = (int)post('block_index');
    $page = Db::one('SELECT * FROM pages WHERE id=?', [$pid]);
    $list = $page ? (json_decode((string)$page['blocks'], true) ?: []) : [];
    unset($list[$index]);
    Db::update('pages', ['blocks' => json_encode(array_values($list), JSON_UNESCAPED_UNICODE)], $pid);
    flash('Блок удалён.');
    redirect('/admin/blocks?id=' . $pid);
}

/* ============================================================== ТАРИФЫ */
case 'tariffs-save': {
    $id = postId();
    $data = [
        'segment' => Site::slug(post('segment', 'mkd')), 'name' => post('name'),
        'speed' => max(0, (int)post('speed')), 'price' => (float)str_replace(',', '.', post('price')),
        'note' => post('note'), 'tech' => post('tech'), 'tech_note' => post('tech_note'),
        'is_hit' => isset($_POST['is_hit']) ? 1 : 0, 'active' => isset($_POST['active']) ? 1 : 0,
        'sort' => (int)post('sort'),
    ];
    if ($data['name'] === '') { flash('Название тарифа обязательно.', 'err'); }
    elseif ($id) { Db::update('tariffs', $data, $id); flash('Тариф обновлён.'); }
    else { Db::insert('tariffs', $data); flash('Тариф добавлен.'); }
    redirect('/admin/tariffs');
}
case 'tariffs-delete': Db::delete('tariffs', postId()); flash('Тариф удалён.'); redirect('/admin/tariffs');
case 'tariffs-order':  $reorder('tariffs'); redirect('/admin/tariffs');
case 'tnotes-add':     Db::insert('tariff_notes', ['txt' => post('txt'), 'sort' => 99]); redirect('/admin/tariffs#notes');
case 'tnotes-del':     Db::delete('tariff_notes', postId()); redirect('/admin/tariffs#notes');
case 'tnotes-order':   $reorder('tariff_notes'); redirect('/admin/tariffs#notes');

/* ========================================================== ЗОНА ПОКРЫТИЯ */
case 'cov-add': {
    $names = preg_split('~[\r\n,;]+~u', post('names'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $kind  = post('kind') === 'snt' ? 'snt' : 'town';
    $max   = (int)Db::val('SELECT MAX(sort) FROM coverage_items');
    foreach ($names as $n) {
        $n = trim($n);
        if ($n === '') continue;
        if (!Db::val('SELECT id FROM coverage_items WHERE name=? AND kind=?', [$n, $kind]))
            Db::insert('coverage_items', ['name' => $n, 'kind' => $kind, 'sort' => ++$max]);
    }
    flash(count($names) ? 'Добавлено позиций: ' . count($names) . '.' : 'Список пуст.');
    redirect('/admin/coverage');
}
case 'cov-edit': {
    $id = postId();
    Db::update('coverage_items', ['name' => post('name'), 'kind' => post('kind') === 'snt' ? 'snt' : 'town',
        'note' => post('note'), 'sort' => (int)post('sort')], $id);
    flash('Обновлено.'); redirect('/admin/coverage');
}
case 'cov-delete': Db::delete('coverage_items', postId()); redirect('/admin/coverage');
case 'cov-order':  $reorder('coverage_items'); redirect('/admin/coverage');

/* ============================================================== МЕДИА */
case 'media-upload': {
    $files = $_FILES['files'] ?? ($_FILES['file'] ?? null);
    if (!$files) { flash('Файлы не переданы.', 'err'); redirect('/admin/media'); }
    /* нормализуем множественную загрузку */
    if (is_array($files['name'])) {
        $list = [];
        foreach (array_keys($files['name']) as $i)
            $list[] = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                       'error' => $files['error'][$i], 'size' => $files['size'][$i]];
    } else $list = [$files];
    $ok = 0; $errs = [];
    foreach ($list as $f) {
        [$up, $err] = Site::saveUpload($f);
        if ($err) { $errs[] = $f['name'] . ': ' . $err; continue; }
        Db::insert('media', ['filename' => $up['filename'], 'orig_name' => $up['orig'], 'mime' => $up['mime'],
            'kind' => $up['kind'], 'size' => $up['size'], 'title' => post('title') ?: $up['orig'], 'alt' => post('alt')]);
        $ok++;
    }
    flash("Загружено файлов: $ok." . ($errs ? ' Ошибки: ' . implode('; ', $errs) : ''), $errs && !$ok ? 'err' : 'ok');
    redirect('/admin/media');
}
case 'media-edit': {
    Db::update('media', ['title' => post('title'), 'alt' => post('alt')], postId());
    flash('Подпись обновлена.'); redirect('/admin/media');
}
case 'media-delete': {
    $m = Db::one('SELECT * FROM media WHERE id=?', [postId()]);
    if ($m) {
        @unlink($ROOT . '/public/uploads/' . $m['filename']);
        Db::delete('media', (int)$m['id']);
        Db::run('UPDATE news SET image_id=NULL WHERE image_id=?', [(int)$m['id']]);
        Site::audit((int)$user['id'], 'media delete ' . $m['filename']);
    }
    flash('Файл удалён.'); redirect('/admin/media');
}

/* ============================================================ ДОКУМЕНТЫ */
case 'docs-save': {
    $id = postId();
    $url = post('url');
    if (!empty($_FILES['doc']['name'])) {
        [$up, $err] = Site::saveUpload($_FILES['doc']);
        if ($err) { flash($err, 'err'); redirect('/admin/docs'); }
        $mid = Db::insert('media', ['filename' => $up['filename'], 'orig_name' => $up['orig'], 'mime' => $up['mime'],
            'kind' => $up['kind'], 'size' => $up['size'], 'title' => post('title') ?: $up['orig']]);
        $url = '/uploads/' . $up['filename'];
        $mediaId = $mid;
    } else $mediaId = (int)post('media_id') ?: null;
    $data = ['title' => post('title'), 'url' => $url, 'media_id' => $mediaId, 'sort' => (int)post('sort')];
    if ($data['title'] === '' || $data['url'] === '') { flash('Нужны название и ссылка (или файл).', 'err'); }
    elseif ($id) Db::update('docs', $data, $id); else Db::insert('docs', $data);
    flash('Документ сохранён.'); redirect('/admin/docs');
}
case 'docs-delete': Db::delete('docs', postId()); flash('Документ удалён.'); redirect('/admin/docs');
case 'docs-order':  $reorder('docs'); redirect('/admin/docs');

/* ====================================================== FAQ / ИНСТРУКЦИИ */
case 'faq-save': {
    $id = postId();
    $data = ['q' => post('q'), 'a' => post('a'), 'sort' => (int)post('sort')];
    if ($id) Db::update('faq', $data, $id); else Db::insert('faq', $data);
    flash('Вопрос сохранён.'); redirect('/admin/texts#faq');
}
case 'faq-delete': Db::delete('faq', postId()); redirect('/admin/texts#faq');
case 'faq-order':  $reorder('faq'); redirect('/admin/texts#faq');

case 'instr-save': {
    $id = postId();
    $steps = array_values(array_filter(array_map('trim', explode("\n", post('steps'))), static fn($x) => $x !== ''));
    $data = ['title' => post('title'), 'steps' => json_encode($steps, JSON_UNESCAPED_UNICODE), 'sort' => (int)post('sort')];
    if ($id) Db::update('instructions', $data, $id); else Db::insert('instructions', $data);
    flash('Инструкция сохранена.'); redirect('/admin/texts#instr');
}
case 'instr-delete': Db::delete('instructions', postId()); redirect('/admin/texts#instr');
case 'instr-order':  $reorder('instructions'); redirect('/admin/texts#instr');

case 'pay-save': {
    $id = postId();
    $data = ['title' => post('title'), 'txt' => post('txt'), 'sort' => (int)post('sort')];
    if ($id) Db::update('pay_methods', $data, $id); else Db::insert('pay_methods', $data);
    flash('Способ оплаты сохранён.'); redirect('/admin/texts#pay');
}
case 'pay-delete': Db::delete('pay_methods', postId()); redirect('/admin/texts#pay');
case 'pay-order':  $reorder('pay_methods'); redirect('/admin/texts#pay');

case 'steps-save': {
    $id = postId();
    $data = ['title' => post('title'), 'txt' => post('txt'), 'sort' => (int)post('sort')];
    if ($id) Db::update('connect_steps', $data, $id); else Db::insert('connect_steps', $data);
    flash('Шаг сохранён.'); redirect('/admin/texts#steps');
}
case 'steps-delete': Db::delete('connect_steps', postId()); redirect('/admin/texts#steps');
case 'steps-order':  $reorder('connect_steps'); redirect('/admin/texts#steps');

/* =========================================================== ВАКАНСИИ */
case 'vac-save': {
    $id = postId();
    $lst = static fn(string $k): string => json_encode(
        array_values(array_filter(array_map('trim', explode("\n", post($k))), static fn($x) => $x !== '')),
        JSON_UNESCAPED_UNICODE);
    $data = [
        'title' => post('title'), 'sub' => post('sub'), 'intro' => post('intro'),
        'salary' => post('salary'), 'schedule' => post('schedule'), 'employment' => post('employment'),
        'training' => post('training'), 'duties' => $lst('duties'), 'requirements' => $lst('requirements'),
        'conditions' => $lst('conditions'), 'apply_note' => post('apply_note'),
        'active' => isset($_POST['active']) ? 1 : 0, 'sort' => (int)post('sort'),
    ];
    if ($id) Db::update('vacancies', $data, $id); else Db::insert('vacancies', $data);
    flash('Вакансия сохранена.'); redirect('/admin/vacancies');
}
case 'vac-delete': Db::delete('vacancies', postId()); flash('Вакансия удалена.'); redirect('/admin/vacancies');

/* ========================================================= НАСТРОЙКИ */
case 'settings-save': {
    foreach ((array)($_POST['set'] ?? []) as $k => $v) {
        if (preg_match('~^[a-z_.]{2,60}$~i', (string)$k)) Db::setSetting((string)$k, (string)$v);
    }
    Site::audit((int)$user['id'], 'settings update');
    flash('Настройки сохранены.');
    redirect('/admin/settings');
}
case 'phones-save': {
    $rows = (array)json_decode((string)post('phones_json'), true);
    Db::run('DELETE FROM settings WHERE k LIKE ?', ['phone.%']);
    foreach (array_values($rows) as $i => $p) {
        if (!empty($p['tel'])) Db::setSetting('phone.' . $i, json_encode($p, JSON_UNESCAPED_UNICODE));
    }
    flash('Телефоны сохранены.'); redirect('/admin/settings#contacts');
}
case 'hours-save': {
    $rows = (array)json_decode((string)post('hours_json'), true);
    Db::run('DELETE FROM settings WHERE k LIKE ?', ['hour.%']);
    foreach (array_values($rows) as $i => $h) if (($h[0] ?? '') !== '') Db::setSetting('hour.' . $i, json_encode(array_values($h), JSON_UNESCAPED_UNICODE));
    flash('График сохранён.'); redirect('/admin/settings#contacts');
}
case 'card-save': {
    $cd = json_decode((string)post('card_json'), true);
    if (is_array($cd)) Db::setSetting('company_card', json_encode($cd, JSON_UNESCAPED_UNICODE));
    flash('Главная карточка сохранена.'); redirect('/admin/home');
}
case 'iptv-save': {
    $cd = json_decode((string)post('iptv_json'), true);
    if (is_array($cd)) Db::setSetting('iptv', json_encode($cd, JSON_UNESCAPED_UNICODE));
    flash('Блок IPTV сохранён.'); redirect('/admin/tv');
}
case 'ktv-save': {
    $cd = json_decode((string)post('ktv_json'), true);
    if (is_array($cd)) Db::setSetting('ktv', json_encode($cd, JSON_UNESCAPED_UNICODE));
    flash('Кабельное ТВ сохранено.'); redirect('/admin/tv');
}
case 'segments-save': {
    $cd = json_decode((string)post('segments_json'), true);
    if (is_array($cd)) Db::setSetting('segments', json_encode($cd, JSON_UNESCAPED_UNICODE));
    flash('Сегменты сохранены.'); redirect('/admin/tariffs');
}

/* ============================================================= ЗАЯВКИ */
case 'leads-status': {
    $st = in_array(post('status'), ['new', 'in_work', 'done', 'archived'], true) ? post('status') : 'new';
    Db::run('UPDATE leads SET status=? WHERE id=?', [$st, postId()]);
    redirect('/admin/leads' . (post('back') ? '?' . post('back') : ''));
}
case 'leads-delete': Db::delete('leads', postId()); flash('Заявка удалена.'); redirect('/admin/leads');
case 'leads-clear':  Db::run("DELETE FROM leads WHERE status='archived'"); flash('Архив очищен.'); redirect('/admin/leads');

/* ========================================================= ПОЛЬЗОВАТЕЛИ */
case 'users-save': {
    if (!$isAdmin) { flash('Только для администратора.', 'err'); redirect('/admin/users'); }
    $id   = postId();
    $pass = (string)($_POST['pass'] ?? '');
    if ($id) {
        $data = ['login' => post('login'), 'name' => post('name'), 'role' => post('role') === 'editor' ? 'editor' : 'admin'];
        if ($pass !== '') $data['pass_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        Db::update('users', $data, $id);
    } else {
        if ($pass === '' || post('login') === '') { flash('Логин и пароль обязательны.', 'err'); redirect('/admin/users?new=1'); }
        Db::insert('users', ['login' => post('login'), 'name' => post('name'),
            'pass_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => post('role') === 'editor' ? 'editor' : 'admin']);
    }
    Site::audit((int)$user['id'], "users save #$id");
    flash('Пользователь сохранён.'); redirect('/admin/users');
}
case 'users-delete': {
    if (!$isAdmin) { flash('Только для администратора.', 'err'); redirect('/admin/users'); }
    $id = postId();
    if ($id === (int)$user['id']) flash('Нельзя удалить себя.', 'err');
    else { Db::delete('users', $id); flash('Пользователь удалён.'); }
    redirect('/admin/users');
}
case 'profile': {
    if ($method === 'GET') break;           /* просмотр — уходим в рендер ui.php */
    $id = (int)$user['id'];
    $pass = (string)($_POST['pass'] ?? '');
    $old  = (string)($_POST['oldpass'] ?? '');
    if ($pass !== '') {
        if (!password_verify($old, $user['pass_hash'])) { flash('Текущий пароль неверен.', 'err'); redirect('/admin/profile'); }
        if (strlen($pass) < 8) { flash('Пароль короче 8 символов.', 'err'); redirect('/admin/profile'); }
        Db::update('users', ['pass_hash' => password_hash($pass, PASSWORD_DEFAULT)], $id);
    }
    Db::update('users', ['name' => post('name', $user['name'])], $id);
    flash('Профиль сохранён.'); redirect('/admin/profile');
}

/* ======================================================= ТЕХОБСЛУЖИВАНИЕ */
case 'cache-clear': {
    $n = Site::cacheClear();
    @unlink($ROOT . '/var/cache/data.json');
    flash("Кэш очищен ($n страниц).");
    redirect('/admin/tools');
}
case 'install-run': {
    require $ROOT . '/bin/install.php';
    $lines = install();
    flash('Установка: ' . implode(' ', $lines), 'ok');
    redirect('/admin/tools');
}
case 'export': {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="nova-content-' . date('Ymd-His') . '.json"');
    $out = Content::get();
    unset($out['cfg']);
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
case 'htaccess': {
    $file = $ROOT . '/public/.htaccess';
    $need = !is_file($file);
    ?><!doctype html><meta charset="utf-8"><title>.htaccess</title>
    <style>body{font-family:system-ui;margin:40px;background:#0b1c26;color:#e7f1f5}textarea{width:100%;height:60vh;background:#07131b;color:#cfe9f2;border:1px solid #24506a;border-radius:10px;padding:14px;font:13px/1.5 monospace}.btn{background:#2AA9CF;color:#04222e;border:0;padding:10px 18px;border-radius:10px;font-weight:700;cursor:pointer}</style>
    <h2>Файл public/.htaccess <?php if ($need): ?><span style="color:#FBD942">— отсутствует, создайте его на сервере</span><?php else: ?>— уже на месте ✓<?php endif; ?></h2>
    <textarea readonly spellcheck="false"><?= htmlspecialchars(
"RewriteEngine On
RewriteBase /

# Статические файлы отдаём напрямую
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]

# Всё остальное — в единую точку входа
RewriteRule ^ index.php [L]", true) ?></textarea>
    <p><button class="btn" onclick="navigator.clipboard.writeText(document.querySelector('textarea').value).then(()=>alert('Скопировано'))">Скопировать</button></p>
    <?php exit;
}
/* GET-просмотры разделов (nginx ведёт /admin/<раздел> сюда же) */
case 'login': case 'dashboard': case 'news': case 'pages': case 'tariffs': case 'coverage':
case 'settings': case 'leads': case 'users': case 'profile': case 'tools':
case 'media': case 'docs': case 'texts': case 'tv': case 'home': case 'vacancies':
case 'blocks': break;

default: {
    /* любое неизвестное действие: POST → редирект на дашборд, GET с несуществующим путём → 404 */
    if ($method === 'POST') { flash('Действие не распознано.', 'err'); redirect('/admin/'); }
    http_response_code(404);
    echo '<!doctype html><meta charset="utf-8"><title>404</title>'
       . '<p style="font:15px system-ui;padding:40px">Раздел админки не найден. '
       . '<a href="/admin/">На дашборд</a></p>';
    exit;
}
}
} catch (PDOException $e) {
    flash('Ошибка базы данных: ' . $e->getMessage(), 'err');
    redirect('/admin/');
}
/* после любой записи — сбрасываем кэш публичных страниц */
if ($method === 'POST') Site::cacheClear();

/* --------------------------------------------------------- рендер ---- */
require_once $ROOT . '/src/Content.php';
$DATA = Content::get();
require __DIR__ . '/ui.php';
