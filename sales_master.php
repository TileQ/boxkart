<?php
/** Boxkart · Sales Management · Sales master: one record per month; every target on every screen is derived from it */
require __DIR__ . '/includes/init.php';

$names = sales_month_names();
$list = rows('SELECT * FROM sales_masters ORDER BY ym DESC');
$data = array();
$out = array();
foreach ($list as $x) {
    $mm = sales_master($x['ym']);
    $cal = sales_calendar($x['ym'], $mm['holidays']);
    $hol = array();
    foreach ($mm['holidays'] as $h) {
        $hol[] = $h['name'];
    }
    $split = array();
    foreach ($mm['splits'] as $s) {
        $split[] = qty($s['pct']);
    }
    $per = $cal['work'] ? $x['target'] / $cal['work'] : 0;
    $yy = (int) substr($x['ym'], 0, 4);
    $mi = (int) substr($x['ym'], 5, 2);
    $data[] = array($names[$mi], $yy, $cal['work'], implode(', ', $hol), (float) $x['target'], $x['leads'], $x['measures'], $x['designs'], $x['quotes'], $x['meetings'], $x['visits'], implode(' / ', $split), round($per));
    $out[] = array(e($names[$mi]), $yy, (int) $cal['work'], e($hol ? implode(', ', $hol) : 'none'), money($x['target']), (int) $x['leads'], (int) $x['measures'], (int) $x['designs'], (int) $x['quotes'], (int) $x['meetings'],
        (int) $x['visits'], e(implode(' / ', $split)), money(round($per)),
        '<a class="mini" href="sales_dashboard.php?' . sales_qs($yy, $mi) . '">View</a> <a class="mini" href="sales_master_form.php?id=' . (int) $x['id'] . '">Edit</a>');
}
if (get('export')) {
    csv_download('sales-masters.csv', array('Month', 'Year', 'Working days', 'Holidays', 'Monthly target', 'Leads', 'Measured', 'Designs', 'Quotations', 'Meetings', 'Factory visits', 'Owner split', 'Per working day'), $data);
}
$page = array('title' => 'Sales master', 'crumb' => 'Sales Management', 'active' => 's_master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Sales master', 'One record per month. Every target on every screen — monthly, weekly and daily — is derived from it, so nothing is entered twice. Working days are not typed in: they fall out of the calendar once Sundays and the month\'s holidays are off, which is also what the daily and weekly figures divide by.',
      '<a class="btn ghost" href="sales_master.php?export=1">Export</a><a class="btn ghost" href="sales_owners.php">Sales owners</a><a class="btn" href="sales_master_form.php">+ Create sales master</a>') ?>
  <?= sec('ALL SALES MASTER RECORDS') ?>
  <?= tbl(array(array('t' => 'Month'), array('t' => 'Year'), array('t' => 'Working days', 'n' => 1), array('t' => 'Holidays'), array('t' => 'Monthly target', 'n' => 1), array('t' => 'Leads', 'n' => 1), array('t' => 'Measured', 'n' => 1),
      array('t' => 'Designs', 'n' => 1), array('t' => 'Quotations', 'n' => 1), array('t' => 'Meetings', 'n' => 1), array('t' => 'Factory visits', 'n' => 1), array('t' => 'Owner split'), array('t' => 'Per working day', 'n' => 1), array('t' => '')),
      $out, null, 'No sales master yet. Create the one for this month to see targets on the other screens.') ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
