<?php
/** B360 · Quotes and invoices · one quotation or invoice: totals, what can be done next, payments and history */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$d = com_doc($id);
if (!$d) {
    flash('err', 'That document was not found.');
    redirect('com_quotations.php');
}
$q = $d['kind'] === 'q';
$st = $d['st'];
$T = $d['T'];
$name = $d['doc_no'] ? $d['doc_no'] : 'Draft';
$bal = max(0, $T['total'] - $d['paid']);
$logs = rows('SELECT * FROM com_doc_logs WHERE doc_id = ? ORDER BY id DESC', array($id));
$from = $d['from_doc_id'] ? row('SELECT id, doc_no FROM com_docs WHERE id = ?', array($d['from_doc_id'])) : null;
$inv = $d['invoice_doc_id'] ? row('SELECT id, doc_no FROM com_docs WHERE id = ?', array($d['invoice_doc_id'])) : null;
$ph = preg_replace('/\D/', '', (string) $d['phone']);
if (strlen($ph) === 10) {
    $ph = '91' . $ph;
}
$wa = setting('company_name', APP_NAME) . ': ' . ($q ? 'Quotation ' : 'Invoice ') . $name . ($d['title'] ? ' (' . $d['title'] . ')' : '') . ' — ' . com_money($T['total']) . ', ' . ($q ? 'valid until ' . d($d['valid_until']) : 'due ' . d($d['due_date'])) . '.';
$act = function ($do, $label, $class = 'btn ghost', $extra = array(), $confirm = '') use ($id) {
    return post_button('com_action.php', array_merge(array('do' => $do, 'id' => $id), $extra), $label, $class, $confirm);
};

$page = array('title' => $name, 'crumb' => 'Quotes and invoices', 'active' => $q ? 'cqm' : 'cim');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><p class="note" style="margin:0"><a href="client_view.php?id=<?= (int) $d['client_id'] ?>" style="color:var(--green-dark);font-weight:600"><?= e($d['company']) ?></a> · <?= e($d['client_no']) ?></p>
      <h2><?= e($name) ?> <?= com_pill($d['kind'], $st) ?></h2><p class="note"><?= e($d['title'] ? $d['title'] : '—') ?><?= $d['project_ref'] ? ' · ' . e($d['project_ref']) : '' ?></p></div>
    <div class="tools"><a class="btn ghost" href="<?= $q ? 'com_quotations.php' : 'com_invoices.php' ?>">← <?= $q ? 'Quotations' : 'Invoices' ?></a></div>
  </div>
<?php
$tiles = array(array('Total', com_money($T['total'])), array($q ? 'Valid until' : 'Due', d($q ? $d['valid_until'] : $d['due_date'])));
if (!$q) {
    $tiles[] = array('Paid', com_money($d['paid']));
    $tiles[] = array('Balance', com_money($bal));
}
$tiles[] = array('Lines', count($d['lines']));
$tiles[] = array('Made by', $d['made_by'] ? $d['made_by'] : '—');
echo stats($tiles);
if ($q && $d['decided_status']): ?>
  <div class="callout"><b><?= $d['decided_status'] === 'accepted' ? 'Accepted' : 'Rejected' ?></b> by <?= e($d['decided_by']) ?> on <?= d($d['decided_at']) ?>.<?php if ($inv): ?> Invoiced as <a href="com_view.php?id=<?= (int) $inv['id'] ?>" style="font-weight:700;text-decoration:underline"><?= e($inv['doc_no'] ? $inv['doc_no'] : 'a draft invoice') ?></a>.<?php endif; ?></div>
<?php endif;
if ($from): ?>
  <div class="callout">Made from quotation <a href="com_view.php?id=<?= (int) $from['id'] ?>" style="font-weight:700;text-decoration:underline"><?= e($from['doc_no']) ?></a>.</div>
<?php endif; ?>

  <?= sec('ACTIONS') ?>
  <div class="tools">
    <a class="btn" href="com_print.php?id=<?= $id ?>">View / PDF</a>
<?php if ($q):
    if (in_array($st, array('draft', 'revise', 'submitted', 'review', 'expired'), true)): ?>
    <a class="btn ghost" href="com_edit.php?id=<?= $id ?>"><?= $st === 'revise' ? 'Revise' : 'Edit' ?></a>
<?php endif;
    if (in_array($st, array('submitted', 'review', 'revise', 'expired'), true)): ?>
    <?= $act('mark', 'Mark accepted', 'btn ghost', array('to' => 'accepted'), 'Mark ' . $name . ' as accepted by the client?') ?>
    <?= $act('mark', 'Mark rejected', 'btn ghost', array('to' => 'rejected'), 'Mark ' . $name . ' as rejected?') ?>
