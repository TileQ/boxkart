<?php
/** Boxkart · Top customers by revenue */
require __DIR__ . '/includes/init.php';

$top = in_array((int) get('top'), array(10, 20, 50, 100, 0), true) ? (int) get('top') : 10;
if (get('top') === null || get('top') === '') {
    $top = 10;
}
$all = array_values(array_filter(crm_customers(), function ($c) {
    return $c['orders'] > 0;
}));
usort($all, function ($a, $b) {
    return $b['revenue'] < $a['revenue'] ? -1 : ($b['revenue'] > $a['revenue'] ? 1 : 0);
});
$total = 0;
foreach ($all as $c) {
    $total += $c['revenue'];
}
$list = $top ? array_slice($all, 0, $top) : $all;
$max = $list ? max(1, $list[0]['revenue']) : 1;
if (get('export')) {
    $data = array();
    foreach ($list as $i => $c) {
        $data[] = array($i + 1, $c['company'], round($c['revenue']), $total ? round($c['revenue'] / $total * 100, 1) : 0, $c['orders'], round($c['profit']));
    }
    csv_download('top-customers-' . date('Ymd') . '.csv', array('Rank', 'Customer', 'Revenue', 'Share %', 'Orders', 'Profit'), $data);
}
$page = array('title' => 'Top customers', 'crumb' => 'Customers', 'active' => 'crmrank');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Top customers', 'The clients who bill the most, with their share of all revenue.', '<form method="get" action="customers_top.php" class="inline noprint"><select class="search" name="top" data-autosubmit>'
      . implode('', array_map(function ($n) use ($top) {
          return '<option value="' . $n . '"' . ($n === $top ? ' selected' : '') . '>' . ($n ? 'Top ' . $n : 'All customers') . '</option>';
      }, array(10, 20, 50, 100, 0))) . '</select></form><a class="btn ghost noprint" href="customers_top.php?export=1&top=' . $top . '">Excel</a><button class="btn ghost noprint" type="button" onclick="window.print()">PDF / print</button>') ?>
<?php
$out = array();
$hrefs = array();
$run = 0;
foreach ($list as $i => $c) {
    $run += $c['revenue'];
    $out[] = array('<b>' . ($i + 1) . '</b>', '<b>' . e($c['company']) . '</b><span class="sub">' . e($c['type']) . '</span>',
        '<span style="display:inline-block;width:220px;height:10px;border-radius:6px;background:#eceee8;overflow:hidden;vertical-align:middle"><span style="display:block;height:100%;width:' . round($c['revenue'] / $max * 100) . '%;background:var(--green)"></span></span>',
        '<b>' . money($c['revenue']) . '</b>', $total ? number_format($c['revenue'] / $total * 100, 1) . '%' : '—', $total ? number_format($run / $total * 100, 1) . '%' : '—', (int) $c['orders'], money($c['profit']), crm_status_pill($c['status']));
    $hrefs[] = 'client_view.php?id=' . $c['id'];
}
echo tbl(array(array('t' => '#'), array('t' => 'Customer'), array('t' => ''), array('t' => 'Revenue', 'n' => 1), array('t' => 'Share', 'n' => 1), array('t' => 'Running share', 'n' => 1), array('t' => 'Orders', 'n' => 1), array('t' => 'Profit', 'n' => 1), array('t' => 'Status')),
    $out, $hrefs, 'No customer has billed yet. Revenue appears when an order is approved.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
