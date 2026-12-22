<?php
/** Boxkart · Sales Management · 04 Team performance: each owner against their share of the month's target */
require __DIR__ . '/includes/init.php';

list($y, $m, $ym) = sales_ym();
$S = sales_month($ym);
$t = $S['tgt'];
$own = array();
if ($t) {
    foreach ($t['splits'] as $oid => $s) {
        $own[$oid] = array('name' => $s['name'], 'pct' => (float) $s['pct'], 'target' => $S['target'] * $s['pct'] / 100, 'leads' => 0, 'measures' => 0, 'designs' => 0, 'quotes' => 0, 'meets' => 0, 'visits' => 0, 'closes' => 0, 'value' => 0);
    }
    foreach (array('leads', 'measures', 'designs', 'quotes', 'meets', 'visits', 'closes') as $k) {
        foreach ($S[$k] as $r) {
            $oid = (int) $r['owner_id'];
            if (!isset($own[$oid])) {
                $own[$oid] = array('name' => $r['owner'] ? $r['owner'] : 'No owner', 'pct' => 0, 'target' => 0, 'leads' => 0, 'measures' => 0, 'designs' => 0, 'quotes' => 0, 'meets' => 0, 'visits' => 0, 'closes' => 0, 'value' => 0);
            }
            $own[$oid][$k]++;
            if ($k === 'closes') {
                $own[$oid]['value'] += $r['value'];
            }
        }
    }
}
$page = array('title' => 'Team performance', 'crumb' => 'Sales Management', 'active' => 's_team');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Team performance', 'Each owner carries the share set on the month\'s sales master. Change it there and these targets move.', sales_month_picker('sales_team.php', $y, $m)) ?>
<?php if (!$t): echo sales_no_master($S); else:
    $parts = array();
    foreach ($t['splits'] as $s) {
        $parts[] = $s['name'] . ' ' . qty($s['pct']) . '%';
    } ?>
  <div class="callout">Share of <?= money_short($S['target']) ?> on <?= e($S['label']) ?>'s sales master — <?= e(implode(', ', $parts)) ?>.</div>
  <div class="ownercards">
<?php foreach ($own as $o):
        $p = sales_pct($o['value'], $o['target']); ?>
    <div class="box ownercard"><h3><?= e($o['name']) ?></h3><div class="big"><?= $p ?>%</div>
      <div class="muted" style="font-size:12.5px"><?= money_short($o['value']) ?> closed · <?= e(qty($o['pct'])) ?>% share · <?= money_short($o['target']) ?></div>
      <div class="meter" style="margin-top:10px"><i class="<?= $p >= 90 ? '' : ($p >= 50 ? 'amber' : 'red') ?>" style="width:<?= min(100, $p) ?>%"></i></div>
      <div class="nums"><div><i>LEADS</i><b><?= $o['leads'] ?></b></div><div><i>MEASURED</i><b><?= $o['measures'] ?></b></div><div><i>DESIGNS</i><b><?= $o['designs'] ?></b></div><div><i>QUOTES</i><b><?= $o['quotes'] ?></b></div><div><i>CLOSED</i><b><?= $o['closes'] ?></b></div></div>
    </div>
<?php endforeach; ?>
  </div>
  <?= sec('CONTRIBUTION — ' . mb_strtoupper($S['label'])) ?>
<?php
    $out = array();
    foreach ($own as $o) {
        $out[] = array(e($o['name']), $o['leads'], $o['measures'], $o['designs'], $o['quotes'], $o['meets'], $o['visits'], $o['closes'], $o['quotes'] ? sales_pct($o['closes'], $o['quotes']) . '%' : '—',
            money_short($o['target']), $o['value'] > 0 ? money_short($o['value']) : '—', sales_meter(sales_pct($o['value'], $o['target'])));
    }
    echo tbl(array(array('t' => 'Owner'), array('t' => 'Leads', 'n' => 1), array('t' => 'Measured', 'n' => 1), array('t' => 'Designs', 'n' => 1), array('t' => 'Quotations', 'n' => 1), array('t' => 'Meetings', 'n' => 1),
        array('t' => 'Factory visits', 'n' => 1), array('t' => 'Closures', 'n' => 1), array('t' => 'Conversion', 'n' => 1), array('t' => 'Target', 'n' => 1), array('t' => 'Value closed', 'n' => 1), array('t' => 'Against share')), $out);
endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
