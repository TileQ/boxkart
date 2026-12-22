<?php
/**
 * Boxkart · People (the HTML's People pages, v265): employees, leave, payroll, responsibilities and reviews, holidays.
 * The payroll arithmetic is the HTML's hrPayRows265, line for line.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function hr_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT hol_date FROM hr_holidays LIMIT 1');
            q('SELECT id FROM hr_employees LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

function hr_depts()
{
    return array('Management', 'Office', 'Sales', 'Design', 'Production', 'Purchase', 'Accounts', 'Dispatch', 'Installation', 'HR & Admin');
}

/** kind => array(name, days in a year; 0 = not limited, counted as taken) */
function hr_leave_types()
{
    // the days a year are set in People > Leave and payroll settings
    return array('CL' => array('Casual leave', (float) setting('hr_days_CL', 12)), 'SL' => array('Sick leave', (float) setting('hr_days_SL', 12)), 'EL' => array('Earned leave', (float) setting('hr_days_EL', 15)), 'LOP' => array('Leave without pay', 0));
}

function hr_cfg()
{
    return array('basic' => (float) setting('hr_basic_pct', 50), 'pf' => (float) setting('hr_pf_pct', 12), 'pfCap' => (float) setting('hr_pf_cap', 15000), 'esi' => (float) setting('hr_esi_pct', 0.75),
        'esiCap' => (float) setting('hr_esi_cap', 21000), 'attLop' => setting('hr_att_lop', '0') === '1');
}

/** Who manages people, and who may open payroll. */
function hr_is_mgr()
{
    global $USER;
    return $USER && in_array($USER['role'], array('super_admin', 'admin', 'hr'), true);
}

function hr_can_pay()
{
    global $USER;
    return $USER && in_array($USER['role'], array('super_admin', 'hr', 'accounts'), true);
}

function hr_holidays()
{
    static $H = null;
    if ($H === null) {
        $H = hr_ready() ? pairs('SELECT hol_date, name FROM hr_holidays') : array();
    }
    return $H;
}

function hr_is_work_day($d)
{
    $H = hr_holidays();
    return date('N', strtotime($d)) !== '7' && !isset($H[$d]);
}

/** Working days from one day to another, both included: Sundays and holidays are left out. */
function hr_work_days($from, $to)
{
    $n = 0;
    for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        $n += hr_is_work_day($d) ? 1 : 0;
    }
    return $n;
}

function hr_leave_days($from, $to, $half)
{
    return $half && $from === $to ? 0.5 : hr_work_days($from, $to);
}

/** Every team login becomes an employee once; people without a login are added by hand. */
function hr_seed()
{
    if (!hr_ready()) {
        return 0;
    }
    $dept = array('super_admin' => 'Management', 'admin' => 'Office', 'designer' => 'Design', 'prod' => 'Production', 'dispatch' => 'Dispatch', 'fitter' => 'Installation', 'accounts' => 'Accounts', 'pdesign' => 'Design', 'hr' => 'HR & Admin');
    $roles = roles();
    $n = 0;
    foreach (rows('SELECT u.* FROM users u LEFT JOIN hr_employees e ON e.user_id = u.id WHERE u.is_active = 1 AND e.id IS NULL ORDER BY u.id') as $u) {
        insert('hr_employees', array('code' => hr_next_code(), 'name' => mb_substr($u['name'], 0, 120), 'user_id' => $u['id'], 'desig' => isset($roles[$u['role']]) ? $roles[$u['role']][0] : $u['role'],
            'dept' => isset($dept[$u['role']]) ? $dept[$u['role']] : 'Office', 'doj' => substr($u['created_at'], 0, 10), 'phone' => (string) $u['phone'], 'email' => (string) $u['email']));
        $n++;
    }
    return $n;
}

function hr_next_code()
{
    $n = (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING(code, 5) AS UNSIGNED)), 0) FROM hr_employees WHERE code LIKE 'EMP-%'");
    return 'EMP-' . str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT);
}

/** The employee record of the signed-in login, or null. */
function hr_me()
{
    global $USER;
    if (!$USER || !hr_ready()) {
        return null;
    }
    hr_seed();
    return row("SELECT * FROM hr_employees WHERE user_id = ? AND status <> 'left'", array($USER['id']));
}

/** Days of leave in a year by kind: approved, or of another status. */
function hr_used($empId, $year, $status = 'approved')
{
    return pairs('SELECT ltype, SUM(days) FROM hr_leaves WHERE emp_id = ? AND status = ? AND YEAR(from_date) = ? GROUP BY ltype', array($empId, $status, (int) $year));
}

/** The balance tiles of one employee, as stats rows. */
function hr_balance($empId)
{
    $y = (int) date('Y');
    $U = hr_used($empId, $y);
    $P = hr_used($empId, $y, 'pending');
    $out = array();
    foreach (hr_leave_types() as $k => $t) {
        $u = isset($U[$k]) ? (float) $U[$k] : 0;
        $out[] = array($t[0] . ($t[1] ? ' left in ' . $y : ' taken in ' . $y), ($t[1] ? qty(max(0, $t[1] - $u)) . ' of ' . $t[1] : qty($u)) . (isset($P[$k]) && $P[$k] > 0 ? ' · ' . qty($P[$k]) . ' waiting' : ''));
    }
    return $out;
}

