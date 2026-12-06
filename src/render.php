<?php
declare(strict_types=1);
/* Хелперы и блоки контента сайта «Студия НОВА». */

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($n): string { return number_format((float)$n, 0, '', ' ') . ' ₽'; }
function num($n): string { return number_format((float)$n, 0, '', ' '); }
function dmy(string $s): string { $t = strtotime($s); return $t ? date('d.m.Y', $t) : $s; }
function ic(string $id, string $cls = 'i'): string { return '<svg class="' . e($cls) . '" aria-hidden="true"><use href="#' . e($id) . '"/></svg>'; }
function ext(string $url): string { return preg_match('~^(https?://|tel:|mailto:)~i', $url) ? ' target="_blank" rel="noopener"' : ''; }
function plural(int $n, string $a, string $b, string $c): string {
    $m = $n % 100; $d = $n % 10;
    if ($m > 10 && $m < 20) return $c;
    if ($d > 1 && $d < 5) return $b;
    if ($d === 1) return $a;
    return $c;
}

/** Разрешённый подмножество HTML для блоков «html» и rich-текста. */
function safeHtml(string $s): string
{
    $allowed = '<p><br><b><strong><i><em><u><s><a><ul><ol><li><h2><h3><h4><blockquote><table><thead><tbody><tr><td><th><img><span><div><hr><code><pre>';
    $s = strip_tags($s, $allowed);
    /* вырезаем обработчики событий и javascript: в оставшихся тегах */
    $s = preg_replace('~<(\w+)\b([^>]*)>~iu', static function ($m) {
        $attrs = preg_replace('~\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $m[2]);
        $attrs = preg_replace('~(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*\2~i', '$1="#"', (string)$attrs);
        return '<' . $m[1] . $attrs . '>';
    }, $s) ?? $s;
    return $s;
}

function tpl(string $name, array $vars = []): string {
    global $ROOT, $CFG, $DATA;
    $file = $ROOT . '/templates/' . $name . '.php';
    if (!is_file($file)) return '';
    $vars += ['CFG' => $CFG, 'DATA' => $DATA];
    extract($vars, EXTR_SKIP);
    ob_start(); include $file;
    return (string)ob_get_clean();
}

/* ---------------------------------------------------- мессенджеры (MAX) */
require_once __DIR__ . '/Messengers.php';

function maxUrl(): string { $u = Messengers::primaryUrl(); return $u !== '' ? $u : 'https://max.ru/'; }
function maxReady(): bool { return trim((string)(Messengers::cfg()['max']['url'] ?? '')) !== ''; }
function maxText(array $r): string {
    $l = ['Заявка на подключение — Студия НОВА'];
    foreach (['name' => 'Имя', 'phone' => 'Телефон', 'addr' => 'Адрес', 'tariff' => 'Тариф', 'comment' => 'Комментарий'] as $k => $t) {
        if (!empty($r[$k])) $l[] = $t . ': ' . (string)$r[$k];
    }
    return implode("\n", $l);
}
/** Блок «Написать нам»: виджет выбора мессенджера (MAX / Telegram / звонок). */
function maxcard(): string
{
    global $CFG;
    $m = Messengers::cfg();
    $note = trim((string)($m['max']['note'] ?? ''));
    return Messengers::widget(['p' => 'Откроется выбранный чат — текст сообщения уже подготовлен и скопирован.'
                                    . ($note !== '' ? ' ' . $note : ''),
                               'preset' => "Здравствуйте! Хочу подключить услуги «Студии НОВА». Мой адрес: ",
                               'note'   => $note ?: 'Не хотите ждать ответа? Позвоните на круглосуточную поддержку.']);
}

/* Плавающая кнопка «Написать в MAX» — появляется после прокрутки, не мешает
   чтению, ведёт напрямую в официальный чат компании (deep-link max.ru). */
function floatMax(): string
{
    $u = trim((string)(Messengers::cfg()['max']['url'] ?? ''));
    if ($u === '') return '';
    return '<a class="fm" id="fm" href="' . e($u) . '" target="_blank" rel="noopener" aria-label="Написать в MAX">'
         . '<span class="fm-ic">' . ic('i-bolt') . '</span><span class="fm-t">Написать в MAX</span></a>';
}

/* ------------------------------------------- главный блок-визитка (home) */
function masthead(): string {
    global $DATA, $CFG;
    $v = (array)$DATA['company_card'];
    $o = '<section class="masthead">'
       . '<div class="mh-bg" aria-hidden="true"><div class="sky"></div><div class="au a1"></div><div class="au a2"></div>';
    if (!empty($CFG['snow'])) $o .= '<canvas id="snow"></canvas>';
    $o .= '<svg class="orn" viewBox="0 0 200 200"><path d="M200 20a120 120 0 0 1-120 120" fill="none" stroke="#2AA9CF" stroke-width="10" stroke-linecap="round"/><path d="M200 52a88 88 0 0 1-88 88" fill="none" stroke="#FBD942" stroke-width="6" stroke-linecap="round" opacity=".8"/></svg>'
       . '<svg class="ridge" viewBox="0 0 1440 320" preserveAspectRatio="none">'
       . '<path fill="#0A4258" d="M0 250 120 210 210 235 330 150 400 190 520 118 610 175 720 140 840 200 960 160 1080 205 1200 170 1320 215 1440 190V320H0Z"/>'
       . '<path fill="#EAF4F6" opacity=".13" d="M520 118 494 142 512 138 528 148 546 140Z"/>'
       . '<path fill="#06334A" d="M0 275 160 245 280 268 420 205 520 245 660 215 800 255 940 225 1100 262 1260 235 1440 265V320H0Z"/>'
       . '<path fill="#02141D" d="M0 300 200 288 380 300 560 285 760 302 980 290 1200 303 1440 292V320H0Z"/>'
       . '</svg></div><div class="wrap mh-wrap">';

    $o .= '<span class="mh-badge rv">' . ic('i-bolt') . e($v['badge']) . '</span>'
       . '<div class="mh-grid"><div class="mh-main rv">'
       . '<h1>' . e($v['headline']) . ' <em>' . e($v['headline_em']) . '</em></h1>'
       . '<p class="mh-lead">' . e($v['lead']) . '</p>'
       . '<div class="mh-facts">';
    foreach ((array)$v['facts'] as $f) $o .= '<span>' . ic($f[0]) . e($f[1]) . '</span>';
    $o .= '</div><div class="mh-cta">'
        . '<a class="btn" href="/podklyuchenie">' . ic('i-check') . 'Оставить заявку на подключение</a>'
        . '<a class="btn g" href="#tarify">' . ic('i-globe') . 'Смотреть тарифы</a>'
        . '</div></div>';

    $o .= '<aside class="mh-card rv"><div class="mh-brand">'
        . '<img src="/assets/img/logo_white.svg" alt="' . e($CFG['name']) . '" height="46" onerror="this.onerror=null;this.src=\'/assets/img/icon.svg\'">'
        . '<div class="grow"><b>' . e($v['name']) . '</b><small>' . ic('i-pin') . e($v['place']) . '</small></div></div>'
        . '<div class="mh-dirs">';
    foreach ((array)$v['directions'] as $d) {
        $o .= '<div class="mh-dir"><span class="ic">' . ic($d[0]) . '</span>'
            . '<div class="grow"><b>' . e($d[1]) . '</b><p>' . e($d[2]) . '</p></div></div>';
    }
    $o .= '</div><nav class="mh-links" aria-label="Быстрые ссылки">';
    foreach ((array)$v['links'] as $l) $o .= '<a href="' . e($l[1]) . '">' . e($l[0]) . ic('i-chev') . '</a>';
    $o .= '</nav></aside></div></div></section>';
    return $o;
}

/* ------------------------------------------ визитка компании (страница) */
function visitka(): string {
    global $DATA, $CFG;
    $v = (array)$DATA['company_card'];
    $o = '<div class="visitka rv"><div class="vk-side">'
       . '<svg class="vk-orn" viewBox="0 0 200 200" aria-hidden="true"><path d="M200 20a120 120 0 0 1-120 120" fill="none" stroke="#2AA9CF" stroke-width="10" stroke-linecap="round"/><path d="M200 52a88 88 0 0 1-88 88" fill="none" stroke="#FBD942" stroke-width="6" stroke-linecap="round" opacity=".8"/></svg>'
       . '<img class="vk-logo" src="/assets/img/logo_white.svg" alt="' . e($CFG['name']) . '" height="52" onerror="this.onerror=null;this.src=\'/assets/img/icon.svg\'">'
       . '<span class="vk-badge">' . ic('i-bolt') . e($v['badge']) . '</span>'
       . '<h2>' . e($v['name']) . '</h2>'
       . '<p class="vk-place">' . ic('i-pin') . e($v['place']) . '</p>'
       . '<ul class="vk-facts">';
    foreach ((array)$v['facts'] as $f) $o .= '<li>' . ic($f[0]) . '<span>' . e($f[1]) . '</span></li>';
    $o .= '</ul></div><div class="vk-body">';
    foreach ((array)$v['directions'] as $d) {
        $o .= '<div class="vk-dir"><span class="ic">' . ic($d[0]) . '</span>'
            . '<div class="grow"><h3>' . e($d[1]) . '</h3><p>' . e($d[2]) . '</p></div></div>';
    }
    $o .= '<div class="vk-foot"><a class="btn" href="/podklyuchenie">' . ic('i-check') . 'Оставить заявку на подключение</a>'
        . '<a class="btn g" href="/internet/tarify/mkd">Смотреть тарифы' . ic('i-chev') . '</a></div>'
        . '</div></div>';
    return $o;
}

/* --------------------------------------------------------------- списки */
function lst(array $items, string $h = '', string $icon = 'i-check'): string {
    $o = $h !== '' ? '<h3>' . e($h) . '</h3>' : '';
    $o .= '<ul class="lst">';
    foreach ($items as $it) {
        if (is_array($it)) $o .= '<li>' . ic('i-doc') . '<a href="' . e($it[1]) . '"' . ext((string)$it[1]) . '>' . e($it[0]) . '</a></li>';
        else $o .= '<li>' . ic($icon) . '<span>' . e($it) . '</span></li>';
    }
    return $o . '</ul>';
}

function tbl(array $rows, string $h = '', string $note = ''): string {
    $o = $h !== '' ? '<h3>' . e($h) . '</h3>' : '';
    $o .= '<div class="tscroll"><table class="ptable"><tbody>';
    foreach ($rows as $r) $o .= '<tr><td>' . e($r[0]) . '</td><td class="num">' . e($r[1]) . '</td></tr>';
    $o .= '</tbody></table></div>';
    return $o . ($note !== '' ? '<p class="fnote">' . e($note) . '</p>' : '');
}

/* -------------------------------------------------------------- тарифы */
function tarifftabs(string $cur): string {
    $t = [
        ['mkd', '/internet/tarify/mkd', 'Квартиры', 'Многоквартирные дома'],
        ['private', '/internet/tarify/chastnyy-sektor', 'Частный сектор', 'Дома, коттеджи и СНТ'],
        ['biz', '/internet/tarify/yurlicam', 'Юрлицам', 'Организации и ИП'],
    ];
    $o = '<nav class="ttabs" aria-label="Тип подключения">';
    foreach ($t as $x) {
        $on = $x[0] === $cur;
        $o .= '<a class="ttab' . ($on ? ' on' : '') . '" href="' . e($x[1]) . '"' . ($on ? ' aria-current="page"' : '') . '>'
            . '<b>' . e($x[2]) . '</b><small>' . e($x[3]) . '</small></a>';
    }
    return $o . '</nav>';
}

function tariffCard(array $x, string $seg): string {
    $hit  = !empty($x['hit']);
    $tech = (string)($x['tech'] ?? '');
    $val  = $seg === 'private' ? ((string)$x['n'] . ' · частный сектор') : (string)$x['n'];
    $flag = $hit ? '<span class="tc-flag">' . ic('i-bolt') . 'Хит</span>'
                 : ($tech !== '' ? '<span class="tc-flag tech">' . e($tech) . '</span>' : '');
    $o = '<article class="tcard' . ($hit ? ' hit' : '') . ($tech !== '' ? ' tech' : '') . '">'
        . '<div class="tc-h"><span class="tc-name">' . e($x['n']) . '</span>' . $flag . '</div>'
        . '<div class="tc-speed"><span class="tc-ic globe">' . ic('i-globe') . '</span>'
        . '<b>' . (int)$x['speed'] . '</b><span class="u">Мбит/с</span></div>'
        . '<div class="tc-note">' . e($x['note'] ?? 'Безлимитный интернет') . '</div>'
        . '<div class="tc-line"></div>'
        . '<div class="tc-price"><span class="tc-ic rub">' . ic('i-rub') . '</span>'
        . '<b>' . num($x['price']) . '</b><span class="u">₽ / мес</span></div>'
        . '<ul class="tc-f"><li>' . ic('i-check') . '<span>Безлимитный трафик</span></li>'
        . '<li>' . ic('i-play') . '<span>Интерактивное ТВ</span></li>'
        . '<li>' . ic('i-clock') . '<span>Поддержка 24/7</span></li></ul>';
    if (!empty($x['tech_note'])) {
        $o .= '<div class="tc-tech">' . ic('i-info') . '<span>' . e($x['tech_note']) . '</span></div>';
    }
    return $o . '<a class="btn' . ($hit ? '' : ' g') . ' sm" href="/podklyuchenie?tariff=' . rawurlencode($val) . '">Подключить</a></article>';
}

function tariffs(string $seg = 'mkd'): string {
    global $DATA;
    $rows = (array)($DATA['tariffs'][$seg] ?? []);
    if (!$rows) {
        $s = (array)($DATA['segments'][$seg] ?? []);
        $btn = (array)($s['btn'] ?? ['Оставить заявку', '/podklyuchenie']);
        return '<div class="card bizcard rv">' . lst((array)($s['items'] ?? []), (string)($s['h'] ?? ''))
             . '<p class="fnote">' . e($s['p'] ?? '') . '</p>'
             . '<a class="btn sm" href="' . e($btn[1]) . '">' . e($btn[0]) . '</a></div>';
    }
    $o = '<div class="tgrid rv" style="--cols:' . count($rows) . '">';
    foreach ($rows as $x) $o .= tariffCard($x, $seg);
    return $o . '</div>';
}

function tariffnotes(): string {
    global $DATA;
    $o = '<div class="card rv" id="usloviya"><h3>Общие условия</h3><ul class="notes">';
    foreach ((array)$DATA['tariff_notes'] as $n) $o .= '<li>' . ic('i-info') . '<span>' . e($n) . '</span></li>';
    return $o . '</ul></div>';
}

/* --------------------------------------------------------- кабельное ТВ */
function ktvprices(): string {
    global $DATA; $k = $DATA['ktv'];
    return '<div class="pgrid rv">'
        . '<div class="pcard"><span class="p-ic">' . ic('i-tv') . '</span><div class="lbl">Квартиры</div>'
        . '<div class="p-val"><b>' . num($k['mkd']) . '</b><span>₽ / мес</span></div>'
        . '<p>Многоквартирные дома от 6 квартир. Более ' . (int)$k['channels'] . ' телеканалов.</p></div>'
        . '<div class="pcard"><span class="p-ic">' . ic('i-leaf') . '</span><div class="lbl">Частный сектор и СНТ</div>'
        . '<div class="p-val"><b>' . num($k['private']) . '</b><span>₽ / мес</span></div>'
        . '<p>Индивидуальные тарифные планы уточняйте у оператора.</p></div>'
        . '<div class="pcard"><span class="p-ic">' . ic('i-sl') . '</span><div class="lbl">Подключение</div>'
        . '<div class="p-val"><b>' . e($k['connect_elizovo']) . '</b><span>₽</span></div>'
        . '<p>Елизово, многоквартирные дома. Посёлки — ' . money($k['connect_villages']) . '. Частный сектор, СНТ и юрлица — по обследованию.</p></div>'
        . '</div>';
}

function ktvtables(): string {
    global $DATA; $k = $DATA['ktv'];
    return '<div class="card rv">' . tbl($k['works'], 'Работы мастера') . tbl($k['materials'], 'Материалы')
         . tbl($k['other'], 'Прочие услуги', 'Полные условия обслуживания — в офисе компании.') . '</div>';
}

/* ---------------------------------------------------- интерактивное ТВ */
function iptv(): string {
    global $DATA, $CFG;
    $i = (array)$DATA['iptv'];
    $o = '<div class="iptv rv">'
       . '<div class="iptv-h"><span class="iptv-app">' . ic('i-play') . e($i['app']) . '</span>'
       . '<div class="grow"><h3>Интерактивное телевидение</h3><p>' . e($i['lead']) . '</p></div></div>'
       . '<div class="fgrid">';
    foreach ((array)$i['features'] as $f) {
        $o .= '<div class="fcard"><span class="f-ic">' . ic($f[2]) . '</span>'
            . '<span class="grow"><b>' . e($f[0]) . '</b><small>' . e($f[1]) . '</small></span></div>';
    }
    $o .= '</div><div class="devs">';
    foreach ((array)$i['devices'] as $d) $o .= '<span class="dev">' . ic('i-check') . e($d) . '</span>';
    $o .= '</div>';
    if (!empty($i['box'])) $o .= '<div class="notebox">' . ic('i-tv') . '<span><b>Про приставку.</b> ' . e($i['box']) . '</span></div>';
    $o .= '<div class="warnbox">' . ic('i-alert') . '<span><b>Только в нашей сети.</b> ' . e($i['limit']) . '</span></div>'
       . '<div class="iptv-steps">';
    $n = 0;
    foreach ((array)$i['steps'] as $s) {
        $n++;
        $o .= '<div class="istep"><span class="n">' . $n . '</span><span class="grow"><b>' . e($s[0]) . '</b><small>' . e($s[1]) . '</small></span></div>';
    }
    $o .= '</div><div class="row wrap" style="margin-top:22px">'
        . '<a class="btn" href="/podklyuchenie?tariff=' . rawurlencode('Интерактивное ТВ') . '">' . ic('i-check') . 'Стать абонентом</a>'
        . '<a class="btn g" href="tel:' . e($CFG['phones'][0]['tel']) . '">' . ic('i-ph') . 'Круглосуточная поддержка</a>'
        . '</div></div>';
    return $o;
}

function iptvBand(): string {
    global $DATA;
    $i = (array)$DATA['iptv'];
    return '<div class="tvband iptvband rv"><span class="ic">' . ic('i-play') . '</span>'
        . '<div class="grow"><h3>Интерактивное ТВ · ' . e($i['app']) . '</h3>'
        . '<p>Без логина и пароля: скачайте приложение и просто запустите дома в нашей сети. Пауза, перемотка эфира и архив — на телефоне, Smart TV или ТВ-приставке.</p></div>'
        . '<span class="tv-tag">' . ic('i-check') . 'на любом тарифе</span>'
        . '<a class="btn g sm" href="/tv/iptv">Как подключить' . ic('i-chev') . '</a></div>';
}

function tvchoose(): string {
    global $DATA; $k = $DATA['ktv']; $i = (array)$DATA['iptv'];
    $o = '<div class="tvchoose rv">';
    $o .= '<article class="tvcard"><span class="tvc-ic">' . ic('i-tv') . '</span>'
        . '<div class="lbl">Вариант 1</div><h3>Кабельное телевидение</h3>'
        . '<p>Антенный кабель приходит прямо в телевизор. Просмотр не зависит от интернета и работы роутера.</p>'
        . '<div class="tvc-price"><b>' . num($k['mkd']) . ' ₽</b><small>квартиры</small><b>' . num($k['private']) . ' ₽</b><small>частный сектор</small></div>'
        . '<ul class="tvc-f">'
        . '<li>' . ic('i-check') . '<span>Более ' . (int)$k['channels'] . ' телеканалов</span></li>'
        . '<li>' . ic('i-check') . '<span>Не зависит от интернета</span></li>'
        . '<li>' . ic('i-check') . '<span>Автонастройка при подключении</span></li>'
        . '<li>' . ic('i-check') . '<span>Второй, третий и четвёртый телевизор</span></li></ul>'
        . '<div class="row wrap"><a class="btn sm" href="/tv/kabelnoe">Подробнее' . ic('i-chev') . '</a>'
        . '<a class="btn g sm" href="/tv/tarify">Расценки</a></div></article>';
    $o .= '<article class="tvcard dark"><span class="tvc-ic">' . ic('i-play') . '</span>'
        . '<div class="lbl">Вариант 2</div><h3>Интерактивное ТВ · ' . e($i['app']) . '</h3>'
        . '<p>Приложение на телефоне, планшете, Smart TV или ТВ-приставке. Авторизация не нужна — просто запустите.</p>'
        . '<div class="tvc-price"><span class="tv-tag">' . ic('i-check') . 'на любом тарифе</span></div>'
        . '<ul class="tvc-f">'
        . '<li>' . ic('i-check') . '<span>Без логина и пароля</span></li>'
        . '<li>' . ic('i-check') . '<span>Пауза, перемотка и архив передач</span></li>'
        . '<li>' . ic('i-tv') . '<span>Телевизор без Smart TV — через ТВ-приставку</span></li>'
        . '<li>' . ic('i-alert') . '<span>Работает только в сети «Студии НОВА» — дома</span></li></ul>'
        . '<div class="row wrap"><a class="btn sm" href="/tv/iptv">Как подключить' . ic('i-chev') . '</a></div></article>';
    return $o . '</div>';
}

/* --------------------------------------------------------- зона покрытия */
/** Глубокая ссылка в карточку компании на карте 2ГИС с подсвеченным адресом. */
function gisMapUrl(string $query): string
{
    global $CFG;
    $g = (array)($CFG['gis2'] ?? []);
    if (($g['map_link'] ?? '1') !== '1') return '';
    $city = trim((string)($g['city'] ?? 'elizovo')) ?: 'elizovo';
    $q = str_replace(['"', "\n", "\r"], '', $query);
    return 'https://2gis.ru/' . rawurlencode($city) . '/search/' . rawurlencode($q) . '?m=41/53.21/52.96';
}

function covGroup(string $title, array $items, string $kind): string {
    global $CFG;
    $link = gisMapUrl('');
    $o = '<div class="cov-g"><div class="cov-gh"><span class="lbl">' . e($title) . '</span>'
       . '<span class="cov-n">' . count($items) . '</span></div><div class="cov-list">';
    foreach ($items as $v) {
        $name = trim((string)$v);
        $short = preg_replace('~^(СНТ|с\.?\s*п\.?)\s*[«"]?~u', '', $name) ?? $name;
        $short = rtrim($short, '»" ');
        $href = $link !== '' ? gisMapUrl($short . ', Елизово') : '';
        $icn = ic($kind === 'snt' ? 'i-leaf' : 'i-pin');
        $o .= $href !== ''
            ? '<a class="cov-item" data-kind="' . e($kind) . '" href="' . e($href) . '" target="_blank" rel="noopener"'
              . ' title="Показать «' . e($name) . '» на карте 2ГИС">' . $icn . e($name) . '<svg class="i go" aria-hidden="true"><use href="#i-ext"/></svg></a>'
            : '<span class="cov-item" data-kind="' . e($kind) . '">' . $icn . e($name) . '</span>';
    }
    return $o . '</div></div>';
}

function coverage(): string {
    global $DATA;
    $c = (array)$DATA['coverage'];
    $towns = (array)($c['towns'] ?? []); $snt = (array)($c['snt'] ?? []);
    $total = count($towns) + count($snt);
    $o = '<div class="card cov rv" data-filter="all">'
       . '<div class="cov-h"><span class="cov-ic">' . ic('i-pin') . '</span>'
       . '<div class="grow"><h3>Елизовский муниципальный округ</h3>'
       . '<p>Город, посёлки и садовые товарищества. Найдите свой адрес в списке — если его нет, оставьте заявку: сеть развивается.</p></div>'
       . '<span class="cov-total"><b id="covCount">' . $total . '</b><small>из ' . $total . '</small></span></div>'
       . '<div class="cov-ctl">'
       . '<div class="cov-search">' . ic('i-search')
       . '<input id="covSearch" type="search" placeholder="Поиск: Елизово, Березка, Энергетик…" aria-label="Поиск по зоне покрытия" autocomplete="off"></div>'
       . '<div class="chips cov-filters" role="group" aria-label="Тип населённого пункта">'
       . '<button type="button" class="chip" data-covfilter="all" aria-pressed="true">Все</button>'
       . '<button type="button" class="chip" data-covfilter="town" aria-pressed="false">' . ic('i-pin') . 'Населённые пункты</button>'
       . '<button type="button" class="chip" data-covfilter="snt" aria-pressed="false">' . ic('i-leaf') . 'СНТ</button>'
       . '<button type="button" class="chip" data-act="cov-reset" id="covReset" hidden>' . ic('i-x') . 'Сбросить</button>'
       . '</div></div>';
    $o .= covGroup('Населённые пункты', $towns, 'town');
    $o .= covGroup('Садовые товарищества', $snt, 'snt');
    $hint = gisMapUrl('') !== '' ? '<p class="cov-hint">' . ic('i-ext')
        . 'Нажмите на населённый пункт — он откроется на карте 2ГИС с зоной нашего покрытия.</p>' : '';
    $o .= $hint . '<div class="empty" id="covEmpty" hidden>' . ic('i-info') . '<p>Ничего не найдено. Попробуйте другое название или оставьте заявку — проверим адрес индивидуально.</p></div>';
    return $o . '<p class="fnote">Список не исчерпывающий: сеть развивается, новые адреса подключаем постоянно. В частном секторе и СНТ подключение выполняется после обследования адреса — способ прокладки линии и стоимость работ определяются индивидуально. NOVA 500 доступен при наличии технической возможности, например по технологии xPON.</p></div>';
}

function coverageTeaser(): string {
    global $DATA;
    $c = (array)$DATA['coverage'];
    $nt = count((array)($c['towns'] ?? [])); $ns = count((array)($c['snt'] ?? []));
    return '<div class="covband rv"><span class="ic">' . ic('i-pin') . '</span>'
        . '<div class="grow"><h3>Подключаем весь округ</h3>'
        . '<p>Город, посёлки и садовые товарищества — от Елизово до отдалённых СНТ. Найдите свой адрес в списке покрытия.</p></div>'
        . '<div class="cov-n2"><b>' . $nt . '</b><small>' . plural($nt, 'населённый пункт', 'населённых пункта', 'населённых пунктов') . '</small></div>'
        . '<div class="cov-n2"><b>' . $ns . '</b><small>садовых товариществ</small></div>'
        . '<a class="btn g sm" href="/internet/pokrytie">Зона покрытия' . ic('i-chev') . '</a></div>';
}

/* -------------------------------------------------------------- вакансии */
function vacancy(): string {
    global $DATA, $CFG;
    $v = (array)$DATA['vacancy'];
    $subject = 'Резюме: ' . (string)$v['title'];
    $body = "Здравствуйте!\n\nХочу откликнуться на вакансию «" . (string)$v['title'] . "».\n\nИмя:\nТелефон:\nКоротко о себе:\nОпыт работы с клиентами:\nЗнание сетевых настроек (IP, DNS, Ping):\n";
    $mail = 'mailto:' . $CFG['email'] . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);

    $o = '<div class="job rv">'
       . '<div class="job-h"><span class="job-tag">' . ic('i-brief') . 'Вакансия открыта</span>'
       . '<h3>' . e($v['title']) . '</h3><p class="job-sub">' . e($v['sub']) . '</p></div>'
       . '<div class="job-meta">';
    foreach ((array)$v['meta'] as $m) $o .= '<div class="jm"><b>' . e($m[0]) . '</b><small>' . e($m[1]) . '</small></div>';
    $o .= '</div><div class="job-intro"><h4>Кого мы ищем</h4><p>' . e($v['intro']) . '</p></div>'
       . '<div class="job-cols"><section><h4>Обязанности</h4><ul>';
    foreach ((array)$v['duties'] as $x) $o .= '<li>' . e($x) . '</li>';
    $o .= '</ul></section><section><h4>Требования</h4><ul>';
    foreach ((array)$v['requirements'] as $x) $o .= '<li>' . e($x) . '</li>';
    $o .= '</ul></section></div><section class="job-cond"><h4>Условия</h4><ul>';
    foreach ((array)$v['conditions'] as $x) $o .= '<li>' . e($x) . '</li>';
    $o .= '</ul></section>'
       . '<div class="job-apply"><h4>Как откликнуться</h4><p>' . e($v['apply_note']) . '</p>'
       . '<div class="row wrap">'
       . '<a class="btn" href="' . e($mail) . '">' . ic('i-mail') . 'Отправить резюме</a>'
       . '<a class="btn g" href="tel:' . e($CFG['phones'][1]['tel']) . '">' . ic('i-ph') . 'Позвонить в офис</a>'
       . Messengers::buttons("Здравствуйте! Хочу откликнуться на вакансию «" . (string)$v['title'] . "». Меня зовут: ")
       . '</div>'
       . '<p class="fnote" id="msgNote" hidden>Текст скопирован — вставьте его в чат и отправьте.</p>'
       . '<p class="fnote">Почта для резюме: <a href="mailto:' . e($CFG['email']) . '">' . e($CFG['email']) . '</a> · офис: Елизово, ул. Ленина, 29.</p>'
       . '</div></div>';
    return $o;
}

