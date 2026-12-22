<?php
/** Boxkart · Job Work · Leads · convert a lead to a client at any stage (the form). The lead stays open and keeps its stage. */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = jw_leads('AND l.id = ?', array($id));
if (!$r) {
    flash('err', 'That lead was not found.');
    redirect('leads.php');
}
$l = $r[0];
if ($l['client_id']) {
    flash('warn', $l['lead_no'] . ' is already a client.');
    redirect('client_view.php?id=' . (int) $l['client_id']);
}
if ($l['stage'] === 'Lost') {
    flash('warn', $l['lead_no'] . ' is closed as lost.');
    redirect('lead_view.php?id=' . $id);
}
$company = $l['company'] ? $l['company'] : $l['name'];
$same = row('SELECT id, client_no, company FROM jw_clients WHERE company = ? OR (phone <> \'\' AND phone = ?) LIMIT 1', array($company, $l['phone']));

$page = array('title' => 'Convert to client', 'crumb' => 'Job Work Management · Leads', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Convert ' . $l['lead_no'] . ' to a client', 'Creates the client account now, so you can quote and take orders. The lead stays at stage ' . $l['stage'] . ' and its follow-ups continue.') ?>
<?php if ($same): ?>
  <div class="flash warn" style="margin-top:16px">A client with the same company or phone already exists: <b><?= e($same['client_no'] . ' · ' . $same['company']) ?></b>. The lead will be linked to that client; no second account is made.</div>
<?php endif; ?>
  <form method="post" action="lead_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="convert"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_input('c_name', 'Contact name', $l['name'], array('readonly' => 1)) ?>
      <?= f_input('c_phone', 'Phone', $l['phone'], array('readonly' => 1)) ?>
<?php if (!$same): ?>
      <?= f_input('company', 'Company / account name', $company, array('required' => 1, 'maxlength' => 150, 'full' => 1)) ?>
      <?= f_input('gstin', 'GSTIN', '', array('maxlength' => 20, 'placeholder' => 'Optional')) ?>
      <?= f_select('terms', 'Payment terms', lookup('payment_terms'), 'Advance') ?>
      <?= f_input('limit', 'Credit limit (₹)', '100000', array('type' => 'number', 'min' => 0, 'step' => 'any')) ?>
<?php endif; ?>
    </div>
    <?= form_foot($same ? 'Link to this client' : 'Convert to client', 'lead_view.php?id=' . $id) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
