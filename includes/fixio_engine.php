<?php
/** Boxkart · Fixio office on the HTML's own screens: dashboard, work orders, schedule, service requests, warranty and AMC, teams and technicians, partner desk, sub-contractors, project P&L. The Boxkart engine draws the screen from MySQL; every change is saved to MySQL. $FTAB = fxdash | fxbook | fxsched | fxreq | fxwar | fxtech | fxpart | fxsub | fxpl. A work order opens on the same screen, with its schedule and quotation, daily progress, sub-contract and expenses. */
$tabs = array('fxdash' => array('Dashboard', 'fixio.php'), 'fxbook' => array('Work orders', 'fx_orders.php'), 'fxsched' => array('Schedule', 'fx_schedule.php'), 'fxreq' => array('Service requests', 'fx_requests.php'), 'fxwar' => array('Warranty and AMC', 'fx_warranty.php'),
    'fxtech' => array('Teams and technicians', 'fx_teams.php'), 'fxsub' => array('Sub-contractors', 'fx_subs.php'), 'fxpl' => array('Project P&L', 'fx_pnl.php'), 'fxpart' => array('Partner desk', 'fx_partners.php'));
$data = fixio_engine_data();
$biz = array('name' => setting('company_name'), 'phone' => setting('company_phone'), 'email' => setting('company_email'));
$said = '';
if (!empty($_SESSION['flash'])) {
    foreach ($_SESSION['flash'] as $__f) {
        $said .= ($said === '' ? '' : ' ') . $__f[1];
    }
    unset($_SESSION['flash']);
}
$add = array('fxbook' => array('+ Full booking form', 'fx_order_form.php'), 'fxreq' => array('+ Request by phone', 'fx_add.php?what=request'), 'fxwar' => array('+ Add a cover', 'fx_add.php?what=cover'), 'fxpart' => array('+ Register a partner', 'fx_add.php?what=partner'));
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($tabs[$FTAB][0]) ?> · Fixio · Boxkart</title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#bar{position:fixed;left:0;right:0;top:0;height:44px;display:flex;align-items:center;gap:14px;padding:0 16px;background:#1f2a1c;color:#fff;font-size:14px;z-index:3;overflow-x:auto;white-space:nowrap}
#bar a{color:#cfe8c5;text-decoration:none;font-weight:600}#st{margin-left:auto;font-size:13px;color:#cfd8c8;padding-left:14px}#st.ok{color:#a9e39a}#st.err{color:#ffb4a8}#st.keep{color:#fff;background:#2f7d1f;padding:5px 12px;border-radius:999px;font-weight:650}
#f{position:fixed;left:0;right:0;top:44px;bottom:0;width:100%;height:calc(100% - 44px);border:0}#f[hidden]{display:none}
#w{position:fixed;inset:44px 0 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px;text-align:center;padding:0 20px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#2f7d1f;border-radius:50%;animation:s 0.9s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="bar"><a href="dashboard.php">← Menu</a><?php foreach ($tabs as $k => $t): ?><a data-k="<?= e($k) ?>" href="<?= e($t[1]) ?>"<?= $k === $FTAB ? ' style="color:#fff;border-bottom:2px solid #a9e39a"' : '' ?>><?= e($t[0]) ?></a><?php endforeach; ?><a href="fx_settings.php">Settings</a><?php if (isset($add[$FTAB])): ?><a href="<?= e($add[$FTAB][1]) ?>" style="color:#fff"><?= e($add[$FTAB][0]) ?></a><?php endif; ?><span id="st" role="status" aria-live="polite"></span></div>
<div id="w"><i></i><span>Opening <?= e($tabs[$FTAB][0]) ?>…</span></div>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>, f, st = document.getElementById('st'), waiting = 0, q = Promise.resolve();
  var PAGES = <?= json_encode(array_map(function ($t) { return $t[1]; }, $tabs)) ?>;
  function say(t, c) { st.textContent = t; st.className = c || ''; }
  function post(o) { var b = new FormData(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { b.append(k, o[k]); }); return fetch('fx_engine_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); }); }
  function go(url) { setTimeout(function () { window.location.href = new URL(url, document.baseURI).href; }, 0); }
  // a change that makes a new record: saved, then the page is drawn again from the database. onErr puts a refusal on the form.
  window.B360FixioDo = function (o, onErr) {
    say('Saving…');
    post(o).then(function (j) { if (!j.ok) { say('Not saved', 'err'); if (onErr) onErr(j.msg || 'Not saved.'); else say(j.msg || 'Not saved', 'err'); return; }
      var to = j.go || PAGES[<?= json_encode($FTAB) ?>], mine = Object.keys(PAGES).some(function (k) { return PAGES[k] === to; });
      // the message is carried to the next Fixio screen; a PHP page (a work order) shows its own
      try { if (mine) sessionStorage.setItem('b360-fx-say', JSON.stringify({ t: j.say || 'Saved', keep: j.keep ? 1 : 0 })); else sessionStorage.removeItem('b360-fx-say'); } catch (e) {}
      go(to); })
      .catch(function (e) { say('Not saved: ' + (e && e.message ? e.message : e), 'err'); if (onErr) onErr('Not saved. Check the connection and try again.'); });
  };
  // a change typed straight into a table (plan, price, team): saved quietly, in order
  window.B360FixioSave = function (o, done) {
    waiting++; say('Saving…');
    q = q.then(function () { return post(typeof o === 'function' ? o() : o); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say(j.say || 'Saved in the database', 'ok'); if (done) done(j); })
      .catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e) + ' The page reloads.', 'err'); setTimeout(function () { window.location.reload(); }, 2600); });
  };
  // the top bar and the address follow the screen when it moves to a work order by itself
  window.B360FixioTab = function (k, no) { if (!PAGES[k]) return; [].forEach.call(document.querySelectorAll('#bar a[data-k]'), function (x) { var on = x.getAttribute('data-k') === k; x.style.color = on ? '#fff' : ''; x.style.borderBottom = on ? '2px solid #a9e39a' : ''; }); try { history.replaceState(null, '', PAGES[k] + (no ? '?open=' + encodeURIComponent(no) : '')); } catch (e) {} };
  window.B360FixioGo = function (k, id) { if (k === 'job') return go(id ? 'fx_order_view.php?id=' + id : 'fx_orders.php'); if (k === 'new') return go('fx_order_form.php'); if (PAGES[k]) go(PAGES[k]); };
  window.addEventListener('beforeunload', function (e) { if (waiting > 0) { e.preventDefault(); e.returnValue = ''; } });
  f = document.createElement('iframe'); f.id = 'f'; f.hidden = true; f.src = 'assets/engine/e.php?raw=1&fixio=1&v=226a';
  f.onload = function () {
    var w = f.contentWindow, n = 0;
    (function wait() {
      if (!w.B360Fixio || !w.B360Studio || !w.B360Studio.ready()) { if (++n > 400) return say('The screen did not start. Reload the page.', 'err'); return setTimeout(wait, 100); }
      try {
        var r = w.B360Fixio.start({ name: <?= json_encode($USER['name']) ?>, me: <?= json_encode('PHP-' . (int) $USER['id']) ?>, role: <?= json_encode($USER['role'] === 'super_admin' ? 'super' : 'admin') ?>, biz: <?= json_encode((object) $biz) ?>, fx: <?= json_encode($data) ?>, tab: <?= json_encode($FTAB) ?>, open: <?= json_encode(preg_replace('/[^A-Za-z0-9-]/', '', get('open'))) ?>, fileBase: new URL('fx_file.php?id=', document.baseURI).href });
        f.hidden = false; document.getElementById('w').style.display = 'none';
        var m = null; try { m = JSON.parse(sessionStorage.getItem('b360-fx-say') || 'null'); sessionStorage.removeItem('b360-fx-say'); } catch (e) {}
        if (<?= json_encode($said) ?>) say(<?= json_encode($said) ?>, 'ok'); else if (m && m.t) say(m.t, m.keep ? 'keep' : 'ok'); else say(r.jobs + ' work order' + (r.jobs === 1 ? '' : 's') + ' from the database', 'ok');
      } catch (e) { say('The screen did not start: ' + e.message, 'err'); }
    })();
  };
  document.body.appendChild(f);
})();
</script></body></html>
