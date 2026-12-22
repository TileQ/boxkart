<?php
/** Boxkart · Quotes and invoices · Payment terms: named terms with the advance and the wording printed on documents */
require __DIR__ . '/includes/init.php';

$list = rows('SELECT * FROM com_terms ORDER BY id');
$page = array('title' => 'Payment terms', 'crumb' => 'Quotes and invoices', 'active' => 'cpt');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Payment terms', 'Named payment terms with the advance and the wording printed on quotations and invoices.', post_button('com_settings_action.php', array('do' => 'term_add'), '+ Add payment terms', 'btn')) ?>
<?php foreach ($list as $x): ?>
  <form method="post" action="com_settings_action.php" class="box" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="term_save"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
    <div class="form">
      <?= f_input('name', 'Name', $x['name'], array('required' => 1, 'maxlength' => 80)) ?>
      <?= f_input('adv_pct', 'Advance %', qty($x['adv_pct']), array('type' => 'number', 'min' => 0, 'max' => 100, 'step' => 'any')) ?>
      <?= f_area('wording', 'Wording on the document', $x['wording'], array('full' => 1, 'rows' => 2, 'maxlength' => 600)) ?>
    </div>
    <div class="tools" style="margin-top:12px"><button class="btn" type="submit">Save</button></div>
  </form>
  <div style="margin-top:6px"><?= post_button('com_settings_action.php', array('do' => 'term_del', 'id' => $x['id']), 'Delete "' . $x['name'] . '"', 'mini danger', 'Delete these payment terms?') ?></div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
