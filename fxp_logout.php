<?php
/** Boxkart · Fixio partner login · sign out */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
unset($_SESSION['fxp'], $_SESSION['fxpseen']);
session_regenerate_id(true);
redirect('fxp_login.php');
