<?php
/** Boxkart · Products and prices · Box list: every box model with its default size, cost, selling price and margin */
require __DIR__ . '/includes/init.php';

$cats = box_cats();
$tiers = box_tiers();
$tier = isset($tiers[get('tier')]) ? get('tier') : box_default_tier();
$cat = isset($cats[get('cat')]) ? get('cat') : '';
$st = in_array(get('st'), array('Live', 'Hidden', 'below'), true) ? get('st') : '';
$where = '';
$par = array();
if ($cat !== '') {
    $where .= ' AND b.cat = ?';
    $par[] = $cat;
}
if ($st === 'Live' || $st === 'Hidden') {
    $where .= ' AND b.status = ?';
    $par[] = $st;
}
$list = box_list($tier, $where, $par);
if ($st === 'below') {
    $list = array_values(array_filter($list, function ($b) {
        return $b['margin'] !== null && $b['margin'] < 0;
    }));
}
if (get('export')) {
    $data = array();
    foreach ($list as $b) {
        $data[] = array($b['code'], $b['name'], $b['cat_name'], $b['def_w'], $b['def_h'], $b['def_d'], $tiers[$tier]['name'], $b['status'], $b['version'], (float) $b['cost'], (float) $b['sell'], $b['margin'] === null ? '' : round($b['margin'], 1));
    }
    csv_download('box-list-' . date('Ymd') . '.csv', array('Box ID', 'Name', 'Category', 'Width', 'Height', 'Depth', 'Specification', 'Status', 'Version', 'Cost', 'Selling', 'Margin %'), $data);
}
$n = array('all' => (int) val('SELECT COUNT(*) FROM boxes'), 'live' => (int) val("SELECT COUNT(*) FROM boxes WHERE status = 'Live'"));
$below = 0;
$sum = 0;
$cnt = 0;
foreach ($list as $b) {
    if ($b['margin'] !== null) {
        $below += $b['margin'] < 0 ? 1 : 0;
        $sum += $b['margin'];
        $cnt++;
    }
}
$qs = function ($o) use ($tier, $cat, $st) {
    $a = array_merge(array('tier' => $tier, 'cat' => $cat, 'st' => $st), $o);
    return 'boxes.php?' . http_build_query(array_filter($a, 'strlen'));
};
$page = array('title' => 'Box list', 'crumb' => 'Products and prices', 'active' => 'blist');
include __DIR__ . '/includes/header.php';
?>
<?php if ($USER['role'] !== 'super_admin'): ?><div class="flash warn">You can look at boxes and prices. Only the super admin can change them.</div><?php endif; ?>
<div class="panel">
  <?= panel_head('Box list', 'Every box model with its default size, cost, selling price and margin. Open a box for its full price list by size.',
      search_box('Search box ID or name') . '<a class="btn" href="box_builder.php">Box builder</a><a class="btn ghost" href="' . e($qs(array('export' => 1))) . '">Excel</a>') ?>
  <?= stats(array(array('Box models', $n['all']), array('Live', $n['live']), array('Hidden', $n['all'] - $n['live']), array('Average margin', $cnt ? number_format($sum / $cnt, 1) . '%' : '—'), array('Selling below cost', $below))) ?>
  <form class="tools" method="get" action="boxes.php" style="margin-top:18px">
    <span class="note" style="margin:0">Specification</span>
    <select class="search" name="tier" data-autosubmit><?php foreach ($tiers as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $tier ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select>
    <select class="search" name="cat" data-autosubmit><option value="">All categories (<?= $n['all'] ?>)</option><?php foreach ($cats as $k => $c): ?><option value="<?= e($k) ?>"<?= $k === $cat ? ' selected' : '' ?>><?= e($c['name'] . ' (' . $c['n'] . ')') ?></option><?php endforeach; ?></select>
    <select class="search" name="st" data-autosubmit><?php foreach (array('' => 'Any status', 'Live' => 'Live', 'Hidden' => 'Hidden', 'below' => 'Selling below cost') as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $st ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
  </form>
<?php
$out = array();
$hrefs = array();
foreach ($list as $b) {
    $out[] = array('<b>' . e($b['code']) . '</b>', e($b['name']), e($b['cat_name']), $b['def_w'] . ' × ' . $b['def_h'] . ' × ' . $b['def_d'], pill($b['status'], $b['status'] === 'Live' ? 'green' : 'grey') . ($b['builtin'] ? '' : ' ' . pill('Own', 'blue')),
        'v' . (int) $b['version'], $b['cost'] === null ? '—' : money($b['cost']), $b['sell'] === null ? pill('No price', 'amber') : '<b>' . money($b['sell']) . '</b>', box_margin_pill($b['margin']));
    $hrefs[] = 'box_view.php?id=' . (int) $b['id'] . '&tier=' . $tier;
}
echo tbl(array(array('t' => 'Box ID'), array('t' => 'Name'), array('t' => 'Category'), array('t' => 'W × H × D, mm'), array('t' => 'Status'), array('t' => 'Ver.'), array('t' => 'Cost', 'n' => 1), array('t' => 'Selling', 'n' => 1), array('t' => 'Margin')), $out, $hrefs, 'No box matches.');
?>
  <div class="callout"><b>Where the prices come from:</b> the cost and selling price of every standard size were worked out by the approved Boxkart costing and are kept as a price list. Change them for everything, for one specification or for one box in <a href="box_prices.php" style="font-weight:700;text-decoration:underline">Price master</a>.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
