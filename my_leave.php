<?php
/** Boxkart · Home › My work › My leave: every login applies for leave here and sees its balance, its requests and its responsibilities */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'My leave', 'active' => 'myleave');
include __DIR__ . '/includes/header.php';
if (!hr_ready()) {
    echo '<div class="flash warn"><b>Leave needs the People tables.</b> Import database/phase70.sql once.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$E = hr_me();
$T = hr_leave_types();
$LST = array('pending' => array('Waiting', 'amber'), 'approved' => array('Approved', 'green'), 'rejected' => array('Not approved', 'red'), 'cancelled' => array('Cancelled', 'grey'));
echo '<div class="panel">';
if (!$E) {
    echo panel_head('My leave', 'Your login is not linked to an employee record.') . '<div class="empty">Ask HR & Admin to add you in People › Employees.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
echo panel_head('My leave', $E['name'] . ' · ' . $E['code'] . ' · ' . $E['desig'] . '. HR & Admin approves; you see the answer here. Sundays and holidays are not counted.');
echo stats(hr_balance($E['id']));
?>
  <?= sec('APPLY FOR LEAVE') ?>
  <form method="post" action="my_leave_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="apply">
    <div class="f"><label>Kind of leave</label><select name="ltype"><?php foreach ($T as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t[0]) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Half day (one day only)</label><select name="half"><option value="0">No</option><option value="1">Yes</option></select></div>
    <div class="f"><label>From</label><input type="date" name="from_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>To</label><input type="date" name="to_date" value="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f full"><label>Reason</label><input name="reason" maxlength="200" placeholder="e.g. Family function in Madurai" required></div>
    <div class="f full"><button class="btn" type="submit">Send the request</button></div>
  </form>
<?php
$r = array();
foreach (rows('SELECT * FROM hr_leaves WHERE emp_id = ? ORDER BY id DESC LIMIT 60', array($E['id'])) as $l) {
    $r[] = array(e($T[$l['ltype']][0]), e(d($l['from_date'])) . ($l['to_date'] !== $l['from_date'] ? ' – ' . e(d($l['to_date'])) : '') . ($l['half'] ? ' <span class="sub" style="display:inline">half day</span>' : ''), e(qty($l['days'])),
        e($l['reason']) . ($l['decided_note'] !== '' ? '<span class="sub">' . e($l['decided_by'] . ': ' . $l['decided_note']) . '</span>' : ''), pill($LST[$l['status']][0], $LST[$l['status']][1]),
        $l['status'] === 'pending' ? post_button('my_leave_action.php', array('do' => 'cancel', 'id' => $l['id']), 'Cancel', 'btn ghost sm', 'Cancel this request?') : '');
}
echo sec('MY REQUESTS');
echo tbl(array(array('t' => 'Kind'), array('t' => 'Dates'), array('t' => 'Days', 'n' => 1), array('t' => 'Reason', 'w' => 1), array('t' => 'Status'), array('t' => '')), $r, null, 'No leave requests yet.');
$K = rows('SELECT * FROM hr_kras WHERE emp_id = ? ORDER BY id', array($E['id']));
if ($K) {
    $rv = row('SELECT * FROM hr_reviews WHERE emp_id = ? ORDER BY id DESC LIMIT 1', array($E['id']));
    $r = array();
    foreach ($K as $k) {
        $r[] = array(e($k['title']), e(qty($k['weight'])) . '%');
    }
    echo sec('MY RESPONSIBILITIES' . ($rv ? ' · LAST REVIEW ' . number_format($rv['score'], 2) . ' OF 5 (' . mb_strtoupper($rv['period']) . ')' : ''));
    echo tbl(array(array('t' => 'Responsibility'), array('t' => 'Weight', 'n' => 1)), $r);
}
$PS = rows('SELECT p.ym, p.paid_at, r.net FROM hr_payroll_rows r JOIN hr_payroll p ON p.id = r.payroll_id WHERE r.emp_id = ? ORDER BY p.ym DESC LIMIT 12', array($E['id']));
if ($PS) {
    $r = array();
    $hr = array();
    foreach ($PS as $ps) {
        $r[] = array('<b>' . e(date('F Y', strtotime($ps['ym'] . '-01'))) . '</b>', money($ps['net']), $ps['paid_at'] ? pill('Paid', 'green') : pill('Not yet paid', 'amber'));
        $hr[] = 'my_payslip.php?ym=' . $ps['ym'];
    }
    echo sec('MY PAYSLIPS');
    echo tbl(array(array('t' => 'Month'), array('t' => 'Net pay', 'n' => 1), array('t' => '')), $r, $hr);
}
echo '</div>';
include __DIR__ . '/includes/footer.php';
