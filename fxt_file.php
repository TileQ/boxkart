<?php
/** Boxkart · Fixio technician: a photo, video or drawing of a job I am on. Never a bill. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$T = fxt_me();
if (!$T) {
    http_response_code(403);
    exit('Sign in first.');
}
fx_file_send(row("SELECT f.* FROM fx_files f JOIN fx_orders o ON o.id = f.order_id WHERE f.id = ? AND f.money_id IS NULL AND o.status <> 'cancelled' AND (o.tech_id = ? OR o.sup_id = ? OR o.qc_id = ?)", array((int) get('id'), $T['id'], $T['id'], $T['id'])));
