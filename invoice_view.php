<?php
/** Boxkart · Job Work · Quotation · one invoice, laid out to print */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$i = row('SELECT i.*, q.quote_no, d.dc_no, d.vehicle FROM jw_invoices i JOIN jw_quotations q ON q.id = i.quotation_id LEFT JOIN jw_dc d ON d.id = i.dc_id WHERE i.id = ?', array($id));
if (!$i) {
    flash('err', 'That invoice was not found.');
    redirect('quotations.php?tab=invoices');
}
$c = row('SELECT * FROM jw_clients WHERE id = ?', array($i['client_id']));
$page = array('title' => $i['invoice_no'], 'crumb' => 'Job Work Management · Quotation', 'active' => 'quote');
include __DIR__ . '/includes/header.php';
echo doc_bar('quotations.php?tab=invoices', '← Invoice list');
?>
<div class="doc">
  <?= doc_head('TAX INVOICE', array(array('Invoice No.', $i['invoice_no']), array('Date', d($i['invoice_date'])))) ?>
  <?= doc_party('BILL TO', $c, array(array('Quotation', e($i['quote_no'])), array('Delivery challan', e($i['dc_no'] ? $i['dc_no'] : '—')), array('Vehicle', e($i['vehicle'] ? $i['vehicle'] : '—')),
      array('E-way bill', e($i['eway_no'] ? $i['eway_no'] : '—')), array('Payment terms', e($c['terms'])))) ?>
  <?= tbl(array(array('t' => '#'), array('t' => 'Description', 'w' => 1), array('t' => 'Qty', 'n' => 1), array('t' => 'Taxable value', 'n' => 1)), array(array(1, e($i['items_text']), qty($i['qty']), money($i['taxable'])))) ?>
  <div class="tot"><div><span>Taxable value</span><span><?= money($i['taxable']) ?></span></div>
<?php if ($i['gst_pct'] > 0): ?>
    <div><span>CGST <?= e(qty($i['gst_pct'] / 2)) ?>%</span><span><?= money($i['gst_amount'] / 2) ?></span></div>
    <div><span>SGST <?= e(qty($i['gst_pct'] / 2)) ?>%</span><span><?= money($i['gst_amount'] / 2) ?></span></div>
<?php else: ?>
    <div><span>GST</span><span>Nil</span></div>
<?php endif; ?>
    <div class="g"><span>Total</span><span><?= money($i['total']) ?></span></div></div>
  <?= doc_sign('Received by') ?>
</div>
<div class="tools noprint" style="max-width:860px;margin:14px auto 0"><a class="btn" href="receipt_form.php?quotation_id=<?= (int) $i['quotation_id'] ?>">Add payment</a>
  <a class="btn ghost" href="quotation_view.php?id=<?= (int) $i['quotation_id'] ?>">Open <?= e($i['quote_no']) ?></a></div>
<?php include __DIR__ . '/includes/footer.php';
