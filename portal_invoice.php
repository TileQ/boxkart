<?php
/** Boxkart · client portal · one of my GST invoices (print it, or save it as a PDF from the print window) */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$d = see('invoices') ? com_doc((int) get('id')) : null;
if (!$d || $d['kind'] !== 'i' || (int) $d['client_id'] !== (int) $C['id'] || in_array($d['status'], array('draft', 'cancelled'), true)) {
    flash('err', 'That invoice was not found.');
    redirect('portal_orders.php');
}
portal_head('Invoice ' . $d['doc_no'], 'portal_orders.php');
echo '<div class="tools noprint" style="margin-bottom:14px"><a class="btn ghost" href="portal_orders.php">← My orders</a><button class="btn" type="button" onclick="window.print()">Print or save as PDF</button></div>';
echo com_doc_html($d);
portal_foot();
