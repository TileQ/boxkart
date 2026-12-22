<?php
/** Boxkart · Fixio · New work order: the full booking form (client, site, shutdown, crew facilities, work lines) */
require __DIR__ . '/includes/init.php';

$req = (int) get('req') ? row("SELECT * FROM fx_requests WHERE id = ? AND status = 'New'", array((int) get('req'))) : null;
$ord = (int) get('order') && can_open('orders.php') ? order_get((int) get('order')) : null;
$pre = array();
if ($req) {
    $pre = array('customer' => $req['customer'], 'phone' => $req['phone'], 'address' => $req['address'], 'service' => $req['service'], 'title' => $req['note'], 'order_ref' => $req['req_no']);
} elseif ($ord) {
    $pre = array('customer' => $ord['company'], 'company' => $ord['company'], 'phone' => $ord['client_phone'], 'address' => $ord['site_address'], 'service' => 'Modular kitchen', 'title' => 'Installation of ' . $ord['order_no'] . ($ord['title'] !== '' ? ' · ' . $ord['title'] : ''), 'order_ref' => $ord['order_no']);
}
$page = array('title' => 'New work order', 'crumb' => 'Fixio · Work orders', 'active' => 'fxbook');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head('New work order', $req ? 'From service request ' . $req['req_no'] . '.' : ($ord ? 'Installation for order ' . $ord['order_no'] . '.' : 'Book an installation or a service visit. The schedule and the quotation are prepared on the work order afterwards.')) ?>
  <form method="post" action="fx_action.php" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="wo_add"><input type="hidden" name="req" value="<?= $req ? (int) $req['id'] : 0 ?>"><input type="hidden" name="client_id" value="<?= $ord ? (int) $ord['client_id'] : 0 ?>">
    <?= fx_booking_fields($pre, false) ?>
    <?= form_foot('Book the work order', 'fx_orders.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
