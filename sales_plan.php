<?php
/** Boxkart · Sales Management · 02 Plan: the monthly, weekly and daily plan, all derived from the sales master */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$view = get('view', 'month');
$S = sales_month($ym);
$t = $S['tgt'];
$cal = $S['cal'];
$work = max(1, $cal['work']);
$per_day = $S['target'] / $work;

// what happened on each date
$on = array();
$zero = array('big' => 0, 'medium' => 0, 'small' => 0, 'leads' => 0, 'measures' => 0, 'designs' => 0, 'quotes' => 0, 'meets' => 0, 'visits' => 0, 'closes' => 0, 'value' => 0);
foreach (array('leads' => 'lead_date', 'measures' => 'measure_date', 'designs' => 'design_date', 'quotes' => 'quote_date', 'meets' => 'meet_date', 'visits' => 'visit_date', 'closes' => 'close_date') as $k => $f) {
    foreach ($S[$k] as $r) {
        $dt = $r[$f];
        if (!isset($on[$dt])) {
            $on[$dt] = $zero;
        }
        $on[$dt][$k]++;
        if ($k === 'leads') {
            $on[$dt][$r['band']]++;
        }
        if ($k === 'closes') {
            $on[$dt]['value'] += $r['value'];
        }
    }
}
$weeks = array();
foreach ($cal['days'] as $dday) {
    $w = $dday['week'];
    if (!isset($weeks[$w])) {
        $weeks[$w] = $zero + array('from' => $dday['date'], 'to' => $dday['date'], 'days' => 0, 'work' => 0);
    }
    $weeks[$w]['to'] = $dday['date'];
    $weeks[$w]['days']++;
    if (!$dday['off']) {
        $weeks[$w]['work']++;
    }
    if (isset($on[$dday['date']])) {
        foreach ($zero as $k => $_) {
            $weeks[$w][$k] += $on[$dday['date']][$k];
        }
    }
}
$nweeks = max(1, count($weeks));
$off_notes = array();
if ($t) {
    foreach ($t['holidays'] as $h) {
        $off_notes[] = d($h['holiday_date']) . ' ' . $h['name'];
    }
}

if (get('export') && $t) {
    if ($view === 'day') {
        $data = array();
        foreach ($cal['days'] as $dday) {
            $a = isset($on[$dday['date']]) ? $on[$dday['date']] : $zero;
            $data[] = array('Week ' . $dday['week'], $dday['date'], $dday['dow'] . ($dday['holiday'] ? ' · ' . $dday['holiday'] : ''), $a['big'], $a['medium'], $a['small'], $a['leads'], $a['measures'], $a['designs'], $a['quotes'], $a['meets'],
                $a['visits'], $a['closes'], $dday['off'] ? 'off' : round($per_day), (float) $a['value']);
        }
        csv_download('sales-daily-' . $ym . '.csv', array('Week', 'Date', 'Day', 'Big', 'Medium', 'Small', 'Total leads', 'Measured', 'Designs', 'Quotations', 'Meetings', 'Factory visits', 'Closures', 'Target', 'Achieved'), $data);
    }
    $data = array();
    foreach ($weeks as $w => $a) {
        $data[] = array('Week ' . $w, $a['from'] . ' to ' . $a['to'], $a['work'], $a['big'], $a['medium'], $a['small'], $a['leads'], $a['measures'], $a['designs'], $a['quotes'], $a['meets'], $a['visits'], $a['closes'], round($per_day * $a['work']), (float) $a['value']);
    }
    csv_download('sales-weekly-' . $ym . '.csv', array('Week', 'Date range', 'Working days', 'Big', 'Medium', 'Small', 'Leads', 'Measured', 'Designs', 'Quotations', 'Meetings', 'Visits', 'Closures', 'Target', 'Achieved'), $data);
}

$qs = '&' . sales_qs($y, $m);
$page = array('title' => 'Plan', 'crumb' => 'Sales Management', 'active' => 's_plan');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Plan', 'Monthly, weekly and daily targets, all derived from the month\'s sales master.', sales_month_picker('sales_plan.php', $y, $m, array('view' => $view))) ?>
<?php if (!$t): echo sales_no_master($S); else:
    $div = $view === 'week' ? $nweeks : ($view === 'day' ? $work : 1);
    $word = $view === 'week' ? 'Weekly' : ($view === 'day' ? 'Daily' : 'Monthly');
    echo tabs('sales_plan.php', array('month' => 'Monthly plan', 'week' => 'Weekly plan', 'day' => 'Daily plan'), $view, $qs, 'view');
?>
<?php if ($view !== 'month'): ?>
  <p class="note" style="margin-top:14px"><?= $off_notes ? 'Off this month: ' . e(implode(', ', $off_notes)) . '. ' : '' ?>Sundays<?= $off_notes ? ' and those dates' : '' ?> carry no target and are excluded from the <?= $cal['work'] ?> working days everything divides by.</p>
<?php endif; ?>
  <div class="kpis">
    <div class="kpi"><i><?= $word ?> budget target</i><b><?= money(round($S['target'] / $div)) ?></b></div>
