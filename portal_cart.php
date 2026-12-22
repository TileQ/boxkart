<?php
/** Boxkart · client portal · the cart and the order form */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : array();
$tiers = box_tiers();
list($__pl, $sub) = portal_cart_priced($C);
$rows = array();
foreach ($__pl as $__l) {
    $rows[] = array($__l['i'], $__l['box'], $__l['it'], $__l['rate'], $__l);
}
$gst = (float) setting('order_gst_pct', 18);
portal_head('Cart', 'catalogue.php');
?>
<h2>Your cart</h2><p class="lead">Check the boxes, then send the order. Boxkart approves it and tells you the advance to pay.</p>
<?php if (!$rows): ?><div class="empty" style="margin-top:18px">The cart is empty. <a href="portal_units.php" style="color:var(--green-dark);font-weight:650">Choose boxes</a>.</div><?php else:
    $out = array();
    foreach ($rows as $r) {
        $out[] = array('<b>' . e($r[1]['name']) . '</b><span class="sub">' . e($r[4]['sku']) . ' · ' . (int) $r[2]['h'] . ' H × ' . (int) $r[2]['w'] . ' W × ' . (int) $r[2]['d'] . ' D mm · ' . e($r[4]['more']) . '</span>', (int) $r[2]['qty'], money($r[3]), '<b>' . money($r[3] * $r[2]['qty']) . '</b>',
            post_button('portal_action.php', array('do' => 'cart_del', 'i' => $r[0]), 'Remove', 'mini'));
    }
    $out[] = array('<b>Sub-total</b>', '', '', '<b>' . money($sub) . '</b>', '');
    $out[] = array('GST ' . qty($gst) . '%', '', '', money(round($sub * $gst / 100, 2)), '');
    $out[] = array('<b>Total</b>', '', '', '<b>' . money(round($sub * (1 + $gst / 100))) . '</b>', '');
    echo tbl(array(array('t' => 'Box'), array('t' => 'Qty', 'n' => 1), array('t' => 'Your price', 'n' => 1), array('t' => 'Amount', 'n' => 1), array('t' => '')), $out); ?>
  <form method="post" action="portal_action.php" class="box" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="do" value="order">
    <h3>Send the order</h3>
    <div class="form"><?= f_input('title', 'Project name', isset($_SESSION['cart_title']) ? $_SESSION['cart_title'] : '', array('maxlength' => 150, 'placeholder' => 'Kitchen · Lakeview 3B')) ?><?= f_input('need_by', 'Needed by', '', array('type' => 'date', 'min' => today())) ?>
      <?= f_input('site_address', 'Delivery address', $C['address'], array('required' => 1, 'maxlength' => 255, 'full' => 1)) ?><?= f_input('note', 'Note for Boxkart', '', array('maxlength' => 500, 'full' => 1)) ?></div>
    <div class="mfoot"><a class="btn ghost" href="portal_units.php">Add more boxes</a><button class="btn" type="submit">Send the order</button></div></form>
<?php endif;
portal_foot();
