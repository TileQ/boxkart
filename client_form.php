<?php
/** Boxkart · Job Work · Clients · new client / edit client (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$c = $id ? row('SELECT * FROM jw_clients WHERE id = ?', array($id)) : null;
if ($id && !$c) {
    flash('err', 'That client was not found.');
    redirect('clients.php');
}
$v = function ($k, $def = '') use ($c) {
    return $c ? $c[$k] : $def;
};
$page = array('title' => $c ? 'Edit ' . $c['client_no'] : 'New client', 'crumb' => 'Job Work Management · Clients', 'active' => 'clients');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($c ? 'Edit ' . $c['client_no'] : 'New client', 'One row per paying account. The credit limit decides whether a job card can be released without an override.') ?>
  <form method="post" action="client_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_input('name', 'Contact name', $v('name'), array('required' => 1, 'maxlength' => 100)) ?>
      <?= f_input('phone', 'Phone', $v('phone'), array('maxlength' => 20, 'attr' => 'inputmode="tel"')) ?>
      <?= f_input('company', 'Company', $v('company'), array('required' => 1, 'full' => 1, 'maxlength' => 150)) ?>
      <?= f_input('gstin', 'GSTIN', $v('gstin'), array('maxlength' => 15, 'placeholder' => '15 characters', 'attr' => 'style="text-transform:uppercase"')) ?>
      <?= f_input('credit_limit', 'Credit limit (₹)', $c ? qty($c['credit_limit']) : '100000', array('type' => 'number', 'min' => 0, 'step' => 'any')) ?>
      <?= f_select('terms', 'Payment terms', lookup('payment_terms'), $v('terms', 'Advance')) ?>
      <?= f_area('address', 'Billing address', $v('address'), array('full' => 1, 'maxlength' => 250)) ?>
    </div>
    <?= form_foot($c ? 'Save changes' : 'Save client', $c ? 'client_view.php?id=' . $id : 'clients.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
