<?php
/**
 * Boxkart · Quotes and invoices: the list shared by Quotation management and Invoice management.
 * Set $COM_KIND to 'q' or 'i' before including it.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
$q = $COM_KIND === 'q';
$self = $q ? 'com_quotations.php' : 'com_invoices.php';
$f = get('st', 'all');
$list = com_docs($COM_KIND);
$out = array();
$hr = array();
$sum = 0;
foreach ($list as $d) {
    if ($f !== 'all' && $d['st'] !== $f) {
        continue;
    }
    $sum += $d['total'];
    $r = array('<b>' . e($d['doc_no'] ? $d['doc_no'] : 'Draft') . '</b>', e($d['company']), e($d['title'] ? $d['title'] : '—'), d($d['doc_date']), d($q ? $d['valid_until'] : $d['due_date']), (int) $d['line_count'], com_money($d['total']));
    if (!$q) {
        $r[] = com_money($d['paid']);
        $r[] = com_money(max(0, $d['total'] - $d['paid']));
    }
    $r[] = com_pill($COM_KIND, $d['st']);
    $r[] = '<a class="mini" href="com_view.php?id=' . (int) $d['id'] . '">Open</a>';
    $out[] = $r;
    $hr[] = 'com_view.php?id=' . (int) $d['id'];
}
$cols = array(array('t' => $q ? 'Quotation no.' : 'Invoice no.'), array('t' => 'Client'), array('t' => 'Title'), array('t' => 'Date'), array('t' => $q ? 'Valid until' : 'Due'), array('t' => 'Lines', 'n' => 1), array('t' => 'Total', 'n' => 1));
if (!$q) {
    $cols[] = array('t' => 'Paid', 'n' => 1);
    $cols[] = array('t' => 'Balance', 'n' => 1);
}
$cols[] = array('t' => 'Status');
$cols[] = array('t' => 'Action');

$page = array('title' => $q ? 'Quotation management' : 'Invoice management', 'crumb' => 'Quotes and invoices', 'active' => $q ? 'cqm' : 'cim');
include __DIR__ . '/header.php';
?>
<div class="panel">
  <?= panel_head($q ? 'Quotation management' : 'Invoice management',
      $q ? 'Every quotation made by hand: drafts, submitted, under review, revision requested, accepted, rejected and expired.' : 'Invoices with payments, balances and status: draft, generated, sent, partially paid, paid, overdue and cancelled.',
      search_box() . '<a class="btn" href="com_edit.php?kind=' . $COM_KIND . '">' . ($q ? '+ Create quotation' : '+ Create invoice') . '</a>') ?>
  <?= com_filter_strip($self, $COM_KIND, $list, $f) ?>
  <?= tbl($cols, $out, $hr, 'No ' . ($q ? 'quotations' : 'invoices') . ' here yet.') ?>
<?php if ($out): ?><p class="note" style="margin-top:10px"><?= count($out) ?> shown · <?= com_money($sum) ?></p><?php endif; ?>
</div>
<?php include __DIR__ . '/footer.php';
