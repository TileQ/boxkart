<?php
/** Boxkart · Orders · download a file a client sent with an order, or attached to a chat or ticket (team only) */
require __DIR__ . '/includes/init.php';

if (get('m') !== '') {
    order_file_send(row('SELECT * FROM portal_message_files WHERE id = ?', array((int) get('m'))));
}
order_file_send(row('SELECT * FROM order_files WHERE id = ?', array((int) get('id'))));
