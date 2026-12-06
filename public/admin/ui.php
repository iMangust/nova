<?php
declare(strict_types=1);
/* UI административной панели. Подключается из public/admin/index.php. */

$page = (string)($_GET['p'] ?? $act);
$editId = (int)($_GET['edit'] ?? 0);

function aurl(string $p = '', array $q = []): string
{
    $u = '/admin/' . $p;
    if ($q) $u .= (str_contains($u, '?') ? '&' : '?') . http_build_query($q);
    return $u;
}

function csrf(): string { return Site::csrfField(); }

function fld(string $name, string $label, string $value = '', string $type = 'text', string $extra = ''): string
{
    return '<div class="f1"><label>' . e($label) . '</label><input type="' . $type . '" name="' . e($name)
         . '" value="' . e($value) . '" ' . $extra . '></div>';
}

function area(string $name, string $label, string $value = '', int $rows = 4, string $hint = ''): string
{
    return '<div><label>' . e($label) . ($hint ? ' <small>· ' . e($hint) . '</small>' : '') . '</label>'
         . '<textarea name="' . e($name) . '" rows="' . $rows . '">' . e($value) . '</textarea></div>';
}

function chk(string $name, string $label, bool $on): string
{
    return '<span class="check"><input type="checkbox" id="c-' . e($name) . '" name="' . e($name) . '" value="1"'
         . ($on ? ' checked' : '') . '><label for="c-' . e($name) . '">' . e($label) . '</label></span>';
}

function delForm(string $action, int $id, string $confirm = 'Удалить запись?', string $label = 'Удалить'): string
{
    return '<form method="post" action="/admin/?a=' . e($action) . '" style="display:inline" onsubmit="return confirm(\'' . e($confirm) . '\')">'
         . csrf() . '<input type="hidden" name="id" value="' . $id . '">'
         . '<button class="btn dn sm" type="submit">' . e($label) . '</button></form>';
}

function settingVal(array $s, string $k, string $d = ''): string { return $s[$k] ?? $d; }

/* ---------------------------------------------------------------- шаблон */
function layout(string $title, string $bodyHtml, ?array $user = null, string $active = ''): void
{
    global $flash;
    $menu = [
        ['grp' => 'Контент'],
        ['dashboard', 'Дашборд', '⌂'],
        ['news', 'Новости', '📰'],
        ['pages', 'Страницы и меню', '🗺'],
        ['tariffs', 'Тарифы', '₽'],
        ['coverage', 'Зона покрытия', '📍'],
        ['tv', 'Телевидение', '📺'],
        ['home', 'Главная', '★'],
        ['texts', 'Тексты и списки', '≡'],
        ['vacancies', 'Вакансии', '💼'],
        ['grp' => 'Медиа и заявки'],
        ['media', 'Медиатека', '🖼'],
        ['docs', 'Документы', '📄'],
        ['leads', 'Заявки', '✉'],
        ['grp' => 'Система'],
        ['settings', 'Настройки сайта', '⚙'],
        ['users', 'Пользователи', '👤'],
        ['tools', 'Обслуживание', '🔧'],
    ];
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8">',
         '<meta name="viewport" content="width=device-width,initial-scale=1">',
         '<title>', e($title), ' · Админка НОВА</title>',
         '<link rel="stylesheet" href="/admin/admin.css"></head><body>';

    if (!$user) { echo $bodyHtml; echo '</body></html>'; return; }

    echo '<div class="layout"><aside class="side">',
         '<div class="brand">🌐 Студия <em>НОВА</em> CMS</div><nav>';
    foreach ($menu as $m) {
        if (isset($m['grp'])) { echo '<div class="grp">', e($m['grp']), '</div>'; continue; }
        [$key, $label, $ico] = $m;
        echo '<a href="', aurl($key === 'dashboard' ? '' : $key), '" class="', $active === $key ? 'on' : '', '">'
           , $ico, ' ', e($label), '</a>';
    }
    echo '</nav></aside><main class="main">';
    echo '<div class="topbar"><h1 class="mb0">', e($title), '</h1><span class="grow"></span>',
         '<a class="btn g sm" href="/" target="_blank">Открыть сайт ↗</a>',
         '<a class="btn g sm" href="' . aurl('profile') . '">' . e($user['name'] ?: $user['login']) . '</a>',
         '<a class="btn g sm" href="' . aurl('', ['a' => 'logout']) . '">Выйти</a></div>';
    if ($flash) echo '<div class="flash ', $flash[1], '">', e($flash[0]), '</div>';
    echo $bodyHtml;
    echo '</main></div></body></html>';
}

ob_start();

/* ------------------------------------------------------------- ЛОГИН --- */
if ($act === 'login' && !$user) {
    ob_clean();
    $body = '<div class="login-wrap"><form class="login" method="post" action="/admin/?a=login">'
          . csrf()
          . '<h2 style="margin-top:0">🌐 Студия НОВА — вход в админку</h2>'
          . ($flash ? '<div class="flash ' . $flash[1] . '">' . e($flash[0]) . '</div>' : '')
          . '<label>Логин</label><input type="text" name="login" autocomplete="username" autofocus required>'
          . '<label>Пароль</label><input type="password" name="pass" autocomplete="current-password" required>'
          . '<p style="margin-top:18px"><button class="btn" type="submit" style="width:100%">Войти</button></p>'
          . '<p><small>Если база ещё не установлена, выполните на сервере:<br><code>php bin/install.php</code></small></p>'
          . '</form></div>';
    layout('Вход', $body, null);
    exit;
}

/* ---------------------------------------------------------- ДАШБОРД ---- */
if ($page === '' || $page === 'dashboard') {
    $counts = [];
    foreach (['pages','news','tariffs','coverage_items','media','docs','vacancies'] as $t)
        $counts[$t] = (int)Db::val("SELECT COUNT(*) FROM $t");
    $newLeads = (int)Db::val("SELECT COUNT(*) FROM leads WHERE status='new'");
    $lastLeads = Db::all('SELECT * FROM leads ORDER BY created_at DESC LIMIT 5');
    $lastNews = Db::all('SELECT * FROM news ORDER BY updated_at DESC LIMIT 5');

    $b = !$dbOk ? '<div class="flash err">Нет связи с базой данных. Проверьте <code>config/database.php</code> и запустите установку: <a href="' . aurl('tools') . '">Раздел «Обслуживание»</a>.</div>' : '';
    $b .= '<div class="grid g3" style="margin-bottom:18px">'
        . '<div class="stat"><b>' . $counts['pages'] . '</b><small>страниц</small></div>'
        . '<div class="stat"><b>' . $counts['news'] . '</b><small>новостей</small></div>'
        . '<div class="stat"><b>' . $counts['tariffs'] . '</b><small>тарифов</small></div>'
        . '<div class="stat"><b>' . $counts['coverage_items'] . '</b><small>населённых пунктов в покрытии</small></div>'
        . '<div class="stat"><b>' . $counts['media'] . '</b><small>файлов в медиатеке</small></div>'
        . '<div class="stat" style="border-color:' . ($newLeads ? 'var(--wn)' : 'var(--line)') . '"><b>' . $newLeads . '</b><small>новых заявок → <a href="' . aurl('leads') . '">открыть</a></small></div>'
        . '</div>';

    $b .= '<div class="grid g2"><div class="card"><h3>Последние заявки</h3><table>';
    foreach ($lastLeads as $l) {
        $b .= '<tr><td>' . e(date('d.m H:i', strtotime($l['created_at']))) . '</td><td><b>' . e($l['name']) . '</b><br><small>' . e($l['phone']) . '</small></td><td>' . e($l['addr']) . '</td><td><span class="badge ' . ($l['status'] === 'new' ? 'wn' : 'mu') . '">' . e($l['status']) . '</span></td></tr>';
    }
    $b .= $lastLeads ? '</table>' : 'Пока пусто.</div>';
    if ($lastLeads) $b .= '<p><a class="btn g sm" href="' . aurl('leads') . '">Все заявки</a></p></div>';

    $b .= '<div class="card"><h3>Последние новости</h3><table>';
    foreach ($lastNews as $n) {
        $b .= '<tr><td>' . e($n['news_date']) . '</td><td><a href="' . aurl('news', ['edit' => $n['id']]) . '">' . e($n['title']) . '</a></td><td>' . ($n['status'] === 'published' ? '<span class="badge ok">опубл.</span>' : '<span class="badge mu">черновик</span>') . '</td></tr>';
    }
    $b .= '</table><p><a class="btn g sm" href="' . aurl('news') . '">Все новости</a> · <a class="btn sm" href="' . aurl('news', ['edit' => 0]) . '">+ Добавить</a></p></div></div>';

    $b .= '<div class="card"><h3>Быстрые действия</h3><div class="row">'
        . '<a class="btn" href="' . aurl('news', ['edit' => 0]) . '">Написать новость</a>'
        . '<a class="btn g" href="' . aurl('pages', ['edit' => 0]) . '">Создать страницу</a>'
        . '<a class="btn g" href="' . aurl('media') . '">Загрузить медиа</a>'
        . '<a class="btn g" href="' . aurl('tariffs') . '">Тарифы</a>'
        . '<a class="btn g" href="' . aurl('coverage') . '">Зона покрытия</a>'
        . '<a class="btn g" href="' . aurl('settings') . '">Настройки</a>'
        . '</div></div>';
    layout('Дашборд', $b, $user, 'dashboard');
    exit;
}

