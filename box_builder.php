<?php
/** Boxkart · Products and prices · Box builder: the builder of the Boxkart engine (the same screen as the HTML file). Every save is stored in MySQL: the box, its standard sizes, its prices and its pictures. */
require __DIR__ . '/includes/init.php';

$__cost = defined('BK_COST_PAGE'); // cost_mgmt.php opens the same engine on the Cost management pages
$__mat = defined('BK_MAT_PAGE');   // mat_brands.php opens it on Materials & brands
$__ttl = $__cost ? 'Cost management' : ($__mat ? 'Materials & brands' : 'Box builder');
if ($USER['role'] !== 'super_admin') {
    flash('err', $__cost ? 'Only the super admin can open Cost management.' : 'Only the super admin can build and change boxes.');
    redirect($__cost ? 'dashboard.php' : 'boxes.php');
}
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $__ttl ?> · Boxkart</title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#bar{position:fixed;left:0;right:0;top:0;height:44px;display:flex;align-items:center;gap:14px;padding:0 16px;background:#1f2a1c;color:#fff;font-size:14px;z-index:3}
#bar a{color:#cfe8c5;text-decoration:none;font-weight:600}#bar b{font-weight:650}#st{margin-left:auto;font-size:13px;color:#cfd8c8}#st.ok{color:#a9e39a}#st.err{color:#ffb4a8}
#f{position:fixed;left:0;right:0;top:44px;bottom:0;width:100%;height:calc(100% - 44px);border:0}#f[hidden]{display:none}
#w{position:fixed;inset:44px 0 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#3d8b2f;border-radius:50%;animation:s 1s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="bar"><a href="<?= $__cost || $__mat ? 'box_rates.php' : 'boxes.php' ?>">← <?= $__cost || $__mat ? 'Costing and rates' : 'Box list' ?></a><b><?= $__ttl ?></b><?php if ($__cost): foreach (array('cmdash' => 'Dashboard', 'cmmaster' => 'Cost masters', 'cmprice' => 'Price build-up', 'cmhist' => 'Cost sheets by order', 'cmprofit' => 'Profitability', 'cmrep' => 'Reports') as $__k => $__t): ?><a href="#" data-cm="<?= $__k ?>" style="font-weight:600"><?= $__t ?></a><?php endforeach; endif; ?><span id="st">Starting…</span></div><div id="w"><i></i><span>Opening <?= $__cost ? 'Cost management' : ($__mat ? 'Materials & brands' : 'the Box builder') ?>…</span></div>
<script src="assets/js/box_recalc.js?v=4"></script>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>, NAME = <?= json_encode($USER['name']) ?>, f, DATA, busy = false, again = false, last = '';
  var st = document.getElementById('st');
  document.addEventListener('click', function (e) { var a = e.target.closest('[data-cm]'); if (!a) return; e.preventDefault(); try { document.getElementById('f').contentWindow.__ev("tmSet({tab:'" + a.dataset.cm + "'})"); } catch (x) {} });
  function say(t, c) { st.textContent = t; st.className = c || ''; }
  function post(url, o) { var b = new URLSearchParams(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { b.append(k, o[k]); }); return fetch(url, { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { if (!r.ok) throw new Error('The server answered ' + r.status); return r.json(); }); }
  function prices(list) {
    var ids = list.filter(function (x) { return !x.noprice; }).map(function (x) { return x.id; });
    if (!ids.length) return Promise.resolve(0);
    return fetch('box_rates_action.php?do=data&box=' + ids.join(','), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      var w = f.contentWindow, rows = [];
      Object.keys(d.boxes).forEach(function (code) { Object.keys(d.boxes[code]).forEach(function (t) { var out = w.__b360calc(code, t, d.boxes[code][t], d.rate); for (var k = 0; k < out.length; k++) rows.push(out[k]); }); });
      var n = 0, chain = Promise.resolve();
      for (var i = 0; i < rows.length; i += 600) (function (part) { chain = chain.then(function () { return post('box_rates_action.php', { do: 'prices', rows: JSON.stringify(part) }).then(function (j) { n += j.n || 0; }); }); })(rows.slice(i, i + 600));
      return chain.then(function () { return n; });
    });
  }
  function pictures(list) {
    var chain = Promise.resolve(), n = 0;
    list.filter(function (x) { return x.pics && x.mid; }).forEach(function (x) { chain = chain.then(function () { var o = f.contentWindow.B360Builder.pics(x.mid); if (!o || !o.svg) return; return post('box_action.php', { do: 'pics', id: x.id, data: JSON.stringify(o) }).then(function (j) { if (j.ok) n++; else if (j.msg) throw new Error(j.msg); }); }); });
    return chain.then(function () { return n; });
  }
  window.B360BuilderSync = function (snap) {
    if (snap === last) return;
    if (busy) { again = snap; return; }
    busy = true; last = snap; say('Saving to the database…');
    post('box_action.php', { do: 'catalog_sync', data: snap }).then(function (j) {
      if (!j.ok) throw new Error(j.msg || 'not saved');
      if (!j.changed.length) return say('Saved in the database', 'ok');
      say('Saved. Working out prices and pictures for ' + j.changed.map(function (x) { return x.code; }).join(', ') + '…');
      return prices(j.changed).then(function (np) { return pictures(j.changed).then(function (nb) { say('Saved in the database · ' + np + ' prices' + (nb ? ' · pictures of ' + nb + (nb === 1 ? ' box' : ' boxes') : ''), 'ok'); }); });
    }).catch(function (e) { last = ''; say('Not saved: ' + (e && e.message ? e.message : e), 'err'); }).then(function () { busy = false; if (again) { var s = again; again = false; window.B360BuilderSync(s); } });
  };
  // Cost management of the builder: the costing sheet goes to the rates table, the rest to the store
  var coT = null;
  window.B360CostSave = function (json) { clearTimeout(coT); coT = setTimeout(function () { say('Saving the costing…'); post('box_rates_action.php', { do: 'cost_sync', data: json }).then(function (j) { if (j.ok) say(j.n ? j.n + ' rate' + (j.n === 1 ? '' : 's') + ' saved. Press Recalculate in Costing and rates so the price lists follow.' : 'Saved in the database', 'ok'); else say('Not saved: ' + (j.msg || ''), 'err'); }).catch(function () { say('Not saved. Check your connection.', 'err'); }); }, 700); };
  var stT = {};
  window.B360StoreSave = function (k, v) { clearTimeout(stT[k]); stT[k] = setTimeout(function () { post('box_action.php', { do: 'store_save', k: k, data: v == null ? '' : v }).then(function (j) { if (j.ok) say('Saved in the database', 'ok'); else say('Not saved: ' + (j.msg || ''), 'err'); }).catch(function () { say('Not saved. Check your connection.', 'err'); }); }, 600); };
  window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
  fetch('box_rates_action.php?do=data&box=0&store=1', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
    DATA = d; try { localStorage.setItem('b360-costing-v1', JSON.stringify(d.cost)); } catch (e) {}
    // notes and photos of the boxes: the database is the source, the browser only holds a working copy
    try { var st0 = d.store || {}, dead = []; for (var i = 0; i < localStorage.length; i++) { var k0 = localStorage.key(i); if ((k0 === 'b360-box-notes-v1' || k0 === 'b360-cm-v1' || k0 === 'b360-unit-rates-v1' || k0 === 'b360-cmx-sheets-v1' || k0.indexOf('b360-box-ph-') === 0) && !(k0 in st0)) dead.push(k0); } dead.forEach(function (k) { localStorage.removeItem(k); }); Object.keys(st0).forEach(function (k) { if (k !== 'b360-cmx249-v1') localStorage.setItem(k, st0[k]); }); } catch (e) {}
    f = document.createElement('iframe'); f.id = 'f'; f.title = 'Box builder'; f.hidden = true; f.src = 'assets/engine/e.php?raw=1&builder=1&v=226a'; document.body.appendChild(f);
    var n = 0; (function wait() {
      var ok = false; try { ok = f.contentWindow.B360Builder && f.contentWindow.B360Studio.ready(); } catch (e) {}
      if (!ok) { if (++n > 240) return say('The builder did not start. Reload the page.', 'err'); return setTimeout(wait, 250); }
      var r; try { r = f.contentWindow.B360Builder.start({ name: NAME, cat: d.cat }); f.contentWindow.__ev(B360_CALC); last = f.contentWindow.B360Builder.snapshot(); } catch (e) { r = String(e); }
      if (r !== 'ok') return say('The builder did not start: ' + r, 'err');
      var cnMsg = '';
      try { f.contentWindow.B360Cmx.watch();<?php if ($__cost): $__co = cost_engine_clients(); ?> var cn = f.contentWindow.B360Cmx.orders(<?= json_encode(array('clients' => $__co['clients'], 'biz' => (object) $__co['biz'])) ?>); cnMsg = ' · ' + cn + ' order' + (cn === 1 ? '' : 's') + ' to cost<?= $__co['old'] ? ' (' . (int) $__co['old'] . ' other order' . ($__co['old'] === 1 ? '' : 's') . ' without box lines: not costed here)' : '' ?>'; f.contentWindow.__ev("tmSet({tab:'<?= in_array(get('tab'), array('cmdash', 'cmhist', 'cmprofit', 'cmrep', 'cmprice', 'cmmaster'), true) ? get('tab') : 'cmdash' ?>'})");<?php elseif ($__mat): ?> f.contentWindow.__ev("tmSet({tab:'matm266'})");<?php endif; ?> } catch (e) { cnMsg = ' · ' + (e && e.message ? e.message : e); }
      f.hidden = false; document.getElementById('w').style.display = 'none'; say('Every change here is saved in the database' + cnMsg, 'ok');
    })();
  }).catch(function () { say('The builder could not read the rates.', 'err'); });
})();
</script></body></html>
