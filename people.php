<?php
/** Boxkart · People: Employees, Leave, Payroll, Responsibilities and performance (the HTML's People pages, v265) */
require __DIR__ . '/includes/init.php';

$mgr = hr_is_mgr();
$payOk = hr_can_pay();
$tabs = array();
if ($mgr) {
    $tabs['emp'] = array('Employees', 'hremp');
    $tabs['leave'] = array('Leave', 'hrleave');
}
if ($payOk) {
    $tabs['pay'] = array('Payroll', 'hrpay');
}
if ($mgr) {
    $tabs['perf'] = array('Responsibilities and performance', 'hrperf');
}
$tab = isset($tabs[get('tab')]) ? get('tab') : key($tabs);
$page = array('title' => $tabs[$tab][0], 'active' => $tabs[$tab][1]);
if (!hr_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>People needs its tables.</b> Import database/phase70.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$seeded = hr_seed();
$T = hr_leave_types();
$emps = rows("SELECT e.*, u.username FROM hr_employees e LEFT JOIN users u ON u.id = e.user_id ORDER BY e.status = 'left', e.name");
$active = array_filter($emps, function ($e) {
    return $e['status'] !== 'left';
});
include __DIR__ . '/includes/header.php';
if (empty($GLOBALS['__tabrow'])) { // the row of tabs of the menu entry is already at the top
echo '<div class="tabs" style="margin:0 0 16px">';
    foreach ($tabs as $k => $t) {
        echo '<a class="' . ($k === $tab ? 'on' : '') . '" href="people.php?tab=' . $k . '">' . e($t[0]) . '</a>';
    }
    echo '</div>';
}
echo '<div class="panel">';
$empSel = function ($name, $cur = 0) use ($active) {
    $h = '<select name="' . e($name) . '" required><option value="">Choose…</option>';
    foreach ($active as $e) {
        $h .= '<option value="' . (int) $e['id'] . '"' . ((int) $cur === (int) $e['id'] ? ' selected' : '') . '>' . e($e['name'] . ' · ' . $e['code']) . '</option>';
    }
    return $h . '</select>';
};
$LST = array('pending' => array('Waiting', 'amber'), 'approved' => array('Approved', 'green'), 'rejected' => array('Not approved', 'red'), 'cancelled' => array('Cancelled', 'grey'));

if ($tab === 'emp') {
    $edit = (int) get('edit');
    $E = null;
    foreach ($emps as $x) {
        if ((int) $x['id'] === $edit) { $E = $x; }
    }
    echo panel_head('Employees', 'Everyone who works at Boxkart. Each team login is here already; people without a login are added by hand. The monthly salary is what payroll starts from.', search_box('Search an employee'));
    if ($seeded) {
        echo '<div class="flash ok">' . (int) $seeded . ' team login' . ($seeded === 1 ? ' was' : 's were') . ' added as employee' . ($seeded === 1 ? '' : 's') . '. Enter the monthly salary to bring them into payroll.</div>';
    }
    $r = array();
    foreach ($emps as $x) {
        $r[] = array('<span class="mono">' . e($x['code']) . '</span>', '<b>' . e($x['name']) . '</b>' . ($x['status'] === 'left' ? ' ' . pill('Left' . ($x['dol'] ? ' ' . d($x['dol']) : ''), 'grey') : '') . '<span class="sub">' . e($x['desig']) . '</span>', e($x['dept']),
            $x['doj'] ? e(d($x['doj'])) : '—', e($x['phone']), $x['username'] ? pill('Login: ' . $x['username'], 'grey') : '<span class="sub">no login</span>',
            $payOk ? ($x['ctc'] > 0 ? money($x['ctc']) . '<span class="sub">' . ($x['has_pf'] ? 'PF' : 'no PF') . ($x['has_esi'] ? ' · ESI' : '') . '</span>' : pill('No salary set', 'amber')) : '', '<a href="people.php?tab=emp&edit=' . (int) $x['id'] . '#empform">Edit</a>');
    }
    echo tbl(array(array('t' => 'ID'), array('t' => 'Employee'), array('t' => 'Department'), array('t' => 'Joined'), array('t' => 'Phone'), array('t' => 'Login'), array('t' => $payOk ? 'Monthly salary' : '', 'n' => 1), array('t' => '')), $r, null, 'No employees yet.');
    echo sec($E ? 'CHANGE ' . mb_strtoupper($E['name']) : 'ADD AN EMPLOYEE WITHOUT A LOGIN');
    ?>
  <form method="post" action="people_action.php" class="form" id="empform" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="emp_save"><input type="hidden" name="id" value="<?= $E ? (int) $E['id'] : 0 ?>">
    <div class="f"><label>Name</label><input name="name" maxlength="120" value="<?= e($E ? $E['name'] : '') ?>" required></div>
    <div class="f"><label>Designation</label><input name="desig" maxlength="80" value="<?= e($E ? $E['desig'] : '') ?>"></div>
    <div class="f"><label>Department</label><select name="dept"><?php foreach (hr_depts() as $d0): ?><option<?= $E && $E['dept'] === $d0 ? ' selected' : '' ?>><?= e($d0) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Date of joining</label><input type="date" name="doj" value="<?= e($E ? (string) $E['doj'] : date('Y-m-d')) ?>"></div>
    <div class="f"><label>Phone</label><input name="phone" maxlength="30" value="<?= e($E ? $E['phone'] : '') ?>"></div>
    <div class="f"><label>Email</label><input type="email" name="email" maxlength="120" value="<?= e($E ? $E['email'] : '') ?>"></div>
<?php if ($payOk): ?>
    <div class="f"><label>Monthly salary ₹ (gross)</label><input type="number" name="ctc" min="0" step="1" value="<?= e($E && $E['ctc'] > 0 ? qty($E['ctc']) : '') ?>"></div>
    <div class="f"><label>Provident fund</label><select name="has_pf"><option value="1"<?= !$E || $E['has_pf'] ? ' selected' : '' ?>>Deduct PF</option><option value="0"<?= $E && !$E['has_pf'] ? ' selected' : '' ?>>No PF</option></select></div>
    <div class="f"><label>ESI</label><select name="has_esi"><option value="0"<?= !$E || !$E['has_esi'] ? ' selected' : '' ?>>No ESI</option><option value="1"<?= $E && $E['has_esi'] ? ' selected' : '' ?>>Deduct ESI</option></select></div>
<?php endif; ?>
    <div class="f"><label>Emergency contact</label><input name="emergency" maxlength="120" value="<?= e($E ? $E['emergency'] : '') ?>"></div>
<?php if ($E): ?>
    <div class="f"><label>Status</label><select name="status"><option value="active"<?= $E['status'] !== 'left' ? ' selected' : '' ?>>Working</option><option value="left"<?= $E['status'] === 'left' ? ' selected' : '' ?>>Left</option></select></div>
    <div class="f"><label>Last working day (when left)</label><input type="date" name="dol" value="<?= e((string) $E['dol']) ?>"></div>
<?php endif; ?>
    <div class="f full"><button class="btn" type="submit"><?= $E ? 'Save' : 'Add the employee' ?></button><?php if ($E): ?> <a class="btn ghost" href="people.php?tab=emp">Cancel</a><?php endif; ?></div>
  </form>
<?php
} elseif ($tab === 'leave') {
    $L = rows("SELECT l.*, e.name, e.code FROM hr_leaves l JOIN hr_employees e ON e.id = l.emp_id ORDER BY l.status = 'pending' DESC, l.from_date DESC, l.id DESC LIMIT 300");
    $wait = array_filter($L, function ($l) {
        return $l['status'] === 'pending';
    });
    echo panel_head('Leave', 'Requests from every login (Home › My work › My leave) and the ones HR enters for people without a login. Sundays and holidays are not counted.', search_box('Search an employee'));
    echo stats(array(array('Waiting for a decision', count($wait)), array('On leave today', (int) val("SELECT COUNT(*) FROM hr_leaves WHERE status = 'approved' AND ? BETWEEN from_date AND to_date", array(date('Y-m-d')))), array('Holidays this year', (int) val('SELECT COUNT(*) FROM hr_holidays WHERE YEAR(hol_date) = ?', array((int) date('Y'))))));
    $r = array();
    foreach ($L as $l) {
        $act = '';
        if ($l['status'] === 'pending') {
            $act = '<form method="post" action="people_action.php" style="display:flex;gap:6px;flex-wrap:wrap">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $l['id'] . '"><input name="note" maxlength="200" placeholder="Note (needed to refuse)" style="width:170px" aria-label="Note">'
                . '<button class="btn sm" type="submit" name="do" value="leave_ok">Approve</button><button class="btn ghost sm" type="submit" name="do" value="leave_no">Refuse</button></form>';
        } elseif ($l['status'] === 'approved' && $l['from_date'] > date('Y-m-d')) {
            $act = post_button('people_action.php', array('do' => 'leave_cancel', 'id' => $l['id']), 'Cancel', 'btn ghost sm', 'Cancel this approved leave?');
        }
        $r[] = array('<b>' . e($l['name']) . '</b><span class="sub">' . e($l['code']) . '</span>', e($T[$l['ltype']][0]), e(d($l['from_date'])) . ($l['to_date'] !== $l['from_date'] ? ' – ' . e(d($l['to_date'])) : '') . ($l['half'] ? ' <span class="sub" style="display:inline">half day</span>' : ''),
            e(qty($l['days'])), e($l['reason']) . ($l['decided_note'] !== '' ? '<span class="sub">' . e($l['decided_by'] . ': ' . $l['decided_note']) . '</span>' : ''), pill($LST[$l['status']][0], $LST[$l['status']][1]), $act);
    }
    echo tbl(array(array('t' => 'Employee'), array('t' => 'Kind'), array('t' => 'Dates'), array('t' => 'Days', 'n' => 1), array('t' => 'Reason', 'w' => 1), array('t' => 'Status'), array('t' => '')), $r, null, 'No leave requests yet.');
    echo sec('APPLY FOR SOMEONE');
    ?>
  <form method="post" action="people_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="leave_add">
    <div class="f"><label>Employee</label><?= $empSel('emp_id') ?></div>
    <div class="f"><label>Kind of leave</label><select name="ltype"><?php foreach ($T as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t[0]) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>From</label><input type="date" name="from_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>To</label><input type="date" name="to_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>Half day (one day only)</label><select name="half"><option value="0">No</option><option value="1">Yes</option></select></div>
    <div class="f full"><label>Reason</label><input name="reason" maxlength="200"></div>
    <div class="f full"><button class="btn" type="submit">Save as approved</button></div>
  </form>
  <p class="note" style="max-width:none">Holidays are kept in Settings › Company › <a href="holidays.php">Holidays</a>.</p>
<?php
} elseif ($tab === 'pay') {
    $cur = date('Y-m');
    $ym = preg_match('/^\d{4}-\d{2}$/', get('m')) ? get('m') : $cur;
    $run = row('SELECT * FROM hr_payroll WHERE ym = ?', array($ym));
    $rowsP = $run ? rows('SELECT r.*, e.code FROM hr_payroll_rows r LEFT JOIN hr_employees e ON e.id = r.emp_id WHERE r.payroll_id = ? ORDER BY r.name', array($run['id'])) : hr_pay_rows($ym);
    $cfg = hr_cfg();
    $sum = function ($k) use ($rowsP) {
        $s = 0;
        foreach ($rowsP as $r) { $s += (float) $r[$k]; }
        return $s;
    };
    $first = $ym . '-01';
    $state = $run ? ($run['paid_at'] ? pill('Paid ' . d(substr($run['paid_at'], 0, 10)), 'green') : pill('Finalised ' . d(substr($run['finalised_at'], 0, 10)), 'grey')) : pill($ym > $cur ? 'Not started' : ($ym === $cur ? 'Running month: to date' : 'Not finalised'), 'amber');
    echo panel_head('Payroll · ' . date('F Y', strtotime($first)), 'Monthly payroll from salary, attendance and approved leave: loss of pay, PF, ESI and net pay. Finalise it, mark it paid, download it.',
        '<a class="btn ghost" href="people.php?tab=pay&m=' . e(date('Y-m', strtotime($first . ' -1 month'))) . '">‹</a>' . ($ym < $cur ? '<a class="btn ghost" href="people.php?tab=pay&m=' . e(date('Y-m', strtotime($first . ' +1 month'))) . '">›</a>' : '') . ' ' . $state);
    echo stats(array(array('Employees paid', count($rowsP)), array('Gross', money($sum('gross'))), array('PF + ESI (employee share)', money($sum('pf') + $sum('esi'))), array('Net to pay', money($sum('net')))));
    if ($ym > $cur) {
        echo '<div class="empty">This month has not started.</div>';
    } else {
        echo '<p class="note" style="max-width:none;margin-top:12px">Working days leave out Sundays and holidays. Days present come from Attendance for staff with a login. Loss of pay is approved leave without pay, the extra days HR enters'
            . ($cfg['attLop'] ? ', and working days with no check-in and no approved leave' : '') . '; approved paid leave is paid. PF is ' . e(qty($cfg['pf'])) . '% of basic (' . e(qty($cfg['basic'])) . '% of gross, at most ' . money($cfg['pfCap']) . '); ESI is ' . e(qty($cfg['esi'])) . '% for salaries up to ' . money($cfg['esiCap']) . '.'
            . ($ym === $cur ? ' For the running month, days still to come are counted as worked.' : '') . '</p>';
        $edit = $mgr && !$run;
        if ($edit) {
            echo '<form method="post" action="people_action.php">' . csrf_field() . '<input type="hidden" name="do" value="pay_adj"><input type="hidden" name="ym" value="' . e($ym) . '">';
        }
        $r = array();
        $adj = array();
        foreach (rows('SELECT * FROM hr_pay_adj WHERE ym = ?', array($ym)) as $a) {
            $adj[$a['emp_id']] = $a;
        }
        foreach ($rowsP as $x) {
            $a = isset($adj[$x['emp_id']]) ? $adj[$x['emp_id']] : array('lop' => 0, 'other' => 0);
            $r[] = array('<b>' . e($x['name']) . '</b><span class="sub">' . e((isset($x['code']) ? $x['code'] . ' · ' : '') . $x['dept']) . '</span>' . ($run ? '<a class="sub" style="display:block" href="my_payslip.php?ym=' . e($ym) . '&emp=' . (int) $x['emp_id'] . '">Payslip</a>' : ''), money($x['ctc']), e(qty($x['work_days'])), $x['present'] === null ? '—' : e(qty($x['present'])), e(qty($x['paid_leave'])),
                e(qty($x['lop'])) . ($edit ? '<span class="sub">extra <input type="number" name="lop[' . (int) $x['emp_id'] . ']" min="0" max="31" step="0.5" value="' . e($a['lop'] > 0 ? qty($a['lop']) : '') . '" style="width:64px" aria-label="Extra loss of pay days"></span>' : ''),
                e(qty($x['pay_days'])), money($x['gross']), money($x['pf']), money($x['esi']),
                $edit ? '<input type="number" name="other[' . (int) $x['emp_id'] . ']" min="0" step="1" value="' . e($a['other'] > 0 ? qty($a['other']) : '') . '" style="width:90px" aria-label="Other deduction">' : money($x['other']), '<b>' . money($x['net']) . '</b>');
        }
        echo tbl(array(array('t' => 'Employee'), array('t' => 'Salary', 'n' => 1), array('t' => 'Working days', 'n' => 1), array('t' => 'Present', 'n' => 1), array('t' => 'Paid leave', 'n' => 1), array('t' => 'Loss of pay', 'n' => 1), array('t' => 'Pay days', 'n' => 1),
            array('t' => 'Gross', 'n' => 1), array('t' => 'PF', 'n' => 1), array('t' => 'ESI', 'n' => 1), array('t' => 'Other deduction', 'n' => 1), array('t' => 'Net', 'n' => 1)), $r, null, 'No employee has a monthly salary yet. Enter it in Employees.');
        if ($edit) {
            echo '<div class="tools" style="margin-top:12px">' . ($rowsP ? '<button class="btn ghost" type="submit">Save the extra days and deductions</button>' : '') . '</div></form>';
            echo '<div class="tools" style="margin-top:10px">' . post_button('people_action.php', array('do' => 'pay_attlop', 'ym' => $ym), 'Days without a check-in are loss of pay: ' . ($cfg['attLop'] ? 'on' : 'off'), 'btn ghost')
                . ($rowsP && $ym < $cur ? ' ' . post_button('people_action.php', array('do' => 'pay_final', 'ym' => $ym), 'Finalise ' . date('F Y', strtotime($first)), 'btn', 'Finalise the payroll of ' . date('F Y', strtotime($first)) . '? The figures are fixed after this.') : '') . '</div>';
            if ($ym === $cur) {
                echo '<p class="note" style="max-width:none">A month can be finalised after it ends.</p>';
            }
        } elseif ($run) {
            echo '<div class="tools" style="margin-top:12px"><a class="btn ghost" href="people_action.php?do=pay_csv&ym=' . e($ym) . '">Download (CSV)</a>'
                . ($mgr && !$run['paid_at'] ? ' ' . post_button('people_action.php', array('do' => 'pay_paid', 'ym' => $ym), 'Mark as paid', 'btn', 'Mark the salaries of ' . date('F Y', strtotime($first)) . ' as paid?') . ' ' . post_button('people_action.php', array('do' => 'pay_reopen', 'ym' => $ym), 'Open again', 'btn ghost', 'Open this payroll again? The fixed figures are dropped and worked out afresh.') : '') . '</div>';
        }
    }
} else {
    $sel = (int) get('emp');
    $E = null;
    foreach ($emps as $x) {
        if ((int) $x['id'] === $sel) { $E = $x; }
    }
    echo panel_head('Responsibilities and performance', 'Each employee\'s responsibilities, weighted, and reviews scored 1 to 5 against them. Employees see their own in Home › My work › My leave.', search_box('Search an employee'));
    if (!$E) {
        $r = array();
        $h = array();
        foreach ($active as $x) {
            $k = row('SELECT COUNT(*) AS n, COALESCE(SUM(weight), 0) AS w FROM hr_kras WHERE emp_id = ?', array($x['id']));
            $rv = row('SELECT * FROM hr_reviews WHERE emp_id = ? ORDER BY id DESC LIMIT 1', array($x['id']));
            $r[] = array('<b>' . e($x['name']) . '</b><span class="sub">' . e($x['code'] . ' · ' . $x['desig']) . '</span>', e($x['dept']), (int) $k['n'] . ($k['n'] && abs($k['w'] - 100) > 0.05 ? ' ' . pill('weights add to ' . qty($k['w']) . '%', 'amber') : ''),
                $rv ? '<b>' . e(number_format($rv['score'], 2)) . '</b> / 5<span class="sub">' . e($rv['period'] . ' · ' . $rv['by_name']) . '</span>' : '<span class="sub">not reviewed yet</span>');
            $h[] = 'people.php?tab=perf&emp=' . (int) $x['id'];
        }
        echo tbl(array(array('t' => 'Employee'), array('t' => 'Department'), array('t' => 'Responsibilities'), array('t' => 'Last review')), $r, $h, 'No employees yet.');
    } else {
        $K = rows('SELECT * FROM hr_kras WHERE emp_id = ? ORDER BY id', array($E['id']));
        $tw = 0;
        foreach ($K as $k) { $tw += $k['weight']; }
        echo '<p><a href="people.php?tab=perf">← All employees</a> · <b>' . e($E['name']) . '</b> · ' . e($E['code'] . ' · ' . $E['desig'] . ' · ' . $E['dept']) . '</p>';
        echo sec('RESPONSIBILITIES' . ($K ? ' · WEIGHTS ADD TO ' . qty($tw) . '%' : ''));
        echo '<form method="post" action="people_action.php">' . csrf_field() . '<input type="hidden" name="do" value="kra_save"><input type="hidden" name="emp_id" value="' . (int) $E['id'] . '"><div class="tblwrap"><table><thead><tr><th>Responsibility</th><th>Weight %</th></tr></thead><tbody>';
        for ($i = 0; $i < max(5, count($K) + 2); $i++) {
            $k = isset($K[$i]) ? $K[$i] : null;
            echo '<tr><td><input name="k_title[]" maxlength="160" value="' . e($k ? $k['title'] : '') . '" style="width:100%" placeholder="e.g. Orders dispatched on the promised date" aria-label="Responsibility"></td><td><input type="number" name="k_w[]" min="0" max="100" step="0.5" value="' . e($k ? qty($k['weight']) : '') . '" style="width:90px" aria-label="Weight"></td></tr>';
        }
        echo '</tbody></table></div><div class="tools" style="margin-top:10px"><button class="btn" type="submit">Save the responsibilities</button><span class="note">The weights should add to 100. An empty line is dropped.</span></div></form>';
        if ($K) {
            echo sec('REVIEW');
            echo '<form method="post" action="people_action.php" class="form" style="max-width:860px">' . csrf_field() . '<input type="hidden" name="do" value="rev_add"><input type="hidden" name="emp_id" value="' . (int) $E['id'] . '">'
                . '<div class="f"><label>Period</label><input name="period" maxlength="20" value="' . e(date('M Y')) . '" required></div><div class="f"></div>';
            foreach ($K as $k) {
                echo '<div class="f"><label>' . e($k['title']) . ' (' . e(qty($k['weight'])) . '%) · score 1 to 5</label><input type="number" name="s[' . (int) $k['id'] . ']" min="1" max="5" step="0.5" required></div>';
            }
            echo '<div class="f full"><label>Note</label><input name="note" maxlength="300"></div><div class="f full"><button class="btn" type="submit">Save the review</button></div></form>';
        }
        $R = rows('SELECT * FROM hr_reviews WHERE emp_id = ? ORDER BY id DESC LIMIT 24', array($E['id']));
        if ($R) {
            $r = array();
            foreach ($R as $x) {
                $r[] = array(e($x['period']), '<b>' . e(number_format($x['score'], 2)) . '</b> / 5', e($x['detail']) . ($x['note'] !== '' ? '<span class="sub">' . e($x['note']) . '</span>' : ''), e($x['by_name']) . '<span class="sub">' . e(d(substr($x['created_at'], 0, 10))) . '</span>');
            }
            echo sec('REVIEWS');
            echo tbl(array(array('t' => 'Period'), array('t' => 'Score'), array('t' => 'Against each responsibility', 'w' => 1), array('t' => 'By')), $r);
        }
    }
}
echo '</div>';
include __DIR__ . '/includes/footer.php';
