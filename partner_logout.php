<?php
/** Boxkart · Partner login: sign out */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

unset($_SESSION['pnid'], $_SESSION['pnseen']);
session_regenerate_id(true);
redirect('partner_login.php');
