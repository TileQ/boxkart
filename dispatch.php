<?php
/** Boxkart · Dispatch: load packed orders, send part loads, and see every load that left */
require __DIR__ . '/includes/init.php';

$ready = prod_orders("AND o.stage = 'dispatch'");
$oid = (int) get('order');
$cur = null;
foreach ($ready as $o) {
    if ((int) $o['id'] === $oid) {
        $cur = $o;
    }
}
$loads = rows('SELECT l.*, o.order_no, c.company, (SELECT COUNT(*) FROM order_pieces p WHERE p.load_id = l.id) AS n FROM order_loads l JOIN orders o ON o.id = l.order_id JOIN jw_clients c ON c.id = o.client_id ORDER BY l.id DESC LIMIT 60');
$page = array('title' => 'Dispatch', 'crumb' => 'Production and delivery', 'active' => 'dispatch');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Dispatch', 'Load packed boxes once the balance is in, record the vehicle, send part loads, and print the delivery note.', search_box()) ?>
  <?= stats(array(array('Ready to dispatch', count($ready)), array('On the road', (int) val("SELECT COUNT(*) FROM order_loads WHERE received_at IS NULL")), array('Loads this month', (int) val('SELECT COUNT(*) FROM order_loads WHERE dispatched_at >= ?', array(date('Y-m-01')))))) ?>
  <?= sec('READY TO DISPATCH') ?>
<?php
$out = array();
$hrefs = array();
foreach ($ready as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . e($o['title']) . '</span>', e($o['company']) . '<span class="sub">' . e($o['site_address']) . '</span>', ($o['n_pieces'] - $o['n_loaded']) . ' of ' . $o['n_pieces'] . ' to send',
        $o['balance'] > 0.5 ? pill('Balance ' . money($o['balance']) . ' due', 'red') : pill('Paid', 'green'), $o['need_by'] ? d($o['need_by']) : '—', '<a class="mini go" href="dispatch.php?order=' . (int) $o['id'] . '">Load</a>');
    $hrefs[] = 'dispatch.php?order=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Deliver to'), array('t' => 'Pieces'), array('t' => 'Payment'), array('t' => 'Needed by'), array('t' => '')), $out, $hrefs, 'Nothing is waiting to be loaded.');
if ($cur):
    $pieces = rows('SELECT * FROM order_pieces WHERE order_id = ? AND load_id IS NULL ORDER BY package_no, id', array($cur['id'])); ?>
  <?= sec('LOAD ' . $cur['order_no'] . ' · ' . mb_strtoupper($cur['company'])) ?>
  <form method="post" action="dispatch_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="load"><input type="hidden" name="id" value="<?= (int) $cur['id'] ?>">
<?php
    $out = array();
    foreach ($pieces as $p) {
        $out[] = array('<input type="checkbox" name="pid[]" value="' . (int) $p['id'] . '" checked>', '<b style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px">' . e($p['code']) . '</b>', e($p['description']), e($p['package_no'] !== '' ? $p['package_no'] : '—'));
    }
    echo tbl(array(array('t' => ''), array('t' => 'Label'), array('t' => 'Piece'), array('t' => 'Package')), $out, null, 'Every piece of this order is already loaded.'); ?>
    <div class="box" style="margin-top:14px">
<?php if ($cur['balance'] > 0.5): ?>
      <div class="flash warn">The balance of <?= money($cur['balance']) ?> is not in yet. <?= is_office() ? 'Give a reason to load without it.' : 'Ask the office to confirm the payment, or to approve loading without it.' ?></div>
<?php if (is_office()): ?><div class="f" style="margin-bottom:14px"><label>Reason to dispatch before the balance</label><input name="reason" maxlength="200" required></div><?php endif; ?>
<?php endif; ?>
      <div class="form" style="grid-template-columns:repeat(3,1fr)"><?= f_input('vehicle_no', 'Vehicle no.', '', array('required' => 1, 'maxlength' => 30, 'placeholder' => 'TN 37 AB 1234')) ?><?= f_input('driver', 'Driver and phone', '', array('maxlength' => 80)) ?><?= f_input('note', 'Note', '', array('maxlength' => 200, 'placeholder' => 'Part load, replacement…')) ?></div>
      <div class="tools" style="margin-top:14px"><button class="btn" type="submit"<?= $cur['balance'] > 0.5 && !is_office() ? ' disabled' : '' ?>>Send the ticked pieces</button></div>
    </div>
  </form>
<?php endif; ?>
  <?= sec('LOADS') ?>
<?php
$out = array();
foreach ($loads as $l) {
    $out[] = array('<b>' . e($l['load_no']) . '</b><span class="sub">' . d($l['dispatched_at']) . '</span>', e($l['order_no']) . '<span class="sub">' . e($l['company']) . '</span>', e($l['vehicle_no']) . ($l['driver'] !== '' ? '<span class="sub">' . e($l['driver']) . '</span>' : ''), (int) $l['n'],
        $l['received_at'] ? pill('Received', 'green') . '<span class="sub">' . d($l['received_at']) . ' · ' . e($l['received_by']) . '</span>' : pill('On the road', 'blue'), '<a class="mini" href="dispatch_note.php?id=' . (int) $l['id'] . '">Delivery note</a>');
}
echo tbl(array(array('t' => 'Load'), array('t' => 'Order'), array('t' => 'Vehicle'), array('t' => 'Pieces', 'n' => 1), array('t' => 'Status'), array('t' => '')), $out, null, 'No load has left yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
