<?php
declare(strict_types=1);
/* Загрузчик контента CMS: MySQL -> структура $DATA (как в статичных набросках).
   При недоступной базе используется резервная копия var/cache/data.json,
   затем — исходные PHP-наброски src/content.php + src/config.php. */

final class Content
{
    private static ?array $data = null;

    public static function get(): array
    {
        if (self::$data !== null) return self::$data;

        if (Db::ok()) {
            try {
                $d = self::fromDb();
                self::saveCache($d);
                return self::$data = $d;
            } catch (Throwable $e) {
                if (!empty($GLOBALS['CFG']['debug'])) error_log('Content::fromDb: ' . $e->getMessage());
            }
        }
        $cache = dirname(__DIR__) . '/var/cache/data.json';
        if (is_file($cache)) {
            $d = json_decode((string)file_get_contents($cache), true);
            if (is_array($d)) return self::$data = $d;
        }
        return self::$data = (array)require dirname(__DIR__) . '/src/content.php';
    }

    /** Принудительное перечитывание (после сохранения в админке). */
    public static function reload(): array
    {
        self::$data = null;
        return self::get();
    }

    /* ------------------------------------------------------------------ */
    private static function j(?string $s, array $default = []): array
    {
        $v = json_decode((string)$s, true);
        return is_array($v) ? $v : $default;
    }

