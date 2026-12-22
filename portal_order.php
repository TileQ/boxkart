<?php
/** Boxkart · client portal · one of my orders: stage, what was ordered, payments, loads, files and invoices */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$r = prod_orders('AND o.id = ? AND o.client_id = ?', array((int) get('id'), $C['id']));
if (!$r) {
    flash('err', 'That order was not found.');
    redirect('portal_orders.php');
}
$o = $r[0];
$id = (int) $o['id'];
$st = order_stages();
$chn = order_channels();
$lines = rows('SELECT * FROM order_lines WHERE order_id = ? ORDER BY sort_order, id', array($id));
$pays = rows("SELECT * FROM order_payments WHERE order_id = ? AND status <> 'Rejected' ORDER BY id DESC", array($id));
$loads = rows('SELECT l.*, (SELECT COUNT(*) FROM order_pieces p WHERE p.load_id = l.id) AS n FROM order_loads l WHERE l.order_id = ? ORDER BY l.id', array($id));
$files = rows('SELECT * FROM order_files WHERE order_id = ? ORDER BY id', array($id));
$inv = see('invoices') ? rows("SELECT id, doc_no, doc_date FROM com_docs WHERE kind = 'i' AND client_id = ? AND project_ref = ? AND status NOT IN ('draft', 'cancelled') ORDER BY id", array($C['id'], $o['order_no'])) : array();
$seq = array_keys($st);
$pos = array_search($o['stage'], $seq);
portal_head($o['order_no'], 'portal_orders.php');
?>
<p class="note"><a href="portal_orders.php" style="color:var(--green-dark);font-weight:650">← My orders</a></p>
<h2><?= e($o['order_no']) ?><?= $o['title'] !== '' ? ' · ' . e($o['title']) : '' ?></h2><p class="lead"><?= e($chn[$o['channel']]) ?> · sent <?= d($o['order_date']) ?><?= $o['need_by'] ? ' · needed by ' . d($o['need_by']) : '' ?></p>
<div class="steps" style="margin-top:14px">
<?php foreach ($st as $k => $s):
    if ($k === 'cancelled') {
        continue;
    } ?><span class="stp <?= $o['stage'] === 'cancelled' ? '' : (array_search($k, $seq) < $pos ? 'done' : ($k === $o['stage'] ? 'now' : '')) ?>"><?= e($k === 'confirm' ? 'With Boxkart' : $s[0]) ?></span>
<?php endforeach;
if ($o['stage'] === 'cancelled'): ?><span class="stp lost">Cancelled</span><?php endif; ?></div>
<?php
$msg = array('confirm' => $o['total'] > 0 ? 'Boxkart is checking your order.' : 'Boxkart is studying your requirement and will put the price here.', 'pay' => 'Approved. Please pay the advance of ' . money($o['advance']) . ' so that production can start.',
    'design' => 'Payment received. Boxkart is checking every detail before production starts.', 'signoff' => 'Made and packed. The factory supervisor is doing the final check.',
    'prod' => 'Your order is being made.' . (see('progress') && $o['n_pieces'] ? ' ' . $o['n_packed'] . ' of ' . $o['n_pieces'] . ' pieces are packed (' . $o['progress'] . '%).' : ''), 'dispatch' => 'Made and packed.' . ($o['balance'] > 0.5 ? ' Please pay the balance of ' . money($o['balance']) . ' before dispatch.' : ' It will be loaded soon.'),
    'transit' => 'On the way to your site.', 'done' => 'Delivered. Thank you.', 'cancelled' => 'Cancelled: ' . $o['cancel_reason']);
?>
<?php if ($o['stage'] === 'confirm' && $o['qf_state'] !== ''):
    $__m = array('review' => 'With Boxkart for review. The estimation comes next.', 'revise' => 'Boxkart is revising the estimation as you asked.', 'accepted' => 'You accepted the estimation. Boxkart is preparing the quotation.',
        'estimate' => 'Estimation ' . $o['est_no'] . ' is ready: ' . money($o['est_amount']) . ', valid until ' . d($o['est_valid']) . '. Accept it or ask for a revision.',
        'quoted' => 'Quotation ' . $o['qt_no'] . ': ' . money($o['total']) . ', valid until ' . d($o['qt_valid']) . '. Approve it to confirm the order; the ' . qty($o['advance_pct']) . '% advance of ' . money(round($o['total'] * $o['advance_pct'] / 100, 2)) . ' then becomes due.'); ?>
