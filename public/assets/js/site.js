/* Студия НОВА — сайт. Без зависимостей и без сборки. */
(function () {
'use strict';

var d = document, root = d.documentElement;

var LS = {
  g: function (k, f) { try { var v = localStorage.getItem('nova.site.' + k); return v == null ? f : JSON.parse(v); } catch (e) { return f; } },
  s: function (k, v) { try { localStorage.setItem('nova.site.' + k, JSON.stringify(v)); } catch (e) {} }
};
var $  = function (s, r) { return (r || d).querySelector(s); },
    $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };

function norm(s) { return String(s == null ? '' : s).toLowerCase().replace(/ё/g, 'е').replace(/[«»"'’\s.\-–—]/g, ''); }

function copyTxt(s) {
  if (!s) return false;
  var ok = false;
  try {
    var a = d.createElement('textarea');
    a.value = s; a.setAttribute('readonly', '');
    a.style.cssText = 'position:fixed;left:-9999px;top:0';
    d.body.appendChild(a); a.select(); a.setSelectionRange(0, s.length);
    ok = d.execCommand('copy'); d.body.removeChild(a);
  } catch (x) { ok = false; }
  if (!ok && navigator.clipboard && navigator.clipboard.writeText) { try { navigator.clipboard.writeText(s); } catch (x) {} }
  return ok;
}

function theme(t) {
  root.setAttribute('data-theme', t); LS.s('theme', t);
  var m = $('#metaTheme'); if (m) m.setAttribute('content', t === 'night' ? '#04222F' : '#EEF6FA');
  var b = $('[data-act="theme"]'); if (b) { b.setAttribute('aria-pressed', String(t === 'night')); b.setAttribute('aria-label', t === 'night' ? 'Дневная тема' : 'Ночная тема'); }
}
function text(v) {
  root.setAttribute('data-text', v); LS.s('text', v);
  var b = $('[data-act="text"]');
  if (b) b.setAttribute('aria-label', 'Размер текста: ' + ({ base: 'обычный', lg: 'крупный', xl: 'очень крупный' }[v]));
}
function nav(open) {
  var n = $('#nav'), b = $('#burger'); if (!n || !b) return;
  n.classList.toggle('open', open); b.setAttribute('aria-expanded', String(open));
  d.body.classList.toggle('lock', open);
  if (!open) closeSubs();
}
function sub(btn, open) {
  var box = btn.parentNode;
  box.classList.toggle('open', open);
  btn.setAttribute('aria-expanded', String(open));
  if (open) {
    $$('.nav-i').forEach(function (x) {
      if (x !== box) { x.classList.remove('open'); var t = $('.nav-t', x); if (t) t.setAttribute('aria-expanded', 'false'); }
    });
  }
}
function closeSubs() {
  $$('.nav-i').forEach(function (x) {
    x.classList.remove('open');
    var t = $('.nav-t', x); if (t) t.setAttribute('aria-expanded', 'false');
  });
}
function stuck() { var h = $('.head'); if (h) h.classList.toggle('stuck', (window.pageYOffset || root.scrollTop || 0) > 6); }

/* --- зона покрытия: живой поиск и фильтр --- */
function covInit() {
  $$('.cov-item').forEach(function (c) { c.dataset.name = norm(c.textContent); });
}
function covApply() {
  var box = $('.cov'); if (!box) return;
  var inp = $('#covSearch');
  var q = norm(inp ? inp.value : '');
  var f = box.dataset.filter || 'all';
  var shown = 0;
  $$('.cov-item', box).forEach(function (c) {
    var ok = (f === 'all' || c.dataset.kind === f) && (!q || (c.dataset.name || '').indexOf(q) >= 0);
    c.hidden = !ok; if (ok) shown++;
  });
  $$('.cov-g', box).forEach(function (g) {
    var any = $$('.cov-item', g).some(function (c) { return !c.hidden; });
    g.hidden = !any;
  });
  var cnt = $('#covCount'); if (cnt) cnt.textContent = String(shown);
  var em = $('#covEmpty'); if (em) em.hidden = shown > 0;
  var rs = $('#covReset'); if (rs) rs.hidden = !(q || f !== 'all');
}
function covReset() {
  var box = $('.cov'); if (!box) return;
  box.dataset.filter = 'all';
  $$('[data-covfilter]', box).forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.covfilter === 'all')); });
  var s = $('#covSearch'); if (s) { s.value = ''; s.focus(); }
  covApply();
}

