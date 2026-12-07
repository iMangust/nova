<?php
declare(strict_types=1);
/* Инициализация базы CMS: схема + перенос контента из статичных набросков.
   Идемпотентен: существующие записи не перезаписывает.
   Запуск: php bin/install.php */

$ROOT = dirname(__DIR__);
require $ROOT . '/src/Db.php';

/**
 * @param array|null $dbConf  конфиг БД ['host','port','name','user','pass']; null — читать config/database.php
 */
function install(?PDO $pdo = null, ?array $dbConf = null): array
{
    global $ROOT;
    if ($dbConf !== null) Db::setConfig($dbConf);
    $log = [];
    $pdo0 = $pdo ?: Db::pdo();
    $pdo0->exec('SET NAMES utf8mb4');
    $pdo0->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo = $pdo ?: $pdo0;

    /* 1. Схема (комментарии -- и # вырезаются: PDO выполняет по одному оператору) */
    $sql = (string)file_get_contents($ROOT . '/src/schema.sql');
    $sql = preg_replace('/^\s*(--|#).*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if ($stmt !== '') $pdo->exec($stmt);
    }
    /* мягкие миграции для существующих установок */
    try { $pdo->exec("ALTER TABLE leads ADD COLUMN IF NOT EXISTS note VARCHAR(255) NOT NULL DEFAULT ''"); } catch (Throwable) {}
    $log[] = 'Схема создана / проверена.';

    /* 2. Единственный администратор (роли не разделяются) */
    $cnt = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($cnt === 0) {
        $pass = getenv('NOVA_ADMIN_PASS') ?: 'nova-admin-2026';
        $pdo->prepare('INSERT INTO users (login, pass_hash, name, role) VALUES (?,?,?,?)')
            ->execute(['admin', password_hash($pass, PASSWORD_DEFAULT), 'Администратор', 'admin']);
        $log[] = 'Создан пользователь admin (пароль: ' . $pass . '). Смените его в разделе «Профиль»!';
    } else {
        $log[] = 'Пользователи уже есть — пропускаю создание admin.';
    }

    /* 3. Перенос контента из набросков */
    $cfg  = require $ROOT . '/src/config.php';
    $data = require $ROOT . '/src/content.php';

    $st = $pdo->prepare('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=v');
    $setIfEmpty = static function (string $k, $v) use ($st): void {
        $st->execute([$k, is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)]);
    };

    $siteKeys = ['name','legal','city','tagline','base','cabinet','old','tz','theme','address','email'];
    foreach ($siteKeys as $k) $setIfEmpty('site.' . $k, (string)($cfg[$k] ?? ''));
    $setIfEmpty('site.debug', !empty($cfg['debug']) ? '1' : '0');
    $setIfEmpty('site.snow',  !empty($cfg['snow'])  ? '1' : '0');
    foreach (['label','url','note'] as $k) $setIfEmpty('max.' . $k, (string)($cfg['max'][$k] ?? ''));
    /* если max.url был пуст в старых набросках — подставляем официальную ссылку на чат */
    if (trim((string)($cfg['max']['url'] ?? '')) === '') {
        $st->execute(['max.url', 'https://max.ru/u/f9LHodD0cOLbtnV6f1m64nvrR--QDQXdAHuIJlz3NzIRTZcFRiVSPxN4LyQ']);
    }
    foreach ((array)($cfg['phones'] ?? []) as $i => $p) $setIfEmpty('phone.' . $i, $p);
    foreach ((array)($cfg['hours'] ?? []) as $i => $h)  $setIfEmpty('hour.' . $i, array_values($h));
    $setIfEmpty('company_card', $data['company_card'] ?? []);
    $setIfEmpty('iptv', $data['iptv'] ?? []);
    $setIfEmpty('ktv',  $data['ktv'] ?? []);
    $setIfEmpty('segments', $data['segments'] ?? []);

    /* 2ГИС — карточка компании (по умолчанию подставлена наша организация) */
    $setIfEmpty('gis2.url', 'https://2gis.ru/elizovo/firm/70000001006617806');
    $setIfEmpty('gis2.org_id', '70000001006617806');
    $setIfEmpty('gis2.city', 'elizovo');
    $setIfEmpty('gis2.badge', '1');
    $setIfEmpty('gis2.enabled', '1');
    $setIfEmpty('gis2.map_link', '1');
    $setIfEmpty('gis2.widget', '0');
    $setIfEmpty('gis2.rating_note', 'Оцените нас в 2ГИС — это помогает соседям выбрать провайдера.');
    /* мессенджеры: MAX (ссылка-приглашение из приложения) + Telegram (опционально) */
    $setIfEmpty('max.hint', 'Официальный чат компании в MAX');
    $setIfEmpty('tg.username', '');
    $setIfEmpty('tg.enabled', '1');
    $setIfEmpty('tg.hint', 'Быстрый ответ в рабочее время');
    $setIfEmpty('tg.bot_token', '');
    $setIfEmpty('tg.chat_id', '');
    $log[] = 'Настройки сайта перенесены.';

    if ((int)$pdo->query('SELECT COUNT(*) FROM news_kinds')->fetchColumn() === 0) {
        $q = $pdo->prepare('INSERT INTO news_kinds (slug,label,tone,sort) VALUES (?,?,?,?)');
        $tones = ['tech' => 'wn', 'alert' => 'er', 'news' => 'ok'];
        $i = 0;
        foreach ((array)($data['news_kinds'] ?? []) as $slug => $label) $q->execute([$slug, $label, $tones[$slug] ?? 'ok', $i++]);
        $log[] = 'Категории новостей: добавлены.';
    }

    /* массовое заполнение таблицы подготовленными запросами, только если она пуста */
    $fill = static function (string $table, array $rows) use ($pdo, &$log): void {
        if (!$rows || (int)$pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn() > 0) return;
        $cols = array_keys($rows[0]);
        $ph = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
        $q = $pdo->prepare('INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES ' . $ph);
        foreach ($rows as $r) $q->execute(array_values($r));
        $log[] = "$table: добавлено записей — " . count($rows) . '.';
    };

    $jenc = static fn(array $a): string => json_encode($a, JSON_UNESCAPED_UNICODE);

    $fill('news', array_map(static fn(array $n): array => [
        'slug' => (string)$n['slug'], 'title' => (string)$n['title'], 'kind' => (string)($n['kind'] ?? 'news'),
        'news_date' => (string)$n['date'], 'lead_txt' => (string)($n['lead'] ?? ''),
        'body' => $jenc((array)($n['body'] ?? [])),
    ], (array)($data['news'] ?? [])));

    $trows = [];
    foreach ((array)($data['tariffs'] ?? []) as $seg => $list) {
        $i = 0;
        foreach ($list as $t) {
            $trows[] = ['segment' => (string)$seg, 'name' => (string)($t['n'] ?? ''), 'speed' => (int)($t['speed'] ?? 0),
                'price' => (float)($t['price'] ?? 0), 'note' => (string)($t['note'] ?? ''),
                'tech' => (string)($t['tech'] ?? ''), 'tech_note' => (string)($t['tech_note'] ?? ''),
                'is_hit' => !empty($t['hit']) ? 1 : 0, 'sort' => $i++];
        }
    }
    $fill('tariffs', $trows);

    $fill('tariff_notes', array_map(static fn(string $t, int $i): array => ['txt' => $t, 'sort' => $i],
        array_values((array)($data['tariff_notes'] ?? [])), array_keys((array)($data['tariff_notes'] ?? []))));

    $crows = []; $ci = 0;
    foreach (['towns' => 'town', 'snt' => 'snt'] as $key => $kind)
        foreach ((array)($data['coverage'][$key] ?? []) as $n)
            $crows[] = ['name' => (string)$n, 'kind' => $kind, 'sort' => $ci++];
    $fill('coverage_items', $crows);

    $fill('faq', array_map(static fn(array $f, int $i): array => ['q' => (string)$f[0], 'a' => (string)$f[1], 'sort' => $i],
        array_values((array)($data['faq'] ?? [])), array_keys((array)($data['faq'] ?? []))));

    $fill('instructions', array_map(static fn(array $x, int $i): array => ['title' => (string)$x[0],
        'steps' => $jenc((array)$x[1]), 'sort' => $i],
        array_values((array)($data['instructions'] ?? [])), array_keys((array)($data['instructions'] ?? []))));

    $fill('pay_methods', array_map(static fn(array $x, int $i): array => ['title' => (string)$x[0], 'txt' => (string)$x[1], 'sort' => $i],
        array_values((array)($data['pay_methods'] ?? [])), array_keys((array)($data['pay_methods'] ?? []))));

    $fill('connect_steps', array_map(static fn(array $x, int $i): array => ['title' => (string)$x[0], 'txt' => (string)$x[1], 'sort' => $i],
        array_values((array)($data['steps'] ?? [])), array_keys((array)($data['steps'] ?? []))));

    $fill('docs', array_map(static fn(array $d, int $i): array => ['title' => (string)$d[0], 'url' => (string)$d[1], 'sort' => $i],
        array_values((array)($cfg['docs'] ?? [])), array_keys((array)($cfg['docs'] ?? []))));

    $v = (array)($data['vacancy'] ?? []);
    if ($v) {
        $meta = (array)($v['meta'] ?? []);
        $fill('vacancies', [[
            'title' => (string)($v['title'] ?? ''), 'sub' => (string)($v['sub'] ?? ''), 'intro' => (string)($v['intro'] ?? ''),
            'salary' => (string)($meta[0][0] ?? ''), 'schedule' => (string)($meta[1][0] ?? ''),
            'employment' => (string)($meta[2][0] ?? ''), 'training' => (string)($meta[3][0] ?? ''),
            'duties' => $jenc((array)($v['duties'] ?? [])), 'requirements' => $jenc((array)($v['requirements'] ?? [])),
            'conditions' => $jenc((array)($v['conditions'] ?? [])), 'apply_note' => (string)($v['apply_note'] ?? ''),
        ]]);
    }

    /* Страницы: берём path из sections набросков, строим дерево по префиксам URL. */
    if ((int)$pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() === 0) {
        $paths = array_keys((array)($data['sections'] ?? []));
        sort($paths);
        $ids = [];
        $ins = $pdo->prepare('INSERT INTO pages (path,title,crumb,parent_id,sort,seg,description,lead_txt,blocks,menu_label) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $order = 0;
        foreach ($paths as $path) {
            $parent = null;
            for ($cut = strrpos($path, '/'); $cut !== false && $cut > 0; $cut = strrpos(substr($path, 0, $cut), '/')) {
                $up = substr($path, 0, $cut);
                if (isset($ids[$up])) { $parent = $ids[$up]; break; }
            }
            $sec = (array)($data['sections'][$path] ?? []);
            $menuLabel = '';
            foreach ((array)($cfg['menu'] ?? []) as $m) {
                if (($m[0] ?? '') === $path) $menuLabel = (string)($m[1] ?? '');
                foreach ((array)($m[2] ?? []) as $sm) if (($sm[0] ?? '') === $path) $menuLabel = (string)($sm[1] ?? '');
            }
            $ins->execute([$path, $sec['title'] ?? $path, $sec['crumb'] ?? '', $parent, $order++,
                $sec['seg'] ?? '', $sec['desc'] ?? '', $sec['lead'] ?? '',
                $jenc((array)($sec['blocks'] ?? [])), $menuLabel]);
            $ids[$path] = (int)$pdo->lastInsertId();
        }
        $pdo->prepare("INSERT INTO pages (path,title,crumb,parent_id,sort,is_home,description,lead_txt,blocks,show_in_menu)
                       VALUES ('/',?,'',0,-1,1,?, '', NULL, 0)")
            ->execute(['Интернет и телевидение в Елизово — Студия НОВА',
                'Домашний интернет до 500 Мбит/с, кабельное ТВ более 50 каналов и интерактивное ТВ IPTVPORTAL без авторизации на любом тарифе.']);
        $log[] = 'Страниц создано: ' . (count($paths) + 1) . '.';
    } else {
        $log[] = 'Страницы уже есть — пропускаю.';
    }

    $pdo0->exec('SET FOREIGN_KEY_CHECKS=1');
    return $log;
}

if (PHP_SAPI === 'cli') {
    $lines = install();
    echo implode("\n", $lines), "\nГотово.\n";
}
