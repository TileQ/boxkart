<?php
/** Boxkart · Site work: receive each load at the site, report short or damaged pieces, and mark boxes fixed */
require __DIR__ . '/includes/init.php';

$list = prod_orders("AND o.stage IN ('transit', 'done') AND (o.stage = 'transit' OR o.delivered_at >= DATE_SUB(NOW(), INTERVAL 60 DAY))");
$oid = (int) get('order');
$cur = null;
foreach ($list as $o) {
    if ((int) $o['id'] === $oid) {
        $cur = $o;
    }
}
$page = array('title' => 'Site work', 'crumb' => 'Production and delivery', 'active' => 'fit');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Site work', 'Receive each load at the site, report short or damaged pieces, and mark boxes fixed. When every piece is received the order is delivered.', search_box()) ?>
<?php
$out = array();
$hrefs = array();
foreach ($list as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . e($o['title']) . '</span>', e($o['company']) . '<span class="sub">' . e($o['site_address']) . '</span>', order_pill($o['stage']), $o['n_received'] . ' / ' . $o['n_pieces'], $o['n_fixed'] . ' / ' . $o['n_pieces'],
        $o['problems'] ? pill($o['problems'] . ' open', 'red') : '—');
    $hrefs[] = 'site_work.php?order=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Site'), array('t' => 'Stage'), array('t' => 'Received'), array('t' => 'Fixed'), array('t' => 'Problems')), $out, $hrefs, 'No load is on the road or at a site.');
if ($cur):
    $pieces = rows('SELECT p.*, l.load_no, l.vehicle_no FROM order_pieces p JOIN order_loads l ON l.id = p.load_id WHERE p.order_id = ? ORDER BY l.id, p.package_no, p.id', array($cur['id'])); ?>
  <?= sec($cur['order_no'] . ' · ' . mb_strtoupper($cur['company'])) ?>
<?php if (lab_ready()) { echo lab_card('user', $USER['id'], 'order', $cur['id'], $cur['order_no'], 'site_att_action.php', 'site_work.php?order=' . (int) $cur['id']); $__lab = lab_job('order', $cur['id']); if ($__lab['n'] && is_office()) { echo '<p class="sub" style="margin:8px 0 0">Site labour on ' . e($cur['order_no']) . ': ' . e(att_hm($__lab['h'])) . ($__lab['cost'] ? ' · ' . money($__lab['cost']) : ' · set hourly rates under People › Site labour') . ($__lab['cost'] && $__lab['unrated'] ? ' (some people have no rate yet)' : '') . '</p>'; } } ?>
  <form method="post" action="site_action.php" id="site"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $cur['id'] ?>">
<?php
    $out = array();
    foreach ($pieces as $p) {
        $s = $p['site_status'];
        $out[] = array('<input type="checkbox" name="pid[]" value="' . (int) $p['id'] . '">', '<b style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px">' . e($p['code']) . '</b>', e($p['description']), e($p['load_no']) . '<span class="sub">' . e($p['vehicle_no']) . '</span>', e($p['package_no'] !== '' ? $p['package_no'] : '—'),
            $s === '' ? pill('On the road', 'blue') : pill($s === 'ok' ? 'Received' : ucfirst($s), $s === 'ok' ? 'green' : 'red'), $p['fixed_at'] ? pill('Fixed', 'green') . '<span class="sub">' . d($p['fixed_at']) . '</span>' : '—');
    }
    echo tbl(array(array('t' => '<input type="checkbox" id="sall" aria-label="All">', 'raw' => 1), array('t' => 'Label'), array('t' => 'Piece'), array('t' => 'Load'), array('t' => 'Package'), array('t' => 'At the site'), array('t' => 'Fixed')), $out, null, 'No piece of this order has been sent yet.'); ?>
    <div class="box" style="margin-top:14px"><div class="tools" style="align-items:flex-end">
      <button class="btn" type="submit" name="do" value="ok">Received in good condition</button>
      <button class="btn ghost" type="submit" name="do" value="fixed">Mark fixed</button>
      <div class="f" style="width:170px"><label>Report</label><select name="kind"><option value="short">Short (not in the load)</option><option value="damaged">Damaged</option></select></div>
      <div class="f" style="flex:1;min-width:200px"><label>What is wrong</label><input name="note" maxlength="300"></div>
      <button class="btn ghost" type="submit" name="do" value="report">Report the ticked pieces</button>
    </div><p class="note" style="margin-top:8px">Tick the pieces first. A reported piece stays open until the factory sends a replacement and it is received.</p></div>
  </form>
  <script>var a = document.getElementById('sall'); if (a) a.addEventListener('change', function () { document.querySelectorAll('#site [name="pid[]"]').forEach(function (c) { c.checked = a.checked; }); });</script>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
