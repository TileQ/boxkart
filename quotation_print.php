<?php
/** Boxkart · Job Work · Quotation · the printed quotation (print it, or save it as a PDF from the print window) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$q = row('SELECT * FROM jw_quotations WHERE id = ?', array($id));
if (!$q || $q['awaiting_estimate']) {
    flash('err', 'That quotation cannot be printed yet.');
    redirect('quotations.php');
}
$c = row('SELECT * FROM jw_clients WHERE id = ?', array($q['client_id']));
$items = rows('SELECT * FROM jw_quotation_items WHERE quotation_id = ? ORDER BY sort_order, id', array($id));
$boxes = rows('SELECT * FROM jw_quotation_boxes WHERE quotation_id = ? ORDER BY id', array($id));

$page = array('title' => 'Quotation ' . $q['quote_no'], 'crumb' => 'Job Work Management · Quotation', 'active' => 'quote');
include __DIR__ . '/includes/header.php';
echo doc_bar('quotation_view.php?id=' . $id, '← ' . $q['quote_no']);
?>
<div class="doc">
  <?= doc_head('QUOTATION', array(array('No.', $q['quote_no']), array('Date', d($q['quote_date'])), array('Delivery', d($q['delivery_date'])))) ?>
  <?= doc_party('QUOTATION FOR', $c, array(array('Site', e($q['site'] ? $q['site'] : '—')), array('Payment terms', e($c['terms'])), array('Prepared as', e($q['source'])))) ?>
<?php
$out = array();
foreach ($items as $n => $x) {
    $out[] = array($n + 1, e($x['work_name']), e($x['material'] ? $x['material'] : '—'), e($x['size_text'] ? $x['size_text'] : '—'), qty($x['qty']), money($x['rate']), money($x['amount']));
}
echo tbl(array(array('t' => '#'), array('t' => 'Work details'), array('t' => 'Item / material'), array('t' => 'Area / size'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out);
if ($boxes) {
    $out = array();
    foreach ($boxes as $b) {
        $out[] = array(e($b['box_code']), e($b['box_name']), e($b['finish']), (int) $b['qty'], money($b['rate']), money($b['amount']));
    }
    echo '<div class="sec">BOXES IN THIS QUOTATION</div>' . tbl(array(array('t' => 'Code'), array('t' => 'Box'), array('t' => 'Finish'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out);
}
echo doc_totals($q['amount'], $q['gst_pct']);
?>
  <p class="note" style="margin-top:18px;max-width:none">Rates are for the work and quantities shown above. A change in size, quantity or specification changes the amount.</p>
  <?= doc_sign('Accepted by (client)') ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
