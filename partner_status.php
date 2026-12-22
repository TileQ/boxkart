<?php
/** Boxkart · public website · Check my registration (partner network): reference + mobile number; opens the update when the Registration desk asked for more */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$r = null;
$err = '';
$ref = '';
$mob = '';
if (is_post()) {
    $ref = mb_strtoupper(trim(post('ref')));
    $mob = preg_replace('/\D/', '', post('mobile'));
    $mob = strlen($mob) === 12 && substr($mob, 0, 2) === '91' ? substr($mob, 2) : $mob;
    // eight checks in ten minutes for one visitor: enough to check, update and check again
    $now = time();
    $tries = isset($_SESSION['pf']['pstatus']) ? array_filter($_SESSION['pf']['pstatus'], function ($t) use ($now) {
        return $t > $now - 600;
    }) : array();
    $tries[] = $now;
    $_SESSION['pf']['pstatus'] = $tries;
    if (post('website') !== '' || count($tries) > 8) {
        $err = 'That was tried too many times. Please wait ten minutes.';
    } else {
        $r = row("SELECT * FROM partners WHERE REPLACE(partner_no, '-', '') = ? AND phone = ?", array(str_replace('-', '', $ref), $mob));
        if (!$r) {
            $err = 'No registration with that reference and mobile number.';
        } elseif (post('go') === 'update' && $r['status'] === 'info') {
            $_SESSION['pnupd'] = (int) $r['id'];
            redirect('partner_join.php');
        }
    }
}
$st = array('pending' => array('Submitted', 'blue'), 'info' => array('More information asked', 'amber'), 'approved' => array('Approved · to activate', 'purple'), 'active' => array('Active', 'green'), 'rejected' => array('Rejected', 'grey'), 'off' => array('Suspended', 'grey'));
portal_head('Partners', 'partner_join.php');
?>
<div class="narrow" style="max-width:560px"><h2>Check my registration</h2><p class="lead">Enter the reference you received and your mobile number.</p>
  <form class="card1" method="post" action="partner_status.php"><?= csrf_field() ?><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
    <div class="form"><?= f_input('ref', 'Reference', $ref, array('required' => 1, 'maxlength' => 20, 'placeholder' => 'PN-001')) ?><?= f_input('mobile', 'Mobile number', $mob, array('required' => 1, 'maxlength' => 14, 'attr' => 'inputmode="tel"')) ?></div>
    <div class="mfoot"><a class="btn ghost" href="partner_join.php">Register</a><button class="btn" type="submit">Check</button></div>
<?php if ($r): ?>
    <div class="box" style="margin-top:16px"><p><?= pill($st[$r['status']][0], $st[$r['status']][1]) ?> <b style="font-family:ui-monospace,monospace"><?= e($r['partner_no']) ?></b> · <?= e($r['name']) ?></p>
<?php if ($r['status'] === 'info'): ?><p><b>The Registration Desk asks:</b> <?= e($r['desk_msg']) ?></p><button class="btn" type="submit" name="go" value="update">Update my registration</button>
<?php elseif ($r['status'] === 'approved'): ?><p>Approved. Your partner ID is <b style="font-family:ui-monospace,monospace"><?= e($r['partner_no']) ?></b>. Activate your account with the code sent to you.</p><a class="btn" href="partner_login.php?mode=act&amp;id=<?= e($r['partner_no']) ?>">Activate my account</a>
<?php elseif ($r['status'] === 'active'): ?><p>Your account is active. Log in with <b style="font-family:ui-monospace,monospace"><?= e($r['partner_no']) ?></b>.</p><a class="btn" href="partner_login.php">Partner login</a>
<?php elseif ($r['status'] === 'rejected'): ?><p>Not approved this time.<?= $r['desk_msg'] !== '' ? ' ' . e($r['desk_msg']) : '' ?></p>
<?php elseif ($r['status'] === 'off'): ?><p>This account is suspended. Contact Boxkart.</p>
<?php else: ?><p>The Registration Desk is checking it.</p><?php endif; ?></div>
<?php endif; ?>
  </form></div>
<?php portal_foot();
