<?php
/** Boxkart · Quotes and invoices · Reports: conversion, invoiced, received, outstanding and overdue, by status, month and client */
require __DIR__ . '/includes/init.php';

$Qall = com_docs('q');
$Iall = com_docs('i');
$Q = array_values(array_filter($Qall, function ($x) {
    return $x['status'] !== 'draft';
}));
$I = array_values(array_filter($Iall, function ($x) {
    return !in_array($x['status'], array('draft', 'cancelled'), true);
}));
$sum = function ($list, $f = 'total') {
    $t = 0;
    foreach ($list as $x) {
        $t += $x[$f];
    }
    return $t;
};
$by = function ($list, $st) {
    return array_values(array_filter($list, function ($x) use ($st) {
        return $x['st'] === $st;
    }));
};
$acc = $by($Q, 'accepted');
$decided = count($acc) + count($by($Q, 'rejected')) + count($by($Q, 'expired'));
$inv = $sum($I);
$rec = $sum($I, 'paid');
$od = $by($I, 'overdue');
$od_bal = 0;
foreach ($od as $x) {
    $od_bal += $x['total'] - $x['paid'];
}
$pays = rows("SELECT p.pay_date, p.amount FROM com_doc_payments p JOIN com_docs d ON d.id = p.doc_id WHERE d.status NOT IN ('draft', 'cancelled')");

$page = array('title' => 'Quotation and invoice reports', 'crumb' => 'Quotes and invoices', 'active' => 'crep');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Quotation and invoice reports', 'Conversion, invoiced, received, outstanding and overdue, by status, month and client.') ?>
  <div class="kpis">
    <div class="kpi"><i>Quotations sent</i><b><?= count($Q) ?></b><span><?= com_money($sum($Q)) ?></span></div>
    <div class="kpi"><i>Accepted</i><b><?= count($acc) ?></b><span><?= com_money($sum($acc)) ?></span></div>
    <div class="kpi"><i>Conversion</i><b><?= $decided ? round(count($acc) / $decided * 100) . '%' : '—' ?></b><span><?= count($acc) ?> of <?= $decided ?> decided</span></div>
    <div class="kpi"><i>Invoiced</i><b><?= count($I) ?></b><span><?= com_money($inv) ?></span></div>
    <div class="kpi"><i>Received</i><b><?= money_short($rec) ?></b><span><?= $inv > 0 ? round($rec / $inv * 100) . '% collected' : '' ?></span></div>
    <div class="kpi"><i>Outstanding</i><b><?= money_short($inv - $rec) ?></b><span><?= count($od) ?> overdue · <?= com_money($od_bal) ?></span></div>
  </div>
  <div class="grid2" style="margin-top:18px">
    <div class="box"><h3>Quotations by status</h3>
<?php
$out = array();
foreach (com_statuses('q') as $k => $s) {
    $L = $by($Qall, $k);
    $out[] = array(pill($s[0], $s[1]), count($L), com_money($sum($L)));
}
echo tbl(array(array('t' => 'Status'), array('t' => 'Count', 'n' => 1), array('t' => 'Value', 'n' => 1)), $out);
?>
    </div>
    <div class="box"><h3>Invoices by status</h3>
<?php
$out = array();
foreach (com_statuses('i') as $k => $s) {
    $L = $by($Iall, $k);
    $b = 0;
    foreach ($L as $x) {
        $b += max(0, $x['total'] - $x['paid']);
    }
    $out[] = array(pill($s[0], $s[1]), count($L), com_money($sum($L)), com_money($k === 'cancelled' ? 0 : $b));
}
echo tbl(array(array('t' => 'Status'), array('t' => 'Count', 'n' => 1), array('t' => 'Value', 'n' => 1), array('t' => 'Balance', 'n' => 1)), $out);
?>
    </div>
  </div>
  <?= sec('MONTH BY MONTH') ?>
<?php
$out = array();
for ($m = 5; $m >= 0; $m--) {
    $ym = date('Y-m', mktime(0, 0, 0, (int) date('n') - $m, 1, (int) date('Y')));
    $in = function ($date) use ($ym) {
        return $date && substr($date, 0, 7) === $ym;
    };
    $a = $b = $c = $r = 0;
    foreach ($Q as $x) {
        if ($in($x['doc_date'])) {
            $a += $x['total'];
        }
    }
    foreach ($acc as $x) {
        if ($in($x['decided_at'] ? $x['decided_at'] : $x['doc_date'])) {
            $b += $x['total'];
        }
    }
    foreach ($I as $x) {
        if ($in($x['doc_date'])) {
            $c += $x['total'];
        }
    }
    foreach ($pays as $p) {
        if ($in($p['pay_date'])) {
            $r += $p['amount'];
        }
    }
    $out[] = array(date('M Y', strtotime($ym . '-01')), com_money($a), com_money($b), com_money($c), com_money($r));
}
echo tbl(array(array('t' => 'Month'), array('t' => 'Quoted', 'n' => 1), array('t' => 'Accepted', 'n' => 1), array('t' => 'Invoiced', 'n' => 1), array('t' => 'Received', 'n' => 1)), $out);

echo sec('CLIENTS');
$cl = array();
foreach ($I as $x) {
    if (!isset($cl[$x['client_id']])) {
        $cl[$x['client_id']] = array('name' => $x['company'], 'inv' => 0, 'rec' => 0);
    }
    $cl[$x['client_id']]['inv'] += $x['total'];
    $cl[$x['client_id']]['rec'] += $x['paid'];
}
uasort($cl, function ($a, $b) {
    return $b['inv'] < $a['inv'] ? -1 : 1;
});
$out = array();
foreach (array_slice($cl, 0, 8, true) as $c) {
    $out[] = array(e($c['name']), com_money($c['inv']), com_money($c['rec']), com_money($c['inv'] - $c['rec']));
}
echo tbl(array(array('t' => 'Client'), array('t' => 'Invoiced', 'n' => 1), array('t' => 'Received', 'n' => 1), array('t' => 'Balance', 'n' => 1)), $out, null, 'No invoices yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
