<?php
/**
 * Boxkart · sign-in, session and sign-out
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('b360sid');
    session_set_cookie_params(0, '/', '', $secure, true);
    session_start();
}

function current_user()
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : row('SELECT id, name, username, role, is_active, is_supervisor, must_change FROM users WHERE id = ?', array($_SESSION['uid']));
    }
    return $u;
}

/** Every page behind the login calls this (through includes/init.php). */
function require_login()
{
    $u = current_user();
    $idle = isset($_SESSION['seen']) ? (time() - $_SESSION['seen']) : 0;
    if (!$u || !$u['is_active'] || $idle > SESSION_IDLE_MINUTES * 60) {
        // only the team sign-in is cleared: a client signed in to the portal in the same browser stays signed in
        unset($_SESSION['uid'], $_SESSION['seen']);
        header('Location: login.php' . ($idle > SESSION_IDLE_MINUTES * 60 ? '?expired=1' : ''));
        exit;
    }
    $_SESSION['seen'] = time();
    return $u;
}

/**
 * Check a username and password.
 * Returns array(true, user) or array(false, message).
 */
function attempt_login($username, $password)
{
    $u = row('SELECT * FROM users WHERE username = ?', array($username));
    // the same message for a wrong name and a wrong password
    $bad = 'The username or password is not correct.';
    if (!$u) {
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return array(false, $bad);
    }
    if (!$u['is_active']) {
        return array(false, 'This login is disabled.');
    }
    if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $mins = (int) ceil((strtotime($u['locked_until']) - time()) / 60);
        return array(false, 'Too many wrong passwords. Try again in ' . $mins . ' minute' . ($mins === 1 ? '' : 's') . '.');
    }
    if (!password_verify($password, $u['password_hash'])) {
        $fails = (int) $u['failed_logins'] + 1;
        if ($fails >= LOGIN_MAX_FAILS) {
            q('UPDATE users SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE) WHERE id = ?', array($u['id']));
            return array(false, 'Too many wrong passwords. This login is locked for ' . LOGIN_LOCK_MINUTES . ' minutes.');
        }
        q('UPDATE users SET failed_logins = ? WHERE id = ?', array($fails, $u['id']));
        return array(false, $bad);
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', array(password_hash($password, PASSWORD_DEFAULT), $u['id']));
    }
    q('UPDATE users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', array($u['id']));
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['seen'] = time();
    return array(true, $u);
}

function logout()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- roles: what each team login may open ---------- */
function roles()
{
    return array(
        'super_admin' => array('Super admin', 'Controls everything: every page, prices, team logins and company details.'),
        'accounts'    => array('Accounts team', 'Checks every payment with the bank and confirms it; sees the orders and what is due.'),
        'pdesign'     => array('Production design', 'Checks every paid order (sizes, specification, hardware, cutlist) and releases it to production, or sends a query to the office.'),
        'admin'       => array('Admin', 'Leads, clients, quotations, orders, payments, sales, documents and prices. Cannot manage team logins or company details.'),
        'designer'    => array('Designer', 'Box list, box builder, standard specifications, Cutlist Pro, and My site work: site visits and design work assigned by the office.'),
        'prod'        => array('Production', 'Production planning, piece tracking, packing and labels, job cards, material and stock. A supervisor can also undo a step.'),
        'dispatch'    => array('Dispatch', 'Loads packed orders once the balance is in, records the vehicle, sends part loads and prints delivery notes.'),
        'fitter'      => array('Site fitter', 'Receives each load at the site, reports short or damaged pieces, and marks boxes fixed.'),
        'hr'          => array('HR & Admin', 'Employees, leave, payroll, responsibilities and performance, attendance and holidays.'),
    );
}

