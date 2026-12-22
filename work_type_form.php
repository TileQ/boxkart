<?php
/** Boxkart · Job Work · Master · new work type / edit work type: rates, route and material norm (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$w = $id ? row('SELECT * FROM jw_work_types WHERE id = ?', array($id)) : null;
if ($id && !$w) {
    flash('err', 'That work type was not found.');
    redirect('master.php');
}
$stages = rows('SELECT * FROM jw_stages ORDER BY sort_order');
$on = array();
if ($w) {
    foreach (rows('SELECT stage_id FROM jw_work_type_routes WHERE work_type_id = ?', array($id)) as $r) {
        $on[(int) $r['stage_id']] = 1;
    }
} else {
    foreach ($stages as $s) {
        if (in_array($s['name'], array('Cutting', 'Quality check', 'Packing', 'Dispatch'), true)) {
            $on[(int) $s['id']] = 1;
        }
    }
}
$mats = $w ? rows('SELECT * FROM jw_work_type_materials WHERE work_type_id = ? ORDER BY id', array($id)) : array();
$uoms = lookup('uom');
$v = function ($k, $def = '') use ($w) {
    return $w ? $w[$k] : $def;
};
function norm_row($m, $uoms)
{
    $h = '<div class="li" data-row style="grid-template-columns:2fr .8fr .8fr 26px"><input name="mat[]" list="matlist" value="' . e($m ? $m['material'] : '') . '" placeholder="Material" maxlength="120"><select name="muom[]">';
    foreach ($uoms as $u) {
        $h .= '<option' . ($m && $m['uom'] === $u ? ' selected' : '') . '>' . e($u) . '</option>';
    }
    return $h . '</select><input name="norm[]" type="number" step="any" min="0" value="' . e($m ? qty($m['norm']) : '') . '" placeholder="Norm"><span class="act" data-remove title="Remove">×</span></div>';
}
$page = array('title' => $w ? 'Edit ' . $w['code'] : 'New work type', 'crumb' => 'Job Work Management · Master', 'active' => 'master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($w ? 'Edit ' . $w['code'] . ' · ' . $w['name'] : 'New work type', 'Pick the production route now — every job card for this work type will inherit it. Job cards already released keep the stages they were released with.') ?>
  <form method="post" action="master_action.php" style="margin-top:16px" id="wtform">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="worktype"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_input('name', 'Work type name', $v('name'), array('full' => 1, 'required' => 1, 'placeholder' => 'Shutter - Acrylic', 'maxlength' => 120)) ?>
      <?= f_select('category', 'Category', lookup('wt_category'), $v('category')) ?>
      <?= f_select('uom', 'UOM', array('Sft', 'Nos', 'Rft', 'Sheet', 'Kg'), $v('uom')) ?>
      <?= f_input('std_rate', 'Standard rate (₹)', $w ? qty($w['std_rate']) : '', array('type' => 'number', 'step' => 'any', 'min' => 0)) ?>
      <?= f_input('jw_rate', 'Job-work rate (₹)', $w ? qty($w['jw_rate']) : '', array('type' => 'number', 'step' => 'any', 'min' => 0)) ?>
      <?= f_input('tat_days', 'Standard TAT (days)', $v('tat_days', 4), array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
      <?= f_select('is_active', 'Status', array('1' => 'Active', '0' => 'Inactive'), $v('is_active', 1), array('assoc' => 1)) ?>
    </div>
    <?= sec('PRODUCTION ROUTE') ?>
    <div class="chips">
<?php foreach ($stages as $s):
    $must = (bool) $s['qc_gate']; ?>
      <label class="chip <?= (isset($on[(int) $s['id']]) || $must) ? 'on' : '' ?>"><input type="checkbox" name="stages[]" value="<?= (int) $s['id'] ?>" style="display:none"<?= (isset($on[(int) $s['id']]) || $must) ? ' checked' : '' ?><?= $must ? ' data-must' : '' ?>><?= e($s['name']) ?></label>
<?php endforeach; ?>
    </div>
    <p class="note" style="margin-top:8px">Stages run in master sequence. Quality check is a mandatory gate and cannot be removed.</p>
    <?= sec('MATERIAL NORM — per 1 unit of this work type') ?>
    <div class="li" style="grid-template-columns:2fr .8fr .8fr 26px;font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Material</span><span>UOM</span><span>Norm</span><span></span></div>
    <div id="nmBox"><?php foreach ($mats as $m) {
        echo norm_row($m, $uoms);
    }
    if (!$mats) {
        echo norm_row(null, $uoms);
    } ?></div>
    <template id="nmTpl"><?= norm_row(null, $uoms) ?></template>
    <button class="mini" type="button" id="nmAdd">+ Add material</button>
    <datalist id="matlist">
<?php foreach (rows('SELECT name FROM jw_materials WHERE is_active = 1 ORDER BY name') as $m): ?>
      <option value="<?= e($m['name']) ?>">
<?php endforeach; ?>
    </datalist>
    <?= form_foot($w ? 'Save changes' : 'Save work type', $w ? 'work_type_view.php?id=' . $id : 'master.php') ?>
  </form>
</div>
<script>
(function () {
  var f = document.getElementById('wtform'), box = document.getElementById('nmBox');
  f.addEventListener('change', function (ev) {
    var c = ev.target;
    if (c.name !== 'stages[]') return;
    if (c.hasAttribute('data-must')) { c.checked = true; window.B360.toast('Quality check is a mandatory gate.'); }
    c.closest('.chip').classList.toggle('on', c.checked);
  });
  document.getElementById('nmAdd').addEventListener('click', function () { box.appendChild(document.getElementById('nmTpl').content.cloneNode(true)); });
  box.addEventListener('click', function (ev) { var r = ev.target.closest('[data-remove]'); if (r) r.closest('[data-row]').remove(); });
})();
</script>
<?php include __DIR__ . '/includes/footer.php';
