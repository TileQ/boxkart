/* Boxkart · box pictures: 2D drawing, 3D render, open view, and a 360° view that turns by itself and by dragging */
(function () {
  var N = 12, B = 'assets/boxpics/';
  function src(k, m, i) { return B + k + (m === '2d' ? '-2d.svg' : m === 'open' ? '-open.webp' : m === '360' ? '-r' + (i || 0) + '.webp' : '-3d.webp'); }
  function stop(bp) { if (bp._t) { clearInterval(bp._t); bp._t = 0; } }
  function load(bp) { if (bp._fr) return; bp._fr = []; for (var i = 0; i < N; i++) { var im = new Image(); im.src = src(bp.dataset.bp, '360', i); bp._fr.push(im); } }
  function show(bp, i) { bp._i = ((i % N) + N) % N; bp.querySelector('img').src = src(bp.dataset.bp, '360', bp._i); }
  function spin(bp) { stop(bp); if (bp.dataset.m !== '360' || bp._held) return; load(bp); bp._t = setInterval(function () { if (!document.body.contains(bp)) return stop(bp); show(bp, (bp._i || 0) + 1); }, 170); }
  function mode(bp, m) {
    stop(bp); bp.dataset.m = m; bp._i = 0; bp._held = false;
    bp.querySelector('img').src = src(bp.dataset.bp, m, 0);
    bp.querySelectorAll('[data-bpm]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.bpm === m ? 'true' : 'false'); });
  }
  window.b360BoxPics = function (m) { document.querySelectorAll('.bp[data-bp]').forEach(function (bp) { mode(bp, m); }); };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-bpm]');
    if (b) { e.preventDefault(); e.stopPropagation(); var bp = b.closest('.bp'); mode(bp, b.dataset.bpm); if (b.dataset.bpm === '360') spin(bp); return; }
    var all = e.target.closest('[data-bpall]');
    if (all) { window.b360BoxPics(all.dataset.bpall); document.querySelectorAll('[data-bpall]').forEach(function (x) { x.setAttribute('aria-pressed', x === all ? 'true' : 'false'); }); }
  });
  // a 360° picture loads its frames and turns when the pointer reaches it
  document.addEventListener('pointerover', function (e) { var bp = e.target.closest && e.target.closest('.bp[data-m="360"]'); if (bp && !bp._t && !bp._held) spin(bp); });
  var drag = null;
  document.addEventListener('pointerdown', function (e) {
    var st = e.target.closest && e.target.closest('.bp[data-m="360"] .bp-stage'); if (!st) return;
    var bp = st.closest('.bp'); load(bp); stop(bp); bp._held = true; drag = { bp: bp, x: e.clientX, i: bp._i || 0 }; e.preventDefault();
  });
  document.addEventListener('pointermove', function (e) { if (drag) show(drag.bp, drag.i - Math.round((e.clientX - drag.x) / 16)); });
  document.addEventListener('pointerup', function () { drag = null; });
  document.addEventListener('pointercancel', function () { drag = null; });
})();
