<?php
/** Boxkart · change my password */
require __DIR__ . '/includes/init.php';

if (is_post()) {
    $cur = isset($_POST['current']) ? (string) $_POST['current'] : '';
    $new = isset($_POST['new']) ? (string) $_POST['new'] : '';
    $again = isset($_POST['again']) ? (string) $_POST['again'] : '';
    $hash = val('SELECT password_hash FROM users WHERE id = ?', array($USER['id']));
    if (!password_verify($cur, $hash)) {
        flash('err', 'The current password is not correct.');
    } elseif (strlen($new) < 8) {
        flash('err', 'The new password needs at least 8 characters.');
    } elseif ($new !== $again) {
        flash('err', 'The two new passwords are not the same.');
    } elseif ($new === $cur) {
        flash('err', 'The new password must be different from the current one.');
    } else {
        q('UPDATE users SET password_hash = ?, must_change = 0 WHERE id = ?', array(password_hash($new, PASSWORD_DEFAULT), $USER['id']));
        log_activity('Password changed', $USER['username']);
        flash('ok', 'Password changed.');
        redirect($USER['must_change'] ? 'dashboard.php' : 'password.php');
    }
    redirect('password.php');
}

$page = array('title' => 'Change password', 'crumb' => 'Settings', 'active' => 'password');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
<?php if ($USER['must_change']): ?><div class="flash warn">This is a new login. Set your own password to continue. The current password is the one you were given.</div><?php endif; ?>
  <?= panel_head('Change password', 'Signed in as ' . $USER['username'] . '. Use at least 8 characters.') ?>
  <form method="post" action="password.php" style="margin-top:16px" autocomplete="off">
    <?= csrf_field() ?>
    <div class="form">
      <?= f_input('current', 'Current password', '', array('type' => 'password', 'required' => 1, 'full' => 1, 'attr' => 'autocomplete="current-password"')) ?>
      <?= f_input('new', 'New password', '', array('type' => 'password', 'required' => 1, 'attr' => 'autocomplete="new-password" minlength="8"')) ?>
      <?= f_input('again', 'New password again', '', array('type' => 'password', 'required' => 1, 'attr' => 'autocomplete="new-password" minlength="8"')) ?>
    </div>
    <?= form_foot('Change password', 'dashboard.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