<?php foreach (array(array('lead', 'leads'), array('measurement', 'measures'), array('design', 'designs'), array('quotation', 'quotes'), array('meeting', 'meetings'), array('factory visit', 'visits')) as $k): ?>
    <div class="kpi"><i><?= $word ?> <?= $k[0] ?> target</i><b><?= (int) round($t[$k[1]] / $div) ?></b></div>
<?php endforeach; ?>
<?php if ($view === 'month'): ?>
    <div class="kpi"><i>Budget achieved</i><b style="color:var(--green-dark)"><?= money($S['achieved']) ?></b><span><?= $S['pct'] ?>% of target</span></div>
    <div class="kpi"><i>Budget pending</i><b style="color:#a83a36"><?= money($S['pending']) ?></b><span>across <?= count($cal['days']) ?> days · <?= $cal['work'] ?> working</span></div>
<?php endif; ?>
  </div>

<?php if ($view === 'week'): ?>
  <p class="note" style="margin-top:14px">Each week's target is <?= money(round($per_day)) ?> times the working days that week holds, so a short week carries a smaller number. Achieved is what actually closed in that week — not the month's total spread evenly.</p>
  <div class="pagehead" style="margin-top:14px"><h2>Weekly breakdown — <?= sprintf('%02d/%04d', $m, $y) ?></h2><a class="btn ghost" href="sales_plan.php?view=week<?= $qs ?>&export=1">Export</a></div>
<?php
        $out = array();
        foreach ($weeks as $w => $a) {
            $tg = $per_day * $a['work'];
            $st = $a['from'] > today() ? 'upcoming' : sales_status(sales_pct($a['value'], $tg));
            $out[] = array('Week ' . (int) $w, d($a['from']) . ' → ' . d($a['to']) . '<span class="sub">' . $a['work'] . ' working of ' . $a['days'] . ' day' . ($a['days'] === 1 ? '' : 's') . '</span>',
                $a['big'], $a['medium'], $a['small'], $a['leads'], $a['measures'], $a['designs'], $a['quotes'], $a['meets'], $a['visits'], $a['closes'], money_short($tg), $a['value'] > 0 ? money_short($a['value']) : '—', pill($st));
        }
        echo tbl(array(array('t' => 'Week'), array('t' => 'Date range'), array('t' => 'Big', 'n' => 1), array('t' => 'Medium', 'n' => 1), array('t' => 'Small', 'n' => 1), array('t' => 'Leads', 'n' => 1), array('t' => 'Measured', 'n' => 1),
            array('t' => 'Designs', 'n' => 1), array('t' => 'Quotations', 'n' => 1), array('t' => 'Meetings', 'n' => 1), array('t' => 'Visits', 'n' => 1), array('t' => 'Closures', 'n' => 1), array('t' => 'Target', 'n' => 1), array('t' => 'Achieved', 'n' => 1), array('t' => 'Status')), $out);

    elseif ($view === 'day'): ?>
  <div class="pagehead" style="margin-top:18px"><h2>Daily breakdown — <?= sprintf('%02d/%04d', $m, $y) ?></h2><a class="btn ghost" href="sales_plan.php?view=day<?= $qs ?>&export=1">Export</a></div>
  <div class="tblwrap"><table><thead><tr><th>Week</th><th>Date</th><th>Day</th><th class="num">Big</th><th class="num">Medium</th><th class="num">Small</th><th class="num">Total</th><th class="num">Measured</th><th class="num">Designs</th>
    <th class="num">Quotations</th><th class="num">Meetings</th><th class="num">Factory visits</th><th class="num">Closures</th><th class="num">Target</th><th class="num">Achieved</th></tr></thead><tbody>
<?php foreach ($cal['days'] as $dday):
            $a = isset($on[$dday['date']]) ? $on[$dday['date']] : $zero; ?>
    <tr class="<?= $dday['off'] ? 'off' : '' ?>"><td>Week <?= (int) $dday['week'] ?></td><td><?= d($dday['date']) ?></td><td><?= e($dday['dow']) ?><?= $dday['holiday'] ? '<span class="sub">' . e($dday['holiday']) . '</span>' : '' ?></td>
      <td class="num"><?= $a['big'] ?></td><td class="num"><?= $a['medium'] ?></td><td class="num"><?= $a['small'] ?></td><td class="num"><?= $a['leads'] ?></td><td class="num"><?= $a['measures'] ?></td><td class="num"><?= $a['designs'] ?></td>
      <td class="num"><?= $a['quotes'] ?></td><td class="num"><?= $a['meets'] ?></td><td class="num"><?= $a['visits'] ?></td><td class="num"><?= $a['closes'] ?></td>
      <td class="num"><?= $dday['off'] ? 'off' : money_short($per_day) ?></td><td class="num"><?= $a['value'] > 0 ? money_short($a['value']) : '—' ?></td></tr>
<?php endforeach; ?>
  </tbody></table></div>
<?php else: ?>
  <div class="grid2" style="margin-top:18px">
    <?= sales_actuals_table($S) ?>
    <div class="box"><h3>Category breakdown</h3><?= sales_category_table($S) ?></div>
  </div>
<?php endif; endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
