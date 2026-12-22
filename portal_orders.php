<?php
/** Boxkart · client portal · my orders */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$orders = prod_orders('AND o.client_id = ?', array($C['id']));
$ch = order_channels();
portal_head('My orders', 'portal_orders.php');
?>
<h2>My orders</h2><p class="lead">Every order and requirement you sent, with its stage and what is to pay now.</p>
<?php
$out = array();
$hrefs = array();
foreach ($orders as $o) {
    $out[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . d($o['order_date']) . '</span>', e($ch[$o['channel']]), e($o['title'] !== '' ? $o['title'] : '—'), order_pill($o['stage']) . (see('progress') && $o['stage'] === 'prod' && $o['n_pieces'] ? '<span class="sub">' . $o['progress'] . '% made</span>' : ''),
        $o['total'] > 0 ? money($o['total']) : 'To be quoted', money($o['paid']), $o['due'] > 0.5 ? '<b style="color:#ab322d">' . money($o['due']) . '</b>' : '—');
    $hrefs[] = 'portal_order.php?id=' . (int) $o['id'];
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Way'), array('t' => 'Title'), array('t' => 'Stage'), array('t' => 'Total', 'n' => 1), array('t' => 'Paid', 'n' => 1), array('t' => 'To pay now', 'n' => 1)), $out, $hrefs, 'No order yet.');
portal_foot();
