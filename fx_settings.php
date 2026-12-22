<?php
/** Boxkart · Fixio · settings: warranty, GST, time slots, branches, and the services on offer */
require __DIR__ . '/includes/init.php';

$on = fx_service_list();
$page = array('title' => 'Fixio settings', 'crumb' => 'Fixio', 'active' => 'fxset');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Fixio settings', 'Warranty, GST, the visit times customers can choose, the branches, and which services Fixio offers.') ?>
  <form method="post" action="fx_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="settings">
    <div class="form">
      <?= f_input('fx_warranty_months', 'Installation warranty, months', (int) setting('fx_warranty_months', 12), array('type' => 'number', 'min' => 0, 'max' => 120)) ?>
      <?= f_input('fx_gst', 'GST on installation, %', qty(setting('fx_gst', 18)), array('type' => 'number', 'min' => 0, 'max' => 28, 'step' => 'any')) ?>
      <?= f_input('fx_slots', 'Visit time slots (comma)', setting('fx_slots'), array('maxlength' => 250, 'full' => 1)) ?>
      <?= f_input('fx_branches', 'Branches (comma)', setting('fx_branches'), array('maxlength' => 250, 'full' => 1)) ?>
    </div>
<?php foreach (fx_services() as $cat => $list): ?>
    <?= sec(mb_strtoupper($cat)) ?>
    <div class="tools"><?php foreach ($list as $s): ?><label style="font-size:14px;min-width:210px"><input type="checkbox" name="svc[]" value="<?= e($s) ?>"<?= in_array($s, $on, true) ? ' checked' : '' ?>> <?= e($s) ?></label><?php endforeach; ?></div>
<?php endforeach; ?>
    <?= form_foot('Save', 'fixio.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
