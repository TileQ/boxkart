<?php
/** Boxkart · Attendance · check in and check out for the day (from the top bar of every page) */
require __DIR__ . '/includes/init.php';
csrf_check();
header('Content-Type: application/json');
if (!is_post() || !att_ready()) {
    echo json_encode(array('ok' => false, 'msg' => 'Attendance is not set up yet.'));
    exit;
}
$do = post('do');
$today = date('Y-m-d');
$geo = function ($k) {
    $v = post($k);
    return is_numeric($v) ? (float) $v : null;
};
$lat = $geo('lat');
$lng = $geo('lng');
if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
    $lat = null;
    $lng = null;
}
$acc = $lat !== null && is_numeric(post('acc')) ? max(0, min(100000, (int) post('acc'))) : null;
$mine = row('SELECT * FROM att_days WHERE user_id = ? AND att_date = ?', array($USER['id'], $today));
if ($do === 'in') {
    if ($mine) {
        echo json_encode(array('ok' => false, 'msg' => 'You checked in at ' . substr($mine['in_at'], 11, 5) . ' today.'));
        exit;
    }
    insert('att_days', array('user_id' => $USER['id'], 'att_date' => $today, 'in_at' => date('Y-m-d H:i:s'), 'in_lat' => $lat, 'in_lng' => $lng, 'in_acc' => $acc));
    echo json_encode(array('ok' => true, 'msg' => 'Checked in at ' . date('H:i') . ($lat === null ? '. The place was not saved.' : '.')));
    exit;
}
if ($do === 'out') {
    if (!$mine) {
        echo json_encode(array('ok' => false, 'msg' => 'Check in first.'));
        exit;
    }
    if ($mine['out_at']) {
        echo json_encode(array('ok' => false, 'msg' => 'You checked out at ' . substr($mine['out_at'], 11, 5) . ' today.'));
        exit;
    }
    q('UPDATE att_days SET out_at = ?, out_lat = ?, out_lng = ?, out_acc = ?, note = ? WHERE id = ?', array(date('Y-m-d H:i:s'), $lat, $lng, $acc, mb_substr(post('note'), 0, 200), $mine['id']));
    echo json_encode(array('ok' => true, 'msg' => 'Checked out at ' . date('H:i') . '. ' . att_hm(att_hours($mine['in_at'], date('Y-m-d H:i:s'))) . ' today.'));
    exit;
}
echo json_encode(array('ok' => false, 'msg' => 'Not understood.'));
