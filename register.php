<?php
/**
 * Boxkart · one register for every quotation (Sales & CRM › Quotations › All quotations) and one for every invoice
 * (Finance › Invoices › All invoices), as in the HTML (v265). Every number is shown as it was issued; a row opens its own page.
 */
require __DIR__ . '/includes/init.php';

$inv = get('kind') === 'i';
$types = $inv
    ? array('order' => 'Order tax invoices', 'manual' => 'Manual invoices', 'jw' => 'Job work invoices')
    : array('order' => 'Order quotations', 'drawing' => 'Drawing and M2D', 'manual' => 'Manual quotations', 'jw' => 'Job work quotations');
$type = isset($types[get('type')]) ? get('type') : '';
$chan = order_channels();
$R = array();
$add = function ($type, $no, $date, $client, $what, $value, $pill, $href, $open, $sub = '') use (&$R) {
    $R[] = array('type' => $type, 'no' => (string) $no, 'date' => $date ? substr($date, 0, 10) : '', 'client' => (string) $client, 'what' => (string) $what, 'value' => (float) $value, 'pill' => $pill, 'href' => $href, 'open' => $open, 'sub' => $sub);
};

if (!$inv) {
    // quotations of orders: the estimation number until the quotation is issued, then the quotation number
    foreach (rows("SELECT o.id, o.order_no, o.channel, o.title, o.stage, o.qf_state, o.est_no, o.est_at, o.est_amount, o.qt_no, o.qt_at, o.qt_valid, o.total, c.company
                   FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.est_no <> '' OR o.qt_no <> '' ORDER BY o.id DESC LIMIT 2000") as $o) {
        $q = $o['qt_no'] !== '' && $o['qt_no'] !== null;
        if ($o['stage'] === 'cancelled') {
            $p = array('Order cancelled', 'grey', false);
        } elseif ($o['qf_state'] === 'approved') {
            $p = array('Approved', 'green', false);
        } elseif ($q) {
            $p = $o['qt_valid'] && $o['qt_valid'] < today() ? array('Expired', 'grey', false) : array('Quotation with the client', 'amber', true);
        } elseif ($o['qf_state'] === 'revise') {
            $p = array('Revision asked', 'amber', true);
        } elseif ($o['qf_state'] === 'accepted') {
            $p = array('Estimation accepted', 'amber', true);
        } else {
            $p = array('Estimation with the client', 'amber', true);
        }
        $ch = isset($chan[$o['channel']]) ? (is_array($chan[$o['channel']]) ? $chan[$o['channel']][0] : $chan[$o['channel']]) : $o['channel'];
        $add(in_array($o['channel'], array('drawing', 'm2d'), true) ? 'drawing' : 'order', $q ? $o['qt_no'] : $o['est_no'], $q ? $o['qt_at'] : $o['est_at'], $o['company'], $o['title'] !== '' ? $o['title'] : $o['order_no'],
            $o['total'] > 0 ? $o['total'] : $o['est_amount'], pill($p[0], $p[1]), 'order_view.php?id=' . (int) $o['id'], $p[2], $ch . ' · ' . $o['order_no'] . ($q && $o['est_no'] !== '' ? ' · from ' . $o['est_no'] : ''));
    }
    $cs = com_statuses('q');
    foreach (com_docs('q') as $d) {
        $s = isset($cs[$d['st']]) ? $cs[$d['st']] : array($d['st'], 'grey');
        $add('manual', $d['doc_no'], $d['doc_date'], $d['company'], $d['title'], $d['total'], pill($s[0], $s[1]), 'com_view.php?id=' . (int) $d['id'], in_array($d['st'], array('draft', 'submitted', 'review', 'revise'), true), $d['project_ref']);
    }
    foreach (rows('SELECT q.id, q.quote_no, q.quote_date, q.site, q.amount, q.gst_pct, q.approval, q.stage, c.company FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id ORDER BY q.id DESC LIMIT 2000') as $q) {
        $add('jw', $q['quote_no'], $q['quote_date'], $q['company'], $q['site'], round($q['amount'] * (1 + $q['gst_pct'] / 100), 2), pill($q['approval']) . ' ' . pill($q['stage']), 'quotation_view.php?id=' . (int) $q['id'], $q['approval'] === 'Pending', 'Job work');
    }
} else {
    foreach (rows("SELECT o.id, o.order_no, o.title, o.total, o.inv_no, o.dispatched_at, o.delivered_at, c.company,
                          (SELECT COALESCE(SUM(p.amount), 0) FROM order_payments p WHERE p.order_id = o.id AND p.status = 'Confirmed') AS paid
                   FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.inv_no <> '' ORDER BY o.id DESC LIMIT 2000") as $o) {
        $due = round($o['total'] - $o['paid'], 2);
        $add('order', $o['inv_no'], $o['dispatched_at'] ? $o['dispatched_at'] : $o['delivered_at'], $o['company'], $o['title'] !== '' ? $o['title'] : $o['order_no'], $o['total'],
            $due <= 0.5 ? pill('Paid', 'green') : pill(money($due) . ' due', 'amber'), 'order_view.php?id=' . (int) $o['id'], $due > 0.5, 'Order ' . $o['order_no']);
    }
    $cs = com_statuses('i');
    foreach (com_docs('i') as $d) {
        $s = isset($cs[$d['st']]) ? $cs[$d['st']] : array($d['st'], 'grey');
        $add('manual', $d['doc_no'], $d['doc_date'], $d['company'], $d['title'], $d['total'], pill($s[0], $s[1]), 'com_view.php?id=' . (int) $d['id'], !in_array($d['st'], array('paid', 'cancelled'), true), $d['project_ref']);
    }
    foreach (rows('SELECT i.id, i.invoice_no, i.invoice_date, i.items_text, i.total, c.company, q.quote_no FROM jw_invoices i JOIN jw_clients c ON c.id = i.client_id LEFT JOIN jw_quotations q ON q.id = i.quotation_id ORDER BY i.id DESC LIMIT 2000') as $i) {
        $add('jw', $i['invoice_no'], $i['invoice_date'], $i['company'], mb_substr((string) $i['items_text'], 0, 80), $i['total'], pill('Billed', 'green'), 'invoice_view.php?id=' . (int) $i['id'], false, 'Job work' . ($i['quote_no'] ? ' · ' . $i['quote_no'] : ''));
    }
}
usort($R, function ($a, $b) {
    return strcmp($b['date'], $a['date']);
});
$cnt = array('' => count($R));
$sum = 0;
$openN = 0;
foreach ($R as $r) {
    $cnt[$r['type']] = (isset($cnt[$r['type']]) ? $cnt[$r['type']] : 0) + 1;
}
$only = get('open') === '1';
$rowsT = array();
$hrefs = array();
foreach ($R as $r) {
    if (($type !== '' && $r['type'] !== $type) || ($only && !$r['open'])) {
        continue;
    }
    $sum += $r['value'];
    $openN += $r['open'] ? 1 : 0;
    $rowsT[] = array('<span class="mono">' . e($r['no']) . '</span>', $r['date'] ? e(d($r['date'])) : '—', e($types[$r['type']]) . ($r['sub'] !== '' ? '<span class="sub">' . e($r['sub']) . '</span>' : ''), '<b>' . e($r['client']) . '</b>', e($r['what']), money($r['value']), $r['pill']);
    $hrefs[] = $r['href'];
}
$base = 'register.php?kind=' . ($inv ? 'i' : 'q');
$page = array('title' => $inv ? 'All invoices' : ($type === 'jw' ? 'Job work quotations' : 'All quotations'), 'active' => $inv ? 'invall' : ($type === 'jw' ? 'jwq' : 'qall'));
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head($inv ? 'All invoices' : 'All quotations', $inv
      ? 'One register for every invoice: tax invoices of orders, manual invoices and job work invoices. Each number is shown as it was issued; a row opens its own page.'
      : 'One register for every quotation: orders, drawing uploads and M2D, manual quotations and job work quotations. Each number is shown as it was issued; a row opens its own page.',
      search_box('Search number, client or project') . '<a class="btn ghost" href="' . e($base . ($type !== '' ? '&type=' . $type : '') . ($only ? '' : '&open=1')) . '">' . ($only ? 'Show all' : ($inv ? 'Only not fully paid' : 'Only still open')) . '</a>') ?>
  <?= stats(array(array($inv ? 'Invoices shown' : 'Quotations shown', count($rowsT)), array('Value with GST', money($sum)), array($inv ? 'Not fully paid' : 'Still open', $openN))) ?>
  <div class="tabs" style="margin:14px 0 10px"><a class="<?= $type === '' ? 'on' : '' ?>" href="<?= e($base . ($only ? '&open=1' : '')) ?>">All <?= (int) $cnt[''] ?></a><?php foreach ($types as $k => $v): ?><a class="<?= $type === $k ? 'on' : '' ?>" href="<?= e($base . '&type=' . $k . ($only ? '&open=1' : '')) ?>"><?= e($v) ?> <?= isset($cnt[$k]) ? (int) $cnt[$k] : 0 ?></a><?php endforeach; ?></div>
  <?= tbl(array(array('t' => 'Number'), array('t' => 'Date'), array('t' => 'Kind'), array('t' => 'Client'), array('t' => 'For', 'w' => 1), array('t' => 'Value', 'n' => 1), array('t' => 'Status')), $rowsT, $hrefs, $inv ? 'No invoices yet.' : 'No quotations yet.') ?>
<?php if (!$inv): ?><p class="note" style="max-width:none;margin-top:12px">Fixio installation quotes stay with their work orders (Delivery & site › Installations). To prepare quotations, use Quotations, Manual quotations or Job work.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
