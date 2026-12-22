<?php
/** Boxkart · Fixio technician login: technicians, supervisors and quality inspectors sign in with their technician ID and PIN */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

if (fxt_me()) {
    redirect('fxt.php');
}
$err = '';
$idv = '';
if (is_post()) {
    $idv = mb_substr(post('id'), 0, 12);
    $r = fxt_attempt($idv, isset($_POST['pin']) ? (string) $_POST['pin'] : '');
    if ($r[0]) {
        redirect('fxt.php');
    }
    $err = $r[1];
}
portal_head('Fixio technician login');
?>
<div class="narrow" style="max-width:420px"><h2>Technician login</h2><p class="lead">For Fixio technicians, supervisors and quality inspectors.</p>
  <form class="card1" method="post" action="fxt_login.php"><?= csrf_field() ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
    <div class="f"><label for="id">Technician ID</label><input id="id" name="id" value="<?= e($idv) ?>" maxlength="12" placeholder="FXT-001" autocapitalize="characters" autocomplete="username" required autofocus></div>
    <div class="f" style="margin-top:14px"><label for="pin">PIN</label><input id="pin" name="pin" type="password" maxlength="6" inputmode="numeric" autocomplete="current-password" required></div>
    <button class="btn" type="submit" style="width:100%;margin-top:20px;padding:12px">Open my jobs</button>
    <p class="note" style="margin-top:14px">Forgot the PIN? Call the Fixio office and we will make a new one.</p></form></div>
<?php portal_foot();
