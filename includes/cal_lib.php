<?php
/**
 * Boxkart · Calendar (the HTML's Activity Calendar with a calendar for each team and one master calendar, v247 and v264).
 * Boxkart's own dates are read from the records and shown read-only: each opens the page it comes from.
 * A team's own tasks, meetings, deadlines and notes are kept in cal_events.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function cal_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM cal_events LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** team => array(name, colour) */
function cal_teams()
{
    return array('sales' => array('Sales', '#2f6fb3'), 'prod' => array('Production', '#1f6f50'), 'pur' => array('Purchase', '#a4552b'), 'deliv' => array('Delivery & site', '#2563c9'),
        'fin' => array('Finance', '#7b54b5'), 'people' => array('People', '#c2307a'), 'design' => array('Design', '#0b84a5'));
}

function cal_kinds()
{
    return array('task' => 'Task', 'meeting' => 'Meeting', 'deadline' => 'Deadline', 'note' => 'Note');
}

/**
 * Boxkart's own dates between two days, for the pages this login may open.
 * Each: array(date, time, title, sub, team, href, late).
 */
function cal_fixed($from, $to)
{
    $out = array();
    $today = date('Y-m-d');
    $add = function ($date, $time, $title, $sub, $team, $href, $late = false) use (&$out) {
        $out[] = array('date' => substr((string) $date, 0, 10), 'time' => $time, 'title' => $title, 'sub' => $sub, 'team' => $team, 'href' => $href, 'late' => $late, 'own' => 0);
    };
    $try = function ($page, $fn) {
        if (!can_open($page)) {
            return;
        }
        try {
            $fn();
        } catch (Exception $e) {
            // one source missing does not empty the calendar
        }
    };
    $try('order_view.php', function () use ($add, $from, $to, $today) {
        foreach (rows("SELECT o.id, o.order_no, o.title, o.need_by, o.stage, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id
                       WHERE o.need_by BETWEEN ? AND ? AND o.stage IN ('pay', 'design', 'prod', 'signoff', 'dispatch')", array($from, $to)) as $o) {
            $add($o['need_by'], '', 'Dispatch due · ' . $o['order_no'], $o['company'] . ($o['title'] !== '' ? ' · ' . $o['title'] : ''), 'prod', 'order_view.php?id=' . (int) $o['id'], $o['need_by'] < $today);
        }
        foreach (rows("SELECT o.id, o.order_no, o.qt_no, o.qt_valid, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id
                       WHERE o.qt_valid BETWEEN ? AND ? AND o.qt_no <> '' AND o.qf_state NOT IN ('approved') AND o.stage <> 'cancelled'", array($from, $to)) as $o) {
            $add($o['qt_valid'], '', 'Quotation expires · ' . $o['qt_no'], $o['company'] . ' · ' . $o['order_no'], 'sales', 'order_view.php?id=' . (int) $o['id'], $o['qt_valid'] < $today);
        }
        foreach (rows("SELECT o.id, o.order_no, o.site_day, o.site_slot, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id
                       WHERE o.site_day BETWEEN ? AND ? AND o.stage IN ('prod', 'signoff', 'dispatch', 'transit')", array($from, $to)) as $o) {
            $add($o['site_day'], '', 'Site ready for delivery · ' . $o['order_no'], $o['company'] . ($o['site_slot'] ? ' · ' . $o['site_slot'] : ''), 'deliv', 'order_view.php?id=' . (int) $o['id']);
        }
    });
    $try('dispatch.php', function () use ($add, $from, $to) {
        foreach (rows('SELECT l.load_no, l.dispatched_at, o.id, o.order_no, c.company FROM order_loads l JOIN orders o ON o.id = l.order_id JOIN jw_clients c ON c.id = o.client_id
                       WHERE l.dispatched_at BETWEEN ? AND ? AND l.received_at IS NULL', array($from . ' 00:00:00', $to . ' 23:59:59')) as $l) {
            $add($l['dispatched_at'], substr($l['dispatched_at'], 11, 5), 'Load on the road · ' . $l['load_no'], $l['company'] . ' · ' . $l['order_no'], 'deliv', 'order_view.php?id=' . (int) $l['id']);
        }
    });
    $try('m2d_slots.php', function () use ($add, $from, $to) {
        foreach (rows("SELECT o.id, o.order_no, o.visit_at, o.site_address, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id
                       WHERE o.channel = 'm2d' AND o.visit_at BETWEEN ? AND ? AND o.visit_state IN ('booked', 'scheduled') AND o.stage <> 'cancelled'", array($from . ' 00:00:00', $to . ' 23:59:59')) as $o) {
            $add($o['visit_at'], substr($o['visit_at'], 11, 5), 'M2D site visit · ' . $o['order_no'], $o['company'] . ($o['site_address'] ? ' · ' . mb_substr($o['site_address'], 0, 60) : ''), 'deliv', 'm2d_slots.php');
        }
    });
    $try('fx_order_view.php', function () use ($add, $from, $to, $today) {
        foreach (rows("SELECT id, wo_no, customer, title, visit_date, slot, status FROM fx_orders WHERE visit_date BETWEEN ? AND ? AND status NOT IN ('completed', 'cancelled')", array($from, $to)) as $f) {
            $add($f['visit_date'], '', 'Fixio installation · ' . $f['wo_no'], $f['customer'] . ($f['title'] ? ' · ' . $f['title'] : '') . ($f['slot'] ? ' · ' . $f['slot'] : ''), 'deliv', 'fx_order_view.php?id=' . (int) $f['id'], $f['visit_date'] < $today);
        }
    });
    $try('crm_followups.php', function () use ($add, $from, $to, $today) {
        foreach (rows("SELECT f.id, f.kind, f.due_date, f.note, f.owner, c.company FROM crm_followups f JOIN jw_clients c ON c.id = f.client_id WHERE f.due_date BETWEEN ? AND ? AND f.status <> 'Done'", array($from, $to)) as $f) {
            $add($f['due_date'], '', 'Customer follow-up · ' . $f['company'], mb_substr((string) $f['note'], 0, 80) . ($f['owner'] ? ' · ' . $f['owner'] : ''), 'sales', 'crm_followups.php', $f['due_date'] < $today);
        }
    });
    $try('lead_view.php', function () use ($add, $from, $to, $today) {
        foreach (rows("SELECT l.id, l.lead_no, l.name, l.company, l.next_followup FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id
                       WHERE l.next_followup BETWEEN ? AND ? AND s.name NOT IN ('Won', 'Lost') AND l.on_hold = 0", array($from, $to)) as $l) {
            $add($l['next_followup'], '', 'Lead follow-up · ' . $l['lead_no'], $l['name'] . ($l['company'] ? ' · ' . $l['company'] : ''), 'sales', 'lead_view.php?id=' . (int) $l['id'], $l['next_followup'] < $today);
        }
    });
    $try('com_view.php', function () use ($add, $from, $to, $today) {
        foreach (com_docs('q') as $d) {
            if ($d['valid_until'] && $d['valid_until'] >= $from && $d['valid_until'] <= $to && in_array($d['st'], array('submitted', 'review', 'revise', 'expired'), true)) {
                $add($d['valid_until'], '', 'Quotation expires · ' . $d['doc_no'], $d['company'] . ($d['title'] ? ' · ' . $d['title'] : ''), 'sales', 'com_view.php?id=' . (int) $d['id'], $d['valid_until'] < $today);
            }
        }
        foreach (com_docs('i') as $d) {
            if ($d['due_date'] && $d['due_date'] >= $from && $d['due_date'] <= $to && !in_array($d['st'], array('paid', 'cancelled', 'draft'), true)) {
                $add($d['due_date'], '', 'Invoice due · ' . $d['doc_no'], $d['company'] . ' · ' . money($d['total'] - $d['paid']) . ' to collect', 'fin', 'com_view.php?id=' . (int) $d['id'], $d['due_date'] < $today);
            }
        }
    });
    if (pur_ready()) {
        $try('purchasing.php', function () use ($add, $from, $to, $today) {
            foreach (pur_bills('b.due_date BETWEEN ? AND ?', array($from, $to)) as $b) {
                if ($b['due'] > 0) {
                    $add($b['due_date'], '', 'Supplier bill due · ' . $b['bill_no'], $b['sup_name'] . ' · ' . money($b['due']), 'fin', 'purchasing.php?tab=bills', $b['late']);
                }
            }
            foreach (pur_orders_list() as $o) {
                if ($o['expected_date'] && $o['expected_date'] >= $from && $o['expected_date'] <= $to && in_array($o['state_now'], array('sent', 'part'), true)) {
                    $add($o['expected_date'], '', 'Goods due · ' . $o['po_no'], $o['sup_name'], 'pur', 'pur_po.php?id=' . (int) $o['id'], $o['expected_date'] < $today);
                }
            }
        });
    }
    return $out;
}

/* ---------- the notes board and the task board (the HTML's Activity Calendar: Notes Board, Task Board) ---------- */

/** The boards need the columns of phase 79. */
function cal_boards_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT status, stage FROM cal_events LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** status => array(label, colour): the columns of the notes board */
function cal_statuses()
{
    return array('scheduled' => array('Scheduled', '#5f6368'), 'in_progress' => array('In progress', '#1a73e8'), 'on_hold' => array('On hold', '#f4511e'), 'postponed' => array('Postponed', '#8e24aa'), 'completed' => array('Completed', '#0b8043'));
}

/** stage => array(label, colour): the columns of the task board */
function cal_stages()
{
    return array('assigned' => array('Assigned', '#6366f1'), 'accepted' => array('Accepted', '#0ea5e9'), 'progress' => array('In Progress', '#3b82f6'), 'material' => array('Waiting Material', '#f59e0b'),
        'client' => array('Waiting Client', '#a855f7'), 'qc' => array('QC Review', '#8b5cf6'), 'completed' => array('Completed', '#22c55e'));
}

/** The status a task stage stands for. */
function cal_stage_status($stage)
{
    return $stage === 'completed' ? 'completed' : ($stage === 'progress' || $stage === 'qc' ? 'in_progress' : ($stage === 'material' || $stage === 'client' ? 'on_hold' : 'scheduled'));
}

/** The task stage a status dropped on the notes board stands for; '' keeps the stage. */
function cal_status_stage($status, $stage)
{
    if (cal_stage_status($stage) === $status || $status === 'postponed') {
        return $status === 'postponed' && $stage === 'completed' ? 'assigned' : $stage;
    }
    $m = array('scheduled' => 'assigned', 'in_progress' => 'progress', 'on_hold' => 'material', 'completed' => 'completed');
    return $m[$status];
}

function cal_priorities()
{
    return array('High' => array('#e11d48', '#ffe4e6'), 'Medium' => array('#d97706', '#fef3c7'), 'Low' => array('#64748b', '#f1f5f9'));
}

function cal_categories()
{
    return array('Office', 'Factory', 'Design', 'Purchase', 'Production', 'Installation', 'Client Follow-up', 'Accounts', 'Projects');
}

/** department => colour */
function cal_depts()
{
    return array('Design' => '#6366f1', 'Production' => '#8b5cf6', 'Purchase' => '#f59e0b', 'Installation' => '#3b82f6', 'QC' => '#ef4444', 'Accounts' => '#22c55e');
}

/** "Overdue", "Today", "3 Days Left" or "Done" for one entry: array(label, overdue). */
function cal_due($e)
{
    if ($e['status'] === 'completed' || $e['stage'] === 'completed') {
        return array('Done', false);
    }
    $n = (int) round((strtotime($e['ev_date']) - strtotime(date('Y-m-d'))) / 86400);
    return $n < 0 ? array('Overdue', true) : ($n === 0 ? array('Today', false) : array($n === 1 ? '1 Day Left' : $n . ' Days Left', false));
}

/** May this login change the entry: the person who added it, the person it is given to, or the office. */
function cal_can_edit($e)
{
    global $USER;
    return is_office() || (int) $e['by_user'] === (int) $USER['id'] || ($e['owner'] !== '' && mb_strtolower($e['owner']) === mb_strtolower($USER['name']));
}

/** Own entries for a board: everything open, and what was completed in the last 60 days. $kind 'task' narrows to tasks. */
function cal_board_items($team = '', $kind = '')
{
    $w = "(status <> 'completed' OR done_at IS NULL OR done_at >= DATE_SUB(NOW(), INTERVAL 60 DAY))";
    $p = array();
    if ($team !== '') {
        $w .= ' AND team = ?';
        $p[] = $team;
    }
    if ($kind !== '') {
        $w .= ' AND kind = ?';
        $p[] = $kind;
    }
    return rows('SELECT * FROM cal_events WHERE ' . $w . ' ORDER BY ev_date, ev_time, id', $p);
}

/** Put an entry in a status (notes board) or a stage (task board); keeps status, stage, progress and the done mark in step. */
function cal_move($e, $to, $who)
{
    $S = cal_statuses();
    $T = cal_stages();
    if ($e['kind'] === 'task' && isset($T[$to])) {
        $stage = $to;
        $status = $e['status'] === 'postponed' && cal_stage_status($to) === 'scheduled' ? 'postponed' : cal_stage_status($to);
    } elseif (isset($S[$to])) {
        $status = $to;
        $stage = $e['kind'] === 'task' ? cal_status_stage($to, $e['stage'] !== '' ? $e['stage'] : 'assigned') : '';
    } else {
        return false;
    }
    $done = $status === 'completed';
    $was = (bool) $e['done_at'];
    q('UPDATE cal_events SET status = ?, stage = ?, progress = ?, done_at = ?, done_by = ? WHERE id = ?', array($status, $stage, $done ? 100 : ($was ? 0 : (int) $e['progress']),
        $done ? ($was ? $e['done_at'] : date('Y-m-d H:i:s')) : null, $done ? ($was ? $e['done_by'] : mb_substr($who, 0, 80)) : '', $e['id']));
    return true;
}

/** The teams' own activities between two days. */
function cal_own($from, $to)
{
    if (!cal_ready()) {
        return array();
    }
    $K = cal_kinds();
    $out = array();
    foreach (rows('SELECT * FROM cal_events WHERE ev_date BETWEEN ? AND ? ORDER BY ev_date, ev_time, id', array($from, $to)) as $e) {
        $out[] = array('date' => $e['ev_date'], 'time' => $e['ev_time'], 'title' => $e['title'], 'sub' => (isset($K[$e['kind']]) ? $K[$e['kind']] : $e['kind']) . ($e['note'] !== '' ? ' · ' . $e['note'] : '') . ' · ' . $e['by_name'],
            'team' => $e['team'], 'href' => '', 'late' => !$e['done_at'] && $e['kind'] !== 'note' && $e['ev_date'] < date('Y-m-d'), 'own' => (int) $e['id'], 'done' => (bool) $e['done_at'], 'kind' => $e['kind']);
    }
    return $out;
}

/** Everything on the calendar between two days, in date and time order; $team narrows it to one team. */
function cal_all($from, $to, $team = '')
{
    $all = array_merge(cal_fixed($from, $to), cal_own($from, $to));
    if ($team !== '') {
        $all = array_values(array_filter($all, function ($e) use ($team) {
            return $e['team'] === $team;
        }));
    }
    usort($all, function ($a, $b) {
        return strcmp($a['date'] . ($a['time'] === '' ? '99:99' : $a['time']), $b['date'] . ($b['time'] === '' ? '99:99' : $b['time']));
    });
    return $all;
}

/** For the bell: what is due today and what is overdue (open items only). */
function cal_due_now()
{
    // the bell is on every page: its list is worked out at most once a minute for a login
    if (isset($_SESSION['cal_bell']) && $_SESSION['cal_bell'][0] > time() - 60) {
        return $_SESSION['cal_bell'][1];
    }
    $out = cal_due_now_fresh();
    $_SESSION['cal_bell'] = array(time(), $out);
    return $out;
}

function cal_due_now_fresh()
{
    $today = date('Y-m-d');
    $list = cal_all(date('Y-m-d', strtotime('-30 days')), $today);
    $out = array('today' => array(), 'late' => array());
    foreach ($list as $e) {
        if (!empty($e['done'])) {
            continue;
        }
        if ($e['date'] === $today) {
            $out['today'][] = $e;
        } elseif ($e['late']) {
            $out['late'][] = $e;
        }
    }
    return $out;
}
