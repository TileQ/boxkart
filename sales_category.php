<?php
/** Boxkart · Sales Management · 05 Category breakdown: big, medium and small projects of the month */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$S = sales_month($ym);
$b = $S['bands'];
$page = array('title' => 'Category breakdown', 'crumb' => 'Sales Management', 'active' => 's_cat');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Category breakdown', 'Counts and closed value by project size for ' . $S['label'] . '.', sales_month_picker('sales_category.php', $y, $m)) ?>
  <div class="callout">Bands are set in <a href="sales_bands.php" style="font-weight:700;text-decoration:underline">Category bands</a>, not hard-coded. Currently big is <?= money($b['big']['min']) ?> and up, medium runs <?= money($b['medium']['min']) ?> to under <?= money($b['big']['min']) ?>,
    small is under <?= money($b['medium']['min']) ?>. Change a threshold there and every count on this page, the plan tables and the targets screen move with it.</div>
  <div class="ownercards">
<?php foreach ($b as $k => $x):
    $c = $S['cats'][$k]; ?>
    <div class="box ownercard"><h3><?= e($x['label']) ?></h3><div class="muted" style="font-size:12px"><?= e($x['range']) ?></div>
      <div class="big" style="margin-top:6px"><?= money_short($c['value']) ?></div><div class="muted" style="font-size:12.5px"><?= sales_pct($c['value'], $S['achieved']) ?>% of closed value</div>
      <div class="nums"><div><i>LEADS</i><b><?= $c['leads'] ?></b></div><div><i>QUOTES</i><b><?= $c['quotes'] ?></b></div><div><i>MEETS</i><b><?= $c['meets'] ?></b></div><div><i>VISITS</i><b><?= $c['visits'] ?></b></div><div><i>CLOSED</i><b><?= $c['closes'] ?></b></div></div>
    </div>
<?php endforeach; ?>
  </div>
  <?= sec('CATEGORY BREAKDOWN') ?>
  <?= sales_category_table($S) ?>
  <?= sec('RECORDS BEHIND THESE NUMBERS — ' . mb_strtoupper($S['label'])) ?>
<?php
$out = array();
$hr = array();
foreach ($S['touched'] as $r) {
    $out[] = array(e($r['client']), e($r['owner'] ? $r['owner'] : '—'), pill($b[$r['band']]['short'], $b[$r['band']]['col']), e(sales_record_status($r)), d($r['lead_date']), d($r['quote_date']), d($r['visit_date']), d($r['close_date']),
        $r['value'] > 0 ? money_short($r['value']) : '—');
    $hr[] = 'sales_record_form.php?id=' . (int) $r['id'];
}
echo tbl(array(array('t' => 'Client'), array('t' => 'Owner'), array('t' => 'Category'), array('t' => 'Status'), array('t' => 'Lead'), array('t' => 'Quotation'), array('t' => 'Factory visit'), array('t' => 'Closed'), array('t' => 'Value', 'n' => 1)),
    $out, $hr, 'No sales record has a step in this month.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
