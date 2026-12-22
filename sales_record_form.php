<?php
/** Boxkart · Sales Management · Sales records · new record / update the steps of a record (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = $id ? row('SELECT * FROM sales_records WHERE id = ?', array($id)) : null;
if ($id && !$r) {
    flash('err', 'That sales record was not found.');
    redirect('sales_records.php');
}
$owners = pairs('SELECT id, name FROM sales_owners WHERE is_active = 1 OR id = ? ORDER BY name', array($r ? (int) $r['owner_id'] : 0));
if (!$owners) {
    flash('warn', 'Add at least one sales owner first.');
    redirect('sales_owners.php');
}
$v = function ($k, $def = '') use ($r) {
    return $r ? $r[$k] : $def;
};
$page = array('title' => $r ? 'Update ' . $r['record_no'] : 'New sales record', 'crumb' => 'Sales Management · Sales records', 'active' => 's_records');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($r ? 'Update ' . $r['record_no'] . ' · ' . $r['client'] : 'New sales record', 'Fill a date when that step has happened; leave the others empty. The value is the expected value until the quotation, then the quoted value, and the closed value once it closes.') ?>
  <form method="post" action="sales_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="record"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_input('client', 'Client', $v('client'), array('required' => 1, 'maxlength' => 150)) ?>
      <?= f_select('owner_id', 'Owner', $owners, $v('owner_id'), array('assoc' => 1, 'required' => 1)) ?>
      <?= f_input('value', 'Value (₹)', $r ? qty($r['value']) : '', array('type' => 'number', 'min' => 0, 'step' => 'any', 'full' => 1)) ?>
    </div>
    <?= sec('STEPS — THE DATE EACH ONE HAPPENED') ?>
    <div class="form">
      <?= f_input('lead_date', 'Lead received', $v('lead_date', today()), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('measure_date', 'Site measured', $v('measure_date'), array('type' => 'date')) ?>
      <?= f_input('design_date', 'Design presented', $v('design_date'), array('type' => 'date')) ?>
      <?= f_input('quote_date', 'Quotation sent', $v('quote_date'), array('type' => 'date')) ?>
      <?= f_input('meet_date', 'Meeting held', $v('meet_date'), array('type' => 'date')) ?>
      <?= f_input('visit_date', 'Factory visit', $v('visit_date'), array('type' => 'date')) ?>
      <?= f_input('close_date', 'Closed (order won)', $v('close_date'), array('type' => 'date')) ?>
      <?= f_input('lost_date', 'Lapsed (quotation dropped)', $v('lost_date'), array('type' => 'date')) ?>
      <?= f_area('note', 'Note', $v('note'), array('full' => 1, 'maxlength' => 250)) ?>
    </div>
    <?= form_foot($r ? 'Save changes' : 'Save record', 'sales_records.php') ?>
  </form>
<?php if ($r): ?>
  <div style="margin-top:10px"><?= post_button('sales_action.php', array('do' => 'record_delete', 'id' => $id), 'Delete this record', 'mini danger', 'Delete ' . $r['record_no'] . '? Every Sales screen stops counting it.') ?></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
