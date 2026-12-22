<?php
/** Boxkart · Sales Management · Sales records: one row per prospect, with the date of each step. Every Sales number is counted from these. */
require __DIR__ . '/includes/init.php';

$bands = sales_bands();
$f_owner = (int) get('owner');
$f_status = get('status');
$list = array();
foreach (sales_all_records() as $r) {
    $r['status'] = sales_record_status($r);
    if (($f_owner && (int) $r['owner_id'] !== $f_owner) || ($f_status !== '' && $r['status'] !== $f_status)) {
        continue;
    }
    $list[] = $r;
}
if (get('export')) {
    $data = array();
    foreach ($list as $r) {
        $data[] = array($r['record_no'], $r['client'], $r['owner'], (float) $r['value'], $r['status'], $r['lead_date'], $r['measure_date'], $r['design_date'], $r['quote_date'], $r['meet_date'], $r['visit_date'], $r['close_date'], $r['lost_date'], $r['note']);
    }
    csv_download('sales-records-' . date('Ymd') . '.csv', array('No', 'Client', 'Owner', 'Value', 'Status', 'Lead', 'Measured', 'Design', 'Quotation', 'Meeting', 'Factory visit', 'Closed', 'Lapsed', 'Note'), $data);
}
$out = array();
$hr = array();
foreach ($list as $r) {
    $b = $bands[sales_band_of((float) $r['value'], $bands)];
    $out[] = array(e($r['record_no']), e($r['client']), e($r['owner'] ? $r['owner'] : '—'), pill($b['short'], $b['col']), $r['value'] > 0 ? money_short($r['value']) : '—',
        pill($r['status'], $r['status'] === 'Closed' ? 'green' : ($r['status'] === 'Lapsed' ? 'red' : ($r['status'] === 'Quoted' ? 'amber' : 'blue'))),
        d($r['lead_date']), d($r['measure_date']), d($r['design_date']), d($r['quote_date']), d($r['meet_date']), d($r['visit_date']), d($r['close_date']),
        '<a class="mini" href="sales_record_form.php?id=' . (int) $r['id'] . '">Update</a>');
    $hr[] = 'sales_record_form.php?id=' . (int) $r['id'];
}
$page = array('title' => 'Sales records', 'crumb' => 'Sales Management', 'active' => 's_records');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Sales records', 'One row per prospect. Fill each date when that step happens — lead, site measurement, design, quotation, meeting, factory visit, closing. The dashboard, plan, targets, team, category and funnel screens all count from these rows.',
      search_box() . '<a class="btn ghost" href="sales_records.php?export=1&owner=' . $f_owner . '&status=' . e(rawurlencode($f_status)) . '">Export</a><a class="btn" href="sales_record_form.php">+ New sales record</a>') ?>
  <form class="filters" method="get" action="sales_records.php">
    <?= f_select('owner', 'Owner', pairs('SELECT id, name FROM sales_owners ORDER BY name'), $f_owner, array('assoc' => 1, 'blank' => 'All', 'attr' => 'data-autosubmit')) ?>
    <?= f_select('status', 'Status', array('Lead', 'Measured', 'Designed', 'Quoted', 'Closed', 'Lapsed'), $f_status, array('blank' => 'All', 'attr' => 'data-autosubmit')) ?>
  </form>
  <?= tbl(array(array('t' => 'No.'), array('t' => 'Client'), array('t' => 'Owner'), array('t' => 'Category'), array('t' => 'Value', 'n' => 1), array('t' => 'Status'), array('t' => 'Lead'), array('t' => 'Measured'), array('t' => 'Design'),
      array('t' => 'Quotation'), array('t' => 'Meeting'), array('t' => 'Factory visit'), array('t' => 'Closed'), array('t' => 'Action')), $out, $hr, 'No sales record yet. Add the first one.') ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
