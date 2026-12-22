<?php
/** Boxkart · sign out */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
if (current_user()) {
    log_activity('Signed out', current_user()['username']);
}
unset($_SESSION['assist'], $_SESSION['cid'], $_SESSION['cmid'], $_SESSION['cseen'], $_SESSION['cart']);
logout();
redirect('login.php?out=1');
