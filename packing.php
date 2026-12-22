<?php
/** Boxkart · Packing: pieces that passed the quality check are put in numbered packages */
require __DIR__ . '/includes/init.php';

$last = prod_last();
$orders = prod_orders("AND o.stage = 'prod'");
$oid = (int) get('order');
$cur = null;
foreach ($orders as $o) {
    if ((int) $o['id'] === $oid) {
        $cur = $o;
    }
}
$wait = pairs('SELECT order_id, COUNT(*) FROM order_pieces WHERE station = ? GROUP BY order_id', array($last - 1));
$page = array('title' => 'Packing', 'crumb' => 'Production and delivery', 'active' => 'oppack');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Packing', 'Pieces that passed the quality check wait here. Tick them, give the package number and mark them packed. When every piece of an order is packed it becomes Ready to dispatch.', search_box('Find a project')) ?>
<?php
$out = array();
$hrefs = array();
foreach ($orders as $o) {
    $w = isset($wait[$o['id']]) ? (int) $wait[$o['id']] : 0;
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . e($o['title']) . '</span>', e($o['company']), $o['need_by'] ? d($o['need_by']) : '—', $w ? pill($w . ' to pack', 'amber') : '—', $o['n_packed'] . ' / ' . $o['n_pieces'], prod_bar($o['progress']));
    $hrefs[] = 'packing.php?order=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Needed by'), array('t' => 'Waiting to pack'), array('t' => 'Packed'), array('t' => 'Progress')), $out, $hrefs, 'No order is in production.');
if ($cur):
    $pieces = rows('SELECT * FROM order_pieces WHERE order_id = ? AND station >= ? ORDER BY station, id', array($cur['id'], $last - 1));
    $next = 'P' . ((int) val("SELECT COUNT(DISTINCT package_no) FROM order_pieces WHERE order_id = ? AND package_no <> ''", array($cur['id'])) + 1); ?>
  <?= sec('PACK ' . $cur['order_no'] . ' · ' . mb_strtoupper($cur['company'])) ?>
  <form method="post" action="prod_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="pack"><input type="hidden" name="id" value="<?= (int) $cur['id'] ?>">
<?php
    $out = array();
    foreach ($pieces as $p) {
        $done = $p['station'] >= $last;
        $out[] = array($done ? '' : '<input type="checkbox" name="pid[]" value="' . (int) $p['id'] . '" checked>', '<b style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px">' . e($p['code']) . '</b>', e($p['description']), $done ? pill('Packed', 'green') : pill('Passed QC', 'amber'), e($p['package_no'] !== '' ? $p['package_no'] : '—'));
    }
    echo tbl(array(array('t' => ''), array('t' => 'Label'), array('t' => 'Piece'), array('t' => 'Status'), array('t' => 'Package')), $out, null, 'No piece of this order has passed the quality check yet.'); ?>
    <div class="box" style="margin-top:14px"><div class="tools" style="align-items:flex-end"><div class="f" style="width:200px"><label>Package number</label><input name="package_no" value="<?= e($next) ?>" maxlength="20" required></div>
      <button class="btn" type="submit">Pack the ticked pieces</button><a class="btn ghost" href="labels.php?order=<?= (int) $cur['id'] ?>">Print labels</a></div></div>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
