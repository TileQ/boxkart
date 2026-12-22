<?php
/** Boxkart · Customers · CRM settings: the rules behind customer status and segments */
require __DIR__ . '/includes/init.php';

$R = crm_rules();
$page = array('title' => 'CRM settings', 'crumb' => 'Customers', 'active' => 'crmset');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('CRM settings', 'The rules that decide each customer\'s status and segment. They are applied every time the Customers page opens.') ?>
  <form method="post" action="crm_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="rules_save">
    <?= sec('BILLING GAP AND STATUS') ?>
    <div class="form">
      <?= f_input('crm_risk_x', 'At risk at × the average gap', qty($R['risk_x']), array('type' => 'number', 'min' => 1, 'max' => 10, 'step' => '0.1')) ?>
      <?= f_input('crm_react_x', 'Reactivation required at × the average gap', qty($R['react_x']), array('type' => 'number', 'min' => 1, 'max' => 10, 'step' => '0.1')) ?>
      <?= f_input('crm_react_days', 'or after days with no billing', $R['react_days'], array('type' => 'number', 'min' => 1, 'max' => 3650)) ?>
      <?= f_input('crm_dormant_days', 'Dormant after days with no billing', $R['dormant_days'], array('type' => 'number', 'min' => 1, 'max' => 3650)) ?>
      <?= f_input('crm_new_days', 'New customer for days from the first billing', $R['new_days'], array('type' => 'number', 'min' => 1, 'max' => 365)) ?>
    </div>
    <?= sec('SEGMENTS') ?>
    <div class="form">
      <?= f_input('crm_vip_pct', 'VIP: top % of customers by revenue', qty($R['vip_pct']), array('type' => 'number', 'min' => 0, 'max' => 100, 'step' => '1')) ?>
      <?= f_input('crm_low_margin', 'Low profit below % margin', qty($R['low_margin']), array('type' => 'number', 'min' => -100, 'max' => 100, 'step' => '0.5')) ?>
      <?= f_input('crm_growth_pct', 'Growth customer: revenue up by %', qty($R['growth_pct']), array('type' => 'number', 'min' => 0, 'max' => 1000, 'step' => '1')) ?>
      <?= f_input('crm_growth_months', 'comparing the last months with the months before', $R['growth_months'], array('type' => 'number', 'min' => 1, 'max' => 24)) ?>
    </div>
    <?= form_foot('Save the rules', 'customers.php') ?>
  </form>
  <div class="callout"><b>How the numbers are worked out:</b> a billing is an approved order on its order date. The average gap is the time from the first to the last billing divided by the number of gaps, so it needs two billings. "Run the rules now" on the Follow-ups page makes a reactivation follow-up for every customer who is At risk or needs reactivation and has no open one.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
