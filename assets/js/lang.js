/* Boxkart · public pages in six languages (the HTML's v256 list: English, Tamil, Hindi, Malayalam, Kannada, Telugu).
   The phrases come from the HTML's own dictionaries (assets/lang/xx.json, made for the texts of these pages); a text that
   is not in the dictionary stays in English. The choice is kept on the device under the HTML's own key, b360-lang. */
(function () {
  'use strict';
  var LANGS = [['en', 'English', 'EN'], ['ta', 'தமிழ்', 'த'], ['hi', 'हिन्दी', 'हि'], ['ml', 'മലയാളം', 'മ'], ['kn', 'ಕನ್ನಡ', 'ಕ'], ['te', 'తెలుగు', 'తె']];
  var FONT = { ta: 'Noto+Sans+Tamil', hi: 'Noto+Sans+Devanagari', ml: 'Noto+Sans+Malayalam', kn: 'Noto+Sans+Kannada', te: 'Noto+Sans+Telugu' };
  var cur = 'en', D = null, N = {}, cache = {}, busy = false, ORIG = new WeakMap(), ATTR = new WeakMap(), SEEN = new Set(), ELS = new Set();
  var SPLIT = /( · | — |: )/;
  function core1(c) {
    if (D[c] != null) return D[c];
    var mm = c.match(/^([+←•·]\s*)?(.*?)(\s*[→…:?])?$/);
    if (mm && (mm[1] || mm[3]) && D[mm[2]] != null) return (mm[1] || '') + D[mm[2]] + (mm[3] || '');
    var nm = c.match(/^([\d.,]+)\s+(.+)$/); if (nm && N[nm[2]]) return nm[1] + ' ' + N[nm[2]];
    var pm = c.match(/^(.+?) \(([\d.,]+%?)\)$/); if (pm && D[pm[1]] != null) return D[pm[1]] + ' (' + pm[2] + ')';
    return null;
  }
  function text(s) {
    var m = String(s).match(/^(\s*)([\s\S]*?)(\s*)$/), c = m[2]; if (!c || !/[A-Za-z]/.test(c) || /[\u0900-\u0DFF]/.test(c)) return null;
    var t = core1(c);
    if (t == null && SPLIT.test(c)) { var hit = false, out = c.split(SPLIT).map(function (p) { if (SPLIT.test(p)) return p; var q = core1(p.trim()); if (q != null) { hit = true; return p.replace(p.trim(), q); } return p; }); if (hit) t = out.join(''); }
    return t == null ? null : m[1] + t + m[3];
  }
  function skip(el) { return !el || (el.closest && el.closest('script, style, code, svg, textarea, .mono, .no-ta')); }
  function oneText(t) { var p = t.parentElement; if (!p || skip(p)) return; var v = t.nodeValue, r = text(v); if (r == null || r === v) return; ORIG.set(t, v); SEEN.add(t); t.nodeValue = r; }
  function oneEl(el) { if (!el.getAttribute || skip(el)) return; ['placeholder', 'aria-label', 'title'].forEach(function (a) { var v = el.getAttribute(a); if (!v) return; var r = text(v); if (r == null || r === v) return; var o = ATTR.get(el) || {}; if (o[a] == null) o[a] = v; ATTR.set(el, o); ELS.add(el); el.setAttribute(a, r); }); }
  function tree(root) {
    if (cur === 'en' || !D || !root) return;
    if (root.nodeType === 3) return oneText(root);
    if (root.nodeType !== 1 || skip(root)) return;
    oneEl(root);
    var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT, { acceptNode: function (n) { return n.nodeType === 1 && (/^(SCRIPT|STYLE|CODE|svg|TEXTAREA)$/.test(n.tagName) || (n.classList && (n.classList.contains('mono') || n.classList.contains('no-ta')))) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT; } });
    while (w.nextNode()) { var c = w.currentNode; if (c.nodeType === 3) oneText(c); else oneEl(c); }
  }
  function restore() { SEEN.forEach(function (t) { if (ORIG.has(t)) t.nodeValue = ORIG.get(t); }); SEEN.clear(); ELS.forEach(function (el) { var o = ATTR.get(el) || {}; Object.keys(o).forEach(function (a) { el.setAttribute(a, o[a]); }); ATTR.delete(el); }); ELS.clear(); }
  var obs = new MutationObserver(function (recs) {
    if (cur === 'en' || !D || busy) return; busy = true;
    try { recs.forEach(function (r) { if (r.type === 'childList') [].forEach.call(r.addedNodes, tree); else if (r.type === 'characterData') oneText(r.target); else oneEl(r.target); }); } finally { obs.takeRecords(); busy = false; }
  });
  function font(l) { var f = FONT[l]; if (!f || document.getElementById('lang-font-' + l)) return; var k = document.createElement('link'); k.id = 'lang-font-' + l; k.rel = 'stylesheet'; k.href = 'https://fonts.googleapis.com/css2?family=' + f + ':wght@400;500;600;700&display=swap'; document.head.appendChild(k); }
  function label() { var b = document.getElementById('lang-btn'); if (!b) return; var L = LANGS.filter(function (x) { return x[0] === cur; })[0] || LANGS[0]; b.querySelector('span').textContent = L[2]; b.setAttribute('aria-label', 'Language: ' + L[1] + '. Change the language'); [].forEach.call(document.querySelectorAll('#lang-menu [data-lang]'), function (x) { x.setAttribute('aria-checked', x.dataset.lang === cur ? 'true' : 'false'); }); }
  function apply(l) {
    busy = true; restore(); cur = l; document.documentElement.lang = l;
    try { localStorage.setItem('b360-lang', l); } catch (e) {}
    if (l !== 'en') { D = cache[l].d; N = cache[l].num || {}; font(l); tree(document.body); } else { D = null; }
    obs.takeRecords(); busy = false; label();
    try { window.dispatchEvent(new Event('resize')); } catch (e) {}
  }
  function set(l) {
    if (l === 'en' || cache[l]) return apply(l);
    if (!FONT[l]) return;
    fetch('assets/lang/' + l + '.json?v=1').then(function (r) { return r.json(); }).then(function (j) { cache[l] = j; apply(l); }).catch(function () {});
  }
  /* the button and its menu, in the header */
  var host = document.querySelector('.nhh-r');
  if (host) {
    var w = document.createElement('div'); w.className = 'lang-w no-ta';
    w.innerHTML = '<button type="button" id="lang-btn" class="lang-b" aria-haspopup="menu" aria-expanded="false"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg><span>EN</span></button><div id="lang-menu" class="lang-m" role="menu" hidden>' +
      LANGS.map(function (L) { return '<button type="button" role="menuitemradio" data-lang="' + L[0] + '" lang="' + L[0] + '" aria-checked="false">' + L[1] + '</button>'; }).join('') + '</div>';
    host.insertBefore(w, host.firstChild);
    var btn = w.querySelector('#lang-btn'), menu = w.querySelector('#lang-menu');
    var shut = function () { menu.hidden = true; btn.setAttribute('aria-expanded', 'false'); };
    btn.addEventListener('click', function (e) { e.stopPropagation(); menu.hidden = !menu.hidden; btn.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true'); });
    menu.addEventListener('click', function (e) { var x = e.target.closest('[data-lang]'); if (!x) return; shut(); set(x.dataset.lang); btn.focus(); });
    document.addEventListener('click', shut);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') shut(); });
  }
  obs.observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['placeholder', 'aria-label', 'title'] });
  var saved = 'en'; try { saved = localStorage.getItem('b360-lang') || 'en'; } catch (e) {}
  label(); if (saved !== 'en' && FONT[saved]) set(saved);
})();
