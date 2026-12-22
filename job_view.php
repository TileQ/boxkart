<?php
/** Boxkart · Job Work · Order Plan · one job card: stages, material, dispatch and actions */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$j = jw_job($id);
if (!$j) {
    flash('err', 'That job card was not found.');
    redirect('order_plan.php');
}
$gi = rows('SELECT g.id, g.grn_no, i.material, i.uom, i.qty, i.ownership FROM jw_grn g JOIN jw_grn_items i ON i.grn_id = g.id WHERE g.job_id = ? ORDER BY g.id, i.id', array($id));
$dc = rows("SELECT d.*, (SELECT GROUP_CONCAT(item SEPARATOR ', ') FROM jw_dc_items WHERE dc_id = d.id) AS items FROM jw_dc d WHERE d.job_id = ? ORDER BY d.id", array($id));
$logs = rows('SELECT l.*, s.stage_name, u.name AS user FROM jw_job_stage_logs l JOIN jw_job_stages s ON s.id = l.job_stage_id LEFT JOIN users u ON u.id = l.user_id WHERE s.job_id = ? ORDER BY l.id DESC LIMIT 100', array($id));

$page = array('title' => $j['job_no'], 'crumb' => 'Job Work Management · Order Plan', 'active' => 'order');
include __DIR__ . '/includes/header.php';
echo cmat_note_html('job', (int) $id);
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($j['job_no']) ?></h2><p class="note"><a href="client_view.php?id=<?= (int) $j['client_id'] ?>" style="color:var(--green-dark);font-weight:600"><?= e($j['client']) ?></a> · <?= e($j['work_name']) ?> · from
      <a href="quotation_view.php?id=<?= (int) $j['quotation_id'] ?>" style="color:var(--green-dark);font-weight:600"><?= e($j['quote_no']) ?></a></p></div>
    <div class="tools"><a class="btn ghost" href="order_plan.php">← Order Plan</a></div>
  </div>
  <div class="steps">
<?php foreach ($j['stages'] as $s): ?>
    <span class="stp <?= $s['status'] === 'Completed' ? 'done' : ($s['status'] === 'In progress' ? 'now' : '') ?>"><?= e($s['stage_name']) ?></span>
<?php endforeach; ?>
  </div>
  <div style="margin-top:16px">
  <?= kv(array(
      array('Status', pill($j['status']) . ($j['hold_reason'] ? ' — ' . e($j['hold_reason']) : '')),
      array('Work type', e(($j['wt_code'] ? $j['wt_code'] . ' · ' : '') . $j['work_name'])),
      array('Quantity', qty($j['qty']) . ' ' . e($j['uom'])),
      array('Started', d($j['start_date'])),
      array('Target', d($j['target_date'])),
      array('Standard TAT', $j['tat_days'] ? (int) $j['tat_days'] . ' days' : '—'),
      array('Progress', bar($j['progress'], $j['status'] === 'Delayed')),
      array('Shop floor instructions', e($j['notes'] ? $j['notes'] : '—')),
  )) ?>
<?php if ($j['credit_override']): ?>
  <div class="flash warn">Released over the credit limit. Override reason: <?= e($j['credit_override']) ?></div>
<?php endif; ?>
  </div>

  <?= sec('STAGE-WISE PROGRESS') ?>
<?php
$out = array();
foreach ($j['stages'] as $s) {
    $out[] = array(e($s['stage_name']), qty($s['planned_qty']), qty($s['done_qty']), qty($s['planned_qty'] - $s['done_qty']), qty($s['rejected_qty']), e($s['operator'] ? $s['operator'] : '—'),
        d($s['completed_on']), pill($s['status']), '<a class="mini" href="job_stage.php?id=' . $id . '&stage=' . (int) $s['id'] . '">Enter qty</a>');
}
echo tbl(array(array('t' => 'Stage'), array('t' => 'Planned', 'n' => 1), array('t' => 'Done', 'n' => 1), array('t' => 'Pending', 'n' => 1), array('t' => 'Rejected', 'n' => 1), array('t' => 'Operator'),
    array('t' => 'Completed on'), array('t' => 'Status'), array('t' => 'Update')), $out);

echo sec('MATERIAL ISSUED');
$out = array();
$last = '';
foreach ($gi as $g) {
    $first = $g['grn_no'] !== $last;
    $last = $g['grn_no'];
    $out[] = array($first ? '<a href="grn_view.php?id=' . (int) $g['id'] . '" style="color:var(--green-dark);font-weight:600">' . e($g['grn_no']) . '</a>' : '↳', e($g['material']), e($g['uom']), qty($g['qty']), pill($g['ownership']));
}
echo tbl(array(array('t' => 'GRN'), array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Qty', 'n' => 1), array('t' => 'Ownership')), $out, null, 'No material issued yet.');

echo sec('DISPATCH');
$out = array();
$hr = array();
foreach ($dc as $x) {
    $out[] = array(e($x['dc_no']), d($x['dc_date']), e($x['items']), pill($x['dc_type']), pill($x['status']));
    $hr[] = 'dc_view.php?id=' . (int) $x['id'];
}
echo tbl(array(array('t' => 'DC'), array('t' => 'Date'), array('t' => 'Items', 'w' => 1), array('t' => 'Type'), array('t' => 'Status')), $out, $hr, 'Not dispatched.');
?>
  <?= sec('ACTIONS') ?>
  <div class="tools">
<?php if ($j['status'] !== 'Dispatched'): ?><a class="btn" href="job_stage.php?id=<?= $id ?>">Update stage</a><?php endif; ?>
    <a class="btn ghost" href="grn_form.php?job_id=<?= $id ?>">+ Inward (GRN)</a>
    <a class="btn ghost" href="dc_form.php?job_id=<?= $id ?>">+ Outward (DC)</a>
<?php if ($j['hold_reason']): ?>
    <?= post_button('job_action.php', array('do' => 'release', 'id' => $id), 'Release hold', 'btn ghost') ?>
<?php elseif ($j['status'] !== 'Dispatched'): ?>
    <a class="btn ghost" href="job_hold.php?id=<?= $id ?>">Put on hold</a>
<?php endif; ?>
  </div>

<?php if ($logs):
    echo sec('UPDATE HISTORY');
    $out = array();
    foreach ($logs as $l) {
        $out[] = array(d($l['log_date']), e($l['stage_name']), qty($l['done_qty']), qty($l['rejected_qty']), e($l['operator'] ? $l['operator'] : '—'), e($l['remarks'] ? $l['remarks'] : '—'), e($l['user'] ? $l['user'] : '—'));
    }
    echo tbl(array(array('t' => 'Date'), array('t' => 'Stage'), array('t' => 'Done (total)', 'n' => 1), array('t' => 'Rejected', 'n' => 1), array('t' => 'Operator'), array('t' => 'Remarks', 'w' => 1), array('t' => 'Entered by')), $out);
endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
