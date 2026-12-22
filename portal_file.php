<?php
/** Boxkart · client portal · download a file I sent with an order, or one attached to my chat or ticket */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
if (get('m') !== '') {
    order_file_send(row('SELECT f.* FROM portal_message_files f JOIN portal_messages m ON m.id = f.message_id JOIN portal_threads t ON t.id = m.thread_id WHERE f.id = ? AND t.client_id = ?', array((int) get('m'), $C['id'])));
}
$f = row('SELECT f.* FROM order_files f JOIN orders o ON o.id = f.order_id WHERE f.id = ? AND o.client_id = ?', array((int) get('id'), $C['id']));
order_file_send($f);
