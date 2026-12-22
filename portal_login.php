<?php
/** Boxkart · client portal · sign in with the Client ID */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

if (portal_client()) {
    redirect(see('ch_box') ? 'portal_units.php' : 'portal.php');
}
$err = '';
$idv = '';
if (is_post()) {
    $idv = post('login_id');
    $r = portal_attempt_login($idv, isset($_POST['password']) ? (string) $_POST['password'] : '');
    if ($r[0]) {
        redirect(see('ch_box') ? 'portal_units.php' : 'portal.php');
    }
    $err = $r[1];
}
portal_head('Client login');
?>
<div class="narrow" style="max-width:420px"><h2>Client login</h2><p class="lead">Use the Client ID and password Boxkart gave you.</p>
  <form class="card1" method="post" action="portal_login.php"><?= csrf_field() ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<?php if (get('expired')): ?><div class="flash warn">You were signed out after a long break. Sign in again.</div><?php endif; ?>
    <div class="f"><label for="login_id">Client ID</label><input id="login_id" name="login_id" value="<?= e($idv) ?>" placeholder="BK-1001" autocomplete="username" required autofocus></div>
    <div class="f" style="margin-top:14px"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn" type="submit" style="width:100%;margin-top:20px;padding:12px">Sign in</button>
    <p class="note" style="margin-top:14px">No login yet? <a href="join.php" style="color:var(--green-dark);font-weight:650">Ask for one</a>. Forgot the password? Call Boxkart and we will reset it.</p></form></div>
<?php portal_foot();
