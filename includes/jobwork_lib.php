<?php
/**
 * Boxkart · Job Work rules in one place.
 * Nothing here is typed by hand on the screens: days in stage, SLA, balances, ageing, job progress
 * and stock are all worked out from the saved records.
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
// ---- the four ways a quotation gets built ------------------------------------
function jw_quote_sources()
{
    return array(
        'Current pattern' => array('ico' => '▤', 'col' => '#5CA92F', 'who' => 'Sales / estimation',
            'how' => 'Work type × quantity × rate, priced straight off the rate card.',
            'use' => 'Repeat job work where the work types and rates are already agreed.',
            'out' => 'Line items ready to approve.'),
        'Cutlist Pro' => array('ico' => '◫', 'col' => '#3D7FE8', 'who' => 'Estimation',
            'how' => 'Panel sizes in mm. Area, sheet count and wastage are calculated, then priced per sft.',
            'use' => 'Panel and board work where the client sends sizes, not work types.',
            'out' => 'Cutlist saved with the quotation and handed to the saw.'),
        'Box order' => array('ico' => '▣', 'col' => '#E8A33D', 'who' => 'Dealer / client, or sales on their behalf',
            'how' => 'Standard boxes picked from the catalogue with a finish and quantity.',
            'use' => 'Ready cabinet ordering — no drawings, no measurement visit.',
            'out' => 'Box list priced at catalogue rates.'),
        'Design upload' => array('ico' => '◧', 'col' => '#8B5CF6', 'who' => 'Client uploads, estimator prices',
            'how' => 'Drawing or design file uploaded with a scope note. Estimator converts it into line items.',
            'use' => 'New client sends a design and asks for a price.',
            'out' => 'Quotation parked as awaiting estimation until priced.'),
    );
}

function jw_src_pill($k)
{
    $all = jw_quote_sources();
    $t = isset($all[$k]) ? $all[$k] : $all['Current pattern'];
    return '<span class="srcpill" style="color:' . $t['col'] . ';border-color:' . $t['col'] . '55;background:' . $t['col'] . '12">' . $t['ico'] . ' ' . e($k) . '</span>';
}

/** mm × mm × qty -> square feet, 2 decimals */
function jw_mm2sft($l, $w, $q)
{
    return round(($l * $w * $q) / 92903 * 100) / 100;
}

// ---- leads ---------------------------------------------------------------------
/** Lead stages in order, keyed by id. */
function jw_lead_stages()
{
    static $st = null;
    if ($st === null) {
        $st = array();
        foreach (rows('SELECT * FROM jw_lead_stages ORDER BY seq') as $r) {
            $st[$r['id']] = $r;
        }
    }
    return $st;
}

function jw_lead_stage_by_name($name)
{
    foreach (jw_lead_stages() as $s) {
        if (strcasecmp($s['name'], $name) === 0) {
            return $s;
        }
    }
    return null;
}

function jw_lead_closed($stageName)
{
    return $stageName === 'Won' || $stageName === 'Lost';
}

/** The stage a lead moves to next: one step at a time, ending at Won. Null when the lead is closed. */
function jw_next_lead_stage($stageName)
{
    if (jw_lead_closed($stageName)) {
        return null;
    }
    $cur = jw_lead_stage_by_name($stageName);
    foreach (jw_lead_stages() as $s) {
        if ($s['seq'] == $cur['seq'] + 1 && $s['name'] !== 'Lost') {
            return $s;
        }
    }
    return null;
}