/* --- виджет 2ГИС: ленивая подгрузка iframe, если сервис включён --- */
function gisInit() {
  var el = $('.gis-widget[data-gis-src]'); if (!el) return;
  function load() {
    if (el.dataset.loaded) return;
    el.dataset.loaded = '1';
    var f = d.createElement('iframe');
    f.src = el.dataset.gisSrc; f.loading = 'lazy'; f.title = 'Рейтинг Студии НОВА в 2ГИС';
    f.setAttribute('allowfullscreen', '');
    f.style.cssText = 'width:100%;min-height:340px;border:0;border-radius:14px;background:#fff';
    el.appendChild(f);
  }
  if (!('IntersectionObserver' in window)) { load(); return; }
  var io = new IntersectionObserver(function (en) {
    en.forEach(function (x) { if (x.isIntersecting) { load(); io.disconnect(); } });
  }, { rootMargin: '200px' });
  io.observe(el);
}

/* --- выпадающее меню: удержание при наведении --- */
function bindHoverMenu() {
  var fine = window.matchMedia ? window.matchMedia('(hover:hover) and (pointer:fine)') : null;
  var closeTimer = 0;
  function desktop() { return (!fine || fine.matches) && window.innerWidth > 1080; }

  $$('.nav-i').forEach(function (item) {
    var btn = $('.nav-t', item);
    if (!btn) return;
    item.addEventListener('pointerenter', function (ev) {
      if (!desktop() || (ev.pointerType && ev.pointerType !== 'mouse')) return;
      clearTimeout(closeTimer); sub(btn, true);
    });
    item.addEventListener('pointerleave', function (ev) {
      if (!desktop() || (ev.pointerType && ev.pointerType !== 'mouse')) return;
      clearTimeout(closeTimer);
      closeTimer = setTimeout(function () { sub(btn, false); }, 320);
    });
    item.addEventListener('focusin', function () { if (desktop()) { clearTimeout(closeTimer); sub(btn, true); } });
    item.addEventListener('focusout', function (ev) {
      if (!desktop()) return;
      if (ev.relatedTarget && item.contains(ev.relatedTarget)) return;
      clearTimeout(closeTimer);
      closeTimer = setTimeout(function () { sub(btn, false); }, 160);
    });
  });

  var navBox = $('#nav');
  if (navBox) navBox.addEventListener('pointerenter', function () { if (desktop()) clearTimeout(closeTimer); });
}

d.addEventListener('click', function (e) {
  var el = e.target && e.target.closest ? e.target : null;
  if (!el) return;

  var t = el.closest('[data-act]');
  if (t) {
    var a = t.dataset.act;
    if (a === 'theme')  { e.preventDefault(); theme(root.getAttribute('data-theme') === 'night' ? 'day' : 'night'); }
    if (a === 'text')   { e.preventDefault(); var o = ['base', 'lg', 'xl'], i = o.indexOf(root.getAttribute('data-text') || 'base'); text(o[(i + 1) % 3]); }
    if (a === 'burger') { e.preventDefault(); nav(!$('#nav').classList.contains('open')); }
    if (a === 'cookie') { e.preventDefault(); LS.s('cookie', 1); var c = $('#cookie'); if (c) c.hidden = true; }
    if (a === 'cov-reset') { e.preventDefault(); covReset(); }
    if (a === 'max-send' || a === 'msg-send') {
      var txt = t.dataset.text || t.dataset.msg;
      if (!txt) { var box = $('#maxText'); txt = box ? box.value : ''; }
      copyTxt(txt);
      var scope = t.closest('.job-apply') || t.closest('.card') || d;
      var n = $('#msgNote', scope) || $('#maxNote', scope) || $('#msgNote') || $('#maxNote');
      if (n) n.hidden = false;
    }
    if (a === 'msg-pick') {
      var src = $(t.dataset.msgSrc || '#msgPreset');
      var msg = src ? src.value : '';
      copyTxt(msg);
      var nn = t.closest('.msgw') ? $('#msgNote', t.closest('.msgw')) : $('#msgNote');
      if (nn) nn.hidden = false;
      window.open(t.dataset.url, '_blank', 'noopener');
    }
    if (a === 'copy-text') {
      e.preventDefault();
      var s = $(t.dataset.src || '#maxText');
      if (s) { copyTxt(s.value); var n2 = $('#msgNote') || $('#maxNote'); if (n2) n2.hidden = false; }
    }
  }

  var sb = el.closest('.nav-t');
  if (sb) { e.preventDefault(); sub(sb, !sb.parentNode.classList.contains('open')); return; }
  if (!el.closest('.nav-i')) closeSubs();
  if (el.closest('#nav a') && window.innerWidth <= 1080) nav(false);

  var cf = el.closest('[data-covfilter]');
  if (cf) {
    e.preventDefault();
    var cbox = cf.closest('.cov');
    if (cbox) {
      cbox.dataset.filter = cf.dataset.covfilter;
      $$('[data-covfilter]', cbox).forEach(function (b) { b.setAttribute('aria-pressed', String(b === cf)); });
      covApply();
    }
    return;
  }

  var f = el.closest('[data-filter]');
  if (f) {
    e.preventDefault();
    var wrap = f.closest('.newsbox') || d;
    var v = f.dataset.filter, shown = 0;
    $$('[data-filter]', wrap).forEach(function (b) { b.setAttribute('aria-pressed', String(b === f)); });
    $$('.ncard', wrap).forEach(function (c) {
      var ok = v === 'all' || c.dataset.kind === v;
      c.hidden = !ok; if (ok) shown++;
    });
    var em = $('.news-empty', wrap); if (em) em.hidden = shown > 0;
  }
});

