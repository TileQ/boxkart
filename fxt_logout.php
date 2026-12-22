<?php
/** Boxkart · Fixio technician: sign out */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
unset($_SESSION['fxt'], $_SESSION['fxtseen']);
redirect('fxt_login.php');
