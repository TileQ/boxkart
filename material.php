<?php
/**
 * Boxkart · Job Work · Material In / Out
 * Tabs: Inward, Inward by GRN, Outward, Outward by DC, Requirement vs issued, Client-supplied balance
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'inward');
$grn = rows("SELECT g.*, c.company, j.job_no FROM jw_grn g JOIN jw_clients c ON c.id = g.client_id JOIN jw_jobs j ON j.id = g.job_id ORDER BY g.id DESC");
$grn_items = array();
foreach (rows('SELECT * FROM jw_grn_items ORDER BY grn_id, id') as $i) {
    $grn_items[$i['grn_id']][] = $i;
}
$dc = rows("SELECT d.*, c.company, j.job_no, q.quote_no, inv.invoice_no FROM jw_dc d JOIN jw_clients c ON c.id = d.client_id JOIN jw_jobs j ON j.id = d.job_id
              JOIN jw_quotations q ON q.id = j.quotation_id LEFT JOIN jw_invoices inv ON inv.id = d.invoice_id ORDER BY d.id DESC");
$dc_items = array();
foreach (rows('SELECT * FROM jw_dc_items ORDER BY dc_id, id') as $i) {
    $dc_items[$i['dc_id']][] = $i;
}
$jobs = jw_jobs();
$cstock = jw_client_stock();

$lines = 0;
foreach ($grn_items as $x) {
    $lines += count($x);
}
$on_hand = 0;
foreach ($cstock as $x) {
    if ($x['bal'] > 0) {
        $on_hand++;
    }
}
$ready = 0;
foreach ($jobs as $j) {
    if ($j['status'] === 'Ready') {
        $ready++;
    }
}
$in_transit = 0;
foreach ($dc as $d) {
    if ($d['status'] === 'In transit') {
        $in_transit++;
    }
}
$grey = '<span style="color:#b3bab2">↳</span>';

$page = array('title' => 'Material In / Out', 'crumb' => 'Job Work Management', 'active' => 'material');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Material In / Out', 'Every movement references a job card. Client-supplied stock is tracked apart from factory stock, so Factory Stock never counts material you do not own.',
      search_box() . '<a class="btn" href="grn_form.php">+ Inward (GRN)</a><a class="btn ghost" href="dc_form.php">+ Outward (DC)</a>') ?>
  <?= stats(array(array('GRNs', count($grn)), array('Item lines', $lines), array('Outward DCs', count($dc)), array('Client stock on hand', $on_hand . ' items'), array('Ready to dispatch', $ready), array('In transit', $in_transit))) ?>
  <?= tabs('material.php', array('inward' => 'Inward', 'grn' => 'Inward by GRN', 'outward' => 'Outward', 'dc' => 'Outward by DC', 'req' => 'Requirement vs issued', 'cstock' => 'Client-supplied balance'), $tab) ?>
<?php
if ($tab === 'grn') {
    $out = array();
    $hr = array();
    foreach ($grn as $g) {
        $its = isset($grn_items[$g['id']]) ? $grn_items[$g['id']] : array();
        $t = 0;
        $own = array();
        foreach ($its as $i) {
            $t += $i['qty'];
            $own[$i['ownership']] = pill($i['ownership']);
        }
        $out[] = array(e($g['grn_no']), d($g['grn_date']), e($g['job_no']), e($g['company']), count($its), qty($t), implode(' ', $own), e($g['location']), e($g['ref_no'] ? $g['ref_no'] : '—'), e($g['received_by']),
            '<a class="mini" href="grn_view.php?id=' . (int) $g['id'] . '">View items</a>');
        $hr[] = 'grn_view.php?id=' . (int) $g['id'];
    }
    echo tbl(array(array('t' => 'GRN'), array('t' => 'Date'), array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Items', 'n' => 1), array('t' => 'Total qty', 'n' => 1), array('t' => 'Ownership'),
        array('t' => 'Location'), array('t' => 'Ref'), array('t' => 'By'), array('t' => 'Action')), $out, $hr);
} elseif ($tab === 'outward') {
    $out = array();
    foreach ($dc as $d) {
        foreach ((isset($dc_items[$d['id']]) ? $dc_items[$d['id']] : array()) as $n => $it) {
            $f = $n === 0;
            $out[] = array($f ? e($d['dc_no']) : $grey, $f ? d($d['dc_date']) : '', $f ? e($d['job_no']) : '', $f ? e($d['company']) : '', e($it['item']), e($it['uom']), qty($it['qty']), pill($it['item_type']),
                $f ? e($d['vehicle'] ? $d['vehicle'] : '—') : '', $f ? pill($d['status']) : '', $f ? '<a class="mini" href="dc_view.php?id=' . (int) $d['id'] . '">View</a>' : '');
        }
    }
    echo tbl(array(array('t' => 'DC'), array('t' => 'Date'), array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Item'), array('t' => 'UOM'), array('t' => 'Qty', 'n' => 1), array('t' => 'Type'),
        array('t' => 'Vehicle'), array('t' => 'Delivery'), array('t' => 'Action')), $out);
} elseif ($tab === 'dc') {
    $out = array();
    $hr = array();
    foreach ($dc as $d) {
        $its = isset($dc_items[$d['id']]) ? $dc_items[$d['id']] : array();
        $t = 0;
        foreach ($its as $i) {
            $t += $i['qty'];
        }
        $nobill = in_array($d['dc_type'], array('Return', 'Scrap'), true);
        $out[] = array(e($d['dc_no']), d($d['dc_date']), e($d['quote_no']), e($d['job_no']), e($d['company']), count($its), qty($t), pill($d['dc_type']), e($d['vehicle'] ? $d['vehicle'] : '—'), pill($d['status']),
            $nobill ? '—' : ($d['invoice_id'] ? pill('Billed') : pill('Unbilled')), '<a class="mini" href="dc_view.php?id=' . (int) $d['id'] . '">View items</a>');
        $hr[] = 'dc_view.php?id=' . (int) $d['id'];
    }
    echo tbl(array(array('t' => 'DC'), array('t' => 'Date'), array('t' => 'Quotation'), array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Items', 'n' => 1), array('t' => 'Total qty', 'n' => 1), array('t' => 'Type'),
        array('t' => 'Vehicle'), array('t' => 'Delivery'), array('t' => 'Billing'), array('t' => 'Action')), $out, $hr);
} elseif ($tab === 'req') {
    // what each open job card should consume (work type's material norm × quantity), and whether that material has come in
    $norms = array();
    foreach (rows('SELECT * FROM jw_work_type_materials ORDER BY id') as $m) {
        $norms[$m['work_type_id']][] = $m;
    }
    $recv = array();
    foreach ($grn as $g) {
        foreach ((isset($grn_items[$g['id']]) ? $grn_items[$g['id']] : array()) as $i) {
            $recv[$g['job_id']][] = $i;
        }
    }
    $out = array();
    foreach ($jobs as $j) {
        if ($j['status'] === 'Dispatched' || empty($norms[$j['work_type_id']])) {
            continue;
        }
        foreach ($norms[$j['work_type_id']] as $m) {
            $need = round($j['qty'] * $m['norm'], 2);
            $got = array();
            $key = mb_strtolower(strtok($m['material'], ' '));
            foreach ((isset($recv[$j['id']]) ? $recv[$j['id']] : array()) as $i) {
                if (mb_strtolower(strtok($i['material'], ' ')) === $key) {
                    $got[] = qty($i['qty']) . ' ' . $i['uom'];
                }
            }
            $out[] = array(e($j['job_no']), e($j['client']), e($j['work_name']), e($m['material']), e($m['uom']), qty($need),
                $got ? 'Issued<span class="sub">' . e(implode(', ', $got)) . ' received</span>' : 'Pending', $got ? pill('Completed') : pill('Pending'));
        }
    }
    echo tbl(array(array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Work Type'), array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Required', 'n' => 1), array('t' => 'Issue'), array('t' => 'Status')),
        $out, null, 'No open job card has a material norm.');
} elseif ($tab === 'cstock') {
    $out = array();
    foreach ($cstock as $x) {
        $out[] = array(e($x['cl']), e($x['mat']), e($x['u']), qty($x['rec']), qty($x['out']), $x['bal'] == 0 ? pill('Closed') : qty($x['bal']), e($x['grn']), e($x['jc']));
    }
    echo tbl(array(array('t' => 'Client'), array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Received', 'n' => 1), array('t' => 'Gone out', 'n' => 1), array('t' => 'On hand', 'n' => 1), array('t' => 'Inward ref'), array('t' => 'Job Card')),
        $out, null, 'No client-supplied material has been received.');
} else {
    $out = array();
    foreach ($grn as $g) {
        foreach ((isset($grn_items[$g['id']]) ? $grn_items[$g['id']] : array()) as $n => $it) {
            $f = $n === 0;
            $out[] = array($f ? e($g['grn_no']) : $grey, $f ? d($g['grn_date']) : '', $f ? e($g['job_no']) : '', $f ? e($g['company']) : '', e($it['material']), e($it['uom']), qty($it['qty']), pill($it['ownership']),
                e($g['location']), $f ? '<a class="mini" href="grn_view.php?id=' . (int) $g['id'] . '">View</a>' : '');
        }
    }
    echo tbl(array(array('t' => 'GRN'), array('t' => 'Date'), array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Qty', 'n' => 1), array('t' => 'Ownership'),
        array('t' => 'Location'), array('t' => 'Action')), $out);
}
?>
  <div class="callout"><b>Inward feeds outward.</b> Selecting a job card on a challan pulls its material still on hand, so a return is a correction of a real balance rather than a fresh typed entry. <b>One GRN, many items.</b> A delivery rarely contains one material — boards, laminate, tape and adhesive arrive together against the same job card. <b>Requirement vs issued</b> comes free once work types carry a material norm — the store sees what a job card should consume before issuing anything.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
