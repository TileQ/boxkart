/* B360 · client Box Units page: filters, size pickers with live price, the quote panel, and the box studio. Every price comes from the server. */
(function () {
  var U = window.B360U, $ = function (id) { return document.getElementById(id); }, cards = [].slice.call(document.querySelectorAll('.ucard')), cat = '', unit = 'mm';
  function inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function alt(mm) { if (unit === 'mm') return ''; var inch = mm / 25.4; if (unit === 'in') return ' (' + (Math.round(inch * 4) / 4) + '″)'; var ft = Math.floor(inch / 12), r = Math.round((inch - ft * 12) * 2) / 2; return ' (' + ft + '′ ' + r + '″)'; }
  function toast(t, bad) { var el = $('toast'); if (!el) return; el.textContent = t; el.className = 'toast show' + (bad ? ' bad' : ''); clearTimeout(toast.t); toast.t = setTimeout(function () { el.className = 'toast'; }, 2600); }
  function get(q) { return fetch('portal_unit_data.php?' + q, { credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
  function post(f) { var b = new URLSearchParams(); b.append('_csrf', U.csrf); b.append('ajax', '1'); Object.keys(f).forEach(function (k) { b.append(k, f[k]); }); return fetch('portal_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); }); }
  function quote() { return fetch('portal_unit_data.php?do=quote', { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) { $('buQuote').innerHTML = h; }); }

  /* filters */
  function apply() { var s = $('buQ').value.trim().toLowerCase(), n = 0; cards.forEach(function (c) { var ok = (!cat || c.dataset.c === cat) && (!s || c.dataset.t.indexOf(s) >= 0); c.hidden = !ok; if (ok) n++; }); $('buNone').hidden = n > 0; }
  $('buCats').addEventListener('click', function (e) { var b = e.target.closest('[data-cat]'); if (!b) return; cat = b.dataset.cat; this.querySelectorAll('[data-cat]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); }); apply(); window.scrollTo({ top: $('buCards').getBoundingClientRect().top + window.scrollY - 130, behavior: 'smooth' }); });
  $('buQ').addEventListener('input', apply);
  $('buUnit').addEventListener('click', function (e) { var b = e.target.closest('[data-unit]'); if (!b) return; unit = b.dataset.unit; this.querySelectorAll('[data-unit]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); }); cards.forEach(sizeText); });

  /* a card: size pickers, price, add */
  function dims(c) { var o = {}; c.querySelectorAll('[data-d]').forEach(function (s) { o[s.dataset.d] = +s.value; }); return o; }
  function sizeText(c) { var d = dims(c); if (!d.h) return; c.querySelector('[data-size]').textContent = d.h + ' H × ' + d.w + ' W × ' + d.d + ' D mm' + (unit === 'mm' ? '' : ' ·' + alt(d.h) + ' ×' + alt(d.w) + ' ×' + alt(d.d)); }
  $('buCards').addEventListener('change', function (e) {
    var s = e.target.closest('[data-d]'); if (!s) return; var c = s.closest('.ucard'), d = dims(c); sizeText(c);
    get('id=' + c.dataset.id + '&tier=' + U.tier + '&w=' + d.w + '&h=' + d.h + '&d=' + d.d).then(function (j) { c.querySelector('[data-price]').textContent = j.ok ? inr(j.price) : '—'; if (j.sku) c.querySelector('[data-sku]').textContent = j.sku; c.querySelector('[data-add]').disabled = !j.ok; });
  });
  $('buCards').addEventListener('click', function (e) {
    var c = e.target.closest('.ucard'); if (!c) return;
    if (e.target.closest('[data-add]')) { var d = dims(c), btn = e.target.closest('[data-add]'); btn.disabled = true;
      post({ do: 'cart_add', box_id: c.dataset.id, tier: U.tier, w: d.w, h: d.h, d: d.d, qty: c.querySelector('[data-qty]').value }).then(function (j) { btn.disabled = false; toast(j.msg || (j.ok ? 'Added.' : 'Not added.'), !j.ok); if (j.ok) quote(); }).catch(function () { btn.disabled = false; toast('Not added. Check your connection.', true); }); }
    else if (e.target.closest('[data-studio]')) { var d2 = dims(c); full(c.dataset.code, d2, function () { open(c.dataset.id, d2); }); }
  });
  $('buQuote').addEventListener('click', function (e) { var b = e.target.closest('[data-qdel]'); if (!b) return; post({ do: 'cart_del', i: b.dataset.qdel }).then(quote); });

  /* the full box studio: the B360 engine in a frame, with its costing from the server. The simple studio below is the fallback. */
  var EF = null, efState = '';
  function engine() {
    if (efState) return;
    efState = 'loading';
    get('do=costing').then(function (c) {
      try { localStorage.setItem('b360-costing-v1', JSON.stringify(c.cost)); } catch (e) {}
      try { if (c.cat && c.cat.uxr) localStorage.setItem('b360-unit-rates-v1', JSON.stringify(c.cat.uxr)); else localStorage.removeItem('b360-unit-rates-v1'); } catch (e) {}
      EF = document.createElement('iframe'); EF.id = 'studioFrame'; EF.title = 'Box studio'; EF.src = 'assets/engine/engine.html?studio=1&v=219b'; EF.hidden = true; document.body.appendChild(EF);
      var n = 0; (function wait() { var ok = false; try { ok = EF.contentWindow.B360Studio && EF.contentWindow.B360Studio.ready(); } catch (e) {} if (ok) { EF.contentWindow.B360Studio.quiet(c.F); try { EF.contentWindow.B360Studio.catalog(c.cat); } catch (e) {} efState = 'ready'; if (engine.then) { var f = engine.then; engine.then = null; f(); } return; } if (++n > 160) { efState = 'fail'; if (engine.then) { var g = engine.then; engine.then = null; g(); } return; } setTimeout(wait, 250); })();
    }).catch(function () { efState = 'fail'; });
  }
  function full(code, d, simple) {
    function go() {
      if (efState !== 'ready') return simple();
      var r = EF.contentWindow.B360Studio.open({ code: code, w: d.w, h: d.h, d: d.d, tier: U.tier, qty: 1, label: 'Add to quote' });
      if (r !== 'ok') return simple();
      EF.hidden = false; document.body.style.overflow = 'hidden'; EF.focus();
    }
    if (efState === 'ready' || efState === 'fail') return go();
    toast('Opening the box studio…'); engine.then = go; engine();
  }
  window.B360StudioDone = function (r) {
    EF.hidden = true; document.body.style.overflow = '';
    if (!r) return;
    if (r.err) return toast('That box could not be priced. Try again.', true);
    post({ do: 'studio_add', data: JSON.stringify({ code: r.code, cfg: r.cfg, spec: r.spec, sku: r.sku, unit: r.unit, qty: r.qty, custom: r.custom }) }).then(function (j) { toast(j.msg || (j.ok ? 'Added.' : 'Not added.'), !j.ok); if (j.ok) quote(); }).catch(function () { toast('Not added. Check your connection.', true); });
  };
  if ('requestIdleCallback' in window) requestIdleCallback(engine, { timeout: 4000 }); else setTimeout(engine, 2500);

  /* the box studio */
  var st = $('studio'), cur = null, last = null;
  function seg(name, opts, val) { var h = '<div class="seg" data-seg="' + name + '">'; Object.keys(opts).forEach(function (k) { h += '<button type="button" data-v="' + esc(k) + '" aria-pressed="' + (k === val ? 'true' : 'false') + '">' + esc(opts[k]) + '</button>'; }); return h + '</div>'; }
  function dimField(k, label, j) { var std = j.std[k], isStd = std.indexOf(j[k]) >= 0, h = '<label><span>' + label + ' MM</span><select data-sd="' + k + '">'; std.forEach(function (v) { h += '<option value="' + v + '"' + (v === j[k] ? ' selected' : '') + '>' + v + alt(v) + '</option>'; }); h += '<option value="x"' + (isStd ? '' : ' selected') + '>Custom…</option></select><input type="number" data-sc="' + k + '" min="' + j.lim[k][0] + '" max="' + j.lim[k][1] + '" value="' + j[k] + '"' + (isStd ? ' hidden' : '') + '><small>' + j.lim[k][0] + ' to ' + j.lim[k][1] + '</small></label>'; return h; }
  function query() { return 'id=' + cur.id + '&tier=' + cur.tier + '&w=' + cur.w + '&h=' + cur.h + '&d=' + cur.d + '&con=' + encodeURIComponent(cur.con) + '&top=' + encodeURIComponent(cur.top) + '&open=' + encodeURIComponent(cur.open) + '&sh=' + (cur.sh === null ? '' : cur.sh) + '&dr=' + cur.dr + '&rod=' + cur.rod; }
  function draw(j) {
    last = j; $('stMsg').textContent = j.ok ? '' : j.msg; $('stAdd').disabled = !j.ok;
    $('stCat').textContent = (j.cat || '').toUpperCase() + ' · FROM THE CATALOG'; $('stName').textContent = j.name; $('stSku').textContent = j.sku || j.code;
    $('stPrice').textContent = j.ok ? inr(j.price) : '—'; $('stSq').textContent = j.ok && j.sqft ? inr(j.sqft) + ' per sq.ft of front' : '';
    if (!$('stPic').dataset.k || $('stPic').dataset.k !== j.pic) { $('stPic').dataset.k = j.pic; $('stPic').innerHTML = j.pic ? '<div class="bp" data-bp="' + esc(j.pic) + '" data-m="3d"><div class="bp-seg">' + ['2d|2D', '3d|3D', 'open|Open', '360|360°'].map(function (x) { var p = x.split('|'); return '<button type="button" data-bpm="' + p[0] + '" aria-pressed="' + (p[0] === '3d') + '">' + p[1] + '</button>'; }).join('') + '</div><div class="bp-stage"><img src="assets/boxpics/' + esc(j.pic) + '-3d.webp" alt="' + esc(j.name) + '" draggable="false"><span class="bp-hint">Drag to turn</span></div></div><p class="st-cap">Picture of the standard box. Your size and inside are in the drawing below.</p>' : ''; }
    $('stIn').innerHTML = j.svg ? '<h4>Inside of this box</h4>' + j.svg : '';
    var f = '<section><h4>Size <i>' + (j.custom ? 'CUSTOM SIZE' : 'STANDARD SIZE') + '</i></h4><div class="st-dims">' + dimField('h', 'H', j) + dimField('w', 'W', j) + dimField('d', 'D', j) + '</div><p class="mono">Made to the mm: ' + j.h + ' × ' + j.w + ' × ' + j.d + ' mm' + (j.custom ? ' · custom size is priced from the standard sizes plus 5%' : '') + '</p></section>';
    f += '<section><h4>Specification <i>' + (cur.tier === U.tier ? 'FROM PROJECT' : 'THIS BOX ONLY') + '</i></h4><div class="st-tiers">' + (j.tiers || []).map(function (t) { return '<button type="button" data-tier="' + t.k + '" aria-pressed="' + (t.k === cur.tier) + '"><b>' + esc(t.name) + '</b><span>' + esc(t.mat || '') + '</span><em>' + (t.price ? inr(t.price) : '—') + '</em></button>'; }).join('') + '</div></section>';
    f += '<section><h4>Box construction</h4><span class="lab">JOINTS</span>' + seg('con', U.cons, cur.con) + '<span class="lab">TOP</span>' + seg('top', U.tops, cur.top) + '<span class="lab">SHUTTER OPENING</span>' + seg('open', U.opens, cur.open) + '<p class="note">Joints and top change the price. The shutter opening does not.</p></section>';
    if (j.info && j.info.edit) {
      var sh = cur.sh === null ? j.info.shelves : cur.sh;
      f += '<section><h4>Inside <i>STANDARD: ' + j.info.shelves + (j.info.shelves === 1 ? ' SHELF' : ' SHELVES') + '</i></h4><div class="st-in2"><label><span>SHELVES</span><div class="stepper"><button type="button" data-in="sh" data-s="-1" aria-label="One shelf less">−</button><b>' + sh + '</b><button type="button" data-in="sh" data-s="1" aria-label="One shelf more">+</button></div></label>'
        + (j.info.drawers ? '<label><span>INSIDE DRAWERS</span><div class="stepper"><button type="button" data-in="dr" data-s="-1" aria-label="One drawer less">−</button><b>' + cur.dr + '</b><button type="button" data-in="dr" data-s="1" aria-label="One drawer more">+</button></div></label>' : '')
        + '</div><span class="lab">HANGING ROD</span>' + seg('rod', { '': 'Standard (' + (j.info.rod ? 'with rod' : 'no rod') + ')', yes: 'With rod', no: 'No rod' }, cur.rod) + '</section>';
    }
    $('stForm').innerHTML = f;
  }
  function load() { $('stMsg').textContent = 'Working out the price…'; return get(query()).then(draw).catch(function () { $('stMsg').textContent = 'Could not get the price. Check your connection.'; }); }
  function open(id, d) { cur = { id: id, tier: U.tier, w: d.w || 0, h: d.h || 0, d: d.d || 0, con: '', top: '', open: '', sh: null, dr: 0, rod: '' }; $('stPic').dataset.k = ''; $('stQty').value = 1; st.hidden = false; document.body.style.overflow = 'hidden'; load().then(function () { st.querySelector('.st-x').focus(); }); }
  function close() { st.hidden = true; document.body.style.overflow = ''; }
  st.addEventListener('click', function (e) {
    if (e.target === st || e.target.closest('[data-close]')) return close();
    var t = e.target.closest('[data-tier]'); if (t) { cur.tier = t.dataset.tier; return load(); }
    var s = e.target.closest('.seg button'); if (s) { cur[s.parentNode.dataset.seg] = s.dataset.v; return load(); }
    var i = e.target.closest('[data-in]'); if (i && last) { if (i.dataset.in === 'sh') { var v = (cur.sh === null ? last.info.shelves : cur.sh) + (+i.dataset.s); cur.sh = Math.max(0, Math.min(last.info.max, v)); } else cur.dr = Math.max(0, Math.min(4, cur.dr + (+i.dataset.s))); return load(); }
    var q = e.target.closest('[data-q]'); if (q) { $('stQty').value = Math.max(1, Math.min(200, (+$('stQty').value || 1) + (+q.dataset.q))); return; }
    if (e.target.closest('#stAdd')) { $('stAdd').disabled = true; post({ do: 'cart_add', box_id: cur.id, tier: cur.tier, w: cur.w, h: cur.h, d: cur.d, qty: $('stQty').value, con: cur.con, top: cur.top, open: cur.open, sh: cur.sh === null ? '' : cur.sh, dr: cur.dr, rod: cur.rod }).then(function (j) { $('stAdd').disabled = false; toast(j.msg || (j.ok ? 'Added.' : 'Not added.'), !j.ok); if (j.ok) { quote(); close(); } }); }
  });
  st.addEventListener('change', function (e) {
    var s = e.target.closest('[data-sd]'); if (s) { var k = s.dataset.sd, inp = st.querySelector('[data-sc="' + k + '"]'); if (s.value === 'x') { inp.hidden = false; inp.focus(); return; } cur[k] = +s.value; cur.sh = null; return load(); }
    var c = e.target.closest('[data-sc]'); if (c) { cur[c.dataset.sc] = Math.round(+c.value || 0); cur.sh = null; load(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !st.hidden) close(); });
})();
