<?php
/** Boxkart · Partner login · every save of the partner's app (JSON): accept, decline, start, files, measurements, QC checklist, submit, message to Boxkart. A partner can change only their own assignments. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

function ppa_out($a, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a);
    exit;
}
// who is working: a partner in their own login, or a Boxkart designer (office login) on work the office gave to them
$U = null;
$P = null;
if (post('as') === 'staff') {
    $U = current_user();
    if (!$U || !$U['is_active']) {
        ppa_out(array('ok' => false, 'msg' => 'Signed out.'), 401);
    }
} else {
    $P = partner_me();
    if (!$P || (isset($_SESSION['pnseen']) && time() - $_SESSION['pnseen'] > SESSION_IDLE_MINUTES * 60)) {
        ppa_out(array('ok' => false, 'msg' => 'Signed out.'), 401);
    }
    $_SESSION['pnseen'] = time();
}
if (!is_post() || post('do') !== 'job') {
    ppa_out(array('ok' => false, 'msg' => 'Unknown request.'));
}
$a = json_decode(isset($_POST['data']) ? (string) $_POST['data'] : '', true);
$j = is_array($a) ? row('SELECT * FROM partner_jobs WHERE id = ? AND ' . ($U ? 'user_id' : 'partner_id') . ' = ?', array(isset($a['phpId']) ? (int) $a['phpId'] : 0, $U ? $U['id'] : $P['id'])) : null;
if (!$j) {
    ppa_out(array('ok' => false, 'msg' => 'That assignment is not yours.'));
}
$id = (int) $j['id'];
$me = $U ? $U['name'] : $P['name'];
$said = array();
$out = array('ok' => true, 'files' => array());
$st = $j['status'];
$live = function ($s) {
    return in_array($s, array('accepted', 'progress', 'changes'), true);
};
$want = isset($a['st']) ? (string) $a['st'] : '';

// accept, decline, start
if ($st === 'open' && $want === 'cancelled' && !empty($a['declined'])) {
    update('partner_jobs', array('status' => 'declined'), 'id = ?', array($id));
    pjob_log_add($id, 'Declined by ' . $me, '', $me);
    ppa_out(array('ok' => true, 'say' => 'Declined. Boxkart reassigns it.'));
}
if ($st === 'open' && in_array($want, array('accepted', 'progress', 'submitted'), true)) {
    $st = 'accepted';
    pjob_log_add($id, 'Accepted by ' . $me, '', $me);
    $said[] = 'Accepted';
}
if ($st === 'accepted' && in_array($want, array('progress', 'submitted'), true)) {
    $st = 'progress';
    pjob_log_add($id, 'Work started', '', $me);
    $said[] = 'Work started';
}

if ($live($st)) {
    // files: the browser sends each new one as a data URL, already shrunk the way the HTML does it
    $n = 0;
    $design = 0;
    $kinds = array('photos' => 'jphoto', 'docs' => 'jdoc', 'design' => 'design');
    $have = (int) val('SELECT COUNT(*) FROM partner_files WHERE job_id = ?', array($id));
    foreach (isset($a['files']) && is_array($a['files']) ? array_slice($a['files'], 0, 12) : array() as $f) {
        if (!isset($f['k'], $f['id'], $f['data'], $kinds[$f['k']]) || !preg_match('#^data:[^;,]*;base64,(.+)$#s', (string) $f['data'], $m)) {
            continue;
        }
        if ($have + $n >= 60) {
            ppa_out(array('ok' => false, 'msg' => 'An assignment holds up to 60 files.'));
        }
        $bytes = base64_decode($m[1], true);
        $r = $bytes === false ? array(0, 'A file did not arrive whole.') : partner_file_keep($kinds[$f['k']], isset($f['name']) ? (string) $f['name'] : 'file', $bytes, null, $id, $me);
        if (!$r[0]) {
            ppa_out(array('ok' => false, 'msg' => $r[1]));
        }
        $out['files'][(string) $f['id']] = 'php' . $r[0];
        $n++;
        $design += $f['k'] === 'design' ? 1 : 0;
    }
    if ($n) {
        pjob_log_add($id, $n . ' file' . ($n === 1 ? '' : 's') . ' uploaded' . ($design === $n ? ' (design)' : ''), '', $me);
        $said[] = $n . ' file' . ($n === 1 ? '' : 's') . ' stored';
    }
    $rpType = in_array($j['jtype'], array('visit', 'design', 'inspect', 'docs'), true);
    // Step 1: the initial site measurement (locked once the Room Planner record exists)
    if ($rpType && isset($a['init']) && is_array($a['init']) && !(int) val('SELECT COUNT(*) FROM partner_job_rooms WHERE job_id = ?', array($id))) {
        $r = survey_engine_save($id, $a['init'], $me);
        if (!$r[0]) {
            ppa_out(array('ok' => false, 'msg' => $r[1]));
        }
        pjob_log_add($id, 'Initial site measurement saved: site conditions, ' . $r[2] . ' ' . ($r[2] === 1 ? 'room' : 'rooms') . ', ' . $r[3] . ' ' . ($r[3] === 1 ? 'work' : 'works'), '', $me);
        // site alerts from the saved answers (no lift, truck restricted, flooring not done and so on)
        $__sv = row('SELECT * FROM site_surveys WHERE job_id = ?', array($id));
        $__w = $__sv ? survey_alerts($__sv) : array();
        if ($__w) {
            alert_add(array('admin'), 'Site alerts · ' . $j['job_no'], mb_substr(implode('; ', $__w), 0, 220), 'partner_jobs.php?sel=' . (int) $id, 'Boxkart · Site alerts for ' . $j['job_no'] . ': ' . mb_substr(implode('; ', $__w), 0, 400));
        }
        $said[] = 'Initial site measurement saved';
        $st = 'progress';
    }
    // Step 2: the Room Planner record, the rooms drawn at the site
    if ($rpType && isset($a['rooms']) && is_array($a['rooms']) && $a['rooms']) {
        if (!(int) val('SELECT COUNT(*) FROM site_surveys s JOIN survey_rooms r ON r.survey_id = s.id WHERE s.job_id = ?', array($id))) {
            ppa_out(array('ok' => false, 'msg' => 'Save the initial site measurement (Step 1) first, then open the Room Planner.'));
        }
        $first = !$j['rp_at'];
        if (pjob_rooms_save($id, $a['rooms'], isset($a['room0']) ? (string) $a['room0'] : '')) {
            q('UPDATE partner_jobs SET rp_at = NOW() WHERE id = ?', array($id));
            if ($first) {
                pjob_log_add($id, 'Room Planner record started', '', $me);
            }
            $said[] = 'Room Planner record saved';
        }
    }
    // measurements: the new lines after the ones already stored (the lines the Room Planner makes are written at submit)
    $M = array_values(array_filter(isset($a['meas']) && is_array($a['meas']) ? $a['meas'] : array(), function ($m) {
        return is_array($m) && empty($m['rp203']) && empty($m['sv']);
    }));
    $haveM = (int) val('SELECT COUNT(*) FROM partner_job_meas WHERE job_id = ? AND from_rp = 0', array($id));
    for ($i = $haveM; $i < count($M) && $i < 200; $i++) {
        $lab = mb_substr(trim(isset($M[$i]['lab']) ? (string) $M[$i]['lab'] : ''), 0, 60);
        $w = isset($M[$i]['w']) ? (int) $M[$i]['w'] : 0;
        if ($lab === '' || $w < 10 || $w > 99999) {
            ppa_out(array('ok' => false, 'msg' => 'Give the wall or area and its width in mm.'));
        }
        $h = isset($M[$i]['h']) ? max(0, min(99999, (int) $M[$i]['h'])) : 0;
        insert('partner_job_meas', array('job_id' => $id, 'lab' => $lab, 'w' => $w, 'h' => $h, 'd' => isset($M[$i]['d']) ? max(0, min(99999, (int) $M[$i]['d'])) : 0, 'note' => mb_substr(trim(isset($M[$i]['note']) ? (string) $M[$i]['note'] : ''), 0, 120)));
        pjob_log_add($id, 'Measurement: ' . $lab . ' ' . $w . ($h ? ' × ' . $h : '') . ' mm', '', $me);
        $said[] = 'Measurement saved';
        $n++;
    }
    // QC checklist
    $items = partner_qc_items($j['jtype']);
    if ($items && isset($a['qc']) && is_array($a['qc'])) {
        $now = pairs('SELECT item, result FROM partner_job_qc WHERE job_id = ?', array($id));
        $new = array();
        foreach ($items as $k => $t) {
            $v = isset($a['qc']['items'][$k]) ? (string) $a['qc']['items'][$k] : '';
            if (in_array($v, array('pass', 'fail', 'na'), true)) {
                $new[$k] = $v;
            }
        }
        $rem = mb_substr(trim(isset($a['qc']['rem']) ? (string) $a['qc']['rem'] : ''), 0, 1000);
        if ($new != $now || $rem !== $j['qc_rem']) {
            q('DELETE FROM partner_job_qc WHERE job_id = ?', array($id));
            foreach ($new as $k => $v) {
                insert('partner_job_qc', array('job_id' => $id, 'item' => $k, 'result' => $v));
            }
            update('partner_jobs', array('qc_rem' => $rem), 'id = ?', array($id));
            pjob_log_add($id, 'QC checklist updated', '', $me);
            $said[] = 'Checklist saved';
            $n++;
        }
    }
    if ($n && $st === 'accepted') {
        $st = 'progress';
    }
    // submit the completed work
    if ($want === 'submitted') {
        $note = mb_substr(trim(isset($a['sub']['note']) ? (string) $a['sub']['note'] : ''), 0, 800);
        if (in_array($j['jtype'], array('visit', 'design'), true)) {
            $R = rows('SELECT * FROM partner_job_rooms WHERE job_id = ? ORDER BY sort_order, id', array($id));
            if (!$R) {
                ppa_out(array('ok' => false, 'msg' => 'Record the site in the Room Planner first: Open the Room Planner, draw each room, then submit.'));
            }
            // the rooms fill the measurement table
            q('DELETE FROM partner_job_meas WHERE job_id = ? AND from_rp = 1', array($id));
            foreach ($R as $r) {
                insert('partner_job_meas', array('job_id' => $id, 'lab' => mb_substr($r['name'], 0, 60), 'w' => (int) $r['x_mm'], 'h' => (int) $r['h_mm'], 'd' => (int) $r['y_mm'], 'from_rp' => 1,
                    'note' => mb_substr('From the Room Planner · ' . count(array_filter(explode(',', $r['walls_on']))) . ' walls, ' . (int) $r['openings'] . ' openings, ' . (int) $r['boxes'] . ' boxes', 0, 120)));
            }
        }
        $has = (int) val('SELECT COUNT(*) FROM partner_files WHERE job_id = ?', array($id)) + (int) val('SELECT COUNT(*) FROM partner_job_meas WHERE job_id = ?', array($id));
        if (!$has) {
            ppa_out(array('ok' => false, 'msg' => 'Upload photos, documents, measurements or the design before submitting.'));
        }
        if ($items && (int) val('SELECT COUNT(*) FROM partner_job_qc WHERE job_id = ?', array($id)) < count($items)) {
            ppa_out(array('ok' => false, 'msg' => 'Complete every line of the QC checklist first.'));
        }
        if (mb_strlen($note) < 5) {
            ppa_out(array('ok' => false, 'msg' => 'Write a short summary for Boxkart.'));
        }
        update('partner_jobs', array('report' => $note, 'submitted_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
        pjob_log_add($id, 'Completed work submitted for review', $note, $me);
        q("UPDATE site_surveys SET status = 'submitted' WHERE job_id = ?", array($id));
        alert_add(array('admin'), 'Work submitted for review · ' . $j['job_no'], $me . ': ' . mb_substr($note, 0, 200), 'partner_jobs.php?sel=' . (int) $id, 'Boxkart · ' . $j['job_no'] . ' submitted for review by ' . $me . '. Open Boxkart admin → Partners → Partner assignments.');
        $st = 'review';
        $said[] = 'Submitted. Boxkart reviews it and lets you know.';
    }
}
if ($st !== $j['status']) {
    update('partner_jobs', array('status' => $st), 'id = ?', array($id));
}
// messages to Boxkart written since the last save
if ($j['status'] !== 'cancelled') {
    $have = (int) val('SELECT COUNT(*) FROM partner_job_msgs WHERE job_id = ?', array($id));
    $msgs = isset($a['msgs']) && is_array($a['msgs']) ? array_values($a['msgs']) : array();
    for ($i = $have; $i < count($msgs) && $i < $have + 10; $i++) {
        $t = isset($msgs[$i]['text']) ? mb_substr(trim(preg_replace('/\s+/', ' ', (string) $msgs[$i]['text'])), 0, 800) : '';
        if (mb_strlen($t) >= 2 && isset($msgs[$i]['from']) && $msgs[$i]['from'] === 'fl') {
            insert('partner_job_msgs', array('job_id' => $id, 'sender' => 'fl', 'name' => $me, 'body' => $t));
            q('UPDATE partner_jobs SET unread_office = unread_office + 1 WHERE id = ?', array($id));
            $said[] = 'Sent to Boxkart';
        }
    }
}
$out['say'] = $said ? implode(' · ', array_unique($said)) : 'Saved';
ppa_out($out);
