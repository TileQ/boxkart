<?php
/** Boxkart · Dispatch · send a load */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('dispatch.php');
}
$o = order_get((int) post('id'));
if (!$o || $o['stage'] !== 'dispatch') {
    flash('warn', 'That order is not ready to dispatch.');
    redirect('dispatch.php');
}
$back = 'dispatch.php?order=' . $o['id'];
$veh = mb_strtoupper(mb_substr(post('vehicle_no'), 0, 30));
$reason = mb_substr(post('reason'), 0, 200);
$bal = $o['total'] - $o['paid'];
$ids = isset($_POST['pid']) && is_array($_POST['pid']) ? array_map('intval', $_POST['pid']) : array();
if ($veh === '' || !$ids) {
    flash('err', 'Tick the pieces and enter the vehicle number.');
    redirect($back);
}
if ($bal > 0.5 && (!is_office() || $reason === '')) {
    flash('err', 'The balance of ' . money($bal) . ' is not in. Only the office can load without it, with a reason.');
    redirect($back);
}
$pdo = db();
$pdo->beginTransaction();
$note = trim(mb_substr(post('note'), 0, 200) . ($bal > 0.5 ? ' · balance ' . money($bal) . ' still due: ' . $reason : ''), ' ·');
$no = prod_make_load($o, $ids, $veh, mb_substr(post('driver'), 0, 80), $note);
$pdo->commit();
if ($no === '') {
    flash('warn', 'Those pieces are already loaded.');
    redirect($back);
}
log_activity('Load dispatched', $no, $o['order_no'] . ' · ' . $veh);
flash('ok', 'Load ' . $no . ' left in ' . $veh . '.');
redirect('dispatch_note.php?id=' . (int) val('SELECT id FROM order_loads WHERE load_no = ?', array($no)));
