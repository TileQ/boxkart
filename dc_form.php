<?php
/**
 * Boxkart · Job Work · Material · outward: delivery challan (the form)
 * Pick the job card first — the material received against it loads with its on-hand balance.
 */
require __DIR__ . '/includes/init.php';

$jobs = jw_jobs();
if (!$jobs) {
    flash('warn', 'Every material movement references a job card. Release a job card first.');
    redirect('order_plan.php');
}
$job_id = (int) get('job_id');
$job = null;
$job_opts = array();
foreach ($jobs as $j) {
    $job_opts[$j['id']] = $j['job_no'] . ' · ' . $j['client'] . ' · ' . $j['work_name'];
    if ((int) $j['id'] === $job_id) {
        $job = $j;
    }
}
if (!$job) {
    $job = $jobs[0];
    $job_id = (int) $job['id'];
}
$stock = jw_job_stock($job_id);
$kinds = array('Finished goods', 'Return', 'Scrap', 'Part dispatch');

function dc_row($mat, $uom, $bal, $kind, $kinds)
{
    $h = '<div class="li6" data-row><input name="item[]" list="matlist" value="' . e($mat) . '" placeholder="Item" maxlength="150">'
        . '<input name="uom[]" value="' . e($uom) . '" style="text-align:center" maxlength="20">'
        . '<input value="' . ($bal === null ? '—' : e(qty($bal))) . '" readonly data-bal title="On hand from inward" tabindex="-1">'
        . '<input name="qty[]" type="number" step="any" min="0" value="0" data-count>'
        . '<select name="item_type[]">';
    foreach ($kinds as $k) {
        $h .= '<option' . ($k === $kind ? ' selected' : '') . '>' . e($k) . '</option>';
    }
    return $h . '</select><span class="act" data-remove title="Remove this line">×</span></div>';
}
$rows_html = '';
foreach ($stock as $x) {
    $rows_html .= dc_row($x['mat'], $x['u'], $x['bal'], $x['own'] === 'Client-supplied' ? 'Return' : 'Finished goods', $kinds);
}
$rows_html .= dc_row($job['work_name'] . ' — finished', $job['uom'], null, 'Finished goods', $kinds);

$page = array('title' => 'Material outward — delivery challan', 'crumb' => 'Job Work Management · Material In / Out', 'active' => 'material', 'js' => 'assets/js/material_form.js?v=1');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head('Material outward — delivery challan', 'Pick the job card first — the material received against it loads automatically. Edit quantities, change the type, or add a finished-goods line.') ?>
  <form method="get" action="dc_form.php" style="margin-top:16px">
    <div class="form"><?= f_select('job_id', 'Job card', $job_opts, $job_id, array('assoc' => 1, 'attr' => 'data-autosubmit')) ?>
      <?= f_input('client_show', 'Client (from job card)', $job['client'], array('readonly' => 1)) ?></div>
  </form>
  <form method="post" action="material_action.php" style="margin-top:12px" id="mform">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="dc"><input type="hidden" name="job_id" value="<?= $job_id ?>">
    <div class="form">
      <?= f_input('dc_date', 'Dispatch date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_select('dc_type', 'Challan type', array('Finished goods', 'Part dispatch', 'Return', 'Scrap'), '') ?>
      <?= f_input('vehicle', 'Vehicle / mode', '', array('placeholder' => 'TN 37 BX 4412', 'maxlength' => 60)) ?>
      <?= f_select('dispatched_by', 'Dispatched by', people('dispatch'), '') ?>
    </div>
    <?= sec('ITEMS GOING OUT') ?>
    <p class="note" style="margin-bottom:10px"><?= e($job['job_no'] . ' · ' . $job['client'] . ' · ' . $job['work_name'] . ' ' . qty($job['qty']) . ' ' . $job['uom']) ?>.
      <?= $stock ? count($stock) . ' material line' . (count($stock) === 1 ? '' : 's') . ' pulled from inward against this job card' : 'No inward recorded against this job card' ?> — enter the quantity going out, change the type, or remove a line.</p>
    <div class="li6" style="font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Item</span><span>UOM</span><span>On hand</span><span>Qty out</span><span>Type</span><span></span></div>
    <div id="itBox"><?= $rows_html ?></div>
    <template id="itTpl"><?= dc_row('', 'Nos', null, 'Finished goods', $kinds) ?></template>
    <button class="mini" type="button" data-add>+ Add item</button>
    <datalist id="matlist">
<?php foreach (rows('SELECT name FROM jw_materials WHERE is_active = 1 ORDER BY name') as $m): ?>
      <option value="<?= e($m['name']) ?>">
<?php endforeach; ?>
    </datalist>
    <div class="callout" id="itTot" style="margin-top:12px" data-label="line" data-out="1"></div>
    <?= form_foot('Save DC', 'material.php?tab=outward') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
