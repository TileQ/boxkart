<?php
/** Boxkart · sign in */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

if (current_user()) {
    redirect('dashboard.php');
}
$error = '';
$username = '';
if (is_post()) {
    $username = post('username');
    $res = attempt_login($username, isset($_POST['password']) ? (string) $_POST['password'] : '');
    if ($res[0]) {
        log_activity('Signed in', $res[1]['username']);
        redirect($res[1]['role'] === 'super_admin' ? 'dashboard_super.php' : 'dashboard.php');
    }
    $error = $res[1];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in · <?= e(BRAND) ?></title>
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/css/app.css?v=2">
<link rel="stylesheet" href="assets/css/theme.css?v=5">
</head>
<body class="login">
<div class="loginside">
<form class="loginbox" method="post" action="login.php" autocomplete="on">
  <?= csrf_field() ?>
  <div class="logo"><img src="assets/logo.svg" alt="Boxkart" style="height:40px;width:auto;display:block"><b style="font-size:12px;letter-spacing:.06em;text-transform:uppercase;opacity:.7;margin-left:10px">Admin</b></div>
  <h1>Sign in</h1>
  <p class="note">Use the username and password given to you.</p>
  <?php if ($error): ?><div class="flash err" style="margin-top:14px"><?= e($error) ?></div><?php endif; ?>
  <?php if (get('expired')): ?><div class="flash warn" style="margin-top:14px">You were signed out after a long break. Sign in again.</div><?php endif; ?>
  <?php if (get('out')): ?><div class="flash ok" style="margin-top:14px">You have signed out.</div><?php endif; ?>
  <div class="f"><label for="username">Username</label><input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus></div>
  <div class="f"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
  <button class="btn" type="submit">Sign in</button>
  <p class="note" style="margin-top:16px;text-align:center">Team sign-in. <a href="portal_login.php" style="color:var(--green-dark);font-weight:650">Client login</a> · <a href="home.php" style="color:var(--green-dark);font-weight:650">Public site</a></p>
</form>
</div>
</body>
</html>
