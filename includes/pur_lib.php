<?php
/**
 * Boxkart · Purchasing (the HTML's Purchasing pages, v222, with v247 landed cost):
 * suppliers, purchase orders, goods received into Stock and purchases, supplier bills and payments.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function pur_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM pur_payments LIMIT 1');
            q('SELECT id FROM pur_suppliers LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

function pur_modes()
{
    return array('UPI', 'Bank transfer', 'Cheque', 'Cash');
}

/** One order with its lines; each line has what was received so far. */
function pur_order($id)
{
    $o = row('SELECT o.*, s.code AS sup_code, s.name AS sup_name, s.contact, s.phone, s.gstin, s.address, s.state, s.credit_days FROM pur_orders o JOIN pur_suppliers s ON s.id = o.supplier_id WHERE o.id = ?', array($id));
    if (!$o) {
        return null;
    }
    $o['lines'] = rows('SELECT l.*, (SELECT COALESCE(SUM(g.qty), 0) FROM pur_grn_lines g WHERE g.po_line_id = l.id) AS received,
            i.brand, i.name AS item_name, op.label AS opt_label
        FROM pur_order_lines l LEFT JOIN lib_item_options op ON op.id = l.option_id LEFT JOIN lib_items i ON i.id = op.item_id WHERE l.po_id = ? ORDER BY l.id', array($id));
    $sub = 0;
    $gst = 0;
    $open = 0;
    $got = 0;
    foreach ($o['lines'] as &$l) {
        $l['text'] = $l['option_id'] && $l['item_name'] !== null ? trim($l['brand'] . ' ' . $l['item_name'] . ' · ' . $l['opt_label'] . ($l['colour'] !== '' ? ' · ' . $l['colour'] : '')) : $l['item_text'];
        $l['amount'] = round($l['qty'] * $l['rate'], 2);
        $sub += $l['amount'];
        $gst += round($l['amount'] * $l['gst_pct'] / 100, 2);
        $open += max(0, $l['qty'] - $l['received']);
        $got += (float) $l['received'];
    }
    unset($l);
    $o['sub'] = round($sub, 2);
    $o['gst'] = round($gst, 2);
    $o['total'] = round($sub + $gst, 2);
    $o['state_now'] = pur_state($o['status'], $got, $open, count($o['lines']));
    return $o;
}

/** draft · sent · part received · received · cancelled */
function pur_state($status, $got, $open, $lines)
{
    if ($status === 'cancelled' || $status === 'draft') {
        return $status;
    }
    if ($lines && $open <= 0.0001) {
        return 'received';
    }
    return $got > 0 ? 'part' : 'sent';
}

function pur_state_pill($st)
{
    $m = array('draft' => array('Draft', 'grey'), 'sent' => array('Sent to the supplier', 'amber'), 'part' => array('Part received', 'amber'), 'received' => array('Received', 'green'), 'cancelled' => array('Cancelled', 'grey'));
    return isset($m[$st]) ? pill($m[$st][0], $m[$st][1]) : pill($st);
}

/** Every order with supplier, value and state, newest first. */
function pur_orders_list()
{
    $out = array();
    foreach (rows('SELECT o.id, o.po_no, o.po_date, o.expected_date, o.status, s.name AS sup_name,
            (SELECT COALESCE(SUM(l.qty * l.rate * (1 + l.gst_pct / 100)), 0) FROM pur_order_lines l WHERE l.po_id = o.id) AS total,
            (SELECT COUNT(*) FROM pur_order_lines l WHERE l.po_id = o.id) AS n,
            (SELECT COALESCE(SUM(l.qty), 0) FROM pur_order_lines l WHERE l.po_id = o.id) AS q_ord,
            (SELECT COALESCE(SUM(g.qty), 0) FROM pur_grn_lines g JOIN pur_order_lines l ON l.id = g.po_line_id WHERE l.po_id = o.id) AS q_got
        FROM pur_orders o JOIN pur_suppliers s ON s.id = o.supplier_id ORDER BY o.id DESC LIMIT 500') as $r) {
        $r['state_now'] = pur_state($r['status'], (float) $r['q_got'], (float) $r['q_ord'] - (float) $r['q_got'], (int) $r['n']);
        $out[] = $r;
    }
    return $out;
}

/** Quantity still to come on open purchase orders, by library option. */
function pur_on_order()
{
    $out = array();
    foreach (rows("SELECT l.option_id, SUM(GREATEST(0, l.qty - (SELECT COALESCE(SUM(g.qty), 0) FROM pur_grn_lines g WHERE g.po_line_id = l.id))) AS q
                   FROM pur_order_lines l JOIN pur_orders o ON o.id = l.po_id WHERE o.status = 'sent' AND l.option_id IS NOT NULL GROUP BY l.option_id") as $r) {
        if ($r['q'] > 0) {
            $out[(int) $r['option_id']] = (float) $r['q'];
        }
    }
    return $out;
}

/** Library options at or below their reorder level, with what is already on order. */
function pur_needs()
{
    $on = pur_on_order();
    $out = array();
    foreach (lib_items() as $it) {
        if ($it['reorder_level'] <= 0) {
            continue;
        }
        foreach ($it['opts'] as $o) {
            $coming = isset($on[$o['id']]) ? $on[$o['id']] : 0;
            if ($o['stock'] + $coming >= $it['reorder_level']) {
                continue;
            }
            $out[] = array('option_id' => (int) $o['id'], 'text' => trim($it['brand'] . ' ' . $it['name'] . ' · ' . $o['label']), 'unit' => $it['unit'], 'stock' => (float) $o['stock'], 'coming' => $coming,
                'level' => (float) $it['reorder_level'], 'buy' => max(0, round($it['reorder_level'] * 2 - $o['stock'] - $coming, 2)), 'rate' => (float) $o['buy_rate']);
        }
    }
    return $out;
}

/**
 * Boards and back sheets of the box builder, with the Material library options that stand for the same material
 * (the same line of the Material master). Key: "board:bwr|18" as the engine's cutting plan names it.
 * Each: array(name, material_id, opts => array(array(option_id, text, unit, stock, coming, rate))).
 */
function pur_cut_map()
{
    $on = pur_on_order();
    $out = array();
    foreach (rows("SELECT rpath, label, material_id FROM cost_rates WHERE src = 'cost' AND (rpath LIKE 'board.%' OR rpath LIKE 'back.%')") as $c) {
        $k = preg_replace('/\./', ':', $c['rpath'], 1);
        $opts = array();
        if ($c['material_id']) {
            foreach (rows('SELECT o.id, o.label, o.buy_rate, i.brand, i.name, i.unit, (SELECT COALESCE(SUM(s.qty), 0) FROM lib_stock s WHERE s.option_id = o.id) AS stock
                           FROM lib_item_options o JOIN lib_items i ON i.id = o.item_id WHERE o.material_id = ? ORDER BY stock DESC, o.id', array($c['material_id'])) as $o) {
                $opts[] = array('option_id' => (int) $o['id'], 'text' => trim($o['brand'] . ' ' . $o['name'] . ' · ' . $o['label']), 'unit' => $o['unit'], 'stock' => (float) $o['stock'],
                    'coming' => isset($on[$o['id']]) ? $on[$o['id']] : 0, 'rate' => (float) $o['buy_rate']);
            }
        }
        $out[$k] = array('name' => $c['label'], 'material_id' => (int) $c['material_id'], 'opts' => $opts);
    }
    return $out;
}

/** Bills with what is paid and due. $where is SQL after WHERE on alias b. */
function pur_bills($where = '1 = 1', $params = array())
{
    $out = array();
    foreach (rows("SELECT b.*, s.name AS sup_name, o.po_no, (SELECT COALESCE(SUM(p.amount), 0) FROM pur_payments p WHERE p.bill_id = b.id) AS paid
                   FROM pur_bills b JOIN pur_suppliers s ON s.id = b.supplier_id LEFT JOIN pur_orders o ON o.id = b.po_id WHERE $where ORDER BY b.bill_date DESC, b.id DESC LIMIT 600", $params) as $b) {
        // a debit note set against this bill takes its amount off what is due
        $b['adj'] = pur_ret_ready() ? (float) val("SELECT COALESCE(SUM(total), 0) FROM pur_returns WHERE bill_id = ? AND status = 'adjusted'", array($b['id'])) : 0;
        $b['due'] = round(max(0, $b['amount'] - $b['paid'] - $b['adj']), 2);
        $b['late'] = $b['due'] > 0 && $b['due_date'] && $b['due_date'] < date('Y-m-d');
        $out[] = $b;
    }
    return $out;
}

/* ---------- purchase returns to a supplier, with the debit note (the HTML's Material Management: Purchase Return) ---------- */

function pur_ret_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM pur_returns LIMIT 1');
            q('SELECT id FROM pur_return_lines LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

function pur_ret_reasons()
{
    return array('Rejected at inspection', 'Damaged in transit', 'Wrong specification supplied', 'Excess supplied', 'Shade or batch mismatch', 'Not required: order cancelled', 'Quality failure in use');
}

/** status => array(label, pill colour) */
function pur_ret_states()
{
    return array('open' => array('Debit note open', 'amber'), 'adjusted' => array('Set against a bill', 'green'), 'refunded' => array('Refund received', 'green'), 'replaced' => array('Material replaced', 'blue'));
}

/** The lines of a purchase order that can go back: library materials received, less what was already returned (a replaced return does not count), with the stock on hand. */
function pur_ret_lines($poId)
{
    $out = array();
    $o = pur_order($poId);
    if (!$o) {
        return $out;
    }
    foreach ($o['lines'] as $l) {
        if (!$l['option_id'] || $l['received'] <= 0) {
            continue;
        }
        $back = (float) val("SELECT COALESCE(SUM(rl.qty), 0) FROM pur_return_lines rl JOIN pur_returns r ON r.id = rl.return_id WHERE rl.po_line_id = ? AND r.status <> 'replaced'", array($l['id']));
        $stock = (float) val('SELECT COALESCE(SUM(qty), 0) FROM lib_stock WHERE option_id = ? AND colour = ?', array($l['option_id'], $l['colour']));
        $l['returned'] = $back;
        $l['stock'] = $stock;
        $l['can'] = round(max(0, min($l['received'] - $back, $stock)), 2);
        $out[] = $l;
    }
    return $out;
}

function pur_return($id)
{
    $r = row('SELECT r.*, s.code AS sup_code, s.name AS sup_name, s.contact, s.phone, s.gstin, s.address, s.state, o.po_no, b.bill_no FROM pur_returns r JOIN pur_suppliers s ON s.id = r.supplier_id JOIN pur_orders o ON o.id = r.po_id LEFT JOIN pur_bills b ON b.id = r.bill_id WHERE r.id = ?', array((int) $id));
    if (!$r) {
        return null;
    }
    $r['lines'] = rows('SELECT rl.*, i.brand, i.name AS item_name, i.unit, op.label AS opt_label FROM pur_return_lines rl JOIN lib_item_options op ON op.id = rl.option_id JOIN lib_items i ON i.id = op.item_id WHERE rl.return_id = ? ORDER BY rl.id', array($r['id']));
    foreach ($r['lines'] as &$l) {
        $l['text'] = trim($l['brand'] . ' ' . $l['item_name'] . ' · ' . $l['opt_label'] . ($l['colour'] !== '' ? ' · ' . $l['colour'] : ''));
        $l['amount'] = round($l['qty'] * $l['rate'], 2);
    }
    unset($l);
    return $r;
}

/** supplier id => value of the debit notes still open (they reduce what Boxkart owes). */
function pur_ret_open()
{
    return pur_ret_ready() ? pairs("SELECT supplier_id, SUM(total) FROM pur_returns WHERE status = 'open' GROUP BY supplier_id") : array();
}

/* ---------- supplier quotes and the price comparison (the HTML's Material Management: Price Comparison) ---------- */

function pur_cmp_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM pur_quotes LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/**
 * One material, supplier against supplier: each supplier's latest quote, the one before it, and what was last bought from them.
 * Lowest first. A quote past its "valid till" date is marked old and cannot be the pick.
 * Returns array(rows, pick): pick = the lowest valid quote that arrives within 7 days, else the lowest valid quote (the HTML's rule).
 */
function pur_cmp($optionId)
{
    $today = date('Y-m-d');
    $by = array();
    foreach (rows('SELECT q.*, s.name AS sup_name, s.code AS sup_code, s.phone, s.is_active FROM pur_quotes q JOIN pur_suppliers s ON s.id = q.supplier_id WHERE q.option_id = ? ORDER BY q.quote_date DESC, q.id DESC', array((int) $optionId)) as $q) {
        $k = (int) $q['supplier_id'];
        if (!isset($by[$k])) {
            $q['prev'] = null;
            $q['old'] = $q['valid_till'] !== null && $q['valid_till'] < $today;
            $by[$k] = $q;
        } elseif ($by[$k]['prev'] === null) {
            $by[$k]['prev'] = (float) $q['rate'];
        }
    }
    foreach ($by as $k => $q) {
        $by[$k]['bought'] = row('SELECT l.rate, g.grn_date FROM pur_grn_lines gl JOIN pur_grn g ON g.id = gl.grn_id JOIN pur_order_lines l ON l.id = gl.po_line_id JOIN pur_orders o ON o.id = l.po_id
                                 WHERE o.supplier_id = ? AND l.option_id = ? AND l.rate > 0 ORDER BY g.grn_date DESC, g.id DESC LIMIT 1', array($k, (int) $optionId));
    }
    $rows = array_values($by);
    usort($rows, function ($a, $b) {
        if ($a['old'] !== $b['old']) {
            return $a['old'] ? 1 : -1;
        }
        return $a['rate'] == $b['rate'] ? ($a['lead_days'] - $b['lead_days']) : ($a['rate'] < $b['rate'] ? -1 : 1);
    });
    $pick = null;
    foreach ($rows as $r) {
        if (!$r['old'] && $r['is_active'] && $r['lead_days'] <= 7) {
            $pick = $r;
            break;
        }
    }
    if (!$pick) {
        foreach ($rows as $r) {
            if (!$r['old'] && $r['is_active']) {
                $pick = $r;
                break;
            }
        }
    }
    return array($rows, $pick);
}

/** Every material with a quote: the number of suppliers, the lowest valid rate and whose it is, against the master rate. */
function pur_cmp_list()
{
    $out = array();
    foreach (rows('SELECT DISTINCT q.option_id, i.brand, i.name, i.unit, o.label, o.buy_rate FROM pur_quotes q JOIN lib_item_options o ON o.id = q.option_id JOIN lib_items i ON i.id = o.item_id ORDER BY i.name, i.brand, o.sort_order') as $m) {
        list($rows, $pick) = pur_cmp($m['option_id']);
        $valid = array_filter($rows, function ($r) {
            return !$r['old'];
        });
        $hi = 0;
        foreach ($valid as $r) {
            $hi = max($hi, (float) $r['rate']);
        }
        $m['text'] = trim($m['brand'] . ' ' . $m['name'] . ' · ' . $m['label']);
        $m['n'] = count($rows);
        $m['pick'] = $pick;
        $m['spread'] = $pick && $hi > 0 ? $hi - (float) $rows[0]['rate'] : 0;
        $out[] = $m;
    }
    return $out;
}

/** Supplier bills carry their GST apart (phase 83). */
function pur_gst_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT taxable, gst_amount, igst FROM pur_bills LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** Is a purchase from this supplier inter-state: its GSTIN begins with another state's code than Boxkart's. */
function pur_is_igst($gstin)
{
    $g = trim((string) $gstin);
    return preg_match('/^\d{2}/', $g) && substr($g, 0, 2) !== (string) setting('com_state_code', '33');
}

/** The GST of an amount as array(cgst, sgst, igst). */
function pur_gst_split($gst, $igst)
{
    $gst = round((float) $gst, 2);
    if ($igst) {
        return array(0, 0, $gst);
    }
    $c = round($gst / 2, 2);
    return array($c, round($gst - $c, 2), 0);
}

