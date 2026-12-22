<?php
/** Boxkart · Orders: every order by channel and stage */
require __DIR__ . '/includes/init.php';

$ch = order_channels();
$st = order_stages();
$all = orders_list(order_scope());
$channel = isset($ch[get('ch')]) ? get('ch') : '';
$stage = isset($st[get('stage')]) ? get('stage') : (get('stage') === 'all' ? 'all' : '');
$nc = array('' => 0);
$ns = array('all' => 0);
foreach ($all as $o) {
    $nc['']++;
    $nc[$o['channel']] = (isset($nc[$o['channel']]) ? $nc[$o['channel']] : 0) + 1;
    if ($channel === '' || $o['channel'] === $channel) {
        $ns['all']++;
        $ns[$o['stage']] = (isset($ns[$o['stage']]) ? $ns[$o['stage']] : 0) + 1;
    }
}
if ($stage === '') {
    // open on the first stage that has work
    $stage = 'all';
    foreach (array('confirm', 'pay', 'design', 'prod', 'signoff', 'dispatch', 'transit') as $k) {
        if (!empty($ns[$k])) {
            $stage = $k;
            break;
        }
    }
}
$list = array();
foreach ($all as $o) {
    if (($channel === '' || $o['channel'] === $channel) && ($stage === 'all' || $o['stage'] === $stage)) {
        $list[] = $o;
    }
}
if (get('export')) {
    $data = array();
    foreach ($list as $o) {
        $data[] = array($o['order_no'], $o['order_date'], $o['company'], $ch[$o['channel']], $o['title'], $st[$o['stage']][0], (float) $o['total'], (float) $o['paid'], (float) $o['balance']);
    }
    csv_download('orders-' . date('Ymd') . '.csv', array('Order no', 'Date', 'Client', 'Channel', 'Title', 'Stage', 'Total', 'Received', 'Balance'), $data);
}
$page = array('title' => 'Orders', 'crumb' => 'Orders', 'active' => 'orders');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Orders', 'Check every order and approve it for production. Then record payments, dispatch and deliver. Each step is written on the order.',
      search_box('Order no., firm or client ID') . (is_office() ? '<a class="btn" href="order_form.php">+ New order</a>' : '') . '<a class="btn ghost" href="orders.php?export=1&ch=' . e($channel) . '&stage=' . e($stage) . '">Excel</a>') ?>
  <div class="chips" style="margin-top:16px">
    <a class="chip <?= $channel === '' ? 'on' : '' ?>" href="orders.php?stage=<?= e($stage) ?>">All channels <span class="cnt"><?= $nc[''] ?></span></a>
<?php foreach ($ch as $k => $n): ?>
    <a class="chip <?= $channel === $k ? 'on' : '' ?>" href="orders.php?ch=<?= e($k) ?>&stage=<?= e($stage) ?>"><?= e($n) ?> <span class="cnt"><?= isset($nc[$k]) ? $nc[$k] : 0 ?></span></a>
<?php endforeach; ?>
  </div>
<?php
$tabs = array();
foreach ($st as $k => $s) {
    $tabs[$k] = array($s[0], isset($ns[$k]) ? $ns[$k] : 0);
}
$tabs['all'] = array('All', $ns['all']);
echo tabs('orders.php', $tabs, $stage, $channel !== '' ? '&ch=' . $channel : '', 'stage');
$out = array();
$hrefs = array();
foreach ($list as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . d($o['order_date']) . '</span>', e($o['company']) . '<span class="sub">' . e($o['client_no']) . '</span>', e($ch[$o['channel']]),
        e($o['title'] !== '' ? $o['title'] : '—') . '<span class="sub">' . qty($o['pieces']) . ' piece' . ($o['pieces'] == 1 ? '' : 's') . '</span>', order_pill($o['stage']),
        '<b>' . money($o['total']) . '</b>', money($o['paid']) . ($o['checking'] > 0 ? '<span class="sub" style="color:#8f5d07">' . money($o['checking']) . ' to check</span>' : ''),
        $o['due'] > 0 ? '<b style="color:#ab322d">' . money($o['due']) . '</b>' : '—', $o['need_by'] ? d($o['need_by']) : '—');
    $hrefs[] = 'order_view.php?id=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Channel'), array('t' => 'Title'), array('t' => 'Stage'), array('t' => 'Total', 'n' => 1), array('t' => 'Received', 'n' => 1), array('t' => 'Due now', 'n' => 1), array('t' => 'Needed by')),
    $out, $hrefs, $ns['all'] ? 'No order at this stage.' : 'No orders yet. Press + New order to enter an order for a client.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
