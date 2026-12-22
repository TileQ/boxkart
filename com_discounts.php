<?php
/** Boxkart · Quotes and invoices · Discounts: preset discounts and the highest discount allowed on a document */
require __DIR__ . '/includes/init.php';

$list = rows('SELECT * FROM com_discounts ORDER BY id');
$page = array('title' => 'Discount management', 'crumb' => 'Quotes and invoices', 'active' => 'cds');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Discount management', 'Preset discounts and the highest discount allowed on a quotation or invoice.', post_button('com_settings_action.php', array('do' => 'disc_add'), '+ Add a discount', 'btn')) ?>
  <form method="post" action="com_settings_action.php" class="box" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="maxdisc">
    <div class="form"><?= f_input('max', 'Highest discount allowed, % of the sub-total', qty(setting('com_max_disc', 15)), array('type' => 'number', 'min' => 0, 'max' => 100, 'step' => 'any', 'required' => 1)) ?></div>
    <div class="tools" style="margin-top:12px"><button class="btn ghost" type="submit">Save the limit</button></div>
  </form>
<?php foreach ($list as $x): ?>
  <form method="post" action="com_settings_action.php" class="box" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="disc_save"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
    <div class="grid3">
      <?= f_input('name', 'Name', $x['name'], array('required' => 1, 'maxlength' => 80)) ?>
      <?= f_select('dtype', 'Type', array('pct' => '% of sub-total', 'flat' => 'Flat ₹'), $x['dtype'], array('assoc' => 1)) ?>
      <?= f_input('value', 'Value', qty($x['value']), array('type' => 'number', 'min' => 0, 'step' => 'any', 'required' => 1)) ?>
    </div>
    <div class="tools" style="margin-top:12px"><button class="btn" type="submit">Save</button></div>
  </form>
  <div style="margin-top:6px"><?= post_button('com_settings_action.php', array('do' => 'disc_del', 'id' => $x['id']), 'Delete "' . $x['name'] . '"', 'mini danger', 'Delete this discount?') ?></div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
