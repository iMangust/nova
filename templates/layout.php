<!doctype html>
<html lang="ru" data-theme="<?= e($CFG['theme']) ?>" data-text="base">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page['title']) ?><?= $path === '/' ? '' : ' — ' . e($CFG['name']) ?></title>
<meta name="description" content="<?= e($page['desc'] ?? ($page['lead'] ?? $CFG['tagline'])) ?>">
<?php if (!empty($CFG['debug'])): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<link rel="canonical" href="<?= e($CFG['base'] . ($path === '/' ? '/' : $path)) ?>">
<meta property="og:title" content="<?= e($page['title']) ?>">
<meta property="og:description" content="<?= e($page['desc'] ?? ($page['lead'] ?? $CFG['tagline'])) ?>">
<meta property="og:type" content="website"><meta property="og:locale" content="ru_RU">
<meta name="theme-color" content="#EEF6FA" id="metaTheme">
<link rel="icon" href="/assets/img/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/tokens.css">
<link rel="stylesheet" href="/assets/css/site.css">
<script>try{var t=localStorage.getItem('nova.site.theme');if(t)document.documentElement.setAttribute('data-theme',JSON.parse(t));var s=localStorage.getItem('nova.site.text');if(s)document.documentElement.setAttribute('data-text',JSON.parse(s))}catch(e){}</script>
</head>
<body>
<svg class="sprite" aria-hidden="true"><defs>
<symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3.2 9.4h17.6M3.2 14.6h17.6"/><path d="M12 3c3.2 3 3.2 15 0 18M12 3c-3.2 3-3.2 15 0 18"/></symbol>
<symbol id="i-rub" viewBox="0 0 24 24"><path d="M9.6 20V4h4.2a4.2 4.2 0 0 1 0 8.4H9.6"/><path d="M6 12.4h9.6"/><path d="M6 16.2h7"/></symbol>
<symbol id="i-play" viewBox="0 0 24 24"><path d="M8.5 5.4 18.6 12 8.5 18.6z"/></symbol>
<symbol id="i-mobile" viewBox="0 0 24 24"><rect x="7" y="2.6" width="10" height="18.8" rx="2.6"/><path d="M10.6 18.4h2.8"/></symbol>
<symbol id="i-leaf" viewBox="0 0 24 24"><path d="M4.5 19.5c0-8 5.5-13.5 15-14.5 0 9.5-5.5 15-13 15h-2z"/><path d="M4.5 19.5c3-4.5 6.5-7 11-9"/></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
<symbol id="i-brief" viewBox="0 0 24 24"><rect x="3" y="7.4" width="18" height="12.6" rx="2.6"/><path d="M9 7.4V5.6A1.6 1.6 0 0 1 10.6 4h2.8A1.6 1.6 0 0 1 15 5.6v1.8"/><path d="M3 12.6h18"/><path d="M10.6 12.6h2.8"/></symbol>
<symbol id="i-sig" viewBox="0 0 24 24"><path d="M4.5 15a10 10 0 0 1 15 0"/><path d="M7.8 18a6 6 0 0 1 8.4 0"/><circle cx="12" cy="20.6" r="1.1" fill="currentColor" stroke="none"/><path d="M1.5 11.6a14.5 14.5 0 0 1 21 0"/></symbol>
<symbol id="i-tv" viewBox="0 0 24 24"><rect x="2.5" y="6.5" width="19" height="12.5" rx="2.4"/><path d="M8 3.5 12 6.5l4-3"/><path d="M9 21.5h6"/></symbol>
<symbol id="i-wal" viewBox="0 0 24 24"><rect x="2.5" y="5.5" width="19" height="14" rx="3.2"/><path d="M2.5 10h19"/><circle cx="17" cy="14.6" r="1.3" fill="currentColor" stroke="none"/></symbol>
<symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13.4 2.6 5.6 13.4h5l-1.4 8 8.2-11.2h-5.2z"/></symbol>
<symbol id="i-ph" viewBox="0 0 24 24"><path d="M6.4 3.6h3l1.5 4-2 1.4a11.5 11.5 0 0 0 5.7 5.7l1.4-2 4 1.5v3a2 2 0 0 1-2.2 2A16.6 16.6 0 0 1 4.4 5.8a2 2 0 0 1 2-2.2z"/></symbol>
<symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5.5" width="18" height="13" rx="2.6"/><path d="m3.8 7 8.2 6 8.2-6"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s6.6-6.1 6.6-11a6.6 6.6 0 1 0-13.2 0C5.4 14.9 12 21 12 21z"/><circle cx="12" cy="10" r="2.4"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M4.5 12.8 9.4 17.6 19.5 6.8"/></symbol>
<symbol id="i-chev" viewBox="0 0 24 24"><path d="M9.5 5.5 16 12l-6.5 6.5"/></symbol>
<symbol id="i-doc" viewBox="0 0 24 24"><path d="M6 3.6h7.4L19 9.2v11.2H6z"/><path d="M13.2 3.8v5.6h5.4"/><path d="M8.6 13h7M8.6 16.4h5"/></symbol>
<symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></symbol>
<symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 4.2 21 19.4H3z"/><path d="M12 9.6v4.2"/><circle cx="12" cy="16.6" r="1" fill="currentColor" stroke="none"/></symbol>
<symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5.4"/><circle cx="12" cy="7.9" r="1" fill="currentColor" stroke="none"/></symbol>
<symbol id="i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.6 9.4a2.5 2.5 0 1 1 3.6 2.3c-.8.5-1.2 1-1.2 1.9"/><circle cx="12" cy="17" r="1" fill="currentColor" stroke="none"/></symbol>
<symbol id="i-sl" viewBox="0 0 24 24"><path d="M4 7.4h10M18 7.4h2M4 16.6h4M12 16.6h8"/><circle cx="16" cy="7.4" r="2.2"/><circle cx="10" cy="16.6" r="2.2"/></symbol>
<symbol id="i-cal" viewBox="0 0 24 24"><rect x="3.5" y="5.5" width="17" height="15" rx="3"/><path d="M3.5 10h17M8 3.5v4M16 3.5v4"/><circle cx="8.6" cy="14.4" r="1.1" fill="currentColor" stroke="none"/><circle cx="12" cy="14.4" r="1.1" fill="currentColor" stroke="none"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8.4" r="3.6"/><path d="M4.8 20.2a7.2 7.2 0 0 1 14.4 0"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></symbol>
<symbol id="i-moon" viewBox="0 0 24 24"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
<symbol id="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="11.5" height="11.5" rx="2.6"/><path d="M15.4 5.6a2.1 2.1 0 0 0-2.1-2.1H5.6a2.1 2.1 0 0 0-2.1 2.1v7.7a2.1 2.1 0 0 0 2.1 2.1"/></symbol>
<symbol id="i-ext" viewBox="0 0 24 24"><path d="M14 4.5h5.5V10"/><path d="M19.5 4.5 11 13"/><path d="M18 14.6v3.9a1.9 1.9 0 0 1-1.9 1.9H5.6a1.9 1.9 0 0 1-1.9-1.9V8a1.9 1.9 0 0 1 1.9-1.9h3.9"/></symbol>
<symbol id="i-star" viewBox="0 0 24 24"><path d="m12 3.6 2.7 5.5 6 .9-4.35 4.24 1.03 6-5.38-2.83L6.62 20.24l1.03-6L3.3 10l6-.9z"/></symbol>
<symbol id="i-tg" viewBox="0 0 24 24"><path d="M21.5 4.2 2.9 11.4c-.9.35-.88 1.66.03 1.94l4.6 1.46 1.75 5.1c.27.8 1.3.98 1.83.32l2.4-2.98 4.55 3.34c.72.53 1.73.13 1.92-.75l3.05-14.6c.22-1.04-.84-1.86-1.53-1.02zM9.2 14.1l8.1-6.35-6.6 7.55-.25 3.4z"/></symbol>
</defs></svg>

