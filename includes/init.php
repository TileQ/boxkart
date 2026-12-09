<?php
/**
 * B360 · every page behind the login starts with:  require __DIR__ . '/includes/init.php';
 * It loads the configuration, opens the session, checks the login and checks the form token.
 */
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
// Always write PHP errors to the server log (Railway deploy logs), never to the page.
ini_set('log_errors', '1');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/jobwork_lib.php';
require_once __DIR__ . '/doc.php';
require_once __DIR__ . '/sales_lib.php';
require_once __DIR__ . '/com_lib.php';
require_once __DIR__ . '/com_print.php';
require_once __DIR__ . '/lib_lib.php';
require_once __DIR__ . '/factory_lib.php';
require_once __DIR__ . '/box_lib.php';
require_once __DIR__ . '/order_lib.php';
require_once __DIR__ . '/prod_lib.php';
require_once __DIR__ . '/crm_lib.php';
require_once __DIR__ . '/fx_lib.php';
require_once __DIR__ . '/portal_lib.php';
require_once __DIR__ . '/alert_lib.php';

start_session();

$USER = null;
if (!defined('B360_PUBLIC')) {
    $USER = require_login();
    require_area();
    // a login made by the super admin must set its own password first
    if ($USER['must_change'] && !in_array(basename($_SERVER['SCRIPT_NAME']), array('password.php', 'logout.php'), true)) {
        header('Location: password.php?first=1');
        exit;
    }
}
if (is_post()) {
    csrf_check();
}
