<?php
/** Boxkart · Orders · Payments: receipts to check with the bank, amounts to collect, and recent receipts */
require __DIR__ . '/includes/init.php';

if (!order_can('pay')) {
    flash('err', 'Payments are checked by accounts and the office.');
    redirect('orders.php');
}

$check = rows("SELECT p.*, o.order_no, c.company FROM order_payments p JOIN orders o ON o.id = p.order_id JOIN jw_clients c ON c.id = o.client_id WHERE p.status = 'To check' ORDER BY p.pay_date, p.id");
$recent = rows("SELECT p.*, o.order_no, c.company FROM order_payments p JOIN orders o ON o.id = p.order_id JOIN jw_clients c ON c.id = o.client_id WHERE p.status <> 'To check' ORDER BY p.id DESC LIMIT 60");
$due = array();
$due_sum = 0;
foreach (orders_list("AND o.stage IN ('pay', 'dispatch', 'transit', 'done')") as $o) {
    if ($o['due'] > 0.5) {
        $due[] = $o;
        $due_sum += $o['due'];
    }
}
$chk = 0;
foreach ($check as $p) {
    $chk += $p['amount'];
}
$month = (float) val("SELECT COALESCE(SUM(CASE WHEN kind = 'refund' THEN -amount ELSE amount END), 0) FROM order_payments WHERE status = 'Confirmed' AND pay_date >= ?", array(date('Y-m-01')));
$page = array('title' => 'Order payments', 'crumb' => 'Orders', 'active' => 'pay');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Payments', 'Receipts wait here until someone checks them with the bank. Amounts due are the advance before production and the balance before dispatch.', search_box()) ?>
  <?= stats(array(array('To check with the bank', money($chk)), array('Receipts to check', count($check)), array('To collect now', money($due_sum)), array('Orders with money due', count($due)), array('Received this month', money($month)))) ?>
  <?= sec('TO CHECK WITH THE BANK') ?>
<?php
$out = array();
foreach ($check as $p) {
    $out[] = array(d($p['pay_date']), '<a href="order_view.php?id=' . (int) $p['order_id'] . '" style="font-weight:650;color:var(--green-dark)">' . e($p['order_no']) . '</a>', e($p['company']), '<b>' . money($p['amount']) . '</b>', e($p['mode']) . ($p['ref_no'] !== '' ? '<span class="sub">' . e($p['ref_no']) . '</span>' : ''),
        post_button('order_action.php', array('do' => 'pay_check', 'pid' => $p['id'], 'ok' => 1, 'back' => 'pay'), 'In the bank', 'mini go') . ' ' . post_button('order_action.php', array('do' => 'pay_check', 'pid' => $p['id'], 'ok' => 0, 'back' => 'pay'), 'Not received', 'mini', 'Mark this payment as not received?'));
}
echo tbl(array(array('t' => 'Date'), array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid by'), array('t' => '')), $out, null, 'Nothing to check.');
echo sec('TO COLLECT NOW');
$out = array();
$hrefs = array();
foreach ($due as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b>', e($o['company']) . '<span class="sub">' . e($o['client_phone']) . '</span>', order_pill($o['stage']), $o['stage'] === 'pay' ? 'Advance before production' : 'Balance', money($o['total']), money($o['paid']), '<b style="color:#ab322d">' . money($o['due']) . '</b>');
    $hrefs[] = 'order_view.php?id=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Stage'), array('t' => 'What is due'), array('t' => 'Total', 'n' => 1), array('t' => 'Received', 'n' => 1), array('t' => 'Due', 'n' => 1)), $out, $hrefs, 'No amount is due.');
echo sec('RECENT RECEIPTS');
$out = array();
foreach ($recent as $p) {
    $out[] = array(d($p['pay_date']), '<a href="order_view.php?id=' . (int) $p['order_id'] . '" style="font-weight:650;color:var(--green-dark)">' . e($p['order_no']) . '</a>', e($p['company']), $p['kind'] === 'refund' ? pill('Refund', 'purple') : 'Receipt', '<b>' . money($p['amount']) . '</b>',
        e($p['mode']), pill($p['status'], $p['status'] === 'Confirmed' ? 'green' : 'red'), e($p['checked_by']));
}
echo tbl(array(array('t' => 'Date'), array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Type'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid by'), array('t' => 'Status'), array('t' => 'Checked by')), $out, null, 'No receipt yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