/** Leads with everything the list shows. $where starts with AND. */
function jw_leads($where = '', $params = array())
{
    $sql = "SELECT l.*, s.name AS stage, s.seq, s.sla_days, src.name AS source, wt.name AS work, p.name AS owner,
                   DATEDIFF(CURDATE(), l.stage_since) AS days,
                   COALESCE(NULLIF(l.est_value, 0),
                            (SELECT SUM(qq.amount) FROM jw_quotations qq JOIN jw_clients cc ON cc.id = qq.client_id
                              WHERE cc.company = l.company OR cc.id = l.client_id), 0) AS val
              FROM jw_leads l
              JOIN jw_lead_stages s ON s.id = l.stage_id
              LEFT JOIN jw_lead_sources src ON src.id = l.source_id
              LEFT JOIN jw_work_types wt ON wt.id = l.work_type_id
              LEFT JOIN jw_people p ON p.id = l.owner_id
             WHERE 1 = 1 $where
             ORDER BY l.id DESC";
    $out = array();
    foreach (rows($sql, $params) as $l) {
        $l['days'] = max(0, (int) $l['days']);
        $closed = jw_lead_closed($l['stage']);
        $l['closed'] = $closed;
        $l['breach'] = !$closed && $l['sla_days'] !== null && $l['days'] > (int) $l['sla_days'];
        $l['due'] = !$closed && (!$l['next_followup'] || $l['next_followup'] <= today());
        $out[] = $l;
    }
    return $out;
}

function jw_lead_log($lead_id, $note, $date = null)
{
    insert('jw_lead_logs', array(
        'lead_id'  => $lead_id,
        'log_date' => $date ? $date : today(),
        'note'     => mb_substr($note, 0, 490),
        'user_id'  => isset($_SESSION['uid']) ? $_SESSION['uid'] : null,
    ));
}

// ---- clients, balances, ageing ---------------------------------------------------
function jw_age_bucket($days)
{
    if ($days <= 30) {
        return '0-30 days';
    }
    if ($days <= 60) {
        return '31-60 days';
    }
    if ($days <= 90) {
        return '61-90 days';
    }
    return '90+ days';
}

/**
 * Clients with quoted, received, balance, available credit and the age of the oldest unpaid quotation.
 * A receipt posts against a quotation, so the balance and the ageing stay right per job.
 */
