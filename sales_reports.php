<?php
/** Boxkart · Sales Management · Reports: month on month, every month that has a sales master */
require __DIR__ . '/includes/init.php';

$months = array();
foreach (rows('SELECT ym FROM sales_masters ORDER BY ym DESC') as $x) {
    $months[] = sales_month($x['ym']);
}
$tt = $ta = 0;
$leads = $quotes = $closes = 0;
$out = array();
$data = array();
foreach ($months as $S) {
    $t = $S['tgt'];
    $tt += $S['target'];
    $ta += $S['achieved'];
    $leads += count($S['leads']);
    $quotes += count($S['quotes']);
    $closes += count($S['closes']);
    $st = sales_status($S['pct']);
    $pair = function ($a, $b) {
        return (int) $a . ' / ' . (int) $b;
    };
    $out[] = array('<a href="sales_dashboard.php?' . sales_qs($S['y'], $S['mi']) . '" style="color:var(--green-dark);font-weight:600">' . e($S['label']) . '</a>', money_short($S['target']), money_short($S['achieved']), sales_meter($S['pct'], $st),
        $pair(count($S['leads']), $t['leads']), $pair(count($S['measures']), $t['measures']), $pair(count($S['designs']), $t['designs']), $pair(count($S['quotes']), $t['quotes']), $pair(count($S['meets']), $t['meetings']),
        $pair(count($S['visits']), $t['visits']), count($S['closes']), pill($st));
    $data[] = array($S['label'], (float) $S['target'], (float) $S['achieved'], $S['pct'] . '%', count($S['leads']), $t['leads'], count($S['measures']), $t['measures'], count($S['designs']), $t['designs'], count($S['quotes']), $t['quotes'],
        count($S['meets']), $t['meetings'], count($S['visits']), $t['visits'], count($S['closes']), $st);
}
if (get('export')) {
    csv_download('sales-month-on-month.csv', array('Month', 'Target', 'Achieved', 'Achievement', 'Leads', 'Lead target', 'Measured', 'Measure target', 'Designs', 'Design target', 'Quotations', 'Quotation target', 'Meetings', 'Meeting target',
        'Factory visits', 'Visit target', 'Closures', 'Status'), $data);
}
$page = array('title' => 'Reports', 'crumb' => 'Sales Management', 'active' => 's_reports');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Reports', 'Month on month, for every month that has a sales master.', '<a class="btn ghost" href="sales_reports.php?export=1">Export</a>') ?>
  <div class="kpis">
    <div class="kpi"><i>Total target</i><b><?= money_short($tt) ?></b><span><?= count($months) ?> month<?= count($months) === 1 ? '' : 's' ?></span></div>
    <div class="kpi"><i>Total achieved</i><b style="color:var(--green-dark)"><?= money_short($ta) ?></b><span><?= sales_pct($ta, $tt) ?>% of target</span></div>
    <div class="kpi"><i>Lead to closure</i><b><?= sales_pct($closes, $leads) ?>%</b><span><?= $closes ?> closed from <?= $leads ?> leads</span></div>
    <div class="kpi"><i>Quote to closure</i><b><?= sales_pct($closes, $quotes) ?>%</b><span><?= $quotes ?> quotations sent</span></div>
  </div>
  <?= sec('MONTH ON MONTH') ?>
  <?= tbl(array(array('t' => 'Month'), array('t' => 'Target', 'n' => 1), array('t' => 'Achieved', 'n' => 1), array('t' => 'Achievement'), array('t' => 'Leads', 'n' => 1), array('t' => 'Measured', 'n' => 1), array('t' => 'Designs', 'n' => 1),
      array('t' => 'Quotations', 'n' => 1), array('t' => 'Meetings', 'n' => 1), array('t' => 'Factory visits', 'n' => 1), array('t' => 'Closures', 'n' => 1), array('t' => 'Status')), $out, null, 'No sales master yet.') ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
