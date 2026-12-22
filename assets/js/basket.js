/* Boxkart · public home page: the box shop (categories, search, sizes, actual price) and the visitor's basket.
   The basket stays on this device (localStorage "bk-basket", the same form as the HTML file's); after login the
   Box Units page moves it into a draft quote. */
(function () {
  'use strict';
  var KEY = 'bk-basket', PAGE = 12, shown = PAGE, cat = 'all', q = '', vm = '2d';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var cards = $$('#gb-grid .gb-card'), byPid = {}, PR = {}, NAME = {};
  cards.forEach(function (c) { byPid[c.dataset.pid] = c; NAME[c.dataset.pid] = c.dataset.name; try { PR[c.dataset.pid] = JSON.parse(c.dataset.pr || '{}'); } catch (e) { PR[c.dataset.pid] = {}; } });
  var inr = function (n) { n = Math.round(n); var s = String(Math.abs(n)), l = s.slice(-3), r = s.slice(0, -3); if (r) l = r.replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + l; return (n < 0 ? '−' : '') + '₹' + l; };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ICO = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 10h15l-1.6 9.1a2 2 0 0 1-2 1.6H8.1a2 2 0 0 1-2-1.6z"/><path d="M9 10l3-6 3 6"/><path d="M10 14v3M14 14v3"/></svg>';

  /* ---------- basket ---------- */
  var L = [];
  var unit = function (pid, H, W, D) { var m = PR[pid]; return m && m[H + 'x' + W + 'x' + D] ? +m[H + 'x' + W + 'x' + D] : 0; };
  function load() {
    try { var v = JSON.parse(localStorage.getItem(KEY) || 'null'); L = v && Array.isArray(v.lines) ? v.lines.filter(function (l) { return l && byPid[l.pid] && +l.qty > 0 && unit(l.pid, +l.H, +l.W, +l.D) > 0; }).map(function (l) { return { pid: l.pid, H: +l.H, W: +l.W, D: +l.D, qty: Math.min(999, Math.max(1, Math.round(+l.qty))) }; }) : []; } catch (e) { L = []; }
  }
  function save() { try { if (L.length) localStorage.setItem(KEY, JSON.stringify({ lines: L, at: Date.now() })); else localStorage.removeItem(KEY); } catch (e) {} }
  var find = function (pid, H, W, D) { for (var i = 0; i < L.length; i++) if (L[i].pid === pid && L[i].H === H && L[i].W === W && L[i].D === D) return L[i]; return null; };
  var count = function () { return L.reduce(function (s, l) { return s + l.qty; }, 0); };
  var total = function () { return L.reduce(function (s, l) { return s + unit(l.pid, l.H, l.W, l.D) * l.qty; }, 0); };
  function put(pid, H, W, D, n) { var l = find(pid, H, W, D); if (l) l.qty = Math.min(999, l.qty + n); else L.push({ pid: pid, H: H, W: W, D: D, qty: Math.min(999, n) }); save(); }
  function qty(pid, H, W, D, d) { var l = find(pid, H, W, D); if (!l) return; l.qty += d; if (l.qty <= 0) L.splice(L.indexOf(l), 1); else l.qty = Math.min(999, l.qty); save(); }
  var bx = function (n) { return n === 1 ? 'box' : 'boxes'; };

  /* ---------- a card: its size, price and Add control ---------- */
  function cfg(c) { var o = {}; $$('select[data-gbsz]', c).forEach(function (s) { o[s.dataset.gbsz] = +s.value; }); return o; }
  function ctl(c) {
    var z = cfg(c), pid = c.dataset.pid, u = unit(pid, z.H, z.W, z.D), pb = $('.gb-price b', c), box = $('.gb-ctl', c);
    if (!pb || !box || !c.dataset.pr) return;
    pb.textContent = u > 0 ? inr(u) : '—';
    var l = find(pid, z.H, z.W, z.D), nm = esc(NAME[pid]);
    box.innerHTML = u <= 0 ? '<span class="gb-na" style="font-size:13px;color:#56605A">Price after login</span>'
      : l ? '<div class="gb-step" role="group" aria-label="Quantity of ' + nm + '"><button type="button" data-act="gb-q" data-d="-1" aria-label="One fewer">−</button><span class="mono">' + l.qty + '</span><button type="button" data-act="gb-q" data-d="1" aria-label="One more">+</button></div>'
      : '<button type="button" class="gb-add" data-act="gb-add" aria-label="Add ' + nm + ' to your basket"><span aria-hidden="true">+</span> <span>Add</span></button>';
  }
  function syncCards() { cards.forEach(function (c) { if (!c.hidden) ctl(c); }); }

  /* ---------- the grid: category, search, 12 at a time, pictures only when shown ---------- */
  function grid() {
    var s = q.trim().toLowerCase(), n = 0, vis = 0;
    cards.forEach(function (c) {
      var ok = (cat === 'all' || c.dataset.cat === cat) && (!s || c.dataset.t.indexOf(s) >= 0);
      if (ok) n++;
      var show = ok && n <= shown; c.hidden = !show;
      if (show) { vis++; var im = $('img[data-k]', c); if (im) { var src = 'assets/boxpics/' + im.dataset.k + (vm === '3d' ? '-3d.webp' : '-2d.svg'); if (im.getAttribute('src') !== src) { im.onerror = function () { var w = this.parentNode; if (/-2d\.svg$/.test(this.getAttribute('src'))) { this.setAttribute('src', 'assets/boxpics/' + this.dataset.k + '-3d.webp'); return; } this.onerror = null; this.remove(); w.classList.add('none'); w.innerHTML = '<svg viewBox="0 0 64 64"><path d="M32 8 10 19v26l22 11 22-11V19z"/><path d="M10 19l22 11 22-11M32 30v26"/></svg>'; }; im.setAttribute('src', src); } } ctl(c); }
    });
    var cn = $('#gb-count'); if (cn) cn.textContent = n ? n + ' ' + bx(n) : 'No box matches. Clear the search or choose All units.';
    var more = $('#gb-more'); if (more) { more.hidden = n <= shown; var mn = $('#gb-moren'); if (mn) mn.textContent = '+' + Math.min(PAGE, n - shown); }
  }
  function setCat(v) { cat = v; shown = PAGE; $$('#gb-cats [data-cat]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.cat === v ? 'true' : 'false'); }); var sel = $('#gb-catsel'); if (sel && sel.value !== v) sel.value = $('#gb-catsel option[value="' + v + '"]') ? v : ''; grid(); }

  /* ---------- basket bar and panel ---------- */
  function bar(bump) {
    var b = $('#gb-bar');
    if (!b) { document.body.insertAdjacentHTML('beforeend', '<div class="gb-bar" id="gb-bar" role="region" aria-label="Your basket" hidden></div>'); b = $('#gb-bar'); }
    var on = L.length > 0; document.body.classList.toggle('gb-on', on); b.hidden = !on; if (!on) return;
    var n = count();
    b.innerHTML = '<button type="button" class="gb-bi" data-act="gb-open" aria-label="Open your basket">' + ICO + '<span class="gb-bn mono">' + n + '</span></button><div class="gb-bt"><span class="gb-bt1"><b class="mono">' + inr(total()) + '</b> <span>+ GST</span></span><small><span class="mono">' + n + '</span> <span>' + bx(n) + '</span> <span>in your basket</span></small></div><button type="button" class="gb-bv" data-act="gb-open">View basket</button><button type="button" class="gb-bo" data-act="gb-order">Place order</button>';
    if (bump) { b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump'); }
  }
  function panelEl() { if (!$('#gb-wrap')) document.body.insertAdjacentHTML('beforeend', '<div id="gb-wrap"><div class="gb-scrim" data-act="gb-close"></div><aside class="gb-panel" id="gb-panel" role="dialog" aria-modal="true" aria-labelledby="gb-ph" hidden></aside></div>'); return $('#gb-panel'); }
  function panelHTML() {
    var head = '<div class="gb-ph"><h2 id="gb-ph" tabindex="-1">Your basket</h2><button type="button" class="gb-x" data-act="gb-close" aria-label="Close the basket">×</button></div>';
    if (!L.length) return head + '<div class="gb-pb"><div class="gb-emp"><span class="gb-empi">' + ICO + '</span><p>Your basket is empty.</p><button type="button" class="nh-btn pri" data-act="gb-shop">Open the box shop</button></div></div>';
    var rows = L.map(function (l, i) { var u = unit(l.pid, l.H, l.W, l.D);
      return '<li class="gb-li"><div class="gb-lt"><b>' + esc(NAME[l.pid]) + '</b><span class="mono">' + l.H + ' H × ' + l.W + ' W × ' + l.D + ' D mm</span></div><div class="gb-lb"><div class="gb-step sm" role="group" aria-label="Quantity"><button type="button" data-act="gb-lq" data-i="' + i + '" data-d="-1" aria-label="One fewer">−</button><span class="mono">' + l.qty + '</span><button type="button" data-act="gb-lq" data-i="' + i + '" data-d="1" aria-label="One more">+</button></div><span class="gb-lu"><span class="mono">' + inr(u) + '</span> <span>each</span></span><b class="mono gb-lsum">' + inr(u * l.qty) + '</b></div><button type="button" class="gb-del" data-act="gb-del" data-i="' + i + '">Remove</button></li>'; }).join('');
    var n = count();
    return head + '<div class="gb-pb"><p class="gb-pn"><span class="mono">' + n + '</span> <span>' + bx(n) + '</span></p><ul class="gb-ul">' + rows + '</ul><button type="button" class="linkbtn gb-emptyall" data-act="gb-empty">Empty the basket</button></div><div class="gb-pf"><div class="gb-tot"><span>Total before GST</span><b class="mono">' + inr(total()) + '</b></div><p class="gb-why">Log in to place the order. These boxes go into your quote, priced for your project specification.</p><button type="button" class="nh-btn pri" data-act="gb-order">Log in and place order</button><div class="gb-pf2"><button type="button" class="nh-btn out" data-act="gb-apply">Request a login</button><button type="button" class="nh-btn out" data-act="gb-close">Keep shopping</button></div></div>';
  }
  var isOpen = false, from = null;
  function renderPanel() { panelEl().innerHTML = panelHTML(); }
  function open() { var p = panelEl(); isOpen = true; from = document.activeElement; renderPanel(); p.hidden = false; void p.offsetWidth; document.body.classList.add('gb-open'); setTimeout(function () { var h = $('#gb-ph'); if (h) h.focus({ preventScroll: true }); }, 30); }
  function close() { if (!isOpen) return; isOpen = false; document.body.classList.remove('gb-open'); var p = $('#gb-panel'); setTimeout(function () { if (!isOpen && p) p.hidden = true; }, 260); if (from && from.isConnected) { try { from.focus({ preventScroll: true }); } catch (e) {} } from = null; }
  function changed(bump) { bar(bump); syncCards(); if (isOpen) renderPanel(); }
  function go(id) { var el = document.getElementById(id); if (el) { var y = el.getBoundingClientRect().top + window.pageYOffset - 76; window.scrollTo({ top: y, behavior: 'smooth' }); } }
  function toast(t) { var x = $('#gb-toast'); if (!x) { document.body.insertAdjacentHTML('beforeend', '<div id="gb-toast" role="status" style="position:fixed;left:50%;bottom:96px;transform:translateX(-50%);z-index:90;background:#14231A;color:#fff;padding:10px 16px;border-radius:12px;font:600 14px/1.3 var(--font-body);box-shadow:0 10px 30px rgba(0,0,0,.25)" hidden></div>'); x = $('#gb-toast'); } x.textContent = t; x.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(function () { x.hidden = true; }, 2600); }

  /* ---------- clicks ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act],[data-go],[data-href],[data-way],[data-cat],[data-vm],#gb-morebtn'); if (!b) return;
    if (b.id === 'gb-morebtn') { shown += PAGE; grid(); return; }
    if (b.dataset.cat) { setCat(b.dataset.cat); return; }
    if (b.dataset.vm) { vm = b.dataset.vm; $$('#gb-vm [data-vm]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); }); grid(); return; }
    if (b.dataset.go) { go(b.dataset.go); return; }
    if (b.dataset.href) { location.href = b.dataset.href; return; }
    if (b.dataset.way) { location.href = document.querySelector('.hc-tab[data-way="' + b.dataset.way + '"]') ? 'way.php?k=' + encodeURIComponent(b.dataset.way) : 'portal_login.php'; return; }
    var a = b.dataset.act, c = b.closest('.gb-card'), z;
    if (a === 'gb-add' && c) { z = cfg(c); if (unit(c.dataset.pid, z.H, z.W, z.D) > 0) { put(c.dataset.pid, z.H, z.W, z.D, 1); changed(true); var f = $('[data-act="gb-q"][data-d="1"]', c); if (f) f.focus({ preventScroll: true }); } }
    else if (a === 'gb-q' && c) { z = cfg(c); qty(c.dataset.pid, z.H, z.W, z.D, +b.dataset.d); changed(+b.dataset.d > 0); var g = $('[data-act="gb-q"][data-d="' + b.dataset.d + '"]', c) || $('[data-act="gb-add"]', c); if (g) g.focus({ preventScroll: true }); }
    else if (a === 'gb-kit') { var n = 0; (window.BK_KIT || []).forEach(function (k) { if (byPid[k.pid] && unit(k.pid, k.H, k.W, k.D) > 0) { put(k.pid, k.H, k.W, k.D, 1); n++; } }); changed(true); if (n) toast(n + ' ' + bx(n) + ' added to your basket'); }
    else if (a === 'gb-open') open();
    else if (a === 'gb-close') close();
    else if (a === 'gb-shop') { close(); go('nh-shop'); }
    else if (a === 'gb-lq') { var l = L[+b.dataset.i]; if (l) { qty(l.pid, l.H, l.W, l.D, +b.dataset.d); changed(false); } }
    else if (a === 'gb-del') { if (L[+b.dataset.i]) { L.splice(+b.dataset.i, 1); save(); changed(false); } }
    else if (a === 'gb-empty') { L = []; save(); changed(false); }
    else if (a === 'gb-apply') location.href = 'join.php';
    else if (a === 'gb-order') location.href = 'portal_login.php?basket=1';
  });
  /* a carousel tab on the home page opens that way's own page (the arrows still turn the slides in place) */
  document.addEventListener('click', function (e) { var t = e.target.closest('.nh-car .hc-tab[data-way]'); if (t) { e.stopPropagation(); location.href = 'way.php?k=' + encodeURIComponent(t.dataset.way); } }, true);
  document.addEventListener('change', function (e) {
    var t = e.target; if (t.id === 'gb-catsel') { if (t.value) setCat(t.value); return; }
    if (t.dataset && t.dataset.gbsz) { var c = t.closest('.gb-card'); if (c) ctl(c); }
  });
  var qi = $('#gb-q'); if (qi) qi.addEventListener('input', function () { q = qi.value; shown = PAGE; grid(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && isOpen) close(); });
  window.addEventListener('storage', function (e) { if (e.key === KEY) { load(); changed(false); } });
  var hd = document.getElementById('nhh'); if (hd) window.addEventListener('scroll', function () { hd.classList.toggle('scrolled', window.pageYOffset > 4); }, { passive: true });
  /* the headline on one line where it fits (v235) */
  function fit() { var h = $('.nh-h1'); if (!h) return; h.style.fontSize = ''; if (getComputedStyle(h).whiteSpace !== 'nowrap') return; var p = h.parentElement, ps = getComputedStyle(p), w = p.clientWidth - parseFloat(ps.paddingLeft) - parseFloat(ps.paddingRight); if (w > 0 && h.scrollWidth > w) h.style.fontSize = (parseFloat(getComputedStyle(h).fontSize) * w / h.scrollWidth * 0.985).toFixed(2) + 'px'; }
  window.addEventListener('resize', function () { clearTimeout(fit.t); fit.t = setTimeout(fit, 120); });
  load(); grid(); bar(false); fit();
  if (location.hash === '#nh-shop' || location.hash === '#ways') setTimeout(function () { go(location.hash.slice(1)); }, 60);
})();
