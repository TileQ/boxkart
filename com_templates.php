<?php
/** Boxkart · Quotes and invoices · Quotation templates / Invoice templates: the opening line, terms and notes a new document starts with */
require __DIR__ . '/includes/init.php';

$kind = get('kind') === 'i' ? 'i' : 'q';
$list = rows('SELECT * FROM com_templates WHERE kind = ? ORDER BY is_default DESC, id', array($kind));
$word = $kind === 'q' ? 'quotation' : 'invoice';
$page = array('title' => ucfirst($word) . ' templates', 'crumb' => 'Quotes and invoices', 'active' => $kind === 'q' ? 'ctq' : 'cti');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head(ucfirst($word) . ' templates', 'The opening line, notes and terms a new ' . $word . ' starts with. The default is picked first.',
      post_button('com_settings_action.php', array('do' => 'tpl_add', 'kind' => $kind), '+ Add a template', 'btn')) ?>
<?php foreach ($list as $t): ?>
  <form method="post" action="com_settings_action.php" class="box" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="tpl_save"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
    <div class="form">
      <?= f_input('name', 'Name', $t['name'], array('required' => 1, 'maxlength' => 60)) ?>
      <div class="f"><label>Default</label><label style="font-weight:400;font-size:13px"><input type="checkbox" name="is_default" value="1"<?= $t['is_default'] ? ' checked' : '' ?>> New <?= $word ?>s start with this one</label></div>
      <?= f_input('intro', 'Opening line', $t['intro'], array('full' => 1, 'maxlength' => 300)) ?>
      <?= f_area('terms', 'Terms (one per line)', $t['terms'], array('full' => 1, 'rows' => 4, 'maxlength' => 2000)) ?>
      <?= f_area('notes', 'Notes', $t['notes'], array('full' => 1, 'rows' => 2, 'maxlength' => 600)) ?>
    </div>
    <div class="tools" style="margin-top:12px"><button class="btn" type="submit">Save</button></div>
  </form>
<?php if (count($list) > 1): ?>
  <div style="margin-top:6px"><?= post_button('com_settings_action.php', array('do' => 'tpl_del', 'id' => $t['id']), 'Delete "' . $t['name'] . '"', 'mini danger', 'Delete this template?') ?></div>
<?php endif; endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
