<?php
/** Boxkart · Purchasing · Purchase return report (CSV): each line returned, the reason and the debit note */
require __DIR__ . '/includes/init.php';
if (!pur_ready() || !pur_ret_ready()) {
    redirect('purchasing.php?tab=ret');
}
$S = pur_ret_states();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Boxkart-purchase-returns-' . date('Ymd') . '.csv"');
$f = fopen('php://output', 'w');
fwrite($f, "\xEF\xBB\xBF");
fputcsv($f, array('Return', 'Date', 'Supplier', 'Against', 'Our challan', 'Vehicle', 'Material', 'Qty', 'Unit', 'Rate', 'Taxable', 'GST', 'Reason', 'Status', 'Settled with'));
foreach (rows('SELECT r.ret_no, r.ret_date, r.challan, r.vehicle, r.status, r.settle_ref, s.name AS sup_name, o.po_no, b.bill_no, l.qty, l.rate, l.gst_pct, l.reason, l.colour, i.brand, i.name AS item_name, i.unit, op.label
               FROM pur_return_lines l JOIN pur_returns r ON r.id = l.return_id JOIN pur_suppliers s ON s.id = r.supplier_id JOIN pur_orders o ON o.id = r.po_id LEFT JOIN pur_bills b ON b.id = r.bill_id
               JOIN lib_item_options op ON op.id = l.option_id JOIN lib_items i ON i.id = op.item_id ORDER BY r.id DESC, l.id') as $x) {
    $a = round($x['qty'] * $x['rate'], 2);
    fputcsv($f, array($x['ret_no'], $x['ret_date'], $x['sup_name'], $x['po_no'], $x['challan'], $x['vehicle'], trim($x['brand'] . ' ' . $x['item_name'] . ' · ' . $x['label'] . ($x['colour'] !== '' ? ' · ' . $x['colour'] : '')), (float) $x['qty'], $x['unit'], (float) $x['rate'], $a,
        round($a * $x['gst_pct'] / 100, 2), $x['reason'], $S[$x['status']][0], trim(($x['bill_no'] !== null ? 'bill ' . $x['bill_no'] . ' ' : '') . $x['settle_ref'])));
}
