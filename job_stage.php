<?php
/** Boxkart · Job Work · Order Plan · enter the quantity completed at a stage (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$j = jw_job($id);
if (!$j) {
    flash('err', 'That job card was not found.');
    redirect('order_plan.php');
}
// the stage asked for, or the first one that is not complete
$cur = null;
$sid = (int) get('stage');
foreach ($j['stages'] as $s) {
    if ($sid ? ((int) $s['id'] === $sid) : ($s['done_qty'] < $s['planned_qty'])) {
        $cur = $s;
        break;
    }
}
if (!$cur) {
    $cur = $j['stages'] ? $j['stages'][0] : null;
}
if (!$cur) {
    flash('err', 'This job card has no stages.');
    redirect('job_view.php?id=' . $id);
}
$prev = null;
foreach ($j['stages'] as $s) {
    if ($s['sort_order'] < $cur['sort_order']) {
        $prev = $s;
    }
}
$note = 'Planned ' . qty($cur['planned_qty']) . ' ' . $j['uom'] . ', done so far ' . qty($cur['done_qty']) . '. '
    . ($prev && $prev['done_qty'] < $prev['planned_qty'] ? '⚠ ' . $prev['stage_name'] . ' is still open — completed quantity here cannot exceed ' . qty($prev['done_qty']) . '.' : 'Enter the cumulative quantity completed at this stage.');
$stage_opts = array();
foreach ($j['stages'] as $s) {
    $stage_opts[$s['id']] = $s['stage_name'] . ' (' . qty($s['done_qty']) . ' / ' . qty($s['planned_qty']) . ')';
}
$ops = people('operator');
if ($cur['operator'] && !in_array($cur['operator'], $ops, true)) {
    $ops[] = $cur['operator'];
}

$page = array('title' => $j['job_no'] . ' — update ' . $cur['stage_name'], 'crumb' => 'Job Work Management · Order Plan', 'active' => 'order');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($j['job_no'] . ' — update ' . $cur['stage_name'], $note) ?>
  <form method="get" action="job_stage.php" style="margin-top:16px">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form"><?= f_select('stage', 'Stage', $stage_opts, $cur['id'], array('assoc' => 1, 'attr' => 'data-autosubmit')) ?></div>
  </form>
  <form method="post" action="job_action.php" style="margin-top:12px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="stage"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="stage_id" value="<?= (int) $cur['id'] ?>">
    <div class="form">
      <?= f_input('done', 'Quantity completed (' . $j['uom'] . ') — total so far', qty($cur['done_qty']), array('type' => 'number', 'step' => 'any', 'min' => 0, 'max' => qty($cur['planned_qty']), 'required' => 1)) ?>
      <?= f_select('operator', 'Operator / team', $ops, $cur['operator'], array('blank' => '— choose —')) ?>
      <?= f_input('log_date', 'Date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('rejected', 'Rejected qty (total so far)', qty($cur['rejected_qty']), array('type' => 'number', 'step' => 'any', 'min' => 0)) ?>
      <?= f_area('remarks', 'Remarks', '', array('full' => 1, 'placeholder' => 'Shortage, rework, machine breakdown', 'maxlength' => 250)) ?>
    </div>
    <?= form_foot('Save update', 'job_view.php?id=' . $id) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
