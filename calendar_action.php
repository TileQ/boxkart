<?php
/** Boxkart · Calendar · add a team activity, change it, move it on the notes board or the task board, mark it done, remove it */
require __DIR__ . '/includes/init.php';
csrf_check();
$back = preg_match('/^calendar\.php(\?[A-Za-z0-9=&_%\-]*)?$/', post('back')) ? post('back') : 'calendar.php';
$ajax = post('ajax') === '1';
$out = function ($ok, $msg) use ($back, $ajax) {
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => $ok, 'msg' => $msg));
        exit;
    }
    flash($ok ? 'ok' : 'err', $msg);
    redirect($back);
};
if (!is_post() || !cal_ready()) {
    redirect('calendar.php');
}
$do = post('do');
$boards = cal_boards_ready();
unset($_SESSION['cal_bell']); // the bell follows the change at once
$one = function ($k, $n) {
    return mb_substr(trim(preg_replace('/\s+/', ' ', post($k))), 0, $n);
};

/** The fields of the form, checked. Returns array(data, error). */
$read = function ($old) use ($one, $boards) {
    $T = cal_teams();
    $K = cal_kinds();
    $title = $one('title', 160);
    $date = date_or_null(post('ev_date'));
    if (mb_strlen($title) < 2 || !$date) {
        return array(null, 'Say what it is and choose the date.');
    }
    $kind = isset($K[post('kind')]) ? post('kind') : ($old ? $old['kind'] : 'task');
    $d = array('team' => isset($T[post('team')]) ? post('team') : ($old ? $old['team'] : 'sales'), 'kind' => $kind, 'title' => $title, 'ev_date' => $date,
        'ev_time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', post('ev_time')) ? post('ev_time') : '', 'note' => mb_substr(trim(post('note')), 0, 300));
    if ($boards) {
        $P = cal_priorities();
        $D = cal_depts();
        $d['priority'] = isset($P[post('priority')]) ? post('priority') : 'Medium';
        $d['category'] = in_array(post('category'), cal_categories(), true) ? post('category') : '';
        $d['owner'] = $one('owner', 80);
        $d['client'] = $one('client', 120);
        $d['place'] = $one('place', 80);
        $d['dept'] = $kind === 'task' && isset($D[post('dept')]) ? post('dept') : '';
        $d['work'] = $kind === 'task' ? $one('work', 120) : '';
        $pg = post('progress');
        if ($kind === 'task' && $pg !== '' && (!ctype_digit($pg) || (int) $pg > 100)) {
            return array(null, 'Progress is a whole number from 0 to 100.');
        }
        $d['progress'] = $kind === 'task' ? (int) $pg : 0;
    }
    return array($d, '');
};

if ($do === 'add') {
    list($d, $err) = $read(null);
    if (!$d) {
        $out(false, $err);
    }
    $d['by_user'] = $USER['id'];
    $d['by_name'] = mb_substr($USER['name'], 0, 80);
    if ($boards) {
        $S = cal_statuses();
        $G = cal_stages();
        if ($d['kind'] === 'task') {
            $d['stage'] = isset($G[post('stage')]) ? post('stage') : 'assigned';
            $d['status'] = cal_stage_status($d['stage']);
            $d['ref_no'] = next_no('cal_task');
        } else {
            $d['status'] = isset($S[post('status')]) ? post('status') : 'scheduled';
            $d['progress'] = 0;
        }
        if ($d['status'] === 'completed') {
            $d['progress'] = $d['kind'] === 'task' ? 100 : 0;
            $d['done_at'] = date('Y-m-d H:i:s');
            $d['done_by'] = $d['by_name'];
        }
    }
    insert('cal_events', $d);
    $out(true, ($boards && $d['kind'] === 'task' ? 'Task ' . $d['ref_no'] . ' added' : 'Added to the calendar') . ' for ' . d($d['ev_date']) . '.');
}
$e = row('SELECT * FROM cal_events WHERE id = ?', array((int) post('id')));
if (!$e) {
    $out(false, 'That entry is no longer on the calendar.');
}
// the person who added it, the person it is given to, or the office may change it
$may = $boards ? cal_can_edit($e) : ((int) $e['by_user'] === (int) $USER['id'] || is_office());
if (!$may) {
    $out(false, 'Only ' . $e['by_name'] . ($boards && $e['owner'] !== '' && $e['owner'] !== $e['by_name'] ? ', ' . $e['owner'] : '') . ' or the office can change this entry.');
}
if ($do === 'save' && $boards) {
    list($d, $err) = $read($e);
    if (!$d) {
        $out(false, $err);
    }
    // a task keeps its number; an entry that becomes a task gets one
    if ($d['kind'] === 'task' && $e['ref_no'] === '') {
        $d['ref_no'] = next_no('cal_task');
    }
    if ($d['kind'] === 'task' && $e['stage'] === '') {
        $d['stage'] = $e['done_at'] ? 'completed' : 'assigned';
    }
    if ($d['kind'] !== 'task') {
        $d['stage'] = '';
    }
    if ($d['kind'] === 'task' && $e['stage'] === 'completed') {
        $d['progress'] = 100;
    }
    update('cal_events', $d, 'id = ?', array($e['id']));
    $e = row('SELECT * FROM cal_events WHERE id = ?', array($e['id']));
    // the status or the stage chosen in the form
    $to = $e['kind'] === 'task' ? post('stage') : post('status');
    if ($to !== '' && $to !== ($e['kind'] === 'task' ? $e['stage'] : $e['status'])) {
        cal_move($e, $to, $USER['name']);
    } elseif ($e['kind'] === 'task' && (int) $e['progress'] === 100 && $e['stage'] !== 'completed') {
        cal_move($e, 'completed', $USER['name']); // progress 100 is a completed task
    }
    $out(true, 'Saved.');
}
if ($do === 'move' && $boards) {
    if (!cal_move($e, post('to'), $USER['name'])) {
        $out(false, 'That column is not on this board.');
    }
    $S = cal_statuses();
    $G = cal_stages();
    $to = post('to');
    $out(true, 'Moved to ' . ($e['kind'] === 'task' && isset($G[$to]) ? $G[$to][0] : $S[$to][0]) . '.');
}
if ($do === 'done' || $do === 'undo') {
    if ($boards) {
        cal_move($e, $do === 'done' ? 'completed' : ($e['kind'] === 'task' ? 'assigned' : 'scheduled'), $USER['name']);
    } else {
        q('UPDATE cal_events SET done_at = ?, done_by = ? WHERE id = ?', array($do === 'done' ? date('Y-m-d H:i:s') : null, $do === 'done' ? mb_substr($USER['name'], 0, 80) : '', $e['id']));
    }
    $out(true, $do === 'done' ? 'Marked done.' : 'Open again.');
}
if ($do === 'del') {
    q('DELETE FROM cal_events WHERE id = ?', array($e['id']));
    $out(true, 'Removed from the calendar.');
}
$out(false, 'Not understood.');
