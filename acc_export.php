<?php
/** Boxkart · Settings › Data & backup › Accountant export: Tally files and registers for a period */
require __DIR__ . '/includes/init.php';
list($p, $from, $to, $label) = tl_period(get('p'), get('from'), get('to'));
$C = tl_cfg();
$V = tl_vouchers($from, $to);
$tag = $from . '_to_' . $to;
$FILES = array('led' => array('Boxkart-tally-ledgers-' . $tag . '.xml', 'Tally: ledgers', 'Import this first'), 'vch' => array('Boxkart-tally-vouchers-' . $tag . '.xml', 'Tally: vouchers', 'Sales, receipts, purchases, debit notes, payments'),
    'sales' => array('Boxkart-sales-register-' . $tag . '.csv', 'Sales register', 'With GST, for GSTR-1'), 'cash' => array('Boxkart-receipts-and-payments-' . $tag . '.csv', 'Receipts and payments', 'Every amount in and out'),
    'purchase' => array('Boxkart-purchase-register-' . $tag . '.csv', 'Purchase register', 'Supplier bills'));
if (isset($FILES[get('dl')])) {
    $k = get('dl');
    log_activity('Exported for the accountant', $FILES[$k][1], $from . ' to ' . $to);
    header('Content-Disposition: attachment; filename="' . $FILES[$k][0] . '"');
    if ($k === 'led' || $k === 'vch') {
        header('Content-Type: application/xml; charset=utf-8');
        echo $k === 'led' ? tl_masters_xml($V) : tl_vouchers_xml($V);
    } else {
        header('Content-Type: text/csv; charset=utf-8');
        $o = fopen('php://output', 'w');
        fwrite($o, "\xEF\xBB\xBF");
        foreach (tl_register($V, $k) as $r) {
            fputcsv($o, $r);
        }
    }
    exit;
}
$page = array('title' => 'Accountant export', 'active' => 'accexp');
include __DIR__ . '/includes/header.php';
$n = array('Sales' => 0, 'Receipt' => 0, 'Purchase' => 0, 'Payment' => 0, 'Debit Note' => 0);
$amt = array('Sales' => 0, 'Receipt' => 0, 'Purchase' => 0, 'Payment' => 0, 'Debit Note' => 0);
$bad = 0;
foreach ($V as $v) {
    $n[$v['type']]++;
    $d = 0;
    $s = 0;
    foreach ($v['lines'] as $l) {
        $d += $l[1] > 0 ? $l[1] : 0;
        $s += $l[1];
    }
    $amt[$v['type']] += $d;
    $bad += abs($s) > 0.01 ? 1 : 0;
}
$qs = 'p=' . $p . ($p === 'custom' ? '&from=' . $from . '&to=' . $to : '');
?>
<div class="panel">
  <?= panel_head('Accountant export · ' . $label, d($from) . ' to ' . d($to) . '. Sales invoices, receipts, refunds, supplier bills, supplier payments and expenses: two files your accountant imports into Tally, and three registers for Excel or GST returns.') ?>
  <div class="noprint" style="display:flex;gap:6px;flex-wrap:wrap;margin:0 0 12px;align-items:end">
    <?php foreach (array('month' => 'This month', 'last' => 'Last month', 'fy' => 'This financial year') as $k => $t): ?><a class="btn <?= $p === $k ? '' : 'ghost ' ?>sm" href="acc_export.php?p=<?= $k ?>"><?= $t ?></a><?php endforeach; ?>
    <form method="get" action="acc_export.php" style="display:flex;gap:6px;align-items:end;margin-left:8px"><input type="hidden" name="p" value="custom"><label style="font-size:13px">From<br><input type="date" name="from" value="<?= e($from) ?>" required></label><label style="font-size:13px">To<br><input type="date" name="to" value="<?= e($to) ?>" required></label><button class="btn <?= $p === 'custom' ? '' : 'ghost ' ?>sm" type="submit">Chosen dates</button></form>
  </div>
  <?= stats(array(array('Sales invoices', $n['Sales'] . ' · ' . money($amt['Sales'])), array('Receipts', $n['Receipt'] . ' · ' . money($amt['Receipt'])), array('Supplier bills', $n['Purchase'] . ' · ' . money($amt['Purchase'])), array('Debit notes', $n['Debit Note'] . ' · ' . money($amt['Debit Note'])), array('Payments and refunds', $n['Payment'] . ' · ' . money($amt['Payment'])))) ?>
<?php if ($bad): ?><div class="flash err"><?= $bad ?> voucher<?= $bad === 1 ? ' does' : 's do' ?> not balance. Do not import the Tally files; tell the person who looks after Boxkart.</div><?php endif; ?>
<?php if (!$V): ?>
  <div class="empty">Nothing to export in these dates.</div>
<?php else: ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px;margin:0 0 6px">
    <?php foreach ($FILES as $k => $f): ?><a class="btn ghost" style="display:block;text-align:left;padding:12px 14px;height:auto;line-height:1.35" href="acc_export.php?<?= e($qs) ?>&dl=<?= $k ?>"><b><?= e($f[1]) ?></b><br><span class="sub" style="display:inline"><?= e($f[2]) ?></span></a><?php endforeach; ?>
  </div>
  <p class="sub" style="margin:8px 2px 14px">In Tally: Gateway of Tally → Import → Masters, choose the ledgers file; then Import → Transactions (Vouchers), choose the vouchers file. Import a period once: importing it again makes the vouchers twice.</p>
<?php
$r = array();
foreach (array_slice($V, 0, 300) as $v) {
    $d = 0;
    foreach ($v['lines'] as $l) {
        $d += $l[1] > 0 ? $l[1] : 0;
    }
    $r[] = array(e(d($v['date'])), pill($v['type'], $v['type'] === 'Sales' ? 'green' : ($v['type'] === 'Receipt' ? 'blue' : ($v['type'] === 'Purchase' ? 'amber' : 'grey'))), '<b>' . e($v['no']) . '</b>', e($v['party']), e($v['narr']), '<b>' . money($d) . '</b>');
}
echo sec('VOUCHERS IN THE FILES (' . count($V) . ')');
echo tbl(array(array('t' => 'Date'), array('t' => ''), array('t' => 'No.'), array('t' => 'Party or ledger'), array('t' => 'Narration', 'w' => 1), array('t' => 'Amount', 'n' => 1)), $r);
endif; ?>
  <?= sec('LEDGER NAMES IN TALLY') ?>
  <form method="post" action="acc_export_action.php" class="form" style="max-width:900px"><?= csrf_field() ?>
    <?php foreach (tl_labels() as $k => $t): ?><div class="f"><label><?= e($t) ?></label><input name="c[<?= $k ?>]" maxlength="60" value="<?= e($C[$k]) ?>"></div><?php endforeach; ?>
    <div class="f full"><button class="btn ghost" type="submit">Save the names</button> <span class="sub" style="display:inline">Clients and suppliers become ledgers under Sundry Debtors and Sundry Creditors with their own names. GSTINs are in the registers.</span></div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
