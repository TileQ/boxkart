<?php
/** Boxkart · Quotes and invoices · Document numbering: prefixes and the next number for quotations and invoices */
require __DIR__ . '/includes/init.php';

$page = array('title' => 'Document numbering', 'crumb' => 'Quotes and invoices', 'active' => 'cnum');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Document numbering', 'Prefixes and the next number for quotations and invoices.') ?>
  <form method="post" action="com_settings_action.php" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="numbering">
    <div class="grid3">
      <?= f_input('qp', 'Quotation prefix', setting('com_q_prefix'), array('maxlength' => 20)) ?>
      <?= f_input('qn', 'Next quotation number', setting('com_q_next', 1), array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
      <?= f_input('pad', 'Digits', setting('com_pad', 4), array('type' => 'number', 'min' => 1, 'max' => 8, 'required' => 1)) ?>
      <?= f_input('ip', 'Invoice prefix', setting('com_i_prefix'), array('maxlength' => 20)) ?>
      <?= f_input('in', 'Next invoice number', setting('com_i_next', 1), array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
      <div class="f"><label>Financial year</label><label style="font-weight:400;font-size:13px"><input type="checkbox" name="fy" value="1"<?= setting('com_fy', '1') === '1' ? ' checked' : '' ?>> Add the financial year (<?= e(com_fy()) ?>)</label></div>
    </div>
    <div class="callout">Next: <b><?= e(com_number_preview('q')) ?></b> and <b><?= e(com_number_preview('i')) ?></b>. Numbers are given when a quotation is submitted or an invoice generated; drafts have none.
      Job Work quotations and invoices keep their own QT- and INV- numbers.</div>
    <?= form_foot('Save', 'com_quotations.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
