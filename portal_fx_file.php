<?php
/** Boxkart · client portal · Fixio: a photo of a day's update, of the client's own service request, or a drawing of the client's own booking. Never a bill of Boxkart's expenses. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$f = row('SELECT f.* FROM fx_files f LEFT JOIN fx_orders o ON o.id = f.order_id LEFT JOIN fx_requests r ON r.id = f.request_id WHERE f.id = ? AND f.money_id IS NULL AND (o.client_id = ? OR r.client_id = ?)', array((int) get('id'), $C['id'], $C['id']));
fx_file_send($f);
