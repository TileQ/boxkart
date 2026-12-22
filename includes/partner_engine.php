<?php
/** Boxkart · Partners on the HTML's own screens: Registration desk, Partner assignments, Partners. The Boxkart engine draws the screen; the records come from MySQL and every change is saved to MySQL. $PTAB = fldesk | flwork | flnet. */
$tabs = array('fldesk' => array('Registration desk', 'partner_desk.php'), 'flwork' => array('Partner assignments', 'partner_jobs.php'), 'flnet' => array('Partners', 'partners.php'));
$data = partner_engine_data();
$open = array('fl' => '', 'cid' => '', 'ref' => '', 'sel' => '', 'new' => get('new') ? 1 : 0);
if ((int) get('order')) {
    $__o = row('SELECT order_no, client_id FROM orders WHERE id = ?', array((int) get('order')));
    if ($__o) {
        $open['cid'] = 'PHP-' . (int) $__o['client_id'];
        $open['ref'] = $__o['order_no'];
        $open['new'] = 1;
    }
}
if ((int) get('partner')) {
    $open['fl'] = (string) val("SELECT partner_no FROM partners WHERE id = ? AND status = 'active'", array((int) get('partner')));
}
if (get('sel') !== '') {
    $open['sel'] = preg_replace('/[^A-Za-z0-9_-]/', '', get('sel'));
}
$biz = array('name' => setting('company_name'), 'phone' => setting('company_phone'), 'email' => setting('company_email'));
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($tabs[$PTAB][0]) ?> · Boxkart</title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#bar{position:fixed;left:0;right:0;top:0;height:44px;display:flex;align-items:center;gap:14px;padding:0 16px;background:#1f2a1c;color:#fff;font-size:14px;z-index:3;overflow-x:auto;white-space:nowrap}
#bar a{color:#cfe8c5;text-decoration:none;font-weight:600}#st{margin-left:auto;font-size:13px;color:#cfd8c8}#st.ok{color:#a9e39a}#st.err{color:#ffb4a8}
#f{position:fixed;left:0;right:0;top:44px;bottom:0;width:100%;height:calc(100% - 44px);border:0}#f[hidden]{display:none}
#w{position:fixed;inset:44px 0 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px;text-align:center;padding:0 20px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#2f7d1f;border-radius:50%;animation:s 0.9s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="bar"><a href="dashboard.php">← Menu</a><?php foreach ($tabs as $k => $t): ?><a data-k="<?= e($k) ?>" href="<?= e($t[1]) ?>"<?= $k === $PTAB ? ' style="color:#fff;border-bottom:2px solid #a9e39a"' : '' ?>><?= e($t[0]) ?></a><?php endforeach; ?><a href="partner_join.php" target="_blank" rel="noopener">Registration form ↗</a><a href="partner_login.php" target="_blank" rel="noopener">Partner login ↗</a><span id="st" role="status" aria-live="polite"></span></div>
<div id="w"><i></i><span>Opening <?= e($tabs[$PTAB][0]) ?>…</span></div>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>, f, st = document.getElementById('st'), waiting = 0, q = Promise.resolve();
  var PAGES = { fldesk: 'partner_desk.php', flwork: 'partner_jobs.php', flnet: 'partners.php' };
  function say(t, c) { st.textContent = t; st.className = c || ''; }
  function post(o) { var b = new URLSearchParams(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { b.append(k, o[k]); }); return fetch('partner_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); }); }
  // every change is sent in the order it was made; the answer goes back to the screen
  window.B360PartnerSave = function (o, done) {
    waiting++; say('Saving…');
    q = q.then(function () { return post(typeof o === 'function' ? o() : o); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say(j.say || 'Saved in the database', 'ok'); if (done) done(j); })
      .catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e) + ' The page reloads.', 'err'); setTimeout(function () { window.location.reload(); }, 2600); });
  };
  window.B360PartnerGo = function (url) { setTimeout(function () { window.location.href = new URL(url, document.baseURI).href; }, 0); };
  window.B360PartnerTab = function (k) { if (!PAGES[k]) return; [].forEach.call(document.querySelectorAll('#bar a[data-k]'), function (x) { var on = x.getAttribute('data-k') === k; x.style.color = on ? '#fff' : ''; x.style.borderBottom = on ? '2px solid #a9e39a' : ''; }); try { history.replaceState(null, '', PAGES[k]); } catch (e) {} };
  window.addEventListener('beforeunload', function (e) { if (waiting > 0) { e.preventDefault(); e.returnValue = ''; } });
  f = document.createElement('iframe'); f.id = 'f'; f.hidden = true; f.src = 'assets/engine/e.php?raw=1&partners=1&v=226a';
  f.onload = function () {
    var w = f.contentWindow, n = 0;
    (function wait() {
      if (!w.B360Partners || !w.B360Studio || !w.B360Studio.ready()) { if (++n > 400) return say('The screen did not start. Reload the page.', 'err'); return setTimeout(wait, 100); }
      try {
        var r = w.B360Partners.start({ name: <?= json_encode($USER['name']) ?>, me: <?= json_encode('PHP-' . (int) $USER['id']) ?>, role: <?= json_encode($USER['role'] === 'super_admin' ? 'super' : 'admin') ?>, biz: <?= json_encode((object) $biz) ?>,
          clients: <?= json_encode($data['clients']) ?>, designers: <?= json_encode($data['designers']) ?>, ap: <?= json_encode($data['ap']) ?>, asg: <?= json_encode($data['asg']) ?>, tab: <?= json_encode($PTAB) ?>, open: <?= json_encode($open) ?>, fileBase: new URL('partner_file.php?id=', document.baseURI).href, actBase: new URL('partner_login.php?act=', document.baseURI).href });
        f.hidden = false; document.getElementById('w').style.display = 'none';
        say(r.ap + ' partner' + (r.ap === 1 ? '' : 's') + ' · ' + r.asg + ' assignment' + (r.asg === 1 ? '' : 's') + ' from the database', 'ok');
      } catch (e) { say('The screen did not start: ' + e.message, 'err'); }
    })();
  };
  document.body.appendChild(f);
})();
</script></body></html>