<div class="callout" style="border-style:solid;font-size:15px"><b><?= e(isset($__m[$o['qf_state']]) ? $__m[$o['qf_state']] : $msg[$o['stage']]) ?></b>
<?php if ($o['qf_state'] === 'estimate'): ?>
  <div class="tools" style="margin-top:12px"><?= post_button('portal_action.php', array('do' => 'est_accept', 'id' => $id), 'Accept the estimation', 'btn') ?></div>
  <form method="post" action="portal_action.php" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="do" value="est_revise"><input type="hidden" name="id" value="<?= $id ?>">
    <label class="fld" style="display:block"><span>Or ask for a revision: say what should change</span><textarea name="message" rows="2" maxlength="1000" minlength="5" required style="width:100%"></textarea></label>
    <button class="btn ghost" type="submit" style="margin-top:8px">Ask for a revision</button></form>
<?php elseif ($o['qf_state'] === 'quoted'): ?>
  <div class="tools" style="margin-top:12px"><?= post_button('portal_action.php', array('do' => 'qt_approve', 'id' => $id), 'Approve the quotation', 'btn') ?></div>
  <p class="note" style="max-width:none;margin-top:8px">Approving the quotation confirms the order and signs off its sizes and specification.</p>
<?php endif; ?></div>
<?php foreach (rows('SELECT * FROM order_revisions WHERE order_id = ? ORDER BY id DESC', array($id)) as $__r): ?><p class="note" style="max-width:none">Revision <?= (int) $__r['rev_no'] ?> you asked on <?= d($__r['created_at']) ?>: <?= e($__r['message']) ?></p><?php endforeach; ?>
<?php else: ?>
<div class="callout" style="border-style:solid;font-size:15px"><b><?= e($msg[$o['stage']]) ?></b></div>
<?php endif; ?>
<?= stats(array(array('Order total', $o['total'] > 0 ? money($o['total']) : 'To be quoted'), array('Paid', money($o['paid'])), array('Being checked', money($o['checking'])), array('To pay now', money($o['due'])))) ?>
<div class="sec">WHAT IS ORDERED</div>
<?php
$out = array();
foreach ($lines as $l) {
    $out[] = array(e($l['description']), qty($l['qty']) . ' ' . e($l['unit']), money($l['rate']), $l['disc_pct'] > 0 ? qty($l['disc_pct']) . '%' : '—', '<b>' . money($l['amount']) . '</b>');
}
if ($lines) {
    $out[] = array('<b>Sub-total</b>', '', '', '', '<b>' . money($o['sub_total']) . '</b>');
    if ($o['delivery_amount'] > 0) {
        $out[] = array('Delivery' . ($o['delivery_note'] !== '' ? ' · ' . e($o['delivery_note']) : ''), '', '', '', money($o['delivery_amount']));
    }
    if ($o['gst_intra']) {
        $out[] = array('CGST ' . qty($o['gst_pct'] / 2) . '%', '', '', '', money($o['cgst']));
        $out[] = array('SGST ' . qty($o['gst_pct'] / 2) . '%', '', '', '', money($o['sgst']));
    } else {
        $out[] = array(($o['qf_state'] !== '' ? 'IGST ' : 'GST ') . qty($o['gst_pct']) . '%', '', '', '', money($o['gst_amount']));
    }
    $out[] = array('<b>Total</b>', '', '', '', '<b>' . money($o['total']) . '</b>');
}
echo tbl(array(array('t' => 'Description'), array('t' => 'Qty'), array('t' => 'Rate', 'n' => 1), array('t' => 'Disc'), array('t' => 'Amount', 'n' => 1)), $out, null, $o['note'] !== '' ? 'Your requirement: ' . $o['note'] : 'Boxkart will add the items.');
if ($o['note'] !== '' && $lines): ?><p class="note" style="max-width:none">Note: <?= e($o['note']) ?></p><?php endif;
if ($__sp = spec_rows($o['spec_json'])): ?><div class="sec">MATERIAL SPECIFICATION</div><div class="box"><?= kv($__sp) ?></div><?php endif;
if ($files): ?>
<div class="sec">FILES YOU SENT</div>
<div class="tools"><?php foreach ($files as $f): ?><a class="mini" href="portal_file.php?id=<?= (int) $f['id'] ?>"><?= e($f['name']) ?> · <?= (int) $f['size_kb'] ?> KB</a><?php endforeach; ?></div>
<?php endif; ?>
<div class="sec">PAYMENTS</div>
<?php if (in_array($o['stage'], array('pay', 'design', 'prod', 'signoff', 'dispatch', 'transit', 'done'), true) && $o['balance'] > 0.5): ?>
<form method="post" action="portal_action.php" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="paid"><input type="hidden" name="id" value="<?= $id ?>">
  <h3>Tell Boxkart you have paid</h3>
