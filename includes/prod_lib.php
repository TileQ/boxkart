<?php
/** Boxkart · production: every piece of an order moves station by station, is packed, loaded and received at the site */
if (!defined('APP_NAME')) {
    exit;
}

/** station number => name. The last one means the piece is packed. */
function prod_stations()
{
    return array(0 => 'Waiting', 1 => 'Cutting', 2 => 'Edge banding', 3 => 'Drilling', 4 => 'Assembly', 5 => 'Quality check', 6 => 'Packed');
}

function prod_last()
{
    return 6;
}

/** Make the pieces of an order (one per unit of each line). Safe to call again: it only adds what is missing. */
function prod_make_pieces($order)
{
    $have = pairs('SELECT line_id, COUNT(*) FROM order_pieces WHERE order_id = ? GROUP BY line_id', array($order['id']));
    $n = (int) val('SELECT COUNT(*) FROM order_pieces WHERE order_id = ?', array($order['id']));
    foreach (rows('SELECT * FROM order_lines WHERE order_id = ? ORDER BY sort_order, id', array($order['id'])) as $l) {
        // a charge such as transport is not a piece
        if (!$l['box_id'] && !in_array(mb_strtolower($l['unit']), array('nos', 'no', 'pcs', 'pc', 'set', 'sets', 'unit', 'units', 'box', 'boxes'), true)) {
            continue;
        }
        $want = min(500, (int) ceil($l['qty']));
        $got = isset($have[$l['id']]) ? (int) $have[$l['id']] : 0;
        for ($i = $got; $i < $want; $i++) {
            $n++;
            insert('order_pieces', array('order_id' => $order['id'], 'line_id' => $l['id'], 'code' => $order['order_no'] . '-' . str_pad((string) $n, 2, '0', STR_PAD_LEFT), 'description' => $l['description']));
        }
    }
}

/** Orders with their piece counts. $where starts with AND. */
function prod_orders($where = '', $params = array())
{
    $list = orders_list($where, $params);
    if (!$list) {
        return $list;
    }
    $ids = array();
    foreach ($list as $o) {
        $ids[] = (int) $o['id'];
    }
    $agg = array();
    foreach (rows('SELECT order_id, COUNT(*) AS n, SUM(station) AS st, SUM(station >= ' . prod_last() . ') AS packed, SUM(load_id IS NOT NULL) AS loaded, SUM(site_status <> \'\') AS received, SUM(fixed_at IS NOT NULL) AS fixed
                     FROM order_pieces WHERE order_id IN (' . implode(',', $ids) . ') GROUP BY order_id') as $r) {
        $agg[$r['order_id']] = $r;
    }
    $prob = pairs("SELECT order_id, COUNT(*) FROM order_problems WHERE status = 'Open' AND order_id IN (" . implode(',', $ids) . ') GROUP BY order_id');
    foreach ($list as $i => $o) {
        $a = isset($agg[$o['id']]) ? $agg[$o['id']] : array('n' => 0, 'st' => 0, 'packed' => 0, 'loaded' => 0, 'received' => 0, 'fixed' => 0);
        $list[$i]['n_pieces'] = (int) $a['n'];
        $list[$i]['n_packed'] = (int) $a['packed'];
        $list[$i]['n_loaded'] = (int) $a['loaded'];
        $list[$i]['n_received'] = (int) $a['received'];
        $list[$i]['n_fixed'] = (int) $a['fixed'];
        $list[$i]['progress'] = $a['n'] > 0 ? (int) round($a['st'] / ($a['n'] * prod_last()) * 100) : 0;
        $list[$i]['problems'] = isset($prob[$o['id']]) ? (int) $prob[$o['id']] : 0;
        $list[$i]['late'] = $o['need_by'] && $o['need_by'] < today() && in_array($o['stage'], array('design', 'prod', 'signoff', 'dispatch'), true);
    }
    return $list;
}

/** When every piece is packed the order is ready to dispatch. Returns true when it moved. */
function prod_check_ready($order_id)
{
    $r = row('SELECT COUNT(*) AS n, SUM(station >= ' . prod_last() . ') AS p FROM order_pieces WHERE order_id = ?', array($order_id));
    if ($r['n'] > 0 && (int) $r['n'] === (int) $r['p'] && q("UPDATE orders SET stage = 'signoff' WHERE id = ? AND stage = 'prod'", array($order_id))->rowCount()) {
        order_log($order_id, 'Every piece is packed: waiting for the supervisor to sign off');
        return true;
    }
    return false;
}

/** Put the packed pieces that are not loaded yet on a vehicle. Returns the load number, or '' when there was nothing to load. */
function prod_make_load($order, $piece_ids, $vehicle, $driver, $note)
{
    global $USER;
    $where = 'order_id = ? AND load_id IS NULL AND station >= ' . prod_last();
    $par = array($order['id']);
    if ($piece_ids) {
        $where .= ' AND id IN (' . implode(',', array_map('intval', $piece_ids)) . ')';
    }
    if (!val("SELECT COUNT(*) FROM order_pieces WHERE $where", $par)) {
        return '';
    }
    $no = next_no('load');
    $lid = insert('order_loads', array('order_id' => $order['id'], 'load_no' => $no, 'vehicle_no' => $vehicle, 'driver' => $driver, 'note' => $note, 'dispatched_at' => date('Y-m-d H:i:s'), 'by_name' => $USER['name']));
    $n = q("UPDATE order_pieces SET load_id = ? WHERE $where", array_merge(array($lid), $par))->rowCount();
    $left = (int) val('SELECT COUNT(*) FROM order_pieces WHERE order_id = ? AND load_id IS NULL', array($order['id']));
    order_log($order['id'], 'Load ' . $no . ' left in ' . $vehicle . ' with ' . $n . ' piece' . ($n === 1 ? '' : 's') . ($left ? ' · ' . $left . ' still to send' : '') . ($note !== '' ? ' · ' . $note : ''));
    if (!$left) {
        q("UPDATE orders SET stage = 'transit', dispatched_at = NOW(), vehicle_no = ?, driver = ? WHERE id = ? AND stage = 'dispatch'", array($vehicle, $driver, $order['id']));
    }
    return $no;
}

/** When every piece has been received at the site the order is delivered. */
function prod_check_delivered($order_id)
{
    $r = row("SELECT COUNT(*) AS n, SUM(site_status = 'ok') AS ok FROM order_pieces WHERE order_id = ?", array($order_id));
    if ($r['n'] > 0 && (int) $r['n'] === (int) $r['ok'] && q("UPDATE orders SET stage = 'done', delivered_at = NOW() WHERE id = ? AND stage = 'transit'", array($order_id))->rowCount()) {
        order_log($order_id, 'Every piece received at the site: delivered');
        return true;
    }
    return false;
}

function prod_bar($pct)
{
    return '<span style="display:inline-block;width:110px;height:8px;border-radius:6px;background:#eceee8;overflow:hidden;vertical-align:middle"><span style="display:block;height:100%;width:' . (int) $pct . '%;background:var(--green)"></span></span> <b>' . (int) $pct . '%</b>';
}
