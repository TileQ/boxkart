<?php
/** Boxkart · Job Work · Clients · one client: quotations, job cards, invoices, material, challans and payments */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$c = jw_client($id);
if (!$c) {
    flash('err', 'That client was not found.');
    redirect('clients.php');
}
$qs = rows('SELECT * FROM jw_quotations WHERE client_id = ? ORDER BY id DESC', array($id));
$js = jw_jobs('AND j.client_id = ?', array($id));
$iv = rows('SELECT i.*, q.quote_no FROM jw_invoices i JOIN jw_quotations q ON q.id = i.quotation_id WHERE i.client_id = ? ORDER BY i.id DESC', array($id));
$gi = rows('SELECT g.id, g.grn_no, g.grn_date, i.material, i.uom, i.qty, i.ownership FROM jw_grn g JOIN jw_grn_items i ON i.grn_id = g.id WHERE g.client_id = ? ORDER BY g.id DESC, i.id', array($id));
$dc = rows("SELECT d.*, (SELECT GROUP_CONCAT(item SEPARATOR ', ') FROM jw_dc_items WHERE dc_id = d.id) AS items, (SELECT COALESCE(SUM(qty), 0) FROM jw_dc_items WHERE dc_id = d.id) AS tqty,
                   inv.invoice_no FROM jw_dc d LEFT JOIN jw_invoices inv ON inv.id = d.invoice_id WHERE d.client_id = ? ORDER BY d.id DESC", array($id));
$rs = rows('SELECT r.*, q.quote_no FROM jw_receipts r LEFT JOIN jw_quotations q ON q.id = r.quotation_id WHERE r.client_id = ? ORDER BY r.id DESC', array($id));

$page = array('title' => $c['company'], 'crumb' => 'Job Work Management · Clients', 'active' => 'clients');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($c['company']) ?></h2><p class="note"><?= e($c['client_no']) ?> · <?= e($c['name']) ?> · <?= e($c['phone']) ?></p></div>
    <div class="tools"><a class="btn ghost" href="clients.php">← All clients</a><a class="btn ghost" href="client_form.php?id=<?= $id ?>">Edit</a>
      <a class="btn ghost" href="receipt_form.php?client_id=<?= $id ?>">+ Record receipt</a><a class="btn" href="quotation_new.php?client_id=<?= $id ?>">+ Create quotation</a></div>
  </div>
  <?= stats(array(array('Quoted', money($c['quoted'])), array('Received', money($c['received'])), array('Balance', money($c['balance'])), array('Credit limit', money($c['credit_limit'])), array('Available', money($c['available'])))) ?>
  <div style="margin-top:16px">
<?php $__lead = row('SELECT l.id, l.lead_no, s.name AS stage FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE l.client_id = ? ORDER BY l.id LIMIT 1', array($id)); ?>
  <?= kv(array(array('GSTIN', e($c['gstin'] ? $c['gstin'] : '—')), array('Terms', e($c['terms'])), array('Oldest due', pill($c['age'])),
      array('Credit', $c['over_limit'] ? pill('Needs approval') . ' balance is above the limit' : pill('Yes') . ' job cards can be released'), array('Address', e($c['address'] ? $c['address'] : '—')), array('Came from', $__lead ? '<a href="lead_view.php?id=' . (int) $__lead['id'] . '" style="color:var(--green-dark);font-weight:600">Lead ' . e($__lead['lead_no']) . '</a> · stage ' . e($__lead['stage']) : 'Added directly'))) ?>
  </div>

  <?= sec('QUOTATIONS') ?>
<?php
$out = array();
$hr = array();
foreach ($qs as $q) {
    $out[] = array(e($q['quote_no']), e($q['site']), d($q['quote_date']), $q['awaiting_estimate'] ? pill('Awaiting estimate') : money($q['amount']), pill($q['approval']), e($q['stage']));
    $hr[] = 'quotation_view.php?id=' . (int) $q['id'];
}
echo tbl(array(array('t' => 'No.'), array('t' => 'Site'), array('t' => 'Date'), array('t' => 'Amount', 'n' => 1), array('t' => 'Approval'), array('t' => 'Stage')), $out, $hr, 'None yet.');

echo sec('JOB CARDS');
$out = array();
$hr = array();
foreach ($js as $j) {
    $out[] = array(e($j['job_no']), e($j['work_name']), pill($j['cur_stage']), bar($j['progress'], $j['status'] === 'Delayed'), pill($j['status']));
    $hr[] = 'job_view.php?id=' . (int) $j['id'];
}
echo tbl(array(array('t' => 'Job Card'), array('t' => 'Work'), array('t' => 'Stage'), array('t' => 'Progress'), array('t' => 'Status')), $out, $hr, 'None yet.');

echo sec('INVOICES');
$out = array();
$hr = array();
foreach ($iv as $i) {
    $out[] = array(e($i['invoice_no']), e($i['quote_no']), d($i['invoice_date']), money($i['taxable']), money($i['gst_amount']), money($i['total']));
    $hr[] = 'invoice_view.php?id=' . (int) $i['id'];
}
echo tbl(array(array('t' => 'Invoice'), array('t' => 'Quotation'), array('t' => 'Date'), array('t' => 'Taxable', 'n' => 1), array('t' => 'GST', 'n' => 1), array('t' => 'Total', 'n' => 1)), $out, $hr, 'None yet.');

echo sec('MATERIAL INWARD');
$out = array();
$last = '';
foreach ($gi as $g) {
    $first = $g['grn_no'] !== $last;
    $last = $g['grn_no'];
    $out[] = array($first ? '<a href="grn_view.php?id=' . (int) $g['id'] . '" style="color:var(--green-dark);font-weight:600">' . e($g['grn_no']) . '</a>' : '↳', $first ? d($g['grn_date']) : '', e($g['material']), qty($g['qty']) . ' ' . e($g['uom']), pill($g['ownership']));
}
echo tbl(array(array('t' => 'GRN'), array('t' => 'Date'), array('t' => 'Material'), array('t' => 'Qty', 'n' => 1), array('t' => 'Ownership')), $out, null, 'None yet.');

echo sec('DC / OUTWARD');
$out = array();
$hr = array();
foreach ($dc as $x) {
    $out[] = array(e($x['dc_no']), d($x['dc_date']), e($x['items']), qty($x['tqty']), pill($x['dc_type']),
        in_array($x['dc_type'], array('Return', 'Scrap'), true) ? '—' : ($x['invoice_no'] ? pill('Billed') . ' ' . e($x['invoice_no']) : pill('Unbilled')));
    $hr[] = 'dc_view.php?id=' . (int) $x['id'];
}
echo tbl(array(array('t' => 'DC'), array('t' => 'Date'), array('t' => 'Items', 'w' => 1), array('t' => 'Qty', 'n' => 1), array('t' => 'Type'), array('t' => 'Billing')), $out, $hr, 'None yet.');

echo sec('PAYMENTS');
$out = array();
foreach ($rs as $x) {
    $out[] = array(e($x['receipt_no']), d($x['receipt_date']), e($x['quote_no'] ? $x['quote_no'] : '—'), e($x['mode'] . ($x['reference'] ? ' · ' . $x['reference'] : '')), money($x['amount']), pill($x['status']));
}
echo tbl(array(array('t' => 'No.'), array('t' => 'Date'), array('t' => 'Against'), array('t' => 'Mode'), array('t' => 'Amount', 'n' => 1), array('t' => 'Status')), $out, null, 'None yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
