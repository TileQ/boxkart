<?php
/**
 * Boxkart · Fixio · every save
 *   wo_add wo_plan wo_next wo_cancel       work orders          req_add req_close      service requests
 *   plan_add plans con_add con_visit       warranty and AMC     team_add team_del person_add person_team person_toggle
 *   fp_add fp_ok fp_no                     partner desk         settings
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('fixio.php');
}
$do = post('do');
$flow = fx_flow();
$keys = array_keys($flow);
$svc = fx_service_list();
$slots = fx_list_setting('fx_slots');

if ($do === 'wo_add') {
    $cl = (int) post('client_id') ? row('SELECT id FROM jw_clients WHERE id = ?', array((int) post('client_id'))) : null;
    $r = fx_booking_save(null, $USER['id'], $USER['name']);
    if (!$r[0]) {
        flash('err', $r[1]);
        redirect('fx_order_form.php');
    }
    $id = $r[0];
    if ($cl) {
        q('UPDATE fx_orders SET client_id = ? WHERE id = ?', array($cl['id'], $id));
    }
    $req = row("SELECT id, req_no FROM fx_requests WHERE id = ? AND status = 'New'", array((int) post('req')));
    if ($req) {
        q("UPDATE fx_requests SET status = 'Converted', fx_order_id = ? WHERE id = ?", array($id, $req['id']));
        fx_log($id, 'From service request ' . $req['req_no']);
    }
    log_activity('Fixio work order booked', val('SELECT wo_no FROM fx_orders WHERE id = ?', array($id)), post('customer'));
    flash('ok', $r[1]);
    redirect('fx_order_view.php?id=' . $id);
}

if (in_array($do, array('wo_plan', 'wo_next', 'wo_cancel'), true)) {
    $r = fx_orders('AND o.id = ?', array((int) post('id')));
    if (!$r) {
        redirect('fx_orders.php');
    }
    $o = $r[0];
    $back = 'fx_order_view.php?id=' . $o['id'];
    if (in_array($o['status'], array('completed', 'cancelled'), true)) {
        flash('warn', $o['wo_no'] . ' is closed.');
        redirect($back);
    }
    // "Confirmed" stands where "Booked" stands, and "On hold" where "Scheduled" stands, as on the HTML's step bar
    $pos = array_search($o['status'] === 'confirmed' ? 'new' : ($o['status'] === 'hold' ? 'scheduled' : $o['status']), $keys);
    if ($do === 'wo_plan') {
        $date = date_or_null(post('visit_date'));
        $team = (int) post('team_id') && val('SELECT COUNT(*) FROM fx_teams WHERE id = ?', array((int) post('team_id'))) ? (int) post('team_id') : null;
        $st = $o['status'];
        // setting the date and the team moves an early work order on by itself
        if ($pos <= 2) {
            $st = $date && $team ? 'assigned' : ($date ? 'scheduled' : 'new');
        }
        update('fx_orders', array('visit_date' => $date, 'slot' => in_array(post('slot'), $slots, true) ? post('slot') : '', 'team_id' => $team, 'amount' => max(0, num(post('amount'))), 'status' => $st), 'id = ?', array($o['id']));
        fx_log($o['id'], 'Visit ' . ($date ? 'set for ' . d($date) . (post('slot') !== '' ? ', ' . post('slot') : '') : 'date cleared') . ($team ? ' · team ' . val('SELECT name FROM fx_teams WHERE id = ?', array($team)) : ''));
        flash('ok', 'Visit saved.');
        redirect($back);
    }
    if ($do === 'wo_cancel') {
        if (post('reason') === '') {
            flash('err', 'Give the reason.');
            redirect($back);
        }
        update('fx_orders', array('status' => 'cancelled', 'cancel_reason' => mb_substr(post('reason'), 0, 250)), 'id = ?', array($o['id']));
        fx_log($o['id'], 'Cancelled: ' . mb_substr(post('reason'), 0, 250));
        flash('ok', $o['wo_no'] . ' cancelled.');
        redirect($back);
    }
    $next = $keys[$pos + 1];
    if (post('to') !== $next) {
        flash('warn', $o['wo_no'] . ' has already moved.');
        redirect($back);
    }
    $set = array('status' => $next);
    if ($next === 'scheduled' && !$o['visit_date']) {
        flash('err', 'Set the visit date first.');
        redirect($back);
    }
    if ($next === 'assigned' && !$o['team_id']) {
        flash('err', 'Choose the team first.');
        redirect($back);
    }
    if ($o['status'] === 'working' || $o['status'] === 'qc') {
        $list = $o['status'] === 'working' ? fx_checks() : fx_qc();
        $chk = isset($_POST['chk']) && is_array($_POST['chk']) ? array_unique(array_map('intval', $_POST['chk'])) : array();
        $set[$o['status'] === 'working' ? 'checks' : 'qc_checks'] = implode('|', $chk);
        if (count($chk) < count($list)) {
            update('fx_orders', array($o['status'] === 'working' ? 'checks' : 'qc_checks' => implode('|', $chk)), 'id = ?', array($o['id']));
            flash('err', 'Tick every line of the checklist first. ' . count($chk) . ' of ' . count($list) . ' ticked; they are saved.');
            redirect($back);
        }
    }
    if ($o['status'] === 'approval') {
        if (post('approval') === '') {
            flash('err', 'Say who approved.');
            redirect($back);
        }
        $set['approval'] = mb_substr(post('approval'), 0, 250);
        $set['completed_at'] = date('Y-m-d H:i:s');
        $set['warranty_months'] = (int) setting('fx_warranty_months', 12);
    }
    update('fx_orders', $set, 'id = ? AND status = ?', array($o['id'], $o['status']));
    fx_log($o['id'], $flow[$next][0] . ($next === 'completed' ? ' · ' . $set['approval'] : ''));
    if ($next === 'completed') {
        log_activity('Fixio work order completed', $o['wo_no'], $o['customer']);
    }
    flash('ok', $o['wo_no'] . ': ' . $flow[$next][0] . '.');
    redirect($back);
}

if ($do === 'req_add') {
    if (post('customer') === '' || post('phone') === '' || !in_array(post('service'), $svc, true)) {
        flash('err', 'Enter the customer, the mobile number and the service.');
    } else {
        insert('fx_requests', array('req_no' => next_no('fxreq'), 'customer' => mb_substr(post('customer'), 0, 150), 'phone' => mb_substr(post('phone'), 0, 20), 'address' => mb_substr(post('address'), 0, 255), 'service' => post('service'), 'note' => mb_substr(post('note'), 0, 400)));
        flash('ok', 'Request added.');
    }
    redirect('fx_requests.php');
}
if ($do === 'req_close') {
    q("UPDATE fx_requests SET status = 'Closed', answer = ? WHERE id = ? AND status = 'New'", array(mb_substr(post('answer'), 0, 250), (int) post('rid')));
    flash('ok', 'Request closed.');
    redirect('fx_requests.php');
}

if ($do === 'plan_add') {
    insert('fx_plans', array('name' => 'New plan', 'visits' => 2, 'months' => 12));
    flash('ok', 'Plan added. Fill it in and save.');
    redirect('fx_warranty.php');
}
if ($do === 'plans') {
    foreach (isset($_POST['name']) && is_array($_POST['name']) ? $_POST['name'] : array() as $pid => $nm) {
        $nm = mb_substr(trim((string) $nm), 0, 80);
        if ($nm === '') {
            continue;
        }
        q('UPDATE fx_plans SET name = ?, visits = ?, months = ?, price = ?, included = ?, is_active = ? WHERE id = ?', array($nm, max(0, min(52, (int) $_POST['visits'][$pid])), max(1, min(120, (int) $_POST['months'][$pid])), max(0, num($_POST['price'][$pid])),
            mb_substr(trim((string) $_POST['included'][$pid]), 0, 400), isset($_POST['on'][$pid]) ? 1 : 0, (int) $pid));
    }
    flash('ok', 'Plans saved.');
    redirect('fx_warranty.php');
}
if ($do === 'con_add') {
    $start = date_or_null(post('start_date'));
    $plan = row('SELECT * FROM fx_plans WHERE id = ?', array((int) post('plan_id')));
    if (post('customer') === '' || !$start) {
        flash('err', 'Enter the customer and the start date.');
    } else {
        $m = max(1, min(120, (int) post('months')));
        insert('fx_contracts', array('plan_id' => $plan ? $plan['id'] : null, 'kind' => post('kind') === 'Warranty' ? 'Warranty' : 'AMC', 'customer' => mb_substr(post('customer'), 0, 150), 'phone' => mb_substr(post('phone'), 0, 20), 'address' => mb_substr(post('address'), 0, 255),
            'covers' => mb_substr(post('covers'), 0, 200), 'start_date' => $start, 'end_date' => date('Y-m-d', strtotime($start . ' +' . $m . ' months -1 day')), 'visits' => $plan ? $plan['visits'] : 0, 'price' => $plan ? $plan['price'] : 0));
        flash('ok', 'Cover added for ' . post('customer') . '.');
    }
    redirect('fx_warranty.php');
}
if ($do === 'con_visit') {
    $c = row('SELECT * FROM fx_contracts WHERE id = ? AND end_date >= ?', array((int) post('cid'), today()));
    if ($c) {
        $no = next_no('fxwo');
        $id = insert('fx_orders', array('wo_no' => $no, 'customer' => $c['customer'], 'phone' => $c['phone'], 'address' => $c['address'], 'service' => $c['kind'] === 'AMC' ? 'AMC visit' : 'Warranty service', 'title' => $c['covers'], 'gst_pct' => num(setting('fx_gst', 18)),
            'contract_id' => $c['id'], 'created_by' => $USER['id']));
        fx_log($id, 'Visit booked under ' . $c['kind']);
        flash('ok', $no . ' booked under the ' . $c['kind'] . '. Set the date and the team.');
        redirect('fx_order_view.php?id=' . $id);
    }
    redirect('fx_warranty.php');
}

if ($do === 'team_add' && post('name') !== '') {
    insert('fx_teams', array('name' => mb_substr(post('name'), 0, 60), 'branch' => mb_substr(post('branch'), 0, 60)));
    flash('ok', 'Team added.');
    redirect('fx_teams.php');
}
if ($do === 'team_del') {
    $t = (int) post('tid');
    if (!val('SELECT COUNT(*) FROM fx_people WHERE team_id = ? AND is_active = 1', array($t)) && !val("SELECT COUNT(*) FROM fx_orders WHERE team_id = ? AND status NOT IN ('completed', 'cancelled')", array($t))) {
        q('DELETE FROM fx_teams WHERE id = ?', array($t));
        flash('ok', 'Team removed.');
    }
    redirect('fx_teams.php');
}
if ($do === 'person_add' && post('name') !== '') {
    $roles = fx_roles();
    $sk = array_intersect(isset($_POST['skills']) && is_array($_POST['skills']) ? $_POST['skills'] : array(), array_keys(fx_services()));
    insert('fx_people', array('name' => mb_substr(post('name'), 0, 100), 'phone' => mb_substr(post('phone'), 0, 20), 'role' => isset($roles[post('role')]) ? post('role') : 'tech',
        'team_id' => (int) post('team_id') && val('SELECT COUNT(*) FROM fx_teams WHERE id = ?', array((int) post('team_id'))) ? (int) post('team_id') : null, 'skills' => implode('|', $sk)));
    flash('ok', post('name') . ' added.');
    redirect('fx_teams.php');
}
if ($do === 'person_team') {
    $t = (int) post('team_id');
    q('UPDATE fx_people SET team_id = ? WHERE id = ?', array($t && val('SELECT COUNT(*) FROM fx_teams WHERE id = ?', array($t)) ? $t : null, (int) post('pid')));
    flash('ok', 'Team changed.');
    redirect('fx_teams.php');
}
if ($do === 'person_toggle') {
    q('UPDATE fx_people SET is_active = 1 - is_active WHERE id = ?', array((int) post('pid')));
    redirect('fx_teams.php');
}

if ($do === 'fp_add') {
    if (post('firm') === '' || post('contact') === '' || post('phone') === '') {
        flash('err', 'Enter the firm, the contact and the mobile number.');
    } else {
        insert('fx_partners', array('firm' => mb_substr(post('firm'), 0, 150), 'contact' => mb_substr(post('contact'), 0, 100), 'phone' => mb_substr(post('phone'), 0, 20), 'city' => mb_substr(post('city'), 0, 80),
            'services' => mb_substr(post('services'), 0, 250), 'team_size' => max(1, min(200, (int) post('team_size')))));
        flash('ok', 'Firm added.');
    }
    redirect('fx_partners.php');
}
if ($do === 'fp_ok' || $do === 'fp_no') {
    $ok = $do === 'fp_ok';
    q("UPDATE fx_partners SET status = ?, reason = ?, decided_by = ?, decided_at = NOW() WHERE id = ? AND status = 'To check'", array($ok ? 'Approved' : 'Rejected', $ok ? '' : mb_substr(post('reason'), 0, 250), $USER['name'], (int) post('fid')));
    flash('ok', $ok ? 'Firm approved.' : 'Firm rejected.');
    redirect('fx_partners.php');
}

if ($do === 'settings') {
    save_setting('fx_warranty_months', (string) max(0, min(120, (int) post('fx_warranty_months'))));
    save_setting('fx_gst', (string) max(0, min(28, num(post('fx_gst')))));
    foreach (array('fx_slots', 'fx_branches') as $k) {
        save_setting($k, implode(', ', array_filter(array_map('trim', explode(',', mb_substr(post($k), 0, 250))), 'strlen')));
    }
    $on = isset($_POST['svc']) && is_array($_POST['svc']) ? $_POST['svc'] : array();
    $off = array();
    foreach (fx_services() as $list) {
        foreach ($list as $s) {
            if (!in_array($s, $on, true)) {
                $off[] = $s;
            }
        }
    }
    save_setting('fx_services_off', implode('|', $off));
    log_activity('Fixio settings saved');
    flash('ok', 'Saved.');
    redirect('fx_settings.php');
}
redirect('fixio.php');