function jw_clients($where = '', $params = array())
{
    $sql = "SELECT c.*,
                   (SELECT COALESCE(SUM(q.amount), 0) FROM jw_quotations q WHERE q.client_id = c.id) AS quoted,
                   (SELECT COALESCE(SUM(r.amount), 0) FROM jw_receipts r WHERE r.client_id = c.id AND r.status = 'Cleared') AS received
              FROM jw_clients c WHERE 1 = 1 $where ORDER BY c.id DESC";
    $clients = rows($sql, $params);
    if (!$clients) {
        return array();
    }
    // oldest quotation that still has money due, per client
    $oldest = array();
    $qs = rows("SELECT q.client_id, q.quote_date,
                       q.amount - (SELECT COALESCE(SUM(r.amount), 0) FROM jw_receipts r WHERE r.quotation_id = q.id AND r.status = 'Cleared') AS bal
                  FROM jw_quotations q WHERE q.amount > 0 ORDER BY q.quote_date");
    foreach ($qs as $x) {
        if ($x['bal'] > 0.004 && !isset($oldest[$x['client_id']])) {
            $oldest[$x['client_id']] = $x['quote_date'];
        }
    }
    foreach ($clients as &$c) {
        $c['balance'] = $c['quoted'] - $c['received'];
        $c['available'] = $c['credit_limit'] - $c['balance'];
        $c['over_limit'] = $c['balance'] > $c['credit_limit'];
        if ($c['balance'] > 0.004 && isset($oldest[$c['id']])) {
            $c['age_days'] = days_since($oldest[$c['id']]);
            $c['age'] = jw_age_bucket($c['age_days']);
        } else {
            $c['age_days'] = 0;
            $c['age'] = 'Clear';
        }
    }
    unset($c);
    return $clients;
}

function jw_client($id)
{
    $r = jw_clients('AND c.id = ?', array((int) $id));
    return $r ? $r[0] : null;
}

/** What is still due on one quotation (before GST, as quoted). */
function jw_quote_balance($quotation_id)
{
    return (float) val("SELECT q.amount - (SELECT COALESCE(SUM(r.amount), 0) FROM jw_receipts r WHERE r.quotation_id = q.id AND r.status = 'Cleared')
                          FROM jw_quotations q WHERE q.id = ?", array((int) $quotation_id));
}

// ---- job cards -------------------------------------------------------------------
function jw_stage_status($planned, $done)
{
    if ($done >= $planned && $planned > 0) {
        return 'Completed';
    }
    return $done > 0 ? 'In progress' : 'Not started';
}

/**
 * Job cards with their stages, progress, current stage and status.
 *   On hold     a hold reason is set
 *   Dispatched  every stage is complete
 *   Delayed     the target date has passed
 *   Ready       only Dispatch is left
 *   In progress otherwise
 */
function jw_jobs($where = '', $params = array())
{
    $jobs = rows("SELECT j.*, c.company AS client, q.quote_no, wt.code AS wt_code, wt.tat_days
                    FROM jw_jobs j
                    JOIN jw_clients c ON c.id = j.client_id
                    JOIN jw_quotations q ON q.id = j.quotation_id
                    LEFT JOIN jw_work_types wt ON wt.id = j.work_type_id
                   WHERE 1 = 1 $where ORDER BY j.id DESC", $params);
    if (!$jobs) {
        return array();
    }
    $ids = array();
    foreach ($jobs as $j) {
        $ids[] = (int) $j['id'];
    }
    $by = array();
    foreach (rows('SELECT * FROM jw_job_stages WHERE job_id IN (' . implode(',', $ids) . ') ORDER BY job_id, sort_order') as $s) {
        $s['status'] = jw_stage_status($s['planned_qty'], $s['done_qty']);
        $by[$s['job_id']][] = $s;
    }
    foreach ($jobs as &$j) {
        $sg = isset($by[$j['id']]) ? $by[$j['id']] : array();
        $j['stages'] = $sg;
        $p = 0;
        $dn = 0;
        $cur = null;
        foreach ($sg as $s) {
            $p += $s['planned_qty'];
            $dn += $s['done_qty'];
            if ($cur === null && $s['done_qty'] < $s['planned_qty']) {
                $cur = $s;
            }
        }
        $j['progress'] = $p > 0 ? (int) round($dn / $p * 100) : 0;
        $j['cur'] = $cur;
        $j['cur_stage'] = $cur ? $cur['stage_name'] : 'Dispatched';
        if ($j['hold_reason']) {
            $j['status'] = 'On hold';
        } elseif (!$cur) {
            $j['status'] = 'Dispatched';
        } elseif ($j['target_date'] && $j['target_date'] < today()) {
            $j['status'] = 'Delayed';
        } elseif ($cur['stage_name'] === 'Dispatch') {
            $j['status'] = 'Ready';
        } else {
            $j['status'] = 'In progress';
        }
    }
    unset($j);
    return $jobs;
}

function jw_job($id)
{
    $r = jw_jobs('AND j.id = ?', array((int) $id));
    return $r ? $r[0] : null;
}

// ---- material ----------------------------------------------------------------------
/** Material received against one job card, less what has already gone out on its challans. */
function jw_job_stock($job_id)
{
    $m = array();
    foreach (rows('SELECT g.grn_no, i.material, i.uom, i.qty, i.ownership FROM jw_grn g JOIN jw_grn_items i ON i.grn_id = g.id WHERE g.job_id = ? ORDER BY g.id, i.id', array((int) $job_id)) as $i) {
        $k = $i['material'];
        if (!isset($m[$k])) {
            $m[$k] = array('mat' => $k, 'u' => $i['uom'], 'rec' => 0, 'out' => 0, 'own' => $i['ownership'], 'grn' => $i['grn_no']);
        }
        $m[$k]['rec'] += $i['qty'];
    }
    foreach (rows('SELECT i.item, i.qty FROM jw_dc d JOIN jw_dc_items i ON i.dc_id = d.id WHERE d.job_id = ?', array((int) $job_id)) as $i) {
        if (isset($m[$i['item']])) {
            $m[$i['item']]['out'] += $i['qty'];
        }
    }
    foreach ($m as &$x) {
        $x['bal'] = $x['rec'] - $x['out'];
    }
    unset($x);
    return array_values($m);
}

/** Client-supplied material: what each client sent in, less what has gone back out. */
function jw_client_stock()
{
    $m = array();
    foreach (rows("SELECT g.client_id, c.company, g.grn_no, j.job_no, i.material, i.uom, i.qty
                     FROM jw_grn g JOIN jw_grn_items i ON i.grn_id = g.id JOIN jw_clients c ON c.id = g.client_id JOIN jw_jobs j ON j.id = g.job_id
                    WHERE i.ownership = 'Client-supplied' ORDER BY g.id, i.id") as $i) {
        $k = $i['client_id'] . '|' . $i['material'];
        if (!isset($m[$k])) {
            $m[$k] = array('cl' => $i['company'], 'mat' => $i['material'], 'u' => $i['uom'], 'rec' => 0, 'out' => 0, 'grn' => $i['grn_no'], 'jc' => $i['job_no']);
        }
        $m[$k]['rec'] += $i['qty'];
    }
    foreach (rows('SELECT d.client_id, i.item, i.qty FROM jw_dc d JOIN jw_dc_items i ON i.dc_id = d.id') as $i) {
        $k = $i['client_id'] . '|' . $i['item'];
        if (isset($m[$k])) {
            $m[$k]['out'] += $i['qty'];
        }
    }
    foreach ($m as &$x) {
        $x['bal'] = $x['rec'] - $x['out'];
    }
    unset($x);
    return array_values($m);
}

/** GST and total of an amount. */
function jw_gst($amount, $pct = null)
{
    if ($pct === null) {
        $pct = (float) setting('gst_pct', 18);
    }
    $g = round($amount * $pct / 100);
    return array('gst' => $g, 'total' => $amount + $g, 'pct' => $pct);
}

/* ================= Lead desk (HTML v219 · Lead Management) ================= */

/** Score a lead from 0 to 100, with the parts that made it. */
function lead_score($l)
{
    $v = (float) $l['val'];
    $p = array();
    $p['Deal value'] = $v >= 500000 ? 30 : ($v >= 200000 ? 22 : ($v >= 75000 ? 14 : ($v > 0 ? 8 : 0)));
    $p['Stage'] = min(30, (int) round($l['win_pct'] * 0.375));
    $src = strtolower((string) $l['source']);
    $p['Source'] = $src === '' ? 4 : (preg_match('/referral|repeat|architect/', $src) ? 15 : (preg_match('/walk|dealer|exhibition/', $src) ? 10 : 6));
    $p['Next step'] = !$l['next_followup'] ? 0 : ($l['next_followup'] < today() ? 5 : 15);
    $p['Recent contact'] = $l['idle'] <= 3 ? 10 : ($l['idle'] <= 7 ? 6 : ($l['idle'] <= 14 ? 3 : 0));
    return array(array_sum($p), $p);
}

function lead_band($score)
{
    return $score >= 70 ? array('Hot', 'red') : ($score >= 45 ? array('Warm', 'amber') : array('Cold', 'grey'));
}

/** Every lead with its score, idle days and the flags the lead desk sorts on. */
function lead_desk_rows()
{
    $st = jw_lead_stages();
    $last = pairs('SELECT lead_id, MAX(log_date) FROM jw_lead_logs GROUP BY lead_id');
    $idle_limit = max(1, (int) setting('lead_idle_days', 14));
    $out = array();
    foreach (jw_leads() as $l) {
        $l['win_pct'] = isset($st[$l['stage_id']]['win_pct']) ? (int) $st[$l['stage_id']]['win_pct'] : 0;
        $touch = isset($last[$l['id']]) ? $last[$l['id']] : substr($l['created_at'], 0, 10);
        $l['idle'] = max(0, days_since($touch));
        $l['workable'] = !$l['closed'] && !$l['on_hold'];
        $l['no_next'] = $l['workable'] && !$l['next_followup'];
        $l['overdue'] = $l['workable'] && $l['next_followup'] && $l['next_followup'] < today();
        $l['today'] = $l['workable'] && $l['next_followup'] === today();
        $l['stuck'] = $l['workable'] && $l['idle'] > $idle_limit;
        $s = lead_score($l);
        $l['score'] = $l['closed'] ? ($l['stage'] === 'Won' ? 100 : 0) : $s[0];
        $l['parts'] = $s[1];
        $out[] = $l;
    }
    return $out;
}

/** The next sales owner in turn. Returns the jw_people id, or null when there is no active owner. */
function lead_next_owner($skip = 0)
{
    $ids = array_column(rows("SELECT id FROM jw_people WHERE role = 'owner' AND is_active = 1 ORDER BY id"), 'id');
    if (!$ids) {
        return null;
    }
    $last = (int) setting('lead_rr_last', 0);
    $n = count($ids);
    $at = array_search($last, $ids);
    $at = $at === false ? -1 : $at;
    for ($i = 1; $i <= $n; $i++) {
        $id = (int) $ids[($at + $i) % $n];
        if ($id !== (int) $skip || $n === 1) {
            save_setting('lead_rr_last', $id);
            return $id;
        }
    }
    return null;
}

/** What Boxkart itself recorded in a month ('YYYY-MM'): leads, orders, money and production. */
function sales_live($ym)
{
    $a = $ym . '-01';
    $b = date('Y-m-d', strtotime($a . ' +1 month'));
    $p = array($a, $b);
    $won = (int) val("SELECT COUNT(*) FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE s.name = 'Won' AND l.stage_since >= ? AND l.stage_since < ?", $p);
    $lost = (int) val("SELECT COUNT(*) FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE s.name = 'Lost' AND l.stage_since >= ? AND l.stage_since < ?", $p);
    return array(
        'leads' => (int) val('SELECT COUNT(*) FROM jw_leads WHERE created_at >= ? AND created_at < ?', $p), 'won' => $won, 'lost' => $lost,
        'requests' => (int) val('SELECT COUNT(*) FROM login_requests WHERE created_at >= ? AND created_at < ?', $p),
        'orders_in' => (int) val("SELECT COUNT(*) FROM orders WHERE stage <> 'cancelled' AND order_date >= ? AND order_date < ?", $p),
        'booked_n' => (int) val("SELECT COUNT(*) FROM orders WHERE stage <> 'cancelled' AND approved_at >= ? AND approved_at < ?", $p),
        'booked' => (float) val("SELECT COALESCE(SUM(total), 0) FROM orders WHERE stage <> 'cancelled' AND approved_at >= ? AND approved_at < ?", $p),
        'received' => (float) val("SELECT COALESCE(SUM(amount), 0) FROM order_payments WHERE status = 'Confirmed' AND pay_date >= ? AND pay_date < ?", $p),
        'jw_quotes' => (float) val('SELECT COALESCE(SUM(amount), 0) FROM jw_quotations WHERE quote_date >= ? AND quote_date < ?', $p),
        'to_prod' => (int) val('SELECT COUNT(*) FROM orders WHERE prod_at >= ? AND prod_at < ?', $p),
        'ready' => (int) val('SELECT COUNT(*) FROM orders WHERE ready_at >= ? AND ready_at < ?', $p),
        'dispatched' => (int) val('SELECT COUNT(*) FROM orders WHERE dispatched_at >= ? AND dispatched_at < ?', $p),
        'delivered' => (int) val('SELECT COUNT(*) FROM orders WHERE delivered_at >= ? AND delivered_at < ?', $p),
        'packed' => (int) val('SELECT COUNT(*) FROM order_pieces WHERE station = 6 AND updated_at >= ? AND updated_at < ?', $p),
    );
}
