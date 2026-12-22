<?php
/** Boxkart · Production update: the orders in the factory, how far each has got, and a scan box */
require __DIR__ . '/includes/init.php';

$tab = in_array(get('tab'), array('prod', 'packed', 'all'), true) ? get('tab') : 'prod';
$where = $tab === 'prod' ? "AND o.stage = 'prod'" : ($tab === 'packed' ? "AND o.stage IN ('signoff', 'dispatch', 'transit')" : "AND o.stage IN ('prod', 'signoff', 'dispatch', 'transit', 'done')");
$list = prod_orders($where);
$n = array('prod' => (int) val("SELECT COUNT(*) FROM orders WHERE stage = 'prod'"), 'packed' => (int) val("SELECT COUNT(*) FROM orders WHERE stage IN ('signoff', 'dispatch', 'transit')"));
$st = prod_stations();
$at = pairs("SELECT p.station, COUNT(*) FROM order_pieces p JOIN orders o ON o.id = p.order_id WHERE o.stage = 'prod' GROUP BY p.station");
$page = array('title' => 'Production update', 'crumb' => 'Production and delivery', 'active' => 'prod');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Production Update', 'Each piece moves from Cutting to Packed. Scan or type a label to move that piece one station on, or open an order to move many at once.', search_box()) ?>
  <div class="stats">
<?php foreach ($st as $k => $name): ?>
    <div class="stat"><i><?= e($name) ?></i><b><?= isset($at[$k]) ? (int) $at[$k] : 0 ?></b></div>
<?php endforeach; ?>
  </div>
  <form method="post" action="prod_action.php" class="box" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="do" value="scan">
    <h3>Scan station</h3>
    <div class="tools" style="align-items:flex-end"><div class="f" style="flex:1;max-width:420px"><label>Scan or type the label</label><input name="code" autofocus autocomplete="off" placeholder="ORD-2611001-01" required></div>
      <button class="btn" type="submit">Move one station on</button></div>
  </form>
  <?= tabs('prod_update.php', array('prod' => array('In production', $n['prod']), 'packed' => array('Packed', $n['packed']), 'all' => 'All'), $tab) ?>
<?php
$out = array();
$hrefs = array();
foreach ($list as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . e($o['title']) . '</span>', e($o['company']), order_pill($o['stage']) . ($o['priority'] !== 'Normal' ? ' ' . pill($o['priority'], $o['priority'] === 'Urgent' ? 'red' : 'amber') : ''),
        $o['need_by'] ? '<span' . ($o['late'] ? ' style="color:#ab322d;font-weight:650"' : '') . '>' . d($o['need_by']) . '</span>' : '—', $o['n_packed'] . ' / ' . $o['n_pieces'], prod_bar($o['progress']), $o['problems'] ? pill($o['problems'] . ' open', 'red') : '—');
    $hrefs[] = 'prod_order.php?id=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Stage'), array('t' => 'Needed by'), array('t' => 'Packed'), array('t' => 'Progress'), array('t' => 'Problems')), $out, $hrefs, 'No order here. Orders arrive when the office sends them to production.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