<a class="skip" href="#main">К содержимому</a>

<header class="head">
  <div class="head-top"><div class="wrap row">
    <span class="pill"><?= ic('i-pin') ?>Елизовский муниципальный округ</span>
    <span class="pill"><?= ic('i-clock') ?>Круглосуточная поддержка</span>
    <span class="grow"></span>
    <a class="tl" href="tel:<?= e($CFG['phones'][0]['tel']) ?>"><?= e($CFG['phones'][0]['label']) ?></a>
    <a class="tl" href="tel:<?= e($CFG['phones'][1]['tel']) ?>"><?= e($CFG['phones'][1]['label']) ?></a>
    <button class="ib" type="button" data-act="text" aria-label="Размер текста">Aa</button>
    <button class="ib" type="button" data-act="theme" aria-pressed="false" aria-label="Ночная тема"><?= ic('i-moon') ?></button>
  </div></div>
  <div class="head-main"><div class="wrap row">
    <a class="logo" href="/" aria-label="<?= e($CFG['name']) ?> — на главную">
      <img class="lg-day" src="/assets/img/logo_blue.svg" alt="<?= e($CFG['name']) ?>" height="56" onerror="this.onerror=null;this.src='/assets/img/icon.svg'">
      <img class="lg-night" src="/assets/img/logo_white.svg" alt="<?= e($CFG['name']) ?>" height="56" onerror="this.onerror=null;this.src='/assets/img/icon.svg'">
    </a>
    <nav class="nav" id="nav" aria-label="Основное меню">
      <?php foreach ($CFG['menu'] as $m): $on = ($path === $m[3] || strpos($path, $m[3] . '/') === 0); ?>
      <div class="nav-i<?= $on ? ' on' : '' ?>">
        <a href="<?= e($m[0]) ?>"><?= e($m[1]) ?></a>
        <?php if ($m[2]): ?>
        <button class="nav-t" type="button" aria-expanded="false" aria-label="Подменю: <?= e($m[1]) ?>"><?= ic('i-chev') ?></button>
        <div class="sub"><?php foreach ($m[2] as $s): ?><a href="<?= e($s[0]) ?>"<?= ext((string)$s[0]) ?>><?= e($s[1]) ?></a><?php endforeach; ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <div class="nav-m">
        <a class="btn" href="/podklyuchenie">Оставить заявку</a>
        <a class="btn g" href="<?= e($CFG['cabinet']) ?>" target="_blank" rel="noopener">Личный кабинет</a>
        <a class="btn g" href="tel:<?= e($CFG['phones'][0]['tel']) ?>">Круглосуточная поддержка</a>
      </div>
    </nav>
    <button class="ib sb" id="sb" type="button" data-act="search" aria-label="Поиск по сайту" title="Поиск по сайту (Ctrl+K)"><?= ic('i-search') ?></button>
    <?php $gisBadge = ($CFG['gis2']['enabled'] ?? '1') === '1' && ($CFG['gis2']['badge'] ?? '1') === '1' && trim((string)($CFG['gis2']['url'] ?? '')) !== ''; ?>
    <?php if ($gisBadge): ?>
    <a class="chip2gis" href="<?= e($CFG['gis2']['url']) ?>" target="_blank" rel="noopener" title="Студия НОВА на карте 2ГИС — отзывы и рейтинг"><?= ic('i-pin') ?><span>Мы в&nbsp;2ГИС</span></a>
    <?php endif; ?>
    <a class="btn g cab" href="<?= e($CFG['cabinet']) ?>" target="_blank" rel="noopener" aria-label="Личный кабинет"><?= ic('i-user') ?><span class="cab-t">Кабинет</span></a>
    <a class="btn cta-btn" href="/podklyuchenie">Оставить заявку</a>
    <button class="ib burger" id="burger" type="button" data-act="burger" aria-expanded="false" aria-controls="nav" aria-label="Меню"><?= ic('i-menu') ?></button>
  </div></div>
