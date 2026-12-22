<?php
/** Boxkart · Products and prices · Box builder: add a box model or edit one (the form) */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$b = $id ? row('SELECT * FROM boxes WHERE id = ?', array($id)) : null;
if ($id && !$b) {
    flash('err', 'That box was not found.');
    redirect('boxes.php');
}
$copy = !$id && get('copy') ? row('SELECT * FROM boxes WHERE id = ?', array((int) get('copy'))) : null;
$src = $b ? $b : $copy;
$v = function ($k, $def = '') use ($src) {
    return $src ? $src[$k] : $def;
};
$cat_opts = array();
foreach (box_cats() as $k => $c) {
    $cat_opts[$k] = $c['name'];
}
$tiers = box_tiers();
$all = rows('SELECT id, code, name FROM boxes ORDER BY code');
$page = array('title' => $b ? 'Edit ' . $b['code'] : 'New box model', 'crumb' => 'Products and prices · Box builder', 'active' => $b ? 'blist' : 'builder');
include __DIR__ . '/includes/header.php';
?>
<?php if ($USER['role'] !== 'super_admin'): ?><div class="flash warn">You can look at boxes and prices. Only the super admin can change them.</div><?php endif; ?>
<div class="panel formpanel">
  <?= panel_head($b ? 'Edit ' . $b['code'] . ' · ' . $b['name'] : 'New box model', $b ? 'Saving raises the version by one. Prices by size are edited on the box page.' : 'Give the box its ID, sizes and limits. Start from an existing box to copy its price list, or type the prices of the default size.') ?>
<?php if (!$b): ?>
  <form method="get" action="box_form.php" style="margin-top:16px;max-width:520px"><div class="f"><label>Start from an existing box (copies its sizes and price list)</label>
    <select name="copy" data-autosubmit><option value="">Empty box</option><?php foreach ($all as $x): ?><option value="<?= (int) $x['id'] ?>"<?= $copy && (int) $copy['id'] === (int) $x['id'] ? ' selected' : '' ?>><?= e($x['code'] . ' · ' . $x['name']) ?></option><?php endforeach; ?></select></div></form>
<?php endif; ?>
  <form method="post" action="box_action.php" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="copy" value="<?= $copy ? (int) $copy['id'] : 0 ?>">
    <div class="form">
      <?= f_input('code', 'Box ID', $b ? $b['code'] : '', array('required' => 1, 'maxlength' => 20, 'placeholder' => 'BU-1S', 'pattern' => '[A-Za-z0-9\-]+')) ?>
      <?= f_select('cat', 'Category', $cat_opts, $v('cat', 'base'), array('assoc' => 1)) ?>
      <?= f_input('name', 'Name', $b ? $b['name'] : ($copy ? $copy['name'] . ' (copy)' : ''), array('required' => 1, 'maxlength' => 120, 'full' => 1)) ?>
      <?= f_input('blurb', 'Short description', $v('blurb'), array('maxlength' => 300, 'full' => 1)) ?>
    </div>
    <?= sec('SIZE, mm') ?>
    <div class="form" style="grid-template-columns:repeat(3,1fr)">
      <?= f_input('def_w', 'Default width', $v('def_w', 600), array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
      <?= f_input('def_h', 'Default height', $v('def_h', 720), array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
      <?= f_input('def_d', 'Default depth', $v('def_d', 560), array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
      <?= f_input('min_w', 'Smallest width', $v('min_w', 300), array('type' => 'number', 'min' => 0)) ?>
      <?= f_input('min_h', 'Smallest height', $v('min_h', 600), array('type' => 'number', 'min' => 0)) ?>
      <?= f_input('min_d', 'Smallest depth', $v('min_d', 300), array('type' => 'number', 'min' => 0)) ?>
      <?= f_input('max_w', 'Largest width', $v('max_w', 1200), array('type' => 'number', 'min' => 0)) ?>
      <?= f_input('max_h', 'Largest height', $v('max_h', 900), array('type' => 'number', 'min' => 0)) ?>
      <?= f_input('max_d', 'Largest depth', $v('max_d', 650), array('type' => 'number', 'min' => 0)) ?>
    </div>
    <?= sec('FRONTS AND PRICE') ?>
    <div class="form" style="grid-template-columns:repeat(3,1fr)">
      <?= f_select('fronts', 'Fronts', array('' => 'None (open)', 'shutter' => 'Shutters', 'drawer' => 'Drawers', 'lift' => 'Lift-up'), $v('fronts', 'shutter'), array('assoc' => 1)) ?>
      <?= f_input('front_cols', 'Fronts across', $v('front_cols', 1), array('type' => 'number', 'min' => 0, 'max' => 8)) ?>
      <?= f_input('shelves', 'Shelves', $v('shelves', 1), array('type' => 'number', 'min' => 0, 'max' => 12)) ?>
      <?= f_select('status', 'Status', array('Live', 'Hidden'), $v('status', 'Live')) ?>
      <?= f_input('price_adj', 'Price adjustment on this box %', $b ? qty($b['price_adj']) : '0', array('type' => 'number', 'min' => -50, 'max' => 200, 'step' => '0.5')) ?>
    </div>
<?php if (!$b && !$copy): ?>
    <?= sec('PRICE AT THE DEFAULT SIZE, ₹') ?>
    <div class="form" style="grid-template-columns:repeat(4,1fr)">
<?php foreach ($tiers as $k => $t): ?>
      <?= f_input('cost[' . $k . ']', $t['name'] . ' cost', '', array('type' => 'number', 'min' => 0, 'step' => 1)) ?>
      <?= f_input('sell[' . $k . ']', $t['name'] . ' selling', '', array('type' => 'number', 'min' => 0, 'step' => 10)) ?>
<?php endforeach; ?>
    </div>
    <p class="note" style="margin-top:8px">More sizes can be added on the box page after saving.</p>
<?php endif; ?>
    <?= form_foot($b ? 'Save changes' : 'Create the box model', $b ? 'box_view.php?id=' . $id : 'boxes.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
