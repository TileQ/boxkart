<?php
/** Boxkart · People › Leave and payroll settings: leave days a year, basic pay share, PF and ESI */
require __DIR__ . '/includes/init.php';
if (!hr_ready() || !hr_is_mgr()) {
    flash('err', 'These settings are for the super admin, the admin and HR & Admin.');
    redirect('dashboard.php');
}
$F = array('hr_days_CL' => array('Casual leave, days a year', 12, 0, 60), 'hr_days_SL' => array('Sick leave, days a year', 12, 0, 60), 'hr_days_EL' => array('Earned leave, days a year', 15, 0, 60),
    'hr_basic_pct' => array('Basic pay, % of gross', 50, 10, 100), 'hr_pf_pct' => array('PF, % of basic (employee)', 12, 0, 20), 'hr_pf_cap' => array('PF: basic counted up to (₹ a month)', 15000, 0, 1000000),
    'hr_esi_pct' => array('ESI, % of gross (employee)', 0.75, 0, 5), 'hr_esi_cap' => array('ESI for monthly salaries up to (₹)', 21000, 0, 1000000));
if (is_post()) {
    csrf_check();
    if (!hr_can_pay() && $USER['role'] !== 'admin' && $USER['role'] !== 'super_admin') {
        flash('err', 'Your login cannot change these.');
        redirect('people_settings.php');
    }
    $ch = array();
    foreach ($F as $k => $f) {
        $v = post($k);
        if (!is_numeric($v) || $v < $f[2] || $v > $f[3]) {
            flash('err', $f[0] . ': enter a number from ' . $f[2] . ' to ' . $f[3] . '.');
            redirect('people_settings.php');
        }
        if ((float) setting($k, $f[1]) != (float) $v) {
            $ch[] = $f[0] . ' ' . (float) setting($k, $f[1]) . ' → ' . (float) $v;
            save_setting($k, (string) (float) $v);
        }
    }
    if ($ch) {
        log_activity('Leave and payroll settings changed', 'People', implode('; ', $ch));
    }
    flash('ok', $ch ? 'Saved. Payrolls already finalised keep their figures.' : 'Nothing was changed.');
    redirect('people_settings.php');
}
$page = array('title' => 'Leave and payroll settings', 'active' => 'hrset');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Leave and payroll settings', 'Used for leave balances and for every payroll not yet finalised. A finalised payroll keeps the figures it was made with.') ?>
  <form method="post" action="people_settings.php" class="form" style="max-width:900px"><?= csrf_field() ?>
    <?= sec('LEAVE') ?>
    <?php $i = 0; foreach ($F as $k => $f): if ($i++ === 3) { echo sec('PAYROLL'); } ?><div class="f"><label><?= e($f[0]) ?></label><input type="number" name="<?= $k ?>" min="<?= $f[2] ?>" max="<?= $f[3] ?>" step="<?= $k === 'hr_esi_pct' ? '0.01' : ($i <= 3 ? '0.5' : '1') ?>" value="<?= e((float) setting($k, $f[1])) ?>" required></div><?php endforeach; ?>
    <div class="f full"><button class="btn" type="submit">Save</button> <a class="btn ghost" href="holidays.php">Holidays</a></div>
  </form>
  <p class="sub" style="margin-top:10px">Gross = monthly salary × pay days ÷ working days. PF = <?= e(qty(setting('hr_pf_pct', 12))) ?>% of basic, basic being <?= e(qty(setting('hr_basic_pct', 50))) ?>% of gross and counted up to <?= money(setting('hr_pf_cap', 15000)) ?>. ESI = <?= e((float) setting('hr_esi_pct', 0.75)) ?>% of gross for salaries up to <?= money(setting('hr_esi_cap', 21000)) ?>. PF and ESI apply to the employees marked for them.</p>
</div>
<?php include __DIR__ . '/includes/footer.php';
