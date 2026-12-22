<?php
/** Boxkart · payslip of a finalised payroll month. The employee opens their own; the super admin, HR & Admin and accounts open anyone's. */
require __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/doc.php';
if (!hr_ready()) {
    redirect('dashboard.php');
}
$ym = preg_match('/^\d{4}-\d{2}$/', get('ym')) ? get('ym') : '';
$me = hr_me();
$emp = hr_can_pay() && get('emp') !== '' ? (int) get('emp') : ($me ? (int) $me['id'] : 0);
$R = $ym !== '' && $emp ? row('SELECT r.*, p.ym, p.finalised_at, p.paid_at, e.code, e.desig, e.doj, e.has_pf, e.has_esi FROM hr_payroll_rows r JOIN hr_payroll p ON p.id = r.payroll_id JOIN hr_employees e ON e.id = r.emp_id WHERE p.ym = ? AND r.emp_id = ?', array($ym, $emp)) : null;
if (!$R) {
    flash('err', 'There is no payslip for that month.');
    redirect(hr_can_pay() ? 'people.php?tab=pay' : 'my_leave.php');
}
$page = array('title' => 'Payslip ' . date('F Y', strtotime($ym . '-01')), 'active' => hr_can_pay() && (!$me || (int) $me['id'] !== $emp) ? 'hrpay' : 'myleave');
include __DIR__ . '/includes/header.php';
$basicPct = (float) setting('hr_basic_pct', 50);
$basic = round($R['gross'] * $basicPct / 100);
$ded = (float) $R['pf'] + (float) $R['esi'] + (float) $R['other'];
echo doc_bar(hr_can_pay() && (!$me || (int) $me['id'] !== $emp) ? 'people.php?tab=pay&m=' . $ym : 'my_leave.php', '← Back');
echo '<div class="doc">' . doc_head('PAYSLIP', array(array('Month', date('F Y', strtotime($ym . '-01'))), array('Employee ID', $R['code']), array('Status', $R['paid_at'] ? 'Paid on ' . d(substr($R['paid_at'], 0, 10)) : 'Finalised, not yet paid')));
echo kv(array(array('Name', $R['name']), array('Designation', $R['desig'] !== '' ? $R['desig'] : '—'), array('Department', $R['dept']), array('Date of joining', $R['doj'] ? d($R['doj']) : '—'), array('Monthly salary', money($R['ctc']))));
echo tbl(array(array('t' => 'Days'), array('t' => '', 'n' => 1)), array(array('Working days in the month', e(qty($R['work_days']))), array('Days present (from attendance)', $R['present'] === null ? '—' : e(qty($R['present']))), array('Paid leave', e(qty($R['paid_leave']))),
    array('Loss of pay', e(qty($R['lop']))), array('<b>Pay days</b>', '<b>' . e(qty($R['pay_days'])) . '</b>')));
echo '<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:14px">';
echo '<div>' . tbl(array(array('t' => 'Earnings'), array('t' => 'Amount', 'n' => 1)), array(array('Basic pay (' . e(qty($basicPct)) . '% of gross)', money($basic)), array('Allowances', money($R['gross'] - $basic)), array('<b>Gross pay</b>', '<b>' . money($R['gross']) . '</b>'))) . '</div>';
echo '<div>' . tbl(array(array('t' => 'Deductions'), array('t' => 'Amount', 'n' => 1)), array(array('Provident fund (employee)', money($R['pf'])), array('ESI (employee)', money($R['esi'])), array('Other deduction', money($R['other'])), array('<b>Total deductions</b>', '<b>' . money($ded) . '</b>'))) . '</div>';
echo '</div><p style="text-align:right;font-size:18px;margin:16px 0 4px"><b>Net pay: ' . money($R['net']) . '</b></p>';
echo '<p class="sub" style="text-align:right">Gross = monthly salary × pay days ÷ working days. This payslip is made by Boxkart from the finalised payroll of the month.</p>';
echo doc_sign('Employee') . '</div>';
include __DIR__ . '/includes/footer.php';