d.addEventListener('input', function (e) { if (e.target.id === 'covSearch') covApply(); });
d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { nav(false); closeSubs(); } });

function reveal() {
  var els = $$('.rv');
  if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) {
    els.forEach(function (x) { x.classList.add('in'); }); return;
  }
  var io = new IntersectionObserver(function (en) {
    en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } });
  }, { rootMargin: '0px 0px -8% 0px' });
  els.forEach(function (x) { io.observe(x); });
}

function snow() {
  var cv = $('#snow'); if (!cv || !cv.getContext) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || window.innerWidth < 768) return;
  var cx = cv.getContext('2d'), W = 0, H = 0, fl = [], raf = 0;
  function mk(seed) {
    return { x: Math.random() * W, y: seed ? Math.random() * H : -8, r: Math.random() * 1.5 + .5,
             s: Math.random() * .3 + .12, d: Math.random() * 6.28, w: Math.random() * .5 + .15, o: Math.random() * .4 + .2 };
  }
  function size() {
    var p = cv.parentNode, dp = Math.min(window.devicePixelRatio || 1, 2);
    W = p.clientWidth; H = p.clientHeight;
    cv.width = Math.round(W * dp); cv.height = Math.round(H * dp);
    cv.style.width = W + 'px'; cv.style.height = H + 'px';
    cx.setTransform(dp, 0, 0, dp, 0, 0);
    fl = []; for (var i = 0, n = Math.min(60, Math.round(W * H / 26000)); i < n; i++) fl.push(mk(true));
  }
  function tick() {
    cx.clearRect(0, 0, W, H);
    for (var i = 0; i < fl.length; i++) {
      var f = fl[i];
      f.y += f.s; f.d += .012; f.x += Math.sin(f.d) * f.w * .35;
      if (f.y > H + 8) { fl[i] = mk(false); continue; }
      cx.beginPath(); cx.arc(f.x, f.y, f.r, 0, 6.2832);
      cx.fillStyle = 'rgba(234,244,246,' + f.o + ')'; cx.fill();
    }
    raf = requestAnimationFrame(tick);
  }
  function ctl() {
    if (raf) { cancelAnimationFrame(raf); raf = 0; }
    if (!d.hidden) { size(); raf = requestAnimationFrame(tick); } else cx.clearRect(0, 0, W, H);
  }
  size(); ctl();
  d.addEventListener('visibilitychange', ctl);
  var t = 0;
  window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(ctl, 200); });
}

function init() {
  root.classList.add('js');
  theme(LS.g('theme', root.getAttribute('data-theme') || 'day'));
  text(LS.g('text', 'base'));
  var c = $('#cookie'); if (c) c.hidden = !!LS.g('cookie', 0);
  var y = $('#year'); if (y) y.textContent = String(new Date().getFullYear());
  stuck();
  window.addEventListener('scroll', stuck, { passive: true });
  bindHoverMenu();
  covInit(); covApply();
  gisInit();
  reveal();
  snow();
}
function boot() { try { init(); } catch (e) { root.classList.remove('js'); } }
if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', boot); else boot();
})();