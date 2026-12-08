<?php
/**
 * B360 · Job Work · Payments
 * Tabs: Receipts, Client ledger, Ageing
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'receipts');
$clients = jw_clients();
$buckets = array('0-30 days' => array(0, 0), '31-60 days' => array(0, 0), '61-90 days' => array(0, 0), '90+ days' => array(0, 0));
$outstanding = 0;
foreach ($clients as $c) {
    if ($c['balance'] > 0.004) {
        $outstanding += $c['balance'];
        $buckets[$c['age']][0]++;
        $buckets[$c['age']][1] += $c['balance'];
    }
}
$company = setting('company_name', APP_NAME);

$page = array('title' => 'Payments', 'crumb' => 'Job Work Management', 'active' => 'payment');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Payments', 'Receipts post against a quotation, not just a client, so balance and ageing stay accurate per job.',
      search_box() . '<a class="btn" href="receipt_form.php">+ Record Receipt</a><a class="btn ghost" href="payments.php?tab=ageing">Send reminders</a>') ?>
  <?= stats(array(array('Outstanding', money_short($outstanding)), array('0-30 days', money_short($buckets['0-30 days'][1])), array('31-60 days', money_short($buckets['31-60 days'][1])),
      array('61-90 days', money_short($buckets['61-90 days'][1])), array('90+ days', money_short($buckets['90+ days'][1])))) ?>
  <?= tabs('payments.php', array('receipts' => 'Receipts', 'ledger' => 'Client ledger', 'ageing' => 'Ageing'), $tab) ?>
<?php
if ($tab === 'ledger') {
    $out = array();
    $hr = array();
    foreach ($clients as $c) {
        if ($c['quoted'] > 0) {
            $out[] = array(e($c['company']), money($c['quoted']), money($c['received']), money($c['balance']), e($c['terms']), pill($c['age']));
            $hr[] = 'client_view.php?id=' . (int) $c['id'];
        }
    }
    echo tbl(array(array('t' => 'Client'), array('t' => 'Quoted', 'n' => 1), array('t' => 'Received', 'n' => 1), array('t' => 'Balance', 'n' => 1), array('t' => 'Terms'), array('t' => 'Oldest due')), $out, $hr);
} elseif ($tab === 'ageing') {
    $out = array();
    foreach ($buckets as $b => $x) {
        $out[] = array(pill($b), (int) $x[0], money($x[1]), bar($outstanding > 0 ? $x[1] / $outstanding * 100 : 0, $b === '90+ days'));
    }
    echo tbl(array(array('t' => 'Bucket'), array('t' => 'Clients', 'n' => 1), array('t' => 'Amount', 'n' => 1), array('t' => 'Share')), $out);
    echo sec('CLIENTS WITH A BALANCE — OLDEST FIRST');
    usort($clients, function ($a, $b) {
        return $b['age_days'] - $a['age_days'];
    });
    $out = array();
    foreach ($clients as $c) {
        if ($c['balance'] <= 0.004) {
            continue;
        }
        $ph = preg_replace('/\D/', '', (string) $c['phone']);
        if (strlen($ph) === 10) {
            $ph = '91' . $ph;
        }
        $msg = 'Dear ' . $c['name'] . ', a balance of ' . money($c['balance']) . ' is due to ' . $company . '. Kindly arrange the payment. Thank you.';
        $out[] = array(e($c['company']) . '<span class="sub">' . e($c['name'] . ' · ' . $c['phone']) . '</span>', money($c['balance']), pill($c['age']), (int) $c['age_days'] . ' days', e($c['terms']),
            ($ph ? '<a class="mini" target="_blank" rel="noopener" href="https://wa.me/' . e($ph) . '?text=' . rawurlencode($msg) . '">Remind on WhatsApp</a> ' : '')
            . '<a class="mini go" href="receipt_form.php?client_id=' . (int) $c['id'] . '">Record receipt</a>');
    }
    echo tbl(array(array('t' => 'Client'), array('t' => 'Balance', 'n' => 1), array('t' => 'Bucket'), array('t' => 'Oldest unpaid quotation'), array('t' => 'Terms'), array('t' => 'Action')), $out, null, 'No client has a balance due.');
} else {
    $recs = rows('SELECT r.*, c.company, q.quote_no FROM jw_receipts r JOIN jw_clients c ON c.id = r.client_id LEFT JOIN jw_quotations q ON q.id = r.quotation_id ORDER BY r.id DESC');
    $out = array();
    foreach ($recs as $r) {
        if ($r['status'] === 'Bounced') {
            $act = post_button('receipt_action.php', array('do' => 'status', 'id' => $r['id'], 'status' => 'Cleared'), 'Mark cleared', 'mini');
        } else {
            $act = post_button('receipt_action.php', array('do' => 'status', 'id' => $r['id'], 'status' => 'Bounced'), 'Mark bounced', 'mini danger', 'Mark ' . $r['receipt_no'] . ' as bounced? The amount goes back to the client\'s balance.');
        }
        $out[] = array(e($r['receipt_no']), d($r['receipt_date']), e($r['company']), e($r['quote_no'] ? $r['quote_no'] : '—'), e($r['mode'] . ($r['reference'] ? ' · ' . $r['reference'] : '')), money($r['amount']),
            money($r['balance_after']), pill($r['status']), $act);
    }
    echo tbl(array(array('t' => 'Receipt'), array('t' => 'Date'), array('t' => 'Client'), array('t' => 'Against'), array('t' => 'Mode'), array('t' => 'Amount', 'n' => 1), array('t' => 'Balance after', 'n' => 1),
        array('t' => 'Status'), array('t' => 'Action')), $out);
}
?>
  <div class="callout"><b>Own menu, not a tab inside Clients:</b> collection follow-up is a daily job with its own owner. Balances are before GST, as quoted.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
