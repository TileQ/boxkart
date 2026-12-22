<?php
/**
 * Boxkart · shared helpers: escaping, formatting, input, flash messages, settings, activity log
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
/** Escape text for HTML. */
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Indian grouping: 1234567.5 -> 12,34,567.50 (decimals only when needed). */
function inr_group($n, $dec = 0)
{
    $neg = $n < 0;
    $n = abs((float) $n);
    $s = number_format($n, $dec, '.', '');
    $parts = explode('.', $s);
    $int = $parts[0];
    if (strlen($int) > 3) {
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $int = $rest . ',' . $last3;
    }
    return ($neg ? '-' : '') . $int . (isset($parts[1]) ? '.' . $parts[1] : '');
}

/** ₹12,34,567 */
function money($n)
{
    $n = (float) $n;
    $dec = (abs($n - round($n)) > 0.004) ? 2 : 0;
    return ($n < 0 ? '−' : '') . '₹' . inr_group(abs($n), $dec);
}

/** ₹1.20 Cr · ₹18.75 L · ₹45,000 */
function money_short($n)
{
    $n = (float) $n;
    $a = abs($n);
    $sign = $n < 0 ? '−' : '';
    if ($a >= 10000000) {
        return $sign . '₹' . number_format($a / 10000000, 2) . ' Cr';
    }
    if ($a >= 100000) {
        return $sign . '₹' . number_format($a / 100000, 2) . ' L';
    }
    return $sign . '₹' . inr_group($a);
}

/** A quantity without trailing zeros: 12.50 -> 12.5, 12.00 -> 12 */
function qty($n)
{
    $s = number_format((float) $n, 2, '.', '');
    $s = rtrim(rtrim($s, '0'), '.');
    return $s === '' ? '0' : $s;
}

/** 2026-08-01 -> 01-08-2026 ; empty -> — */
function d($ymd)
{
    if (!$ymd || $ymd === '0000-00-00') {
        return '—';
    }
    $t = strtotime($ymd);
    return $t ? date('d-m-Y', $t) : '—';
}

function today()
{
    return date('Y-m-d');
}

/** A date from a form: valid Y-m-d or null. */
function date_or_null($s)
{
    $s = trim((string) $s);
    if ($s === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $s);
    return ($dt && $dt->format('Y-m-d') === $s) ? $s : null;
}

/** Days from a date to today (0 when the date is today or missing). */
function days_since($ymd)
{
    if (!$ymd) {
        return 0;
    }
    $a = new DateTime($ymd);
    $b = new DateTime(today());
    return max(0, (int) $a->diff($b)->format('%r%a'));
}

function post($k, $default = '')
{
    return isset($_POST[$k]) ? (is_array($_POST[$k]) ? $_POST[$k] : trim((string) $_POST[$k])) : $default;
}

function get($k, $default = '')
{
    return isset($_GET[$k]) ? (is_array($_GET[$k]) ? $_GET[$k] : trim((string) $_GET[$k])) : $default;
}

/** A number from a form: commas and the rupee sign are dropped. */
function num($v)
{
    $v = preg_replace('/[,₹\s]/u', '', (string) $v);
    return is_numeric($v) ? (float) $v : 0.0;
}

function is_post()
{
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Only allow a return address inside this application. */
function safe_back($url, $fallback)
{
    $url = (string) $url;
    if ($url !== '' && preg_match('/^[a-z0-9_]+\.php(\?[^\r\n]*)?$/i', $url)) {
        return $url;
    }
    return $fallback;
}

// ---- flash messages ----------------------------------------------------
function flash($type, $msg)
{
    $_SESSION['flash'][] = array($type, $msg);
}

function flash_html()
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $h = '';
    foreach ($_SESSION['flash'] as $f) {
        $h .= '<div class="flash ' . e($f[0]) . '">' . e($f[1]) . '</div>';
    }
    unset($_SESSION['flash']);
    return $h;
}

// ---- CSRF ---------------------------------------------------------------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(20));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check()
{
    $sent = isset($_POST['_csrf']) ? (string) $_POST['_csrf'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? (string) $_SERVER['HTTP_X_CSRF_TOKEN'] : '');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

// ---- settings -------------------------------------------------------------
function setting($key, $default = '')
{
    static $all = null;
    if ($all === null) {
        $all = pairs('SELECT skey, svalue FROM settings');
    }
    return (isset($all[$key]) && $all[$key] !== null && $all[$key] !== '') ? $all[$key] : $default;
}

function save_setting($key, $value)
{
    q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', array($key, $value));
}

// ---- lookups ----------------------------------------------------------------
/** Names of a pick list (loss_reason, hold_reason, payment_terms, payment_mode, store_location, uom ...). */
function lookup($type)
{
    $out = array();
    foreach (rows('SELECT name FROM jw_lookups WHERE ltype = ? ORDER BY sort_order, name', array($type)) as $r) {
        $out[] = $r['name'];
    }
    return $out;
}

/** Names of people in a role (owner, estimator, operator, store, dispatch). */
function people($role)
{
    $out = array();
    foreach (rows('SELECT name FROM jw_people WHERE role = ? AND is_active = 1 ORDER BY name', array($role)) as $r) {
        $out[] = $r['name'];
    }
    return $out;
}

// ---- activity log -----------------------------------------------------------
function log_activity($action, $ref = '', $detail = '')
{
    try {
        insert('activity_log', array(
            'user_id' => isset($_SESSION['uid']) ? $_SESSION['uid'] : null,
            'action'  => $action,
            'ref'     => $ref,
            'detail'  => mb_substr((string) $detail, 0, 250),
            'ip'      => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
        ));
    } catch (Exception $ex) {
        // the log must never stop the work itself
    }
}

/** Send rows to the browser as a CSV file that Excel opens. */
function csv_download($filename, $head, $data)
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $head);
    foreach ($data as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}
