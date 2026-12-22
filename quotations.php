<?php
/**
 * Boxkart · Orders · Quotations: every quote by the way of ordering, like the client sees them.
 * Tabs: All · Box Units · Room Planner · Cutlist Pro · Drawing Upload · M2D Project, with counts. Requests and orders to estimate or quote,
 * and the Box Units and Room Planner quotes clients are still building (read only). An M2D booking is on M2D slots until the site is measured.
 */
require __DIR__ . '/includes/init.php';

$CH = array('box' => 'Box Units', 'rooms' => 'Room Planner', 'cutlist' => 'Cutlist Pro', 'drawing' => 'Drawing Upload', 'm2d' => 'M2D Project');
$QF = array('todo' => 'To prepare', 'client' => 'With the client', 'done' => 'Approved and closed', 'all' => 'All');
$S = qf_states();
$act = order_can('office');
$cat = isset($CH[get('cat')]) ? get('cat') : 'all';
$f = isset($QF[get('f')]) ? get('f') : 'all';

$every = array();
$slotWait = 0;
foreach (rows("SELECT o.id, o.order_no, o.title, o.channel, o.stage, o.qf_state, o.total, o.order_date, o.created_at, o.visit_state, o.est_no, o.est_valid, o.qt_no, o.qt_valid, o.assist_name, c.company, c.client_no,
        (SELECT COUNT(*) FROM order_lines l WHERE l.order_id = o.id) AS n_lines
        FROM orders o JOIN jw_clients c ON c.id = o.client_id ORDER BY o.id DESC LIMIT 1500") as $r) {
    $k = $r['channel'] === 'room' ? 'rooms' : (isset($CH[$r['channel']]) ? $r['channel'] : 'box');
    if ($k === 'm2d' && $r['stage'] === 'confirm' && in_array($r['visit_state'], array('slot', 'booked', 'scheduled'), true)) {
        $slotWait++;
        continue;
    }
    if ($r['stage'] === 'cancelled') {
        $st = 'done';
        $pill = array('Cancelled', 'grey');
    } elseif ($r['stage'] !== 'confirm') {
        $st = 'done';
        $pill = array($r['stage'] === 'pay' ? 'Approved' : 'Ordered', 'green');
    } elseif (in_array($r['qf_state'], array('estimate', 'quoted'), true)) {
        $st = 'client';
        $pill = array($S[$r['qf_state']][0], 'amber');
    } else {
        $st = 'todo';
        $pill = $r['qf_state'] === 'revise' ? array('Changes requested', 'amber') : ($r['qf_state'] === 'accepted' ? array('Estimation accepted', 'green') : ($r['total'] > 0 ? array('In estimation', 'blue') : array('Received', 'grey')));
    }
    $every[] = array('k' => $k, 'st' => $st, 'pill' => $pill, 'at' => $r['created_at'], 'o' => $r, 'key' => 'o' . (int) $r['id']);
}
// quotes the clients are still building in Box Units and the Room Planner
$inRoom = pairs("SELECT CONCAT(client_id, ':', quote_qid), 1 FROM portal_rooms WHERE quote_qid <> ''");
foreach (rows("SELECT q.id, q.client_id, q.qid, q.name, q.spec_name, q.updated_at, c.company, c.client_no, (SELECT COUNT(*) FROM portal_quote_lines l WHERE l.quote_id = q.id) AS n_lines, (SELECT COALESCE(SUM(l.qty), 0) FROM portal_quote_lines l WHERE l.quote_id = q.id) AS n_boxes
        FROM portal_quotes q JOIN jw_clients c ON c.id = q.client_id ORDER BY q.updated_at DESC LIMIT 500") as $q) {
    if ((int) $q['n_lines'] < 1) {
        continue;
    }
    $every[] = array('k' => isset($inRoom[$q['client_id'] . ':' . $q['qid']]) ? 'rooms' : 'box', 'st' => 'client', 'pill' => array('With the client', 'grey'), 'at' => $q['updated_at'], 'q' => $q, 'key' => 'q' . (int) $q['id']);
}
usort($every, function ($a, $b) {
    return strcmp((string) $b['at'], (string) $a['at']);
});
$sel = null;
foreach ($every as $x) {
    if ($x['key'] === get('sel')) {
        $sel = $x;
        if ($cat !== 'all' && $x['k'] !== $cat) {
            $cat = $x['k'];
        }
    }
}
$inCat = array_values(array_filter($every, function ($x) use ($cat) {
    return $cat === 'all' || $x['k'] === $cat;
}));
$counts = array('todo' => 0, 'client' => 0, 'done' => 0);
foreach ($inCat as $x) {
    $counts[$x['st']]++;
}
$list = array_values(array_filter($inCat, function ($x) use ($f) {
    return $f === 'all' || $x['st'] === $f;
}));
$url = function ($a) use ($cat, $f) {
    $a += array('cat' => $cat, 'f' => $f);
    return 'quotations.php?' . http_build_query(array_filter($a, 'strlen'));
};

$page = array('title' => 'Quotations', 'crumb' => 'Orders', 'active' => 'quotes');
include __DIR__ . '/includes/header.php';
echo panel_head('Quotations', 'Every quote by the way of ordering. Estimate or quote a request, send it to the client, and follow it until it is approved.');
?>
<style>
.aq-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}.aq-tabs a{display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border:1px solid var(--line,#dfe3da);border-radius:999px;text-decoration:none;color:inherit;font-weight:600;font-size:13.5px;background:#fff}.aq-tabs a.on{background:#1f2a1c;color:#fff;border-color:#1f2a1c}.aq-tabs .n{font-family:ui-monospace,monospace;font-weight:500;opacity:.8}.aq-dot{width:8px;height:8px;border-radius:50%;background:#e08a00;display:inline-block}
.aq-bar{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 12px}.aq-bar a{padding:6px 11px;border-radius:9px;border:1px solid var(--line,#dfe3da);text-decoration:none;color:inherit;font-size:13px;background:#fff}.aq-bar a.on{background:#eaf4e4;border-color:#4ea72e;font-weight:700}
.aq-split{display:grid;grid-template-columns:minmax(280px,380px) 1fr;gap:16px;align-items:start}@media(max-width:900px){.aq-split{grid-template-columns:1fr}}
.aq-list{display:flex;flex-direction:column;gap:6px;max-height:75vh;overflow:auto}.aq-row{display:flex;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid var(--line,#dfe3da);border-radius:12px;text-decoration:none;color:inherit;background:#fff}.aq-row.on{border-color:#4ea72e;background:#f3f9ef}.aq-row small{display:block;color:#6b7566;font-size:12.5px}.aq-row .r{text-align:right;white-space:nowrap}
.aq-det{background:#fff;border:1px solid var(--line,#dfe3da);border-radius:14px;padding:18px 20px}.aq-det h3{margin:2px 0}.aq-lab{font-weight:700;letter-spacing:.05em;text-transform:uppercase;font-size:11px;color:#5a6657;margin:0}
.aq-steps{display:flex;flex-wrap:wrap;gap:6px;list-style:none;padding:0;margin:14px 0}.aq-steps li{padding:5px 10px;border-radius:999px;border:1px solid var(--line,#dfe3da);font-size:12.5px;color:#7a8577}.aq-steps li.ok{background:#e6f2e1;color:#2c6b20;border-color:#cfe5c7}.aq-steps li.now{background:#2c6b20;color:#fff;border-color:#2c6b20;font-weight:700}
.aq-next{background:#f6f7f3;border:1px solid var(--line,#dfe3da);border-radius:12px;padding:12px 14px;margin:0 0 14px}.aq-next p{margin:0 0 8px}.aq-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:0 0 14px}.aq-kv small{display:block;color:#7a8577;font-size:12px}
.aq-sec h4{margin:14px 0 6px;font-size:14px}.aq-sec ul{margin:0;padding-left:18px}.aq-hl{list-style:none;padding:0;margin:0}.aq-hl li{display:flex;gap:10px;justify-content:space-between;padding:6px 0;border-top:1px solid var(--line,#dfe3da);font-size:13px}.aq-hl small{color:#7a8577;white-space:nowrap}
</style>
<div class="aq-tabs" role="group" aria-label="Quotations by way of ordering">
<?php foreach (array('all' => 'All') + $CH as $k => $n) {
    $c = 0;
    $todo = 0;
    foreach ($every as $x) {
        if ($k === 'all' || $x['k'] === $k) {
            $c++;
            $todo += $x['st'] === 'todo' ? 1 : 0;
        }
    } ?>
  <a href="<?= e($url(array('cat' => $k === 'all' ? '' : $k, 'f' => $f))) ?>"<?= $cat === $k ? ' class="on"' : '' ?>><?= e($n) ?> <span class="n"><?= $c ?></span><?= $todo ? '<span class="aq-dot" title="' . $todo . ' to prepare"></span>' : '' ?></a>
<?php } ?>
</div>
<?php if ($slotWait && ($cat === 'all' || $cat === 'm2d')) { ?><p class="note" style="max-width:none"><?= $slotWait === 1 ? 'One M2D booking waits' : $slotWait . ' M2D bookings wait' ?> for the visit. They are in <a href="m2d_slots.php">M2D slots</a> until the site is measured.</p><?php } ?>
<div class="aq-bar" role="group" aria-label="Show">
<?php foreach ($QF as $k => $t) { ?><a href="<?= e($url(array('f' => $k === 'all' ? '' : $k, 'cat' => $cat === 'all' ? '' : $cat))) ?>"<?= $f === $k ? ' class="on"' : '' ?>><?= e($t) ?> <span class="mono"><?= $k === 'all' ? count($inCat) : $counts[$k] ?></span></a><?php } ?>
</div>
<div class="aq-split">
  <div class="aq-list">
<?php if (!$list) { ?><div class="empty"><?= $every ? 'Nothing here. Try another filter.' : 'No requests yet. When a client uploads drawings, books an M2D visit or builds a quote, it arrives here.' ?></div><?php }
foreach ($list as $x) {
    $href = $url(array('sel' => $x['key'], 'cat' => $cat === 'all' ? '' : $cat, 'f' => $f === 'all' ? '' : $f));
    if (isset($x['o'])) {
        $o = $x['o']; ?>
    <a class="aq-row<?= $sel && $sel['key'] === $x['key'] ? ' on' : '' ?>" href="<?= e($href) ?>"><span><b class="mono"><?= e($o['order_no']) ?></b><small><?= e($o['company']) ?> · <?= e($CH[$x['k']]) ?> · <?= e($o['title']) ?></small></span><span class="r"><?= pill($x['pill'][0], $x['pill'][1]) ?><small><?= e(d(substr($o['created_at'], 0, 10))) ?></small></span></a>
<?php } else {
        $q = $x['q']; ?>
    <a class="aq-row<?= $sel && $sel['key'] === $x['key'] ? ' on' : '' ?>" href="<?= e($href) ?>"><span><b><?= e($q['name'] !== '' ? $q['name'] : 'Quote') ?></b><small><?= e($q['company']) ?> · <?= e($CH[$x['k']]) ?> · <?= (int) $q['n_boxes'] ?> box<?= (int) $q['n_boxes'] === 1 ? '' : 'es' ?></small></span><span class="r"><?= pill('With the client', 'grey') ?><small><?= e(d(substr($q['updated_at'], 0, 10))) ?></small></span></a>
<?php }
} ?>
  </div>
  <div class="aq-det">
<?php if (!$sel) { ?><p class="note" style="max-width:none;margin:0">Pick a request to estimate or quote it.</p>
<?php } elseif (isset($sel['q'])) {
    $q = $sel['q']; ?>
    <p class="aq-lab"><?= e($CH[$sel['k']]) ?> · <?= e($q['company']) ?> · <?= e($q['client_no']) ?></p><h3><?= e($q['name'] !== '' ? $q['name'] : 'Quote') ?></h3><p class="note" style="margin:2px 0 12px">Last changed <?= e(d(substr($q['updated_at'], 0, 10))) ?> · <?= e($q['spec_name']) ?> specification</p>
    <div class="aq-next"><p style="margin:0"><b>The client is building this quote.</b> It is read only here. It arrives in Orders when they submit it; to prepare it for them, use <a href="assist.php?client=<?= (int) $q['client_id'] ?>">Assisted submission</a>.</p></div>
<?php
    $out = array();
    foreach (rows('SELECT box_code, h, w, d, qty, note FROM portal_quote_lines WHERE quote_id = ? ORDER BY sort_order, id', array($q['id'])) as $l) {
        $out[] = array('<b class="mono">' . e($l['box_code']) . '</b>' . ($l['note'] !== '' && $l['note'] !== null ? '<span class="sub">' . e($l['note']) . '</span>' : ''), '<span class="mono">' . (int) $l['h'] . ' × ' . (int) $l['w'] . ' × ' . (int) $l['d'] . '</span>', (int) $l['qty']);
    }
    echo tbl(array(array('t' => 'Box', 'w' => 1), array('t' => 'Size, mm'), array('t' => 'Qty', 'n' => 1)), $out, array(), 'No lines.');
} else {
    $o = order_get((int) $sel['o']['id']);
    $r = $sel['o'];
    $eng = json_decode((string) $o['engine_json'], true);
    $eng = is_array($eng) ? $eng : array();
    $steps = array('Received', 'Estimation', 'Estimation accepted', 'Quotation sent', 'Approved', 'Ordered');
    $at = $o['stage'] === 'cancelled' ? -1 : ($o['stage'] !== 'confirm' ? ($o['stage'] === 'pay' ? 4 : 5) : array_search($o['qf_state'], array('review', 'estimate', 'accepted', 'quoted', 'approved'), true));
    $at = $o['qf_state'] === 'revise' ? 1 : ($at === false ? 0 : $at); ?>
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><div><p class="aq-lab"><?= e($CH[$sel['k']]) ?> · <?= e($r['company']) ?> · <?= e($r['client_no']) ?></p><h3 class="mono"><?= e($o['order_no']) ?></h3><p class="note" style="margin:2px 0 0"><?= e($o['title']) ?> · sent <?= e(d(substr($r['created_at'], 0, 10))) ?><?= $r['assist_name'] !== '' ? ' · prepared by Boxkart (' . e($r['assist_name']) . ')' : '' ?></p></div><div><?= pill($sel['pill'][0], $sel['pill'][1]) ?></div></div>
<?php if ($o['stage'] !== 'cancelled') { ?><ol class="aq-steps"><?php foreach ($steps as $i => $n) { ?><li class="<?= $i < $at ? 'ok' : ($i === $at ? 'now' : '') ?>"><?= e($n) ?></li><?php } ?></ol><?php } ?>
    <div class="aq-next">
<?php
    $open = '<a class="btn" href="order_view.php?id=' . (int) $o['id'] . '">';
    $unchecked = (int) val("SELECT COUNT(*) FROM order_lines WHERE order_id = ? AND price_src = 'studio' AND price_checked = 0", array($o['id']));
    if (!$act) {
        echo '<p style="margin:0">Only the admin and super admin can act on quotations.</p>';
    } elseif ($o['stage'] === 'cancelled') {
        echo '<p style="margin:0"><b>Cancelled.</b>' . ($o['cancel_reason'] !== '' && $o['cancel_reason'] !== null ? ' ' . e($o['cancel_reason']) : '') . '</p>';
    } elseif ($o['stage'] !== 'confirm') {
        echo '<p><b>' . ($o['stage'] === 'pay' ? 'The client approved the quotation.' : 'Ordered.') . '</b> ' . ($o['stage'] === 'pay' ? 'The advance is due; production starts when it is recorded.' : 'It is in production and delivery.') . '</p>' . $open . 'Open the order</a>';
    } elseif (in_array($o['qf_state'], array('', 'review', 'revise'), true)) {
        if ($o['total'] <= 0) {
            echo '<p><b>Next: prepare the quote.</b> Boxkart estimates the boxes from the ' . ($sel['k'] === 'm2d' ? 'site measurement' : ($sel['k'] === 'cutlist' ? 'cutlist' : 'drawings and sizes')) . ' at the client\'s specification. You check it before it goes out.</p>'
                . '<a class="btn" href="order_quote.php?id=' . (int) $o['id'] . '">Prepare the quote with Box Units</a> <a class="btn ghost" href="order_form.php?id=' . (int) $o['id'] . '">Type the lines</a>';
        } else {
            echo '<p><b>Next: ' . ($o['qf_state'] === 'revise' ? 'revise the quote as the client asked, then send the estimation again.' : ($unchecked ? 'check the prices, then send the estimation.' : 'send the estimation.')) . '</b> The quote is ' . money($o['total']) . ' with GST.</p>'
                . $open . ($unchecked ? 'Check the prices' : 'Send the estimation') . '</a> <a class="btn ghost" href="order_quote.php?id=' . (int) $o['id'] . '">Revise the quote</a>';
        }
    } elseif ($o['qf_state'] === 'estimate') {
        echo '<p><b>Estimation ' . e($o['est_no']) . ' is with the client.</b> It is valid until ' . e($o['est_valid'] ? d($o['est_valid']) : '—') . '. The client accepts it or asks for a revision.</p>' . $open . 'Open the order</a>';
    } elseif ($o['qf_state'] === 'accepted') {
        echo '<p><b>Next: send the quotation.</b> The client accepted the estimation.</p>' . $open . 'Send the quotation</a>';
    } else {
        echo '<p><b>Quotation ' . e($o['qt_no']) . ' is with the client.</b> It is valid until ' . e($o['qt_valid'] ? d($o['qt_valid']) : '—') . '. The client approves it to confirm the order.</p>' . $open . 'Open the order</a>';
    } ?>
    </div>
    <div class="aq-kv">
      <div><small>Client</small><b><?= e($r['company']) ?></b></div>
      <div><small>Specification</small><b><?= e($o['spec_name'] !== '' && $o['spec_name'] !== null ? $o['spec_name'] : '—') ?></b></div>
      <div><small>Site</small><b><?= e(trim((string) $o['site_address']) !== '' ? $o['site_address'] : (isset($eng['site']) && $eng['site'] !== '' ? $eng['site'] : '—')) ?><?= $o['site_pincode'] !== '' && $o['site_pincode'] !== null ? ' · ' . e($o['site_pincode']) : '' ?></b></div>
<?php if ($o['contact_name'] !== '' && $o['contact_name'] !== null) { ?><div><small>Site contact</small><b><?= e($o['contact_name']) ?><?= $o['contact_phone'] !== '' ? ' · ' . e($o['contact_phone']) : '' ?></b></div><?php } ?>
<?php if ($sel['k'] === 'm2d' && $o['visit_at']) { ?><div><small>Visit</small><b><?= e(date('d-m-Y · g:i a', strtotime($o['visit_at']))) ?><?= $o['visit_fee_paid_at'] ? ' · fee paid' : '' ?></b></div><?php } ?>
<?php if ($o['need_by']) { ?><div><small>Needed by</small><b><?= e(d($o['need_by'])) ?></b></div><?php } ?>
<?php if (isset($eng['budget']) && $eng['budget'] !== '') { ?><div><small>Budget</small><b><?= e(is_scalar($eng['budget']) ? $eng['budget'] : '') ?></b></div><?php } ?>
    </div>
    <div class="aq-sec"><h4>What the client asked for</h4>
<?php
    $asked = array();
    $types = array('kitchen' => 'Kitchen', 'wardrobe' => 'Wardrobe', 'tv' => 'TV unit', 'crockery' => 'Crockery unit', 'pooja' => 'Pooja unit', 'shoe' => 'Shoe rack', 'other' => 'Other');
    $lay = array('I' => 'straight', 'L' => 'L-shape', 'U' => 'U-shape', 'P' => 'parallel');
    foreach (isset($eng['areas']) && is_array($eng['areas']) ? $eng['areas'] : array() as $z) {
        if (is_array($z)) {
            $t = isset($z['type'], $types[$z['type']]) ? $types[$z['type']] : 'Area';
            $asked[] = $t . (isset($z['type'], $z['layout'], $lay[$z['layout']]) && $z['type'] === 'kitchen' ? ', ' . $lay[$z['layout']] : '') . (!empty($z['a']) ? ' · wall A ' . (int) $z['a'] . ' mm' : '') . (!empty($z['b']) ? ' · wall B ' . (int) $z['b'] . ' mm' : '')
                . (!empty($z['h']) ? ' · ceiling ' . (int) $z['h'] . ' mm' : '') . (!empty($z['n']) && (int) $z['n'] > 1 ? ' × ' . (int) $z['n'] : '') . (!empty($z['note']) ? ' · ' . mb_substr((string) $z['note'], 0, 160) : '');
        }
    }
    foreach (!$asked && isset($eng['roomList']) && is_array($eng['roomList']) ? $eng['roomList'] : array() as $z) {
        if (is_array($z) && isset($z['name'])) {
            $asked[] = $z['name'] . ' × ' . (isset($z['n']) ? (int) $z['n'] : 1);
        }
    }
    if (isset($eng['cut']['parts']) && is_array($eng['cut']['parts'])) {
        $asked[] = 'Cutlist: ' . count($eng['cut']['parts']) . ' panel lines' . (isset($eng['cut']['mats']) && is_array($eng['cut']['mats']) ? ', ' . count($eng['cut']['mats']) . ' boards' : '');
    }
    if ($asked) {
        echo '<ul>';
        foreach ($asked as $t) {
            echo '<li>' . e($t) . '</li>';
        }
        echo '</ul>';
    } elseif (!(int) $r['n_lines']) {
        echo '<p class="note" style="margin:0">No areas yet.</p>';
    }
    if (trim((string) $o['note']) !== '') {
        echo '<p class="note" style="max-width:none;margin:6px 0 0">Notes: “' . e($o['note']) . '”</p>';
    }
    $files = rows('SELECT name FROM order_files WHERE order_id = ? ORDER BY id', array($o['id']));
    if ($files) {
        echo '<p class="note" style="max-width:none;margin:6px 0 0">Files: ' . e(implode(', ', array_map(function ($x) {
            return $x['name'];
        }, $files))) . ' · <a href="order_view.php?id=' . (int) $o['id'] . '">open them on the order</a></p>';
    } ?>
    </div>
<?php
    $L = rows('SELECT description, qty, rate, amount FROM order_lines WHERE order_id = ? ORDER BY sort_order, id LIMIT 60', array($o['id']));
    if ($L) {
        echo '<div class="aq-sec"><h4>' . ($o['qt_no'] ? 'Quotation ' . e($o['qt_no']) : ($o['est_no'] ? 'Estimation ' . e($o['est_no']) . ' · revision ' . (int) $o['est_rev'] : 'The quote so far')) . '</h4>';
        $out = array();
        foreach ($L as $l) {
            $out[] = array(e(mb_substr($l['description'], 0, 120)), rtrim(rtrim((string) $l['qty'], '0'), '.'), money($l['rate']), money($l['amount']));
        }
        echo tbl(array(array('t' => 'Line', 'w' => 1), array('t' => 'Qty', 'n' => 1), array('t' => 'Unit', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out) . '<p class="note" style="max-width:none">' . count($L) . ' line' . (count($L) === 1 ? '' : 's') . ' · before GST ' . money($o['sub_total'])
            . ' · delivery ' . money($o['delivery_amount']) . ' · GST ' . money($o['gst_amount']) . ' · <b>Total ' . money($o['total']) . '</b></p></div>';
    }
    echo '<p style="margin:14px 0 0"><a class="mini" href="messages.php">Message the client about this request</a></p>';
    $H = rows('SELECT note, by_name, logged_at FROM order_logs WHERE order_id = ? ORDER BY id DESC LIMIT 40', array($o['id']));
    echo '<details style="margin-top:12px"><summary>History · ' . count($H) . ' ' . (count($H) === 1 ? 'entry' : 'entries') . '</summary><ol class="aq-hl">';
    foreach ($H as $h) {
        echo '<li><span>' . e($h['note']) . '</span><small>' . e($h['by_name']) . ' · ' . e(date('d M, g:i a', strtotime($h['logged_at']))) . '</small></li>';
    }
    echo '</ol></details>';
} ?>
  </div>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
