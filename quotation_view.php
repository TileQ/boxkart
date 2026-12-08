<?php
/** B360 · Job Work · Quotation · one quotation: source details, work items, totals and what can be done next */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$q = row('SELECT q.*, c.company, c.name AS contact, c.phone, p.name AS estimator FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id
           LEFT JOIN jw_people p ON p.id = q.estimator_id WHERE q.id = ?', array($id));
if (!$q) {
    flash('err', 'That quotation was not found.');
    redirect('quotations.php');
}
$items  = rows('SELECT i.*, (SELECT COUNT(*) FROM jw_work_type_routes r WHERE r.work_type_id = i.work_type_id) AS stages FROM jw_quotation_items i WHERE i.quotation_id = ? ORDER BY i.sort_order, i.id', array($id));
$panels = rows('SELECT * FROM jw_quotation_panels WHERE quotation_id = ? ORDER BY id', array($id));
$boxes  = rows('SELECT * FROM jw_quotation_boxes WHERE quotation_id = ? ORDER BY id', array($id));
$jobs   = jw_jobs('AND j.quotation_id = ?', array($id));
$recs   = rows('SELECT * FROM jw_receipts WHERE quotation_id = ? ORDER BY id DESC', array($id));
$g = jw_gst($q['amount'], $q['gst_pct']);
$received = 0;
foreach ($recs as $r) {
    if ($r['status'] === 'Cleared') {
        $received += $r['amount'];
    }
}
$wa = 'Quotation ' . $q['quote_no'] . ' from ' . setting('company_name', APP_NAME) . ' — ' . ($q['site'] ? $q['site'] . ' — ' : '') . 'Total ' . money($g['total']) . ' (incl. GST ' . qty($g['pct']) . '%).';
$wa_phone = preg_replace('/\D/', '', (string) $q['phone']);
if (strlen($wa_phone) === 10) {
    $wa_phone = '91' . $wa_phone;
}

$page = array('title' => $q['quote_no'], 'crumb' => 'Job Work Management · Quotation', 'active' => 'quote');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($q['quote_no']) ?></h2><p class="note"><a href="client_view.php?id=<?= (int) $q['client_id'] ?>" style="color:var(--green-dark);font-weight:600"><?= e($q['company']) ?></a> · <?= e($q['site'] ? $q['site'] : '—') ?></p></div>
    <div class="tools"><a class="btn ghost" href="quotations.php?tab=<?= strtolower($q['stage']) ?>">← Quotations</a>
<?php if (!$q['awaiting_estimate']): ?><a class="btn ghost" href="quotation_print.php?id=<?= $id ?>">Print / PDF</a><?php endif; ?></div>
  </div>
  <div style="margin-top:14px">
  <?= kv(array(array('Source', jw_src_pill($q['source'])), array('Approval', pill($q['approval'])), array('Stage', e($q['stage'])), array('Created', d($q['quote_date'])), array('Delivery', d($q['delivery_date'])))) ?>
  </div>

<?php if ($q['source'] === 'Cutlist Pro' && $panels):
    $sft = 0;
    $pcs = 0;
    $out = array();
    foreach ($panels as $p) {
        $a = jw_mm2sft($p['length_mm'], $p['width_mm'], $p['qty']);
        $sft += $a;
        $pcs += $p['qty'];
        $out[] = array(e($p['part']), qty($p['length_mm']), qty($p['width_mm']), (int) $p['qty'], e($p['material']), e($p['edge_band']), qty($a));
    }
    $waste = (float) setting('cut_wastage_pct', 15);
    echo sec('CUTLIST');
    echo tbl(array(array('t' => 'Part'), array('t' => 'L (mm)', 'n' => 1), array('t' => 'W (mm)', 'n' => 1), array('t' => 'Qty', 'n' => 1), array('t' => 'Material'), array('t' => 'Edge band'), array('t' => 'Area (sft)', 'n' => 1)), $out);
    echo '<div class="callout" style="margin-top:12px">' . (int) $pcs . ' panels · <b>' . qty($sft) . ' sft</b> · approx ' . (int) ceil($sft / (float) setting('sheet_sft', 32) / (1 - $waste / 100)) . ' sheets at ' . qty($waste) . '% wastage</div>';
endif;

if ($q['source'] === 'Box order' && $boxes):
    $out = array();
    foreach ($boxes as $b) {
        $out[] = array(e($b['box_code']), e($b['box_name']), e($b['finish']), (int) $b['qty'], money($b['rate']), money($b['amount']));
    }
    echo sec('BOXES ORDERED');
    echo tbl(array(array('t' => 'Code'), array('t' => 'Box'), array('t' => 'Finish'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out);
endif;

if ($q['source'] === 'Design upload'):
    echo sec('DESIGN UPLOAD');
    echo kv(array(
        array('File', $q['design_file'] ? '<a href="quotation_file.php?id=' . $id . '" style="color:var(--green-dark);font-weight:600">📎 ' . e($q['design_file_name']) . '</a>' : 'No file attached'),
        array('Scope note', e($q['design_scope'] ? $q['design_scope'] : '—')),
        array('Estimator', e($q['estimator'] ? $q['estimator'] : '—')),
        array('Estimate due', d($q['estimate_due'])),
        array('Status', $q['awaiting_estimate'] ? pill('Awaiting estimate') : pill('Priced', 'green')),
    ));
endif;

echo sec('WORK ITEMS');
if ($items) {
    $out = array();
    foreach ($items as $x) {
        $out[] = array(e($x['work_name']), e($x['material'] ? $x['material'] : '—'), e($x['size_text'] ? $x['size_text'] : '—'), qty($x['qty']), money($x['rate']), money($x['amount']), $x['stages'] ? (int) $x['stages'] . ' stages' : '—');
    }
    echo tbl(array(array('t' => 'Work Details'), array('t' => 'Item / Material'), array('t' => 'Area / Size'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Amount', 'n' => 1), array('t' => 'Route')), $out);
} else {
    echo '<p class="note">Not priced yet — the estimator has to convert the upload into line items.</p>';
}
?>
  <div class="callout" style="margin-top:14px">Sub total <?= money($q['amount']) ?> · GST <?= e(qty($g['pct'])) ?>% <?= money($g['gst']) ?> · <b>Total <?= money($g['total']) ?></b>
    <?php if ($q['amount'] > 0): ?> · Received <?= money($received) ?> · Balance <?= money($q['amount'] - $received) ?> (before GST)<?php endif; ?></div>

  <?= sec('ACTIONS') ?>
  <div class="tools">
<?php if ($q['awaiting_estimate']): ?>
    <a class="btn" href="quotation_form.php?id=<?= $id ?>">Enter estimate</a>
<?php elseif ($q['approval'] === 'Approved'): ?>
    <a class="btn" href="job_form.php?quotation_id=<?= $id ?>">Open job card</a>
    <a class="btn ghost" href="receipt_form.php?quotation_id=<?= $id ?>">Record receipt</a>
<?php else: ?>
    <?= post_button('quotation_action.php', array('do' => 'approve', 'id' => $id), 'Approve', 'btn', 'Approve ' . $q['quote_no'] . '?') ?>
<?php endif; ?>
<?php if (!$q['awaiting_estimate']): ?>
    <a class="btn ghost" target="_blank" rel="noopener" href="https://wa.me/<?= e($wa_phone) ?>?text=<?= rawurlencode($wa) ?>">Share on WhatsApp</a>
<?php endif; ?>
<?php if ($q['approval'] === 'Pending' && !$jobs && !$recs): ?>
    <?= post_button('quotation_action.php', array('do' => 'delete', 'id' => $id), 'Delete', 'btn danger', 'Delete ' . $q['quote_no'] . '? This cannot be undone.') ?>
<?php endif; ?>
  </div>

<?php if ($jobs):
    echo sec('JOB CARDS');
    $out = array();
    $hr = array();
    foreach ($jobs as $j) {
        $out[] = array(e($j['job_no']), e($j['work_name']), qty($j['qty']) . ' ' . e($j['uom']), pill($j['cur_stage']), bar($j['progress'], $j['status'] === 'Delayed'), pill($j['status']));
        $hr[] = 'job_view.php?id=' . (int) $j['id'];
    }
    echo tbl(array(array('t' => 'Job Card'), array('t' => 'Work'), array('t' => 'Qty', 'n' => 1), array('t' => 'Stage'), array('t' => 'Progress'), array('t' => 'Status')), $out, $hr);
endif;
if ($recs):
    echo sec('RECEIPTS');
    $out = array();
    foreach ($recs as $r) {
        $out[] = array(e($r['receipt_no']), d($r['receipt_date']), e($r['mode'] . ($r['reference'] ? ' · ' . $r['reference'] : '')), money($r['amount']), pill($r['status']));
    }
    echo tbl(array(array('t' => 'Receipt'), array('t' => 'Date'), array('t' => 'Mode'), array('t' => 'Amount', 'n' => 1), array('t' => 'Status')), $out);
endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