/* -------------------------------------------------------------- новости */
function newsImage(?array $n, string $cls = 'nc-img'): string
{
    $img = trim((string)($n['image'] ?? ''));
    if ($img === '') return '';
    return '<span class="' . e($cls) . '"><img src="' . e($img) . '" alt="' . e($n['title'] ?? '') . '" loading="lazy"></span>';
}

function newsFilter(): string {
    global $DATA;
    $o = '<div class="chips rv" role="group" aria-label="Фильтр новостей">'
       . '<button type="button" class="chip" data-filter="all" aria-pressed="true">Все сообщения</button>';
    foreach ((array)$DATA['news_kinds'] as $k => $t) {
        $has = false;
        foreach ((array)$DATA['news'] as $n) if (($n['kind'] ?? '') === $k) { $has = true; break; }
        if ($has) $o .= '<button type="button" class="chip" data-filter="' . e($k) . '" aria-pressed="false">' . e($t) . '</button>';
    }
    return $o . '</div>';
}

function newsList(int $limit = 3): string {
    global $DATA;
    $o = '<div class="ngrid rv">';
    foreach (array_slice((array)$DATA['news'], 0, $limit) as $n) {
        $kind = (string)($n['kind'] ?? 'news');
        $kt   = (string)($DATA['news_kinds'][$kind] ?? 'Новость');
        $cls  = $kind === 'alert' ? 'er' : ($kind === 'tech' ? 'wn' : 'ok');
        $o .= '<a class="ncard" data-kind="' . e($kind) . '" href="/news/' . e($n['slug']) . '">'
            . newsImage($n)
            . '<div class="row"><time datetime="' . e($n['date']) . '">' . dmy((string)$n['date']) . '</time>'
            . '<span class="badge ' . $cls . '">' . e($kt) . '</span></div>'
            . '<h3>' . e($n['title']) . '</h3><p>' . e($n['lead']) . '</p>'
            . '<span class="n-more">Читать полностью' . ic('i-chev') . '</span></a>';
    }
    return $o . '</div><div class="empty news-empty" hidden>' . ic('i-info') . '<p>Сообщений этой категории пока нет.</p></div>';
}

