<?php
/**
 * Boxkart · Production · every save
 *   plan      planned dates and priority         scan     move one piece on by its label
 *   advance   move the ticked pieces one station undo     back one station (supervisor)
 *   recut     back to Cutting                    problem  report a problem      close   answer and close a problem
 *   pack      give package numbers and mark packed
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('prod_update.php');
}
$do = post('do');
$last = prod_last();
$st = prod_stations();
$stamp = array(date('Y-m-d H:i:s'), $USER['name']);

if ($do === 'plan') {
    $pr = isset($_POST['priority']) && is_array($_POST['priority']) ? $_POST['priority'] : array();
    foreach ($pr as $oid => $p) {
        q("UPDATE orders SET priority = ?, plan_start = ?, plan_end = ? WHERE id = ? AND stage IN ('pay', 'design', 'prod')", array(in_array($p, array('Normal', 'High', 'Urgent'), true) ? $p : 'Normal',
            date_or_null(isset($_POST['plan_start'][$oid]) ? $_POST['plan_start'][$oid] : ''), date_or_null(isset($_POST['plan_end'][$oid]) ? $_POST['plan_end'][$oid] : ''), (int) $oid));
    }
    log_activity('Production plan saved');
    flash('ok', 'Plan saved.');
    redirect('prod_plan.php');
}

if ($do === 'scan') {
    $code = mb_strtoupper(trim(post('code')));
    $p = row("SELECT p.*, o.stage, o.order_no FROM order_pieces p JOIN orders o ON o.id = p.order_id WHERE p.code = ?", array($code));
    if (!$p) {
        flash('err', 'No piece has the label ' . $code . '.');
    } elseif ($p['stage'] !== 'prod') {
        flash('warn', $code . ' belongs to ' . $p['order_no'] . ', which is not in production.');
    } elseif ($p['station'] >= $last) {
        flash('warn', $code . ' is already packed.');
    } else {
        q('UPDATE order_pieces SET station = station + 1, updated_at = ?, updated_by = ? WHERE id = ? AND station = ?', array($stamp[0], $stamp[1], $p['id'], $p['station']));
        flash('ok', $code . ': ' . $st[$p['station'] + 1] . ' done.');
        if (prod_check_ready($p['order_id'])) {
            flash('ok', $p['order_no'] . ' is fully packed. The supervisor signs it off next.');
        }
    }
    redirect('prod_update.php');
}

if ($do === 'close') {
    $pr = row('SELECT * FROM order_problems WHERE id = ?', array((int) post('pid')));
    if ($pr && $pr['status'] === 'Open' && is_office()) {
        q("UPDATE order_problems SET status = 'Closed', answer = ?, closed_by = ?, closed_at = NOW() WHERE id = ?", array(mb_substr(post('answer'), 0, 300), $USER['name'], $pr['id']));
        order_log($pr['order_id'], 'Problem closed: ' . $pr['kind'] . (post('answer') !== '' ? ' · ' . mb_substr(post('answer'), 0, 200) : ''));
        flash('ok', 'Problem closed.');
    }
    redirect('prod_problems.php');
}

$id = (int) post('id');
$o = order_get($id);
if (!$o) {
    redirect('prod_update.php');
}
$back = $do === 'pack' ? 'packing.php?order=' . $id : 'prod_order.php?id=' . $id;
$ids = array();
foreach (isset($_POST['pid']) && is_array($_POST['pid']) ? $_POST['pid'] : array() as $v) {
    $ids[] = (int) $v;
}
$in = $ids ? ' AND id IN (' . implode(',', $ids) . ')' : ' AND 1 = 0';

if ($do === 'problem') {
    $note = mb_substr(post('note'), 0, 300);
    if ($note === '') {
        flash('err', 'Say what is wrong.');
        redirect($back);
    }
    $kind = mb_substr(post('kind'), 0, 30);
    $pid = $ids ? $ids : array(null);
    foreach ($pid as $x) {
        insert('order_problems', array('order_id' => $id, 'piece_id' => $x && val('SELECT COUNT(*) FROM order_pieces WHERE id = ? AND order_id = ?', array($x, $id)) ? $x : null, 'place' => 'factory', 'kind' => $kind, 'note' => $note, 'raised_by' => $USER['name']));
    }
    order_log($id, 'Factory problem reported: ' . $kind . ' · ' . $note);
    flash('ok', 'Problem reported. The office sees it under Problems and in Alerts.');
    redirect($back);
}
if ($o['stage'] !== 'prod') {
    flash('warn', $o['order_no'] . ' is not in production.');
    redirect($back);
}
if (!$ids) {
    flash('err', 'Tick the pieces first.');
    redirect($back);
}
if ($do === 'advance') {
    $n = q("UPDATE order_pieces SET station = station + 1, updated_at = ?, updated_by = ? WHERE order_id = ? AND station < ? $in", array($stamp[0], $stamp[1], $id, $last))->rowCount();
    flash('ok', $n . ' piece' . ($n === 1 ? '' : 's') . ' moved one station on.');
} elseif ($do === 'undo') {
    if (!is_office() && !$USER['is_supervisor']) {
        flash('err', 'Only a supervisor can undo a step.');
        redirect($back);
    }
    $n = q("UPDATE order_pieces SET station = station - 1, updated_at = ?, updated_by = ? WHERE order_id = ? AND station > 0 AND load_id IS NULL $in", array($stamp[0], $stamp[1], $id))->rowCount();
    order_log($id, $n . ' piece' . ($n === 1 ? '' : 's') . ' moved back one station');
    flash('ok', $n . ' piece' . ($n === 1 ? '' : 's') . ' moved back one station.');
} elseif ($do === 'recut') {
    $n = q("UPDATE order_pieces SET station = 1, recuts = recuts + 1, package_no = '', updated_at = ?, updated_by = ? WHERE order_id = ? AND load_id IS NULL $in", array($stamp[0], $stamp[1], $id))->rowCount();
    order_log($id, 'Recut raised for ' . $n . ' piece' . ($n === 1 ? '' : 's') . (post('note') !== '' ? ' · ' . mb_substr(post('note'), 0, 200) : ''));
    flash('ok', $n . ' piece' . ($n === 1 ? '' : 's') . ' sent back to Cutting.');
} elseif ($do === 'pack') {
    $pk = mb_strtoupper(mb_substr(post('package_no'), 0, 20));
    if ($pk === '') {
        flash('err', 'Enter the package number.');
        redirect($back);
    }
    $n = q("UPDATE order_pieces SET station = ?, package_no = ?, updated_at = ?, updated_by = ? WHERE order_id = ? AND station >= ? AND load_id IS NULL $in", array($last, $pk, $stamp[0], $stamp[1], $id, $last - 1))->rowCount();
    flash('ok', $n . ' piece' . ($n === 1 ? '' : 's') . ' packed in ' . $pk . '.');
}
if (prod_check_ready($id)) {
    flash('ok', $o['order_no'] . ' is fully packed. The supervisor signs it off next.');
    log_activity('Order fully packed', $o['order_no']);
}
redirect($back);
