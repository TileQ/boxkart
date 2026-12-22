<?php
/**
 * Boxkart · Fixio technician app: every step a technician, supervisor or quality inspector can take (JSON)
 *   go at loc     start the trip, reached the site, share the location     work    start the work
 *   chk           tick the checklist            proof   before / after photos and video         day     today's update with photos
 *   send          send for quality check or ask the customer to approve     qc      pass, or send back for rework
 *   otp           complete the job with the customer's completion code
 *   att_in att_out  check in at the site of a job, and out again (site labour attendance)
 * A person reaches only the jobs they are on, and each step only in the status the HTML allows it.
 */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

function fxt_out($a)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a);
    exit;
}
function fxt_bad($m)
{
    fxt_out(array('ok' => false, 'msg' => $m));
}
$T = fxt_me();
if (!$T) {
    http_response_code(403);
    fxt_bad('Sign in first.');
}
if (!is_post()) {
    redirect('fxt.php');
}
$op = post('op');
/* ---------- site attendance: check in at a job, check out ---------- */
if ($op === 'att_in' || $op === 'att_out') {
    if (!lab_ready()) {
        fxt_bad('Site attendance is not set up yet.');
    }
    if ($op === 'att_in') {
        $j = fxt_job($T, (int) post('id'));
        if (!$j || in_array($j['status'], array('completed', 'closed'), true)) {
            fxt_bad('That job is not open for you.');
        }
        $r = lab_in('fx', $T['id'], 'fx', $j['id'], $j['wo_no'], lab_geo());
        if ($r[0]) {
            fx_log($j['id'], 'Checked in at the site' . (lab_geo()[0] === null ? ' (location not shared)' : ''), $T['name']);
        }
    } else {
        $e = row("SELECT * FROM site_att WHERE id = ? AND who_kind = 'fx' AND who_id = ?", array((int) preg_replace('/\D/', '', post('att')), $T['id']));
        $r = lab_out($e, lab_geo());
        if ($r[0] && $e['job_kind'] === 'fx') {
            fx_log($e['job_id'], 'Checked out of the site', $T['name']);
        }
    }
    if (!$r[0]) {
        fxt_bad($r[1]);
    }
    fxt_out(array('ok' => true, 'say' => $r[1]));
}
$o = fxt_job($T, (int) post('id'));
if (!$o) {
    fxt_bad('That job is not yours.');
}
$id = (int) $o['id'];
$st = $o['status'];
$isT = (int) $o['tech_id'] === (int) $T['id'] || (int) $o['sup_id'] === (int) $T['id'];
$isQ = (int) $o['qc_id'] === (int) $T['id'];
$who = $T['name'];
$txt = function ($k, $n) {
    return mb_substr(trim(preg_replace('/\s+/', ' ', isset($_POST[$k]) ? (string) $_POST[$k] : '')), 0, $n);
};
$checks = fx_checks();
$has = function ($kind) use ($id) {
    return (int) val('SELECT COUNT(*) FROM fx_files WHERE order_id = ? AND kind = ?', array($id, $kind));
};

