<?php
/** Boxkart · Machines · save a machine, book and unbook hours, record service and breakdowns */
require __DIR__ . '/includes/init.php';
csrf_check();
$day = date_or_null(post('d')) ? post('d') : today();
$back = 'machines.php?d=' . $day;
if (!is_post() || !fin_ready()) {
    redirect('machines.php');
}
if (!mc_can_edit()) {
    flash('err', 'Your login cannot change machines.');
    redirect($back);
}
$do = post('do');
$MS = mc_states();
if ($do === 'save') {
    $id = (int) post('id');
    $name = trim(post('name'));
    if (mb_strlen($name) < 2) {
        flash('err', 'Enter the machine name.');
        redirect($back . '&edit=' . ($id ? $id : 'new'));
    }
    $data = array('name' => mb_substr($name, 0, 60), 'mtype' => in_array(post('mtype'), mc_types(), true) ? post('mtype') : 'Other', 'hrs' => min(12, max(1, num(post('hrs')) ? num(post('hrs')) : 8)),
        'shifts' => min(3, max(1, (int) post('shifts') ? (int) post('shifts') : 1)), 'status' => isset($MS[post('status')]) ? post('status') : 'ok', 'next_service' => date_or_null(post('next_service')), 'note' => mb_substr(post('note'), 0, 160));
    if ($id) {
        update('mc_machines', $data, 'id = ?', array($id));
    } else {
        $n = (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING(code, 4) AS UNSIGNED)), 0) FROM mc_machines") + 1;
        $data['code'] = 'MC-' . str_pad($n, 2, '0', STR_PAD_LEFT);
        insert('mc_machines', $data);
    }
    log_activity($id ? 'Machine changed' : 'Machine added', $name, $MS[$data['status']][0] . ' · ' . qty($data['hrs'] * $data['shifts']) . ' h a day');
    flash('ok', $name . ' saved.');
    redirect($back);
}
if ($do === 'alloc_del') {
    $a = row('SELECT a.*, m.name FROM mc_alloc a LEFT JOIN mc_machines m ON m.id = a.machine_id WHERE a.id = ?', array((int) post('id')));
    if ($a) {
        q('DELETE FROM mc_alloc WHERE id = ?', array($a['id']));
        log_activity('Machine booking removed', $a['name'], $a['ref'] . ' · ' . $a['alloc_date']);
        flash('ok', 'Booking removed.');
    }
    redirect($back);
}
$m = row('SELECT * FROM mc_machines WHERE id = ?', array((int) post('machine_id')));
if (!$m) {
    flash('err', 'Choose the machine.');
    redirect($back);
}
if ($do === 'alloc_add') {
    $hrs = round(num(post('hrs')) * 2) / 2;
    $ref = post('ref');
    $work = mc_work();
    if ($hrs <= 0 || $hrs > 24 || !isset($work[$ref])) {
        flash('err', 'Choose the machine, the work and the hours.');
        redirect($back);
    }
    if ($m['status'] === 'down') {
        flash('err', $m['name'] . ' is down: it cannot be booked.');
        redirect($back);
    }
    if (!mc_work_day($day)) {
        flash('err', 'The factory is closed on this day.');
        redirect($back);
    }
    $free = mc_cap($m) - (float) val('SELECT COALESCE(SUM(hrs), 0) FROM mc_alloc WHERE machine_id = ? AND alloc_date = ?', array($m['id'], $day));
    insert('mc_alloc', array('alloc_date' => $day, 'machine_id' => $m['id'], 'ref' => mb_substr($ref, 0, 40), 'hrs' => $hrs, 'note' => mb_substr(post('note'), 0, 120), 'by_name' => mb_substr($USER['name'], 0, 80)));
    log_activity('Machine booked', $m['name'], $ref . ' · ' . qty($hrs) . ' h on ' . $day);
    flash($hrs > $free ? 'warn' : 'ok', $hrs > $free ? $m['name'] . ' is now booked over its ' . qty(mc_cap($m)) . ' hours on this day.' : $m['name'] . ' booked for ' . qty($hrs) . ' h.');
    redirect($back);
}
if ($do === 'log') {
    $kind = in_array(post('kind'), array('Service done', 'Breakdown', 'Repaired'), true) ? post('kind') : 'Service done';
    insert('mc_log', array('machine_id' => $m['id'], 'log_date' => today(), 'kind' => $kind, 'note' => mb_substr(post('note'), 0, 160), 'by_name' => mb_substr($USER['name'], 0, 80)));
    $set = array('status' => $kind === 'Breakdown' ? 'down' : 'ok');
    if ($kind === 'Service done') {
        $set['next_service'] = date('Y-m-d', strtotime('+30 days'));
    }
    update('mc_machines', $set, 'id = ?', array($m['id']));
    if ($kind === 'Breakdown') {
        alert_add(array('super_admin', 'admin', 'prod'), 'Machine down · ' . $m['name'], mb_substr(post('note'), 0, 160), 'machines.php', 'Boxkart · ' . $m['name'] . ' is down. ' . mb_substr(post('note'), 0, 120));
    }
    log_activity('Machine ' . mb_strtolower($kind), $m['name'], post('note'));
    flash('ok', $m['name'] . ': ' . mb_strtolower($kind) . ' recorded.');
}
redirect($back);
