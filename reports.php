<?php
/**
 * Boxkart · Job Work · Reports
 * Tabs: Stage-wise production, Work type performance, Lead funnel, Quotation register, Material movement
 * Every report reads the saved records; the filters and Export work on the tab that is open.
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'stage');
$f_wt = (int) get('wt');
$f_client = (int) get('client');
$f_stage = get('stage');
$f_from = date_or_null(get('from'));
$f_to = date_or_null(get('to'));
if (!$f_from) {
    $f_from = date('Y-m-01');
}
if (!$f_to) {
    $f_to = today();
}
$works = pairs('SELECT id, name FROM jw_work_types ORDER BY code');
$clients = pairs('SELECT id, company FROM jw_clients ORDER BY company');
$stage_names = pairs('SELECT name, name FROM jw_stages ORDER BY sort_order');

$cols = array();
$data = array();   // plain values, for the export
$html = array();   // the same rows, formatted for the screen

if ($tab === 'wt') {
    $jobs = jw_jobs($f_client ? 'AND j.client_id = ?' : '', $f_client ? array($f_client) : array());
    $cols = array(array('t' => 'Code'), array('t' => 'Work Type'), array('t' => 'Job cards', 'n' => 1), array('t' => 'Qty in production', 'n' => 1), array('t' => 'Std TAT'), array('t' => 'Avg. progress'));
    foreach (rows('SELECT * FROM jw_work_types WHERE is_active = 1 ORDER BY code') as $w) {
        if ($f_wt && $f_wt !== (int) $w['id']) {
            continue;
        }
        $n = 0;
        $q = 0;
        $p = 0;
        foreach ($jobs as $j) {
            if ((int) $j['work_type_id'] === (int) $w['id'] && $j['start_date'] >= $f_from && $j['start_date'] <= $f_to) {
                $n++;
                $q += $j['qty'];
                $p += $j['progress'];
            }
        }
        $avg = $n ? (int) round($p / $n) : 0;
        $data[] = array($w['code'], $w['name'], $n, qty($q) . ' ' . $w['uom'], $w['tat_days'] . ' d', $n ? $avg . '%' : '');
        $html[] = array(e($w['code']), e($w['name']), $n, qty($q) . ' ' . e($w['uom']), (int) $w['tat_days'] . ' d', $n ? bar($avg) : '—');
    }
} elseif ($tab === 'funnel') {
    $leads = jw_leads('AND DATE(l.created_at) BETWEEN ? AND ?' . ($f_wt ? ' AND l.work_type_id = ' . $f_wt : ''), array($f_from, $f_to));
    $tot = count($leads);
    $cols = array(array('t' => 'Stage'), array('t' => 'Leads', 'n' => 1), array('t' => 'Value', 'n' => 1), array('t' => 'Share'), array('t' => 'Avg. days in stage', 'n' => 1));
    foreach (jw_lead_stages() as $s) {
        $n = 0;
        $v = 0;
        $dsum = 0;
        foreach ($leads as $l) {
            if ($l['stage'] === $s['name']) {
                $n++;
                $v += $l['val'];
                $dsum += $l['days'];
            }
        }
        $share = $tot ? (int) round($n / $tot * 100) : 0;
        $data[] = array($s['name'], $n, (float) $v, $share . '%', $n ? (int) round($dsum / $n) : 0);
        $html[] = array(pill($s['name']), $n, money($v), bar($share), $n ? (int) round($dsum / $n) : 0);
    }
} elseif ($tab === 'register') {
    $w = 'q.quote_date BETWEEN ? AND ?';
    $p = array($f_from, $f_to);
    if ($f_client) {
        $w .= ' AND q.client_id = ?';
        $p[] = $f_client;
    }
    if ($f_wt) {
        $w .= ' AND EXISTS (SELECT 1 FROM jw_quotation_items i WHERE i.quotation_id = q.id AND i.work_type_id = ?)';
        $p[] = $f_wt;
    }
    $cols = array(array('t' => 'Quotation'), array('t' => 'Client'), array('t' => 'Date'), array('t' => 'Source'), array('t' => 'Amount', 'n' => 1), array('t' => 'GST', 'n' => 1), array('t' => 'Total', 'n' => 1), array('t' => 'Approval'), array('t' => 'Stage'));
    $sum = 0;
    foreach (rows("SELECT q.*, c.company FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id WHERE $w ORDER BY q.quote_date DESC, q.id DESC", $p) as $q) {
        $g = jw_gst($q['amount'], $q['gst_pct']);
        $sum += $q['amount'];
        $data[] = array($q['quote_no'], $q['company'], $q['quote_date'], $q['source'], (float) $q['amount'], (float) $g['gst'], (float) $g['total'], $q['approval'], $q['stage']);
        $html[] = array(e($q['quote_no']), e($q['company']), d($q['quote_date']), jw_src_pill($q['source']), money($q['amount']), money($g['gst']), money($g['total']), pill($q['approval']), e($q['stage']));
    }
    $foot = count($html) . ' quotation' . (count($html) === 1 ? '' : 's') . ' · ' . money($sum) . ' before GST';
} elseif ($tab === 'movement') {
    $cw = $f_client ? ' AND g.client_id = ' . $f_client : '';
    $cols = array(array('t' => 'Ref'), array('t' => 'Type'), array('t' => 'Date'), array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Item'), array('t' => 'Qty', 'n' => 1), array('t' => 'UOM'), array('t' => 'Kind'));
    $mv = rows("SELECT g.grn_no AS ref, 'Inward' AS typ, g.grn_date AS dt, j.job_no, c.company, i.material AS item, i.qty, i.uom, i.ownership AS kind
                  FROM jw_grn g JOIN jw_grn_items i ON i.grn_id = g.id JOIN jw_jobs j ON j.id = g.job_id JOIN jw_clients c ON c.id = g.client_id
                 WHERE g.grn_date BETWEEN ? AND ? $cw
                UNION ALL
                SELECT g.dc_no, 'Outward', g.dc_date, j.job_no, c.company, i.item, i.qty, i.uom, i.item_type
                  FROM jw_dc g JOIN jw_dc_items i ON i.dc_id = g.id JOIN jw_jobs j ON j.id = g.job_id JOIN jw_clients c ON c.id = g.client_id
                 WHERE g.dc_date BETWEEN ? AND ? $cw
                 ORDER BY dt DESC, ref DESC", array($f_from, $f_to, $f_from, $f_to));
    foreach ($mv as $m) {
        $data[] = array($m['ref'], $m['typ'], $m['dt'], $m['job_no'], $m['company'], $m['item'], (float) $m['qty'], $m['uom'], $m['kind']);
        $html[] = array(e($m['ref']), pill($m['typ'], $m['typ'] === 'Inward' ? 'green' : 'amber'), d($m['dt']), e($m['job_no']), e($m['company']), e($m['item']), qty($m['qty']), e($m['uom']), pill($m['kind']));
    }
} else {
    $tab = 'stage';
    $w = 'AND j.start_date BETWEEN ? AND ?';
    $p = array($f_from, $f_to);
    if ($f_client) {
        $w .= ' AND j.client_id = ?';
        $p[] = $f_client;
    }
    if ($f_wt) {
        $w .= ' AND j.work_type_id = ?';
        $p[] = $f_wt;
    }
    $cols = array(array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Work Type'), array('t' => 'Stage'), array('t' => 'Planned', 'n' => 1), array('t' => 'Completed', 'n' => 1), array('t' => 'Pending', 'n' => 1),
        array('t' => 'Rejected', 'n' => 1), array('t' => 'Operator'), array('t' => 'Completed on'), array('t' => 'Status'));
    foreach (jw_jobs($w, $p) as $j) {
        foreach ($j['stages'] as $s) {
            if ($f_stage !== '' && $s['stage_name'] !== $f_stage) {
                continue;
            }
            $data[] = array($j['job_no'], $j['client'], $j['work_name'], $s['stage_name'], (float) $s['planned_qty'], (float) $s['done_qty'], (float) ($s['planned_qty'] - $s['done_qty']), (float) $s['rejected_qty'], $s['operator'], $s['completed_on'], $s['status']);
            $html[] = array(e($j['job_no']), e($j['client']), e($j['work_name']), e($s['stage_name']), qty($s['planned_qty']), qty($s['done_qty']), qty($s['planned_qty'] - $s['done_qty']), qty($s['rejected_qty']),
                e($s['operator'] ? $s['operator'] : '—'), d($s['completed_on']), pill($s['status']));
        }
    }
}

if (get('export')) {
    $head = array();
    foreach ($cols as $c) {
        $head[] = $c['t'];
    }
    log_activity('Report exported', $tab, count($data) . ' rows');
    csv_download('report-' . $tab . '-' . date('Ymd') . '.csv', $head, $data);
}
$qs = '&wt=' . $f_wt . '&client=' . $f_client . '&stage=' . rawurlencode($f_stage) . '&from=' . $f_from . '&to=' . $f_to;
$date_label = array('stage' => 'Job card start date', 'wt' => 'Job card start date', 'funnel' => 'Lead created', 'register' => 'Quotation date', 'movement' => 'Movement date');

$page = array('title' => 'Reports', 'crumb' => 'Job Work Management', 'active' => 'report');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Reports', 'Every report reads from the same stage data — nothing is typed twice.',
      search_box() . '<a class="btn ghost" href="reports.php?tab=' . e($tab) . e($qs) . '&export=1">Export</a>') ?>
  <form class="filters" method="get" action="reports.php">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <?= f_select('wt', 'Work type', $works, $f_wt, array('assoc' => 1, 'blank' => 'All')) ?>
    <?= f_select('client', 'Client', $clients, $f_client, array('assoc' => 1, 'blank' => 'All')) ?>
    <?= f_input('from', $date_label[$tab] . ' from', $f_from, array('type' => 'date')) ?>
    <?= f_input('to', 'to', $f_to, array('type' => 'date')) ?>
    <?= f_select('stage', 'Stage', $stage_names, $f_stage, array('assoc' => 1, 'blank' => 'All')) ?>
    <div class="f"><button class="btn" type="submit">Generate</button></div>
  </form>
  <?= tabs('reports.php', array('stage' => 'Stage-wise production', 'wt' => 'Work type performance', 'funnel' => 'Lead funnel', 'register' => 'Quotation register', 'movement' => 'Material movement'), $tab, $qs) ?>
  <?= tbl($cols, $html, null, 'Nothing in this period. Change the dates or the filters.') ?>
<?php if (!empty($foot)): ?><p class="note" style="margin-top:10px"><?= e($foot) ?></p><?php endif; ?>
  <div class="callout"><b>Nothing here is entered manually.</b> Stage updates feed production reports, quotations feed the register, GRN and DC feed material movement.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
