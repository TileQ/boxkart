<?php
/** Boxkart · Orders · Build the quote with Box Units: the office uses the same Box Units and Room Planner screens as the client (with the real rates) to price a request, change an order under review, or place a new order in a client's name. */
require __DIR__ . '/includes/init.php';

if (!order_can('office')) {
    flash('err', 'Quotes are built by the office.');
    redirect('orders.php');
}
$o = get('id') !== '' ? order_get((int) get('id')) : null;
if ($o && ($o['stage'] !== 'confirm' || !in_array($o['qf_state'], array('', 'review', 'revise'), true))) {
    flash('warn', 'This order can be changed only while it is under review or a revision is asked.');
    redirect('order_view.php?id=' . $o['id']);
}
$cl = $o ? row('SELECT c.*, COALESCE(t.pct, 0) AS tier_pct FROM jw_clients c LEFT JOIN trade_tiers t ON t.id = c.tier_id WHERE c.id = ?', array($o['client_id'])) : (get('client') !== '' ? row('SELECT c.*, COALESCE(t.pct, 0) AS tier_pct FROM jw_clients c LEFT JOIN trade_tiers t ON t.id = c.tier_id WHERE c.id = ?', array((int) get('client'))) : null);
if (!$cl) {
    // choose the client first
    $page = array('title' => 'New order with Box Units', 'crumb' => 'Orders', 'active' => 'assist');
    include __DIR__ . '/includes/header.php';
    echo panel_head('New order with Box Units', 'Place an order in a client\'s name: choose the client, then pick boxes or plan a room on the same screens the client uses. The order starts under review; you send the estimation next.');
    $out = array();
    $hrefs = array();
    foreach (rows("SELECT c.id, c.company, c.name, c.phone FROM jw_clients c ORDER BY c.company LIMIT 500") as $r) {
        $out[] = array('<b>' . e($r['company']) . '</b>', e($r['name']), e($r['phone']));
        $hrefs[] = 'order_quote.php?client=' . (int) $r['id'];
    }
    echo tbl(array(array('t' => 'Client', 'w' => 1), array('t' => 'Contact'), array('t' => 'Phone')), $out, $hrefs, 'No clients yet. Add one in Clients.');
    echo '<p class="note" style="max-width:none">For a job that is not made of catalogue boxes, use <a href="order_form.php">the order form</a> and type the lines.</p></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
// the lines already on the order that came from Box Units open in the quote again
$lines = array();
if ($o) {
    foreach (rows("SELECT cfg_json, qty FROM order_lines WHERE order_id = ? AND price_src = 'studio' ORDER BY sort_order, id", array($o['id'])) as $l) {
        $c = json_decode((string) $l['cfg_json'], true);
        if (is_array($c) && !empty($c['pid'])) {
            $c['qty'] = (int) $l['qty'];
            unset($c['room']);
            $lines[] = $c;
        }
    }
}
$pin = $o && preg_match('/^[1-9][0-9]{5}$/', $o['site_pincode']) ? $o['site_pincode'] : '641001';
$acc = array('id' => 'OFF-' . (int) $cl['id'], 'firm' => $cl['company'], 'name' => (string) $cl['name'], 'phone' => (string) $cl['phone'], 'email' => '', 'gstin' => (string) $cl['gstin'], 'addr' => (string) $cl['address'], 'office' => true,
    'draft' => array('quotes' => array(array('id' => 'office1', 'name' => $o ? ($o['title'] !== '' ? $o['title'] : $o['order_no']) : 'New order', 'pincode' => $pin, 'lines' => $lines, 'status' => 'draft', 'spec' => null, 'specName' => 'Standard')), 'activeQ' => 'office1', 'library' => array()),
    'orders' => array(), 'reqs' => array(), 'pays' => array(), 'chats' => array(), 'tickets' => array(), 'members' => array(), 'me' => '', 'pg' => '', 'sel' => '');
?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Build the quote · Boxkart</title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
#bar{position:fixed;left:0;right:0;top:0;height:44px;display:flex;align-items:center;gap:14px;padding:0 16px;background:#1f2a1c;color:#fff;font-size:14px;z-index:3}
#bar a{color:#cfe8c5;text-decoration:none;font-weight:600}#st{margin-left:auto;font-size:13px;color:#cfd8c8}#st.err{color:#ffb4a8}
#f{position:fixed;left:0;right:0;top:44px;bottom:0;width:100%;height:calc(100% - 44px);border:0}#f[hidden]{display:none}
#w{position:fixed;inset:44px 0 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#3d8b2f;border-radius:50%;animation:s 1s linear infinite}@keyframes s{to{transform:rotate(360deg)}}</style></head>
<body><div id="bar"><a href="<?= $o ? 'order_view.php?id=' . (int) $o['id'] : 'orders.php' ?>">← <?= $o ? 'Order ' . e($o['order_no']) : 'Orders' ?></a><b><?= $o ? 'Building the quote' : 'New order' ?> for <?= e($cl['company']) ?></b>
<span id="st">Pick boxes or plan a room, then press “Review and submit” in the quote panel to <?= $o ? 'put the lines on the order' : 'create the order' ?>.</span></div><div id="w"><i></i><span>Opening Box Units…</span></div>
<script>
(function () {
  var ACC = <?= json_encode($acc) ?>, CSRF = <?= json_encode(csrf_token()) ?>, busy = false, st = document.getElementById('st');
  function say(t, bad) { st.textContent = t; st.className = bad ? 'err' : ''; }
  window.B360Go = function () {}; window.B360UnitsDraft = function () {}; window.B360Comms = function () {};
  window.B360UnitsCheckout = function (pay) {
    if (busy) return; if (!pay) return say('The quote could not be read. Try again.', true);
    busy = true; say('Saving the lines…');
    var b = new URLSearchParams(); b.append('_csrf', CSRF); b.append('do', 'quote_lines'); b.append('id', <?= json_encode($o ? (int) $o['id'] : 0) ?>); b.append('client', <?= (int) $cl['id'] ?>); b.append('data', pay);
    fetch('order_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); }).then(function (j) { busy = false; if (j.ok) location.href = 'order_view.php?id=' + j.id; else say(j.msg || 'Not saved.', true); }).catch(function () { busy = false; say('Not saved. Check your connection.', true); });
  };
  fetch('box_rates_action.php?do=data&box=0', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
    try { localStorage.setItem('b360-costing-v1', JSON.stringify(d.cost)); if (d.cat && d.cat.uxr) localStorage.setItem('b360-unit-rates-v1', JSON.stringify(d.cat.uxr)); else localStorage.removeItem('b360-unit-rates-v1'); } catch (e) {}
    ACC.F = 1; ACC.cat = d.cat;
    var f = document.createElement('iframe'); f.id = 'f'; f.title = 'Box Units'; f.hidden = true; f.src = 'assets/engine/e.php?raw=1&office=1&v=226a'; document.body.appendChild(f);
    var n = 0; (function wait() {
      var ok = false; try { ok = f.contentWindow.B360Units && f.contentWindow.B360Studio.ready(); } catch (e) {}
      if (!ok) { if (++n > 240) return say('Box Units did not start. Reload the page.', true); return setTimeout(wait, 250); }
      var r; try { r = f.contentWindow.B360Units.start(ACC); } catch (e) { r = String(e); }
      if (r !== 'ok') return say('Box Units did not start: ' + r, true);
      f.hidden = false; document.getElementById('w').style.display = 'none';
    })();
  }).catch(function () { say('The rates could not be read.', true); });
})();
</script></body></html>