/** Checks a leave request. Returns array(error or '', days). */
function hr_leave_check($emp, $type, $from, $to, $half, $skipId = 0)
{
    $T = hr_leave_types();
    if (!isset($T[$type]) || !$from || !$to) {
        return array('Choose the kind of leave and the dates.', 0);
    }
    if ($to < $from) {
        return array('The last day cannot be before the first day.', 0);
    }
    if ($half && $from !== $to) {
        return array('A half day is for one day only.', 0);
    }
    if (substr($from, 0, 4) !== substr($to, 0, 4)) {
        return array('Send one request for each year.', 0);
    }
    $days = hr_leave_days($from, $to, $half);
    if ($days <= 0) {
        return array('Those days are Sundays or holidays: no leave is needed.', 0);
    }
    if (val("SELECT COUNT(*) FROM hr_leaves WHERE emp_id = ? AND status IN ('pending', 'approved') AND id <> ? AND NOT (to_date < ? OR from_date > ?)", array($emp['id'], $skipId, $from, $to))) {
        return array('Another leave request already covers some of those days.', 0);
    }
    if ($T[$type][1]) {
        $y = (int) substr($from, 0, 4);
        $U = hr_used($emp['id'], $y);
        $P = hr_used($emp['id'], $y, 'pending');
        $left = $T[$type][1] - (isset($U[$type]) ? $U[$type] : 0) - (isset($P[$type]) ? $P[$type] : 0);
        if ($days > $left + 0.001) {
            return array('Only ' . qty(max(0, $left)) . ' day' . ($left == 1 ? '' : 's') . ' of ' . mb_strtolower($T[$type][0]) . ' are left in ' . $y . '. Use leave without pay for the rest.', 0);
        }
    }
    return array('', $days);
}

/** The payroll of a month, worked out now (the HTML's hrPayRows265). */
function hr_pay_rows($ym)
{
    $cfg = hr_cfg();
    $today = date('Y-m-d');
    $cur = substr($today, 0, 7);
    $first = $ym . '-01';
    $last = date('Y-m-t', strtotime($first));
    $W = hr_work_days($first, $last);
    $upto = $ym < $cur ? $last : ($ym === $cur ? $today : null);
    $Wsofar = $upto ? hr_work_days($first, $upto) : 0;
    $adj = array();
    foreach (rows('SELECT * FROM hr_pay_adj WHERE ym = ?', array($ym)) as $a) {
        $adj[$a['emp_id']] = $a;
    }
    $out = array();
    foreach (rows("SELECT * FROM hr_employees WHERE ctc > 0 AND (doj IS NULL OR doj <= ?) AND NOT (status = 'left' AND dol IS NOT NULL AND dol < ?) ORDER BY name", array($last, $first)) as $e) {
        $P = $Wsofar;
        $att = false;
        if ($e['user_id'] && att_ready()) {
            $att = true;
            $P = 0;
            foreach (rows('SELECT att_date FROM att_days WHERE user_id = ? AND att_date BETWEEN ? AND ?', array($e['user_id'], $first, $upto ? $upto : $first)) as $d) {
                $P += hr_is_work_day($d['att_date']) ? 1 : 0;
            }
        }
        // approved leave in the month: paid leave up to today, unpaid leave for the whole month
        $L = 0;
        $U = 0;
        foreach (rows("SELECT * FROM hr_leaves WHERE emp_id = ? AND status = 'approved' AND NOT (to_date < ? OR from_date > ?)", array($e['id'], $first, $last)) as $l) {
            $unpaid = $l['ltype'] === 'LOP';
            $end = $unpaid ? $last : ($upto ? $upto : $first);
            if ($l['half']) {
                if ($l['from_date'] >= $first && $l['from_date'] <= $end) {
                    if ($unpaid) { $U += 0.5; } else { $L += 0.5; }
                }
                continue;
            }
            for ($d = max($l['from_date'], $first); $d <= $l['to_date'] && $d <= $end && $d <= $last; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                if (hr_is_work_day($d)) {
                    if ($unpaid) { $U++; } else { $L++; }
                }
            }
        }
        $a = isset($adj[$e['id']]) ? $adj[$e['id']] : array('lop' => 0, 'other' => 0);
        $absent = $att && $cfg['attLop'] ? max(0, $Wsofar - $P - $L - $U) : 0;
        $lop = min($W, $U + $absent + (float) $a['lop']);
        $payDays = max(0, $W - $lop);
        $gross = $W ? $e['ctc'] * $payDays / $W : 0;
        $basic = $gross * ($cfg['basic'] / 100);
        $pf = $e['has_pf'] ? round(min($basic, $cfg['pfCap']) * $cfg['pf'] / 100) : 0;
        $esi = $e['has_esi'] && $e['ctc'] <= $cfg['esiCap'] ? ceil($gross * $cfg['esi'] / 100) : 0;
        $other = (float) $a['other'];
        $out[] = array('emp_id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'dept' => $e['dept'], 'ctc' => (float) $e['ctc'], 'work_days' => $W, 'present' => $att ? $P : null, 'paid_leave' => $L, 'lop' => $lop,
            'pay_days' => $payDays, 'gross' => round($gross), 'pf' => $pf, 'esi' => $esi, 'other' => $other, 'net' => round($gross - $pf - $esi - $other));
    }
    return $out;
}
