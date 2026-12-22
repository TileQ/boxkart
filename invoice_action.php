<?php
/** Boxkart · Job Work · Quotation · save an invoice raised against a delivery challan */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('quotations.php?tab=invoices');
}
$dc_id = (int) post('dc_id');
$back = 'invoice_form.php?dc_id=' . $dc_id;
$d = row('SELECT d.*, j.quotation_id FROM jw_dc d JOIN jw_jobs j ON j.id = d.job_id WHERE d.id = ?', array($dc_id));
if (!$d || $d['invoice_id'] || in_array($d['dc_type'], array('Return', 'Scrap'), true)) {
    flash('err', 'That challan cannot be billed.');
    redirect('quotations.php?tab=dcs');
}
$date = date_or_null(post('invoice_date'));
$taxable = round(num(post('taxable')), 2);
$pct = (float) post('gst_pct');
if (!$date || $taxable <= 0 || !in_array($pct, array(18.0, 12.0, 5.0, 0.0), true) || post('items_text') === '') {
    flash('err', 'Enter the items, the taxable value, the GST rate and the invoice date.');
    redirect($back);
}
$gst = round($taxable * $pct / 100);
$pdo = db();
$pdo->beginTransaction();
try {
    $no = next_no('invoice');
    $iid = insert('jw_invoices', array('invoice_no' => $no, 'invoice_date' => $date, 'quotation_id' => $d['quotation_id'], 'client_id' => $d['client_id'], 'dc_id' => $dc_id,
        'items_text' => mb_substr(post('items_text'), 0, 480), 'qty' => max(0, num(post('qty'))), 'taxable' => $taxable, 'gst_pct' => $pct, 'gst_amount' => $gst, 'total' => $taxable + $gst,
        'eway_no' => mb_substr(post('eway_no'), 0, 40), 'created_by' => $USER['id']));
    update('jw_dc', array('invoice_id' => $iid), 'id = ?', array($dc_id));
    // billing the finished goods completes the quotation
    if ($d['dc_type'] === 'Finished goods') {
        update('jw_quotations', array('stage' => 'Completed'), 'id = ?', array($d['quotation_id']));
    }
    $pdo->commit();
} catch (Exception $ex) {
    $pdo->rollBack();
    throw $ex;
}
log_activity('Invoice raised', $no, $d['dc_no'] . ' · ' . money($taxable + $gst));
flash('ok', $d['dc_no'] . ' billed as ' . $no . '.');
redirect('invoice_view.php?id=' . $iid);