/* ---------- the trip and the location ---------- */
if (in_array($op, array('go', 'at', 'loc'), true)) {
    $need = array('go' => array('new', 'confirmed', 'scheduled', 'assigned', 'hold'), 'at' => array('enroute'), 'loc' => array('enroute'));
    if (!$isT || !in_array($st, $need[$op], true)) {
        fxt_bad('That step is not open on this job now.');
    }
    $label = $op === 'go' ? 'Started the trip' : ($op === 'at' ? 'Reached the site' : 'Location shared');
    $lat = post('lat');
    $lng = post('lng');
    $got = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;
    if ($got) {
        insert('fx_track', array('order_id' => $id, 'label' => $label, 'lat' => round((float) $lat, 5), 'lng' => round((float) $lng, 5), 'acc' => max(0, min(100000, (int) post('acc'))), 'by_name' => $who));
    }
    if ($op !== 'loc') {
        update('fx_orders', array('status' => $op === 'go' ? 'enroute' : 'onsite'), 'id = ?', array($id));
    }
    fx_log($id, $label . ($got ? '' : ' (location not shared)'), $who);
    fxt_out(array('ok' => true, 'say' => $op === 'go' ? 'Trip started. The customer can see you are on the way.' : ($op === 'loc' ? 'Location shared.' : '')));
}
if ($op === 'work') {
    if (!$isT || $st !== 'onsite') {
        fxt_bad('That step is not open on this job now.');
    }
    update('fx_orders', array('status' => 'working', 'work_start_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
    fx_log($id, 'Work started', $who);
    fxt_out(array('ok' => true, 'say' => 'Add before photos now, then after photos when you finish.'));
}
/* ---------- checklist ---------- */
if ($op === 'chk') {
    $i = (int) post('i');
    if (!$isT || $st !== 'working' || !isset($checks[$i]) || !ctype_digit(post('i'))) {
        fxt_bad('The checklist is open only while the work is on.');
    }
    $cur = array_map('intval', array_filter(explode('|', (string) $o['checks']), 'strlen'));
    $cur = array_values(array_diff($cur, array($i)));
    if (post('on') === '1') {
        $cur[] = $i;
    }
    sort($cur);
    update('fx_orders', array('checks' => implode('|', $cur)), 'id = ?', array($id));
    fxt_out(array('ok' => true));
}
/* ---------- photo and video proof ---------- */
if ($op === 'proof') {
    $kind = post('kind');
    if (!in_array($kind, array('before', 'after', 'video'), true) || !in_array($st, array('onsite', 'working', 'qc'), true)) {
        fxt_bad('Proof can be added while the team is at the site.');
    }
    $files = json_decode(isset($_POST['files']) ? (string) $_POST['files'] : '', true);
    $n = 0;
    foreach (is_array($files) ? array_slice($files, 0, $kind === 'video' ? 1 : 12) : array() as $f) {
        if (!isset($f['data'])) {
            continue;
        }
        if ($has($kind) >= ($kind === 'video' ? 4 : 40)) {
            fxt_bad('This job already has many files here.');
        }
        $r = fx_file_keep_data($id, null, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $who, $kind === 'video' ? array('mp4', 'mov', 'webm') : array('jpg', 'jpeg', 'png', 'webp'));
        if (!$r[0]) {
            fxt_bad($r[1]);
        }
        q('UPDATE fx_files SET kind = ? WHERE id = ?', array($kind, $r[0]));
        $n++;
    }
    if (!$n) {
        fxt_bad('The file did not arrive.');
    }
    fx_log($id, $n . ' ' . ($kind === 'video' ? 'video' : $kind . ' photo' . ($n > 1 ? 's' : '')) . ' added', $who);
    fxt_out(array('ok' => true, 'say' => 'Added.'));
}
/* ---------- today's update ---------- */
if ($op === 'day') {
    $dt = date_or_null(post('date'));
    $done = $txt('done', 500);
    if (!$isT || in_array($st, array('completed', 'cancelled'), true)) {
        fxt_bad('A day update cannot be posted on this job now.');
    }
    if (!$dt || $dt > today()) {
        fxt_bad('Pick today or an earlier date.');
    }
    if (mb_strlen($done) < 6) {
        fxt_bad('Write the work done today.');
    }
    $files = json_decode(isset($_POST['photos']) ? (string) $_POST['photos'] : '', true);
    $files = is_array($files) ? array_slice($files, 0, 12) : array();
    if (!$files) {
        fxt_bad('Add at least one work in progress photo.');
    }
    $pct = max(0, min(100, (int) post('pct')));
    $rowd = array('done' => $done, 'pct' => $pct, 'crew' => max(0, min(100, (int) post('crew'))), 'issues' => $txt('issue', 300), 'tomorrow' => $txt('next', 300));
    $pr = row('SELECT * FROM fx_progress WHERE order_id = ? AND pdate = ? ORDER BY id DESC LIMIT 1', array($id, $dt));
    if ($pr) {
        update('fx_progress', $rowd, 'id = ?', array($pr['id']));
        $prid = (int) $pr['id'];
        $dayNo = (int) $pr['day_no'];
    } else {
        $dayNo = 1 + (int) val('SELECT COUNT(DISTINCT pdate) FROM fx_progress WHERE order_id = ? AND pdate < ?', array($id, $dt));
        $prid = insert('fx_progress', $rowd + array('order_id' => $id, 'pdate' => $dt, 'day_no' => $dayNo, 'by_name' => $who));
    }
    foreach ($files as $f) {
        if (isset($f['data'])) {
            $r = fx_file_keep_data($id, $prid, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $who, array('jpg', 'jpeg', 'png', 'webp'));
            if (!$r[0]) {
                fxt_bad($r[1]);
            }
        }
    }
    if (in_array($st, array('scheduled', 'assigned', 'onsite'), true)) {
        update('fx_orders', array('status' => 'working'), 'id = ?', array($id));
    }
    fx_log($id, 'Day ' . $dayNo . ' update: ' . $pct . '% done · ' . mb_substr($done, 0, 80), $who);
    fxt_out(array('ok' => true, 'say' => 'Day ' . $dayNo . ' update posted. The customer can see it.'));
}
/* ---------- hand over: quality check, or the customer's approval ---------- */
if ($op === 'send') {
    if (!$isT || $st !== 'working') {
        fxt_bad('That step is not open on this job now.');
    }
    if (!$has('before') || !$has('after')) {
        fxt_bad('Add at least one before photo and one after photo.');
    }
    if (count(array_filter(explode('|', (string) $o['checks']), 'strlen')) < count($checks)) {
        fxt_bad('Tick every checklist item first.');
    }
    $qc = (bool) $o['qc_id'];
    update('fx_orders', array('status' => $qc ? 'qc' : 'approval', 'work_end_at' => date('Y-m-d H:i:s'), 'otp_fails' => 0), 'id = ?', array($id));
    fx_log($id, $qc ? 'Sent for quality check' : 'Waiting for customer approval', $who);
    fxt_out(array('ok' => true, 'say' => $qc ? 'Sent to the quality inspector.' : 'Ask the customer to check the work and give you the completion code.'));
}
if ($op === 'qc') {
    if (!$isQ || $st !== 'qc') {
        fxt_bad('This job is not waiting for your quality check.');
    }
    $list = fx_qc();
    $ticks = array_values(array_unique(array_filter(array_map('intval', array_filter(explode(',', post('ticks')), 'strlen')), function ($i) use ($list) {
        return isset($list[$i]);
    })));
    $ok = post('ok') === '1';
    if ($ok && count($ticks) < count($list)) {
        fxt_bad('Tick every item to pass, or send it back for rework.');
    }
    $notes = $txt('notes', 300);
    update('fx_orders', array('status' => $ok ? 'approval' : 'working', 'qc_checks' => implode('|', $ticks), 'qc_ok' => $ok ? 1 : 0, 'qc_notes' => $notes, 'qc_at' => date('Y-m-d H:i:s'), 'qc_by' => $T['id'], 'otp_fails' => 0), 'id = ?', array($id));
    fx_log($id, $ok ? 'Quality check passed' : 'Quality check: rework asked' . ($notes !== '' ? ' — ' . $notes : ''), $who);
    fxt_out(array('ok' => true, 'say' => $ok ? 'Passed. The customer can now approve.' : 'Sent back to the technician.'));
}
/* ---------- the customer's completion code ---------- */
if ($op === 'otp') {
    if ($st !== 'approval') {
        fxt_bad('This job is not waiting for the customer\'s approval.');
    }
    if ((int) $o['otp_fails'] >= 5) {
        fxt_bad('Too many wrong codes. Ask the customer to approve on their Fixio page, or call the Fixio office.');
    }
    $code = preg_replace('/\D/', '', post('otp'));
    if ($code === '' || $o['approve_code'] === '' || !hash_equals((string) $o['approve_code'], $code)) {
        q('UPDATE fx_orders SET otp_fails = otp_fails + 1 WHERE id = ?', array($id));
        fxt_bad('That code does not match. Ask the customer to check the code in their Fixio page.');
    }
    update('fx_orders', array('status' => 'completed', 'completed_at' => date('Y-m-d H:i:s'), 'warranty_months' => (int) setting('fx_warranty_months', 12), 'approval' => 'Completion code given to ' . $who, 'approved_by' => 'otp', 'otp_fails' => 0), 'id = ?', array($id));
    fx_log($id, 'Customer approved with the completion code', $who);
    log_activity('Fixio work order completed', $o['wo_no'], $who);
    fxt_out(array('ok' => true, 'close' => 1, 'say' => 'Job complete. Thank you!'));
}
fxt_bad('Unknown request.');
