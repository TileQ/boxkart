<?php
/** Boxkart · Fixio · three entries the office makes by hand, which the HTML screens have no form for: a service request from a phone call, a warranty or AMC cover, a partner firm that applied */
require __DIR__ . '/includes/init.php';

$what = in_array(get('what'), array('request', 'cover', 'partner'), true) ? get('what') : 'request';
$back = array('request' => 'fx_requests.php', 'cover' => 'fx_warranty.php', 'partner' => 'fx_partners.php');
$active = array('request' => 'fxreq', 'cover' => 'fxwar', 'partner' => 'fxpart');
$title = array('request' => 'Service request by phone', 'cover' => 'Add a warranty or an AMC', 'partner' => 'Enter a firm that applied');
$plans = rows('SELECT id, name FROM fx_plans WHERE is_active = 1 ORDER BY name');
$page = array('title' => $title[$what], 'crumb' => 'Fixio', 'active' => $active[$what]);
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($title[$what], 'Saved straight to the Fixio records; it shows on the Fixio screen at once.', '<a class="btn ghost" href="' . $back[$what] . '">← Back</a>') ?>
  <form method="post" action="fx_action.php"><?= csrf_field() ?>
<?php if ($what === 'request'): ?>
    <input type="hidden" name="do" value="req_add">
    <div class="form" style="grid-template-columns:repeat(3,1fr)"><?= f_input('customer', 'Customer', '', array('required' => 1, 'maxlength' => 150)) ?><?= f_input('phone', 'Mobile', '', array('required' => 1, 'maxlength' => 20)) ?><?= f_select('service', 'Service', fx_service_list()) ?>
      <?= f_input('address', 'Site address', '', array('maxlength' => 255)) ?><?= f_input('note', 'What is needed', '', array('maxlength' => 400, 'full' => 1)) ?></div>
    <?= form_foot('Add the request', $back[$what]) ?>
<?php elseif ($what === 'cover'): ?>
    <input type="hidden" name="do" value="con_add">
    <div class="form" style="grid-template-columns:repeat(4,1fr)"><?= f_select('kind', 'Type', array('AMC', 'Warranty'), 'AMC') ?>
      <div class="f"><label>Plan</label><select name="plan_id"><option value="">No plan</option><?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
      <?= f_input('customer', 'Customer', '', array('required' => 1, 'maxlength' => 150)) ?><?= f_input('phone', 'Mobile', '', array('maxlength' => 20)) ?>
      <?= f_input('covers', 'What is covered', '', array('maxlength' => 200, 'placeholder' => 'Kitchen and 2 wardrobes')) ?><?= f_input('address', 'Site address', '', array('maxlength' => 255)) ?>
      <?= f_input('start_date', 'From', today(), array('type' => 'date', 'required' => 1)) ?><?= f_input('months', 'Months', '12', array('type' => 'number', 'min' => 1, 'max' => 120)) ?></div>
    <?= form_foot('Add the cover', $back[$what]) ?>
<?php else: ?>
    <input type="hidden" name="do" value="fp_add">
    <div class="form" style="grid-template-columns:repeat(3,1fr)"><?= f_input('firm', 'Firm', '', array('required' => 1, 'maxlength' => 150)) ?><?= f_input('contact', 'Contact name', '', array('required' => 1, 'maxlength' => 100)) ?><?= f_input('phone', 'Mobile', '', array('required' => 1, 'maxlength' => 20)) ?>
      <?= f_input('city', 'City', '', array('maxlength' => 80)) ?><?= f_input('team_size', 'People in the crew', '2', array('type' => 'number', 'min' => 1, 'max' => 200)) ?><?= f_input('services', 'What they install', '', array('maxlength' => 250, 'placeholder' => 'Furniture, Commercial, After-care')) ?></div>
    <?= form_foot('Add', $back[$what]) ?>
<?php endif; ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
