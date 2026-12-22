<?php
/** Boxkart · People · save employees, leave decisions, payroll, responsibilities, reviews, holidays */
require __DIR__ . '/includes/init.php';
if (!hr_ready()) {
    redirect('people.php');
}
$mgr = hr_is_mgr();
$payOk = hr_can_pay();
$pdo = db();

// the payroll download is a link
if (get('do') === 'pay_csv' && $payOk) {
    $ym = preg_match('/^\d{4}-\d{2}$/', get('ym')) ? get('ym') : '';
    $run = row('SELECT * FROM hr_payroll WHERE ym = ?', array($ym));
    if (!$run) {
        redirect('people.php?tab=pay');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Boxkart-payroll-' . $ym . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, array('Employee ID', 'Name', 'Department', 'Monthly salary', 'Working days', 'Days present', 'Paid leave', 'Loss of pay', 'Pay days', 'Gross', 'PF', 'ESI', 'Other deduction', 'Net pay'));
    foreach (rows('SELECT r.*, e.code FROM hr_payroll_rows r LEFT JOIN hr_employees e ON e.id = r.emp_id WHERE r.payroll_id = ? ORDER BY r.name', array($run['id'])) as $r) {
        fputcsv($o, array($r['code'], $r['name'], $r['dept'], $r['ctc'], $r['work_days'], $r['present'], $r['paid_leave'], $r['lop'], $r['pay_days'], $r['gross'], $r['pf'], $r['esi'], $r['other'], $r['net']));
    }
    exit;
}
csrf_check();
if (!is_post()) {
    redirect('people.php');
}
$do = post('do');
$id = (int) post('id');
$need = function ($ok, $back) {
    if (!$ok) {
        flash('err', 'Your login cannot do that.');
        redirect($back);
    }
};

// ---------- employees ----------
if ($do === 'emp_save') {
    $need($mgr, 'people.php');
    $back = 'people.php?tab=emp' . ($id ? '&edit=' . $id : '');
    $name = trim(post('name'));
    if (mb_strlen($name) < 2) {
        flash('err', 'Enter the name.');
        redirect($back);
    }
    $data = array('name' => mb_substr($name, 0, 120), 'desig' => mb_substr(post('desig'), 0, 80), 'dept' => in_array(post('dept'), hr_depts(), true) ? post('dept') : 'Office', 'doj' => date_or_null(post('doj')),
        'phone' => mb_substr(post('phone'), 0, 30), 'email' => mb_substr(post('email'), 0, 120), 'emergency' => mb_substr(post('emergency'), 0, 120));
    if ($payOk) {
        $data['ctc'] = round(max(0, num(post('ctc'))), 2);
        $data['has_pf'] = post('has_pf') === '0' ? 0 : 1;
        $data['has_esi'] = post('has_esi') === '1' ? 1 : 0;
    }
    if ($id) {
        $data['status'] = post('status') === 'left' ? 'left' : 'active';
        $data['dol'] = $data['status'] === 'left' ? date_or_null(post('dol')) : null;
        if ($data['status'] === 'left' && !$data['dol']) {
            flash('err', 'Enter the last working day.');
            redirect($back);
        }
        update('hr_employees', $data, 'id = ?', array($id));
    } else {
        $data['code'] = hr_next_code();
        insert('hr_employees', $data);
    }
    log_activity($id ? 'Employee changed' : 'Employee added', $name);
    flash('ok', $name . ' saved.');
    redirect('people.php?tab=emp');
}

// ---------- leave ----------
if ($do === 'leave_add') {
    $need($mgr, 'people.php');
    $E = row("SELECT * FROM hr_employees WHERE id = ? AND status <> 'left'", array((int) post('emp_id')));
    if (!$E) {
        flash('err', 'Choose the employee.');
        redirect('people.php?tab=leave');
    }
    $from = date_or_null(post('from_date'));
    $to = date_or_null(post('to_date'));
    $half = post('half') === '1';
    list($err, $days) = hr_leave_check($E, post('ltype'), $from, $to, $half);
    if ($err !== '') {
        flash('err', $err);
        redirect('people.php?tab=leave');
    }
    insert('hr_leaves', array('emp_id' => $E['id'], 'ltype' => post('ltype'), 'from_date' => $from, 'to_date' => $to, 'half' => $half ? 1 : 0, 'days' => $days, 'reason' => mb_substr(post('reason'), 0, 200), 'status' => 'approved',
        'decided_by' => mb_substr($USER['name'], 0, 80), 'decided_at' => date('Y-m-d H:i:s'), 'by_name' => mb_substr($USER['name'], 0, 80)));
    log_activity('Leave entered', $E['code'], $E['name'] . ' · ' . qty($days) . ' days from ' . $from);
    flash('ok', qty($days) . ' day' . ($days == 1 ? '' : 's') . ' of leave saved for ' . $E['name'] . '.');
    redirect('people.php?tab=leave');
}
if ($do === 'leave_ok' || $do === 'leave_no' || $do === 'leave_cancel') {
    $need($mgr, 'people.php');
    $l = row('SELECT l.*, e.name, e.code, e.user_id FROM hr_leaves l JOIN hr_employees e ON e.id = l.emp_id WHERE l.id = ?', array($id));
    $okState = $do === 'leave_cancel' ? 'approved' : 'pending';
    if (!$l || $l['status'] !== $okState) {
        flash('err', 'That request was already decided.');
        redirect('people.php?tab=leave');
    }
    $note = mb_substr(trim(post('note')), 0, 200);
    if ($do === 'leave_no' && $note === '') {
        flash('err', 'Say why the leave is not approved.');
        redirect('people.php?tab=leave');
    }
    // nobody decides their own leave, except the super admin
    if ((int) $l['user_id'] === (int) $USER['id'] && $USER['role'] !== 'super_admin') {
        flash('err', 'Someone else has to decide your own leave.');
        redirect('people.php?tab=leave');
    }
    $st = $do === 'leave_ok' ? 'approved' : ($do === 'leave_no' ? 'rejected' : 'cancelled');
    update('hr_leaves', array('status' => $st, 'decided_by' => mb_substr($USER['name'], 0, 80), 'decided_note' => $note, 'decided_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
    log_activity('Leave ' . $st, $l['code'], $l['name'] . ' · ' . $l['from_date'] . ' to ' . $l['to_date']);
    flash('ok', 'Leave of ' . $l['name'] . ': ' . ($st === 'approved' ? 'approved' : ($st === 'rejected' ? 'not approved' : 'cancelled')) . '.');
    redirect('people.php?tab=leave');
}

// ---------- payroll ----------
$ym = preg_match('/^\d{4}-\d{2}$/', post('ym')) ? post('ym') : '';
$payBack = 'people.php?tab=pay' . ($ym !== '' ? '&m=' . $ym : '');
if (in_array($do, array('pay_adj', 'pay_attlop', 'pay_final', 'pay_paid', 'pay_reopen'), true)) {
    $need($mgr && $payOk, 'people.php');
    if ($ym === '') {
        redirect('people.php?tab=pay');
    }
    $run = row('SELECT * FROM hr_payroll WHERE ym = ?', array($ym));
    if ($do === 'pay_attlop') {
        save_setting('hr_att_lop', setting('hr_att_lop', '0') === '1' ? '0' : '1');
        flash('ok', 'Days without a check-in are loss of pay: ' . (setting('hr_att_lop', '0') === '1' ? 'on' : 'off') . '.');
        redirect($payBack);
    }
    if ($do === 'pay_adj') {
        if ($run) {
            flash('err', 'This payroll is finalised.');
            redirect($payBack);
        }
        $lop = isset($_POST['lop']) && is_array($_POST['lop']) ? $_POST['lop'] : array();
        $oth = isset($_POST['other']) && is_array($_POST['other']) ? $_POST['other'] : array();
        foreach (array_unique(array_merge(array_keys($lop), array_keys($oth))) as $eid) {
            $l = isset($lop[$eid]) ? max(0, min(31, round(num($lop[$eid]) * 2) / 2)) : 0;
            $o = isset($oth[$eid]) ? round(max(0, num($oth[$eid])), 2) : 0;
            q('INSERT INTO hr_pay_adj (ym, emp_id, lop, other) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE lop = VALUES(lop), other = VALUES(other)', array($ym, (int) $eid, $l, $o));
        }
        flash('ok', 'Extra days and deductions saved.');
        redirect($payBack);
    }
    if ($do === 'pay_final') {
        if ($run || $ym >= date('Y-m')) {
            flash('err', $run ? 'This payroll is already finalised.' : 'A month can be finalised after it ends.');
            redirect($payBack);
        }
        $R = hr_pay_rows($ym);
        if (!$R) {
            flash('err', 'No employee has a monthly salary for this month.');
            redirect($payBack);
        }
        $pdo->beginTransaction();
        $pid = insert('hr_payroll', array('ym' => $ym, 'finalised_at' => date('Y-m-d H:i:s'), 'finalised_by' => mb_substr($USER['name'], 0, 80)));
        foreach ($R as $r) {
            unset($r['code']);
            $r['payroll_id'] = $pid;
            insert('hr_payroll_rows', $r);
        }
        $pdo->commit();
        log_activity('Payroll finalised', $ym, count($R) . ' employees');
        flash('ok', 'Payroll of ' . date('F Y', strtotime($ym . '-01')) . ' is finalised for ' . count($R) . ' employees.');
        redirect($payBack);
    }
    if (!$run) {
        redirect($payBack);
    }
    if ($do === 'pay_paid' && !$run['paid_at']) {
        update('hr_payroll', array('paid_at' => date('Y-m-d H:i:s'), 'paid_by' => mb_substr($USER['name'], 0, 80)), 'id = ?', array($run['id']));
        log_activity('Payroll marked paid', $ym);
        flash('ok', 'Salaries of ' . date('F Y', strtotime($ym . '-01')) . ' are marked as paid.');
    } elseif ($do === 'pay_reopen' && !$run['paid_at']) {
        q('DELETE FROM hr_payroll_rows WHERE payroll_id = ?', array($run['id']));
        q('DELETE FROM hr_payroll WHERE id = ?', array($run['id']));
        log_activity('Payroll opened again', $ym);
        flash('ok', 'The payroll is open again.');
    }
    redirect($payBack);
}

// ---------- responsibilities and reviews ----------
if ($do === 'kra_save' || $do === 'rev_add') {
    $need($mgr, 'people.php');
    $E = row('SELECT * FROM hr_employees WHERE id = ?', array((int) post('emp_id')));
    if (!$E) {
        redirect('people.php?tab=perf');
    }
    $back = 'people.php?tab=perf&emp=' . (int) $E['id'];
    if ($do === 'kra_save') {
        $t = isset($_POST['k_title']) && is_array($_POST['k_title']) ? $_POST['k_title'] : array();
        $w = isset($_POST['k_w']) && is_array($_POST['k_w']) ? $_POST['k_w'] : array();
        $pdo->beginTransaction();
        q('DELETE FROM hr_kras WHERE emp_id = ?', array($E['id']));
        $tw = 0;
        foreach ($t as $i => $title) {
            $title = trim((string) $title);
            if ($title === '') {
                continue;
            }
            $wt = isset($w[$i]) ? max(0, min(100, round(num($w[$i]) * 2) / 2)) : 0;
            $tw += $wt;
            insert('hr_kras', array('emp_id' => $E['id'], 'title' => mb_substr($title, 0, 160), 'weight' => $wt));
        }
        $pdo->commit();
        flash('ok', 'Responsibilities saved.' . (abs($tw - 100) > 0.05 && $tw > 0 ? ' The weights add to ' . qty($tw) . '%, not 100.' : ''));
        redirect($back);
    }
    $K = rows('SELECT * FROM hr_kras WHERE emp_id = ? ORDER BY id', array($E['id']));
    $s = isset($_POST['s']) && is_array($_POST['s']) ? $_POST['s'] : array();
    $tw = 0;
    $sum = 0;
    $det = array();
    foreach ($K as $k) {
        $v = isset($s[$k['id']]) ? (float) $s[$k['id']] : 0;
        if ($v < 1 || $v > 5) {
            flash('err', 'Score every responsibility from 1 to 5.');
            redirect($back);
        }
        $wt = $k['weight'] > 0 ? (float) $k['weight'] : 1;
        $tw += $wt;
        $sum += $v * $wt;
        $det[] = $k['title'] . ' ' . qty($v);
    }
    if (!$K || $tw <= 0) {
        flash('err', 'Add the responsibilities first.');
        redirect($back);
    }
    insert('hr_reviews', array('emp_id' => $E['id'], 'period' => mb_substr(post('period'), 0, 20), 'score' => round($sum / $tw, 2), 'detail' => mb_substr(implode(' · ', $det), 0, 600), 'note' => mb_substr(post('note'), 0, 300), 'by_name' => mb_substr($USER['name'], 0, 80)));
    log_activity('Review saved', $E['code'], $E['name'] . ' · ' . round($sum / $tw, 2));
    flash('ok', 'Review saved: ' . number_format($sum / $tw, 2) . ' of 5.');
    redirect($back);
}

// ---------- holidays ----------
if ($do === 'hol_add' || $do === 'hol_del') {
    $need($mgr, 'holidays.php');
    $d = date_or_null(post('hol_date'));
    if ($do === 'hol_add') {
        $name = trim(post('name'));
        if (!$d || $name === '') {
            flash('err', 'Enter the date and the name of the holiday.');
            redirect('holidays.php');
        }
        q('INSERT INTO hr_holidays (hol_date, name) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)', array($d, mb_substr($name, 0, 80)));
        flash('ok', $name . ' on ' . d($d) . ' is a holiday.');
    } elseif ($d) {
        q('DELETE FROM hr_holidays WHERE hol_date = ?', array($d));
        flash('ok', 'Removed.');
    }
    redirect('holidays.php');
}
redirect('people.php');