/** The area a page belongs to, from its file name. */
function area_of($script)
{
    $f = basename(parse_url($script, PHP_URL_PATH));
    if (in_array($f, array('index.php', 'password.php', 'logout.php', 'login.php', 'dashboard.php', 'dashboard_super.php', 'alerts.php', 'calendar.php', 'calendar_action.php', 'attendance.php', 'attendance_action.php', 'daily_report.php', 'my_leave.php', 'my_leave_action.php', 'my_payslip.php', 'approvals.php', 'factory.php', 'factory_action.php'), true)) {
        return 'open';
    }
    $map = array(
        'team' => 'team', 'brand_move' => 'team', 'company' => 'team', 'activity' => 'activity',
        'fixio' => 'fixio', 'fx_' => 'fixio', 'partner' => 'partners',
        'client_updates' => 'crm', 'customers' => 'crm', 'crm_' => 'crm', 'client_accounts' => 'crm', 'client_see' => 'crm', 'login_requests' => 'crm', 'enquiries' => 'crm', 'public_site' => 'crm', 'demo_videos' => 'team',
        'order_plan' => 'factory', 'job_' => 'factory', 'work_type' => 'jobwork', 'master' => 'jobwork',
        'client_material' => 'store', 'pur_' => 'store', 'purchasing' => 'store', 'material' => 'store', 'grn_' => 'store', 'dc_' => 'store', 'stock' => 'store',
        'design_work' => 'mywork', 'survey' => 'mywork', 'design_check' => 'designcheck', 'prod_' => 'production', 'factory' => 'production', 'packing' => 'production', 'labels' => 'production', 'dispatch' => 'dispatch', 'site_' => 'site',
        'acc_export' => 'finance', 'cashflow' => 'finance', 'budget' => 'finance', 'finance_' => 'finance', 'machines' => 'production', 'register' => 'docs', 'people' => 'people', 'labour' => 'people', 'holidays' => 'people', 'orders' => 'orders', 'order_' => 'orders', 'assist' => 'orders', 'quotations' => 'orders', 'messages' => 'orders', 'm2d_' => 'orders',
        'sales_' => 'sales', 'com_' => 'docs', 'box_lookup' => 'docs', 'box' => 'boxes', 'cost_mgmt' => 'boxes',
        'library' => 'materials', 'mat_' => 'materials', 'trade_tiers' => 'materials', 'cutlist' => 'cutlist',
    );
    foreach ($map as $prefix => $area) {
        if (strpos($f, $prefix) === 0) {
            return $area;
        }
    }
    return 'jobwork';
}

function role_areas($role)
{
    $all = array('mywork', 'designcheck', 'fixio', 'partners', 'crm', 'jobwork', 'factory', 'store', 'orders', 'production', 'dispatch', 'site', 'sales', 'docs', 'boxes', 'materials', 'cutlist', 'activity', 'team', 'people', 'finance');
    $r = array(
        'super_admin' => $all,
        'admin'       => array_diff($all, array('team')),
        'designer'    => array('boxes', 'cutlist', 'mywork'),
        'accounts'    => array('orders', 'people', 'finance'),
        'hr'          => array('people'),
        'pdesign'     => array('designcheck', 'orders', 'boxes', 'cutlist', 'production'),
        'prod'        => array('factory', 'store', 'cutlist', 'orders', 'production'),
        'dispatch'    => array('store', 'orders', 'dispatch'),
        'fitter'      => array('site'),
    );
    return isset($r[$role]) ? $r[$role] : array();
}

function can_open($script)
{
    global $USER;
    $a = area_of($script);
    return $a === 'open' || ($USER && in_array($a, role_areas($USER['role']), true));
}

/** Only these roles may change data in an area they can otherwise only read. */
function is_office()
{
    global $USER;
    return $USER && in_array($USER['role'], array('super_admin', 'admin'), true);
}

/** Called for every page behind the login: a role that may not open this page goes to its dashboard. */
function require_area()
{
    if (!can_open($_SERVER['SCRIPT_NAME'])) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') === 0)) {
            http_response_code(403);
            exit('Not allowed for this login.');
        }
        flash('err', 'Your login cannot open that page.');
        header('Location: dashboard.php');
        exit;
    }
}

