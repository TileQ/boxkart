<?php
/** Boxkart · Job Work · Leads · move a lead to its next stage (the form). Winning a lead creates the client account. */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = jw_leads('AND l.id = ?', array($id));
if (!$r) {
    flash('err', 'That lead was not found.');
    redirect('leads.php');
}
$l = $r[0];
$next = jw_next_lead_stage($l['stage']);
if (!$next) {
    flash('warn', $l['lead_no'] . ' is closed and cannot move further.');
    redirect('lead_view.php?id=' . $id);
}
$win = $next['name'] === 'Won';

$page = array('title' => $win ? 'Close as won' : 'Advance ' . $l['lead_no'], 'crumb' => 'Job Work Management · Leads', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
<?php if ($win): ?>
  <?= panel_head('Close as won — ' . ($l['company'] ? $l['company'] : $l['name']), 'Winning a lead creates the client account. If a client with the same company or phone already exists, the lead is linked to it instead.') ?>
<?php else: ?>
  <?= panel_head('Advance ' . $l['lead_no'] . ': ' . $l['stage'] . ' → ' . $next['name'], $next['entry_rule']) ?>
<?php endif; ?>
  <form method="post" action="lead_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="advance"><input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="to" value="<?= e($next['name']) ?>">
    <div class="form">
<?php if ($win): ?>
      <?= f_input('ref', 'Approval reference', '', array('required' => 1, 'placeholder' => 'WhatsApp approval 31-07', 'full' => 1, 'maxlength' => 200)) ?>
      <?= f_input('limit', 'Credit limit (₹)', '100000', array('type' => 'number', 'min' => 0, 'step' => 'any')) ?>
      <?= f_select('terms', 'Payment terms', lookup('payment_terms'), 'Advance') ?>
      <?= f_input('gstin', 'GSTIN', '', array('maxlength' => 20, 'placeholder' => 'Optional')) ?>
<?php else: ?>
      <?= f_input('ref', $next['need_label'] ? $next['need_label'] : 'Note', '', array('required' => 1, 'full' => 1, 'placeholder' => 'Required before the stage can change', 'maxlength' => 300)) ?>
      <?= f_input('next_followup', 'Next follow-up date', $l['next_followup'], array('type' => 'date')) ?>
<?php endif; ?>
    </div>
    <?= form_foot($win ? 'Convert to client' : 'Move to ' . $next['name'], 'lead_view.php?id=' . $id) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