<?php if ($st !== 'revise'): ?><?= $act('mark', 'Client asked for a revision', 'btn ghost', array('to' => 'revise')) ?><?php endif; ?>
<?php endif;
    if ($st === 'accepted' && !$d['invoice_doc_id']): ?>
    <a class="btn" href="com_edit.php?kind=i&from=<?= $id ?>">Create invoice from it</a>
<?php endif;
else:
    if ($st === 'draft'): ?>
    <a class="btn ghost" href="com_edit.php?id=<?= $id ?>">Edit</a>
<?php endif;
    if ($d['status'] === 'generated' && $st !== 'paid'): ?>
    <?= $act('send', 'Send to the client', 'btn') ?>
<?php endif;
    if (!in_array($st, array('draft', 'cancelled', 'paid'), true) && $d['paid'] <= 0): ?>
    <?= $act('cancel', 'Cancel invoice', 'btn danger', array(), 'Cancel ' . $name . '? This cannot be undone.') ?>
<?php endif;
endif; ?>
    <a class="btn ghost" href="com_edit.php?kind=<?= $d['kind'] ?>&copy=<?= $id ?>">Duplicate</a>
<?php if ($d['doc_no'] && $ph): ?><a class="btn ghost" target="_blank" rel="noopener" href="https://wa.me/<?= e($ph) ?>?text=<?= rawurlencode($wa) ?>">Tell the client on WhatsApp</a><?php endif; ?>
<?php if ($d['status'] === 'draft'): ?><?= $act('delete', 'Delete draft', 'btn danger', array(), 'Delete this draft?') ?><?php endif; ?>
  </div>

<?php if (!$q && !in_array($st, array('draft', 'cancelled', 'paid'), true)): ?>
  <?= sec('RECORD A PAYMENT') ?>
  <form method="post" action="com_action.php" style="max-width:860px">
    <?= csrf_field() ?><input type="hidden" name="do" value="pay"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="grid3">
      <?= f_input('amount', 'Amount ₹', qty($bal), array('required' => 1, 'attr' => 'inputmode="decimal"')) ?>
      <?= f_select('mode', 'Mode', array('NEFT', 'RTGS', 'IMPS', 'UPI', 'Cheque', 'Cash'), '') ?>
      <?= f_input('reference', 'Reference / UTR', '', array('maxlength' => 40)) ?>
      <?= f_input('pay_date', 'Date', today(), array('type' => 'date', 'required' => 1, 'max' => today())) ?>
    </div>
    <div style="margin-top:10px"><button class="btn" type="submit">Record payment</button></div>
  </form>
<?php endif; ?>

  <?= sec('LINES') ?>
<?php
$types = com_line_types();
$out = array();
foreach ($T['rows'] as $i => $x) {
    $l = $x['l'];
    $out[] = array($i + 1, e($types[$l['ltype']]), e($l['description']), e($l['hsn']), e(qty($l['qty']) . ' ' . $l['unit']), com_money($l['rate']), $l['disc_pct'] > 0 ? e(qty($l['disc_pct'])) . '%' : '—', e(qty($l['gst_pct'])) . '%', com_money($x['tax'] + $x['g']));
}
echo tbl(array(array('t' => '#'), array('t' => 'Type'), array('t' => 'Description', 'w' => 1), array('t' => 'HSN/SAC'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Disc.', 'n' => 1), array('t' => 'GST', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out, null, 'No lines yet.');
?>
  <div class="callout">Sub-total <?= com_money($T['sub']) ?><?= $T['dAmt'] > 0 ? ' · Discount − ' . com_money($T['dAmt']) : '' ?> · Taxable <?= com_money($T['taxable']) ?> ·
    <?= $T['inter'] ? 'IGST ' . com_money($T['igst']) : 'CGST ' . com_money($T['cgst']) . ' · SGST ' . com_money($T['sgst']) ?><?= $T['round'] != 0 ? ' · Round off ' . com_money($T['round']) : '' ?> · <b>Total <?= com_money($T['total']) ?></b></div>

<?php if (!$q && $d['pays']):
    echo sec('PAYMENTS RECEIVED');
    $out = array();
    foreach ($d['pays'] as $p) {
        $out[] = array(d($p['pay_date']), e($p['mode']), e($p['reference'] ? $p['reference'] : '—'), com_money($p['amount']), e($p['by_name']));
    }
    echo tbl(array(array('t' => 'Date'), array('t' => 'Mode'), array('t' => 'Reference'), array('t' => 'Amount', 'n' => 1), array('t' => 'Recorded by')), $out);
endif;
echo sec('HISTORY');
$out = array();
foreach ($logs as $g) {
    $out[] = array(e(date('d-m-Y H:i', strtotime($g['logged_at']))), e($g['note']), e($g['who']));
}
echo tbl(array(array('t' => 'When'), array('t' => 'What', 'w' => 1), array('t' => 'Who')), $out, null, 'Nothing yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
