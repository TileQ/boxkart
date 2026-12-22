<?php
/** Boxkart · Factory on the HTML's own screens (step 1: Production Planning). The Boxkart engine draws the screen; the orders come from MySQL and what the engine works out (job card, panels) is stored in MySQL. */
require __DIR__ . '/includes/init.php';

$tabs = array('dcheck' => 'Design check', 'opplan' => 'Production Planning', 'sheets' => 'Production', 'prod' => 'Production Update', 'oppack' => 'Packing', 'psign' => 'Supervisor sign-off', 'jobs' => 'Job cards', 'trace' => 'Labels and scan', 'dispatch' => 'Dispatch', 'fit' => 'Site work');
// which factory screens each role opens: the same list as the HTML
$allow = array('super_admin' => array_keys($tabs), 'admin' => array('dcheck', 'prod', 'sheets', 'psign', 'dispatch', 'fit'), 'prod' => array('opplan', 'sheets', 'oppack', 'prod', 'psign'), 'pdesign' => array('dcheck', 'sheets'), 'dispatch' => array('dispatch'), 'fitter' => array('fit'));
$mine = isset($allow[$USER['role']]) ? $allow[$USER['role']] : array();
if (!$mine) {
    flash('err', 'The factory screens are for production, production design, admin and the super admin.');
    redirect('dashboard.php');
}
foreach (array_keys($tabs) as $k) {
    if (!in_array($k, $mine, true)) {
        unset($tabs[$k]);
    }
}
$tab = isset($tabs[get('tab')]) ? get('tab') : (isset($tabs['opplan']) ? 'opplan' : key($tabs));
$data = factory_engine_clients($tab === 'dcheck');
$runs = factory_engine_runs();
$roleMap = array('super_admin' => 'super', 'admin' => 'admin', 'prod' => 'prod', 'pdesign' => 'pdesign', 'dispatch' => 'dispatch', 'fitter' => 'fitter');
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($tabs[$tab]) ?> · Boxkart</title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#bar{position:fixed;left:0;right:0;top:0;height:44px;display:flex;align-items:center;gap:14px;padding:0 16px;background:#1f2a1c;color:#fff;font-size:14px;z-index:3}
#bar a{color:#cfe8c5;text-decoration:none;font-weight:600}#bar b{font-weight:650}#st{margin-left:auto;font-size:13px;color:#cfd8c8}#st.ok{color:#a9e39a}#st.err{color:#ffb4a8}
#f{position:fixed;left:0;right:0;top:44px;bottom:0;width:100%;height:calc(100% - 44px);border:0}#f[hidden]{display:none}
#w{position:fixed;inset:44px 0 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px;text-align:center;padding:0 20px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#3d8b2f;border-radius:50%;animation:s 1s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="bar"><a href="prod_plan.php">← Factory menu</a><?php foreach ($tabs as $k => $t): ?><a href="factory.php?tab=<?= e($k) ?>"<?= $k === $tab ? ' style="color:#fff;border-bottom:2px solid #a9e39a"' : '' ?>><?= e($t) ?></a><?php endforeach; ?><?php if ($data['old']): ?><span style="font-size:13px;color:#ffe3a3"><?= count($data['old']) ?> older order<?= count($data['old']) === 1 ? '' : 's' ?> (<?= e(implode(', ', array_map(function ($x) { return $x['no']; }, array_slice($data['old'], 0, 4)))) ?>) not shown here: made before the Box Units screens, on <a href="prod_update.php">Production Update</a></span><?php endif; ?><span id="st">Starting…</span></div>
<div id="w"><i></i><span>Opening <?= e($tabs[$tab]) ?>…</span></div>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>, DATA = <?= json_encode($data['clients']) ?>, BIZ = <?= json_encode((object) $data['biz']) ?>, RUNS = <?= json_encode($runs) ?>, f;
  var st = document.getElementById('st');
  function say(t, c) { if (st.className === 'err' && c !== 'err') return; /* a NOT SAVED message stays until the page is reloaded */ st.textContent = t; st.className = c || ''; }
  function post(o) { var b = new URLSearchParams(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { b.append(k, o[k]); }); return fetch('factory_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { if (!r.ok) throw new Error('The server answered ' + r.status); return r.json(); }); }
  // other factory screens are not on the engine yet: they open the present PHP page
  window.B360FactoryGo = function (v, id, no) { var M = { sheets: 'factory.php?tab=sheets', oppack: 'factory.php?tab=oppack' + (no ? '&no=' + encodeURIComponent(no) : ''), psign: 'factory.php?tab=psign', dispatch: 'factory.php?tab=dispatch' + (no ? '&no=' + encodeURIComponent(no) : ''), fit: 'factory.php?tab=fit' + (no ? '&no=' + encodeURIComponent(no) : ''), jobs: 'factory.php?tab=jobs' + (no ? '&no=' + encodeURIComponent(no) : ''), trace: 'factory.php?tab=trace', prod: 'factory.php?tab=prod' + (no ? '&no=' + encodeURIComponent(no) : ''), opplan: 'factory.php' }; var u = new URL(M[v] || 'prod_plan.php', document.baseURI).href; setTimeout(function () { window.location.href = u; }, 0); };
  window.B360FactoryPanels = function (id, json) { return post({ do: 'panels', id: id, data: json }); };
  // scans go to the database one batch after another, in the order they were made
  var q = Promise.resolve(), waiting = 0;
  window.B360FactoryScans = function (id, json, n) {
    waiting += n; say('Saving ' + waiting + ' scan' + (waiting === 1 ? '' : 's') + '…');
    q = q.then(function () { return post({ do: 'scans', id: id, data: json }); }).then(function (j) { waiting -= n; if (!j.ok) throw new Error(j.msg || 'not saved');
      say(j.signoff ? 'Saved. Every box is packed: the order is now with the supervisor for sign-off.' : (j.matched ? 'Saved in the database' : 'Saved. The box list of this order differs from its lines, so the box-by-box screen is not updated.'), 'ok'); })
      .catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e) + ' Reload the page before scanning again.', 'err'); });
  };
  window.B360FactoryRun = function (json) { waiting++; say('Saving the run…'); q = q.then(function () { return post({ do: 'run', data: json }); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say('Run ' + j.no + ' saved in the database', 'ok'); }).catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e), 'err'); }); };
  window.B360FactoryBox = function (id, label) { waiting++; q = q.then(function () { return post({ do: 'box_done', id: id, label: label }); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say('Box ' + label + ': packing completed, saved', 'ok'); }).catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e), 'err'); }); };
  window.B360FactorySign = function (id) { waiting++; say('Saving the sign-off…'); q = q.then(function () { return post({ do: 'signoff', id: id }); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say(j.no + ' signed off: ready to dispatch', 'ok'); }).catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e) + ' Reload the page.', 'err'); }); };
  window.B360FactoryLoad = function (o, done) { say('Sending the load…'); post({ do: 'load', id: o.id, veh: o.veh, drv: o.drv, ph: o.ph, ovr: o.ovr, pick: JSON.stringify(o.pick) }).then(function (j) { if (!j.ok) { say('Not sent', 'err'); return done(j.msg || 'Not sent.'); }
      say('Load ' + j.no + ' saved: ' + j.n + ' package' + (j.n === 1 ? '' : 's') + (j.left ? ', ' + j.left + ' still to send' : ', the whole order has left'), 'ok'); setTimeout(function () { window.location.href = new URL('factory.php?tab=dispatch&no=' + encodeURIComponent(o.no), document.baseURI).href; }, 900); }).catch(function (e) { say('Not sent', 'err'); done('Not sent: ' + (e && e.message ? e.message : e)); }); };
  window.B360FactorySite = function (o, done) { say('Saving…'); post(o).then(function (j) { if (!j.ok) { say('Not saved', 'err'); return done(j.msg || 'Not saved.'); }
      say(o.do === 'fixed' ? j.n + ' box' + (j.n === 1 ? '' : 'es') + ' marked fixed' + (j.all ? ': every box of the order is fixed' : '') : j.no + ' received' + (j.bad ? ', ' + j.bad + ' short or damaged: replacement asked from the factory' : '') + (j.delivered ? ' · the order is delivered' : ''), 'ok');
      setTimeout(function () { window.location.href = new URL('factory.php?tab=fit&no=' + encodeURIComponent(o.no), document.baseURI).href; }, 900); }).catch(function (e) { say('Not saved', 'err'); done('Not saved: ' + (e && e.message ? e.message : e)); }); };
  window.B360FactoryDesign = function (o, done) { say('Saving…'); post(o).then(function (j) { if (!j.ok) { say('Not saved', 'err'); return done(j.msg || 'Not saved.'); }
      say(j.query ? 'Query sent to the office. ' + j.no + ' stays in Design check.' : j.no + ' checked and released to production', 'ok'); setTimeout(function () { window.location.href = new URL('factory.php?tab=dcheck', document.baseURI).href; }, 1000); }).catch(function (e) { say('Not saved', 'err'); done('Not saved: ' + (e && e.message ? e.message : e)); }); };
  var jcT = {};
  window.B360FactoryJob = function (id, json) { clearTimeout(jcT[id]); jcT[id] = setTimeout(function () { waiting++; q = q.then(function () { return post({ do: 'jobcard', id: id, data: json }); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say('Job card saved in the database', 'ok'); }).catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e), 'err'); }); }, 250); };
  var ocT = null;
  window.B360FactoryOffcuts = function (json) { clearTimeout(ocT); ocT = setTimeout(function () { q = q.then(function () { return post({ do: 'offcuts', data: json }); }).then(function (j) { if (!j.ok) throw new Error(j.msg || 'not saved'); if (j.add || j.chg) say('Offcut library saved: ' + j.add + ' new, ' + j.chg + ' changed', 'ok'); }).catch(function (e) { say('Offcuts NOT SAVED: ' + (e && e.message ? e.message : e), 'err'); }); }, 400); };
  window.addEventListener('beforeunload', function (e) { if (waiting > 0) { e.preventDefault(); e.returnValue = ''; } });
  try { localStorage.setItem('b360-costing-v1', JSON.stringify(RUNS.cost)); localStorage.setItem('b360-offcuts-v1', JSON.stringify({ seq: RUNS.off.seq, ver: 1, items: RUNS.off.items, common: RUNS.off.common })); } catch (e) {}
  (function (d) {
    f = document.createElement('iframe'); f.id = 'f'; f.hidden = true; f.src = 'assets/engine/e.php?raw=1&factory=1&v=226a';
    f.onload = function () {
      var w = f.contentWindow, n = 0;
      (function wait() {
        if (!w.B360Factory || !w.B360Studio || !w.B360Studio.ready()) { if (++n > 400) return say('The screen did not start. Reload the page.', 'err'); return setTimeout(wait, 100); }
        try {
          var r = w.B360Factory.start({ name: <?= json_encode($USER['name']) ?>, role: <?= json_encode(isset($roleMap[$USER['role']]) ? $roleMap[$USER['role']] : 'prod') ?>, sup: <?= json_encode($USER['role'] === 'super_admin' || !empty($USER['is_supervisor'])) ?>, cat: d.cat, biz: BIZ, clients: DATA, staff: <?= json_encode(factory_engine_staff()) ?>, me: <?= json_encode('U' . (int) $USER['id']) ?>, runs: RUNS.runs, rseq: RUNS.rseq, tab: <?= json_encode($tab) ?>, no: <?= json_encode((string) get('no')) ?> });
          f.hidden = false; document.getElementById('w').style.display = 'none';
          var todo = w.B360Factory.panels(), chain = Promise.resolve(), saved = 0;
          todo.forEach(function (x) { chain = chain.then(function () { return window.B360FactoryPanels(x.id, x.json).then(function (j) { if (j.ok) saved += j.n; else throw new Error(j.msg); }); }); });
          chain.then(function () { say(r.orders + ' order' + (r.orders === 1 ? '' : 's') + ' from the database' + (saved ? ' · ' + saved + ' panels stored' : ''), 'ok'); }).catch(function (e) { say('Panels not stored: ' + (e && e.message ? e.message : e), 'err'); });
        } catch (e) { say('The screen did not start: ' + e.message, 'err'); }
      })();
    };
    document.body.appendChild(f);
  })({ cat: <?= json_encode(engine_catalog()) ?> });
})();
</script></body></html>
