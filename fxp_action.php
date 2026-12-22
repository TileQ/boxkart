<?php
/**
 * Boxkart · Fixio partner app: everything a sub-contractor firm can send (JSON)
 *   acc dec     accept or decline an offer        day     today's update with photos       done    our work is complete
 *   claim       extra work, with a photo or bill  prof    tax and payment details
 * A firm reaches only work offered or given to it. Amounts agreed and paid are Boxkart's to set; none is taken from the browser.
 */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

function fxs_out($a)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a);
    exit;
}
function fxs_bad($m)
{
    fxs_out(array('ok' => false, 'msg' => $m));
}
$S = fxp_sub();
if (!$S || (isset($_SESSION['fxpseen']) && time() - $_SESSION['fxpseen'] > SESSION_IDLE_MINUTES * 60)) {
    http_response_code(403);
    fxs_bad('Sign in first.');
}
$_SESSION['fxpseen'] = time();
if (!is_post()) {
    redirect('fxp.php');
}
$op = post('op');
$who = 'Fixio partner';
$firm = $S['firm'];
$txt = function ($k, $n) {
    return mb_substr(trim(preg_replace('/\s+/', ' ', isset($_POST[$k]) ? (string) $_POST[$k] : '')), 0, $n);
};

/* ---------- tax and payment details ---------- */
if ($op === 'prof') {
    $gst = mb_strtoupper($txt('gstin', 15));
    $ifsc = mb_strtoupper($txt('ifsc', 11));
    $email = $txt('email', 80);
    if ($gst !== '' && !preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gst)) {
        fxs_bad('That GSTIN is not in the right format.');
    }
    if ($ifsc !== '' && !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
        fxs_bad('That IFSC is not in the right format.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fxs_bad('Check the email address.');
    }
    update('fx_subs', array('gstin' => $gst, 'pan' => mb_strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $txt('pan', 10))), 'email' => $email, 'bank_name' => $txt('bname', 60), 'bank_acc' => mb_substr(preg_replace('/[^0-9A-Za-z]/', '', post('bacc')), 0, 20), 'bank_ifsc' => $ifsc, 'upi' => $txt('upi', 60)), 'id = ?', array($S['id']));
    log_activity('Fixio partner changed tax and payment details', $S['login_id'], $firm);
    fxs_out(array('ok' => true, 'say' => 'Saved.'));
}

/* ---------- everything else is about one piece of work of this firm ---------- */
$j = row("SELECT j.*, o.status AS wo_status, o.wo_no FROM fx_sub_jobs j JOIN fx_orders o ON o.id = j.order_id WHERE j.order_id = ? AND j.sub_id = ? AND j.status NOT IN ('withdrawn', 'declined') ORDER BY j.id DESC LIMIT 1", array((int) post('id'), $S['id']));
if (!$j || $j['wo_status'] === 'cancelled') {
    fxs_bad('That work is not yours.');
}
$oid = (int) $j['order_id'];
$open = !in_array($j['wo_status'], array('completed', 'cancelled'), true);

