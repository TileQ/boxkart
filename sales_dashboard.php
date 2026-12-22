<?php
/** Boxkart · Sales Management · 01 Dashboard: the month against its target, pace, coverage and trend */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$S = sales_month($ym);
$t = $S['tgt'];
$cal = $S['cal'];

// pace: working days gone by today
$done = 0;
foreach ($cal['days'] as $dday) {
    if (!$dday['off'] && $dday['date'] <= today()) {
        $done++;
    }
}
$work = max(1, $cal['work']);
$expected = $S['target'] * $done / $work;
$left = max(0, $work - $done);

// open quotations of every month: quoted, not closed, not lapsed
$open = array();
$pipeline = 0;
$old_n = 0;
$old_v = 0;
foreach (sales_all_records() as $r) {
    if ($r['quote_date'] && !$r['close_date'] && !$r['lost_date']) {
        $r['age'] = days_since($r['quote_date']);
        $open[] = $r;
        $pipeline += $r['value'];
        if ($r['age'] > 45) {
            $old_n++;
            $old_v += $r['value'];
        }
    }
}
usort($open, function ($a, $b) {
    return $b['value'] < $a['value'] ? -1 : 1;
});
$coverage = $S['pending'] > 0 ? (int) round($pipeline / $S['pending'] * 100) : 0;

// does the factory visit convert? every quoted record on file
$vis = array(0, 0);
$nov = array(0, 0);
foreach (sales_all_records() as $r) {
    if (!$r['quote_date']) {
        continue;
    }
    if ($r['visit_date']) {
        $vis[0]++;
        $vis[1] += $r['close_date'] ? 1 : 0;
    } else {
        $nov[0]++;
        $nov[1] += $r['close_date'] ? 1 : 0;
    }
}

// last six months for the trend
$trend = array();
for ($i = 5; $i >= 0; $i--) {
    $k = date('Y-m', mktime(0, 0, 0, $m - $i, 1, $y));
    $x = sales_month($k);
    $trend[] = array(date('M', strtotime($k . '-01')), $x['achieved'], $x['target']);
}
$tmax = 1;
foreach ($trend as $x) {
    $tmax = max($tmax, $x[1], $x[2]);
}

$page = array('title' => 'Dashboard', 'crumb' => 'Sales Management', 'active' => 's_dash');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Interiors sales command centre', 'The month against its sales master. Every number is counted from the sales records.', sales_month_picker('sales_dashboard.php', $y, $m)) ?>
<?php if (!$t): echo sales_no_master($S); else: ?>
  <div class="kpis">
    <div class="kpi"><i>Monthly target</i><b><?= money_short($S['target']) ?></b><span><?= e($S['label']) ?></span></div>
    <div class="kpi"><i>Achieved</i><b style="color:var(--green-dark)"><?= money_short($S['achieved']) ?></b><span><?= $S['pct'] ?>% of target</span></div>
    <div class="kpi"><i>Pending</i><b style="color:#a83a36"><?= money_short($S['pending']) ?></b><span><?= max(0, 100 - $S['pct']) ?>% remaining</span></div>
  </div>
  <div class="kpis">
<?php foreach (array(array('Lead target', $t['leads'], count($S['leads'])), array('Site measurement target', $t['measures'], count($S['measures'])), array('Design target', $t['designs'], count($S['designs'])),
      array('Quotation target', $t['quotes'], count($S['quotes'])), array('Meeting target', $t['meetings'], count($S['meets'])), array('Factory visit target', $t['visits'], count($S['visits']))) as $k): ?>
    <div class="kpi"><i><?= e($k[0]) ?></i><b><?= (int) $k[1] ?></b><span>Actual <?= (int) $k[2] ?> (<?= sales_pct($k[2], $k[1]) ?>%)</span></div>
<?php endforeach; ?>
  </div>
<?php if ($ym === date('Y-m')): ?>
  <div class="callout">Working day <?= $done ?> of <?= $cal['work'] ?>. To stay on pace you should be at <?= money_short($expected) ?> by now — you are at <?= money_short($S['achieved']) ?>,
    <?= $S['achieved'] >= $expected ? 'ahead by ' . money_short($S['achieved'] - $expected) : 'short by ' . money_short($expected - $S['achieved']) ?>.
    <?php if ($left > 0 && $S['pending'] > 0): ?>Remaining daily run rate needed: <b><?= money_short($S['pending'] / $left) ?></b> a working day.<?php endif; ?></div>