/* ------------------------------------------------------------ НОВОСТИ -- */
if ($page === 'news') {
    $kinds = Db::all('SELECT * FROM news_kinds ORDER BY sort,id');
    $items = Db::all('SELECT n.*, m.filename FROM news n LEFT JOIN media m ON m.id=n.image_id ORDER BY n.pinned DESC, n.news_date DESC, n.id DESC');
    $edit = null;
    if (isset($_GET['edit'])) $edit = $editId ? Db::one('SELECT * FROM news WHERE id=?', [$editId]) : [];

    $b = '';
    if ($edit !== null) {
        $e = $edit ?: [];
        $bodyTxt = implode("\n", json_decode((string)($e['body'] ?? '[]'), true) ?: []);
        $b .= '<div class="card"><h3>' . ($edit ? 'Редактирование новости #' . (int)$e['id'] : 'Новая новость') . '</h3>'
            . '<form method="post" action="/admin/?a=news-save" enctype="multipart/form-data">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)($e['id'] ?? 0) . '">'
            . '<div class="row">' . fld('title', 'Заголовок', (string)($e['title'] ?? ''), 'text', 'required') . '</div>'
            . '<div class="row">'
                . fld('slug', 'Адрес (slug)', (string)($e['slug'] ?? ''), 'text', 'placeholder="пусто — сгенерируем"')
                . '<div class="f1"><label>Категория</label><select name="kind">';
        foreach ($kinds as $k) $b .= '<option value="' . e($k['slug']) . '"' . (($e['kind'] ?? '') === $k['slug'] ? ' selected' : '') . '>' . e($k['label']) . '</option>';
        $b .= '</select></div>' . fld('date', 'Дата', (string)($e['news_date'] ?? date('Y-m-d')), 'date')
           . '<div class="f1"><label>Статус</label><select name="status"><option value="published"' . (($e['status'] ?? 'published') === 'published' ? ' selected' : '') . '>Опубликовано</option><option value="draft"' . (($e['status'] ?? '') === 'draft' ? ' selected' : '') . '>Черновик</option></select></div></div>'
            . area('lead', 'Краткое описание (лид)', (string)($e['lead'] ?? ''), 2)
            . area('body', 'Текст новости', $bodyTxt, 10, 'каждый абзац — с новой строки')
            . '<div class="row" style="margin-top:12px"><div class="f1"><label>Обложка — загрузить новый файл</label><input type="file" name="cover" accept="image/*"></div>'
            . '<div class="f1"><label>…или выбрать из медиатеки</label><select name="image_id"><option value="0">Без обложки</option>';
        foreach (Db::all("SELECT id,filename,title FROM media WHERE kind='image' ORDER BY id DESC LIMIT 300") as $m)
            $b .= '<option value="' . $m['id'] . '"' . ((int)($e['image_id'] ?? 0) === (int)$m['id'] ? ' selected' : '') . '>' . e($m['title'] ?: $m['filename']) . '</option>';
        $b .= '</select></div></div>'
            . '<div class="row" style="margin-top:8px">' . chk('pinned', 'Закрепить сверху', !empty($e['pinned'])) . '<span class="grow"></span>'
            . '<button class="btn" type="submit">Сохранить</button>'
            . '<a class="btn g" href="' . aurl('news') . '">Отмена</a></div></form></div>';
    } else {
        $b .= '<div class="row" style="margin-bottom:14px"><a class="btn" href="' . aurl('news', ['edit' => 0]) . '">+ Новая новость</a><span class="grow"></span>'
            . '<input type="search" id="fq" placeholder="Фильтр по таблице…" oninput="filterRows(this)"></div>';
        $b .= '<div class="card"><table id="ftable"><tr><th>Дата</th><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Просм.</th><th></th></tr>';
        $kl = [];
        foreach ($kinds as $k) $kl[$k['slug']] = $k['label'];
        foreach ($items as $n) {
            $tone = $n['kind'] === 'alert' ? 'er' : ($n['kind'] === 'tech' ? 'wn' : 'ok');
            $b .= '<tr><td class="mono">' . e($n['news_date']) . '</td>'
                . '<td>' . (!empty($n['pinned']) ? '📌 ' : '') . ($n['filename'] ? '🖼 ' : '') . '<a href="' . aurl('news', ['edit' => $n['id']]) . '">' . e($n['title']) . '</a></td>'
                . '<td><span class="badge ' . $tone . '">' . e($kl[$n['kind']] ?? $n['kind']) . '</span></td>'
                . '<td>' . ($n['status'] === 'published' ? '<span class="badge ok">опубл.</span>' : '<span class="badge mu">черновик</span>') . '</td>'
                . '<td class="mono">' . (int)$n['views'] . '</td>'
                . '<td class="right"><a class="btn g sm" href="/news/' . e($n['slug']) . '" target="_blank">Смотреть</a> '
                . '<a class="btn sm" href="' . aurl('news', ['edit' => $n['id']]) . '">Изменить</a> '
                . delForm('news-delete', (int)$n['id'], 'Удалить новость?') . '</td></tr>';
        }
        $b .= '</table></div>';
    }

    /* категории */
    $b .= '<div class="card" id="kinds"><h3>Категории новостей</h3><table>';
    foreach ($kinds as $k) {
        $b .= '<tr><td><b>' . e($k['label']) . '</b></td><td class="mono">' . e($k['slug']) . '</td>'
            . '<td><span class="badge ' . e($k['tone']) . '">' . e($k['tone']) . '</span></td>'
            . '<td class="right"><form method="post" action="/admin/?a=kinds-delete" style="display:inline" onsubmit="return confirm(\'Удалить категорию?\')">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)$k['id'] . '"><button class="btn dn sm">Удалить</button></form></td></tr>';
    }
    $b .= '</table><form method="post" action="/admin/?a=kinds-save" class="row" style="margin-top:12px">' . csrf()
        . fld('label', 'Название', '', 'text', 'required') . fld('slug', 'Slug (латиницей)') 
        . '<div class="f1"><label>Цвет метки</label><select name="tone"><option value="ok">спокойная</option><option value="wn">внимание</option><option value="er">срочная</option></select></div>'
        . '<button class="btn" type="submit">Добавить</button></form></div>';

    layout('Новости', $b . adminFilterJs(), $user, 'news');
    exit;
}

