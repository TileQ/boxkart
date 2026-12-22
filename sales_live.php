<?php
/** Boxkart · Sales Management · Live from Boxkart: what the software itself recorded in the month, against the sales master */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$L = sales_live($ym);
$M = sales_master($ym);
$names = sales_month_names();
$label = $names[$m] . ' ' . $y;
$closed = $L['won'] + $L['lost'];
$stages = order_stages();
$now = pairs("SELECT stage, COUNT(*) FROM orders WHERE stage NOT IN ('done', 'cancelled') GROUP BY stage");
$st = prod_stations();
$floor = pairs("SELECT p.station, COUNT(*) FROM order_pieces p JOIN orders o ON o.id = p.order_id WHERE o.stage = 'prod' GROUP BY p.station");
$trend = array();
for ($i = 5; $i >= 0; $i--) {
    $t = date('Y-m', strtotime($ym . '-01 -' . $i . ' month'));
    $trend[$t] = sales_live($t);
}
$page = array('title' => 'Live from Boxkart', 'crumb' => 'Sales Management', 'active' => 's_live');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Live from Boxkart', 'Figures the software recorded itself in ' . $label . ': leads, orders, money and production. Nothing here is typed in Sales records.', sales_month_picker('sales_live.php', $y, $m)) ?>
  <?= stats(array(array('Order value booked', money_short($L['booked'])), array('Money received', money_short($L['received'])), array('New leads', $L['leads']), array('Leads won', $L['won']),
      array('Win rate', $closed ? sales_pct($L['won'], $closed) . '%' : '—'), array('Orders dispatched', $L['dispatched']))) ?>
  <?= sec('AGAINST THE SALES MASTER OF ' . strtoupper($label)) ?>
<?php if (!$M): ?><div class="empty">No sales master for <?= e($label) ?> yet. <a href="sales_master_form.php?<?= sales_qs($y, $m) ?>">Create it</a> to compare these figures with a target.</div>
<?php else:
    $out = array();
    foreach (array(array('Billing: order value booked', (float) $M['target'], $L['booked'], 1), array('Money received', (float) $M['target'], $L['received'], 1), array('Leads', (int) $M['leads'], $L['leads'], 0), array('Quotes: orders sent for approval', (int) $M['quotes'], $L['orders_in'], 0)) as $r) {
        $p = sales_pct($r[2], $r[1]);
        $s = sales_status($p);
        $out[] = array('<b>' . e($r[0]) . '</b>', $r[3] ? e(money($r[1])) : (int) $r[1], $r[3] ? e(money($r[2])) : (int) $r[2], $r[3] ? e(money($r[2] - $r[1])) : (int) ($r[2] - $r[1]), sales_meter($p, $s), pill($s, $s === 'Met' || $s === 'On track' ? 'green' : ($s === 'Behind' ? 'amber' : 'red')));
    }
    echo tbl(array(array('t' => 'Measure'), array('t' => 'Target', 'n' => 1), array('t' => 'Actual from Boxkart', 'n' => 1), array('t' => 'Gap', 'n' => 1), array('t' => 'Achievement'), array('t' => 'Status')), $out);
endif; ?>
  <?= sec('LEADS AND ORDERS IN ' . strtoupper($label)) ?>
  <div class="box"><?= kv(array(array('New leads', $L['leads'] . ' · ' . $L['won'] . ' won · ' . $L['lost'] . ' lost'), array('Login requests from the website', $L['requests']), array('Job Work quotations', e(money($L['jw_quotes']))),
      array('Orders received', $L['orders_in']), array('Orders approved', $L['booked_n'] . ' · ' . e(money($L['booked']))), array('Sent to production', $L['to_prod']), array('Finished in the factory', $L['ready'] . ' orders · ' . $L['packed'] . ' pieces packed'),
      array('Dispatched', $L['dispatched']), array('Delivered', $L['delivered']))) ?></div>
  <?= sec('RIGHT NOW') ?>
  <div class="form" style="grid-template-columns:1fr 1fr;align-items:start">
    <div class="box"><h3 style="margin-top:0">Open orders by stage</h3><?php $rw = array();
foreach ($stages as $sk => $sv) {
    if (isset($now[$sk])) {
        $rw[] = array(e(is_array($sv) ? $sv[0] : $sv), (int) $now[$sk]);
    }
}
echo tbl(array(array('t' => 'Stage'), array('t' => 'Orders', 'n' => 1)), $rw, null, 'No open order.'); ?></div>
    <div class="box"><h3 style="margin-top:0">Pieces on the factory floor</h3><?php $rw = array();
foreach ($st as $sk => $sv) {
    if (isset($floor[$sk])) {
        $rw[] = array(e($sv), (int) $floor[$sk]);
    }
}
echo tbl(array(array('t' => 'Station'), array('t' => 'Pieces', 'n' => 1)), $rw, null, 'Nothing is in production.'); ?></div>
  </div>
  <?= sec('LAST SIX MONTHS') ?>
<?php $out = array();
foreach ($trend as $t => $v) {
    $c = $v['won'] + $v['lost'];
    $out[] = array('<b>' . e($names[(int) substr($t, 5)] . ' ' . substr($t, 0, 4)) . '</b>', (int) $v['leads'], (int) $v['won'], $c ? sales_pct($v['won'], $c) . '%' : '—', (int) $v['booked_n'], e(money($v['booked'])), e(money($v['received'])), (int) $v['dispatched']);
}
echo tbl(array(array('t' => 'Month'), array('t' => 'Leads', 'n' => 1), array('t' => 'Won', 'n' => 1), array('t' => 'Win rate', 'n' => 1), array('t' => 'Orders approved', 'n' => 1), array('t' => 'Order value', 'n' => 1), array('t' => 'Money received', 'n' => 1), array('t' => 'Dispatched', 'n' => 1)), $out); ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
