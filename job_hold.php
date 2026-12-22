<?php
/** Boxkart · Job Work · Order Plan · put a job card on hold (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$j = jw_job($id);
if (!$j || $j['status'] === 'Dispatched') {
    flash('err', 'That job card cannot be put on hold.');
    redirect('order_plan.php');
}
$page = array('title' => 'Put ' . $j['job_no'] . ' on hold', 'crumb' => 'Job Work Management · Order Plan', 'active' => 'order');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Put ' . $j['job_no'] . ' on hold', $j['client'] . ' · ' . $j['work_name'] . '. A job card on hold shows in Delayed & on hold until it is released.') ?>
  <form method="post" action="job_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="hold"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_select('reason', 'Reason', lookup('hold_reason'), '', array('full' => 1, 'required' => 1)) ?>
      <?= f_area('detail', 'Detail', '', array('full' => 1, 'maxlength' => 160)) ?>
    </div>
    <?= form_foot('Hold job card', 'job_view.php?id=' . $id) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