<?php if (setting('company_bank')): ?><p class="note" style="margin:0 0 12px;max-width:none">Pay to: <?= e(setting('company_bank')) ?><?= setting('company_ifsc') ? ' · IFSC ' . e(setting('company_ifsc')) : '' ?><?= setting('company_upi') ? ' · UPI ' . e(setting('company_upi')) : '' ?></p><?php endif; ?>
  <div class="form" style="grid-template-columns:repeat(4,1fr) auto;align-items:end"><?= f_input('amount', 'Amount ₹', $o['due'] > 0 ? (float) $o['due'] : '', array('type' => 'number', 'min' => 1, 'step' => 'any', 'required' => 1)) ?><?= f_select('mode', 'Paid by', array('Bank transfer', 'UPI', 'Cheque'), 'Bank transfer') ?>
    <?= f_input('ref_no', 'Bank reference / UTR', '', array('required' => 1, 'maxlength' => 60)) ?><?= f_input('pay_date', 'Date', today(), array('type' => 'date', 'required' => 1, 'max' => today())) ?><div class="f"><button class="btn" type="submit">Send</button></div></div></form>
<?php endif;
$out = array();
foreach ($pays as $p) {
    $out[] = array(d($p['pay_date']), $p['kind'] === 'refund' ? 'Refund' : 'Payment', '<b>' . money($p['amount']) . '</b>', e($p['mode']) . ($p['ref_no'] !== '' ? '<span class="sub">' . e($p['ref_no']) . '</span>' : ''), pill($p['status'] === 'Confirmed' ? 'Received' : 'Being checked', $p['status'] === 'Confirmed' ? 'green' : 'amber'));
}
echo tbl(array(array('t' => 'Date'), array('t' => 'Type'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid by'), array('t' => 'Status')), $out, null, 'No payment yet.');
if ($loads): ?>
<div class="sec">DELIVERY</div>
<?php $out = array();
    foreach ($loads as $l) {
        $out[] = array('<b>' . e($l['load_no']) . '</b>', d($l['dispatched_at']), e($l['vehicle_no']) . ($l['driver'] !== '' ? '<span class="sub">' . e($l['driver']) . '</span>' : ''), (int) $l['n'], $l['received_at'] ? pill('Received', 'green') : pill('On the way', 'blue'));
    }
    echo tbl(array(array('t' => 'Load'), array('t' => 'Left on'), array('t' => 'Vehicle'), array('t' => 'Pieces', 'n' => 1), array('t' => 'Status')), $out);
endif;
if ($inv): ?>
<div class="sec">INVOICES</div>
<div class="tools"><?php foreach ($inv as $i): ?><a class="mini go" href="portal_invoice.php?id=<?= (int) $i['id'] ?>">Invoice <?= e($i['doc_no']) ?> · <?= d($i['doc_date']) ?></a><?php endforeach; ?></div>
<?php endif;
portal_foot();
