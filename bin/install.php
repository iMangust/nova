<?php
declare(strict_types=1);
/* Инициализация базы CMS: схема + перенос контента из статичных набросков.
   Запуск: php bin/install.php  (или браузером через /admin/install.php) */

$ROOT = dirname(__DIR__);
require $ROOT . '/src/Db.php';

function install(?PDO $pdo = null): array
{
    global $ROOT;
    $log = [];
    $pdo = $pdo ?: Db::pdo();

    /* 1. Схема */
    $sql = (string)file_get_contents($ROOT . '/src/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if ($stmt !== '') $pdo->exec($stmt);
    }
    $log[] = 'Схема создана.';

    $cnt = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($cnt === 0) {
        $pass = getenv('NOVA_ADMIN_PASS') ?: 'nova-admin-2026';
        $pdo->prepare('INSERT INTO users (login, pass_hash, name, role) VALUES (?,?,?,?)')
            ->execute(['admin', password_hash($pass, PASSWORD_DEFAULT), 'Администратор', 'admin']);
        $log[] = 'Создан пользователь admin (пароль: ' . $pass . '). Смените его в разделе «Пользователи»!';
    } else {
        $log[] = 'Пользователи уже есть — пропускаю создание admin.';
    }

    /* 2. Перенос контента из набросков */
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
    foreach ((array)($cfg['phones'] ?? []) as $i => $p) $setIfEmpty('phone.' . $i, $p);
    foreach ((array)($cfg['hours'] ?? []) as $i => $h)  $setIfEmpty('hour.' . $i, array_values($h));
    $setIfEmpty('company_card', $data['company_card'] ?? []);
    $setIfEmpty('iptv', $data['iptv'] ?? []);
    $setIfEmpty('ktv',  $data['ktv'] ?? []);
    $setIfEmpty('segments', $data['segments'] ?? []);
    $log[] = 'Настройки сайта перенесены.';

    if ((int)$pdo->query('SELECT COUNT(*) FROM news_kinds')->fetchColumn() === 0) {
        $q = $pdo->prepare('INSERT INTO news_kinds (slug,label,tone,sort) VALUES (?,?,?,?)');
        $tones = ['tech' => 'wn', 'alert' => 'er', 'news' => 'ok'];
        $i = 0;
        foreach ((array)($data['news_kinds'] ?? []) as $slug => $label) $q->execute([$slug, $label, $tones[$slug] ?? 'ok', $i++]);
        $log[] = 'Категории новостей: добавлены.';
    }

    $fill = static function (string $table, callable $rows) use ($pdo, &$log): void {
        if ((int)$pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn() > 0) return;
        $n = 0;
        foreach ($rows() as $r) { $pdo->exec($r); $n++; }
        if ($n) $log[] = "$table: добавлено записей — $n.";
    };

    $esc = static fn($s) => $pdo->quote((string)$s);

    $fill('news', static function () use ($data, $esc) {
        $out = [];
        foreach ((array)($data['news'] ?? []) as $n) {
            $out[] = sprintf(
                'INSERT INTO news (slug,title,kind,news_date,lead,body) VALUES (%s,%s,%s,%s,%s,%s)',
                $esc($n['slug']), $esc($n['title']), $esc($n['kind'] ?? 'news'), $esc($n['date']),
                $esc($n['lead'] ?? ''), $esc(json_encode((array)($n['body'] ?? []), JSON_UNESCAPED_UNICODE)));
        }
        return $out;
    });

    $fill('tariffs', static function () use ($data, $esc) {
        $out = [];
        foreach ((array)($data['tariffs'] ?? []) as $seg => $list) {
            $i = 0;
            foreach ($list as $t) {
                $out[] = sprintf('INSERT INTO tariffs (segment,name,speed,price,note,tech,tech_note,is_hit,sort) VALUES (%s,%s,%d,%s,%s,%s,%s,%d,%d)',
                    $esc($seg), $esc($t['n']), (int)$t['speed'], (float)$t['price'], $esc($t['note'] ?? ''),
                    $esc($t['tech'] ?? ''), $esc($t['tech_note'] ?? ''), !empty($t['hit']) ? 1 : 0, $i++);
            }
        }
        return $out;
    });

    $fill('tariff_notes', static function () use ($data, $esc) {
        $out = []; $i = 0;
        foreach ((array)($data['tariff_notes'] ?? []) as $t) $out[] = 'INSERT INTO tariff_notes (txt,sort) VALUES (' . $esc($t) . ",$i++)";
        return $out;
    });

    $fill('coverage_items', static function () use ($data, $esc) {
        $out = []; $i = 0;
        foreach (['towns' => 'town', 'snt' => 'snt'] as $key => $kind) {
            foreach ((array)($data['coverage'][$key] ?? []) as $n) $out[] = 'INSERT INTO coverage_items (name,kind,sort) VALUES (' . $esc($n) . ",$kind," . $i++ . ')';
        }
        return $out;
    });

    $fill('faq', static function () use ($data, $esc) {
        $out = []; $i = 0;
        foreach ((array)($data['faq'] ?? []) as $f) $out[] = 'INSERT INTO faq (q,a,sort) VALUES (' . $esc($f[0]) . ',' . $esc($f[1]) . ',' . $i++ . ')';
        return $out;
    });

    $fill('instructions', static function () use ($data, $esc) {
        $out = []; $i = 0;
        foreach ((array)($data['instructions'] ?? []) as $x) $out[] = 'INSERT INTO instructions (title,steps,sort) VALUES (' . $esc($x[0]) . ',' . $esc(json_encode((array)$x[1], JSON_UNESCAPED_UNICODE)) . ',' . $i++ . ')';
        return $out;
    });

    $fill('pay_methods', static function () use ($data, $esc) {
        $out = []; $i = 0;
        foreach ((array)($data['pay_methods'] ?? []) as $x) $out[] = 'INSERT INTO pay_methods (title,txt,sort) VALUES (' . $esc($x[0]) . ',' . $esc($x[1]) . ',' . $i++ . ')';
        return $out;
    });

    $fill('connect_steps', static function () use ($data, $esc) {
        $out = []; $i = 0;
        foreach ((array)($data['steps'] ?? []) as $x) $out[] = 'INSERT INTO connect_steps (title,txt,sort) VALUES (' . $esc($x[0]) . ',' . $esc($x[1]) . ',' . $i++ . ')';
        return $out;
    });

    $fill('docs', static function () use ($cfg, $esc) {
        $out = []; $i = 0;
        foreach ((array)($cfg['docs'] ?? []) as $d) $out[] = 'INSERT INTO docs (title,url,sort) VALUES (' . $esc($d[0]) . ',' . $esc($d[1]) . ',' . $i++ . ')';
        return $out;
    });

    $fill('vacancies', static function () use ($data, $esc) {
        $v = (array)($data['vacancy'] ?? []);
        if (!$v) return [];
        $meta = (array)($v['meta'] ?? []);
        return [sprintf('INSERT INTO vacancies (title,sub,intro,salary,schedule,employment,training,duties,requirements,conditions,apply_note) VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)',
            $esc($v['title'] ?? ''), $esc($v['sub'] ?? ''), $esc($v['intro'] ?? ''),
            $esc($meta[0][0] ?? ''), $esc($meta[1][0] ?? ''), $esc($meta[2][0] ?? ''), $esc($meta[3][0] ?? ''),
            $esc(json_encode((array)($v['duties'] ?? []), JSON_UNESCAPED_UNICODE)),
            $esc(json_encode((array)($v['requirements'] ?? []), JSON_UNESCAPED_UNICODE)),
            $esc(json_encode((array)($v['conditions'] ?? []), JSON_UNESCAPED_UNICODE)),
            $esc($v['apply_note'] ?? ''))];
    });

    /* Страницы: берём path из sections набросков, строим дерево по префиксам URL. */
    if ((int)$pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() === 0) {
        $paths = array_keys((array)($data['sections'] ?? []));
        sort($paths);
        $ids = [];
        $ins = $pdo->prepare('INSERT INTO pages (path,title,crumb,parent_id,sort,seg,description,lead,blocks,menu_label) VALUES (?,?,?,?,?,?,?,?,?,?)');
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
                json_encode((array)($sec['blocks'] ?? []), JSON_UNESCAPED_UNICODE), $menuLabel]);
            $ids[$path] = (int)$pdo->lastInsertId();
        }
        $pdo->exec("INSERT INTO pages (path,title,crumb,parent_id,sort,is_home,description,lead,blocks,show_in_menu)
                    VALUES ('/','Интернет и телевидение в Елизово — Студия НОВА','',0,-1,1,
                    'Домашний интернет до 500 Мбит/с, кабельное ТВ более 50 каналов и интерактивное ТВ IPTVPORTAL без авторизации на любом тарифе.',
                    '', NULL, 0)");
        $log[] = 'Страниц создано: ' . (count($paths) + 1) . '.';
    } else {
        $log[] = 'Страницы уже есть — пропускаю.';
    }

    return $log;
}

if (PHP_SAPI === 'cli') {
    $lines = install();
    echo implode("\n", $lines), "\nГотово.\n";
}
