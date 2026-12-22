<?php
/** Boxkart · Fixio technician app on the HTML's own screens: Today, All open, Completed, Profile and the job page. The person sees only the jobs they are on; no charge, payment or cost is sent, nor the customer's completion code. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$T = fxt_me();
if (!$T) {
    redirect('fxt_login.php');
}
$data = fixio_tech_data((int) $T['id']);
$biz = array('name' => setting('company_name'), 'phone' => setting('company_phone'), 'email' => setting('company_email'));
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Fixio · <?= e($T['name']) ?></title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#f{position:fixed;inset:0;width:100%;height:100%;border:0}#f[hidden]{display:none}
#st{position:fixed;right:12px;bottom:10px;z-index:5;font-size:13px;padding:6px 12px;border-radius:999px;background:#1f2a1c;color:#cfd8c8;max-width:80vw}#st:empty{display:none}#st.ok{color:#a9e39a}#st.err{color:#ffb4a8}
#w{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px;text-align:center;padding:0 20px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#2f7d1f;border-radius:50%;animation:s 1s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="w"><i></i><span>Opening your Fixio jobs…</span></div><span id="st" role="status" aria-live="polite"></span>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>, f, st = document.getElementById('st'), busy = false, hideT, keep = {};
  try { keep = JSON.parse(sessionStorage.getItem('b360-fxt') || '{}'); sessionStorage.removeItem('b360-fxt'); } catch (e) {}
  function say(t, c) { st.textContent = t; st.className = c || ''; clearTimeout(hideT); if (c === 'ok') hideT = setTimeout(function () { st.textContent = ''; }, 3000); }
  function post(o) { var b = new FormData(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { if (k.charAt(0) !== '_') b.append(k, o[k] == null ? '' : o[k]); }); return fetch('fxt_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { if (r.status === 403) { window.location.href = new URL('fxt_login.php', document.baseURI).href; throw new Error('Signed out.'); } return r.json(); }); }
  // every step is checked and saved by the server; then the page is drawn again from the database
  window.B360Tech = function (o, onErr) {
    if (o._quiet) { post(o).then(function (j) { if (!j.ok) say(j.msg || 'Not saved', 'err'); }).catch(function () { say('Not saved. Check the connection.', 'err'); }); return; }
    if (busy) return; busy = true; say('Saving…');
    post(o).then(function (j) { busy = false; if (!j.ok) { say('Not saved', 'err'); if (onErr) onErr(j.msg || 'Not saved.'); return; }
      try { sessionStorage.setItem('b360-fxt', JSON.stringify({ tab: o._tab || 'today', sel: j.close ? '' : (o._sel || ''), msg: j.say || '' })); } catch (e) {}
      window.location.reload(); })
      .catch(function (e) { busy = false; say('Not saved', 'err'); if (onErr) onErr('Not saved. Check the connection and try again.'); });
  };
  window.B360TechOut = function () { setTimeout(function () { window.location.href = new URL('fxt_logout.php', document.baseURI).href; }, 0); };
  f = document.createElement('iframe'); f.id = 'f'; f.hidden = true; f.allow = 'geolocation'; f.src = 'assets/engine/e.php?fxtech=1&v=226a';
  f.onload = function () {
    var w = f.contentWindow, n = 0;
    (function wait() {
      if (!w.B360FixioTech || !w.B360Studio || !w.B360Studio.ready()) { if (++n > 400) return say('The page did not start. Reload it.', 'err'); return setTimeout(wait, 100); }
      try {
        w.B360FixioTech.start({ me: <?= json_encode($data['me']) ?>, fx: <?= json_encode($data) ?>, biz: <?= json_encode((object) $biz) ?>, fileBase: new URL('fxt_file.php?id=', document.baseURI).href, tab: keep.tab || 'today', sel: keep.sel || '', msg: keep.msg || '' });
        f.hidden = false; document.getElementById('w').style.display = 'none';
      } catch (e) { say('The page did not start: ' + e.message, 'err'); }
    })();
  };
  document.body.appendChild(f);
})();
</script></body></html>
