<?php
/**
 * Boxkart · cash flow, budget, machines and the approvals list (the HTML's v265 pages).
 * Cash flow and approvals keep nothing of their own: they read orders, invoices, purchasing, payroll and the rest.
 */
function fin_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT 1 FROM fin_expenses LIMIT 1');
            q('SELECT 1 FROM mc_machines LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}
function fin_heads()
{
    return array('material' => 'Materials and hardware', 'salary' => 'Salaries', 'install' => 'Installation and job work', 'transport' => 'Transport',
        'rent' => 'Rent, power and maintenance', 'marketing' => 'Marketing', 'other' => 'Other');
}
function fin_monday()
{
    return date('Y-m-d', strtotime('-' . ((int) date('N') - 1) . ' days'));
}
/** Money expected in and out, each line with the day it is expected: array('ins' => rows, 'outs' => rows); a row = d, amt, t, k, link */
function fin_cash_lines()
{
    $ins = array();
    $outs = array();
    $today = today();
    foreach (orders_list() as $o) {
        if ($o['stage'] === 'cancelled') {
            continue;
        }
        if ($o['due'] > 0.5) {
            $ins[] = array('d' => $today, 'amt' => round($o['due']), 't' => $o['order_no'] . ' · ' . $o['company'], 'k' => 'Order payment due now', 'link' => 'order_view.php?id=' . $o['id']);
        } elseif (in_array($o['stage'], array('design', 'prod', 'signoff'), true) && $o['balance'] > 0.5) {
            $d = $o['need_by'] ? $o['need_by'] : ($o['plan_end'] ? $o['plan_end'] : date('Y-m-d', strtotime('+14 days')));
            $ins[] = array('d' => $d, 'amt' => round($o['balance']), 't' => $o['order_no'] . ' · ' . $o['company'], 'k' => 'Order balance at dispatch', 'link' => 'order_view.php?id=' . $o['id']);
        }
    }
    foreach (rows("SELECT d.id, d.doc_no, d.due_date, d.total, c.company, (SELECT COALESCE(SUM(p.amount), 0) FROM com_doc_payments p WHERE p.doc_id = d.id) AS paid
                     FROM com_docs d JOIN jw_clients c ON c.id = d.client_id WHERE d.kind = 'i' AND d.status NOT IN ('draft', 'cancelled', 'paid')") as $i) {
        $bal = round($i['total'] - $i['paid']);
        if ($bal > 0) {
            $ins[] = array('d' => $i['due_date'] ? $i['due_date'] : $today, 'amt' => $bal, 't' => $i['doc_no'] . ' · ' . $i['company'], 'k' => 'Invoice due', 'link' => 'com_view.php?id=' . $i['id']);
        }
    }
    // job work: what is invoiced on a quotation and not yet received
    foreach (rows("SELECT q.id, q.quote_no, c.company, (SELECT COALESCE(SUM(i.total), 0) FROM jw_invoices i WHERE i.quotation_id = q.id) AS inv,
                          (SELECT COALESCE(SUM(r.amount), 0) FROM jw_receipts r WHERE r.quotation_id = q.id AND r.status = 'Cleared') AS got
                     FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id HAVING inv - got > 0.5") as $j) {
        $ins[] = array('d' => $today, 'amt' => round($j['inv'] - $j['got']), 't' => $j['quote_no'] . ' · ' . $j['company'], 'k' => 'Job work invoice due', 'link' => 'payments.php');
    }
    if (function_exists('pur_ready') && pur_ready()) {
        foreach (pur_bills() as $b) {
            if ($b['due'] > 0.5) {
                $outs[] = array('d' => $b['due_date'] ? $b['due_date'] : $today, 'amt' => round($b['due']), 't' => $b['bill_no'] . ' · ' . $b['sup_name'], 'k' => 'Supplier bill', 'link' => 'purchasing.php?tab=bills');
            }
        }
        foreach (rows("SELECT o.id, o.po_no, o.expected_date, s.name, (SELECT COALESCE(SUM(l.qty * l.rate * (1 + l.gst_pct / 100)), 0) FROM pur_order_lines l WHERE l.po_id = o.id) AS total
                         FROM pur_orders o JOIN pur_suppliers s ON s.id = o.supplier_id
                        WHERE o.status NOT IN ('draft', 'cancelled') AND NOT EXISTS (SELECT 1 FROM pur_bills b WHERE b.po_id = o.id)") as $p) {
            if ($p['total'] > 0.5) {
                $outs[] = array('d' => $p['expected_date'] ? $p['expected_date'] : $today, 'amt' => round($p['total']), 't' => $p['po_no'] . ' · ' . $p['name'], 'k' => 'Purchase order, not billed yet', 'link' => 'pur_po.php?id=' . $p['id']);
            }
        }
    }
    if (function_exists('hr_ready') && hr_ready()) {
        $net = (float) val("SELECT COALESCE(SUM(ctc), 0) FROM hr_employees WHERE status <> 'left'");
        if ($net > 0) {
            for ($m = 0; $m < 4; $m++) {
                $ym = date('Y-m', strtotime(date('Y-m-01') . ' +' . $m . ' month'));
                $last = date('Y-m-t', strtotime($ym . '-01'));
                $run = row('SELECT * FROM hr_payroll WHERE ym = ?', array($ym));
                if ($run && $run['paid_at']) {
                    continue;
                }
                $amt = $run ? (float) val('SELECT COALESCE(SUM(net), 0) FROM hr_payroll_rows WHERE payroll_id = ?', array($run['id'])) : $net;
                $outs[] = array('d' => $last, 'amt' => round($amt), 't' => 'Salaries ' . date('F Y', strtotime($ym . '-01')), 'k' => 'Salaries', 'link' => 'people.php?tab=pay&m=' . $ym);
            }
            // a finalised month that is not paid yet
            foreach (rows('SELECT p.id, p.ym, (SELECT COALESCE(SUM(net), 0) FROM hr_payroll_rows r WHERE r.payroll_id = p.id) AS net FROM hr_payroll p WHERE p.paid_at IS NULL AND p.ym < ?', array(date('Y-m'))) as $run) {
                $outs[] = array('d' => $today, 'amt' => round($run['net']), 't' => 'Salaries ' . date('F Y', strtotime($run['ym'] . '-01')), 'k' => 'Salaries', 'link' => 'people.php?tab=pay&m=' . $run['ym']);
            }
        }
    }
    return array('ins' => $ins, 'outs' => $outs);
}
/** What was spent in a month, by cost head */
function fin_bud_actual($ym)
{
    $A = array();
    foreach (fin_heads() as $k => $n) {
        $A[$k] = 0;
    }
    if (function_exists('pur_ready') && pur_ready()) {
        $A['material'] += (float) val("SELECT COALESCE(SUM(amount), 0) FROM pur_bills WHERE DATE_FORMAT(bill_date, '%Y-%m') = ?", array($ym));
    }
    if (function_exists('hr_ready') && hr_ready()) {
        $A['salary'] += (float) val('SELECT COALESCE(SUM(r.gross), 0) FROM hr_payroll_rows r JOIN hr_payroll p ON p.id = r.payroll_id WHERE p.ym = ?', array($ym));
    }
    foreach (pairs("SELECT head, SUM(amount) FROM fin_expenses WHERE DATE_FORMAT(exp_date, '%Y-%m') = ? GROUP BY head", array($ym)) as $h => $a) {
        $A[$h] = (isset($A[$h]) ? $A[$h] : 0) + (float) $a;
    }
    return $A;
}

// ---------- machines ----------
function mc_types()
{
    return array('Panel saw', 'Beam saw', 'Edge bander', 'CNC router', 'Boring machine', 'Hot press', 'Spray booth', 'Other');
}
function mc_states()
{
    return array('ok' => array('Working', 'green'), 'service' => array('In service', 'amber'), 'down' => array('Down', 'red'));
}
function mc_cap($m)
{
    return (float) $m['hrs'] * (int) $m['shifts'];
}
function mc_can_edit()
{
    global $USER;
    return $USER && (in_array($USER['role'], array('super_admin', 'admin'), true) || ($USER['role'] === 'prod' && !empty($USER['is_supervisor'])));
}
function mc_work_day($ymd)
{
    return function_exists('hr_ready') && hr_ready() ? hr_is_work_day($ymd) : date('w', strtotime($ymd)) !== '0';
}
/** Orders and job cards a machine can be booked for */
function mc_work()
{
    $st = order_stages();
    $out = array();
    foreach (rows("SELECT o.order_no, o.stage, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.stage IN ('pay', 'design', 'prod') ORDER BY o.id DESC LIMIT 200") as $o) {
        $out[$o['order_no']] = $o['order_no'] . ' · ' . $o['company'] . ' · ' . $st[$o['stage']][0];
    }
    foreach (jw_jobs() as $j) {
        if ($j['status'] !== 'Dispatched') {
            $out[$j['job_no']] = $j['job_no'] . ' · ' . $j['client'] . ' · job work';
        }
    }
    $out['Maintenance'] = 'Maintenance or trial';
    return $out;
}

// ---------- approvals: everything that waits for this login's decision, oldest first ----------
function ap_kinds()
{
    return array(
        'order' => array('Approve the order', 'Admin', 1), 'cancel' => array('Client asks to cancel', 'Admin', 1),
        'pay' => array('Check a payment with the bank', 'Accounts', 1), 'refund' => array('Refund to pay', 'Accounts', 3),
        'dcheck' => array('Design check before production', 'Production design', 1), 'sign' => array('Supervisor sign-off', 'Production supervisor', 1),
        'login' => array('Login request', 'Admin', 1), 'partner' => array('Partner registration', 'Admin', 2), 'fixio' => array('Fixio partner registration', 'Admin', 2),
        'cost' => array('Material rate to approve', 'Super admin', 2), 'leave' => array('Leave request', 'HR & Admin', 2),
    );
}
function ap_items()
{
    global $USER;
    $out = array();
    $add = function ($k, $title, $sub, $at, $link) use (&$out) {
        $out[] = array('k' => $k, 'title' => $title, 'sub' => $sub, 'at' => $at ? substr($at, 0, 19) : date('Y-m-d H:i:s'), 'link' => $link);
    };
    if (can_open('orders.php') || can_open('design_check.php') || can_open('prod_signoff.php')) {
        $office = is_office();
        $pay = order_can('pay');
        foreach (rows("SELECT o.id, o.order_no, o.title, o.stage, o.created_at, o.approved_at, o.ready_at, o.cancelled_at, o.cancel_req_at, o.design_query, c.company,
                              (SELECT COALESCE(SUM(CASE WHEN p.kind = 'refund' THEN -p.amount ELSE p.amount END), 0) FROM order_payments p WHERE p.order_id = o.id AND p.status = 'Confirmed') AS paid
                         FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE (o.stage IN ('confirm', 'design', 'signoff') OR o.cancel_req_at IS NOT NULL OR o.stage = 'cancelled') ORDER BY o.id") as $o) {
            $lk = 'order_view.php?id=' . $o['id'];
            if ($office && $o['stage'] === 'confirm') {
                $add('order', 'Approve order ' . $o['order_no'], $o['company'] . ($o['title'] !== '' ? ' · ' . $o['title'] : ''), $o['created_at'], $lk);
            }
            if ($office && $o['cancel_req_at'] && $o['stage'] !== 'cancelled') {
                $add('cancel', 'Cancel request · ' . $o['order_no'], $o['company'], $o['cancel_req_at'], $lk);
            }
            if ($pay && $o['stage'] === 'cancelled' && $o['paid'] > 0.5) {
                $add('refund', 'Pay the refund for ' . $o['order_no'], $o['company'] . ' · ' . money($o['paid']) . ' received', $o['cancelled_at'], $lk);
            }
            if ($o['stage'] === 'design' && $o['design_query'] === '' && can_open('design_check.php')) {
                $add('dcheck', 'Design check · ' . $o['order_no'], $o['company'], $o['approved_at'] ? $o['approved_at'] : $o['created_at'], 'design_check.php?id=' . $o['id']);
            }
            if ($o['stage'] === 'signoff' && can_open('prod_signoff.php') && order_can('signoff')) {
                $add('sign', 'Sign off ' . $o['order_no'] . ' before dispatch', $o['company'], $o['ready_at'] ? $o['ready_at'] : $o['created_at'], 'prod_signoff.php');
            }
        }
        if ($pay) {
            foreach (rows("SELECT p.amount, p.mode, p.ref_no, p.created_at, c.company FROM order_payments p JOIN orders o ON o.id = p.order_id JOIN jw_clients c ON c.id = o.client_id WHERE p.status = 'To check' AND p.kind = 'receipt' ORDER BY p.id") as $p) {
                $add('pay', 'Check ' . money($p['amount']) . ' with the bank', trim($p['company'] . ' · ' . ($p['ref_no'] !== '' ? $p['ref_no'] : $p['mode'])), $p['created_at'], 'order_payments.php');
            }
        }
    }
    if (can_open('login_requests.php')) {
        foreach (rows("SELECT * FROM login_requests WHERE status = 'Received' ORDER BY id") as $a) {
            $add('login', 'Login request · ' . ($a['firm'] !== '' ? $a['firm'] : $a['contact']), implode(' · ', array_filter(array($a['contact'], $a['city'], $a['lead_id'] ? 'from a lead' : ''))), $a['created_at'], 'login_requests.php');
        }
    }
    if (can_open('partner_desk.php')) {
        foreach (rows("SELECT partner_no, name, city, created_at FROM partners WHERE status = 'pending' ORDER BY id") as $p) {
            $add('partner', 'Partner registration · ' . $p['name'], implode(' · ', array_filter(array($p['partner_no'], $p['city']))), $p['created_at'], 'partner_desk.php');
        }
    }
    if (can_open('fx_partners.php')) {
        foreach (rows("SELECT firm, contact, city, created_at FROM fx_partners WHERE status = 'To check' ORDER BY id") as $p) {
            $add('fixio', 'Fixio registration · ' . ($p['firm'] !== '' ? $p['firm'] : $p['contact']), implode(' · ', array_filter(array($p['contact'], $p['city']))), $p['created_at'], 'fx_partners.php');
        }
    }
    if ($USER['role'] === 'super_admin' && function_exists('mat_asks_ready') && mat_asks_ready()) {
        foreach (rows("SELECT a.*, m.name FROM mat_rate_asks a JOIN mat_master m ON m.id = a.material_id WHERE a.status = 'pending' ORDER BY a.id") as $a) {
            $add('cost', 'Material rate · ' . $a['name'], 'from ' . money($a['old_rate']) . ' to ' . money($a['new_rate']) . ' · ' . $a['party'] . ' · by ' . $a['asked_by'], $a['asked_at'], 'mat_master.php');
        }
    }
    if (function_exists('hr_ready') && hr_ready() && hr_is_mgr()) {
        $T = hr_leave_types();
        foreach (rows("SELECT l.*, e.name FROM hr_leaves l JOIN hr_employees e ON e.id = l.emp_id WHERE l.status = 'pending' ORDER BY l.id") as $l) {
            $add('leave', 'Leave · ' . $l['name'], $T[$l['ltype']][0] . ' · ' . d($l['from_date']) . ($l['to_date'] !== $l['from_date'] ? ' to ' . d($l['to_date']) : '') . ' · ' . qty($l['days']) . ' day' . ($l['days'] == 1 ? '' : 's'), $l['created_at'], 'people.php?tab=leave');
        }
    }
    usort($out, function ($a, $b) {
        return strcmp($a['at'], $b['at']);
    });
    return $out;
}
function ap_age($at)
{
    $h = max(0, (time() - strtotime($at)) / 3600);
    return $h < 1 ? 'under an hour' : ($h < 24 ? floor($h) . ' h' : floor($h / 24) . ' day' . (floor($h / 24) == 1 ? '' : 's'));
}
