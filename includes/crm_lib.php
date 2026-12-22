<?php
/** Boxkart · customers: what each client has billed, how often, and whether they are slowing down */
if (!defined('APP_NAME')) {
    exit;
}

function crm_rules()
{
    return array('risk_x' => max(1, num(setting('crm_risk_x', 1.5))), 'react_x' => max(1, num(setting('crm_react_x', 2))), 'react_days' => max(1, (int) setting('crm_react_days', 90)),
        'dormant_days' => max(1, (int) setting('crm_dormant_days', 180)), 'new_days' => max(1, (int) setting('crm_new_days', 30)), 'vip_pct' => max(0, num(setting('crm_vip_pct', 10))),
        'low_margin' => num(setting('crm_low_margin', 10)), 'growth_pct' => num(setting('crm_growth_pct', 20)), 'growth_months' => max(1, (int) setting('crm_growth_months', 3)));
}

function crm_status_pill($s)
{
    $c = array('New' => 'blue', 'Active' => 'green', 'At risk' => 'amber', 'Reactivation required' => 'red', 'Dormant' => 'grey', 'No billing' => 'grey');
    return pill($s, isset($c[$s]) ? $c[$s] : 'grey');
}

/**
 * One row per client. A billing is an approved order (not cancelled), on its order date.
 * Profit is counted on box lines, from the cost in the box price list.
 */
