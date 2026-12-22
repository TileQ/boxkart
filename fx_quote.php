<?php
/** Boxkart · Fixio · the schedule and quotation of a work order: now on the work order screen (fx_orders.php?open=…). This address is kept so that older links and saves still arrive there. */
require __DIR__ . '/includes/init.php';

$no = val('SELECT wo_no FROM fx_orders WHERE id = ?', array((int) get('id')));
redirect($no ? 'fx_orders.php?open=' . rawurlencode($no) : 'fx_orders.php');