    private static function fromDb(): array
    {
        $s = Db::settingsMap();
        $g = static fn(string $k, string $d = ''): string => trim($s[$k] ?? '') !== '' ? $s[$k] : $d;

        $phones = [];
        foreach (Db::all('SELECT * FROM settings WHERE k LIKE ?', ['phone.%']) as $r) {
            $p = json_decode($r['v'], true);
            if (is_array($p) && !empty($p['tel'])) $phones[] = $p;
        }
        $hours = [];
        foreach (Db::all('SELECT * FROM settings WHERE k LIKE ?', ['hour.%']) as $r) {
            $h = json_decode($r['v'], true);
            if (is_array($h)) $hours[] = [$h[0] ?? '', $h[1] ?? ''];
        }

        $cfg = [
            'name'     => $g('site.name', 'Студия НОВА'),
            'legal'    => $g('site.legal', 'ООО «Студия НОВА»'),
            'city'     => $g('site.city', 'Елизово'),
            'tagline'  => $g('site.tagline', ''),
            'base'     => $g('site.base', ''),
            'cabinet'  => $g('site.cabinet', 'https://app.elizovo.ru/'),
            'old'      => $g('site.old', ''),
            'tz'       => $g('site.tz', 'Asia/Kamchatka'),
            'debug'    => ($s['site.debug'] ?? '0') === '1',
            'snow'     => ($s['site.snow'] ?? '1') === '1',
            'theme'    => $g('site.theme', 'day'),
            'address'  => $g('company.address', ''),
            'email'    => $g('company.email', ''),
            'max'      => ['label' => $g('max.label', ''), 'url' => $g('max.url', ''), 'note' => $g('max.note', '')],
            'messengers' => [
                'max' => [
                    'label' => $g('max.label', ''),
                    'url'   => $g('max.url', ''),
                    'note'  => $g('max.note', ''),
                    'hint'  => $g('max.hint', ''),
                ],
                'telegram' => [
                    'username'  => $g('tg.username', ''),
                    'enabled'   => ($s['tg.enabled'] ?? '1') === '1' ? '1' : '0',
                    'hint'      => $g('tg.hint', ''),
                    'bot_token' => $g('tg.bot_token', ''),
                    'chat_id'   => $g('tg.chat_id', ''),
                ],
            ],
            'gis2'     => [
                'enabled'      => ($s['gis2.enabled'] ?? '1') === '1' ? '1' : '0',
                'url'          => $g('gis2.url', ''),
                'org_id'       => $g('gis2.org_id', ''),
                'city'         => $g('gis2.city', 'elizovo'),
                'widget'       => ($s['gis2.widget'] ?? '0') === '1' ? '1' : '0',
                'map_link'     => ($s['gis2.map_link'] ?? '1') === '1' ? '1' : '0',
                'badge'        => ($s['gis2.badge'] ?? '1') === '1' ? '1' : '0',
                'rating_note'  => $g('gis2.rating_note', ''),
            ],
            'phones'   => $phones ?: [['label' => '', 'tel' => '', 'note' => '']],
            'hours'    => $hours,
            'footer'   => [
                'about' => $g('footer.about', ''),
                'links' => self::j($s['footer.links'] ?? null),
            ],
            'menu'     => [],
        ];

        /* ---------------------------------------------------- страницы */
        $rows  = Db::all('SELECT * FROM pages ORDER BY sort ASC, id ASC');
        $byId  = [];
        foreach ($rows as $r) $byId[(int)$r['id']] = $r;

        $sections = [];
        foreach ($rows as $r) {
            if (($r['status'] ?? 'published') !== 'published') continue;
            $path = $r['path'] === '' ? '/' : $r['path'];
            $page = [
                'title' => $r['title'], 'crumb' => $r['crumb'] ?: $r['title'],
                'desc'  => (string)($r['description'] ?? ''), 'lead' => (string)($r['lead_txt'] ?? ''),
                'blocks' => self::j($r['blocks']), 'view' => 'section',
            ];
            if ($r['seg'] !== '') $page['seg'] = $r['seg'];
            if ($r['is_home']) $page['view'] = 'home';
            $sections[$path] = $page;
        }

        /* Меню из дерева страниц: корневая страница с детьми -> группа с подменю. */
        $pub = static fn(array $p): bool => $p['show_in_menu'] && ($p['status'] ?? '') === 'published';
        $link = static function (array $p): array {
            $path = $p['path'] === '' ? '/' : $p['path'];
            return [$path, $p['menu_label'] ?: $p['title']];
        };
        $menu = [];
        foreach ($rows as $r) {
            if ((int)$r['parent_id'] !== 0 || !$pub($r)) continue;
            $href = $r['path'] === '' ? '/' : $r['path'];
            if ($r['is_home']) continue;                       // главная не дублируется в меню
            if ($r['in_header']) { $menu[] = [$href, $r['menu_label'] ?: $r['title'], [], rtrim($href, '/')]; continue; }
            $sub = [];
            foreach ($rows as $c) {
                if ((int)($c['parent_id'] ?? 0) === (int)$r['id'] && $pub($c)) $sub[] = $link($c);
            }
            if ($sub && $r['show_in_menu']) array_unshift($sub, $link($r));
            $menu[] = [$href, $r['menu_label'] ?: $r['title'], $sub, rtrim($href, '/')];
        }
        $cfg['menu'] = $menu;

        /* ------------------------------------------------------ новости */
        $news = [];
        foreach (Db::all('SELECT * FROM news WHERE status="published" ORDER BY pinned DESC, news_date DESC, id DESC') as $n) {
            $news[] = [
                'slug' => $n['slug'], 'date' => $n['news_date'], 'kind' => $n['kind'],
                'title' => $n['title'], 'lead' => (string)$n['lead_txt'],
                'body' => self::j($n['body']), 'image' => $n['image_id'] ? '/uploads/' . self::mediaFile((int)$n['image_id']) : '',
                'views' => (int)$n['views'],
            ];
        }
        $kinds = [];
        foreach (Db::all('SELECT * FROM news_kinds ORDER BY sort, id') as $k) $kinds[$k['slug']] = $k['label'];

        /* ------------------------------------------------------- тарифы */
        $tariffs = [];
        foreach (Db::all('SELECT * FROM tariffs WHERE active=1 ORDER BY sort, id') as $t) {
            $x = ['n' => $t['name'], 'speed' => (int)$t['speed'], 'price' => (float)$t['price'],
                  'note' => $t['note'], 'tech' => $t['tech'], 'tech_note' => $t['tech_note'],
                  'hit' => (bool)$t['is_hit']];
            $tariffs[$t['segment']][] = array_filter($x, static fn($v) => $v !== '' && $v !== null);
        }
        $notes = array_column(Db::all('SELECT txt FROM tariff_notes ORDER BY sort, id'), 'txt');

        /* ------------------------------------------- прочий структурированный */
        $cov = ['towns' => [], 'snt' => []];
        foreach (Db::all('SELECT name, kind FROM coverage_items ORDER BY sort, id') as $c) {
            $cov[$c['kind'] === 'snt' ? 'snt' : 'towns'][] = $c['name'];
        }
        $faq = array_map(static fn($r) => [$r['q'], $r['a']],
            Db::all('SELECT q, a FROM faq ORDER BY sort, id'));
        $instr = array_map(static fn($r) => [$r['title'], self::j($r['steps'])],
            Db::all('SELECT title, steps FROM instructions ORDER BY sort, id'));
        $pay = array_map(static fn($r) => [$r['title'], $r['txt']],
            Db::all('SELECT title, txt FROM pay_methods ORDER BY sort, id'));
        $steps = array_map(static fn($r) => [$r['title'], $r['txt']],
            Db::all('SELECT title, txt FROM connect_steps ORDER BY sort, id'));
        $docs = array_map(static fn($r) => [$r['title'], $r['url']],
            Db::all('SELECT title, url FROM docs ORDER BY sort, id'));

        $vac = Db::one('SELECT * FROM vacancies WHERE active=1 ORDER BY sort, id LIMIT 1');
        $vacancy = $vac ? [
            'title' => $vac['title'], 'sub' => $vac['sub'], 'intro' => (string)$vac['intro'],
            'meta' => array_values(array_filter([
                $vac['salary']    ? [$vac['salary'], 'заработная плата на руки'] : null,
                $vac['schedule']  ? [$vac['schedule'], 'график работы'] : null,
                $vac['employment']? [$vac['employment'], 'трудоустройство'] : null,
                $vac['training']  ? [$vac['training'], 'обучение за счёт компании'] : null,
            ])),
            'duties' => self::j($vac['duties']), 'requirements' => self::j($vac['requirements']),
            'conditions' => self::j($vac['conditions']), 'apply_note' => (string)$vac['apply_note'],
        ] : [];

        $ktv = json_decode($s['ktv'] ?? '{}', true) ?: [];

        return [
            'company_card' => json_decode($s['company_card'] ?? '{}', true) ?: [],
            'iptv'         => json_decode($s['iptv'] ?? '{}', true) ?: [],
            'ktv'          => $ktv,
            'segments'     => json_decode($s['segments'] ?? '{}', true) ?: [],
            'tariffs'      => $tariffs,
            'tariff_notes' => $notes,
            'coverage'     => $cov,
            'faq'          => $faq,
            'instructions' => $instr,
            'pay_methods'  => $pay,
            'steps'        => $steps,
            'news'         => $news,
            'news_kinds'   => $kinds,
            'vacancy'      => $vacancy,
            'sections'     => $sections,
            'cfg'          => $cfg,
        ];
    }

    private static array $mediaCache = [];
    public static function mediaFile(int $id): string
    {
        if (!isset(self::$mediaCache[$id])) {
            self::$mediaCache[$id] = (string)Db::val('SELECT filename FROM media WHERE id=?', [$id]);
        }
        return self::$mediaCache[$id];
    }

    public static function saveCache(array $d): void
    {
        $dir = dirname(__DIR__) . '/var/cache';
        if (!is_dir($dir)) @mkdir($dir, 0770, true);
        $out = $d; unset($out['cfg']); // конфиг живёт отдельно
        @file_put_contents($dir . '/data.json', json_encode($out, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
