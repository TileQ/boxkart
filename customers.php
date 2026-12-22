<?php
/** Boxkart · Customers: revenue, profit, how often each client bills, and who is slowing down */
require __DIR__ . '/includes/init.php';

$all = crm_customers();
$st = get('st');
$seg = get('seg');
$sort = in_array(get('sort'), array('revenue', 'profit', 'orders', 'gap', 'outstanding', 'company'), true) ? get('sort') : 'revenue';
$n = array();
$tot = array('rev' => 0, 'profit' => 0, 'out' => 0, 'billed' => 0);
foreach ($all as $c) {
    $n[$c['status']] = (isset($n[$c['status']]) ? $n[$c['status']] : 0) + 1;
    $tot['rev'] += $c['revenue'];
    $tot['profit'] += $c['profit'];
    $tot['out'] += $c['outstanding'];
    $tot['billed'] += $c['orders'] ? 1 : 0;
}
$list = array();
foreach ($all as $c) {
    if (($st === '' || $c['status'] === $st) && ($seg === '' || in_array($seg, $c['seg'], true))) {
        $list[] = $c;
    }
}
usort($list, function ($a, $b) use ($sort) {
    if ($sort === 'company') {
        return strcasecmp($a['company'], $b['company']);
    }
    return $b[$sort] < $a[$sort] ? -1 : ($b[$sort] > $a[$sort] ? 1 : 0);
});
if (get('export')) {
    $data = array();
    foreach ($list as $c) {
        $data[] = array($c['client_no'], $c['company'], $c['type'], round($c['revenue']), round($c['profit']), $c['margin'] === null ? '' : round($c['margin'], 1), round($c['monthly']), $c['orders'], round($c['avg_order']), $c['last'], $c['gap'], $c['avg_gap'] === null ? '' : round($c['avg_gap']),
            round($c['outstanding']), $c['salesperson'], $c['growth'] === null ? '' : round($c['growth']), $c['status'], implode(', ', $c['seg']));
    }
    csv_download('customers-' . date('Ymd') . '.csv', array('Client no', 'Customer', 'Type', 'Revenue', 'Profit', 'Margin %', 'Monthly avg', 'Orders', 'Avg order', 'Last billing', 'Current gap days', 'Avg gap days', 'Outstanding', 'Salesperson', 'Growth %', 'Status', 'Segments'), $data);
}
$link = function ($o) use ($st, $seg, $sort) {
    return 'customers.php?' . http_build_query(array_filter(array_merge(array('st' => $st, 'seg' => $seg, 'sort' => $sort), $o), 'strlen'));
};
$page = array('title' => 'Customers', 'crumb' => 'Customers', 'active' => 'crm');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Customers', 'Every client by what they have billed, the profit on it, how often they order and whether they are slowing down. A billing is an approved order.',
      search_box() . '<a class="btn ghost" href="' . e($link(array('export' => 1))) . '">Excel</a><button class="btn ghost" type="button" onclick="window.print()">PDF / print</button>') ?>
  <?= stats(array(array('Customers', count($all)), array('Billed', $tot['billed']), array('Revenue', money_short($tot['rev'])), array('Profit on boxes', money_short($tot['profit'])), array('Outstanding', money_short($tot['out'])),
      array('To reactivate', (isset($n['At risk']) ? $n['At risk'] : 0) + (isset($n['Reactivation required']) ? $n['Reactivation required'] : 0)))) ?>
  <form class="tools noprint" method="get" action="customers.php" style="margin-top:16px">
    <select class="search" name="st" data-autosubmit><option value="">Any status</option><?php foreach (array('New', 'Active', 'At risk', 'Reactivation required', 'Dormant', 'No billing') as $s): ?><option<?= $s === $st ? ' selected' : '' ?> value="<?= e($s) ?>"><?= e($s . ' (' . (isset($n[$s]) ? $n[$s] : 0) . ')') ?></option><?php endforeach; ?></select>
    <select class="search" name="seg" data-autosubmit><option value="">Any segment</option><?php foreach (array('VIP', 'Growth', 'Low profit') as $s): ?><option<?= $s === $seg ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <select class="search" name="sort" data-autosubmit><?php foreach (array('revenue' => 'Sort: revenue', 'profit' => 'Sort: profit', 'orders' => 'Sort: orders', 'gap' => 'Sort: longest gap', 'outstanding' => 'Sort: outstanding', 'company' => 'Sort: name') as $k => $t): ?><option value="<?= $k ?>"<?= $k === $sort ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
  </form>
<?php
$out = array();
$hrefs = array();
foreach ($list as $c) {
    $segs = '';
    foreach ($c['seg'] as $s) {
        $segs .= ' ' . pill($s, $s === 'VIP' ? 'purple' : ($s === 'Growth' ? 'green' : 'amber'));
    }
    $out[] = array('<b>' . e($c['company']) . '</b><span class="sub">' . e($c['client_no']) . '</span>', e($c['type']), '<b>' . money($c['revenue']) . '</b>', money($c['profit']), $c['margin'] === null ? '—' : number_format($c['margin'], 1) . '%', money($c['monthly']),
        (int) $c['orders'], money($c['avg_order']), $c['last'] ? d($c['last']) : '—', $c['gap'] === null ? '—' : $c['gap'] . ' d', $c['avg_gap'] === null ? '—' : round($c['avg_gap']) . ' d', $c['outstanding'] > 0.5 ? '<b style="color:#ab322d">' . money($c['outstanding']) . '</b>' : '—',
        e($c['salesperson']), $c['growth'] === null ? '—' : ($c['growth'] >= 0 ? '+' : '−') . abs(round($c['growth'])) . '%', crm_status_pill($c['status']) . $segs);
    $hrefs[] = 'client_view.php?id=' . $c['id'];
}
echo tbl(array(array('t' => 'Customer'), array('t' => 'Type'), array('t' => 'Revenue', 'n' => 1), array('t' => 'Profit', 'n' => 1), array('t' => 'Margin', 'n' => 1), array('t' => 'Monthly avg', 'n' => 1), array('t' => 'Orders', 'n' => 1), array('t' => 'Avg order', 'n' => 1),
    array('t' => 'Last billing'), array('t' => 'Current gap'), array('t' => 'Avg gap'), array('t' => 'Outstanding', 'n' => 1), array('t' => 'Salesperson'), array('t' => 'Growth'), array('t' => 'Status')), $out, $hrefs, 'No customer matches.');
?>
  <div class="callout noprint"><b>How the numbers are worked out:</b> revenue is the order value before GST; profit is counted on boxes taken from the Box list, against their cost; the gap is the days since the last order. The rules for At risk, Reactivation, Dormant, VIP and Growth are in <a href="crm_settings.php" style="font-weight:700;text-decoration:underline">CRM settings</a>.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
