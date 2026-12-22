<?php
/** Boxkart · client portal · Box Units: every box with its picture, size pickers and price, the quote beside it, and the box studio to set one box in full. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
if (get('pg') !== 'fixio' && !see('ch_box')) {
    redirect('portal.php');
}
if (get('simple') === '') {
    // the Box Units page itself is the Boxkart engine (the same page as the HTML file), signed in as this client
    $dr = portal_draft_load($C['id']);
    $em = val('SELECT email FROM login_requests WHERE client_id = ? ORDER BY id DESC LIMIT 1', array($C['id']));
    $eo = portal_engine_orders($C['id']);
    $pg = in_array(get('pg'), array('dashboard', 'fixio', 'track', 'specs', 'payments', 'quotes', 'chat', 'support', 'invoices', 'team', 'rooms', 'project', 'drawing', 'm2d', 'm2dslots', 'cutlist', 'howto'), true) || (see('mart') && preg_match('/^mart(_[a-z]{2,12})?$/', get('pg'))) ? get('pg') : '';
    $cm = portal_engine_comms($C['id']);
    $acc = array('id' => 'PHP-' . (int) $C['id'], 'firm' => $C['company'], 'name' => isset($C['name']) ? (string) $C['name'] : '', 'phone' => isset($C['phone']) ? (string) $C['phone'] : '', 'email' => (string) $em,
        'gstin' => isset($C['gstin']) ? (string) $C['gstin'] : '', 'addr' => isset($C['address']) ? (string) $C['address'] : '', 'draft' => $dr, 'orders' => $eo['orders'], 'reqs' => $eo['reqs'], 'm2d' => $eo['m2d'], 'vis' => array('def' => (object) vis_defaults(), 'mine' => (object) vis_client($C['id'])), 'howto' => (object) demo_links(), 'mart' => see('mart') ? portal_engine_mart($C['id']) : null, 'pays' => $eo['pays'], 'biz' => (object) $eo['biz'], 'chats' => $cm['chats'], 'tickets' => $cm['tickets'], 'members' => portal_members($C['id']), 'me' => $C['mid'] ? $C['login_id'] : '', 'pg' => $pg, 'sel' => (string) get('no'));
    if ($pg === 'dashboard') {
        // the HTML's dashboard reads the orders sent from these pages; orders placed another way (by the office, or on the older pages) are counted here so nothing is hidden
        $__old = row("SELECT COUNT(*) AS n, SUM(stage NOT IN ('done', 'cancelled')) AS open FROM orders WHERE client_id = ? AND engine_json IS NULL", array($C['id']));
        $__due = 0;
        if ($__old && (int) $__old['n']) {
            foreach (prod_orders('AND o.client_id = ? AND o.engine_json IS NULL', array($C['id'])) as $__o) {
                $__due += $__o['due'];
            }
        }
        $acc['dash'] = array('tier' => $C['tier_name'] && $C['tier_pct'] > 0 ? array('n' => $C['tier_name'], 'pct' => (float) $C['tier_pct']) : null, 'old' => $__old ? (int) $__old['n'] : 0, 'oldOpen' => $__old ? (int) $__old['open'] : 0, 'oldDue' => round($__due));
    }
    // a message from the page before (for example "Your login cannot do that")
    $__fl = array();
    foreach (isset($_SESSION['flash']) && is_array($_SESSION['flash']) ? $_SESSION['flash'] : array() as $__f) {
        $__fl[] = (string) $__f[1];
    }
    unset($_SESSION['flash']);
    $acc['say'] = implode(' ', $__fl);
    $__as = assist_on();
    if ($__as) {
        // assisted mode: the HTML's own bar and blocks inside the page; every page opened is logged
        $acc['assist'] = array('by' => 'U' . (int) $__as['by'], 'name' => $__as['name'], 'at' => (int) $__as['at'] * 1000);
        $__names = array('' => 'Box Units', 'dashboard' => 'Client dashboard', 'rooms' => 'Room Planner', 'cutlist' => 'Cutlist', 'drawing' => 'Drawing upload', 'm2d' => 'M2D measurements', 'quotes' => 'Quotations', 'track' => 'Track Orders', 'fixio' => 'Fixio', 'payments' => 'Payments');
        assist_note('Opened ' . (isset($__names[$pg]) ? $__names[$pg] : $pg));
    }
    if ($pg === 'fixio') {
        // Fixio: only this client's jobs, requests and AMC; nothing about Boxkart's own cost leaves the server
        $acc['fx'] = fixio_client_data($C['id']);
        $acc['fxTab'] = in_array(get('tab'), array('home', 'book', 'jobs', 'sr', 'war'), true) ? get('tab') : 'home';
        $acc['fxSel'] = preg_match('/^[A-Za-z0-9-]{3,30}$/', get('sel')) ? get('sel') : '';
        $acc['fxFile'] = 'portal_fx_file.php?id=';
    }
    ?><!doctype html>
<html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $pg === 'track' ? 'Track Orders' : ($pg === 'specs' ? 'Specifications' : ($pg === 'fixio' ? 'Fixio' : ($pg === 'dashboard' ? 'Dashboard' : 'Box Units'))) ?> · Boxkart</title>
<style>html,body{margin:0;height:100%;background:#f4f5f0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}#f{position:fixed;inset:0;width:100%;height:100%;border:0}#f[hidden]{display:none}
#w{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#3c4a3a;font-size:15px}#w i{width:34px;height:34px;border:3px solid #cfd8c8;border-top-color:#3d8b2f;border-radius:50%;animation:s 1s linear infinite}@keyframes s{to{transform:rotate(360deg)}}
#t{position:fixed;left:50%;bottom:26px;transform:translateX(-50%);background:#1f2a1c;color:#fff;padding:10px 16px;border-radius:10px;font-size:14px;z-index:5}#t[hidden]{display:none}</style></head>
<body><div id="w"><i></i><span>Opening Box Units…</span><a href="portal_units.php?simple=1" style="color:#3d8b2f;font-size:13px">Taking long? Open the simple page</a></div><div id="t" hidden></div>
<script>
(function () {
  var ACC = <?= json_encode($acc) ?>, CSRF = <?= json_encode(csrf_token()) ?>, F = null, busy = false;
  var IDS = <?= json_encode((object) $eo['ids']) ?>;
  var REQNOS = <?= json_encode(array_map(function ($x) { return $x['no']; }, $eo['reqs'])) ?>;
  var MAP = { dashboard: 'portal_units.php?pg=dashboard', rooms: 'portal_units.php?pg=rooms', project: 'portal_units.php?pg=project', cutlist: 'portal_units.php?pg=cutlist', drawing: 'portal_units.php?pg=drawing', m2d: 'portal_units.php?pg=m2d', m2dslots: 'portal_units.php?pg=m2dslots', howto: 'portal_units.php?pg=howto', fixio: 'portal_units.php?pg=fixio', track: 'portal_units.php?pg=track', specs: 'portal_units.php?pg=specs', quotes: 'portal_units.php?pg=quotes', myquotes: 'portal_units.php?pg=quotes', invoices: 'portal_units.php?pg=invoices', payments: 'portal_units.php?pg=payments', chat: 'portal_units.php?pg=chat', support: 'portal_units.php?pg=support', dashboard: 'portal.php', portal: 'portal.php', team: 'portal_units.php?pg=team', password: 'portal_password.php', mart: 'mart.php', signout: 'portal_logout.php', done: 'portal_orders.php' };
  function toast(m) { var t = document.getElementById('t'); t.textContent = m; t.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 4000); }
  function post(o) { var b = new URLSearchParams(); b.append('_csrf', CSRF); b.append('ajax', '1'); Object.keys(o).forEach(function (k) { b.append(k, o[k]); }); return fetch('portal_action.php', { method: 'POST', credentials: 'same-origin', body: b, keepalive: b.toString().length < 60000 }).then(function (r) { return r.json(); }); }
  window.B360Go = function (k) { try { document.getElementById('f').contentWindow.__phpDraft(true); } catch (e) {} var go = function () { location.href = MAP[k] || (k.indexOf('mart') === 0 ? (ACC.mart ? 'portal_units.php?pg=' + encodeURIComponent(k) : 'mart.php') : 'portal.php'); }; setTimeout(go, 120); };
  window.B360UnitsDraft = function (d) { if (d && d.length < 900000) post({ do: 'draft_save', data: d }).catch(function () {}); };
  window.B360UnitsSubmit = function (pay) {
    if (busy) return; if (!pay) return toast('The order could not be read. Try again.');
    busy = true; toast('Sending the order…');
    post({ do: 'quote_submit', data: pay }).then(function (j) { busy = false; if (j.ok) location.href = 'portal_units.php?pg=track&no=' + encodeURIComponent(j.no); else toast(j.msg || 'Not sent.'); }).catch(function () { busy = false; toast('Not sent. Check your connection.'); });
  };
  // Track Orders: accept the estimation, ask for a revision, approve the quotation
  window.B360OrderStep = function (step, no, msg) {
    if (busy || !IDS[no]) return; busy = true; toast('Saving…');
    var b = new URLSearchParams(); b.append('_csrf', CSRF); b.append('do', step); b.append('id', IDS[no]); if (msg != null) b.append('message', msg);
    fetch('portal_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function () { location.href = REQNOS.indexOf(no) >= 0 ? 'portal_units.php?pg=quotes' : 'portal_units.php?pg=track&no=' + encodeURIComponent(no); }).catch(function () { busy = false; toast('Not saved. Check your connection.'); });
  };
  // Track Orders: a payment reported in the pay window, a request to cancel, a request to change
  window.B360OrderSend = function (what, no, data) {
    if (!IDS[no]) return;
    var o = { id: IDS[no] };
    if (what === 'paid') { o.do = 'paid'; o.amount = data.amount; o.ref_no = data.utr; o.pay_date = <?= json_encode(today()) ?>; o.mode = data.method === 'upi' ? 'UPI' : 'Bank transfer'; }
    else if (what === 'cancel') o.do = 'cancel_req';
    else if (what === 'visit_cancel') o.do = 'visit_cancel';
    else if (what === 'site_ready') { o.do = 'site_ready'; ['day', 'slot', 'who', 'ph', 'floor', 'lift', 'road', 'unload', 'note'].forEach(function (k) { o[k] = data[k] == null ? '' : data[k]; }); }
    else if (what === 'withdraw') o.do = 'change_withdraw';
    else { o.do = 'change_req'; o.data = JSON.stringify(data); }
    post(o).then(function (j) { if (!j.ok) { toast(j.msg || 'Not saved.'); setTimeout(function () { location.href = 'portal_units.php?pg=track&no=' + encodeURIComponent(no); }, 2500); } }).catch(function () { toast('Not saved. Check your connection.'); });
  };
  // chat and support: what the client writes is stored; new replies from Boxkart are fetched every 40 seconds
  window.B360Comms = function (d, files) {
    if (files && files.length) { var fd = new FormData(); fd.append('_csrf', CSRF); fd.append('do', 'comms_sync'); fd.append('data', d); files.forEach(function (x) { fd.append('mf_mid[]', x.mid); fd.append('mf[]', x.file, x.file.name); });
      fetch('portal_action.php', { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (j) { if (j.msg) toast(j.msg); }).catch(function () { toast('Your message is not saved yet. Check your connection.'); }); return; }
    post({ do: 'comms_sync', data: d }).catch(function () { toast('Your message is not saved yet. Check your connection.'); }); };
  setInterval(function () { var f = document.getElementById('f'); if (!f || f.hidden || document.hidden) return; fetch('portal_unit_data.php?do=comms', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (c) { try { f.contentWindow.B360Units.comms(c); } catch (e) {} }).catch(function () {}); }, 40000);
  // Fixio: every request of the client is checked and saved by the server, then the page opens again from the database
  if (ACC.say) setTimeout(function () { toast(ACC.say); }, 1200);
  window.B360AssistEnd = function () { var f = document.createElement('form'); f.method = 'post'; f.action = 'assist_action.php'; f.innerHTML = '<input type="hidden" name="_csrf"><input type="hidden" name="do" value="end">'; f.elements[0].value = CSRF; document.body.appendChild(f); f.submit(); };
  window.B360Fx = function (o, onErr) {
    if (o.op !== 'seen') { if (busy) return; busy = true; toast('Saving…'); }
    var b = new URLSearchParams(); b.append('_csrf', CSRF); Object.keys(o).forEach(function (k) { b.append(k, o[k] == null ? '' : o[k]); });
    fetch('portal_fx_action.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.quiet) return; busy = false;
      if (!j.ok) { toast(j.msg || 'Not saved.'); if (onErr) onErr(j.msg || 'Not saved.'); return; }
      try { sessionStorage.setItem('b360-cfx-say', j.say || ''); } catch (e) {}
      location.href = 'portal_units.php?pg=fixio&tab=' + encodeURIComponent(j.tab || 'jobs') + (j.sel ? '&sel=' + encodeURIComponent(j.sel) : '');
    }).catch(function () { if (o.op === 'seen') return; busy = false; toast('Not saved. Check your connection.'); if (onErr) onErr('Not saved. Check your connection.'); });
  };
  try { var say = sessionStorage.getItem('b360-cfx-say'); if (say && ACC.fx) { sessionStorage.removeItem('b360-cfx-say'); setTimeout(function () { toast(say); }, 900); } } catch (e) {}
  // Team: the firm's super admin adds a person, gives a new password, turns a login off or on, changes a role
  window.B360Team = function (o, done) { o.do = 'team'; post(o).then(done).catch(function () { toast('Not saved. Check your connection.'); }); };
  // Drawing Upload and M2D: the request and its files go to Boxkart
  window.B360ReqSend = function (json, files) {
    var fd = new FormData(); fd.append('_csrf', CSRF); fd.append('do', 'req_submit'); fd.append('data', json); (files || []).forEach(function (x) { fd.append('files[]', x, x.name); });
    toast('Sending to Boxkart…');
    fetch('portal_action.php', { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (j) { if (j.ok) location.href = 'portal_units.php?pg=quotes'; else toast(j.msg || 'Not sent.'); }).catch(function () { toast('Not sent. Check your connection and send it again.'); });
  };
  window.B360MartCart = function (d) { post({ do: 'mart_cart', data: d }).catch(function () {}); };
  window.B360MartSend = function (d, note) {
    if (busy) return; busy = true; toast('Sending to Boxkart…');
    post({ do: 'mart_send', data: d, note: note }).then(function (j) { busy = false; if (j.ok) { toast('Sent ' + j.no + '. Boxkart confirms the price and delivery.'); setTimeout(function () { location.href = 'portal_units.php?pg=mart'; }, 1200); } else toast(j.msg || 'Not sent.'); }).catch(function () { busy = false; toast('Not sent. Check your connection.'); });
  };
  window.B360OrderPage = function (no) { location.href = IDS[no] ? 'portal_order.php?id=' + IDS[no] : 'portal_orders.php'; };
  window.B360UnitsCheckout = function (pay) {
    if (busy) return; if (!pay) return toast('The quote could not be read. Try again.');
    busy = true; toast('Checking the quote…');
    post({ do: 'studio_cart', data: pay }).then(function (j) { busy = false; if (j.ok) location.href = 'portal_cart.php'; else toast(j.msg || 'Not saved.'); }).catch(function () { busy = false; toast('Not saved. Check your connection.'); });
  };
  fetch('portal_unit_data.php?do=costing', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (c) {
    try { localStorage.setItem('b360-costing-v1', JSON.stringify(c.cost)); } catch (e) {}
    try { if (c.cat && c.cat.uxr) localStorage.setItem('b360-unit-rates-v1', JSON.stringify(c.cat.uxr)); else localStorage.removeItem('b360-unit-rates-v1'); } catch (e) {}
    ACC.cat = c.cat;
    var f = document.createElement('iframe'); f.id = 'f'; f.title = 'Box Units'; f.hidden = true; f.src = 'assets/engine/e.php?units=1&v=226a'; document.body.appendChild(f);
    var n = 0; (function wait() {
      var ok = false; try { ok = f.contentWindow.B360Units && f.contentWindow.B360Studio.ready(); } catch (e) {}
      if (!ok) { if (++n > 240) { location.replace('portal_units.php?simple=1'); return; } return setTimeout(wait, 250); }
      // the visitor's basket is taken out before the engine starts, and put into the client's quote once it has
      var BK = null; try { var bj = JSON.parse(localStorage.getItem('bk-basket') || 'null'); BK = bj && Array.isArray(bj.lines) ? bj.lines.filter(function (l) { return l && /^[a-z0-9_-]{1,40}$/i.test(String(l.pid)) && +l.qty > 0; }).map(function (l) { return { pid: String(l.pid), H: +l.H, W: +l.W, D: +l.D, qty: Math.min(999, Math.max(1, Math.round(+l.qty))) }; }).slice(0, 200) : null; localStorage.removeItem('bk-basket'); f.contentWindow.__ev('GB_LINES=[];'); } catch (e) {}
      var r; try { r = f.contentWindow.B360Units.start(ACC); } catch (e) { r = String(e); }
      if (r !== 'ok') { location.replace('portal_units.php?simple=1'); return; }
      f.hidden = false; document.getElementById('w').style.display = 'none'; f.focus();
      // boxes a visitor put in the basket on the home page go into a draft quote (never the sample quote), as in the HTML
      if (BK && BK.length) { try { var nb = f.contentWindow.__ev("(function(it){var r=gbIntoQuote(it);try{if(S.view!=='catalog')setView('catalog');else renderGrid();}catch(e){}setTimeout(function(){try{openDrawer();}catch(e){}},400);return r.n;})(" + JSON.stringify(BK) + ")"); if (nb) toast(nb + (nb === 1 ? ' box' : ' boxes') + ' from your basket added to your quote'); } catch (e) {} }
    })();
  }).catch(function () { location.replace('portal_units.php?simple=1'); });
})();
</script></body></html><?php
    exit;
}
$tiers = box_tiers();
if (isset($tiers[get('tier')])) {
    $_SESSION['p_tier'] = get('tier');
}
$tier = isset($_SESSION['p_tier']) && isset($tiers[$_SESSION['p_tier']]) ? $_SESSION['p_tier'] : box_default_tier();
$cats = box_cats();
$all = box_list($tier, "AND b.status = 'Live'");
$count = array();
foreach ($all as $b) {
    $count[$b['cat']] = isset($count[$b['cat']]) ? $count[$b['cat']] + 1 : 1;
}
// the standard sizes of every box, in one query
$std = array();
foreach (rows('SELECT box_id, GROUP_CONCAT(DISTINCT w ORDER BY w) AS w, GROUP_CONCAT(DISTINCT h ORDER BY h) AS h, GROUP_CONCAT(DISTINCT d ORDER BY d) AS d FROM box_prices WHERE tier = ? GROUP BY box_id', array($tier)) as $r) {
    $std[$r['box_id']] = $r;
}
$opt = function ($csv, $sel) {
    $h = '';
    foreach (explode(',', (string) $csv) as $v) {
        $h .= '<option value="' . (int) $v . '"' . ((int) $v === (int) $sel ? ' selected' : '') . '>' . (int) $v . '</option>';
    }
    return $h;
};
portal_head('Box Units', 'portal_units.php');
?>
<div class="bu-head">
  <div class="eyebrow">Boxkart · MODULAR UNITS ORDER PLATFORM</div>
  <h1>Order boxes by size, specification and quantity.</h1>
  <p class="lead">Pick a standard or custom size and see the box in 2D, 3D or 360°. Prices follow your project specification, and you can change the construction and the inside for a single box.</p>
  <div class="bu-chips"><span>Made for designers &amp; architects</span><span>Custom sizes</span><span>2D, 3D &amp; 360° views</span><span>Dispatch in 5 to 15 working days</span></div>
</div>
<div class="bu-tools">
  <label><span>PROJECT SPECIFICATION</span><select id="buTier" onchange="location.href='portal_units.php?tier='+this.value"><?php foreach ($tiers as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $tier ? ' selected' : '' ?>><?= e($t['name'] . ' · ' . $t['box_mat']) ?></option><?php endforeach; ?></select></label>
  <label><span>PICTURES</span><div class="bpall"><?php foreach (array('2d' => '2D', '3d' => '3D render', 'open' => 'Open', '360' => '360°') as $m => $t): ?><button type="button" data-bpall="<?= $m ?>" aria-pressed="<?= $m === '3d' ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach; ?></div></label>
  <label><span>SIZES ALSO IN</span><div class="bpall" id="buUnit"><button type="button" data-unit="mm" aria-pressed="true">mm only</button><button type="button" data-unit="ft">ft-in</button><button type="button" data-unit="in">inches</button></div></label>
  <label class="grow"><span>SEARCH</span><input type="search" id="buQ" placeholder="Name or code, e.g. WU-2S"></label>
</div>
<?php if (see('ch_room')): ?><div class="bu-note"><div><small>ROOM PLANNER</small><b>Know the room size?</b> Send the room with its doors and windows, and Boxkart fits the boxes wall by wall.</div><a class="btn ghost" href="portal_request.php?ch=room">Open the room planner</a></div><?php endif; ?>
<div class="bu-grid">
  <aside class="bu-cats" id="buCats"><h4>CATEGORIES</h4>
    <button type="button" data-cat="" aria-pressed="true">All units <i><?= count($all) ?></i></button>
<?php foreach ($cats as $k => $c): if (!empty($count[$k])): ?><button type="button" data-cat="<?= e($k) ?>" aria-pressed="false"><?= e($c['name']) ?> <i><?= (int) $count[$k] ?></i></button><?php endif; endforeach; ?>
  </aside>
  <div class="bu-cards" id="buCards">
<?php foreach ($all as $b):
    $s = isset($std[$b['id']]) ? $std[$b['id']] : null;
    $price = $b['sell'] ? portal_price($b['sell'], $C) : null; ?>
    <article class="ucard" data-id="<?= (int) $b['id'] ?>" data-code="<?= e($b['code']) ?>" data-c="<?= e($b['cat']) ?>" data-t="<?= e(mb_strtolower($b['code'] . ' ' . $b['name'] . ' ' . $b['cat_name'])) ?>">
      <div class="uc-top"><code data-sku><?= e(box_sku($b['code'], $tier, $b['def_w'], $b['def_h'], $b['def_d'])) ?></code><span><?= e(mb_strtoupper($b['cat_name'])) ?></span></div>
      <?= box_pic_html($b['code'], $b['name']) ?>
      <div class="uc-body">
        <div class="uc-size" data-size><?= (int) $b['def_h'] ?> H × <?= (int) $b['def_w'] ?> W × <?= (int) $b['def_d'] ?> D mm</div>
        <h3><?= e($b['name']) ?></h3><p><?= e($b['blurb']) ?></p>
<?php if ($s && $price): ?>
        <div class="uc-dims"><label><span>H MM</span><select data-d="h"><?= $opt($s['h'], $b['def_h']) ?></select></label><label><span>W MM</span><select data-d="w"><?= $opt($s['w'], $b['def_w']) ?></select></label><label><span>D MM</span><select data-d="d"><?= $opt($s['d'], $b['def_d']) ?></select></label></div>
        <div class="uc-foot"><div><b data-price><?= money($price) ?></b><small>+ GST each</small></div><div class="uc-act"><input type="number" min="1" max="200" value="1" aria-label="Quantity" data-qty><button type="button" class="btn" data-add>Add to quote</button></div></div>
        <button type="button" class="uc-more" data-studio>Open the box studio: size, look, inside and full specification</button>
<?php else: ?><div class="uc-foot"><div><small>Price on request. Ask Boxkart.</small></div></div><?php endif; ?>
      </div>
    </article>
<?php endforeach; ?>
    <div class="empty" id="buNone" hidden>No box matches. Clear the search or choose All units.</div>
  </div>
  <aside class="bu-quote" id="buQuote"><?= portal_quote_html($C) ?></aside>
</div>

<div class="studio" id="studio" hidden role="dialog" aria-modal="true" aria-labelledby="stName">
  <div class="st-box">
    <header><div><small id="stCat"></small><h2 id="stName"></h2><code id="stSku"></code></div><button type="button" class="st-x" data-close aria-label="Close">×</button></header>
    <div class="st-main">
      <div class="st-left"><div id="stPic"></div><div class="st-in" id="stIn"></div></div>
      <div class="st-right" id="stForm"></div>
    </div>
    <footer><div><b id="stPrice"></b> <small>+ GST each</small><span id="stSq"></span></div><p id="stMsg" role="status"></p>
      <div class="uc-act"><div class="stepper"><button type="button" data-q="-1" aria-label="One less">−</button><input type="number" id="stQty" min="1" max="200" value="1" aria-label="Quantity"><button type="button" data-q="1" aria-label="One more">+</button></div><button type="button" class="btn" id="stAdd">Add to quote</button></div></footer>
  </div>
</div>
<script src="assets/js/boxpic.js?v=1"></script>
<script>window.B360U = <?= json_encode(array('csrf' => csrf_token(), 'tier' => $tier, 'cons' => box_constructions(), 'tops' => box_tops(), 'opens' => box_openings())) ?>;</script>
<script src="assets/js/units.js?v=3"></script>
<?php portal_foot();
