/* Boxkart · public home: the ways to order as tabs that change in place, each with its auto-playing demo */
(function () {
  var D = window.B360_TOUR || {}, root = document.getElementById('ways'); if (!root) return;
  var tabs = [].slice.call(root.querySelectorAll('.hc-tab')), slides = [].slice.call(root.querySelectorAll('.hc-slide')), cur = 0, timer = 0, paused = false, st = {};
  var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  tabs.forEach(function (t, i) { if (t.getAttribute('aria-selected') === 'true') cur = i; });
  function box(i) { return slides[i].querySelector('.hv'); }
  function show(i, f) {
    var b = box(i); if (!b) return; var k = b.dataset.tour, T = D[k]; if (!T) return;
    var n = T.frames.length; f = ((f % n) + n) % n; st[k] = f; var fr = T.frames[f];
    var img = b.querySelector('.hv-stage img'); img.src = 'assets/tour/' + k + '-' + f + '.webp';
    var cap = b.querySelector('.hv-cap'); cap.className = 'hv-cap' + (fr.cls ? ' ' + fr.cls : '');
    cap.querySelector('.n').textContent = fr.n; cap.querySelector('b').textContent = fr.b; cap.querySelector('.s').textContent = fr.s || '';
    // each chapter bar fills as its frames go by
    [].forEach.call(b.querySelectorAll('.hv-prog button'), function (btn, c) {
      var first = -1, last = -1; T.frames.forEach(function (x, j) { if (x.ch === c) { if (first < 0) first = j; last = j; } });
      var pct = fr.ch > c ? 100 : fr.ch < c ? 0 : Math.round((f - first + 1) / (last - first + 1) * 100);
      btn.querySelector('u').style.width = pct + '%'; btn.classList.toggle('on', fr.ch === c);
    });
    var nx = new Image(); nx.src = 'assets/tour/' + k + '-' + ((f + 1) % n) + '.webp';
    clearTimeout(timer);
    if (!paused && !still) timer = setTimeout(function () { if (f + 1 >= n) go(cur + 1, true); else show(i, f + 1); }, Math.max(1200, fr.ms || 2000));
  }
  function go(i, auto) {
    var n = tabs.length; cur = ((i % n) + n) % n;
    tabs.forEach(function (t, j) { t.setAttribute('aria-selected', j === cur ? 'true' : 'false'); });
    slides.forEach(function (s, j) { s.hidden = j !== cur; });
    if (!auto) tabs[cur].scrollIntoView({ block: 'nearest', inline: 'nearest' });
    show(cur, 0);
  }
  root.addEventListener('click', function (e) {
    var t = e.target.closest('.hc-tab'); if (t) { go(tabs.indexOf(t)); return; }
    var a = e.target.closest('[data-hc]'); if (a) { go(cur + (+a.dataset.hc)); return; }
    var pl = e.target.closest('.hv-play'); if (pl) { paused = !paused; root.querySelectorAll('.hv-play').forEach(function (x) { x.innerHTML = paused ? '&#9654;' : '&#10074;&#10074;'; x.setAttribute('aria-label', paused ? 'Play the demo' : 'Pause the demo'); }); var b = box(cur); show(cur, st[b.dataset.tour] || 0); return; }
    var ch = e.target.closest('.hv-prog button'); if (ch) { var k = box(cur).dataset.tour, c = +ch.dataset.ch, f = 0; D[k].frames.some(function (x, j) { if (x.ch === c) { f = j; return true; } return false; }); show(cur, f); }
  });
  root.addEventListener('keydown', function (e) { if (!e.target.closest('.hc-tab')) return; if (e.key === 'ArrowRight') { go(cur + 1); tabs[cur].focus(); } else if (e.key === 'ArrowLeft') { go(cur - 1); tabs[cur].focus(); } });
  // the top menu links (Room planner, Cutlist Pro, Upload design, M2D) change the tab without leaving the page
  document.addEventListener('click', function (e) { var a = e.target.closest('a[href*="home.php?way="]'); if (!a) return; var m = /way=([a-z0-9]+)/.exec(a.getAttribute('href')), i = -1; tabs.forEach(function (t, j) { if (m && t.dataset.way === m[1]) i = j; }); if (i < 0) return; e.preventDefault(); go(i); root.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  document.addEventListener('visibilitychange', function () { if (document.hidden) clearTimeout(timer); else show(cur, st[(box(cur) || { dataset: {} }).dataset.tour] || 0); });
  show(cur, 0);
})();
