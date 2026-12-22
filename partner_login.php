<?php
/** Boxkart · Partner login: log in with the partner ID (or mobile) and password, or activate the account with the code from the Registration desk. An activation link opens the activation form filled in. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

if (partner_me()) {
    redirect('partner_app.php');
}
$act = get('mode') === 'act' || get('act') !== '' || post('mode') === 'act';
$idv = get('id');
$code = '';
if (preg_match('/^([A-Za-z0-9-]{3,20})\.(\d{6})$/', get('act'), $m)) {
    $idv = strtoupper($m[1]);
    $code = $m[2];
}
$err = '';
if (is_post()) {
    $idv = trim(post('id'));
    $pw = isset($_POST['pw']) ? (string) $_POST['pw'] : '';
    if ($act) {
        $code = trim(post('code'));
        $r = partner_activate($idv, $code, $pw);
    } else {
        $r = partner_attempt($idv, $pw);
    }
    if ($r[0]) {
        redirect('partner_app.php');
    }
    $err = $r[1];
}
portal_head('Partners', 'partner_join.php');
?>
<div class="narrow" style="max-width:440px"><h2>Partner login</h2><p class="lead">For approved Boxkart partners.</p>
  <div class="tools" style="margin-bottom:12px"><a class="btn<?= $act ? ' ghost' : '' ?>" href="partner_login.php">Log in</a><a class="btn<?= $act ? '' : ' ghost' ?>" href="partner_login.php?mode=act">Activate my account</a></div>
  <form class="card1" method="post" action="partner_login.php<?= $act ? '?mode=act' : '' ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="<?= $act ? 'act' : 'login' ?>">
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
    <div class="f"><label for="pl-id"><?= $act ? 'Partner ID' : 'Partner ID or mobile number' ?></label><input id="pl-id" name="id" value="<?= e($idv) ?>" placeholder="PN-001" autocomplete="username" required<?= $idv === '' ? ' autofocus' : '' ?>></div>
<?php if ($act): ?><div class="f" style="margin-top:14px"><label for="pl-code">Activation code</label><input id="pl-code" name="code" value="<?= e($code) ?>" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required></div><?php endif; ?>
    <div class="f" style="margin-top:14px"><label for="pl-pw"><?= $act ? 'Choose a password' : 'Password' ?></label><input id="pl-pw" name="pw" type="password" autocomplete="<?= $act ? 'new-password' : 'current-password' ?>" required<?= $idv !== '' ? ' autofocus' : '' ?>></div>
<?php if ($act): ?><p class="note" style="margin-top:8px">At least 8 characters, with a letter and a number.</p><?php endif; ?>
    <button class="btn" type="submit" style="width:100%;margin-top:20px;padding:12px"><?= $act ? 'Activate and log in' : 'Log in' ?></button>
    <p class="note" style="margin-top:14px">Not registered? <a href="partner_join.php" style="color:var(--green-dark);font-weight:650">Register as a partner</a> · <a href="partner_status.php" style="color:var(--green-dark);font-weight:650">Check my registration</a><br>Forgot the password? Call Boxkart.</p></form></div>
<?php portal_foot();
