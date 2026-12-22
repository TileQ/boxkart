<?php
/** Boxkart · Design check: production design checks every paid order and releases it to production, or asks the office */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$list = orders_list("AND o.stage = 'design'");
$cur = null;
foreach ($list as $o) {
    if ((int) $o['id'] === $id) {
        $cur = $o;
    }
}
$can = order_can('design');
$page = array('title' => 'Design check', 'crumb' => 'Production and delivery', 'active' => 'dcheck');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Design check', 'Paid orders wait here. Production design checks sizes, specification, hardware and the cutlist, then releases the order to production, or sends a query back to the office.', search_box()) ?>
<?php
$out = array();
$hrefs = array();
foreach ($list as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . d($o['order_date']) . '</span>', e($o['company']), e($o['title'] !== '' ? $o['title'] : '—'), qty($o['pieces']), $o['need_by'] ? d($o['need_by']) : '—',
        $o['design_query'] !== '' ? pill('Query with the office', 'amber') : pill('To check', 'blue'), '<a class="mini go" href="design_check.php?id=' . (int) $o['id'] . '">Check</a>');
    $hrefs[] = 'design_check.php?id=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Title'), array('t' => 'Pieces', 'n' => 1), array('t' => 'Needed by'), array('t' => 'Status'), array('t' => '')), $out, $hrefs, 'No order is waiting for the design check.');
if ($cur):
    $done = array_filter(explode('|', $cur['design_checks']), 'strlen');
    $lines = rows('SELECT * FROM order_lines WHERE order_id = ? ORDER BY sort_order, id', array($cur['id']));
    $files = rows('SELECT * FROM order_files WHERE order_id = ? ORDER BY id', array($cur['id'])); ?>
  <?= sec($cur['order_no'] . ' · ' . mb_strtoupper($cur['company'])) ?>
  <div class="grid2">
    <div>
<?php $out = array();
    foreach ($lines as $l) {
        $out[] = array(e($l['description']), qty($l['qty']) . ' ' . e($l['unit']));
    }
    echo tbl(array(array('t' => 'What is ordered'), array('t' => 'Qty')), $out);
    if ($cur['note'] !== ''): ?><p class="note" style="max-width:none">Client note: <?= e($cur['note']) ?></p><?php endif;
    if ($files): ?><div class="tools" style="margin-top:10px"><?php foreach ($files as $f): ?><a class="mini" href="order_file.php?id=<?= (int) $f['id'] ?>"><?= e($f['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
      <p class="note">Advance <?= money($cur['advance']) ?> · confirmed <?= money($cur['paid']) ?><?= $cur['paid'] + 0.5 < $cur['advance'] ? ' · the office sent it with the advance short' : '' ?></p>
    </div>
    <div>
<?php if ($cur['design_query'] !== ''): ?><div class="flash warn">Query with the office: <b><?= e($cur['design_query']) ?></b>. The order can be released after the office answers.</div><?php endif; ?>
<?php if ($can): ?>
      <form method="post" action="order_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="release"><input type="hidden" name="id" value="<?= (int) $cur['id'] ?>">
<?php foreach (design_checklist() as $i => $c): ?><label style="display:block;padding:7px 0;font-size:14.5px;border-bottom:1px solid var(--line)"><input type="checkbox" name="chk[]" value="<?= $i ?>"<?= in_array((string) $i, $done, true) ? ' checked' : '' ?>> <?= e($c) ?></label><?php endforeach; ?>
        <div class="tools" style="margin-top:14px"><button class="btn" type="submit">Verified: release to production</button></div></form>
      <form method="post" action="order_action.php" style="margin-top:18px"><?= csrf_field() ?><input type="hidden" name="do" value="query"><input type="hidden" name="id" value="<?= (int) $cur['id'] ?>">
        <div class="f"><label>Or ask the office</label><input name="query" maxlength="300" required placeholder="Height of the tall unit is above the limit: confirm 2,400 mm"></div>
        <div class="tools" style="margin-top:10px"><button class="btn ghost" type="submit">Send the query</button></div></form>
<?php else: ?><p class="note">Only production design releases an order.</p><?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
