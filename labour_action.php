<?php
/** Boxkart · Site labour · save the hourly rates; the office checks out someone who forgot */
require __DIR__ . '/includes/init.php';
csrf_check();
$back = 'labour.php' . (in_array(post('p'), array('today', 'week', 'last', 'month'), true) ? '?p=' . post('p') : '');
if (!is_post() || !lab_ready()) {
    redirect('labour.php');
}
$do = post('do');
if ($do === 'rates') {
    if (!is_office() && !hr_can_pay()) {
        flash('err', 'Only the office, HR or accounts can set the hourly rates.');
        redirect($back);
    }
    $in = isset($_POST['r']) && is_array($_POST['r']) ? $_POST['r'] : array();
    $P = lab_people();
    $R = lab_rates();
    $n = 0;
    foreach ($in as $k => $v) {
        $v = trim((string) $v);
        if (!isset($P[$k]) || ($v !== '' && (!is_numeric($v) || (float) $v < 0 || (float) $v > 5000))) {
            flash('err', 'A rate is a number from 0 to 5,000 rupees an hour. Nothing was saved.');
            redirect($back);
        }
    }
    foreach ($in as $k => $v) {
        $v = round((float) $v, 2);
        $was = isset($R[$k]) ? $R[$k] : 0;
        if (abs($v - $was) < 0.005) {
            continue;
        }
        list($wk, $wid) = explode(':', $k);
        q('INSERT INTO site_rates (who_kind, who_id, rate, updated_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE rate = VALUES(rate), updated_by = VALUES(updated_by)', array($wk, (int) $wid, $v, mb_substr($USER['name'], 0, 80)));
        log_activity('Changed an hourly rate', $P[$k]['name'], ($was > 0 ? money($was) : 'no rate') . ' → ' . ($v > 0 ? money($v) : 'no rate') . ' an hour');
        $n++;
    }
    flash('ok', $n ? $n . ' rate' . ($n === 1 ? '' : 's') . ' saved. New check-outs use ' . ($n === 1 ? 'it' : 'them') . '.' : 'No rate was changed.');
    redirect($back);
}
if ($do === 'close') {
    if (!is_office()) {
        flash('err', 'Only the office can check someone else out.');
        redirect($back);
    }
    $e = row('SELECT * FROM site_att WHERE id = ?', array((int) post('id')));
    $r = lab_out($e, array(null, null, null), $USER['name']);
    if ($r[0]) {
        $w = lab_who($e['who_kind'], $e['who_id']);
        log_activity('Checked out of a site', $e['job_no'], $w['name'] . ' · closed by the office');
    }
    flash($r[0] ? 'ok' : 'err', $r[1]);
    redirect($back);
}
redirect($back);
