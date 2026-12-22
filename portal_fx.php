<?php
/** Boxkart · client portal · a Fixio job opens on the Boxkart page itself */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
$C = require_client();
$no = val('SELECT wo_no FROM fx_orders WHERE id = ? AND client_id = ?', array((int) get('id'), $C['id']));
redirect('portal_units.php?pg=fixio' . ($no ? '&tab=jobs&sel=' . urlencode($no) : ''));
