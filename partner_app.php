<?php
/** Boxkart · Partner login · the partner's own app on the HTML's screens: dashboard, assigned work, history, fees, profile, rules. The partner sees only their own record and assignments; nothing about the client's phone, email or prices is sent. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$P = partner_require();
$data = partner_engine_data((int) $P['id']);
$biz = array('name' => setting('company_name'), 'phone' => setting('company_phone'), 'email' => setting('company_email'));
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Boxkart Partner · <?= e($P['name']) ?></title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#f{position:fixed;inset:0;width:100%;height:100%;border:0}#f[hidden]{display:none}
#st{position:fixed;right:12px;bottom:10px;z-index:5;font-size:13px;padding:6px 12px;border-radius:999px;background:#1f2a1c;color:#cfd8c8;max-width:80vw}#st:empty{display:none}#st.ok{color:#a9e39a}#st.err{color:#ffb4a8}
#w{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px;text-align:center;padding:0 20px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#2f7d1f;border-radius:50%;animation:s 0.9s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="w"><i></i><span>Opening your Boxkart partner page…</span></div><span id="st" role="status" aria-live="polite"></span>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>, f, st = document.getElementById('st'), waiting = 0, q = Promise.resolve(), hideT;
  function say(t, c) { st.textContent = t; st.className = c || ''; clearTimeout(hideT); if (c === 'ok') hideT = setTimeout(function () { st.textContent = ''; }, 3500); }
  function post(o) { var b = new FormData(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { b.append(k, o[k]); }); return fetch('partner_app_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { if (r.status === 401) { window.location.href = 'partner_login.php'; throw new Error('signed out'); } return r.json(); }); }
  window.B360PartnerAppSave = function (o, done) {
    waiting++; say('Saving…');
    q = q.then(function () { return post(typeof o === 'function' ? o() : o); }).then(function (j) { waiting--; if (!j.ok) throw new Error(j.msg || 'not saved'); say(j.say || 'Saved', 'ok'); if (done) done(j); })
      .catch(function (e) { waiting = 0; say('NOT SAVED: ' + (e && e.message ? e.message : e) + ' The page reloads.', 'err'); setTimeout(function () { window.location.reload(); }, 3000); });
  };
  window.B360PartnerAppOut = function () { setTimeout(function () { window.location.href = new URL('partner_logout.php', document.baseURI).href; }, 0); };
  window.addEventListener('beforeunload', function (e) { if (waiting > 0) { e.preventDefault(); e.returnValue = ''; } });
  f = document.createElement('iframe'); f.id = 'f'; f.hidden = true; f.src = 'assets/engine/e.php?partnerapp=1&v=226a';
  f.onload = function () {
    var w = f.contentWindow, n = 0;
    (function wait() {
      if (!w.B360PartnerApp || !w.B360Studio || !w.B360Studio.ready()) { if (++n > 400) return say('The page did not start. Reload it.', 'err'); return setTimeout(wait, 100); }
      try {
        w.B360PartnerApp.start({ me: <?= json_encode($data['ap'][0]) ?>, asg: <?= json_encode($data['asg']) ?>, biz: <?= json_encode((object) $biz) ?>, fileBase: new URL('partner_file.php?id=', document.baseURI).href, open: <?= json_encode(preg_replace('/[^0-9]/', '', get('job'))) ?> });
        f.hidden = false; document.getElementById('w').style.display = 'none';
      } catch (e) { say('The page did not start: ' + e.message, 'err'); }
    })();
  };
  document.body.appendChild(f);
})();
</script></body></html>
