<?php
/** Boxkart · Products and prices · Material library · add / edit one material with its options and rates (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$it = $id ? lib_item($id) : null;
if ($id && !$it) {
    flash('err', 'That material was not found.');
    redirect('library.php');
}
$cats = lib_categories();
$cat = $it ? $it['cat'] : (isset($cats[get('cat')]) ? get('cat') : 'plywood');
$board = $cats[$cat]['grp'] === 'board';
$v = function ($k, $def = '') use ($it) {
    return $it ? $it[$k] : $def;
};
$cat_opts = array();
foreach ($cats as $k => $c) {
    $cat_opts[$k] = $c['name'];
}
function lib_opt_row($o)
{
    return '<div class="li" data-row style="grid-template-columns:1.4fr 1fr 1fr 26px"><input type="hidden" name="opt_id[]" value="' . ($o ? (int) $o['id'] : 0) . '">'
        . '<input name="opt_label[]" value="' . e($o ? $o['label'] : '') . '" placeholder="18 mm" maxlength="40">'
        . '<input name="opt_buy[]" type="number" min="0" step="any" value="' . e($o && $o['buy_rate'] > 0 ? qty($o['buy_rate']) : '') . '" placeholder="buy rate">'
        . '<input name="opt_sell[]" type="number" min="0" step="any" value="' . e($o && $o['sell_rate'] > 0 ? qty($o['sell_rate']) : '') . '" placeholder="auto">'
        . '<span class="act" data-remove title="Remove">×</span></div>';
}
$page = array('title' => $it ? 'Edit ' . $it['brand'] . ' ' . $it['name'] : 'Add a material', 'crumb' => 'Products and prices · Material library', 'active' => 'mmcat');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($it ? $it['brand'] . ' · ' . $it['name'] : 'Add a material', 'One row per thickness or option, each with its buy rate (what Boxkart pays) and its sell rate in Material Mart (leave empty for buy rate + markup).') ?>
  <form method="post" action="library_action.php" style="margin-top:16px" id="libform">
    <?= csrf_field() ?><input type="hidden" name="do" value="item"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_select('cat', 'Group', $cat_opts, $cat, array('assoc' => 1)) ?>
      <?= f_input('brand', 'Brand', $v('brand'), array('required' => 1, 'maxlength' => 60)) ?>
      <?= f_input('name', 'Material name', $v('name'), array('required' => 1, 'maxlength' => 120, 'full' => 1)) ?>
      <?= f_select('unit', 'Sold per', array('sheet', 'piece', 'pair', 'set', 'roll', 'kg', 'metre'), $v('unit', $board ? 'sheet' : 'piece')) ?>
      <?= f_input('swatch', 'Colour chip', $v('swatch', '#C9A27A'), array('type' => 'color')) ?>
      <?= f_input('colours', 'Colours (comma separated)', $v('colours'), array('full' => 1, 'maxlength' => 250, 'placeholder' => 'White, Ivory, Grey')) ?>
      <?= f_area('spec', 'Specification (one "Label: value" per line)', $v('spec', "Use: \nSheet: 8 × 4 ft (2440 × 1220 mm)"), array('full' => 1, 'rows' => 5, 'maxlength' => 1500)) ?>
      <?= f_input('reorder_level', 'Reorder at (stock of one option)', $it && $it['reorder_level'] > 0 ? qty($it['reorder_level']) : '', array('type' => 'number', 'min' => 0, 'step' => 'any', 'placeholder' => '0 = no alert')) ?>
      <?= f_input('mart_markup', 'Material Mart markup for this item %', $it && $it['mart_markup'] !== null ? qty($it['mart_markup']) : '', array('type' => 'number', 'min' => 0, 'max' => 300, 'step' => '0.5', 'placeholder' => 'group or general')) ?>
      <div class="f full"><label>Used for</label><div class="tools">
        <label style="font-weight:400;font-size:13px"><input type="checkbox" name="use_units" value="1"<?= $v('use_units', $board ? 1 : 0) ? ' checked' : '' ?>> Units (making boxes)</label>
        <label style="font-weight:400;font-size:13px"><input type="checkbox" name="use_panels" value="1"<?= $v('use_panels', $board ? 1 : 0) ? ' checked' : '' ?>> Finished panels (Cutlist Pro)</label>
        <label style="font-weight:400;font-size:13px"><input type="checkbox" name="show_mart" value="1"<?= $v('show_mart', 1) ? ' checked' : '' ?>> Material Mart (sold to clients)</label></div></div>
    </div>
    <?= sec('THICKNESSES OR OPTIONS') ?>
    <div class="li" style="grid-template-columns:1.4fr 1fr 1fr 26px;font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Thickness / option</span><span>Buy rate ₹</span><span>Sell rate ₹ (empty = auto)</span><span></span></div>
    <div id="optBox"><?php
if ($it) {
    foreach ($it['opts'] as $o) {
        echo lib_opt_row($o);
    }
} else {
    echo lib_opt_row(array('id' => 0, 'label' => $board ? '12 mm' : 'Standard', 'buy_rate' => 0, 'sell_rate' => 0));
    if ($board) {
        echo lib_opt_row(array('id' => 0, 'label' => '18 mm', 'buy_rate' => 0, 'sell_rate' => 0));
    }
} ?></div>
    <template id="optTpl"><?= lib_opt_row(null) ?></template>
    <button class="mini" type="button" id="optAdd">+ Add an option</button>
    <p class="note" style="margin-top:8px">An option that has purchases or issues recorded cannot be removed; its stock history would be lost.</p>
    <?= form_foot($it ? 'Save changes' : 'Add to the library', 'library.php' . ($it ? '?cat=' . e($it['cat']) : '')) ?>
  </form>
</div>
<script>
(function () {
  var box = document.getElementById('optBox');
  document.getElementById('optAdd').addEventListener('click', function () { box.appendChild(document.getElementById('optTpl').content.cloneNode(true)); });
  box.addEventListener('click', function (ev) { var r = ev.target.closest('[data-remove]'); if (!r) return; if (box.querySelectorAll('[data-row]').length > 1) r.closest('[data-row]').remove(); else window.B360.toast('Keep at least one option.'); });
})();
</script>
<?php include __DIR__ . '/includes/footer.php';
