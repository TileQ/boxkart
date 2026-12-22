<?php
/** Boxkart · alerts: what needs someone today, worked out from the data each time the page opens */
if (!defined('APP_NAME')) {
    exit;
}

/** Each alert: array(level red|amber|blue, group, text, link). Only what the role may open is listed. */
function alerts_now()
{
    $a = array();
    $add = function ($level, $group, $text, $link) use (&$a) {
        if (can_open($link)) {
            $a[] = array($level, $group, $text, $link);
        }
    };
    if (can_open('orders.php')) {
        foreach (orders_list(order_scope()) as $o) {
            $age = days_since($o['order_date']);
            if ($o['stage'] === 'confirm' && is_office()) {
                $add($age > 1 ? 'red' : 'amber', 'Orders', $o['order_no'] . ' · ' . $o['company'] . ' is waiting to be approved' . ($age > 0 ? ' for ' . $age . ' day' . ($age === 1 ? '' : 's') : ''), 'order_view.php?id=' . $o['id']);
            } elseif ($o['stage'] === 'design') {
                if ($o['design_query'] !== '' && is_office()) {
                    $add('red', 'Design check', $o['order_no'] . ': production design asks: ' . $o['design_query'], 'order_view.php?id=' . $o['id']);
                } elseif ($o['design_query'] === '' && can_open('design_check.php')) {
                    $add('amber', 'Design check', $o['order_no'] . ' · ' . $o['company'] . ' is paid and waits for the design check', 'design_check.php?id=' . $o['id']);
                }
            } elseif ($o['stage'] === 'signoff' && can_open('prod_signoff.php')) {
                $add('amber', 'Sign-off', $o['order_no'] . ' · ' . $o['company'] . ' is packed and waits for the supervisor', 'prod_signoff.php');
            } elseif ($o['stage'] === 'pay' && order_can('pay')) {
                $add('amber', 'Payments', $o['order_no'] . ' · ' . $o['company'] . ': ' . ($o['due'] > 0.5 ? 'advance of ' . money($o['due']) . ' to collect' : 'advance is in: the office sends it to the design check'), 'order_view.php?id=' . $o['id']);
            } elseif ($o['stage'] === 'dispatch') {
                $add($o['due'] > 0.5 ? 'amber' : 'blue', 'Dispatch', $o['order_no'] . ' · ' . $o['company'] . ' is packed' . ($o['due'] > 0.5 ? ', balance ' . money($o['due']) . ' due' : ' and paid: load it'), 'order_view.php?id=' . $o['id']);
            } elseif ($o['stage'] === 'prod' && $o['need_by'] && $o['need_by'] < today()) {
                $add('red', 'Production', $o['order_no'] . ' · ' . $o['company'] . ' was needed by ' . d($o['need_by']) . ' and is still in production', 'order_view.php?id=' . $o['id']);
            }
            if ($o['checking'] > 0 && order_can('pay')) {
                $add('amber', 'Payments', $o['order_no'] . ': ' . money($o['checking']) . ' to check with the bank', 'order_payments.php');
            }
        }
    }
    if (can_open('prod_problems.php') || can_open('site_work.php')) {
        foreach (rows("SELECT pr.id, pr.kind, pr.place, pr.order_id, o.order_no FROM order_problems pr JOIN orders o ON o.id = pr.order_id WHERE pr.status = 'Open' ORDER BY pr.id DESC LIMIT 30") as $pr) {
            $add('red', 'Problems', $pr['order_no'] . ': ' . $pr['kind'] . ' reported by the ' . ($pr['place'] === 'site' ? 'site' : 'factory'), can_open('prod_problems.php') ? 'prod_problems.php' : 'site_work.php?order=' . $pr['order_id']);
        }
    }
    if (can_open('crm_followups.php')) {
        foreach (rows("SELECT f.due_date, f.note, c.company FROM crm_followups f JOIN jw_clients c ON c.id = f.client_id WHERE f.status = 'Open' AND f.due_date <= ? ORDER BY f.due_date LIMIT 30", array(today())) as $f) {
            $add($f['due_date'] < today() ? 'red' : 'amber', 'Follow-ups', $f['company'] . ': ' . $f['note'] . ($f['due_date'] < today() ? ' (due ' . d($f['due_date']) . ')' : ''), 'crm_followups.php');
        }
        $__n = (int) val("SELECT COUNT(*) FROM login_requests WHERE status = 'Received'");
        if ($__n) {
            $add('amber', 'Login requests', $__n . ' login request' . ($__n === 1 ? ' is' : 's are') . ' waiting', 'login_requests.php');
        }
    }
    if (can_open('leads.php')) {
        foreach (jw_leads() as $l) {
            if ($l['closed']) {
                continue;
            }
            if ($l['breach']) {
                $add('red', 'Leads', $l['lead_no'] . ' · ' . ($l['company'] ? $l['company'] : $l['name']) . ' is past the time allowed at stage ' . $l['stage'], 'lead_view.php?id=' . $l['id']);
            } elseif ($l['due']) {
                $add('amber', 'Leads', $l['lead_no'] . ' · ' . ($l['company'] ? $l['company'] : $l['name']) . ': follow up today', 'lead_view.php?id=' . $l['id']);
            }
        }
        foreach (jw_clients() as $c) {
            if ($c['over_limit']) {
                $add('amber', 'Clients', $c['company'] . ' is above its credit limit by ' . money(-$c['available']), 'client_view.php?id=' . $c['id']);
            }
        }
    }
    if (can_open('com_invoices.php')) {
        foreach (rows("SELECT id, doc_no, due_date FROM com_docs WHERE kind = 'i' AND due_date < ? AND status IN ('generated', 'sent', 'partial', 'overdue') ORDER BY due_date LIMIT 30", array(today())) as $i) {
            $add('red', 'Invoices', 'Invoice ' . $i['doc_no'] . ' was due on ' . d($i['due_date']), 'com_view.php?id=' . $i['id']);
        }
    }
    if (can_open('stock.php')) {
        foreach (rows('SELECT i.id, i.brand, i.name, o.label, i.reorder_level, COALESCE(SUM(s.qty), 0) AS on_hand FROM lib_items i JOIN lib_item_options o ON o.item_id = i.id JOIN lib_stock s ON s.option_id = o.id
                        WHERE i.reorder_level > 0 GROUP BY o.id HAVING on_hand <= i.reorder_level LIMIT 30') as $s) {
            $add('amber', 'Stock', $s['brand'] . ' ' . $s['name'] . ' ' . $s['label'] . ' is low: ' . qty($s['on_hand']) . ' on hand, reorder at ' . qty($s['reorder_level']), 'stock.php?item=' . $s['id']);
        }
    }
    if (can_open('order_plan.php')) {
        foreach (jw_jobs() as $j) {
            if ($j['status'] === 'Delayed') {
                $add('red', 'Job cards', 'Job card ' . $j['job_no'] . ' · ' . $j['client'] . ' is past its target date ' . d($j['target_date']), 'job_view.php?id=' . $j['id']);
            } elseif ($j['status'] === 'On hold') {
                $add('amber', 'Job cards', 'Job card ' . $j['job_no'] . ' · ' . $j['client'] . ' is on hold', 'job_view.php?id=' . $j['id']);
            }
        }
    }
    $rank = array('red' => 0, 'amber' => 1, 'blue' => 2);
    usort($a, function ($x, $y) use ($rank) {
        return $rank[$x[0]] - $rank[$y[0]];
    });
    return $a;
}

/* ---------- alerts for what just happened, with the WhatsApp message ready ---------- */

/**
 * Tell the team that something happened. $roles: the logins it is for (admin, accounts, prod, pdesign, dispatch, designer, fitter);
 * the super admin sees everything addressed to the admin. Never stops the work it is called from.
 */
function alert_add($roles, $title, $body = '', $link = '', $wa = '')
{
    try {
        $roles = array_values(array_unique(array_map(function ($r) {
            return $r === 'super' ? 'super_admin' : (string) $r;
        }, (array) $roles)));
        insert('alert_events', array('roles' => mb_substr(implode(',', $roles), 0, 120), 'title' => mb_substr((string) $title, 0, 140), 'body' => mb_substr((string) $body, 0, 300), 'link' => mb_substr((string) $link, 0, 200),
            'wa' => mb_substr((string) $wa, 0, 700)));
        if (mt_rand(1, 50) === 1) {
            q('DELETE FROM alert_events WHERE at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
        }
    } catch (Exception $e) {
        // an alert is a courtesy
    }
}

/** The alerts addressed to this login, newest first. */
function alert_events_mine($limit = 80)
{
    global $USER;
    if (!$USER) {
        return array();
    }
    $out = array();
    foreach (rows('SELECT * FROM alert_events ORDER BY id DESC LIMIT 400') as $a) {
        $r = explode(',', $a['roles']);
        if (in_array($USER['role'], $r, true) || ($USER['role'] === 'super_admin' && in_array('admin', $r, true))) {
            $out[] = $a;
            if (count($out) >= $limit) {
                break;
            }
        }
    }
    return $out;
}

/** How many alerts arrived since this login last opened the Alerts page. */
function alert_events_new()
{
    global $USER;
    if (!$USER) {
        return 0;
    }
    $seen = (string) val('SELECT alerts_seen_at FROM users WHERE id = ?', array($USER['id']));
    $n = 0;
    foreach (alert_events_mine(80) as $a) {
        $n += $seen === '' || $a['at'] > $seen ? 1 : 0;
    }
    return $n;
}

/** A WhatsApp link with the message written: to a 10-digit Indian mobile, or (no number) to whoever the sender picks. */
function wa_href($phone, $text)
{
    $d = preg_replace('/\D/', '', (string) $phone);
    $d = strlen($d) === 12 && substr($d, 0, 2) === '91' ? substr($d, 2) : $d;
    return 'https://wa.me/' . (preg_match('/^[6-9]\d{9}$/', $d) ? '91' . $d : '') . '?text=' . rawurlencode($text);
}

/** From the history line of an order written by a client: the alert the HTML raises for it, or null. Returns array(roles, title). */
function alert_for_order_note($note)
{
    $map = array(
        '/^Order (submitted|sent) by the client/i' => array(array('admin'), 'New order to approve'),
        '/^Drawings sent by the client/i' => array(array('admin'), 'Drawings to quote'),
        '/^Cutlist( Pro requirement)? sent by the client/i' => array(array('admin'), 'Cutlist to quote'),
        '/^M2D (measurement visit booked|Project requirement sent)/i' => array(array('admin'), 'Slot to confirm'),
        '/^Room Planner requirement sent/i' => array(array('admin'), 'New order to approve'),
        '/^Client says .* was paid/i' => array(array('admin', 'accounts'), 'Payment to check'),
        '/^Estimation .* accepted by the client/i' => array(array('admin'), 'Estimation accepted: generate the quotation'),
        '/^Revision asked/i' => array(array('admin'), 'Revision asked'),
        '/^Quotation .* approved by the client/i' => array(array('admin', 'accounts'), 'Quotation approved'),
        '/^Change requested by the client/i' => array(array('admin'), 'Change requested'),
        '/^(Cancellation asked|The client asks to cancel|Client asks to cancel)/i' => array(array('admin'), 'Client asks to cancel'),
        '/^Site ready confirmed by the client/i' => array(array('dispatch', 'admin'), 'Site ready'),
        '/^(Measurement visit cancelled|M2D visit cancelled)/i' => array(array('admin'), 'M2D visit cancelled'),
    );
    foreach ($map as $re => $x) {
        if (preg_match($re, (string) $note)) {
            return $x;
        }
    }
    return null;
}

/** After a client's request: every history line it wrote on an order becomes the team alert for it. */
function alert_from_order_logs($sinceId, $clientId, $company)
{
    try {
        foreach (rows('SELECT l.id, l.note, o.id AS oid, o.order_no FROM order_logs l JOIN orders o ON o.id = l.order_id WHERE l.id > ? AND o.client_id = ? ORDER BY l.id LIMIT 20', array((int) $sinceId, (int) $clientId)) as $l) {
            $x = alert_for_order_note($l['note']);
            if ($x) {
                alert_add($x[0], $x[1] . ' · ' . $l['order_no'], $company . ': ' . $l['note'], 'order_view.php?id=' . (int) $l['oid'], 'Boxkart · ' . $x[1] . ' · ' . $l['order_no'] . '. ' . $company . ': ' . mb_substr($l['note'], 0, 300) . ' Open Boxkart admin → Orders.');
            }
        }
    } catch (Exception $e) {
        // an alert is a courtesy
    }
}

/** A Fixio timeline line written by a customer, a technician or a partner firm: the alert for it, or null. */
function alert_for_fx_note($note)
{
    $map = array('/^(Booking received|Booked on the website)/i' => 'Fixio booking', '/asked for a fix/i' => 'Fixio fix asked', '/^(Approved by the customer|Customer approved with the completion code)/i' => 'Fixio job completed',
        '/^Service request/i' => 'Fixio service request', '/^Customer asked to move the visit/i' => 'Fixio: new date asked', '/^Cancelled by the customer/i' => 'Fixio booking cancelled', '/^Customer reported payment/i' => 'Fixio payment reported',
        '/^Customer accepted the schedule and quotation/i' => 'Fixio quotation accepted', '/^Customer asked for changes to the schedule/i' => 'Fixio: revision asked', '/^Customer accepted the charge/i' => 'Fixio charge accepted',
        '/^Quality check: rework asked/i' => 'Fixio rework asked', '/^Sub-contractor .* accepted the work/i' => 'Fixio partner accepted', '/^Sub-contractor .* declined/i' => 'Fixio partner declined',
        '/^Sub-contractor .* marked the work complete/i' => 'Fixio partner work complete', '/claimed extra work/i' => 'Fixio extra work claimed');
    foreach ($map as $re => $t) {
        if (preg_match($re, (string) $note)) {
            return $t;
        }
    }
    return null;
}

