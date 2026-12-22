<?php
/** Boxkart · Site work · receive pieces, report short or damaged ones, mark boxes fixed */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('site_work.php');
}
$do = post('do');
$o = order_get((int) post('id'));
if (!$o || !in_array($o['stage'], array('transit', 'done'), true)) {
    redirect('site_work.php');
}
$back = 'site_work.php?order=' . $o['id'];
$ids = isset($_POST['pid']) && is_array($_POST['pid']) ? array_map('intval', $_POST['pid']) : array();
if (!$ids) {
    flash('err', 'Tick the pieces first.');
    redirect($back);
}
$in = ' AND load_id IS NOT NULL AND id IN (' . implode(',', $ids) . ')';
if ($do === 'ok') {
    $n = q("UPDATE order_pieces SET site_status = 'ok' WHERE order_id = ? AND site_status <> 'ok' $in", array($o['id']))->rowCount();
    // a load is received when none of its pieces is still on the road
    q("UPDATE order_loads l SET l.received_at = NOW(), l.received_by = ? WHERE l.order_id = ? AND l.received_at IS NULL AND NOT EXISTS (SELECT 1 FROM order_pieces p WHERE p.load_id = l.id AND p.site_status = '')", array($USER['name'], $o['id']));
    order_log($o['id'], $n . ' piece' . ($n === 1 ? '' : 's') . ' received at the site');
    flash('ok', $n . ' piece' . ($n === 1 ? '' : 's') . ' received.');
    if (prod_check_delivered($o['id'])) {
        flash('ok', $o['order_no'] . ' is delivered.');
        log_activity('Order delivered', $o['order_no']);
    }
} elseif ($do === 'fixed') {
    $n = q("UPDATE order_pieces SET fixed_at = NOW() WHERE order_id = ? AND site_status = 'ok' AND fixed_at IS NULL $in", array($o['id']))->rowCount();
    order_log($o['id'], $n . ' piece' . ($n === 1 ? '' : 's') . ' fixed at the site');
    flash($n ? 'ok' : 'warn', $n ? $n . ' piece' . ($n === 1 ? '' : 's') . ' marked fixed.' : 'Only pieces that were received can be marked fixed.');
} elseif ($do === 'report') {
    $kind = post('kind') === 'damaged' ? 'damaged' : 'short';
    $note = mb_substr(post('note'), 0, 300);
    $n = 0;
    foreach (rows("SELECT id, code FROM order_pieces WHERE order_id = ? $in", array($o['id'])) as $p) {
        q('UPDATE order_pieces SET site_status = ?, fixed_at = NULL WHERE id = ?', array($kind, $p['id']));
        insert('order_problems', array('order_id' => $o['id'], 'piece_id' => $p['id'], 'place' => 'site', 'kind' => $kind === 'short' ? 'Short at site' : 'Damaged at site', 'note' => $note, 'raised_by' => $USER['name']));
        $n++;
    }
    order_log($o['id'], $n . ' piece' . ($n === 1 ? '' : 's') . ' reported ' . $kind . ' at the site' . ($note !== '' ? ' · ' . $note : ''));
    flash('ok', $n . ' piece' . ($n === 1 ? '' : 's') . ' reported. The office sees it under Problems.');
}
redirect($back);
