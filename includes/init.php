<?php
/**
 * Boxkart · every page behind the login starts with:  require __DIR__ . '/includes/init.php';
 * It loads the configuration, opens the session, checks the login and checks the form token.
 */
require_once __DIR__ . '/../config/config.php';
defined('BRAND') || define('BRAND', 'Boxkart');
defined('BRAND_TAG') || define('BRAND_TAG', 'Modular units & box ordering platform');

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
require_once __DIR__ . '/mat_lib.php';
require_once __DIR__ . '/cmat_lib.php';
require_once __DIR__ . '/pur_lib.php';
require_once __DIR__ . '/cal_lib.php';
require_once __DIR__ . '/att_lib.php';
require_once __DIR__ . '/hr_lib.php';
require_once __DIR__ . '/fin_lib.php';
require_once __DIR__ . '/cu_lib.php';
require_once __DIR__ . '/mm_lib.php';
require_once __DIR__ . '/acc_lib.php';
require_once __DIR__ . '/lab_lib.php';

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
