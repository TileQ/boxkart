<?php
/** Boxkart · client portal · set or change my password */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
if (assist_on()) {
    flash('warn', 'The password is the client\'s own. It cannot be changed in assisted mode.');
    redirect('portal.php');
}
if (is_post()) {
    $cur = isset($_POST['current']) ? (string) $_POST['current'] : '';
    $new = isset($_POST['new']) ? (string) $_POST['new'] : '';
    $__tbl = $C['mid'] ? 'client_members' : 'client_accounts';
    $__pid = $C['mid'] ? $C['mid'] : $C['aid'];
    $hash = val('SELECT password_hash FROM ' . $__tbl . ' WHERE id = ?', array($__pid));
    if (!password_verify($cur, $hash)) {
        flash('err', 'The current password is not correct.');
    } elseif (strlen($new) < 8 || $new === $cur) {
        flash('err', 'The new password needs at least 8 characters and must be different.');
    } elseif ($new !== (isset($_POST['again']) ? (string) $_POST['again'] : '')) {
        flash('err', 'The two new passwords are not the same.');
    } else {
        q('UPDATE ' . $__tbl . ' SET password_hash = ?, must_change = 0 WHERE id = ?', array(password_hash($new, PASSWORD_DEFAULT), $__pid));
        flash('ok', 'Password saved.');
        redirect('portal.php');
    }
    redirect('portal_password.php');
}
portal_head('Password', 'portal_profile.php');
?>
<div class="narrow" style="max-width:460px"><h2><?= $C['must_change'] ? 'Set your password' : 'Change password' ?></h2><p class="lead"><?= $C['must_change'] ? 'This is your first sign-in. Choose your own password to continue.' : 'Use at least 8 characters.' ?></p>
  <form class="card1" method="post" action="portal_password.php" autocomplete="off"><?= csrf_field() ?>
    <div class="f"><label><?= $C['must_change'] ? 'The password Boxkart gave you' : 'Current password' ?></label><input type="password" name="current" required autocomplete="current-password"></div>
    <div class="f" style="margin-top:14px"><label>New password</label><input type="password" name="new" required minlength="8" autocomplete="new-password"></div>
    <div class="f" style="margin-top:14px"><label>New password again</label><input type="password" name="again" required minlength="8" autocomplete="new-password"></div>
    <button class="btn" type="submit" style="margin-top:20px">Save the password</button></form></div>
<?php portal_foot();
