<?php
/** Boxkart · Supervisor sign-off: orders whose every piece is packed wait for the factory supervisor before dispatch can load them */
require __DIR__ . '/includes/init.php';

$list = prod_orders("AND o.stage = 'signoff'");
$can = order_can('signoff');
$page = array('title' => 'Supervisor sign-off', 'crumb' => 'Production and delivery', 'active' => 'signoff');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Supervisor sign-off', 'Every piece of these orders has passed every station and is packed. The factory supervisor checks and confirms production complete; dispatch cannot load an order before that.', search_box()) ?>
<?php if (!$can): ?><div class="flash warn" style="margin-top:16px">Only a production supervisor (or the office) can sign off. A supervisor is a Production login with "Supervisor" ticked in Team logins.</div><?php endif;
$out = array();
foreach ($list as $o) {
    $out[] = array('<a href="prod_order.php?id=' . (int) $o['id'] . '" style="font-weight:650;color:var(--green-dark)">' . e($o['order_no']) . '</a><span class="sub">' . e($o['title']) . '</span>', e($o['company']), $o['n_packed'] . ' / ' . $o['n_pieces'],
        $o['problems'] ? pill($o['problems'] . ' open', 'red') : '—', $o['need_by'] ? d($o['need_by']) : '—', $can ? post_button('order_action.php', array('do' => 'signoff', 'id' => $o['id'], 'back' => 'list'), 'Production complete: sign off', 'mini go') : '—');
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Packed'), array('t' => 'Problems'), array('t' => 'Needed by'), array('t' => '')), $out, null, 'No order is waiting for sign-off.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
