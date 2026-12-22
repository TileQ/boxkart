<?php
/** Boxkart · Job Work · Leads · mark a lead as lost (the form). A loss reason is mandatory. */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = jw_leads('AND l.id = ?', array($id));
if (!$r || $r[0]['closed']) {
    flash('err', 'That lead is not open.');
    redirect('leads.php');
}
$l = $r[0];
$page = array('title' => 'Mark ' . $l['lead_no'] . ' as lost', 'crumb' => 'Job Work Management · Leads', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Mark ' . $l['lead_no'] . ' as lost', 'Loss reason is mandatory — it is what makes the source and conversion report useful.') ?>
  <form method="post" action="lead_action.php" style="margin-top:16px" data-confirm="Close this lead as lost?">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="lost"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_select('reason', 'Loss reason', lookup('loss_reason'), '', array('required' => 1, 'full' => 1)) ?>
      <?= f_area('note', 'Detail', '', array('full' => 1, 'maxlength' => 300)) ?>
    </div>
    <?= form_foot('Mark lost', 'lead_view.php?id=' . $id) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
