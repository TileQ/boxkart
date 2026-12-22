<?php
/** Boxkart · Fixio partner login: sub-contractor firms sign in with their partner ID and PIN */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

if (fxp_sub()) {
    redirect('fxp.php');
}
$err = '';
$idv = '';
if (is_post()) {
    $idv = post('login_id');
    $r = fxp_attempt($idv, isset($_POST['pin']) ? (string) $_POST['pin'] : '');
    if ($r[0]) {
        redirect('fxp.php');
    }
    $err = $r[1];
}
portal_head('Fixio partner login');
?>
<div class="narrow" style="max-width:420px"><h2>Fixio partner login</h2><p class="lead">For installation firms working with Boxkart. Use the partner ID and PIN Boxkart gave you.</p>
  <form class="card1" method="post" action="fxp_login.php"><?= csrf_field() ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
    <div class="f"><label for="login_id">Partner ID or mobile</label><input id="login_id" name="login_id" value="<?= e($idv) ?>" placeholder="FXP-101" autocomplete="username" required autofocus></div>
    <div class="f" style="margin-top:14px"><label for="pin">PIN</label><input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="current-password" required></div>
    <button class="btn" type="submit" style="width:100%;margin-top:20px;padding:12px">Sign in</button>
    <p class="note" style="margin-top:14px">Forgot the PIN? Call Boxkart and we will make a new one.</p></form></div>
<?php portal_foot();
