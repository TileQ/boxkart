<?php
/**
 * Boxkart · Job Work · Clients
 * Tabs: All clients, Credit & limits, Ageing
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'all');
$clients = jw_clients();

if (get('export')) {
    $data = array();
    foreach ($clients as $c) {
        $data[] = array($c['client_no'], $c['name'], $c['phone'], $c['company'], $c['gstin'], (float) $c['quoted'], (float) $c['received'], (float) $c['balance'], (float) $c['credit_limit'], $c['age'], $c['terms']);
    }
    csv_download('clients-' . date('Ymd') . '.csv', array('Client No', 'Name', 'Phone', 'Company', 'GSTIN', 'Quoted', 'Received', 'Balance', 'Credit limit', 'Oldest due', 'Terms'), $data);
}

// which clients came from a lead (converted), the others were added directly
$from = pairs('SELECT client_id, MIN(lead_no) FROM jw_leads WHERE client_id IS NOT NULL GROUP BY client_id');
$q = $r = 0;
$over = 0;
foreach ($clients as $c) {
    $q += $c['quoted'];
    $r += $c['received'];
    if ($c['over_limit']) {
        $over++;
    }
}

$page = array('title' => 'Clients', 'crumb' => 'Job Work Management', 'active' => 'clients');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Clients', 'Add a client directly with + New Client, or convert a lead to a client from the Leads screen. Credit limit and ageing live here, so a job card cannot be released against an over-limit client without approval.',
      search_box() . '<a class="btn" href="client_form.php">+ New Client</a><a class="btn ghost" href="clients.php?export=1">Download</a>') ?>
  <?= stats(array(array('Clients', count($clients)), array('Quoted', money($q)), array('Received', money($r)), array('Outstanding', money($q - $r)), array('From leads', count($from)), array('Direct', count($clients) - count($from)), array('Over limit', $over))) ?>
  <?= tabs('clients.php', array('all' => 'All clients', 'credit' => 'Credit & limits', 'ageing' => 'Ageing'), $tab) ?>
<?php
if ($tab === 'credit') {
    $out = array();
    foreach ($clients as $c) {
        $out[] = array(e($c['company']), money($c['credit_limit']), money($c['balance']), money($c['available']), e($c['terms']), $c['available'] < 0 ? pill('Needs approval') : pill('Yes'));
    }
    echo tbl(array(array('t' => 'Client'), array('t' => 'Limit', 'n' => 1), array('t' => 'Balance', 'n' => 1), array('t' => 'Available', 'n' => 1), array('t' => 'Terms'), array('t' => 'Release allowed')), $out);
} elseif ($tab === 'ageing') {
    $out = array();
    foreach ($clients as $c) {
        if ($c['balance'] > 0.004) {
            $out[] = array(e($c['company']), money($c['balance']), pill($c['age']), (int) $c['age_days'] . ' days', e($c['terms']));
        }
    }
    echo tbl(array(array('t' => 'Client'), array('t' => 'Balance', 'n' => 1), array('t' => 'Bucket'), array('t' => 'Oldest unpaid quotation'), array('t' => 'Terms')), $out, null, 'No client has a balance due.');
} else {
    $out = array();
    $hrefs = array();
    foreach ($clients as $c) {
        $out[] = array(e($c['client_no']), e($c['name']) . '<span class="sub">' . e($c['phone']) . '</span>', e($c['company']), money($c['quoted']), money($c['received']),
            money($c['balance']), money($c['credit_limit']), pill($c['age']), e($c['terms']), isset($from[$c['id']]) ? pill('Lead ' . $from[$c['id']], 'blue') : pill('Direct', 'grey'));
        $hrefs[] = 'client_view.php?id=' . (int) $c['id'];
    }
    echo tbl(array(array('t' => 'Client No.'), array('t' => 'Name'), array('t' => 'Company'), array('t' => 'Quoted', 'n' => 1), array('t' => 'Received', 'n' => 1), array('t' => 'Balance', 'n' => 1),
        array('t' => 'Limit', 'n' => 1), array('t' => 'Oldest Due'), array('t' => 'Terms'), array('t' => 'Came from')), $out, $hrefs);
}
?>
  <div class="callout"><b>Credit gate:</b> when a client's balance is above the credit limit, releasing a job card for them needs an override reason, and that reason is saved on the job card.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
