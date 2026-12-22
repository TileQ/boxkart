<?php
/** Boxkart · Fixio partner: a photo or drawing of work this firm has accepted, or a file on its own claim. Never a bill of Boxkart's expenses. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$S = fxp_require();
fx_file_send(row("SELECT f.* FROM fx_files f JOIN fx_sub_jobs j ON j.order_id = f.order_id WHERE f.id = ? AND f.money_id IS NULL AND j.sub_id = ? AND j.status IN ('accepted', 'complete', 'closed')", array((int) get('id'), $S['id'])));
