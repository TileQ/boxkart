<?php
/** Boxkart · Job Work · Material · one delivery challan, laid out to print */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$d = row('SELECT d.*, j.job_no, j.work_name, q.quote_no, q.id AS quotation_id, inv.invoice_no FROM jw_dc d JOIN jw_jobs j ON j.id = d.job_id JOIN jw_quotations q ON q.id = j.quotation_id
           LEFT JOIN jw_invoices inv ON inv.id = d.invoice_id WHERE d.id = ?', array($id));
if (!$d) {
    flash('err', 'That delivery challan was not found.');
    redirect('material.php?tab=dc');
}
$c = row('SELECT * FROM jw_clients WHERE id = ?', array($d['client_id']));
$items = rows('SELECT * FROM jw_dc_items WHERE dc_id = ? ORDER BY id', array($id));
$t = 0;
$out = array();
foreach ($items as $n => $i) {
    $t += $i['qty'];
    $out[] = array($n + 1, e($i['item']), e($i['uom']), qty($i['qty']), pill($i['item_type']));
}
$nobill = in_array($d['dc_type'], array('Return', 'Scrap'), true);
$page = array('title' => $d['dc_no'], 'crumb' => 'Job Work Management · Material In / Out', 'active' => 'material');
include __DIR__ . '/includes/header.php';
echo doc_bar('material.php?tab=dc', '← Outward by DC');
?>
<div class="doc">
  <?= doc_head('DELIVERY CHALLAN', array(array('DC No.', $d['dc_no']), array('Dispatched on', d($d['dc_date'])))) ?>
  <?= doc_party('DELIVER TO', $c, array(array('Job card', '<a href="job_view.php?id=' . (int) $d['job_id'] . '">' . e($d['job_no'] . ' · ' . $d['work_name']) . '</a>'), array('Quotation', e($d['quote_no'])),
      array('Type', pill($d['dc_type'])), array('Vehicle', e($d['vehicle'] ? $d['vehicle'] : '—')), array('Dispatched by', e($d['dispatched_by'] ? $d['dispatched_by'] : '—')), array('Delivery', pill($d['status'])),
      array('Billing', $nobill ? 'Not billable' : ($d['invoice_id'] ? 'Billed · ' . e($d['invoice_no']) : 'Unbilled')), array('Total quantity', qty($t)))) ?>
  <div class="sec">ITEMS DISPATCHED</div>
  <?= tbl(array(array('t' => '#'), array('t' => 'Item'), array('t' => 'UOM'), array('t' => 'Qty', 'n' => 1), array('t' => 'Type')), $out) ?>
  <?= doc_sign('Received in good condition') ?>
</div>
<div class="tools noprint" style="max-width:860px;margin:14px auto 0">
<?php if (!$nobill && !$d['invoice_id']): ?><a class="btn" href="invoice_form.php?dc_id=<?= $id ?>">Raise invoice</a><?php endif; ?>
<?php if ($d['invoice_id']): ?><a class="btn ghost" href="invoice_view.php?id=<?= (int) $d['invoice_id'] ?>">View invoice <?= e($d['invoice_no']) ?></a><?php endif; ?>
<?php if ($d['status'] !== 'Delivered'): ?><?= post_button('material_action.php', array('do' => 'delivered', 'id' => $id), 'Mark delivered', 'btn ghost', 'Mark ' . $d['dc_no'] . ' as delivered?') ?><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
