<?php
/** Boxkart · Job Work · Material · one GRN, laid out to print */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$g = row('SELECT g.*, j.job_no, j.work_name FROM jw_grn g JOIN jw_jobs j ON j.id = g.job_id WHERE g.id = ?', array($id));
if (!$g) {
    flash('err', 'That GRN was not found.');
    redirect('material.php');
}
$c = row('SELECT * FROM jw_clients WHERE id = ?', array($g['client_id']));
$items = rows('SELECT * FROM jw_grn_items WHERE grn_id = ? ORDER BY id', array($id));
$t = 0;
$out = array();
foreach ($items as $n => $i) {
    $t += $i['qty'];
    $out[] = array($n + 1, e($i['material']), e($i['uom']), qty($i['qty']), pill($i['ownership']));
}
$page = array('title' => $g['grn_no'], 'crumb' => 'Job Work Management · Material In / Out', 'active' => 'material');
include __DIR__ . '/includes/header.php';
echo doc_bar('material.php?tab=grn', '← Inward by GRN');
?>
<div class="doc">
  <?= doc_head('GOODS RECEIPT NOTE', array(array('GRN No.', $g['grn_no']), array('Received on', d($g['grn_date'])))) ?>
  <?= doc_party('RECEIVED FROM / FOR', $c, array(array('Job card', '<a href="job_view.php?id=' . (int) $g['job_id'] . '">' . e($g['job_no'] . ' · ' . $g['work_name']) . '</a>'), array('Store location', e($g['location'] ? $g['location'] : '—')),
      array('Client DC / PO ref', e($g['ref_no'] ? $g['ref_no'] : '—')), array('Received by', e($g['received_by'] ? $g['received_by'] : '—')), array('Line items', count($items)), array('Total quantity', qty($t)))) ?>
  <div class="sec">ITEMS RECEIVED</div>
  <?= tbl(array(array('t' => '#'), array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Qty', 'n' => 1), array('t' => 'Ownership')), $out) ?>
  <?= doc_sign('Delivered by') ?>
</div>
<div class="tools noprint" style="max-width:860px;margin:14px auto 0"><a class="btn" href="grn_form.php?job_id=<?= (int) $g['job_id'] ?>">New inward</a><a class="btn ghost" href="dc_form.php?job_id=<?= (int) $g['job_id'] ?>">Outward for this job card</a></div>
<?php include __DIR__ . '/includes/footer.php';
