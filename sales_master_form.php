<?php
/** Boxkart · Sales Management · Sales master · create / edit the record of one month (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$mst = null;
if ($id) {
    $x = row('SELECT ym FROM sales_masters WHERE id = ?', array($id));
    $mst = $x ? sales_master($x['ym']) : null;
    if (!$mst) {
        flash('err', 'That sales master was not found.');
        redirect('sales_master.php');
    }
}
$owners = rows('SELECT * FROM sales_owners WHERE is_active = 1 ORDER BY name');
if (!$owners) {
    flash('warn', 'Add at least one sales owner first.');
    redirect('sales_owners.php');
}
$ym = $mst ? $mst['ym'] : (preg_match('/^\d{4}-\d{2}$/', get('ym')) ? get('ym') : date('Y-m'));
$yy = (int) substr($ym, 0, 4);
$mi = (int) substr($ym, 5, 2);
$v = function ($k) use ($mst) {
    return $mst ? $mst[$k] : '';
};
$even = floor(100 / count($owners));
function hol_row($h)
{
    return '<div class="li" data-row style="grid-template-columns:1fr 2fr 26px"><input type="date" name="hol_date[]" value="' . e($h ? $h['holiday_date'] : '') . '"><input name="hol_name[]" value="' . e($h ? $h['name'] : '') . '" placeholder="Holiday name" maxlength="80">'
        . '<span class="act" data-remove title="Remove">×</span></div>';
}
$page = array('title' => $mst ? 'Edit sales master' : 'Create sales master', 'crumb' => 'Sales Management · Sales master', 'active' => 's_master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($mst ? 'Edit sales master' : 'Create sales master', 'One record per month. The weekly and daily targets, the project counts and each owner\'s target all come from these numbers.') ?>
  <form method="post" action="sales_action.php" style="margin-top:16px" id="smform">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="master"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_input('year', 'Year', $yy, array('type' => 'number', 'min' => 2020, 'max' => 2100, 'required' => 1)) ?>
      <?= f_select('month', 'Month', sales_month_names(), $mi, array('assoc' => 1, 'required' => 1)) ?>
      <?= f_input('target', 'Monthly target (₹)', $mst ? qty($mst['target']) : '', array('type' => 'number', 'min' => 1, 'step' => 'any', 'required' => 1, 'full' => 1)) ?>
      <?= f_input('leads', 'Total leads', $v('leads'), array('type' => 'number', 'min' => 0, 'required' => 1)) ?>
      <?= f_input('measures', 'Total site measurements', $v('measures'), array('type' => 'number', 'min' => 0, 'required' => 1)) ?>
      <?= f_input('designs', 'Total designs presented', $v('designs'), array('type' => 'number', 'min' => 0, 'required' => 1)) ?>
      <?= f_input('quotes', 'Total quotations', $v('quotes'), array('type' => 'number', 'min' => 0, 'required' => 1)) ?>
      <?= f_input('meetings', 'Total meetings', $v('meetings'), array('type' => 'number', 'min' => 0, 'required' => 1)) ?>
      <?= f_input('visits', 'Total factory visits', $v('visits'), array('type' => 'number', 'min' => 0, 'required' => 1)) ?>
    </div>
    <?= sec('SHARE OF THE BUDGET TARGET, BY OWNER') ?>
    <div class="form" id="splitBox">
<?php foreach ($owners as $i => $o):
    $pct = $mst ? (isset($mst['splits'][$o['id']]) ? qty($mst['splits'][$o['id']]['pct']) : '0') : ($i === 0 ? 100 - $even * (count($owners) - 1) : $even); ?>
      <div class="f"><label><?= e($o['name']) ?> (%)</label><input type="number" name="split[<?= (int) $o['id'] ?>]" value="<?= e($pct) ?>" min="0" max="100" step="any" data-split></div>
<?php endforeach; ?>
    </div>
    <p class="note" id="splitNote" style="margin-top:8px"></p>
    <?= sec('HOLIDAYS IN THIS MONTH (Sundays are already off)') ?>
    <div id="holBox"><?php if ($mst) {
        foreach ($mst['holidays'] as $h) {
            echo hol_row($h);
        }
    } ?></div>
    <template id="holTpl"><?= hol_row(null) ?></template>
    <button class="mini" type="button" id="holAdd">+ Add holiday</button>
    <?= form_foot($mst ? 'Save changes' : 'Create master', 'sales_master.php') ?>
  </form>
</div>
<script>
(function () {
  var f = document.getElementById('smform'), note = document.getElementById('splitNote'), box = document.getElementById('holBox');
  function sum() {
    var t = 0; f.querySelectorAll('[data-split]').forEach(function (i) { t += parseFloat(i.value) || 0; });
    t = Math.round(t * 100) / 100;
    note.textContent = t === 100 ? '100% allocated' : t + '% allocated — the shares must add up to 100%';
    note.style.color = t === 100 ? '' : '#a83a36';
    return t;
  }
  f.addEventListener('input', sum);
  f.addEventListener('submit', function (ev) { if (sum() !== 100) { ev.preventDefault(); window.B360.toast('The owner shares must add up to 100%.'); } });
  document.getElementById('holAdd').addEventListener('click', function () { box.appendChild(document.getElementById('holTpl').content.cloneNode(true)); });
  box.addEventListener('click', function (ev) { var r = ev.target.closest('[data-remove]'); if (r) r.closest('[data-row]').remove(); });
  sum();
})();
</script>
<?php include __DIR__ . '/includes/footer.php';
