<?php
/** Boxkart · client portal · my details */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
portal_head('Profile', 'portal_profile.php');
?>
<div class="narrow"><h2>Profile</h2><p class="lead">Your contact details. To change the firm name, GSTIN or price tier, call Boxkart.</p>
  <form class="card1" method="post" action="portal_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="profile">
    <?= kv(array(array('Firm', '<b>' . e($C['company']) . '</b>'), array('Client ID', e($C['login_id'])), array('GSTIN', e($C['gstin'] ? $C['gstin'] : '—')), array('Prices', e($C['tier_name'] ? $C['tier_name'] . ($C['tier_pct'] > 0 ? ' · ' . qty($C['tier_pct']) . '% off the list' : '') : 'List price')), array('Payment terms', e($C['terms'])))) ?>
    <div class="form" style="margin-top:18px"><?= f_input('name', 'Contact name', $C['name'], array('required' => 1, 'maxlength' => 100)) ?><?= f_input('phone', 'Mobile', $C['phone'], array('required' => 1, 'maxlength' => 20)) ?><?= f_input('address', 'Address', $C['address'], array('maxlength' => 255, 'full' => 1)) ?></div>
    <div class="mfoot"><a class="btn ghost" href="portal_password.php">Change password</a><button class="btn" type="submit">Save</button></div></form></div>
<?php portal_foot();
