<?php
/** Boxkart · Finance › Cash flow: money expected in and out over the next 13 weeks (the HTML's cashPage265) */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Cash flow', 'active' => 'cashflow');
include __DIR__ . '/includes/header.php';
if (!fin_ready()) {
    echo '<div class="flash warn"><b>Cash flow needs its tables.</b> Import database/phase71.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$open = (float) setting('cash_open_amt', 0);
$openDate = setting('cash_open_date', '');
$L = fin_cash_lines();
$today = today();
$w0 = fin_monday();
$W = array();
for ($i = 0; $i < 13; $i++) {
    $W[] = array('from' => date('Y-m-d', strtotime($w0 . ' +' . ($i * 7) . ' days')), 'to' => date('Y-m-d', strtotime($w0 . ' +' . ($i * 7 + 6) . ' days')), 'in' => 0, 'out' => 0);
}
foreach (array('ins' => 'in', 'outs' => 'out') as $src => $k) {
    foreach ($L[$src] as $x) {
        $d = $x['d'] < $w0 ? $w0 : $x['d'];
        foreach ($W as $i => $w) {
            if ($d >= $w['from'] && $d <= $w['to']) {
                $W[$i][$k] += $x['amt'];
                break;
            }
        }
    }
}
$bal = $open;
$low = null;
$max = 1;
$tin = 0;
$tout = 0;
foreach ($W as $i => $w) {
    $bal += $w['in'] - $w['out'];
    $W[$i]['close'] = $bal;
    $low = $low === null ? $bal : min($low, $bal);
    $max = max($max, $w['in'], $w['out']);
    $tin += $w['in'];
    $tout += $w['out'];
}
$M = function ($n) {
    return ($n < 0 ? '−' : '') . money(abs($n));
};
?>
<style>.cfb{min-width:150px}.cfb span{display:block;height:6px;border-radius:3px;margin:2px 0}.cfb .i{background:var(--green)}.cfb .o{background:#D9534F}tr.neg td{background:#fdf1f0}</style>
<div class="panel">
  <?= panel_head('Cash flow', 'The next 13 weeks, from what is already in Boxkart. Anything overdue is counted in this week.') ?>
  <?= stats(array(array('Cash in hand and bank', $M($open) . ($openDate ? ' · as on ' . d($openDate) : '')), array('Expected in, 13 weeks', money($tin)), array('Expected out, 13 weeks', money($tout)), array('Lowest balance', $M($low) . ($low < 0 ? ' · goes below zero' : '')))) ?>
  <form method="post" action="finance_action.php" class="form" style="max-width:520px"><?= csrf_field() ?><input type="hidden" name="do" value="cash_open">
    <div class="f"><label>Cash in hand and bank today (₹)</label><input type="number" name="amt" step="1" value="<?= e(round($open)) ?>" required></div>
    <div class="f" style="align-self:end"><button class="btn ghost" type="submit">Save the balance</button></div>
  </form>
<?php
$r = array();
foreach ($W as $w) {
    $r[] = array(($w['close'] < 0 ? '<span style="color:#b3261e;font-weight:650">' : '<span>') . e(d($w['from'])) . '</span>', money($w['in']), money($w['out']), $M($w['in'] - $w['out']), '<b' . ($w['close'] < 0 ? ' style="color:#b3261e"' : '') . '>' . $M($w['close']) . '</b>',
        '<div class="cfb"><span class="i" style="width:' . round($w['in'] / $max * 100, 1) . '%"></span><span class="o" style="width:' . round($w['out'] / $max * 100, 1) . '%"></span></div>');
}
echo sec('WEEK BY WEEK');
echo tbl(array(array('t' => 'Week from'), array('t' => 'In', 'n' => 1), array('t' => 'Out', 'n' => 1), array('t' => 'Net', 'n' => 1), array('t' => 'Balance', 'n' => 1), array('t' => 'In and out')), $r);
echo '<p class="sub" style="margin:8px 2px 0">Money in: order payments due now, order balances at the date the order is needed, open invoices at their due date, and job work invoiced but not received. Money out: supplier bills at their due date, purchase orders not billed yet at their expected date, and salaries at month end.</p>';
foreach (array('ins' => 'MONEY EXPECTED IN', 'outs' => 'MONEY EXPECTED OUT') as $src => $title) {
    $rowsL = $L[$src];
    usort($rowsL, function ($a, $b) {
        return strcmp($a['d'], $b['d']);
    });
    $r = array();
    $hr = array();
    foreach (array_slice($rowsL, 0, 120) as $x) {
        $r[] = array(e(d($x['d'] < $today ? $today : $x['d'])) . ($x['d'] < $today ? ' <span class="sub" style="display:inline">overdue</span>' : ''), e($x['t']), e($x['k']), '<b>' . money($x['amt']) . '</b>');
        $hr[] = can_open($x['link']) ? $x['link'] : null;
    }
    echo sec($title . ' (' . count($rowsL) . ')');
    echo tbl(array(array('t' => 'Expected'), array('t' => 'What', 'w' => 1), array('t' => 'Kind'), array('t' => 'Amount', 'n' => 1)), $r, $hr, 'None.');
}
echo '</div>';
include __DIR__ . '/includes/footer.php';
