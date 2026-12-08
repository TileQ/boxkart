<?php
/** B360 · sign in */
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
<title>Sign in · <?= e(APP_NAME) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 rx=%277%27 fill=%27%235CA92F%27/%3E%3Ctext x=%2716%27 y=%2722%27 font-family=%27Arial%27 font-size=%2715%27 font-weight=%27700%27 text-anchor=%27middle%27 fill=%27white%27%3E360%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="assets/css/app.css?v=2">
<link rel="stylesheet" href="assets/css/theme.css?v=5">
</head>
<body class="login">
<div class="loginside">
<form class="loginbox" method="post" action="login.php" autocomplete="on">
  <?= csrf_field() ?>
  <div class="logo"><svg class="mark" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#4ea72e"/><path d="M16 6.5 7.5 10.8v10.4L16 25.5l8.5-4.3V10.8z" fill="none" stroke="#fff" stroke-width="1.7" stroke-linejoin="round"/><path d="M7.5 10.8 16 15l8.5-4.2M16 15v10.5M11.7 8.7l8.6 4.3" fill="none" stroke="#fff" stroke-width="1.7" stroke-linejoin="round"/></svg><b>B360 Admin</b></div>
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
