<?php
/** Boxkart · Job Work · Material · inward: goods receipt note (the form). One GRN, many items. */
require __DIR__ . '/includes/init.php';

$jobs = jw_jobs();
if (!$jobs) {
    flash('warn', 'Every material movement references a job card. Release a job card first.');
    redirect('order_plan.php');
}
$job_opts = array();
foreach ($jobs as $j) {
    $job_opts[$j['id']] = $j['job_no'] . ' · ' . $j['client'] . ' · ' . $j['work_name'];
}
$uoms = lookup('uom');
$row = '<div class="li" data-row><input name="material[]" list="matlist" placeholder="Material" maxlength="120"><select name="uom[]">';
foreach ($uoms as $u) {
    $row .= '<option>' . e($u) . '</option>';
}
$row .= '</select><input name="qty[]" type="number" step="any" min="0" placeholder="Qty" value="1" data-count>'
    . '<select name="ownership[]"><option>Client-supplied</option><option>Factory purchase</option></select><span class="act" data-remove title="Remove this item">×</span></div>';

$page = array('title' => 'Material inward — goods receipt', 'crumb' => 'Job Work Management · Material In / Out', 'active' => 'material', 'js' => 'assets/js/material_form.js?v=1');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Material inward — goods receipt', 'One GRN, many items. Material, UOM, quantity and ownership sit on one line — add a row per item received in the same delivery.') ?>
  <form method="post" action="material_action.php" style="margin-top:16px" id="mform">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="grn">
    <div class="form">
      <?= f_select('job_id', 'Job card', $job_opts, (int) get('job_id'), array('assoc' => 1, 'required' => 1)) ?>
      <?= f_input('grn_date', 'Received date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_select('location', 'Store location', lookup('store_location'), '') ?>
      <?= f_select('received_by', 'Received by', people('store'), '') ?>
      <?= f_input('ref_no', 'Client DC / PO reference', '', array('full' => 1, 'placeholder' => 'Client DC 118', 'maxlength' => 80)) ?>
    </div>
    <?= sec('ITEMS RECEIVED') ?>
    <div class="li" style="font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Material</span><span>UOM</span><span>Quantity</span><span>Ownership</span><span></span></div>
    <div id="itBox"><?= $row . $row ?></div>
    <template id="itTpl"><?= $row ?></template>
    <button class="mini" type="button" data-add>+ Add item</button>
    <datalist id="matlist">
<?php foreach (rows('SELECT name FROM jw_materials WHERE is_active = 1 ORDER BY name') as $m): ?>
      <option value="<?= e($m['name']) ?>">
<?php endforeach; ?>
    </datalist>
    <div class="callout" id="itTot" style="margin-top:12px" data-label="item line"></div>
    <?= form_foot('Save GRN', 'material.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
