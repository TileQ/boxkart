<?php
/** Boxkart · Job Work · Quotation · raise an invoice against a delivery challan (the form) */
require __DIR__ . '/includes/init.php';

$dc_id = (int) get('dc_id');
$d = row("SELECT d.*, j.job_no, j.quotation_id, q.quote_no, q.amount, q.gst_pct, c.company,
                 (SELECT GROUP_CONCAT(item SEPARATOR ', ') FROM jw_dc_items WHERE dc_id = d.id) AS items,
                 (SELECT COALESCE(SUM(qty), 0) FROM jw_dc_items WHERE dc_id = d.id) AS tqty
            FROM jw_dc d JOIN jw_jobs j ON j.id = d.job_id JOIN jw_quotations q ON q.id = j.quotation_id JOIN jw_clients c ON c.id = d.client_id WHERE d.id = ?", array($dc_id));
if (!$d || $d['invoice_id'] || in_array($d['dc_type'], array('Return', 'Scrap'), true)) {
    flash('err', 'That challan cannot be billed: it is already billed, or it is a return or scrap challan.');
    redirect('quotations.php?tab=dcs');
}
$billed = (float) val('SELECT COALESCE(SUM(taxable), 0) FROM jw_invoices WHERE quotation_id = ?', array($d['quotation_id']));
$remaining = max(0, $d['amount'] - $billed);

$page = array('title' => 'Raise invoice against ' . $d['dc_no'], 'crumb' => 'Job Work Management · Quotation', 'active' => 'quote');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Raise invoice against ' . $d['dc_no'], 'Billing a delivery challan. Bill what was actually dispatched, not what was quoted — part dispatches bill part value.') ?>
  <div class="callout">Quotation <?= e($d['quote_no']) ?> is <?= money($d['amount']) ?> before GST · already invoiced <?= money($billed) ?> · not yet invoiced <b><?= money($remaining) ?></b>.</div>
  <form method="post" action="invoice_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="dc_id" value="<?= $dc_id ?>">
    <div class="form">
      <?= f_input('q_show', 'Quotation', $d['quote_no'], array('readonly' => 1)) ?>
      <?= f_input('c_show', 'Client', $d['company'], array('readonly' => 1)) ?>
      <?= f_input('items_text', 'Items', $d['items'], array('full' => 1, 'maxlength' => 480, 'required' => 1)) ?>
      <?= f_input('qty', 'Dispatched qty', qty($d['tqty']), array('type' => 'number', 'step' => 'any', 'min' => 0)) ?>
      <?= f_input('taxable', 'Taxable value (₹)', qty($remaining), array('type' => 'number', 'step' => 'any', 'min' => 0.01, 'required' => 1)) ?>
      <?= f_select('gst_pct', 'GST', array('18' => '18%', '12' => '12%', '5' => '5%', '0' => 'Nil'), (string) (int) $d['gst_pct'], array('assoc' => 1)) ?>
      <?= f_input('invoice_date', 'Invoice date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('eway_no', 'E-way bill no.', '', array('placeholder' => 'Optional', 'maxlength' => 40)) ?>
    </div>
    <?= form_foot('Raise invoice', 'dc_view.php?id=' . $dc_id) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
