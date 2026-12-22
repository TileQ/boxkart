<?php
/** Boxkart · Site work · the signed-in team member checks in at an order's site, and out again */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post()) {
    redirect('site_work.php');
}
$back = preg_match('/^site_work\.php(\?order=\d+)?$/', post('back')) ? post('back') : 'site_work.php';
if (!lab_ready()) {
    flash('err', 'Site attendance needs its tables. Import database/phase79.sql once.');
    redirect($back);
}
$geo = lab_geo();
if (post('do') === 'in') {
    $o = order_get((int) post('id'));
    if (!$o || !in_array($o['stage'], array('transit', 'done'), true)) {
        flash('err', 'That order is not at a site now.');
        redirect($back);
    }
    $r = lab_in('user', $USER['id'], 'order', $o['id'], $o['order_no'], $geo);
    if ($r[0]) {
        log_activity('Checked in at a site', $o['order_no']);
    }
} else {
    // a person closes only their own entry here; the office closes any entry on the Site labour page
    $e = row("SELECT * FROM site_att WHERE id = ? AND who_kind = 'user' AND who_id = ?", array((int) post('att'), $USER['id']));
    $r = lab_out($e, $geo);
    if ($r[0]) {
        log_activity('Checked out of a site', $e['job_no']);
    }
}
flash($r[0] ? 'ok' : 'err', $r[1]);
redirect($back);