if ($op === 'acc' || $op === 'dec') {
    if ($j['status'] !== 'offered') {
        fxs_bad('This offer is not waiting for your answer.');
    }
    if ($op === 'acc') {
        q("UPDATE fx_sub_jobs SET status = 'accepted', decided_at = NOW() WHERE id = ? AND status = 'offered'", array($j['id']));
        q("UPDATE fx_orders SET status = 'assigned' WHERE id = ? AND status IN ('new', 'confirmed', 'scheduled')", array($oid));
        fx_log($oid, 'Sub-contractor ' . $firm . ' accepted the work', $who);
        fxs_out(array('ok' => true, 'say' => 'Accepted. The site details are below.'));
    }
    $why = in_array(post('why'), array('Crew not free on these dates', 'Amount too low', 'Too far', 'Not our kind of work', 'Other'), true) ? post('why') : 'Other';
    q("UPDATE fx_sub_jobs SET status = 'declined', note = ?, decided_at = NOW() WHERE id = ? AND status = 'offered'", array($why, $j['id']));
    fx_log($oid, 'Sub-contractor ' . $firm . ' declined: ' . $why, $who);
    fxs_out(array('ok' => true, 'close' => 1, 'say' => 'Declined. Boxkart has been told.'));
}
if ($op === 'day') {
    $dt = date_or_null(post('date'));
    $done = $txt('done', 500);
    if ($j['status'] !== 'accepted' || !$open) {
        fxs_bad('A day update cannot be posted on this work now.');
    }
    if (!$dt || $dt > today()) {
        fxs_bad('Pick today or an earlier date.');
    }
    if (mb_strlen($done) < 6) {
        fxs_bad('Write the work done today.');
    }
    $files = json_decode(isset($_POST['photos']) ? (string) $_POST['photos'] : '', true);
    $files = is_array($files) ? array_slice($files, 0, 12) : array();
    if (!$files) {
        fxs_bad('Add at least one work in progress photo.');
    }
    $pct = max(0, min(100, (int) post('pct')));
    $rowd = array('done' => $done, 'pct' => $pct, 'crew' => max(0, min(100, (int) post('crew'))), 'issues' => $txt('issue', 300), 'tomorrow' => $txt('next', 300));
    $pr = row('SELECT * FROM fx_progress WHERE order_id = ? AND pdate = ? ORDER BY id DESC LIMIT 1', array($oid, $dt));
    if ($pr) {
        update('fx_progress', $rowd, 'id = ?', array($pr['id']));
        $prid = (int) $pr['id'];
        $dayNo = (int) $pr['day_no'];
    } else {
        $dayNo = 1 + (int) val('SELECT COUNT(DISTINCT pdate) FROM fx_progress WHERE order_id = ? AND pdate < ?', array($oid, $dt));
        $prid = insert('fx_progress', $rowd + array('order_id' => $oid, 'pdate' => $dt, 'day_no' => $dayNo, 'by_name' => mb_substr($firm . ' (Fixio partner)', 0, 100)));
    }
    $n = 0;
    foreach ($files as $f) {
        if (isset($f['data'])) {
            $r = fx_file_keep_data($oid, $prid, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $firm, array('jpg', 'jpeg', 'png', 'webp'));
            if (!$r[0]) {
                fxs_bad($r[1]);
            }
            $n++;
        }
    }
    q("UPDATE fx_orders SET status = 'working' WHERE id = ? AND status IN ('scheduled', 'assigned', 'onsite', 'new', 'confirmed')", array($oid));
    fx_log($oid, 'Day ' . $dayNo . ' update: ' . $pct . '% done · ' . $n . ' ' . ($n === 1 ? 'photo' : 'photos') . ($rowd['issues'] !== '' ? ' · issue: ' . $rowd['issues'] : ''), $who);
    fxs_out(array('ok' => true, 'say' => 'Day ' . $dayNo . ' update posted. The client and Boxkart can see it.'));
}
if ($op === 'done') {
    if ($j['status'] !== 'accepted' || !$open) {
        fxs_bad('This work is not open.');
    }
    if (!(int) val('SELECT COUNT(*) FROM fx_progress WHERE order_id = ?', array($oid))) {
        fxs_bad('Post at least one daily update with photos first.');
    }
    q("UPDATE fx_sub_jobs SET status = 'complete', done_at = NOW() WHERE id = ? AND status = 'accepted'", array($j['id']));
    q("UPDATE fx_orders SET status = 'qc' WHERE id = ? AND status IN ('assigned', 'enroute', 'onsite', 'working', 'scheduled')", array($oid));
    fx_log($oid, 'Sub-contractor ' . $firm . ' marked the work complete; Boxkart quality check next', $who);
    fxs_out(array('ok' => true, 'say' => 'Marked complete. Boxkart checks the work next.'));
}
if ($op === 'claim') {
    $t = $txt('t', 160);
    $amt = round(num(post('amt')));
    if (!in_array($j['status'], array('accepted', 'complete'), true)) {
        fxs_bad('Extra work can be claimed on work you have accepted and Boxkart has not closed.');
    }
    if (mb_strlen($t) < 3 || $amt <= 0 || $amt > 5000000) {
        fxs_bad('Write the extra work and the amount.');
    }
    if ((int) val("SELECT COUNT(*) FROM fx_claims WHERE sub_job_id = ? AND status = 'Claimed'", array($j['id'])) >= 5) {
        fxs_bad('Five claims are already waiting for Boxkart.');
    }
    $cid = insert('fx_claims', array('sub_job_id' => $j['id'], 'note' => $t, 'amount' => $amt));
    $files = json_decode(isset($_POST['files']) ? (string) $_POST['files'] : '', true);
    foreach (is_array($files) ? array_slice($files, 0, 4) : array() as $f) {
        if (isset($f['data'])) {
            $r = fx_file_keep_data($oid, null, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $firm);
            if ($r[0]) {
                q('UPDATE fx_files SET claim_id = ? WHERE id = ?', array($cid, $r[0]));
            }
        }
    }
    fx_log($oid, $firm . ' claimed extra work: ' . $t . ' · ₹' . number_format($amt), $who);
    fxs_out(array('ok' => true, 'say' => 'Claim sent. Boxkart approves or rejects it.'));
}
fxs_bad('Unknown request.');
