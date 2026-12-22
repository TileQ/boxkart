<?php
/** Boxkart · Quotes and invoices · Tax and GST: default rate, our state, HSN / SAC codes, validity and due days */
require __DIR__ . '/includes/init.php';

$page = array('title' => 'Tax and GST settings', 'crumb' => 'Quotes and invoices', 'active' => 'ctx');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Tax and GST settings', 'Default GST rate, our state for CGST and SGST or IGST, HSN and SAC codes, validity and due days.') ?>
  <form method="post" action="com_settings_action.php" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="tax">
    <div class="grid3">
      <?= f_select('gst', 'Default GST %', com_gst_rates(), (int) setting('com_gst', 18)) ?>
      <?= f_input('state', 'Our state', setting('com_state', 'Tamil Nadu'), array('required' => 1, 'maxlength' => 40)) ?>
      <?= f_input('code', 'State code (GSTIN first two digits)', setting('com_state_code', '33'), array('required' => 1, 'maxlength' => 2, 'attr' => 'inputmode="numeric" pattern="\d{2}"')) ?>
    </div>
    <p class="note" style="margin-top:10px">A client whose GSTIN starts with another state code is billed IGST; otherwise CGST and SGST, half each.</p>
    <?= sec('HSN / SAC BY LINE TYPE') ?>
    <div class="grid3">
<?php foreach (com_line_types() as $k => $name) {
    echo f_input('hsn_' . $k, $name, com_hsn($k), array('maxlength' => 12));
} ?>
    </div>
    <?= sec('DATES') ?>
    <div class="grid3">
      <?= f_input('valid', 'Quotations valid for, days', setting('com_valid_days', 15), array('type' => 'number', 'min' => 1, 'max' => 365, 'required' => 1)) ?>
      <?= f_input('due', 'Invoices due in, days', setting('com_due_days', 7), array('type' => 'number', 'min' => 0, 'max' => 365, 'required' => 1)) ?>
    </div>
    <?= form_foot('Save', 'com_quotations.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
