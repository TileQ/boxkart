<?php
/** Boxkart · Site measurement · save Step 1 (site conditions and rooms) of an assignment */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('dashboard.php');
}
$j = survey_job(post('job'));
if (!$j) {
    redirect('dashboard.php');
}
$jid = (int) $j['id'];
$back = 'survey.php?job=' . $jid;
$s = row('SELECT * FROM site_surveys WHERE job_id = ?', array($jid));
if ($j['status'] !== 'progress' || ($s && $s['status'] !== 'draft')) {
    flash('warn', 'This measurement is closed. An accepted assignment that is not handed in yet can be changed.');
    redirect($back);
}
$yn = survey_yn();
$pick = function ($k, $opts) {
    return in_array(post($k), $opts, true) ? post($k) : '';
};
$d = array('building_type' => mb_substr(post('building_type'), 0, 40), 'work_kind' => $pick('work_kind', array('New', 'Renovation')), 'floors_total' => max(0, min(200, (int) post('floors_total'))), 'floor_working' => mb_substr(post('floor_working'), 0, 30),
    'lift' => $pick('lift', $yn), 'wall_type' => mb_substr(post('wall_type'), 0, 40), 'night_work' => $pick('night_work', $yn), 'work_hours' => mb_substr(post('work_hours'), 0, 40), 'time_limit' => mb_substr(post('time_limit'), 0, 80),
    'truck_access' => $pick('truck_access', array('Yes', 'Restricted', 'No')), 'shutdown' => $pick('shutdown', $yn), 'shutdown_date' => date_or_null(post('shutdown_date')), 'storage' => $pick('storage', $yn), 'note' => mb_substr(post('note'), 0, 500),
    'by_name' => $USER['name'], 'saved_at' => date('Y-m-d H:i:s'));
foreach (array('r_putty', 'r_flooring', 'r_ceiling', 'r_power', 'r_lighting', 'r_water', 'r_restroom', 'r_stay') as $k) {
    $d[$k] = $pick($k, $yn);
}
$in = isset($_POST['r']) && is_array($_POST['r']) ? $_POST['r'] : array();
if (count($in) > 40) {
    flash('err', 'Up to 40 rooms can be entered for one job.');
    redirect($back);
}
$pdo = db();
$pdo->beginTransaction();
try {
    if ($s) {
        update('site_surveys', $d, 'id = ?', array($s['id']));
        $sid = (int) $s['id'];
    } else {
        $d['job_id'] = $jid;
        $sid = insert('site_surveys', $d);
    }
    $keep = array();
    foreach ($in as $r) {
        if (!is_array($r)) {
            continue;
        }
        $g = function ($k) use ($r) {
            return isset($r[$k]) ? trim((string) $r[$k]) : '';
        };
        if ($g('name') === '') {
            continue;
        }
        $row = array('survey_id' => $sid, 'name' => mb_substr($g('name'), 0, 80), 'rtype' => mb_substr($g('rtype'), 0, 30), 'layout' => mb_substr($g('layout'), 0, 20), 'floor_level' => mb_substr($g('floor_level'), 0, 30), 'ceiling' => max(0, (int) $g('ceiling')),
            'slab' => max(0, (int) $g('slab')), 'beam' => max(0, (int) $g('beam')), 'qty' => max(1, min(100, (int) $g('qty'))), 'flooring' => mb_substr($g('flooring'), 0, 40), 'wall_finish' => mb_substr($g('wall_finish'), 0, 40),
            'false_ceil' => in_array($g('false_ceil'), $yn, true) ? $g('false_ceil') : '', 'fc_height' => max(0, (int) $g('fc_height')), 'remove_old' => in_array($g('remove_old'), $yn, true) ? $g('remove_old') : '',
            'elec_ready' => in_array($g('elec_ready'), $yn, true) ? $g('elec_ready') : '', 'ac_point' => in_array($g('ac_point'), $yn, true) ? $g('ac_point') : '', 'openings' => mb_substr($g('openings'), 0, 800), 'points' => mb_substr($g('points'), 0, 800),
            'works' => mb_substr($g('works'), 0, 800), 'note' => mb_substr($g('note'), 0, 300));
        foreach (array('a', 'b', 'c', 'd') as $w) {
            $row[$w . '_len'] = max(0, min(100000, (int) $g($w . '_len')));
            $row[$w . '_side'] = in_array($g($w . '_side'), array('N', 'E', 'S', 'W'), true) ? $g($w . '_side') : '';
            $row[$w . '_units'] = $g($w . '_units') === '1' ? 1 : 0;
        }
        $rid = (int) $g('id');
        if ($rid && val('SELECT COUNT(*) FROM survey_rooms WHERE id = ? AND survey_id = ?', array($rid, $sid))) {
            update('survey_rooms', $row, 'id = ?', array($rid));
        } else {
            $rid = insert('survey_rooms', $row);
        }
        $keep[] = $rid;
    }
    q('DELETE FROM survey_rooms WHERE survey_id = ?' . ($keep ? ' AND id NOT IN (' . implode(',', $keep) . ')' : ''), array($sid));
    $pdo->commit();
} catch (Exception $ex) {
    $pdo->rollBack();
    throw $ex;
}
log_activity('Site measurement saved', $j['job_no'], count($keep) . ' rooms');
flash('ok', 'Saved: site conditions and ' . count($keep) . ' room' . (count($keep) === 1 ? '' : 's') . '.' . ($keep ? '' : ' Add at least one room before handing the job in.'));
redirect($back);