</header>

<div class="smodal" id="smodal" hidden role="dialog" aria-modal="true" aria-label="Поиск по сайту">
  <div class="sbox">
    <div class="sfld"><?= ic('i-search') ?><input id="sq" type="search" placeholder="Тарифы, оплата, зона покрытия…" autocomplete="off" aria-label="Поисковый запрос"></div>
    <button class="ib" type="button" data-act="search-close" aria-label="Закрыть поиск"><?= ic('i-x') ?></button>
  </div>
  <div class="sres" id="sres"><p class="smut">Начните вводить запрос — найдём по страницам, новостям и тарифам.</p></div>
</div>

<main id="main"><?= $body ?></main>

<footer class="foot"><div class="wrap">
  <div class="cols">
    <div class="f-brand">
      <img src="/assets/img/logo_white.svg" alt="<?= e($CFG['name']) ?>" height="50" onerror="this.onerror=null;this.src='/assets/img/icon.svg'">
      <p>Кабельное телевидение и скоростной интернет по собственной оптоволоконной сети, охватывающей Елизовский муниципальный округ.</p>
      <div class="f-links">
        <a href="/company">О компании</a><a href="/company/vakansii">Вакансии</a><a href="/company/kontakty">Контакты</a>
      </div>
      <a class="btn sm" href="/podklyuchenie">Оставить заявку</a>
    </div>
    <div><h4>Услуги</h4><div class="ln">
      <a href="/internet/tarify/mkd">Тарифы для квартир</a>
      <a href="/internet/tarify/chastnyy-sektor">Частный сектор и СНТ</a>
      <a href="/internet/tarify/yurlicam">Юридическим лицам</a>
      <a href="/internet/pokrytie">Зона покрытия</a>
    </div></div>
    <div><h4>Телевидение</h4><div class="ln">
      <a href="/tv">Все о телевидении</a>
      <a href="/tv/kabelnoe">Кабельное ТВ</a>
      <a href="/tv/iptv">Интерактивное ТВ</a>
      <a href="/tv/tarify">Подключение и расценки</a>
      <a href="/abonentam/instrukcii">Инструкции</a>
    </div></div>
    <div><h4>Контакты</h4><div class="ln">
      <?php foreach ($CFG['phones'] as $p): ?><a href="tel:<?= e($p['tel']) ?>"><?= e($p['label']) ?></a><?php endforeach; ?>
      <a href="<?= e(maxUrl()) ?>" target="_blank" rel="noopener">MAX <?= e($CFG['max']['label']) ?></a>
      <a href="mailto:<?= e($CFG['email']) ?>"><?= e($CFG['email']) ?></a>
      <span>Елизово, ул. Ленина, 29</span>
      <span>Пн–Пт 10:00–19:00, Сб–Вс 10:00–17:00</span>
      <a href="/abonentam/oplata">Способы оплаты</a>
    </div></div>
  </div>
  <div class="btm">
    <span>© <span id="year">2026</span> <?= e($CFG['legal']) ?></span>
    <span class="grow"></span>
    <?php foreach ($CFG['docs'] as $d): ?><a href="<?= e($d[1]) ?>" target="_blank" rel="noopener"><?= e($d[0]) ?></a><?php endforeach; ?>
  </div>
</div></footer>

<div class="cookie" id="cookie" hidden>
  <span class="grow">Мы используем файлы cookie и обрабатываем пользовательские данные в соответствии с политикой конфиденциальности.</span>
  <button class="btn sm" type="button" data-act="cookie">Принять</button>
</div>
<?= floatMax() ?>
<script>window.SITE_INDEX = <?= searchIndex() ?>;</script>
<script src="/assets/js/site.js" defer></script>
</body>
</html>