/* ----------------------------------------------------------- СТРАНИЦЫ -- */
if ($page === 'pages') {
    $rows = Db::all('SELECT * FROM pages ORDER BY sort,id');
    $byParent = [];
    foreach ($rows as $r) $byParent[(int)($r['parent_id'] ?? 0)][] = $r;

    $tree = static function (int $parent) use (&$tree, $byParent, $editId): string {
        $o = '';
        foreach ($byParent[$parent] ?? [] as $r) {
            $o .= '<li><span class="t-item">'
                . '<b' . ($r['is_home'] ? ' style="color:var(--wn)"' : '') . '>' . e($r['title']) . '</b>'
                . '<span class="p">' . e($r['path']) . '</span>'
                . ($r['show_in_menu'] ? '<span class="pill">меню</span>' : '<span class="pill">скрыта</span>')
                . ($r['status'] === 'draft' ? '<span class="badge mu">черновик</span>' : '')
                . '<span class="grow"></span>'
                . '<a class="btn g sm" href="' . aurl('blocks', ['id' => $r['id']]) . '">Блоки</a> '
                . '<a class="btn sm" href="' . aurl('pages', ['edit' => $r['id']]) . '">Изменить</a> '
                . '<a class="btn g sm" href="' . e($r['path']) . '" target="_blank">↗</a> '
                . delForm('pages-delete', (int)$r['id'], 'Удалить страницу? Вложенные страницы станут корневыми.')
                . '</span>';
            $kids = $tree((int)$r['id']);
            if ($kids) $o .= '<ul>' . $kids . '</ul>';
            $o .= '</li>';
        }
        return $o;
    };

    $b = '';
    if (isset($_GET['edit'])) {
        $e = $editId ? Db::one('SELECT * FROM pages WHERE id=?', [$editId]) : [];
        $b .= '<div class="card"><h3>' . ($editId ? 'Страница #' . $editId : 'Новая страница / раздел') . '</h3>'
            . '<form method="post" action="/admin/?a=pages-save">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)($e['id'] ?? 0) . '">'
            . '<div class="row">' . fld('title', 'Title страницы (SEO + h1 при пустом crumb)', (string)($e['title'] ?? ''), 'text', 'required') . '</div>'
            . '<div class="row">'
                . fld('path', 'Адрес (ЧПУ)', (string)($e['path'] ?? ''), 'text', 'required placeholder="/novaya-stranitsa" pattern="/[a-z0-9/._-]*"')
                . fld('crumb', 'Заголовок H1 и хлебных крошек', (string)($e['crumb'] ?? ''))
                . fld('menu_label', 'Подпись в меню (пусто = как title)', (string)($e['menu_label'] ?? ''))
            . '</div><div class="row">'
                . '<div class="f1"><label>Родительский раздел</label><select name="parent_id"><option value="0">— корень —</option>';
        foreach ($rows as $r) {
            if ((int)($e['id'] ?? 0) === (int)$r['id']) continue;
            $b .= '<option value="' . (int)$r['id'] . '"' . ((int)($e['parent_id'] ?? 0) === (int)$r['id'] ? ' selected' : '') . '>' . e($r['title']) . ' <span class="mono">(' . e($r['path']) . ')</span></option>';
        }
        $b .= '</select></div>'
            . fld('sort', 'Порядок', (string)($e['sort'] ?? 0), 'number')
            . fld('seg', 'Сегмент тарифов', (string)($e['seg'] ?? ''), 'text', 'placeholder="mkd / private / biz"')
            . '</div>'
            . area('description', 'Meta description', (string)($e['description'] ?? ''), 2)
            . area('lead', 'Лид (вводный абзац под заголовком)', (string)($e['lead'] ?? ''), 2)
            . '<div class="row" style="margin-top:10px">'
                . chk('show_in_menu', 'Показывать в меню', (bool)($e['show_in_menu'] ?? 1))
                . chk('in_header', 'Ссылка в шапке без подменю', !empty($e['in_header']))
                . chk('is_home', 'Это главная страница', !empty($e['is_home']))
                . '<div class="f1"><label>Статус</label><select name="status"><option value="published"' . (($e['status'] ?? 'published') === 'published' ? ' selected' : '') . '>Опубликована</option><option value="draft"' . (($e['status'] ?? '') === 'draft' ? ' selected' : '') . '>Черновик (404)</option></select></div>'
            . '</div>'
            . area('blocks', 'Blocks (JSON)', json_encode(json_decode((string)($e['blocks'] ?? '[]'), true) ?: [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 6, 'обычно правится через визуальный редактор блоков')
            . '<div class="row" style="margin-top:12px"><button class="btn" type="submit">Сохранить</button>'
            . '<a class="btn g" href="' . aurl('blocks', ['id' => $e['id'] ?? 0]) . '">Редактор блоков</a>'
            . '<a class="btn g" href="' . aurl('pages') . '">Отмена</a></div></form></div>';
    } else {
        $b .= '<div class="row" style="margin-bottom:14px"><a class="btn" href="' . aurl('pages', ['edit' => 0]) . '">+ Создать страницу</a>'
            . '<span class="grow"></span><small>Меню сайта строится автоматически из этого дерева: у раздела с детьми появляется выпадающее подменю.</small></div>';
        $b .= '<div class="card tree"><ul>' . $tree(0) . '</ul></div>';
    }
    layout('Страницы и меню', $b, $user, 'pages');
    exit;
}

/* ----------------------------------------------------- РЕДАКТОР БЛОКОВ - */
if ($page === 'blocks') {
    $pid = (int)($_GET['id'] ?? 0);
    $p = Db::one('SELECT * FROM pages WHERE id=?', [$pid]);
    if (!$p) { flash('Страница не найдена.', 'err'); redirect(aurl('pages')); }
    $blocks = json_decode((string)$p['blocks'], true) ?: [];

    $types = [
        'masthead' => 'Шапка главной (баннер с преимуществами)',
        'visitka' => 'Визитка компании (реквизиты)',
        'tariffs' => 'Карточки тарифов (нужен seg: mkd/private/biz)',
        'tariffnotes' => 'Примечания к тарифам',
        'ktvprices' => 'Расценки кабельного ТВ',
        'ktvtables' => 'Таблицы КТВ',
        'iptv' => 'Интерактивное ТВ (карточка)',
        'iptvband' => 'Интерактивное ТВ (полоса)',
        'tvchoose' => 'Два способа смотреть ТВ',
        'coverage' => 'Зона покрытия (полный блок с поиском)',
        'covteaser' => 'Зона покрытия (тизер-полоса)',
        'vacancy' => 'Вакансия',
        'newsfilter' => 'Фильтр новостей',
        'newslist' => 'Список новостей (limit)',
        'article' => 'Текст новости (авто для /news/…)',
        'contacts' => 'Контакты',
        'faq' => 'Частые вопросы',
        'instructions' => 'Инструкции',
        'docs' => 'Документы',
        'paymethods' => 'Способы оплаты',
        'steps' => 'Шаги подключения',
        'form' => 'Форма заявки',
        'max' => 'Блок «написать в MAX»',
        'gis' => 'Виджет «Мы в 2ГИС» (карточка, отзывы, карта)',
        'text' => 'Текстовый блок (заголовок + абзацы)',
        'html' => 'HTML-блок (разметка с фильтрацией)',
        'image' => 'Картинка из медиатеки',
        'list' => 'Маркированный список',
        'table' => 'Таблица (пары значение/значение)',
        'linkcards' => 'Карточки-ссылки',
        'cta' => 'Призыв к действию (кнопка)',
    ];

    $b = '<div class="row" style="margin-bottom:14px"><b>' . e($p['title']) . '</b><span class="p mono">' . e($p['path']) . '</span>'
        . '<span class="grow"></span><a class="btn g sm" href="' . e($p['path']) . '" target="_blank">Открыть страницу ↗</a>'
        . '<a class="btn g sm" href="' . aurl('pages', ['edit' => $pid]) . '">Свойства страницы</a></div>';

    $b .= '<div class="card"><h3>Блоки страницы (' . count($blocks) . ')</h3><div class="blocks-list">';
    if (!$blocks) $b .= '<p class="mut">Блоков нет — добавьте первый ниже или вставьте ссылку на страницу в шаблон.</p>';
    foreach ($blocks as $i => $bl) {
        $t = (string)($bl['t'] ?? '?');
        $sum = $types[$t] ?? $t;
        $preview = mb_substr(json_encode($bl, JSON_UNESCAPED_UNICODE), 0, 120);
        $b .= '<div class="blk"><span class="bt">' . e($t) . '</span><span class="bs">' . e($sum) . ' — <span class="mono">' . e($preview) . '…</span></span>'
            . '<span class="acts">'
            . '<form method="post" action="/admin/?a=block-move">' . csrf() . '<input type="hidden" name="id" value="' . $pid . '"><input type="hidden" name="block_index" value="' . $i . '"><input type="hidden" name="dir" value="up"><button class="btn g sm" title="Выше">↑</button></form>'
            . '<form method="post" action="/admin/?a=block-move">' . csrf() . '<input type="hidden" name="id" value="' . $pid . '"><input type="hidden" name="block_index" value="' . $i . '"><input type="hidden" name="dir" value="down"><button class="btn g sm" title="Ниже">↓</button></form>'
            . '<button class="btn sm" type="button" onclick="editBlock(' . $i . ')">Изменить</button>'
            . '<form method="post" action="/admin/?a=block-delete" onsubmit="return confirm(\'Удалить блок?\')" style="display:inline">' . csrf() . '<input type="hidden" name="id" value="' . $pid . '"><input type="hidden" name="block_index" value="' . $i . '"><button class="btn dn sm">✕</button></form>'
            . '</span></div>';
    }
    $b .= '</div></div>';

    $b .= '<div class="card" id="blockEditor"><h3 id="beTitle">Добавить блок</h3>'
        . '<label>Тип блока</label><select id="bType" onchange="renderForm()">';
    foreach ($types as $tk => $tl) $b .= '<option value="' . e($tk) . '">' . e($tk) . ' — ' . e($tl) . '</option>';
    $b .= '</select>'
        . '<div id="bForm"></div>'
        . '<div class="row" style="margin-top:12px"><button class="btn" type="button" onclick="saveBlock()">Сохранить блок</button>'
        . '<button class="btn g" type="button" onclick="resetEditor()">Отмена</button>'
        . '<span id="bMsg" class="mut"></span></div>'
        . '<input type="hidden" id="bIndex" value="-1">'
        . '<script>window.PID=' . $pid . ';window.CSRF=' . json_encode(Site::csrfToken()) . ';window.BLOCKS='
        . json_encode($blocks, JSON_UNESCAPED_UNICODE) . ';</script>'
        . '</div>';

    layout('Блоки: ' . $p['title'], $b, $user, 'pages');
    require __DIR__ . '/blocks.js.php';
    exit;
}

/* ------------------------------------------------------------- ТАРИФЫ -- */
if ($page === 'tariffs') {
    $segs = Db::all('SELECT DISTINCT segment FROM tariffs ORDER BY segment');
    $setS = Db::settingsMap();
    $segmentsJson = $setS['segments'] ?? '{}';
    $edit = $editId ? Db::one('SELECT * FROM tariffs WHERE id=?', [$editId]) : null;

    $b = '';
    $b .= '<div class="card"><h3>' . ($edit ? 'Тариф #' . $editId : 'Новый тариф') . '</h3>'
        . '<form method="post" action="/admin/?a=tariffs-save">' . csrf()
        . '<input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '">'
        . '<div class="row">'
            . '<div class="f1"><label>Сегмент</label><input list="segs" name="segment" value="' . e($edit['segment'] ?? 'mkd') . '" required>'
            . '<datalist id="segs">';
    foreach ($segs as $s) $b .= '<option value="' . e($s['segment']) . '">';
    $b .= '<option value="mkd"><option value="private"><option value="biz"></datalist></div>'
            . fld('name', 'Название', (string)($edit['name'] ?? ''), 'text', 'required placeholder="NOVA 100"')
            . fld('speed', 'Скорость, Мбит/с', (string)($edit['speed'] ?? ''), 'number')
            . fld('price', 'Цена, ₽/мес', (string)($edit['price'] ?? ''), 'number', 'step="0.01" required')
        . '</div><div class="row">'
            . fld('note', 'Примечание к цене', (string)($edit['note'] ?? ''), 'text', 'placeholder="первый месяц — половина стоимости"')
            . fld('tech', 'Пометка о технологии', (string)($edit['tech'] ?? ''), 'text', 'placeholder="xPON"')
            . fld('tech_note', 'Текст пометки', (string)($edit['tech_note'] ?? ''), 'text', 'placeholder="при технической возможности"')
            . fld('sort', 'Порядок', (string)($edit['sort'] ?? 0), 'number')
        . '</div><div class="row" style="margin-top:6px">'
            . chk('is_hit', 'Хит продаж', !empty($edit['is_hit']))
            . chk('active', 'Показывать на сайте', !isset($edit['active']) || !empty($edit['active']))
            . '<span class="grow"></span><button class="btn" type="submit">Сохранить</button></div></form></div>';

    $b .= '<div class="card"><h3>Все тарифы</h3><table><tr><th>Сегмент</th><th>Тариф</th><th>Скорость</th><th>Цена</th><th>Особенности</th><th></th></tr>';
    foreach (Db::all('SELECT * FROM tariffs ORDER BY segment,sort,id') as $t) {
        $b .= '<tr><td><span class="pill">' . e($t['segment']) . '</span></td>'
            . '<td>' . ($t['is_hit'] ? '⭐ ' : '') . '<b>' . e($t['name']) . '</b>' . ($t['note'] ? '<br><small>' . e($t['note']) . '</small>' : '') . '</td>'
            . '<td>' . (int)$t['speed'] . ' Мбит/с</td><td class="mono">' . rtrim(rtrim(number_format((float)$t['price'], 2, '.', ''), '0'), '.') . ' ₽</td>'
            . '<td><small>' . e(trim($t['tech'] . ' · ' . $t['tech_note'], ' ·')) . '</small>' . ($t['active'] ? '' : ' <span class="badge mu">скрыт</span>') . '</td>'
            . '<td class="right"><a class="btn sm" href="' . aurl('tariffs', ['edit' => $t['id']]) . '">Изменить</a> ' . delForm('tariffs-delete', (int)$t['id']) . '</td></tr>';
    }
    $b .= '</table></div>';

    $b .= '<div class="card" id="notes"><h3>Примечания под тарифами</h3>';
    foreach (Db::all('SELECT * FROM tariff_notes ORDER BY sort,id') as $n) {
        $b .= '<div class="blk"><span class="bs" style="white-space:normal">' . e($n['txt']) . '</span><span class="acts">' . delForm('tnotes-del', (int)$n['id'], 'Удалить примечание?') . '</span></div>';
    }
    $b .= '<form method="post" action="/admin/?a=tnotes-add" class="row" style="margin-top:10px">' . csrf()
        . '<div class="f1"><input type="text" name="txt" required placeholder="Новое примечание…"></div><button class="btn sm" type="submit">Добавить</button></form></div>';

    $b .= '<div class="card"><h3>Сегменты (вкладки «Квартиры / Частный сектор / Юрлицам»)</h3>'
        . '<form method="post" action="/admin/?a=segments-save">' . csrf()
        . area('segments_json', 'JSON вида {"mkd":{"label":"Квартиры","sub":"…"}, …}', $segmentsJson, 8)
        . '<button class="btn" type="submit">Сохранить сегменты</button></form></div>';

    layout('Тарифы', $b, $user, 'tariffs');
    exit;
}

/* ------------------------------------------------------- ЗОНА ПОКРЫТИЯ - */
if ($page === 'coverage') {
    $towns = Db::all("SELECT * FROM coverage_items WHERE kind='town' ORDER BY sort,id");
    $snts  = Db::all("SELECT * FROM coverage_items WHERE kind='snt' ORDER BY sort,id");

    $tbl = static function (array $rows): string {
        $o = '<table><tr><th>Название</th><th></th></tr>';
        foreach ($rows as $r) {
            $o .= '<tr><td>' . e($r['name']) . '</td><td class="right">'
                . '<button class="btn g sm" type="button" data-id="' . (int)$r['id'] . '" data-name="' . e($r['name']) . '" data-kind="' . e($r['kind']) . '" onclick="renameCov(this)">Переименовать</button> '
                . delForm('cov-delete', (int)$r['id'], 'Удалить из зоны покрытия?') . '</td></tr>';
        }
        return $o . '</table>';
    };

    $b = '<div class="card"><h3>Добавить населённые пункты / СНТ</h3>'
        . '<form method="post" action="/admin/?a=cov-add">' . csrf()
        . area('names', 'Названия (каждый с новой строки или через запятую — можно вставить целый список)', '', 6)
        . '<div class="row"><div class="f1"><label>Тип</label><select name="kind"><option value="town">Населённый пункт</option><option value="snt">СНТ</option></select></div>'
        . '<button class="btn" type="submit">Добавить</button></div></form></div>';

    $b .= '<div class="grid g2"><div class="card"><h3>Населённые пункты (' . count($towns) . ')</h3>' . $tbl($towns) . '</div>'
        . '<div class="card"><h3>СНТ (' . count($snts) . ')</h3>' . $tbl($snts) . '</div></div>';

    $b .= '<script>function renameCov(btn){var name=prompt("Новое название:",btn.dataset.name);if(!name)return;'
        .'var CSRF=\'' . e(Site::csrfToken()) . '\';'
        .'var f=document.createElement("form");f.method="post";f.action="/admin/?a=cov-edit";f.style.display="none";'
        .'function hid(k,v){var i=document.createElement("input");i.type="hidden";i.name=k;i.value=v;f.appendChild(i)}'
        .'hid("_csrf",CSRF);hid("id",btn.dataset.id);hid("name",name);hid("kind",btn.dataset.kind);hid("sort","0");'
        .'document.body.appendChild(f);f.submit();}</script>';

    layout('Зона покрытия', $b, $user, 'coverage');
    exit;
}

/* --------------------------------------------------------- ТЕЛЕВИДЕНИЕ - */
if ($page === 'tv') {
    $setS = Db::settingsMap();
    $b = '<div class="grid g2">'
        . '<div class="card"><h3>Кабельное ТВ (блок ktv)</h3>'
        . '<form method="post" action="/admin/?a=ktv-save">' . csrf()
        . area('ktv_json', 'JSON: app, channels, price_mkd, price_private, materials [[наименование, цена]], other [[…, …]]',
              json_encode(json_decode($setS['ktv'] ?? '{}', true) ?: [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 14)
        . '<button class="btn" type="submit">Сохранить КТВ</button></form></div>'
        . '<div class="card"><h3>Интерактивное ТВ (блок iptv)</h3>'
        . '<form method="post" action="/admin/?a=iptv-save">' . csrf()
        . area('iptv_json', 'JSON: app, features [тексты]',
              json_encode(json_decode($setS['iptv'] ?? '{}', true) ?: [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 10)
        . '<button class="btn" type="submit">Сохранить IPTV</button></form></div></div>'
        . '<div class="card"><small>Список телеканалов и расценки также редактируются в блоках страниц <code>/tv/kabelnoe</code>, <code>/tv/tarify</code> через редактор блоков (тип table / list).</small></div>';
    layout('Телевидение', $b, $user, 'tv');
    exit;
}

/* ------------------------------------------------------------- ГЛАВНАЯ - */
if ($page === 'home') {
    $setS = Db::settingsMap();
    $b = '<div class="card"><h3>Преимущества в баннере главной (company_card)</h3>'
        . '<form method="post" action="/admin/?a=card-save">' . csrf()
        . area('card_json', 'JSON: [{"t":"заголовок","d":"описание"}, …]',
              json_encode(json_decode($setS['company_card'] ?? '[]', true) ?: [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 14)
        . '<button class="btn" type="submit">Сохранить</button></form></div>'
        . '<div class="card"><h3>Структура главной</h3><p class="mut">Секции главной страницы — это блоки страницы <code>/</code> (тип <i>masthead, tariffs, covteaser, newslist…</i>). Откройте редактор блоков главной страницы:</p>'
        . '<a class="btn" href="' . aurl('blocks', ['id' => (int)Db::val('SELECT id FROM pages WHERE is_home=1')]) . '">Редактор блоков главной</a></div>';
    layout('Главная страница', $b, $user, 'home');
    exit;
}

/* ---------------------------------------------------- ТЕКСТЫ И СПИСКИ -- */
if ($page === 'texts') {
    $tab = (string)($_GET['tab'] ?? '');
    $b = '<div class="tabs">'
        . '<a class="' . ($tab === 'faq' || $tab === '' ? 'on' : '') . '" href="?p=texts&tab=faq#faq">FAQ</a>'
        . '<a class="' . ($tab === 'instr' ? 'on' : '') . '" href="?p=texts&tab=instr#instr">Инструкции</a>'
        . '<a class="' . ($tab === 'pay' ? 'on' : '') . '" href="?p=texts&tab=pay#pay">Способы оплаты</a>'
        . '<a class="' . ($tab === 'steps' ? 'on' : '') . '" href="?p=texts&tab=steps#steps">Шаги подключения</a></div>';

    /* FAQ */
    $editFaq = $tab === 'faq' && $editId ? Db::one('SELECT * FROM faq WHERE id=?', [$editId]) : null;
    $b .= '<div class="card" id="faq"><h3>Частые вопросы</h3><table>';
    foreach (Db::all('SELECT * FROM faq ORDER BY sort,id') as $f) {
        $b .= '<tr><td style="max-width:520px"><b>' . e($f['q']) . '</b><br><small>' . e(mb_substr($f['a'], 0, 160)) . '…</small></td>'
            . '<td class="right"><a class="btn sm" href="?p=texts&tab=faq&edit=' . (int)$f['id'] . '">Изменить</a> ' . delForm('faq-delete', (int)$f['id']) . '</td></tr>';
    }
    $b .= '</table>'
        . '<form method="post" action="/admin/?a=faq-save" style="margin-top:12px">' . csrf()
        . '<input type="hidden" name="id" value="' . (int)($editFaq['id'] ?? 0) . '">'
        . area('q', 'Вопрос', (string)($editFaq['q'] ?? ''), 2)
        . area('a', 'Ответ', (string)($editFaq['a'] ?? ''), 4)
        . '<div class="row">' . fld('sort', 'Порядок', (string)($editFaq['sort'] ?? 0), 'number')
        . '<button class="btn" type="submit">' . ($editFaq ? 'Сохранить вопрос' : '+ Добавить вопрос') . '</button></div></form></div>';

    /* Инструкции */
    $editI = $tab === 'instr' && $editId ? Db::one('SELECT * FROM instructions WHERE id=?', [$editId]) : null;
    $b .= '<div class="card" id="instr"><h3>Инструкции для абонентов</h3><table>';
    foreach (Db::all('SELECT * FROM instructions ORDER BY sort,id') as $x) {
        $cnt = count(json_decode((string)$x['steps'], true) ?: []);
        $b .= '<tr><td><b>' . e($x['title']) . '</b> <small>(' . $cnt . ' шагов)</small></td>'
            . '<td class="right"><a class="btn sm" href="?p=texts&tab=instr&edit=' . (int)$x['id'] . '">Изменить</a> ' . delForm('instr-delete', (int)$x['id']) . '</td></tr>';
    }
    $b .= '</table><form method="post" action="/admin/?a=instr-save" style="margin-top:12px">' . csrf()
        . '<input type="hidden" name="id" value="' . (int)($editI['id'] ?? 0) . '">'
        . fld('title', 'Название инструкции', (string)($editI['title'] ?? ''), 'text', 'required')
        . area('steps', 'Шаги (каждый с новой строки)', implode("\n", json_decode((string)($editI['steps'] ?? '[]'), true) ?: []), 8)
        . '<div class="row">' . fld('sort', 'Порядок', (string)($editI['sort'] ?? 0), 'number')
        . '<button class="btn" type="submit">' . ($editI ? 'Сохранить' : '+ Добавить инструкцию') . '</button></div></form></div>';

    /* Оплата */
    $editP = $tab === 'pay' && $editId ? Db::one('SELECT * FROM pay_methods WHERE id=?', [$editId]) : null;
    $b .= '<div class="card" id="pay"><h3>Способы оплаты</h3><table>';
    foreach (Db::all('SELECT * FROM pay_methods ORDER BY sort,id') as $x) {
        $b .= '<tr><td><b>' . e($x['title']) . '</b><br><small>' . e(mb_substr($x['txt'], 0, 140)) . '</small></td>'
            . '<td class="right"><a class="btn sm" href="?p=texts&tab=pay&edit=' . (int)$x['id'] . '">Изменить</a> ' . delForm('pay-delete', (int)$x['id']) . '</td></tr>';
    }
    $b .= '</table><form method="post" action="/admin/?a=pay-save" style="margin-top:12px">' . csrf()
        . '<input type="hidden" name="id" value="' . (int)($editP['id'] ?? 0) . '">'
        . fld('title', 'Способ', (string)($editP['title'] ?? ''), 'text', 'required')
        . area('txt', 'Описание', (string)($editP['txt'] ?? ''), 3)
        . '<div class="row">' . fld('sort', 'Порядок', (string)($editP['sort'] ?? 0), 'number')
        . '<button class="btn" type="submit">' . ($editP ? 'Сохранить' : '+ Добавить') . '</button></div></form></div>';

    /* Шаги */
    $editS = $tab === 'steps' && $editId ? Db::one('SELECT * FROM connect_steps WHERE id=?', [$editId]) : null;
    $b .= '<div class="card" id="steps"><h3>Шаги подключения</h3><table>';
    foreach (Db::all('SELECT * FROM connect_steps ORDER BY sort,id') as $x) {
        $b .= '<tr><td><b>' . e($x['title']) . '</b><br><small>' . e(mb_substr($x['txt'], 0, 140)) . '</small></td>'
            . '<td class="right"><a class="btn sm" href="?p=texts&tab=steps&edit=' . (int)$x['id'] . '">Изменить</a> ' . delForm('steps-delete', (int)$x['id']) . '</td></tr>';
    }
    $b .= '</table><form method="post" action="/admin/?a=steps-save" style="margin-top:12px">' . csrf()
        . '<input type="hidden" name="id" value="' . (int)($editS['id'] ?? 0) . '">'
        . fld('title', 'Шаг', (string)($editS['title'] ?? ''), 'text', 'required')
        . area('txt', 'Описание', (string)($editS['txt'] ?? ''), 3)
        . '<div class="row">' . fld('sort', 'Порядок', (string)($editS['sort'] ?? 0), 'number')
        . '<button class="btn" type="submit">' . ($editS ? 'Сохранить' : '+ Добавить') . '</button></div></form></div>';

    layout('Тексты и списки', $b, $user, 'texts');
    exit;
}

/* ----------------------------------------------------------- ВАКАНСИИ -- */
if ($page === 'vacancies') {
    $items = Db::all('SELECT * FROM vacancies ORDER BY sort,id');
    $e = $editId ? Db::one('SELECT * FROM vacancies WHERE id=?', [$editId]) : (isset($_GET['edit']) ? [] : null);
    $b = '';
    if ($e !== null) {
        $lst = static fn(?string $j): string => implode("\n", json_decode((string)$j, true) ?: []);
        $b .= '<div class="card"><h3>' . ($editId ? 'Вакансия #' . $editId : 'Новая вакансия') . '</h3>'
            . '<form method="post" action="/admin/?a=vac-save">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)($e['id'] ?? 0) . '">'
            . '<div class="row">' . fld('title', 'Должность', (string)($e['title'] ?? ''), 'text', 'required') . fld('sub', 'Подзаголовок', (string)($e['sub'] ?? '')) . '</div>'
            . '<div class="row">' . fld('salary', 'Зарплата', (string)($e['salary'] ?? '')) . fld('schedule', 'График', (string)($e['schedule'] ?? ''))
            . fld('employment', 'Трудоустройство', (string)($e['employment'] ?? '')) . fld('training', 'Обучение', (string)($e['training'] ?? '')) . '</div>'
            . area('intro', 'Кого мы ищем', (string)($e['intro'] ?? ''), 3)
            . area('duties', 'Обязанности (по строке)', $lst($e['duties'] ?? ''), 6)
            . area('requirements', 'Требования (по строке)', $lst($e['requirements'] ?? ''), 6)
            . area('conditions', 'Условия (по строке)', $lst($e['conditions'] ?? ''), 6)
            . area('apply_note', 'Как откликнуться', (string)($e['apply_note'] ?? ''), 2)
            . '<div class="row">' . chk('active', 'Активна (показывается на сайте)', !isset($e['active']) || !empty($e['active']))
            . fld('sort', 'Порядок', (string)($e['sort'] ?? 0), 'number')
            . '<span class="grow"></span><button class="btn" type="submit">Сохранить</button> <a class="btn g" href="' . aurl('vacancies') . '">Отмена</a></div></form></div>';
    } else {
        $b .= '<p><a class="btn" href="' . aurl('vacancies', ['edit' => 0]) . '">+ Добавить вакансию</a></p><div class="card"><table><tr><th>Должность</th><th>Зарплата</th><th>Статус</th><th></th></tr>';
        foreach ($items as $v) {
            $b .= '<tr><td><b>' . e($v['title']) . '</b><br><small>' . e($v['sub']) . '</small></td><td>' . e($v['salary']) . '</td>'
                . '<td>' . ($v['active'] ? '<span class="badge ok">открыта</span>' : '<span class="badge mu">закрыта</span>') . '</td>'
                . '<td class="right"><a class="btn sm" href="' . aurl('vacancies', ['edit' => $v['id']]) . '">Изменить</a> ' . delForm('vac-delete', (int)$v['id']) . '</td></tr>';
        }
        $b .= '</table></div>';
    }
    layout('Вакансии', $b, $user, 'vacancies');
    exit;
}

/* -------------------------------------------------------------- МЕДИА -- */
if ($page === 'media') {
    $kind = (string)($_GET['kind'] ?? '');
    $sql = "SELECT * FROM media" . ($kind === 'image' || $kind === 'doc' ? " WHERE kind=" . Db::pdo()->quote($kind) : '') . " ORDER BY id DESC LIMIT 500";
    $items = Db::all($sql);

    $b = '<div class="card"><h3>Загрузка файлов</h3>'
        . '<form method="post" action="/admin/?a=media-upload" enctype="multipart/form-data" id="upf">' . csrf()
        . '<div class="drop" id="drop">Перетащите файлы сюда или нажмите — изображения (jpg, png, webp, svg…) и документы (pdf, doc, xls, zip…)</div>'
        . '<input type="file" name="files[]" multiple class="hidden" id="fin">'
        . '<p class="row" style="margin-top:10px"><button class="btn" type="submit">Загрузить</button>'
        . '<span class="mut" id="fnames"></span></p></form></div>';

    $b .= '<div class="tabs"><a class="' . ($kind === '' ? 'on' : '') . '" href="' . aurl('media') . '">Все</a>'
        . '<a class="' . ($kind === 'image' ? 'on' : '') . '" href="' . aurl('media', ['kind' => 'image']) . '">Изображения</a>'
        . '<a class="' . ($kind === 'doc' ? 'on' : '') . '" href="' . aurl('media', ['kind' => 'doc']) . '">Документы</a></div>';

    $b .= '<div class="mgrid">';
    foreach ($items as $m) {
        $url = '/uploads/' . rawurlencode($m['filename']);
        $thumb = $m['kind'] === 'image'
            ? '<img src="' . e($url) . '" alt="" loading="lazy">'
            : '<div class="doc">📄</div>';
        $b .= '<div class="mitem">' . $thumb . '<div class="mi-b">'
            . '<b title="' . e($m['orig_name']) . '">' . e($m['title'] ?: $m['filename']) . '</b>'
            . '<small>' . e(number_format((int)$m['size'] / 1024)) . ' КБ · ' . e(date('d.m.Y', strtotime($m['uploaded_at']))) . '</small>'
            . '<div class="row" style="margin-top:6px;gap:4px">'
            . '<a class="btn g sm" href="' . e($url) . '" target="_blank">Открыть</a>'
            . '<button class="btn g sm" type="button" onclick="copyUrl(\'' . e($url) . '\')">URL</button>'
            . delForm('media-delete', (int)$m['id'], 'Удалить файл с сервера?') . '</div></div></div>';
    }
    $b .= '</div>';

    $b .= '<script>const d=document.getElementById("drop"),fi=document.getElementById("fin");'
        .'if(d){d.onclick=()=>fi.click();fi.onchange=()=>document.getElementById("fnames").textContent=fi.files.length+" файл(ов) выбрано";'
        .'["dragover","dragleave","drop"].forEach(ev=>d.addEventListener(ev,e=>{e.preventDefault();d.classList.toggle("over",ev==="dragover");'
        .'if(ev==="drop"){fi.files=e.dataTransfer.files;d.classList.remove("over");document.getElementById("fnames").textContent=fi.files.length+" файл(ов) выбрано"}}));}'
        .'function copyUrl(u){navigator.clipboard.writeText(location.origin+u).then(()=>alert("Ссылка скопирована: "+u))}</script>';
    layout('Медиатека', $b, $user, 'media');
    exit;
}

/* ---------------------------------------------------------- ДОКУМЕНТЫ -- */
if ($page === 'docs') {
    $edit = $editId ? Db::one('SELECT * FROM docs WHERE id=?', [$editId]) : (isset($_GET['edit']) ? [] : null);
    $b = '';
    if ($edit !== null) {
        $b .= '<div class="card"><h3>' . ($editId ? 'Документ #' . $editId : 'Новый документ') . '</h3>'
            . '<form method="post" action="/admin/?a=docs-save" enctype="multipart/form-data">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '">'
            . fld('title', 'Название', (string)($edit['title'] ?? ''), 'text', 'required')
            . fld('url', 'Ссылка (если внешний PDF) или загрузите файл ниже', (string)($edit['url'] ?? ''), 'url')
            . '<div class="row" style="margin-top:10px"><div class="f1"><label>Загрузить файл (pdf, doc, zip…)</label><input type="file" name="doc"></div>'
            . fld('sort', 'Порядок', (string)($edit['sort'] ?? 0), 'number')
            . '<button class="btn" type="submit">Сохранить</button> <a class="btn g" href="' . aurl('docs') . '">Отмена</a></div></form></div>';
    }
    $b .= '<p>' . ($edit === null ? '<a class="btn" href="' . aurl('docs', ['edit' => 0]) . '">+ Добавить документ</a>' : '') . '</p>';
    $b .= '<div class="card"><table><tr><th>Название</th><th>Ссылка</th><th></th></tr>';
    foreach (Db::all('SELECT * FROM docs ORDER BY sort,id') as $d) {
        $b .= '<tr><td><b>' . e($d['title']) . '</b></td><td class="mono" style="word-break:break-all">' . e($d['url']) . '</td>'
            . '<td class="right"><a class="btn g sm" href="' . e($d['url']) . '" target="_blank">↗</a> '
            . '<a class="btn sm" href="' . aurl('docs', ['edit' => $d['id']]) . '">Изменить</a> ' . delForm('docs-delete', (int)$d['id']) . '</td></tr>';
    }
    $b .= '</table></div>';
    layout('Документы', $b, $user, 'docs');
    exit;
}

/* -------------------------------------------------------------- ЗАЯВКИ - */
if ($page === 'leads') {
    $st = (string)($_GET['status'] ?? '');
    $where = in_array($st, ['new', 'in_work', 'done', 'archived'], true) ? "WHERE status=" . Db::pdo()->quote($st) : '';
    $items = Db::all("SELECT * FROM leads $where ORDER BY created_at DESC LIMIT 300");
    $badges = ['new' => ['wn', 'новая'], 'in_work' => ['mu', 'в работе'], 'done' => ['ok', 'выполнена'], 'archived' => ['mu', 'архив']];

    $b = '<div class="tabs"><a class="' . ($st === '' ? 'on' : '') . '" href="' . aurl('leads') . '">Все</a>';
    foreach ($badges as $k => [$cls, $lbl]) {
        $n = (int)Db::val('SELECT COUNT(*) FROM leads WHERE status=?', [$k]);
        $b .= '<a class="' . ($st === $k ? 'on' : '') . '" href="' . aurl('leads', ['status' => $k]) . '">' . $lbl . ' (' . $n . ')</a>';
    }
    $b .= '</div><div class="card"><table><tr><th>Дата</th><th>Контакты</th><th>Адрес</th><th>Тариф / комментарий</th><th>Статус</th><th></th></tr>';
    foreach ($items as $l) {
        [$cls, $lbl] = $badges[$l['status']] ?? ['mu', $l['status']];
        $b .= '<tr><td class="mono">' . e(date('d.m.Y H:i', strtotime($l['created_at']))) . '<br><small>IP ' . e($l['ip']) . '</small></td>'
            . '<td><b>' . e($l['name']) . '</b><br><a href="tel:' . e(preg_replace('~\D~', '', $l['phone'])) . '">' . e($l['phone']) . '</a></td>'
            . '<td>' . e($l['addr']) . '</td>'
            . '<td><small>' . e($l['tariff']) . ($l['comment'] ? '<br>💬 ' . e($l['comment']) : '') . '</small></td>'
            . '<td><span class="badge ' . $cls . '">' . $lbl . '</span></td>'
            . '<td class="right"><form method="post" action="/admin/?a=leads-status" style="display:inline">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)$l['id'] . '">'
            . '<select name="status" onchange="this.form.submit()">'
            . '<option value="new"' . ($l['status'] === 'new' ? ' selected' : '') . '>новая</option>'
            . '<option value="in_work"' . ($l['status'] === 'in_work' ? ' selected' : '') . '>в работе</option>'
            . '<option value="done"' . ($l['status'] === 'done' ? ' selected' : '') . '>выполнена</option>'
            . '<option value="archived"' . ($l['status'] === 'archived' ? ' selected' : '') . '>архив</option></select></form> '
            . delForm('leads-delete', (int)$l['id'], 'Удалить заявку?') . '</td></tr>';
    }
    $b .= '</table></div>';
    $b .= '<form method="post" action="/admin/?a=leads-clear" onsubmit="return confirm(\'Очистить архив заявок?\')">' . csrf()
        . '<button class="btn dn" type="submit">Очистить архив</button></form>';
    layout('Заявки с сайта', $b, $user, 'leads');
    exit;
}

/* ----------------------------------------------------------- НАСТРОЙКИ - */
if ($page === 'settings') {
    $s = Db::settingsMap();
    $sv = static fn(string $k, string $d = ''): string => e($s[$k] ?? $d);
    $si = static fn(string $k): string => 'name="set[' . $k . ']"';

    $phones = [];
    foreach ($s as $k => $v) if (str_starts_with($k, 'phone.')) { $p = json_decode($v, true); if (is_array($p)) $phones[] = $p; }
    usort($phones, static fn($a, $b) => 0);
    $hours = [];
    foreach ($s as $k => $v) if (str_starts_with($k, 'hour.')) { $h = json_decode($v, true); if (is_array($h)) $hours[] = $h; }

    $b = '<div class="card"><h3>Общее</h3><form method="post" action="/admin/?a=settings-save">' . csrf()
        . '<div class="row">'
        . '<div class="f1"><label>Название компании</label><input type="text" ' . $si('site.name') . ' value="' . $sv('site.name', 'Студия НОВА') . '"></div>'
        . '<div class="f1"><label>Юридическое название (подвал)</label><input type="text" ' . $si('site.legal') . ' value="' . $sv('site.legal') . '"></div>'
        . '<div class="f1"><label>Город</label><input type="text" ' . $si('site.city') . ' value="' . $sv('site.city') . '"></div></div>'
        . '<div class="row">'
        . '<div class="f1"><label>Слоган / tagline</label><input type="text" ' . $si('site.tagline') . ' value="' . $sv('site.tagline') . '"></div>'
        . '<div class="f1"><label>Базовый URL (для canonical/sitemap)</label><input type="url" ' . $si('site.base') . ' value="' . $sv('site.base') . '"></div></div>'
        . '<div class="row">'
        . '<div class="f1"><label>Личный кабинет (ссылка)</label><input type="url" ' . $si('site.cabinet') . ' value="' . $sv('site.cabinet') . '"></div>'
        . '<div class="f1"><label>Старый сайт (ссылка)</label><input type="url" ' . $si('site.old') . ' value="' . $sv('site.old') . '"></div>'
        . '<div class="f1"><label>Часовой пояс</label><input type="text" ' . $si('site.tz') . ' value="' . $sv('site.tz', 'Asia/Kamchatka') . '"></div></div>'
        . '<div class="row" style="margin-top:8px">'
        . '<span class="check"><input type="checkbox" id="dbg" name="set[site.debug]" value="1"' . (($s['site.debug'] ?? '') === '1' ? ' checked' : '') . '><label for="dbg">Режим отладки (noindex + ошибки)</label></span>'
        . '<span class="check"><input type="checkbox" id="snw" name="set[site.snow]" value="1"' . (($s['site.snow'] ?? '1') === '1' ? ' checked' : '') . '><label for="snw">Снежинки зимой 🌨</label></span></div>'
        . '<p><button class="btn" type="submit">Сохранить общее</button></p></form></div>';

    $b .= '<div class="card" id="contacts"><h3>Контакты компании</h3><form method="post" action="/admin/?a=settings-save">' . csrf()
        . '<div class="row">'
        . '<div class="f1"><label>Юридический адрес</label><input type="text" ' . $si('company.address') . ' value="' . $sv('company.address') . '"></div>'
        . '<div class="f1"><label>E-mail поддержки</label><input type="email" ' . $si('company.email') . ' value="' . $sv('company.email') . '"></div></div>'
        . '<div class="row">'
        . '<div class="f1"><label>MAX — отображаемый номер</label><input type="text" ' . $si('max.label') . ' value="' . $sv('max.label') . '"></div>'
        . '<div class="f1"><label>MAX — ссылка на чат</label><input type="url" ' . $si('max.url') . ' value="' . $sv('max.url') . '"></div></div>'
        . area('set[max.note]', 'Примечание про MAX (если чат не открылся…)', (string)($s['max.note'] ?? ''), 2)
        . '<p><button class="btn" type="submit">Сохранить контакты</button></p></form></div>';

    $b .= '<div class="card"><h3>2ГИС — карточка компании</h3><form method="post" action="/admin/?a=settings-save">' . csrf()
        . '<p class="mut">Виджет «Мы в 2ГИС», чип в шапке сайта и ссылки на карту строятся из этих настроек. Ссылку берите из адресной строки карточки вашей организации.</p>'
        . '<div class="row">'
        . '<div class="f1"><label>Ссылка на карточку в 2ГИС</label><input type="url" ' . $si('gis2.url') . ' value="' . $sv('gis2.url', 'https://2gis.ru/elizovo/firm/70000001006617806') . '"></div>'
        . '<div class="f1"><label>ID организации (из ссылки)</label><input type="text" ' . $si('gis2.org_id') . ' value="' . $sv('gis2.org_id', '70000001006617806') . '"></div>'
        . '<div class="f1"><label>Город в 2ГИС (латиницей)</label><input type="text" ' . $si('gis2.city') . ' value="' . $sv('gis2.city', 'elizovo') . '"></div></div>'
        . '<div class="row">'
        . '<span class="check"><input type="checkbox" id="g_en" name="set[gis2.enabled]" value="1"' . (($s['gis2.enabled'] ?? '1') === '1' ? ' checked' : '') . '><label for="g_en">Включить интеграцию с 2ГИС</label></span>'
        . '<span class="check"><input type="checkbox" id="g_bd" name="set[gis2.badge]" value="1"' . (($s['gis2.badge'] ?? '1') === '1' ? ' checked' : '') . '><label for="g_bd">Чип «Мы в 2ГИС» в шапке</label></span>'
        . '<span class="check"><input type="checkbox" id="g_wg" name="set[gis2.widget]" value="1"' . (($s['gis2.widget'] ?? '0') === '1' ? ' checked' : '') . '><label for="g_wg">Виджет оценок (iframe 2ГИС)</label></span>'
        . '<span class="check"><input type="checkbox" id="g_ml" name="set[gis2.map_link]" value="1"' . (($s['gis2.map_link'] ?? '1') === '1' ? ' checked' : '') . '><label for="g_ml">Населённые пункты → поиск на карте 2ГИС</label></span></div>'
        . area('set[gis2.rating_note]', 'Подпись у кнопки «Оценить в 2ГИС»', (string)($s['gis2.rating_note'] ?? ''), 2)
        . '<p><button class="btn" type="submit">Сохранить 2ГИС</button></p></form></div>';

    $b .= '<div class="card"><h3>Телефоны</h3>'
        . '<div id="phones"></div>'
        . '<div class="row" style="margin-top:10px"><button class="btn g sm" type="button" onclick="addPhone()">+ Телефон</button></div>'
        . '<form method="post" action="/admin/?a=phones-save" style="margin-top:12px">' . csrf()
        . '<input type="hidden" name="phones_json" id="phonesJson">'
        . '<button class="btn" type="submit" onclick="collectPhones()">Сохранить телефоны</button></form></div>';

    $b .= '<div class="card"><h3>График работы</h3><div id="hours"></div>'
        . '<div class="row" style="margin-top:10px"><button class="btn g sm" type="button" onclick="addHour()">+ Строка</button></div>'
        . '<form method="post" action="/admin/?a=hours-save" style="margin-top:12px">' . csrf()
        . '<input type="hidden" name="hours_json" id="hoursJson">'
        . '<button class="btn" type="submit" onclick="collectHours()">Сохранить график</button></form></div>';

    $b .= '<script>window.PHONES=' . json_encode(array_values($phones), JSON_UNESCAPED_UNICODE)
        . ';window.HOURS=' . json_encode(array_values($hours), JSON_UNESCAPED_UNICODE) . ';'
        . 'function addPhone(p){p=p||{label:"",tel:"",note:""};const d=document.createElement("div");d.className="row";d.style.marginTop="8px";'
        .'d.innerHTML=\'<div class="f1"><label>Отображение</label><input class="pl" value="\'+esc(p.label)+\'"></div>\'+\'<div class="f1"><label>Формат tel:</label><input class="pt" value="\'+esc(p.tel)+\'"></div>\'+\'<div class="f1"><label>Подпись</label><input class="pn" value="\'+esc(p.note||"")+\'"></div>\'+\'<button type="button" class="btn dn sm" onclick="this.parentNode.remove()">✕</button>\';'
        .'document.getElementById("phones").appendChild(d)}'
        .'function esc(s){return String(s||"").replace(/"/g,"&quot;")}'
        .'function collectPhones(){const out=[];document.querySelectorAll("#phones .row").forEach(r=>{out.push({label:r.querySelector(".pl").value,tel:r.querySelector(".pt").value,note:r.querySelector(".pn").value})});document.getElementById("phonesJson").value=JSON.stringify(out)}'
        .'function addHour(h){h=h||["",""];const d=document.createElement("div");d.className="row";d.style.marginTop="8px";'
        .'d.innerHTML=\'<div class="f1"><label>День</label><input class="hl" value="\'+esc(h[0])+\'"></div>\'+\'<div class="f1"><label>Часы</label><input class="hr" value="\'+esc(h[1])+\'"></div>\'+\'<button type="button" class="btn dn sm" onclick="this.parentNode.remove()">✕</button>\';'
        .'document.getElementById("hours").appendChild(d)}'
        .'function collectHours(){const out=[];document.querySelectorAll("#hours .row").forEach(r=>{out.push([r.querySelector(".hl").value,r.querySelector(".hr").value])});document.getElementById("hoursJson").value=JSON.stringify(out)}'
        .'PHONES.forEach(addPhone);if(!PHONES.length)addPhone();HOURS.forEach(addHour);if(!HOURS.length){addHour(["Пн–Пт",""]);}\n'
        .'HOURS.length||addHour();</script>';

    layout('Настройки сайта', $b, $user, 'settings');
    exit;
}

/* -------------------------------------------------------- ПОЛЬЗОВАТЕЛИ */
if ($page === 'users') {
    $b = '';
    if (isset($_GET['new']) || $editId) {
        $u2 = $editId ? Db::one('SELECT * FROM users WHERE id=?', [$editId]) : [];
        $b .= '<div class="card"><h3>' . ($editId ? 'Пользователь #' . $editId : 'Новый пользователь') . '</h3>'
            . '<form method="post" action="/admin/?a=users-save">' . csrf()
            . '<input type="hidden" name="id" value="' . (int)($u2['id'] ?? 0) . '">'
            . '<div class="row">' . fld('login', 'Логин', (string)($u2['login'] ?? ''), 'text', 'required')
            . fld('name', 'Имя', (string)($u2['name'] ?? ''))
            . '<div class="f1"><label>Роль</label><select name="role"><option value="admin"' . (($u2['role'] ?? '') === 'admin' ? ' selected' : '') . '>Администратор</option><option value="editor"' . (($u2['role'] ?? '') === 'editor' ? ' selected' : '') . '>Редактор</option></select></div>'
            . fld('pass', ($editId ? 'Новый пароль (пусто = без изменений)' : 'Пароль'), '', 'password', ($editId ? '' : 'required minlength="8"'))
            . '</div><p><button class="btn" type="submit">Сохранить</button> <a class="btn g" href="' . aurl('users') . '">Отмена</a></p></form></div>';
    }
    $b .= '<p>' . ($isAdmin ? '<a class="btn" href="' . aurl('users', ['new' => 1]) . '">+ Добавить пользователя</a>' : '<span class="mut">Только администратор может управлять пользователями.</span>') . '</p>';
    $b .= '<div class="card"><table><tr><th>Логин</th><th>Имя</th><th>Роль</th><th>Последний вход</th><th></th></tr>';
    foreach (Db::all('SELECT * FROM users ORDER BY id') as $u2) {
        $b .= '<tr><td class="mono">' . e($u2['login']) . '</td><td>' . e($u2['name']) . '</td>'
            . '<td>' . ($u2['role'] === 'admin' ? '<span class="badge er">админ</span>' : '<span class="badge mu">редактор</span>') . '</td>'
            . '<td class="mono">' . e($u2['last_login'] ? date('d.m.Y H:i', strtotime($u2['last_login'])) : '—') . '</td>'
            . '<td class="right">' . ($isAdmin ? '<a class="btn sm" href="' . aurl('users', ['edit' => $u2['id']]) . '">Изменить</a> ' . delForm('users-delete', (int)$u2['id'], 'Удалить пользователя?') : '') . '</td></tr>';
    }
    $b .= '</table></div>';
    layout('Пользователи', $b, $user, 'users');
    exit;
}

/* -------------------------------------------------------------- ПРОФИЛЬ */
if ($page === 'profile') {
    $b = '<div class="card" style="max-width:560px"><h3>Мой профиль</h3>'
        . '<form method="post" action="/admin/?a=profile">' . csrf()
        . fld('name', 'Отображаемое имя', (string)$user['name'])
        . fld('oldpass', 'Текущий пароль (для смены)', '', 'password')
        . fld('pass', 'Новый пароль (мин. 8 символов, пусто = без изменений)', '', 'password')
        . '<p><button class="btn" type="submit">Сохранить</button></p></form></div>';
    layout('Профиль', $b, $user, '');
    exit;
}

/* --------------------------------------------------------- ОБСЛУЖИВАНИЕ */
if ($page === 'tools') {
    $b = '<div class="grid g2">'
        . '<div class="card"><h3>База данных</h3><p>' . ($dbOk ? '<span class="badge ok">подключена</span>' : '<span class="badge er">нет связи</span>') . '</p>'
        . '<p class="mut">Конфигурация: <code>config/database.php</code>. Учётная запись MySQL: <code>' . e(Db::conf()['user'] ?? '?') . '</code>, база <code>' . e(Db::conf()['name'] ?? '?') . '</code>.</p>'
        . '<form method="post" action="/admin/?a=install-run">' . csrf()
        . '<button class="btn" type="submit" onclick="return confirm(\'Создать таблицы и перенести контент набросков? Существующие данные не перезаписываются.\')">Установить / дополнить базу из набросков</button></form></div>'
        . '<div class="card"><h3>Кэш</h3><p class="mut">После правок контента очистите кэш страниц, чтобы изменения сразу попали на сайт.</p>'
        . '<form method="post" action="/admin/?a=cache-clear">' . csrf() . '<button class="btn g" type="submit">Очистить кэш</button></form></div>'
        . '<div class="card"><h3>Экспорт контента</h3><p class="mut">Резервная копия всего контента в JSON (страницы, новости, тарифы, покрытие…).</p>'
        . '<a class="btn g" href="/admin/?a=export">Скачать JSON</a></div>'
        . '<div class="card"><h3>Сервер</h3><p class="mut">Проверьте правила переадресации для ЧПУ.</p>'
        . '<a class="btn g" href="/admin/?a=htaccess" target="_blank">Показать .htaccess</a></div></div>';
    layout('Обслуживание', $b, $user, 'tools');
    exit;
}

http_response_code(404);
layout('Не найдено', '<div class="card">Раздел не найден. <a href="' . aurl() . '">На дашборд</a></div>', $user);