function crm_customers()
{
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $R = crm_rules();
    $bill = array();
    foreach (rows("SELECT o.id, o.client_id, o.order_date, o.sub_total, o.total FROM orders o WHERE o.stage NOT IN ('confirm', 'cancelled') ORDER BY o.order_date") as $o) {
        $bill[$o['client_id']][] = $o;
    }
    // cost of the box lines of every billed order
    $cost = array();
    $sell = array();
    $boxes = array();
    foreach (rows("SELECT l.order_id, l.box_id, l.tier, l.w, l.h, l.d, l.qty, l.amount, l.construction FROM order_lines l JOIN orders o ON o.id = l.order_id WHERE l.box_id IS NOT NULL AND o.stage NOT IN ('confirm', 'cancelled')") as $l) {
        if (!isset($boxes[$l['box_id']])) {
            $boxes[$l['box_id']] = row('SELECT * FROM boxes WHERE id = ?', array($l['box_id']));
        }
        $p = $boxes[$l['box_id']] && $l['tier'] ? box_price($boxes[$l['box_id']], $l['tier'], $l['w'], $l['h'], $l['d'], trim(preg_replace('/,?\s*(Full top|Two top rails)$/', '', $l['construction'])), strpos($l['construction'], 'Two top rails') !== false ? 'Two top rails' : '') : null;
        if ($p) {
            $cost[$l['order_id']] = (isset($cost[$l['order_id']]) ? $cost[$l['order_id']] : 0) + $p['cost'] * $l['qty'];
            $sell[$l['order_id']] = (isset($sell[$l['order_id']]) ? $sell[$l['order_id']] : 0) + $l['amount'];
        }
    }
    $paid = pairs("SELECT o.client_id, COALESCE(SUM(CASE WHEN p.kind = 'refund' THEN -p.amount ELSE p.amount END), 0) FROM order_payments p JOIN orders o ON o.id = p.order_id WHERE p.status = 'Confirmed' AND o.stage <> 'cancelled' GROUP BY o.client_id");
    $tiers = pairs('SELECT id, name FROM trade_tiers');
    $out = array();
    $today = today();
    $cut = date('Y-m-d', strtotime('-' . $R['growth_months'] . ' months'));
    $cut2 = date('Y-m-d', strtotime('-' . ($R['growth_months'] * 2) . ' months'));
    foreach (rows('SELECT c.*, u.name AS salesperson FROM jw_clients c LEFT JOIN users u ON u.id = c.created_by ORDER BY c.company') as $c) {
        $b = isset($bill[$c['id']]) ? $bill[$c['id']] : array();
        $rev = $profit = $psell = $recent = $before = 0;
        $dates = array();
        foreach ($b as $o) {
            $rev += $o['sub_total'];
            if (isset($cost[$o['id']])) {
                $profit += $sell[$o['id']] - $cost[$o['id']];
                $psell += $sell[$o['id']];
            }
            $dates[] = $o['order_date'];
            if ($o['order_date'] >= $cut) {
                $recent += $o['sub_total'];
            } elseif ($o['order_date'] >= $cut2) {
                $before += $o['sub_total'];
            }
        }
        $n = count($b);
        $first = $n ? $dates[0] : null;
        $last = $n ? $dates[$n - 1] : null;
        $gap = $last ? days_since($last) : null;
        $avg_gap = $n > 1 ? (strtotime($last) - strtotime($first)) / 86400 / ($n - 1) : null;
        $months = $first ? max(1, (strtotime($today) - strtotime($first)) / 86400 / 30.4) : 0;
        if (!$n) {
            $status = 'No billing';
        } elseif ($gap >= $R['dormant_days']) {
            $status = 'Dormant';
        } elseif ($gap >= $R['react_days'] || ($avg_gap !== null && $avg_gap > 0 && $gap >= $avg_gap * $R['react_x'])) {
            $status = 'Reactivation required';
        } elseif ($avg_gap !== null && $avg_gap > 0 && $gap >= $avg_gap * $R['risk_x']) {
            $status = 'At risk';
        } elseif (days_since($first) <= $R['new_days']) {
            $status = 'New';
        } else {
            $status = 'Active';
        }
        $growth = $before > 0 ? ($recent - $before) / $before * 100 : null;
        $total = 0;
        foreach ($b as $o) {
            $total += $o['total'];
        }
        $out[] = array('id' => (int) $c['id'], 'client_no' => $c['client_no'], 'company' => $c['company'], 'name' => $c['name'], 'phone' => $c['phone'], 'type' => isset($tiers[$c['tier_id']]) ? $tiers[$c['tier_id']] : 'List price',
            'salesperson' => $c['salesperson'] ? $c['salesperson'] : '—', 'revenue' => $rev, 'profit' => $profit, 'margin' => $psell > 0 ? $profit / $psell * 100 : null, 'orders' => $n, 'avg_order' => $n ? $rev / $n : 0,
            'monthly' => $months ? $rev / $months : 0, 'first' => $first, 'last' => $last, 'gap' => $gap, 'avg_gap' => $avg_gap, 'outstanding' => max(0, $total - (isset($paid[$c['id']]) ? $paid[$c['id']] : 0)),
            'growth' => $growth, 'status' => $status, 'seg' => array());
    }
    // segments: VIP is the top share by revenue
    $by = $out;
    usort($by, function ($a, $b) {
        return $b['revenue'] < $a['revenue'] ? -1 : ($b['revenue'] > $a['revenue'] ? 1 : 0);
    });
    $billed = 0;
    foreach ($by as $c) {
        $billed += $c['orders'] ? 1 : 0;
    }
    $vip = array();
    for ($i = 0; $i < (int) ceil($billed * $R['vip_pct'] / 100); $i++) {
        $vip[$by[$i]['id']] = 1;
    }
    foreach ($out as $i => $c) {
        if (isset($vip[$c['id']])) {
            $out[$i]['seg'][] = 'VIP';
        }
        if ($c['margin'] !== null && $c['margin'] < $R['low_margin']) {
            $out[$i]['seg'][] = 'Low profit';
        }
        if ($c['growth'] !== null && $c['growth'] >= $R['growth_pct']) {
            $out[$i]['seg'][] = 'Growth';
        }
    }
    return $out;
}

/** A temporary password that is easy to read aloud. */
function temp_password()
{
    $a = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 10; $i++) {
        $s .= $a[random_int(0, strlen($a) - 1)];
    }
    return $s;
}

/** Make the portal login of a client. Returns array(login_id, temporary password). */
function crm_make_account($client_id)
{
    $id = next_no('clientlogin');
    $pw = temp_password();
    insert('client_accounts', array('client_id' => $client_id, 'login_id' => $id, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT)));
    return array($id, $pw);
}
