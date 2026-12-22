<?php
/** Boxkart · client portal · sign out */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
if (assist_on()) {
    // an office user in assisted mode: leave the client's account, stay signed in to the office
    assist_note('Ended assisted session');
    $__cl = (int) $_SESSION['assist']['client_id'];
    unset($_SESSION['assist'], $_SESSION['cid'], $_SESSION['cmid'], $_SESSION['cseen'], $_SESSION['cart']);
    redirect('assist.php?client=' . $__cl);
}
unset($_SESSION['cid'], $_SESSION['cmid'], $_SESSION['cseen'], $_SESSION['cart']);
session_regenerate_id(true);
redirect('home.php');
