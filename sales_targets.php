<?php
/** Boxkart · Sales Management · 03 Targets: every target of the month against its actual */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$S = sales_month($ym);
$rows_t = sales_target_rows($S);

if (get('export') && $rows_t) {
    $data = array();
    foreach ($rows_t as $r) {
        $p = sales_pct($r[2], $r[1]);
        $data[] = array($r[0], (float) $r[1], (float) $r[2], (float) ($r[2] - $r[1]), $p . '%', sales_status($p));
    }
    csv_download('sales-targets-' . $ym . '.csv', array('Target', 'Target value', 'Actual', 'Gap', 'Achievement', 'Status'), $data);
}
$page = array('title' => 'Targets', 'crumb' => 'Sales Management', 'active' => 's_targets');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Targets', 'Target, actual, gap and status for ' . $S['label'] . '.', sales_month_picker('sales_targets.php', $y, $m) . '<a class="btn ghost" href="sales_targets.php?' . sales_qs($y, $m) . '&export=1">Export</a>') ?>
<?php if (!$S['tgt']): echo sales_no_master($S); else:
    $out = array();
    foreach ($rows_t as $r) {
        $p = sales_pct($r[2], $r[1]);
        $st = sales_status($p);
        $gap = $r[2] - $r[1];
        $out[] = array(e($r[0]), $r[3] ? money_short($r[1]) : (int) $r[1], $r[3] ? money_short($r[2]) : (int) $r[2],
            $r[3] ? money_short($gap) : ($gap < 0 ? '−' . abs($gap) : '+' . $gap), sales_meter($p, $st), pill($st));
    }
    echo tbl(array(array('t' => 'Target'), array('t' => 'Target', 'n' => 1), array('t' => 'Actual', 'n' => 1), array('t' => 'Gap', 'n' => 1), array('t' => 'Achievement'), array('t' => 'Status')), $out);
    $b = $S['bands']; ?>
  <p class="note" style="margin-top:12px;max-width:none">Met at 100% or more · On track from 90% · Behind from 50% · At risk below 50%. The project-count rows are not typed in anywhere — they are <?= money($S['target']) ?>
    split <?= round($b['big']['share'] * 100) ?>/<?= round($b['medium']['share'] * 100) ?>/<?= round($b['small']['share'] * 100) ?> across the three bands and divided by a representative deal in each, so they follow the budget target and the band thresholds.</p>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
