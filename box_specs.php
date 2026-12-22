<?php
/** Boxkart · Products and prices · Standard specifications: what each specification level is made of */
require __DIR__ . '/includes/init.php';

$tiers = box_tiers();
$def = box_default_tier();
$page = array('title' => 'Standard specifications', 'crumb' => 'Products and prices', 'active' => 'specstd');
include __DIR__ . '/includes/header.php';
?>
<?php if ($USER['role'] !== 'super_admin'): ?><div class="flash warn">You can look at boxes and prices. Only the super admin can change them.</div><?php endif; ?>
<div class="panel formpanel wide">
  <?= panel_head('Standard specifications', 'The four specification levels a box can be made in. The words here are printed on quotations; the prices of each level are in the box price lists.') ?>
  <form method="post" action="box_action.php">
    <?= csrf_field() ?><input type="hidden" name="do" value="specs">
<?php foreach ($tiers as $k => $t): ?>
    <?= sec(mb_strtoupper($t['name']) . ($k === $def ? ' · USED FOR NEW QUOTES' : '')) ?>
    <div class="form" style="grid-template-columns:repeat(3,1fr)">
      <?= f_input('name[' . $k . ']', 'Name', $t['name'], array('required' => 1, 'maxlength' => 30)) ?>
      <?= f_input('box_mat[' . $k . ']', 'Box (carcass) board', $t['box_mat'], array('maxlength' => 80)) ?>
      <?= f_input('shutter_mat[' . $k . ']', 'Shutter board', $t['shutter_mat'], array('maxlength' => 80)) ?>
      <?= f_input('back_mat[' . $k . ']', 'Back sheet', $t['back_mat'], array('maxlength' => 80)) ?>
      <?= f_input('inner_fin[' . $k . ']', 'Inner finish', $t['inner_fin'], array('maxlength' => 80)) ?>
      <?= f_input('outer_fin[' . $k . ']', 'Outer finish', $t['outer_fin'], array('maxlength' => 80)) ?>
      <?= f_input('note[' . $k . ']', 'Note on documents', $t['note'], array('maxlength' => 250, 'full' => 1, 'placeholder' => 'Hardware by the client unless quoted')) ?>
    </div>
<?php endforeach; ?>
    <?= form_foot('Save specifications', 'boxes.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
