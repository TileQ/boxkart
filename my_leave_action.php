<?php
/** Boxkart · My leave · send a leave request, cancel one that is still waiting */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !hr_ready()) {
    redirect('my_leave.php');
}
$E = hr_me();
if (!$E) {
    redirect('my_leave.php');
}
if (post('do') === 'apply') {
    $from = date_or_null(post('from_date'));
    $to = date_or_null(post('to_date'));
    $half = post('half') === '1';
    $reason = trim(post('reason'));
    list($err, $days) = hr_leave_check($E, post('ltype'), $from, $to, $half);
    if ($err === '' && $reason === '') {
        $err = 'Say why you need the leave.';
    }
    if ($err !== '') {
        flash('err', $err);
        redirect('my_leave.php');
    }
    insert('hr_leaves', array('emp_id' => $E['id'], 'ltype' => post('ltype'), 'from_date' => $from, 'to_date' => $to, 'half' => $half ? 1 : 0, 'days' => $days, 'reason' => mb_substr($reason, 0, 200), 'by_name' => mb_substr($USER['name'], 0, 80)));
    $T = hr_leave_types();
    alert_add(array('super_admin', 'admin', 'hr'), 'Leave request · ' . $E['name'], $T[post('ltype')][0] . ' · ' . d($from) . ($to !== $from ? ' to ' . d($to) : '') . ' · ' . qty($days) . ' day' . ($days == 1 ? '' : 's') . ' · ' . mb_substr($reason, 0, 120), 'people.php?tab=leave',
        'Boxkart · ' . $E['name'] . ' asks for ' . qty($days) . ' day(s) of ' . mb_strtolower($T[post('ltype')][0]) . ' from ' . d($from) . '. Decide it in People > Leave.');
    flash('ok', 'Request sent: ' . qty($days) . ' day' . ($days == 1 ? '' : 's') . '. HR & Admin will decide it.');
} elseif (post('do') === 'cancel') {
    $n = q("UPDATE hr_leaves SET status = 'cancelled', decided_at = NOW() WHERE id = ? AND emp_id = ? AND status = 'pending'", array((int) post('id'), $E['id']))->rowCount();
    flash($n ? 'ok' : 'err', $n ? 'Request cancelled.' : 'That request was already decided.');
}
redirect('my_leave.php');
