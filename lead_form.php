<?php
/** Boxkart · Job Work · Leads · new lead / edit lead (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$lead = $id ? row('SELECT * FROM jw_leads WHERE id = ?', array($id)) : null;
if ($id && !$lead) {
    flash('err', 'That lead was not found.');
    redirect('leads.php');
}
$sources = pairs('SELECT id, name FROM jw_lead_sources WHERE is_active = 1 ORDER BY name');
$works   = pairs('SELECT id, name FROM jw_work_types WHERE is_active = 1 OR id = ? ORDER BY code', array($lead ? (int) $lead['work_type_id'] : 0));
$owners  = pairs("SELECT id, name FROM jw_people WHERE role = 'owner' AND is_active = 1 ORDER BY name");
$v = function ($k) use ($lead) {
    return $lead ? $lead[$k] : '';
};

$page = array('title' => $lead ? 'Edit ' . $lead['lead_no'] : 'New lead', 'crumb' => 'Job Work Management · Leads', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($lead ? 'Edit ' . $lead['lead_no'] : 'New lead', $lead
      ? 'Stage is not edited here — use Advance or Mark lost so the stage rules and history stay intact.'
      : 'Created at stage New. Work type and source come from the master. Value is not entered here — it comes from the quotation.') ?>
  <form method="post" action="lead_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="save">
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form">
      <?= f_input('name', 'Contact name', $v('name'), array('required' => 1, 'maxlength' => 100)) ?>
      <?= f_input('phone', 'Phone', $v('phone'), array('required' => 1, 'maxlength' => 20, 'attr' => 'inputmode="tel"')) ?>
      <?= f_input('company', 'Company', $v('company'), array('maxlength' => 150)) ?>
      <?= f_select('source_id', 'Source', $sources, $v('source_id'), array('assoc' => 1, 'required' => 1)) ?>
      <?= f_select('work_type_id', 'Work type', $works, $v('work_type_id'), array('assoc' => 1, 'required' => 1)) ?>
      <?= f_select('owner_id', 'Follow-up owner', $owners, $v('owner_id'), array('assoc' => 1, 'required' => 1)) ?>
      <?= f_input('next_followup', 'Next follow-up', $v('next_followup'), array('type' => 'date')) ?>
      <?= f_input('location_link', 'Location link', $v('location_link'), array('type' => 'url', 'placeholder' => 'https://maps.app.goo.gl/...', 'maxlength' => 250)) ?>
      <?= f_area('address', 'Address', $v('address'), array('full' => 1, 'placeholder' => 'Billing / site address — carried to the client account and quotations', 'maxlength' => 250)) ?>
      <?= f_area('notes', $lead ? 'Note for the activity log' : 'Requirement note', '', array('full' => 1, 'maxlength' => 400)) ?>
    </div>
    <?= form_foot($lead ? 'Save changes' : 'Save lead', $lead ? 'lead_view.php?id=' . $id : 'leads.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
