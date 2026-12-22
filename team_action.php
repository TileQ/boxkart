<?php
/** Boxkart · Settings · Team logins · add a login, change a role, new temporary password, disable or enable */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('team.php');
}
$do = post('do');
$roles = roles();
$temp = function () {
    // easy to read aloud: no 0/O or 1/l
    $a = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 10; $i++) {
        $s .= $a[random_int(0, strlen($a) - 1)];
    }
    return $s;
};

if ($do === 'add') {
    $name = mb_substr(post('name'), 0, 100);
    $un = mb_strtolower(post('username'));
    if ($name === '' || !preg_match('/^[a-z0-9._\-]{3,60}$/', $un) || !isset($roles[post('role')])) {
        flash('err', 'Enter the name, a username of 3 or more letters and numbers, and the role.');
        redirect('team.php');
    }
    if (val('SELECT COUNT(*) FROM users WHERE username = ?', array($un))) {
        flash('err', 'The username ' . $un . ' is already used.');
        redirect('team.php');
    }
    $pw = $temp();
    insert('users', array('name' => $name, 'username' => $un, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => post('role'), 'phone' => mb_substr(post('phone'), 0, 20),
        'email' => mb_substr(post('email'), 0, 120), 'is_supervisor' => post('is_supervisor') === '1' ? 1 : 0, 'must_change' => 1));
    $_SESSION['new_login'] = array($name, $un, $pw);
    log_activity('Team login created', $un, $roles[post('role')][0]);
    flash('ok', 'Login created for ' . $name . '.');
    redirect('team.php');
}

$u = row('SELECT * FROM users WHERE id = ?', array((int) post('id')));
if (!$u || (int) $u['id'] === (int) $USER['id']) {
    flash('err', 'You cannot change your own login here.');
    redirect('team.php');
}
// the last super admin can never be locked out
$last_super = $u['role'] === 'super_admin' && $u['is_active'] && (int) val("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND is_active = 1") <= 1;

if ($do === 'role' && isset($roles[post('role')])) {
    if ($last_super && post('role') !== 'super_admin') {
        flash('err', 'Keep at least one active super admin.');
    } else {
        q('UPDATE users SET role = ? WHERE id = ?', array(post('role'), $u['id']));
        log_activity('Team role changed', $u['username'], $roles[post('role')][0]);
        flash('ok', $u['name'] . ' is now ' . $roles[post('role')][0] . '.');
    }
} elseif ($do === 'toggle') {
    if ($last_super) {
        flash('err', 'Keep at least one active super admin.');
    } else {
        q('UPDATE users SET is_active = 1 - is_active, failed_logins = 0, locked_until = NULL WHERE id = ?', array($u['id']));
        log_activity($u['is_active'] ? 'Team login disabled' : 'Team login enabled', $u['username']);
        flash('ok', $u['name'] . ($u['is_active'] ? ' can no longer sign in.' : ' can sign in again.'));
    }
} elseif ($do === 'reset') {
    $pw = $temp();
    q('UPDATE users SET password_hash = ?, must_change = 1, failed_logins = 0, locked_until = NULL WHERE id = ?', array(password_hash($pw, PASSWORD_DEFAULT), $u['id']));
    $_SESSION['new_login'] = array($u['name'], $u['username'], $pw);
    log_activity('Team password reset', $u['username']);
    flash('ok', 'New temporary password made for ' . $u['name'] . '.');
}
redirect('team.php');
