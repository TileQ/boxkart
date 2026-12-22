<?php
/** Boxkart · Sales Management · 06 Funnel: the month's work, stage by stage */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$S = sales_month($ym);
$steps = array(array('Leads', count($S['leads'])), array('Site measured', count($S['measures'])), array('Design presented', count($S['designs'])), array('Quotation sent', count($S['quotes'])), array('Closed', count($S['closes'])));

if (get('export')) {
    $data = array();
    foreach ($steps as $i => $s) {
        $data[] = array($s[0], $s[1], $i && $steps[$i - 1][1] ? round($s[1] / $steps[$i - 1][1] * 100) . '%' : '');
    }
    csv_download('sales-funnel-' . $ym . '.csv', array('Stage', 'Count', 'Of the step before'), $data);
}
$max = 1;
foreach ($steps as $s) {
    $max = max($max, $s[1]);
}
// does presenting a design before quoting pay?
$with = array(0, 0);
$without = array(0, 0);
foreach ($S['quotes'] as $r) {
    if ($r['design_date'] && $r['design_date'] <= $r['quote_date']) {
        $with[0]++;
        $with[1] += $r['close_date'] ? 1 : 0;
    } else {
        $without[0]++;
        $without[1] += $r['close_date'] ? 1 : 0;
    }
}
$thin = null;
foreach ($steps as $i => $s) {
    if ($i && $steps[$i - 1][1] > 0) {
        $p = $s[1] / $steps[$i - 1][1] * 100;
        if ($thin === null || $p < $thin[1]) {
            $thin = array($s[0], $p);
        }
    }
}
$page = array('title' => 'Funnel', 'crumb' => 'Sales Management', 'active' => 's_funnel');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Funnel', 'Stage by stage — ' . $S['label'] . '.', sales_month_picker('sales_funnel.php', $y, $m) . '<a class="btn ghost" href="sales_funnel.php?' . sales_qs($y, $m) . '&export=1">Export</a>') ?>
  <div style="margin-top:16px">
<?php foreach ($steps as $i => $s):
    $prev = $i ? $steps[$i - 1][1] : 0; ?>
    <div class="funnelrow"><b><?= e($s[0]) ?></b><div class="fb"><i style="width:<?= (int) round($s[1] / $max * 100) ?>%"></i></div>
      <span><b><?= (int) $s[1] ?></b><?php if ($i && $prev): ?> · <?= (int) round($s[1] / $prev * 100) ?>% of the step before · <?= max(0, $prev - $s[1]) ?> did not carry<?php endif; ?></span></div>
<?php endforeach; ?>
  </div>
  <p class="note" style="margin-top:12px;max-width:none">Counted by the date each stage happened this month, so a lead from an earlier month that got its design this month shows at the design step and not at the lead step. It reads the month's work, not one cohort end to end.
    <?php if ($thin): ?>The thinnest step is <?= e(mb_strtolower($thin[0])) ?> at <?= (int) round($thin[1]) ?>%.<?php endif; ?></p>

  <?= sec('DOES PRESENTING A DESIGN BEFORE QUOTING PAY?') ?>
  <p class="note"><?= count($S['quotes']) ?> quotation<?= count($S['quotes']) === 1 ? '' : 's' ?> this month</p>
  <div class="kpis">
    <div class="kpi"><i>Quoted after a design presentation (<?= $with[0] ?>)</i><b><?= sales_pct($with[1], $with[0]) ?>% closed</b></div>
    <div class="kpi"><i>Ballpark quotation, no design behind it (<?= $without[0] ?>)</i><b><?= sales_pct($without[1], $without[0]) ?>% closed</b></div>
  </div>
<?php if (count($S['quotes']) && (!$with[0] || !$without[0])): ?>
  <p class="note" style="margin-top:10px">Every quotation this month <?= $without[0] ? 'went out without a design' : 'had a design behind it' ?>, so there is nothing to compare against.</p>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
