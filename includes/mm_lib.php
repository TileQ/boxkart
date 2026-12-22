<?php
/**
 * Boxkart · Material Management, part 1: material issue slips to orders and job cards, returns from the floor,
 * stock counts, the stock ledger and value, and the material cost of an order.
 * Stock itself stays where it is (lib_stock, lib_stock_moves, one store); every slip and count writes its movements there.
 */
function mm_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT 1 FROM mi_slips LIMIT 1');
            q('SELECT 1 FROM sc_counts LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}
/** Every stocked line: an option of a library item in one colour. key "optionId|colour" => row (item_id, option_id, colour, name, unit, cat, cat_name, qty, rate) */
function mm_lines($cat = '')
{
    $out = array();
    $have = array();
    foreach (rows('SELECT option_id, colour, qty FROM lib_stock') as $s) {
        $have[$s['option_id']][$s['colour']] = (float) $s['qty'];
    }
    foreach (rows('SELECT o.id AS option_id, o.label, o.buy_rate, i.id AS item_id, i.brand, i.name, i.unit, i.cat, c.name AS cat_name
                     FROM lib_item_options o JOIN lib_items i ON i.id = o.item_id JOIN lib_categories c ON c.code = i.cat
                    WHERE 1 = 1' . ($cat !== '' ? ' AND i.cat = ?' : '') . ' ORDER BY c.sort_order, i.sort_order, i.id, o.sort_order, o.id', $cat !== '' ? array($cat) : array()) as $o) {
        $cols = isset($have[$o['option_id']]) ? $have[$o['option_id']] : array();
        if (!isset($cols[''])) {
            $cols[''] = 0;
        }
        ksort($cols);
        foreach ($cols as $col => $qty) {
            if ($col === '' && $qty == 0 && count($cols) > 1) {
                continue; // a material kept by colour has no "no colour" line unless some is there
            }
            $out[$o['option_id'] . '|' . $col] = array('item_id' => (int) $o['item_id'], 'option_id' => (int) $o['option_id'], 'colour' => $col, 'unit' => $o['unit'], 'cat' => $o['cat'], 'cat_name' => $o['cat_name'],
                'name' => trim($o['brand'] . ' ' . $o['name']) . ' · ' . $o['label'] . ($col !== '' ? ' · ' . $col : ''), 'qty' => $qty, 'rate' => (float) $o['buy_rate']);
        }
    }
    return $out;
}
/** What a slip can be for: orders being made and open job cards */
function mm_targets()
{
    $st = order_stages();
    $out = array('order' => array(), 'job' => array());
    foreach (rows("SELECT o.id, o.order_no, o.stage, o.title, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.stage IN ('design', 'prod', 'signoff', 'dispatch') ORDER BY o.id DESC LIMIT 300") as $o) {
        $out['order'][$o['id']] = $o['order_no'] . ' · ' . $o['company'] . ($o['title'] !== '' ? ' · ' . $o['title'] : '') . ' · ' . $st[$o['stage']][0];
    }
    foreach (jw_jobs() as $j) {
        if ($j['status'] !== 'Dispatched') {
            $out['job'][$j['id']] = $j['job_no'] . ' · ' . $j['client'] . ' · job work';
        }
    }
    return $out;
}
function mm_slip($id)
{
    $s = row('SELECT * FROM mi_slips WHERE id = ?', array((int) $id));
    if ($s) {
        $s['lines'] = rows('SELECT l.*, i.brand, i.name, i.unit, o.label FROM mi_lines l JOIN lib_items i ON i.id = l.item_id JOIN lib_item_options o ON o.id = l.option_id WHERE l.slip_id = ? ORDER BY l.id', array($s['id']));
    }
    return $s;
}
/** Material issued to each order, less what came back: order_id => array(issued, returned, net, slips) */
function mm_order_cost($where = '', $params = array())
{
    $out = array();
    foreach (rows("SELECT order_id, SUM(CASE WHEN kind = 'issue' THEN amount ELSE 0 END) AS issued, SUM(CASE WHEN kind = 'return' THEN amount ELSE 0 END) AS returned, COUNT(*) AS slips
                     FROM mi_slips WHERE order_id IS NOT NULL $where GROUP BY order_id", $params) as $r) {
        $out[$r['order_id']] = array('issued' => (float) $r['issued'], 'returned' => (float) $r['returned'], 'net' => (float) $r['issued'] - (float) $r['returned'], 'slips' => (int) $r['slips']);
    }
    return $out;
}
function mm_move_names()
{
    return lib_use_names() + array('issue' => 'Issued on a slip', 'floor' => 'Returned from the floor', 'count' => 'Stock count', 'pret' => 'Returned to the supplier', 'prep' => 'Replacement from the supplier');
}
