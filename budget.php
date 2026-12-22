<?php
/** Boxkart · Finance › Budget: a monthly amount per cost head against what was spent (the HTML's budPage265) */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Budget', 'active' => 'budget');
include __DIR__ . '/includes/header.php';
if (!fin_ready()) {
    echo '<div class="flash warn"><b>Budget needs its tables.</b> Import database/phase71.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$ym = preg_match('/^\d{4}-\d{2}$/', get('m')) ? get('m') : date('Y-m');
$H = fin_heads();
$B = pairs('SELECT head, amount FROM fin_budget');
$A = fin_bud_actual($ym);
$tb = 0;
$ta = 0;
foreach ($H as $k => $n) {
    $tb += isset($B[$k]) ? (float) $B[$k] : 0;
    $ta += $A[$k];
}
$mv = function ($n) use ($ym) {
    return date('Y-m', strtotime($ym . '-01 ' . ($n > 0 ? '+1' : '-1') . ' month'));
};
$label = date('F Y', strtotime($ym . '-01'));
?>
<div class="panel">
  <?= panel_head('Budget · ' . $label, 'Spent comes from supplier bills dated in the month (materials), the finalised payroll (salaries) and the expenses entered below.',
      '<a class="btn ghost" href="budget.php?m=' . $mv(-1) . '">‹ Previous</a><a class="btn ghost" href="budget.php?m=' . $mv(1) . '">Next ›</a>') ?>
  <?= stats(array(array('Budget a month', money($tb)), array('Spent', money($ta)), array('Left', ($tb - $ta < 0 ? '−' : '') . money(abs($tb - $ta)) . ($tb > 0 && $ta > $tb ? ' · over budget' : '')))) ?>
  <form method="post" action="finance_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="bud_save"><input type="hidden" name="m" value="<?= e($ym) ?>">
<?php
$r = array();
foreach ($H as $k => $n) {
    $b = isset($B[$k]) ? (float) $B[$k] : 0;
    $a = $A[$k];
    $p = $b > 0 ? $a / $b * 100 : 0;
    $r[] = array(($b > 0 && $a > $b ? '<b style="color:#b3261e">' : '<b>') . e($n) . '</b>', '<input type="number" name="bud[' . e($k) . ']" min="0" step="1000" value="' . e(round($b)) . '" style="width:130px;text-align:right" aria-label="Monthly budget for ' . e($n) . '">',
        money($a), $b > 0 ? ($b - $a < 0 ? '−' : '') . money(abs($b - $a)) : '—', $b > 0 ? '<span class="bar"><i class="' . ($p > 100 ? 'late' : '') . '" style="width:' . min(100, round($p)) . '%"></i></span> ' . round($p) . '%' : '');
}
echo tbl(array(array('t' => 'Cost head'), array('t' => 'Monthly budget', 'n' => 1), array('t' => 'Spent', 'n' => 1), array('t' => 'Left', 'n' => 1), array('t' => 'Used')), $r);
?>
    <div style="margin:10px 0"><button class="btn ghost" type="submit">Save the budget</button></div>
  </form>
  <?= sec('OTHER EXPENSES') ?>
  <form method="post" action="finance_action.php" class="form" style="max-width:900px"><?= csrf_field() ?><input type="hidden" name="do" value="exp_add"><input type="hidden" name="m" value="<?= e($ym) ?>">
    <div class="f"><label>Date</label><input type="date" name="exp_date" value="<?= e($ym === date('Y-m') ? today() : $ym . '-01') ?>" required></div>
    <div class="f"><label>Cost head</label><select name="head"><?php foreach ($H as $k => $n): if ($k !== 'material' && $k !== 'salary'): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endif; endforeach; ?></select></div>
    <div class="f"><label>Amount (₹)</label><input type="number" name="amount" min="1" step="1" required></div>
    <div class="f full"><label>What for</label><input name="note" maxlength="120" placeholder="e.g. Factory power bill, November" required></div>
    <div class="f full"><button class="btn" type="submit">Add the expense</button></div>
  </form>
<?php
$r = array();
foreach (rows("SELECT * FROM fin_expenses WHERE DATE_FORMAT(exp_date, '%Y-%m') = ? ORDER BY exp_date DESC, id DESC", array($ym)) as $x) {
    $r[] = array(e(d($x['exp_date'])), e(isset($H[$x['head']]) ? $H[$x['head']] : $x['head']), e($x['note']) . '<span class="sub">' . e($x['by_name']) . '</span>', '<b>' . money($x['amount']) . '</b>',
        post_button('finance_action.php', array('do' => 'exp_del', 'id' => $x['id'], 'm' => $ym), 'Remove', 'btn ghost sm', 'Remove this expense?'));
}
echo tbl(array(array('t' => 'Date'), array('t' => 'Head'), array('t' => 'What for', 'w' => 1), array('t' => 'Amount', 'n' => 1), array('t' => '')), $r, null, 'No other expenses in ' . $label . '.');
echo '</div>';
include __DIR__ . '/includes/footer.php';