function article(array $n): string {
    global $DATA;
    $kind = (string)($n['kind'] ?? 'news');
    $kt   = (string)($DATA['news_kinds'][$kind] ?? 'Новость');
    $cls  = $kind === 'alert' ? 'er' : ($kind === 'tech' ? 'wn' : 'ok');
    $o = '<div class="card article rv"><div class="row wrap a-meta">'
       . '<time datetime="' . e($n['date']) . '">' . dmy((string)$n['date']) . '</time>'
       . '<span class="badge ' . $cls . '">' . e($kt) . '</span></div>';
    $o .= newsImage($n, 'a-img');
    foreach ((array)$n['body'] as $p) $o .= '<p>' . nl2br(e($p)) . '</p>';
    return $o . '<div class="row wrap a-foot"><a class="btn g sm" href="/news">' . ic('i-chev', 'i back') . 'Все новости</a>'
         . '<a class="btn g sm" href="tel:+74153121111">' . ic('i-ph') . 'Круглосуточная поддержка</a></div></div>';
}

/* ------------------------------------------------------------- контакты */
/** Виджет 2ГИС: карточка организации, кнопка «Оцените нас» и ссылка на карту. */
function gisWidget(): string {
    global $CFG;
    $g = (array)($CFG['gis2'] ?? []);
    if (($g['enabled'] ?? '1') !== '1') return '';
    $url  = trim((string)($g['url'] ?? '')) ?: 'https://2gis.ru/elizovo/firm/70000001006617806';
    $city = trim((string)($g['city'] ?? 'elizovo')) ?: 'elizovo';
    $org  = preg_replace('~\D+~', '', (string)($g['org_id'] ?? '')) ?: '70000001006617806';
    $rate = 'https://2gis.ru/' . rawurlencode($city) . '/rates/create?orgId=' . $org;
    $map  = gisMapUrl('');
    $note = trim((string)($g['rating_note'] ?? '')) ?: 'Поставьте оценку в 2ГИС — это помогает соседям выбрать провайдера.';

    $o = '<div class="card gis rv"><div class="gis-h"><span class="gis-ic">' . ic('i-pin') . '</span>'
       . '<div class="grow"><h3>Мы в 2ГИС</h3><p>' . e($note) . ' Оценки и отзывы видны прямо на карте.</p></div>'
       . '</div><div class="gis-btns">'
       . '<a class="btn sm" href="' . e($rate) . '" target="_blank" rel="noopener">' . ic('i-star') . 'Оценить в 2ГИС</a>'
       . '<a class="btn g sm" href="' . e($url) . '" target="_blank" rel="noopener">' . ic('i-doc') . 'Карточка компании</a>';
    if ($map !== '') $o .= '<a class="btn g sm" href="' . e($map) . '" target="_blank" rel="noopener">' . ic('i-globe') . 'Открыть карту</a>';
    $o .= '</div>';

    /* iframe-виджет рейтинга: включается отдельно, ссылки работают в любом случае */
    if (($g['widget'] ?? '0') === '1') {
        $src = 'https://widgets.suggest.2gis.ru/v1/ratings/widget.html?id=' . rawurlencode($org)
             . '&region=' . rawurlencode($city) . '&theme=light';
        $o .= '<p class="fnote">Виджет с оценками подгружается с серверов 2ГИС, когда вы доскроллите до него.</p>'
            . '<div class="gis-widget" data-gis-src="' . e($src) . '"></div>';
    }
    $o .= '<script type="application/ld+json">'
        . json_encode([
            '@context' => 'https://schema.org', '@type' => 'Organization',
            'name' => $CFG['legal'] ?? ($CFG['name'] ?? ''), 'url' => $url, 'sameAs' => [$url],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'ул. Ленина, 29',
                          'addressLocality' => $CFG['city'] ?? 'Елизово', 'addressRegion' => 'Камчатский край',
                          'postalCode' => '684000', 'addressCountry' => 'RU'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . '</script></div>';
    return $o;
}

function contacts(): string {
    global $CFG;
    $o = '<div class="clist rv">';
    foreach ($CFG['phones'] as $p) {
        $o .= '<a class="citem" href="tel:' . e($p['tel']) . '"><span class="ic">' . ic('i-ph') . '</span>'
            . '<span class="grow"><b>' . e($p['label']) . '</b><small>' . e($p['note']) . '</small></span>' . ic('i-chev', 'i cv') . '</a>';
    }
    foreach (Messengers::channels() as $c) {
        $o .= '<a class="citem" href="' . e($c['url']) . '" target="_blank" rel="noopener">'
            . '<span class="ic">' . ic($c['id'] === 'tg' ? 'i-tg' : 'i-bolt') . '</span>'
            . '<span class="grow"><b>Мы в ' . e($c['name']) . '</b><small>' . e($c['hint']) . '</small></span>' . ic('i-chev', 'i cv') . '</a>';
    }
    $g   = (array)($CFG['gis2'] ?? []);
    $gu  = trim((string)($g['url'] ?? ''));
    if ($gu !== '' && ($g['enabled'] ?? '1') === '1') {
        $o .= '<a class="citem" href="' . e($gu) . '" target="_blank" rel="noopener">'
            . '<span class="ic">' . ic('i-pin') . '</span>'
            . '<span class="grow"><b>Мы в 2ГИС</b><small>Карточка компании, отзывы и рейтинг</small></span>' . ic('i-chev', 'i cv') . '</a>';
    }
    $o .= '<a class="citem" href="mailto:' . e($CFG['email']) . '"><span class="ic">' . ic('i-mail') . '</span>'
        . '<span class="grow"><b>' . e($CFG['email']) . '</b><small>Почта поддержки</small></span>' . ic('i-chev', 'i cv') . '</a>'
        . '<div class="citem"><span class="ic">' . ic('i-pin') . '</span><span class="grow"><b>' . e($CFG['address']) . '</b><small>Офис компании</small></span></div>'
        . '</div>';
    $rows = [];
    foreach ($CFG['hours'] as $h) $rows[] = [$h[0], $h[1]];
    return $o . '<div class="card rv">' . tbl($rows, 'Режим работы') . '</div>';
}

/* --------------------------------------------------------------- прочее */
function faq(): string {
    global $DATA; $o = '<div class="faqs rv">';
    foreach ((array)$DATA['faq'] as $f) $o .= '<details class="faq"><summary>' . e($f[0]) . '</summary><p>' . e($f[1]) . '</p></details>';
    return $o . '</div>';
}

function instructions(): string {
    global $DATA; $o = '<div class="faqs rv">';
    foreach ((array)$DATA['instructions'] as $i => $x) {
        $o .= '<details class="faq instr"' . ($i === 0 ? ' open' : '') . '><summary>' . e($x[0]) . '</summary><ol class="steps-ol">';
        foreach ((array)$x[1] as $s) $o .= '<li>' . e($s) . '</li>';
        $o .= '</ol></details>';
    }
    return $o . '</div>';
}

function docs(): string {
    global $CFG;
    $o = '<div class="lgrid rv">';
    foreach ((array)$CFG['docs'] as $d) {
        $o .= '<a class="lcard" href="' . e($d[1]) . '" target="_blank" rel="noopener"><span class="l-ic">' . ic('i-doc') . '</span>'
            . '<span class="grow"><b>' . e($d[0]) . '</b><small>PDF · открывается в новой вкладке</small></span>' . ic('i-ext', 'i cv') . '</a>';
    }
    return $o . '</div>';
}

function linkcards(array $items): string {
    $o = '<div class="lgrid rv">';
    foreach ($items as $x) {
        $o .= '<a class="lcard" href="' . e($x[2]) . '"' . ext((string)$x[2]) . '><span class="l-ic">' . ic($x[3]) . '</span>'
            . '<span class="grow"><b>' . e($x[0]) . '</b><small>' . e($x[1]) . '</small></span>' . ic('i-chev', 'i cv') . '</a>';
    }
    return $o . '</div>';
}

function paymethods(): string {
    global $DATA;
    $icons = ['i-wal', 'i-rub', 'i-cal', 'i-pin'];
    $o = '<div class="lgrid rv">'; $i = 0;
    foreach ((array)$DATA['pay_methods'] as $m) {
        $o .= '<div class="lcard static"><span class="l-ic">' . ic($icons[$i % 4]) . '</span>'
            . '<span class="grow"><b>' . e($m[0]) . '</b><small>' . e($m[1]) . '</small></span></div>';
        $i++;
    }
    return $o . '</div>';
}

function steps(): string {
    global $DATA; $o = '<div class="grid g3 rv">'; $i = 0;
    foreach ((array)$DATA['steps'] as $s) { $i++; $o .= '<div class="card step"><span class="n">' . $i . '</span><h3>' . e($s[0]) . '</h3><p>' . e($s[1]) . '</p></div>'; }
    return $o . '</div>';
}

function cta(array $b): string {
    $btn = (array)($b['btn'] ?? ['Оставить заявку на подключение', '/podklyuchenie']);
    return '<div class="cta rv"><div class="grow"><h3>' . e($b['h'] ?? '') . '</h3><p>' . e($b['p'] ?? '') . '</p></div>'
         . '<a class="btn" href="' . e($btn[1]) . '"' . ext((string)$btn[1]) . '>' . e($btn[0]) . '</a></div>';
}

/* --------------------------------------------------------- форма заявки */
function leadform(): string {
    global $DATA;
    $f   = $GLOBALS['form'] ?? ['in' => [], 'err' => []];
    $in  = (array)($f['in'] ?? []);
    $err = (array)($f['err'] ?? []);
    $cur = (string)($in['tariff'] ?? ($_GET['tariff'] ?? ''));

    $val = static function (string $k) use ($in): string { return e($in[$k] ?? ($_GET[$k] ?? '')); };
    $bad = static function (string $k) use ($err): string { return isset($err[$k]) ? ' bad' : ''; };
    $msg = static function (string $k) use ($err): string { return isset($err[$k]) ? '<span class="err">' . e($err[$k]) . '</span>' : ''; };

    $o = '<div class="card rv" id="zayavka">';
    if (!empty($err['form'])) $o .= '<div class="alert">' . e($err['form']) . '</div>';
    $o .= '<form class="form" action="/zayavka" method="post" novalidate>'
        . '<input type="hidden" name="ts" value="' . time() . '">'
        . '<div class="hp" aria-hidden="true"><label>Не заполняйте<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
        . '<div class="f2">'
        . '<div class="fld' . $bad('name') . '"><label for="f-name">Как к вам обращаться *</label>'
        . '<input id="f-name" name="name" maxlength="80" value="' . $val('name') . '" autocomplete="name">' . $msg('name') . '</div>'
        . '<div class="fld' . $bad('phone') . '"><label for="f-phone">Телефон *</label>'
        . '<input id="f-phone" name="phone" type="tel" maxlength="24" value="' . $val('phone') . '" autocomplete="tel" placeholder="89147870614">' . $msg('phone') . '</div>'
        . '</div>'
        . '<div class="fld' . $bad('addr') . '"><label for="f-addr">Адрес подключения *</label>'
        . '<input id="f-addr" name="addr" maxlength="200" value="' . $val('addr') . '" placeholder="Елизово, ул. Ленина, 29, кв. 1 · или СНТ «Ромашка», участок 12">' . $msg('addr') . '</div>'
        . '<div class="fld"><label for="f-tar">Что подключаем</label><select id="f-tar" name="tariff">'
        . '<option value="">Не выбрано — помогите подобрать</option>';
    foreach (['mkd' => 'Квартиры', 'private' => 'Частный сектор и СНТ'] as $k => $label) {
        if (empty($DATA['tariffs'][$k])) continue;
        $o .= '<optgroup label="' . e($label) . '">';
        foreach ((array)$DATA['tariffs'][$k] as $x) {
            $v = $k === 'mkd' ? (string)$x['n'] : ((string)$x['n'] . ' · частный сектор');
            $t = (string)$x['n'] . ' — ' . money($x['price']) . '/мес' . (!empty($x['tech']) ? ' · при тех. возможности' : '');
            $o .= '<option value="' . e($v) . '"' . ($cur === $v ? ' selected' : '') . '>' . e($t) . '</option>';
        }
        $o .= '</optgroup>';
    }
    foreach (['Кабельное ТВ' => 'Кабельное ТВ', 'Интерактивное ТВ' => 'Интерактивное ТВ (IPTVPORTAL)', 'Юридическое лицо' => 'Юридическое лицо / ИП'] as $v => $t) {
        $o .= '<option value="' . e($v) . '"' . ($cur === $v ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    $o .= '</select></div>'
        . '<div class="fld' . $bad('comment') . '"><label for="f-com">Комментарий</label>'
        . '<textarea id="f-com" name="comment" rows="3" maxlength="1000" placeholder="Удобное время для звонка, количество телевизоров, особенности адреса">' . e($in['comment'] ?? '') . '</textarea>' . $msg('comment') . '</div>'
        . '<label class="consent' . $bad('consent') . '"><input class="cbx" type="checkbox" name="consent" value="1"'
        . (!empty($in['consent']) ? ' checked' : '') . '><span>Даю согласие на обработку персональных данных и принимаю политику конфиденциальности.</span></label>' . $msg('consent')
        . '<button class="btn" type="submit">' . ic('i-check') . 'Оставить заявку на подключение</button>'
        . '<p class="fnote">После отправки подготовим текст заявки для отправки в MAX. Договор оформляется на втором этапе, монтаж и настройка — на третьем.</p>'
        . '</form></div>';
    return $o;
}

/* ------------------------------------------------ живой поиск по сайту */
/** Индекс для поиска на витрине: страницы, новости, тарифы, вопросы, адреса. */
function searchIndex(): string
{
    global $DATA;
    $items = [];
    foreach ((array)($DATA['sections'] ?? []) as $path => $sec) {
        if ((string)$path === '/') continue;
        $text = trim((string)($sec['title'] ?? '') . ' ' . ($sec['lead'] ?? '') . ' ' . ($sec['desc'] ?? ''));
        foreach ((array)($sec['blocks'] ?? []) as $b) {
            if (($b['t'] ?? '') === 'text') $text .= ' ' . (string)($b['h'] ?? '') . ' ' . (string)($b['p'] ?? '');
        }
        $items[] = ['t' => (string)($sec['title'] ?? $path), 'u' => (string)$path,
                    'k' => 'Страница', 'x' => mb_substr(trim($text), 0, 160)];
    }
    foreach ((array)($DATA['news'] ?? []) as $n) {
        $items[] = ['t' => (string)($n['title'] ?? ''), 'u' => '/news/' . (string)($n['slug'] ?? ''),
                    'k' => 'Новость · ' . dmy((string)($n['date'] ?? '')), 'x' => mb_substr((string)($n['lead'] ?? ''), 0, 160)];
    }
    foreach ((array)($DATA['tariffs'] ?? []) as $seg => $list) {
        $url = (string)(['mkd' => '/internet/tarify/mkd', 'private' => '/internet/tarify/chastnyy-sektor',
                         'biz' => '/internet/tarify/yurlicam'][$seg] ?? '/internet/tarify/mkd');
        foreach ((array)$list as $t) {
            $speed = (int)($t['speed'] ?? 0);
            $items[] = ['t' => (string)($t['n'] ?? 'Тариф') . ($speed ? ' · ' . $speed . ' Мбит/с' : ''),
                        'u' => $url, 'k' => 'Тариф',
                        'x' => money((float)($t['price'] ?? 0)) . '/мес · ' . mb_substr((string)($t['note'] ?? ''), 0, 120)];
        }
    }
    foreach ((array)($DATA['faq'] ?? []) as $f) {
        $items[] = ['t' => (string)$f[0], 'u' => '/abonentam/faq', 'k' => 'Вопрос', 'x' => mb_substr((string)($f[1] ?? ''), 0, 140)];
    }
    foreach ((array)($DATA['instructions'] ?? []) as $i) {
        $body = (array)($i[1] ?? []);
        $items[] = ['t' => (string)($i[0] ?? ''), 'u' => '/abonentam/instrukcii', 'k' => 'Инструкция',
                    'x' => mb_substr(implode(' ', array_map('strval', array_slice($body, 0, 2))), 0, 140)];
    }
    $cov = (array)($DATA['coverage'] ?? []);
    foreach ([['towns', 'Населённый пункт'], ['snt', 'СНТ']] as $ck) {
        foreach ((array)($cov[$ck[0]] ?? []) as $c) {
            $items[] = ['t' => (string)$c, 'u' => '/internet/pokrytie', 'k' => $ck[1], 'x' => 'Зона покрытия сети «Студии НОВА»'];
        }
    }
    $seen = []; $uniq = [];
    foreach ($items as $it) {
        if ($it['t'] === '' || isset($seen[$it['k'] . '|' . $it['t']])) continue;
        $seen[$it['k'] . '|' . $it['t']] = 1; $uniq[] = $it;
    }
    return json_encode($uniq, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?: '[]';
}

/* ---------------------------------------------------- диспетчер блоков */
function block(array $b): string {
    switch ((string)($b['t'] ?? '')) {
        case 'text':        return '<div class="card rv">' . (isset($b['h']) ? '<h3>' . e($b['h']) . '</h3>' : '') . '<p>' . nl2br(e($b['p'] ?? '')) . '</p></div>';
        case 'html':        return '<div class="card rv">' . (isset($b['h']) ? '<h3>' . e($b['h']) . '</h3>' : '') . safeHtml((string)($b['p'] ?? '')) . '</div>';
        case 'image':       $u = (string)($b['src'] ?? '');
                            return $u !== '' ? '<figure class="card imgblock rv"><img src="' . e($u) . '" alt="' . e($b['alt'] ?? '') . '" loading="lazy">'
                                . (isset($b['cap']) && $b['cap'] !== '' ? '<figcaption>' . e($b['cap']) . '</figcaption>' : '') . '</figure>' : '';
        case 'list':        return '<div class="card rv">' . lst((array)($b['items'] ?? []), (string)($b['h'] ?? ''), (string)($b['icon'] ?? 'i-check')) . '</div>';
        case 'table':       return '<div class="card rv">' . tbl((array)($b['rows'] ?? []), (string)($b['h'] ?? ''), (string)($b['note'] ?? '')) . '</div>';
        case 'masthead':    return masthead();
        case 'visitka':     return visitka();
        case 'tariffs':     return tariffs((string)($b['seg'] ?? 'mkd'));
        case 'tariffnotes': return tariffnotes();
        case 'ktvprices':   return ktvprices();
        case 'ktvtables':   return ktvtables();
        case 'iptv':        return iptv();
        case 'iptvband':    return iptvBand();
        case 'tvchoose':    return tvchoose();
        case 'coverage':    return coverage();
        case 'covteaser':   return coverageTeaser();
        case 'vacancy':     return vacancy();
        case 'newsfilter':  return newsFilter();
        case 'newslist':    return newsList((int)($b['limit'] ?? 3));
        case 'article':     return article((array)($b['n'] ?? []));
        case 'contacts':    return contacts();
        case 'gis':         return gisWidget();
        case 'faq':         return faq();
        case 'instructions':return instructions();
        case 'docs':        return docs();
        case 'linkcards':   return linkcards((array)($b['items'] ?? []));
        case 'paymethods':  return paymethods();
        case 'steps':       return steps();
        case 'cta':         return cta($b);
        case 'form':        return leadform();
        case 'max':         return maxcard();
        case 'msg':         return Messengers::widget($b);
    }
    return '';
}