<?php endif; ?>

  <?= sec('IS THERE ENOUGH QUOTED WORK TO COVER THE GAP?') ?>
  <p class="note"><?= count($open) ?> quotation<?= count($open) === 1 ? '' : 's' ?> open as of <?= d(today()) ?></p>
  <div class="kpis">
    <div class="kpi"><i>Open quotation value</i><b><?= money_short($pipeline) ?></b></div>
    <div class="kpi"><i>Still pending this month</i><b style="color:#a83a36"><?= money_short($S['pending']) ?></b></div>
    <div class="kpi"><i>Coverage</i><b><?= $S['pending'] > 0 ? $coverage . '%' : '—' ?></b>
      <span><?php if ($S['pending'] <= 0): ?>The month's target is met.<?php elseif ($coverage < 100): ?>Not enough quoted work exists to close the gap even if every open quotation landed. The month needs new quotations, not follow-ups.<?php elseif ($coverage < 200): ?>The gap closes only if better than one open quotation in two comes through. Tight, but reachable.<?php else: ?>Roughly one open quotation in <?= max(2, (int) round($coverage / 100)) ?> needs to land to make the month.<?php endif; ?></span></div>
  </div>
<?php if ($old_n): ?>
  <p class="note" style="margin-top:10px"><?= $old_n ?> of those quotations <?= $old_n === 1 ? 'has' : 'have' ?> been open more than 45 days, worth <?= money_short($old_v) ?>. Count them in the coverage above with some suspicion.</p>
<?php endif;
    $out = array();
    foreach (array_slice($open, 0, 6) as $r) {
        $out[] = array(e($r['client']), e($r['owner'] ? $r['owner'] : '—'), d($r['quote_date']), (int) $r['age'], money_short($r['value']), $S['pending'] > 0 ? sales_pct($r['value'], $S['pending']) . '%' : '—');
    }
    echo tbl(array(array('t' => 'Largest open quotations'), array('t' => 'Owner'), array('t' => 'Quoted on'), array('t' => 'Days open', 'n' => 1), array('t' => 'Value', 'n' => 1), array('t' => 'Share of gap', 'n' => 1)), $out, null, 'No quotation is open.');
?>

  <?= sec('DOES THE FACTORY VISIT CONVERT?') ?>
  <p class="note">All quoted work on file · <?= $vis[0] + $nov[0] ?> quotation<?= ($vis[0] + $nov[0]) === 1 ? '' : 's' ?></p>
  <div class="kpis">
    <div class="kpi"><i>Came to the factory (<?= $vis[0] ?>)</i><b><?= sales_pct($vis[1], $vis[0]) ?>% closed</b></div>
    <div class="kpi"><i>Never visited (<?= $nov[0] ?>)</i><b><?= sales_pct($nov[1], $nov[0]) ?>% closed</b></div>
  </div>
<?php if ($vis[0] && $nov[0] && $nov[1] && $vis[1] / $vis[0] > $nov[1] / $nov[0]): ?>
  <p class="note" style="margin-top:10px">A client who walks the floor closes about <?= number_format(($vis[1] / $vis[0]) / ($nov[1] / $nov[0]), 1) ?>× as often. That is the argument for keeping a visit target at all — it is the one activity you control that moves the closing rate.</p>
<?php endif; ?>

  <?= sec('TARGET VS ACTUAL — ' . mb_strtoupper($S['label'])) ?>
<?php
    $out = array();
    foreach (sales_target_rows($S) as $r) {
        $p = sales_pct($r[2], $r[1]);
        $out[] = array(e($r[0]), ($r[3] ? money_short($r[2]) . ' / ' . money_short($r[1]) : (int) $r[2] . ' / ' . (int) $r[1]), sales_meter($p, sales_status($p)));
    }
    echo tbl(array(array('t' => 'Target'), array('t' => 'Actual / target', 'n' => 1), array('t' => 'Achievement')), $out);
?>
  <?= sec('MONTHLY REVENUE TREND') ?>
  <div class="trend">
<?php foreach ($trend as $x): ?>
    <div class="tb"><span><?= $x[1] > 0 ? e(round($x[1] / 100000)) . 'L' : '—' ?></span>
      <div class="col" style="height:<?= max(1, (int) round($x[1] / $tmax * 120)) ?>px"></div>
<?php if ($x[2] > 0): ?><div class="tg" style="bottom:<?= 18 + (int) round($x[2] / $tmax * 120) ?>px"></div><?php endif; ?>
      <span><?= e($x[0]) ?></span></div>
<?php endforeach; ?>
  </div>
  <p class="note">Bars are achieved; the dashed line on each bar is that month's target.</p>

  <div class="grid2" style="margin-top:18px">
    <?= sales_actuals_table($S) ?>
    <div class="box"><h3>Category breakdown</h3><?= sales_category_table($S) ?></div>
  </div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
