<?php
/**
 * Boxkart · Fixio · every save of the HTML's own office screens (JSON)
 *   team_add tech_add tech_pin tech_set            teams and technicians
 *   part_ok part_sub part_no                       partner desk
 *   sub_save sub_state sub_pin                     sub-contractors
 *   plans plan_add plan_del amc_price amc_on amc_visit    warranty and AMC
 *   req_visit req_done                             service requests
 *   job                                            one work order: new, the work order form, payment, new date, booking details
 */
require __DIR__ . '/includes/init.php';

function fxe_out($a)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a);
    exit;
}
function fxe_bad($m)
{
    fxe_out(array('ok' => false, 'msg' => $m));
}
if (!is_post()) {
    redirect('fixio.php');
}
$do = post('do');
$pin4 = function () {
    return (string) random_int(1000, 9999);
};
$phone10 = function ($s) {
    $d = preg_replace('/\D/', '', (string) $s);
    return strlen($d) === 12 && substr($d, 0, 2) === '91' ? substr($d, 2) : $d;
};
$idOf = function ($code) {
    return (int) preg_replace('/\D/', '', (string) $code);
};
$new_person = function ($name, $phone, $role, $teamId, $skills, $city, $partnerId) use ($pin4) {
    $pin = $pin4();
    $id = insert('fx_people', array('name' => mb_substr($name, 0, 100), 'phone' => mb_substr($phone, 0, 20), 'role' => in_array($role, array('tech', 'sup', 'qc'), true) ? $role : 'tech', 'team_id' => $teamId, 'skills' => mb_substr($skills, 0, 200),
        'is_active' => 1, 'pin_hash' => password_hash($pin, PASSWORD_DEFAULT), 'city' => mb_substr($city, 0, 80), 'partner_id' => $partnerId));
    return array($id, $pin);
};
$new_sub = function ($d) use ($pin4) {
    $pin = $pin4();
    $d['login_id'] = next_no('fxsub');
    $d['pin_hash'] = password_hash($pin, PASSWORD_DEFAULT);
    $id = insert('fx_subs', $d);
    log_activity('Fixio sub-contractor added', $d['login_id'], $d['firm']);
    return array($id, $d['login_id'], $pin);
};

/* ---------- teams and technicians ---------- */
if ($do === 'team_add') {
    $n = mb_substr(trim(post('name')), 0, 60);
    if (mb_strlen($n) < 2) {
        fxe_bad('Name the team.');
    }
    insert('fx_teams', array('name' => $n, 'branch' => mb_substr(post('branch'), 0, 60)));
    fxe_out(array('ok' => true, 'say' => 'Team ' . $n . ' added.'));
}
if ($do === 'tech_add') {
    $ph = $phone10(post('phone'));
    if (mb_strlen(trim(post('name'))) < 2 || !preg_match('/^[6-9]\d{9}$/', $ph)) {
        fxe_bad('Enter the name and a 10-digit mobile number.');
    }
    $team = $idOf(post('team'));
    $team = $team && val('SELECT COUNT(*) FROM fx_teams WHERE id = ?', array($team)) ? $team : null;
    $r = $new_person(trim(post('name')), $ph, post('role'), $team, fx_keys_to_skills(json_decode(post('skills'), true)), '', null);
    log_activity('Fixio team member added', fx_tech_code($r[0]), post('name'));
    fxe_out(array('ok' => true, 'say' => trim(post('name')) . ' added as ' . fx_tech_code($r[0]) . '. PIN ' . $r[1] . ' (shown once; the technician app is not open yet).', 'keep' => 1));
}
if ($do === 'tech_pin' || $do === 'tech_set') {
    $t = row('SELECT * FROM fx_people WHERE id = ?', array($idOf(post('id'))));
    if (!$t) {
        fxe_bad('That person is not in the database.');
    }
    if ($do === 'tech_pin') {
        $pin = $pin4();
        update('fx_people', array('pin_hash' => password_hash($pin, PASSWORD_DEFAULT)), 'id = ?', array($t['id']));
        fxe_out(array('ok' => true, 'say' => $t['name'] . ': new PIN ' . $pin . ' (shown once; the technician app is not open yet).', 'keep' => 1));
    }
    $team = $idOf(post('team'));
    $team = $team && val('SELECT COUNT(*) FROM fx_teams WHERE id = ?', array($team)) ? $team : null;
    update('fx_people', array('team_id' => $team, 'is_active' => post('on') === '1' ? 1 : 0), 'id = ?', array($t['id']));
    fxe_out(array('ok' => true, 'say' => $t['name'] . ' saved.'));
}

/* ---------- partner desk ---------- */
if (in_array($do, array('part_ok', 'part_sub', 'part_no'), true)) {
    $p = row('SELECT * FROM fx_partners WHERE id = ?', array($idOf(post('id'))));
    if (!$p || in_array(strtolower($p['status']), array('approved', 'rejected'), true)) {
        fxe_bad('That registration is already decided.');
    }
    $name = $p['contact'] !== '' ? $p['contact'] : $p['firm'];
    $stamp = array('decided_by' => $USER['name'], 'decided_at' => date('Y-m-d H:i:s'));
    if ($do === 'part_no') {
        update('fx_partners', array('status' => 'Rejected') + $stamp, 'id = ?', array($p['id']));
        fxe_out(array('ok' => true, 'say' => 'Registration rejected.'));
    }
    if ($do === 'part_ok') {
        $r = $new_person($name, $p['phone'], $p['prole'] === 'team' ? 'tech' : $p['prole'], null, fx_keys_to_skills(fx_skills_to_keys($p['services'])), $p['city'], $p['id']);
        update('fx_partners', array('status' => 'Approved', 'person_id' => $r[0]) + $stamp, 'id = ?', array($p['id']));
        log_activity('Fixio partner approved', fx_tech_code($r[0]), $name);
        fxe_out(array('ok' => true, 'say' => $name . ' approved as ' . fx_tech_code($r[0]) . '. PIN ' . $r[1] . ' (shown once; the technician app is not open yet).', 'keep' => 1));
    }
    if (val('SELECT COUNT(*) FROM fx_subs WHERE phone = ?', array($p['phone']))) {
        fxe_bad('A sub-contractor with this mobile is already registered.');
    }
    $r = $new_sub(array('firm' => $p['firm'] !== '' ? $p['firm'] : $name . ' crew', 'contact' => $name, 'phone' => $p['phone'], 'city' => $p['city'], 'skills' => fx_keys_to_skills(fx_skills_to_keys($p['services']), ', '), 'crew' => max(1, (int) $p['team_size']), 'note' => mb_substr($p['about'], 0, 200), 'partner_id' => $p['id']));
    update('fx_partners', array('status' => 'Approved', 'sub_id' => $r[0]) + $stamp, 'id = ?', array($p['id']));
    fxe_out(array('ok' => true, 'go' => 'fx_subs.php', 'say' => $name . ' approved as sub-contractor ' . $r[1] . '. PIN ' . $r[2] . ' (shown once). Give it to the partner: Fixio partner login.', 'keep' => 1));
}

/* ---------- sub-contractors ---------- */
if ($do === 'sub_save') {
    $s0 = post('id') !== '' ? row('SELECT * FROM fx_subs WHERE login_id = ?', array(post('id'))) : null;
    $ph = $phone10(post('phone'));
    $gst = mb_strtoupper(trim(post('gstin')));
    $ifsc = mb_strtoupper(trim(post('ifsc')));
    $skills = json_decode(post('skills'), true);
    if (mb_strlen(trim(post('firm'))) < 3) {
        fxe_bad('Enter the firm or crew name.');
    }
    if (mb_strlen(trim(post('name'))) < 2) {
        fxe_bad('Enter the contact person.');
    }
    if (!preg_match('/^[6-9]\d{9}$/', $ph)) {
        fxe_bad('Enter a 10-digit mobile number.');
    }
    if (val('SELECT COUNT(*) FROM fx_subs WHERE phone = ? AND id <> ?', array($ph, $s0 ? $s0['id'] : 0))) {
        fxe_bad('Another sub-contractor has this mobile number.');
    }
    if ($gst !== '' && !preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gst)) {
        fxe_bad('That GSTIN is not in the right format.');
    }
    if ($ifsc !== '' && !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
        fxe_bad('That IFSC is not in the right format.');
    }
    if (!is_array($skills) || !fx_keys_to_skills($skills)) {
        fxe_bad('Tick what they can do.');
    }
    $d = array('firm' => mb_substr(trim(post('firm')), 0, 150), 'contact' => mb_substr(trim(post('name')), 0, 100), 'phone' => $ph, 'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ? mb_substr(post('email'), 0, 120) : '', 'city' => mb_substr(post('city'), 0, 80),
        'gstin' => $gst, 'pan' => mb_strtoupper(mb_substr(trim(post('pan')), 0, 10)), 'crew' => max(0, min(500, (int) post('crew'))), 'skills' => fx_keys_to_skills($skills, ', '), 'bank_name' => mb_substr(post('bname'), 0, 80),
        'bank_acc' => mb_substr(preg_replace('/\s/', '', post('bacc')), 0, 20), 'bank_ifsc' => $ifsc, 'upi' => mb_substr(post('upi'), 0, 80), 'note' => mb_substr(post('note'), 0, 200));
    if ($s0) {
        update('fx_subs', $d, 'id = ?', array($s0['id']));
        fxe_out(array('ok' => true, 'say' => $d['firm'] . ' saved.'));
    }
    $r = $new_sub($d);
    fxe_out(array('ok' => true, 'say' => $d['firm'] . ' added as ' . $r[1] . '. PIN ' . $r[2] . ' (shown once). Give it to the partner: Fixio partner login.', 'keep' => 1));
}
if ($do === 'sub_state' || $do === 'sub_pin') {
    $s = row('SELECT * FROM fx_subs WHERE login_id = ?', array(post('id')));
    if (!$s) {
        fxe_bad('That sub-contractor is not in the database.');
    }
    if ($do === 'sub_pin') {
        $pin = $pin4();
        update('fx_subs', array('pin_hash' => password_hash($pin, PASSWORD_DEFAULT), 'failed_logins' => 0, 'locked_until' => null), 'id = ?', array($s['id']));
        log_activity('Fixio partner PIN reset', $s['login_id'], $s['firm']);
        fxe_out(array('ok' => true, 'say' => $s['firm'] . ' (' . $s['login_id'] . '): new PIN ' . $pin . ' (shown once). Send it to the partner.', 'keep' => 1));
    }
    update('fx_subs', array('is_active' => $s['is_active'] ? 0 : 1), 'id = ?', array($s['id']));
    fxe_out(array('ok' => true, 'say' => $s['firm'] . ' is ' . ($s['is_active'] ? 'paused: their login is closed and no new work can be offered' : 'active') . '.'));
}

/* ---------- warranty and AMC ---------- */
if ($do === 'plans') {
    $L = json_decode(isset($_POST['data']) ? (string) $_POST['data'] : '', true);
    foreach (is_array($L) ? array_slice($L, 0, 60) : array() as $p) {
        $id = isset($p['id']) ? (int) preg_replace('/\D/', '', (string) $p['id']) : 0;
        $nm = mb_substr(trim(isset($p['name']) ? (string) $p['name'] : ''), 0, 80);
        if ($id && $nm !== '') {
            q('UPDATE fx_plans SET name = ?, visits = ?, months = ?, price = ?, included = ? WHERE id = ?', array($nm, max(0, min(52, (int) $p['visits'])), max(1, min(120, (int) $p['months'])), max(0, (float) $p['price']), mb_substr(trim(isset($p['note']) ? (string) $p['note'] : ''), 0, 400), $id));
        }
    }
    fxe_out(array('ok' => true, 'say' => 'Plan saved.'));
}
if ($do === 'plan_add') {
    insert('fx_plans', array('name' => 'New plan', 'visits' => 2, 'months' => 12));
    fxe_out(array('ok' => true, 'say' => 'Plan added. Fill it in.'));
}
if ($do === 'plan_del') {
    // a plan that customers are on is only hidden, so their cover keeps its name
    q('UPDATE fx_plans SET is_active = 0 WHERE id = ?', array($idOf(post('id'))));
    fxe_out(array('ok' => true, 'say' => 'Plan removed.'));
}
if (in_array($do, array('amc_price', 'amc_on', 'amc_visit'), true)) {
    $c = row('SELECT * FROM fx_contracts WHERE id = ?', array($idOf(post('id'))));
    if (!$c) {
        fxe_bad('That contract is not in the database.');
    }
    if ($do === 'amc_price') {
        update('fx_contracts', array('price' => max(0, (float) post('price'))), 'id = ? AND status = ?', array($c['id'], 'requested'));
        fxe_out(array('ok' => true, 'say' => 'Price saved.'));
    }
    if ($do === 'amc_on') {
        $plan = $c['plan_id'] ? row('SELECT months FROM fx_plans WHERE id = ?', array($c['plan_id'])) : null;
        $m = $plan ? max(1, (int) $plan['months']) : 12;
        update('fx_contracts', array('status' => 'active', 'start_date' => today(), 'end_date' => date('Y-m-d', strtotime('+' . $m . ' months -1 day'))), 'id = ? AND status = ?', array($c['id'], 'requested'));
        fxe_out(array('ok' => true, 'say' => 'Contract active for ' . $m . ' months.'));
    }
    if ($c['status'] !== 'active' || !$c['end_date'] || $c['end_date'] < today()) {
        fxe_bad('This cover is not running.');
    }
    $no = next_no('fxwo');
    $id = insert('fx_orders', array('wo_no' => $no, 'customer' => $c['customer'], 'phone' => $c['phone'], 'address' => $c['address'], 'service' => $c['kind'] === 'AMC' ? 'AMC visit' : 'Warranty service', 'title' => mb_substr('Visit under ' . $c['kind'] . ($c['covers'] !== '' ? ' · ' . $c['covers'] : ''), 0, 200),
        'status' => 'new', 'gst_pct' => num(setting('fx_gst', 18)), 'contract_id' => $c['id'], 'client_id' => $c['client_id'], 'source' => 'office', 'created_by' => $USER['id']));
    fx_log($id, 'Visit booked under ' . $c['kind']);
    fxe_out(array('ok' => true, 'go' => 'fx_orders.php?open=' . $no, 'say' => $no . ' booked. Set the date and the team.'));
}

/* ---------- service requests ---------- */
if ($do === 'req_visit' || $do === 'req_done') {
    $r = row("SELECT * FROM fx_requests WHERE id = ? AND status = 'New'", array((int) post('id')));
    if (!$r) {
        fxe_bad('That request is already handled.');
    }
    if ($do === 'req_done') {
        update('fx_requests', array('status' => 'Closed', 'closed_at' => date('Y-m-d H:i:s')), 'id = ?', array($r['id']));
        fxe_out(array('ok' => true, 'say' => $r['req_no'] . ' marked resolved.'));
    }
    $svc = in_array($r['service'], fx_service_list(), true) ? $r['service'] : ($r['under_warranty'] ? 'Warranty service' : 'Handyman');
    $no = next_no('fxwo');
    $id = insert('fx_orders', array('wo_no' => $no, 'customer' => $r['customer'], 'phone' => $r['phone'], 'address' => $r['address'], 'service' => $svc, 'title' => mb_substr($r['note'], 0, 200), 'status' => 'new', 'gst_pct' => num(setting('fx_gst', 18)), 'source' => 'request', 'created_by' => $USER['id']));
    update('fx_requests', array('status' => 'Converted', 'fx_order_id' => $id), 'id = ?', array($r['id']));
    fx_log($id, 'From service request ' . $r['req_no']);
    log_activity('Fixio visit booked from a request', $no, $r['customer']);
    fxe_out(array('ok' => true, 'go' => 'fx_orders.php?open=' . $no, 'say' => 'Visit ' . $no . ' created. Schedule it and assign the team.'));
}
/* ---------- one work order, as the HTML screen holds it ---------- */
if ($do === 'job') {
    $a = json_decode(isset($_POST['data']) ? (string) $_POST['data'] : '', true);
    if (!is_array($a)) {
        fxe_bad('The work order did not arrive.');
    }
    $str = function ($v, $n) {
        return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $n);
    };
    $g = function ($path, $n = 255) use ($a, $str) {
        $x = $a;
        foreach (explode('.', $path) as $k) {
            if (!is_array($x) || !array_key_exists($k, $x)) {
                return '';
            }
            $x = $x[$k];
        }
        return $str($x, $n);
    };
    $person = function ($code, $roles) use ($idOf) {
        $id = $idOf($code);
        return $id && val('SELECT COUNT(*) FROM fx_people WHERE id = ? AND is_active = 1', array($id)) ? $id : null;
    };
    $flow = fx_flow();
    $id = isset($a['phpId']) ? (int) $a['phpId'] : 0;
    $o = $id ? row('SELECT * FROM fx_orders WHERE id = ?', array($id)) : null;
    if ($id && !$o) {
        fxe_bad('That work order is not in the database.');
    }
    $svc = array();
    foreach (isset($a['svc']) && is_array($a['svc']) ? $a['svc'] : array() as $x) {
        if ($str($x, 60) !== '') {
            $svc[] = $str($x, 60);
        }
    }
    $said = array();
    if (!$o) {
        // a new work order made in the office
        $ph = $phone10($g('phone', 20));
        if (!$svc) {
            fxe_bad('Pick at least one thing to install.');
        }
        if (mb_strlen($g('name')) < 2 || !preg_match('/^[6-9]\d{9}$/', $ph) || mb_strlen($g('site')) < 2 || mb_strlen($g('addr')) < 6) {
            fxe_bad('Enter the name, a 10-digit mobile number, the site and its address.');
        }
        $no = next_no('fxwo');
        $id = insert('fx_orders', array('wo_no' => $no, 'customer' => $g('name', 150), 'phone' => $ph, 'address' => $g('addr'), 'site_name' => $g('site', 150), 'pincode' => preg_match('/^\d{6}$/', $g('pin')) ? $g('pin') : '', 'floor_no' => $g('floor', 20),
            'service' => $svc[0], 'svc_list' => mb_substr(implode(', ', $svc), 0, 300), 'title' => $g('notes', 200), 'notes' => $g('notes', 600), 'order_ref' => $g('order', 40), 'pref_date' => date_or_null($g('date')), 'pref_slot' => $g('slot', 30),
            'status' => 'new', 'gst_pct' => num(setting('fx_gst', 18)), 'approve_code' => $pin4(), 'source' => 'office', 'created_by' => $USER['id']));
        fx_log($id, 'Work order created by Boxkart');
        log_activity('Fixio work order booked', $no, $g('name'));
        $o = row('SELECT * FROM fx_orders WHERE id = ?', array($id));
        fxe_out(array('ok' => true, 'id' => $id, 'no' => $no, 'otp' => $o['approve_code'], 'say' => 'Work order ' . $no . ' created.'));
    }
    $set = array();
    $st = $g('st', 12);
    if (!isset($flow[$st])) {
        fxe_bad('That status is not known.');
    }
    // the work order form
    $date = date_or_null($g('sched.date'));
    $team = $idOf($g('team'));
    $team = $team && val('SELECT COUNT(*) FROM fx_teams WHERE id = ?', array($team)) ? $team : null;
    $set += array('amount' => max(0, isset($a['quote']) ? (float) $a['quote'] : 0), 'visit_date' => $date, 'slot' => $date ? $g('sched.slot', 30) : '', 'team_id' => $team, 'tech_id' => $person($g('tech'), 0), 'sup_id' => $person($g('sup'), 0), 'qc_id' => $person($g('qc'), 0));
    if ($svc) {
        $set['service'] = $svc[0];
        $set['svc_list'] = mb_substr(implode(', ', $svc), 0, 300);
    }
    if ($st !== $o['status']) {
        $set['status'] = $st;
        if ($st === 'completed') {
            $set += array('completed_at' => date('Y-m-d H:i:s'), 'warranty_months' => (int) setting('fx_warranty_months', 12), 'approval' => 'Marked complete by Boxkart (' . $USER['name'] . ')', 'approved_by' => 'admin');
            log_activity('Fixio work order completed', $o['wo_no'], $o['customer']);
        }
        if ($st === 'cancelled' && $o['cancel_reason'] === '') {
            $set['cancel_reason'] = 'Cancelled by Boxkart';
        }
        $said[] = $flow[$st][0];
    }
    // payment
    $pst = in_array($g('pay.st', 10), array('', 'claimed', 'paid'), true) ? $g('pay.st', 10) : '';
    if (isset($a['pay']) && is_array($a['pay']) && ($pst !== $o['pay_state'] || $g('pay.mode', 20) !== $o['pay_mode'] || $g('pay.ref', 40) !== $o['pay_ref'])) {
        $set += array('pay_state' => $pst, 'pay_mode' => $g('pay.mode', 20), 'pay_ref' => $g('pay.ref', 40));
        if ($pst === 'paid' && $o['pay_state'] !== 'paid') {
            $set['pay_at'] = date('Y-m-d H:i:s');
            // the receipt goes into the project's money, so the profit and loss shows it as received
            $total = round($set['amount'] * (1 + (float) $o['gst_pct'] / 100));
            $got = (float) val("SELECT COALESCE(SUM(amount), 0) FROM fx_money WHERE order_id = ? AND kind = 'receipt'", array($id));
            if ($total - $got > 0) {
                insert('fx_money', array('order_id' => $id, 'kind' => 'receipt', 'head' => '', 'amount' => $total - $got, 'mdate' => today(), 'note' => mb_substr(trim($g('pay.mode', 20) . ' ' . $g('pay.ref', 40)), 0, 250), 'by_name' => $USER['name']));
            }
        }
        $said[] = 'Payment saved';
    }
    // a new date the customer asked for: applied or declined on the screen
    if ($o['rq_date'] && empty($a['rq'])) {
        $set += array('rq_date' => null, 'rq_slot' => '', 'rq_why' => '');
    }
    // booking details
    if (isset($a['work']) && is_array($a['work'])) {
        $set += array('site_contact' => $g('client.contact', 100), 'site_phone' => $g('client.cphone', 20), 'city' => $g('loc.city', 80), 'map_link' => preg_match('#^https?://#i', $g('loc.map')) ? $g('loc.map') : '', 'floor_no' => $g('loc.floorNo', 20),
            'sd_on' => !empty($a['shut']) ? 1 : 0, 'sd_date' => !empty($a['shut']) ? date_or_null($g('shut.date')) : null, 'sd_from' => $g('shut.from', 10), 'sd_to' => $g('shut.to', 10), 'sd_hours' => trim($g('shut.from', 10) . ($g('shut.to', 10) !== '' ? ' to ' . $g('shut.to', 10) : '')), 'sd_note' => $g('shut.note', 200),
            'fac_stay' => $g('fac.accom') === 'Yes' ? 1 : 0, 'fac_food' => $g('fac.food') === 'Yes' ? 1 : 0, 'fac_bath' => $g('fac.bath') === 'Yes' ? 1 : 0, 'fac_note' => $g('fac.note', 200));
        $rows = array();
        $sum = 0;
        $badRow = false;
        foreach (array_slice($a['work'], 0, 80) as $w) {
            $wd = isset($w['w']) ? (int) $w['w'] : 0;
            $h = isset($w['h']) ? (int) $w['h'] : 0;
            $qty = isset($w['qty']) ? max(1, min(99, (int) $w['qty'])) : 1;
            $badRow = $badRow || $str(isset($w['room']) ? $w['room'] : '', 80) === '' || $wd < 100 || $wd > 15000 || $h < 50 || $h > 5000;
            $sq = round($wd * $h / 92903.04 * $qty, 2);
            $sum += $sq;
            $rows[] = array('order_id' => $id, 'room' => $str($w['room'], 80), 'work' => $str(isset($w['work']) ? $w['work'] : '', 150), 'wtype' => $str(isset($w['type']) ? $w['type'] : '', 20), 'w' => $wd, 'h' => $h, 'd' => isset($w['d']) ? max(0, min(5000, (int) $w['d'])) : 0, 'qty' => $qty, 'sqft' => $sq);
        }
        $now = rows('SELECT room, work, wtype, w, h, d, qty FROM fx_works WHERE order_id = ? ORDER BY id', array($id));
        $same = count($now) === count($rows);
        foreach ($rows as $i => $r) {
            $same = $same && $now[$i]['room'] === $r['room'] && $now[$i]['work'] === $r['work'] && $now[$i]['wtype'] === $r['wtype'] && (int) $now[$i]['w'] === $r['w'] && (int) $now[$i]['h'] === $r['h'] && (int) $now[$i]['d'] === $r['d'] && (int) $now[$i]['qty'] === $r['qty'];
        }
        if (!$same) {
            if ($badRow) {
                fxe_bad('Check the work lines: room, work, type, width and height.');
            }
            q('DELETE FROM fx_works WHERE order_id = ?', array($id));
            foreach ($rows as $r) {
                insert('fx_works', $r);
            }
            $set['sqft'] = round($sum, 2);
            $said[] = 'Booking details saved';
        }
    }
    $ids = array();
    $files = array();
    $n0 = function ($v) {
        return max(0, (float) preg_replace('/[^0-9.]/', '', is_scalar($v) ? (string) $v : ''));
    };
    /* ----- schedule and quotation ----- */
    if (isset($a['plan']) && is_array($a['plan'])) {
        $P = $a['plan'];
        $days = array();
        foreach (isset($P['days']) && is_array($P['days']) ? array_slice($P['days'], 0, 60) : array() as $d) {
            $dt = date_or_null(isset($d['date']) ? $str($d['date'], 10) : '');
            if ($dt) {
                $days[] = array($dt, max(0, min(50, (int) (isset($d['crew']) ? $d['crew'] : 0))), $str(isset($d['work']) ? $d['work'] : '', 160));
            }
        }
        $mode = isset($P['inst']['mode']) && $P['inst']['mode'] === 'lump' ? 'lump' : 'sqft';
        $rate = $n0(isset($P['inst']['rate']) ? $P['inst']['rate'] : 0);
        $isq = $n0(isset($P['inst']['sqft']) ? $P['inst']['sqft'] : 0);
        $opt = function ($k) use ($P, $n0) {
            return !empty($P['opts'][$k]['on']) ? $n0(isset($P['opts'][$k]['amt']) ? $P['opts'][$k]['amt'] : 0) : 0;
        };
        $T = isset($P['travel']) && is_array($P['travel']) && !empty($P['travel']['on']) ? $P['travel'] : array();
        $tv = function ($k) use ($T, $n0) {
            return isset($T[$k]) ? $n0($T[$k]) : 0;
        };
        $maxCrew = 0;
        $lines = array();
        foreach ($days as $d) {
            $maxCrew = max($maxCrew, $d[1]);
            $lines[] = $d[2];
        }
        $d = array('start_date' => date_or_null($str(isset($P['start']) ? $P['start'] : '', 10)) ?: ($days ? $days[0][0] : null), 'days' => max(1, count($days)), 'skip_sunday' => !empty($P['skipSun']) ? 1 : 0, 'crew' => max(1, $maxCrew), 'plan' => mb_substr(implode("\n", $lines), 0, 2000),
            'basis' => $mode, 'rate' => $rate, 'inst_sqft' => $isq, 'install' => $mode === 'sqft' ? round($rate * $isq) : $n0(isset($P['inst']['amt']) ? $P['inst']['amt'] : 0),
            'opt_clean' => $opt('clean'), 'opt_sheet' => $opt('floor'), 'opt_deep' => $opt('deep'), 'note_clean' => $str(isset($P['opts']['clean']['note']) ? $P['opts']['clean']['note'] : '', 120), 'note_sheet' => $str(isset($P['opts']['floor']['note']) ? $P['opts']['floor']['note'] : '', 120), 'note_deep' => $str(isset($P['opts']['deep']['note']) ? $P['opts']['deep']['note'] : '', 120),
            'travel_place' => $T ? $str(isset($T['place']) ? $T['place'] : '', 60) : '', 'travel_km' => $tv('km'), 'km_rate' => $tv('kmRate'), 'stay_nights' => (int) $tv('nights'), 'stay_rate' => $tv('nightRate'), 'da_days' => (int) $tv('daDays'), 'da_crew' => (int) $tv('daCrew'), 'da_rate' => $tv('daRate'),
            'gst_pct' => (float) $o['gst_pct'], 'valid_until' => date_or_null($str(isset($P['valid']) ? $P['valid'] : '', 10)), 'terms' => $str(isset($P['notes']) ? $P['notes'] : '', 600), 'by_name' => $USER['name']);
        $last = fx_quote_latest($id);
        $sentTop = (int) val("SELECT COALESCE(MAX(version), 0) FROM fx_quotes WHERE order_id = ? AND status <> 'draft'", array($id));
        $send = isset($P['st'], $P['v']) && $P['st'] === 'sent' && (int) $P['v'] > $sentTop;
        if ($send && (!$d['start_date'] || !$days || $d['install'] <= 0)) {
            fxe_bad('To submit, give the start date, the day plan and the installation charge.');
        }
        // has the content changed since the stored one? (the screen sends the plan with every save of the work order)
        $same = false;
        if ($last && !$send) {
            $dr = rows('SELECT pdate AS date, crew, work FROM fx_quote_days WHERE quote_id = ? ORDER BY day_no', array($last['id']));
            $same = fx_plan_canon(fx_plan_view($last, $o['sqft'], $dr ? $dr : null)) === fx_plan_canon($P);
        } elseif (!$last && !$send && !$days && $d['install'] <= 0) {
            // an empty form that was never filled in
            $same = true;
        }
        if (!$same) {
            if ($send) {
                $d['status'] = 'sent';
                $d['sent_at'] = date('Y-m-d H:i:s');
            }
            if ($last && $last['status'] === 'draft') {
                update('fx_quotes', $d, 'id = ?', array($last['id']));
                $qid = (int) $last['id'];
                $ver = (int) $last['version'];
            } else {
                if ($send) {
                    q("UPDATE fx_quotes SET status = 'old' WHERE order_id = ? AND status IN ('sent', 'changes')", array($id));
                }
                $ver = $last ? (int) $last['version'] + 1 : 1;
                $qid = insert('fx_quotes', $d + array('order_id' => $id, 'version' => $ver, 'status' => $send ? 'sent' : 'draft'));
            }
            if ($send) {
                q("UPDATE fx_quotes SET status = 'old' WHERE order_id = ? AND status IN ('sent', 'changes') AND id <> ?", array($id, $qid));
            }
            q('DELETE FROM fx_quote_days WHERE quote_id = ?', array($qid));
            foreach ($days as $i => $x) {
                insert('fx_quote_days', array('quote_id' => $qid, 'day_no' => $i + 1, 'pdate' => $x[0], 'crew' => $x[1], 'work' => $x[2]));
            }
            $said[] = $send ? 'Schedule and quotation v' . $ver . ' sent to the client' : 'Draft of the schedule and quotation saved';
            $ids['planV'] = $ver;
        }
    }
    /* ----- daily progress ----- */
    foreach (isset($a['daily']) && is_array($a['daily']) ? array_slice($a['daily'], 0, 120) : array() as $x) {
        $dt = date_or_null($str(isset($x['date']) ? $x['date'] : '', 10));
        $done = $str(isset($x['done']) ? $x['done'] : '', 500);
        if (!$dt || $dt > today() || $done === '') {
            continue;
        }
        $row = array('done' => $done, 'pct' => max(0, min(100, (int) (isset($x['pct']) ? $x['pct'] : 0))), 'crew' => max(0, min(100, (int) (isset($x['crew']) ? $x['crew'] : 0))), 'issues' => $str(isset($x['issue']) ? $x['issue'] : '', 300), 'tomorrow' => $str(isset($x['next']) ? $x['next'] : '', 300));
        $xid = isset($x['id']) && preg_match('/^p(\d+)$/', (string) $x['id'], $mm) ? (int) $mm[1] : 0;
        $pr = $xid ? row('SELECT * FROM fx_progress WHERE id = ? AND order_id = ?', array($xid, $id)) : row('SELECT * FROM fx_progress WHERE order_id = ? AND pdate = ? ORDER BY id DESC LIMIT 1', array($id, $dt));
        if ($pr) {
            if ($pr['done'] !== $row['done'] || (int) $pr['pct'] !== $row['pct'] || (int) $pr['crew'] !== $row['crew'] || $pr['issues'] !== $row['issues'] || $pr['tomorrow'] !== $row['tomorrow']) {
                update('fx_progress', $row, 'id = ?', array($pr['id']));
                $said[] = 'Day update saved';
            }
            $prid = (int) $pr['id'];
        } else {
            $prid = insert('fx_progress', $row + array('order_id' => $id, 'pdate' => $dt, 'day_no' => max(1, (int) (isset($x['day']) ? $x['day'] : 1)), 'by_name' => $USER['name']));
            $said[] = 'Day update posted';
        }
        if (!$xid && isset($x['id'])) {
            $ids[(string) $x['id']] = 'p' . $prid;
        }
        foreach (isset($x['photos']) && is_array($x['photos']) ? array_slice($x['photos'], 0, 12) : array() as $f) {
            if (isset($f['id'], $f['data']) && !preg_match('/^fxf\d+$/', (string) $f['id'])) {
                $r = fx_file_keep_data($id, $prid, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $USER['name'], array('jpg', 'jpeg', 'png', 'webp'));
                if (!$r[0]) {
                    fxe_bad($r[1]);
                }
                $files[(string) $f['id']] = 'fxf' . $r[0];
            }
        }
    }
    /* ----- sub-contract: offer, terms, take back, close, claims, payments ----- */
    if (array_key_exists('sc', $a)) {
        $cur = row("SELECT * FROM fx_sub_jobs WHERE order_id = ? AND status NOT IN ('withdrawn') ORDER BY id DESC LIMIT 1", array($id));
        $live = $cur && $cur['status'] !== 'declined' ? $cur : null;
        $sc = is_array($a['sc']) ? $a['sc'] : null;
        $bas = array('lump' => 'lump', 'sqft' => 'sqft', 'day' => 'crewday', 'unit' => 'unit');
        if (!$sc || (isset($sc['st']) && $sc['st'] === 'declined')) {
            if ($live && !$sc) {
                if (val("SELECT COUNT(*) FROM fx_money WHERE sub_job_id = ? AND kind = 'partner'", array($live['id']))) {
                    fxe_bad('This partner has been paid on this job. Settle with them first.');
                }
                update('fx_sub_jobs', array('status' => 'withdrawn', 'decided_at' => date('Y-m-d H:i:s')), 'id = ?', array($live['id']));
                $said[] = 'Work taken back from the partner';
            }
        } else {
            $sub = row('SELECT * FROM fx_subs WHERE login_id = ?', array($str(isset($sc['sub']) ? $sc['sub'] : '', 20)));
            $amt = round($n0(isset($sc['amt']) ? $sc['amt'] : 0), 2);
            if (!$sub || $amt <= 0 || $str(isset($sc['scope']) ? $sc['scope'] : '', 500) === '') {
                fxe_bad('Choose the sub-contractor, and give the scope and the agreed amount.');
            }
            $terms = array('scope' => $str($sc['scope'], 500), 'basis' => isset($sc['basis'], $bas[$sc['basis']]) ? $bas[$sc['basis']] : 'lump', 'rate' => $n0(isset($sc['rate']) ? $sc['rate'] : 0), 'qty' => $n0(isset($sc['qty']) ? $sc['qty'] : 0), 'amount' => $amt, 'finish_by' => date_or_null($str(isset($sc['by']) ? $sc['by'] : '', 10)), 'note' => $str(isset($sc['note']) ? $sc['note'] : '', 250));
            if (!$live || (int) $live['sub_id'] !== (int) $sub['id']) {
                if ($live) {
                    if (val("SELECT COUNT(*) FROM fx_money WHERE sub_job_id = ? AND kind = 'partner'", array($live['id']))) {
                        fxe_bad('This partner has been paid on this job. Settle with them before changing the partner.');
                    }
                    update('fx_sub_jobs', array('status' => 'withdrawn', 'decided_at' => date('Y-m-d H:i:s')), 'id = ?', array($live['id']));
                }
                if (!$sub['is_active']) {
                    fxe_bad($sub['firm'] . ' is paused. Make them active first.');
                }
                $sjid = insert('fx_sub_jobs', $terms + array('order_id' => $id, 'sub_id' => $sub['id'], 'by_name' => $USER['name']));
                $live = row('SELECT * FROM fx_sub_jobs WHERE id = ?', array($sjid));
                $said[] = 'Offered to ' . $sub['firm'];
            } else {
                $chg = false;
                foreach ($terms as $k => $v) {
                    $chg = $chg || (string) (is_float($v) ? round($v, 2) : $v) !== (string) (in_array($k, array('rate', 'qty', 'amount'), true) ? round((float) $live[$k], 2) : $live[$k]);
                }
                if ($chg && $live['status'] !== 'closed') {
                    update('fx_sub_jobs', $terms, 'id = ?', array($live['id']));
                    $said[] = 'Sub-contract terms saved';
                }
                if (isset($sc['st']) && $sc['st'] === 'closed' && $live['status'] === 'complete') {
                    update('fx_sub_jobs', array('status' => 'closed', 'closed_at' => date('Y-m-d H:i:s')), 'id = ?', array($live['id']));
                    $said[] = 'Sub-contract closed';
                }
            }
            $sj = (int) $live['id'];
            // extra work: decided claims and extras approved by the office
            foreach (isset($sc['claims']) && is_array($sc['claims']) ? array_slice($sc['claims'], 0, 60) : array() as $c) {
                $cst = isset($c['st']) ? (string) $c['st'] : '';
                if (isset($c['id']) && preg_match('/^c(\d+)$/', (string) $c['id'], $mm)) {
                    if (in_array($cst, array('approved', 'rejected'), true)) {
                        $nn = q("UPDATE fx_claims SET status = ?, decided_by = ? WHERE id = ? AND sub_job_id = ? AND status = 'Claimed'", array($cst === 'approved' ? 'Approved' : 'Rejected', $USER['name'], (int) $mm[1], $sj));
                        if ($nn && $nn->rowCount()) {
                            $said[] = 'Claim ' . $cst;
                        }
                    }
                } elseif (isset($c['id']) && $cst === 'approved' && $n0(isset($c['amt']) ? $c['amt'] : 0) > 0 && $str(isset($c['t']) ? $c['t'] : '', 300) !== '') {
                    $ids[(string) $c['id']] = 'c' . insert('fx_claims', array('sub_job_id' => $sj, 'note' => $str($c['t'], 300), 'amount' => round($n0($c['amt']), 2), 'status' => 'Approved', 'decided_by' => $USER['name']));
                    $said[] = 'Extra added';
                }
            }
            // payments to the partner: new ones are added, removed ones are deleted
            $keep = array();
            foreach (isset($sc['pays']) && is_array($sc['pays']) ? array_slice($sc['pays'], 0, 120) : array() as $y) {
                if (isset($y['id']) && preg_match('/^m(\d+)$/', (string) $y['id'], $mm)) {
                    $keep[] = (int) $mm[1];
                } elseif (isset($y['id']) && $n0(isset($y['amt']) ? $y['amt'] : 0) > 0) {
                    $pd = date_or_null($str(isset($y['date']) ? $y['date'] : '', 10)) ?: today();
                    if ($pd > today()) {
                        fxe_bad('The payment date cannot be in the future.');
                    }
                    $mid = insert('fx_money', array('order_id' => $id, 'kind' => 'partner', 'head' => '', 'amount' => round($n0($y['amt']), 2), 'mdate' => $pd, 'sub_job_id' => $sj, 'note' => $str(isset($y['note']) ? $y['note'] : '', 250), 'by_name' => $USER['name'],
                        'pay_kind' => $str(isset($y['kind']) ? $y['kind'] : '', 20), 'pay_mode' => $str(isset($y['mode']) ? $y['mode'] : '', 20), 'pay_ref' => $str(isset($y['ref']) ? $y['ref'] : '', 40)));
                    $ids[(string) $y['id']] = 'm' . $mid;
                    $keep[] = $mid;
                    $said[] = 'Payment to the partner saved';
                }
            }
            foreach (rows("SELECT id FROM fx_money WHERE sub_job_id = ? AND kind = 'partner'", array($sj)) as $m) {
                if (!in_array((int) $m['id'], $keep, true)) {
                    q('DELETE FROM fx_money WHERE id = ?', array($m['id']));
                    $said[] = 'Payment removed';
                }
            }
        }
    }
    /* ----- other expenses ----- */
    if (isset($a['exp']) && is_array($a['exp'])) {
        $heads = array('mat' => 'Material', 'trans' => 'Transport', 'travel' => 'Travel', 'stay' => 'Stay', 'food' => 'Food', 'help' => 'Helpers', 'wage' => 'In-house wages', 'tools' => 'Tools', 'other' => 'Other');
        $keep = array();
        foreach (array_slice($a['exp'], 0, 300) as $x) {
            if (isset($x['id']) && preg_match('/^m(\d+)$/', (string) $x['id'], $mm)) {
                $keep[] = (int) $mm[1];
                continue;
            }
            $amt = round($n0(isset($x['amt']) ? $x['amt'] : 0), 2);
            $ed = date_or_null($str(isset($x['date']) ? $x['date'] : '', 10)) ?: today();
            if (!isset($x['id']) || $amt <= 0) {
                continue;
            }
            if ($ed > today()) {
                fxe_bad('The expense date cannot be in the future.');
            }
            $mid = insert('fx_money', array('order_id' => $id, 'kind' => 'expense', 'head' => isset($x['cat'], $heads[$x['cat']]) ? $heads[$x['cat']] : 'Other', 'amount' => $amt, 'mdate' => $ed, 'note' => $str(isset($x['note']) ? $x['note'] : '', 250), 'by_name' => $USER['name'], 'paid_to' => $str(isset($x['to']) ? $x['to'] : '', 80)));
            $ids[(string) $x['id']] = 'm' . $mid;
            $keep[] = $mid;
            $said[] = 'Expense added';
            foreach (isset($x['files']) && is_array($x['files']) ? array_slice($x['files'], 0, 4) : array() as $f) {
                if (isset($f['id'], $f['data'])) {
                    $r = fx_file_keep_data($id, null, $mid, isset($f['name']) ? $f['name'] : 'bill.jpg', $f['data'], $USER['name']);
                    if ($r[0]) {
                        $files[(string) $f['id']] = 'fxf' . $r[0];
                    }
                }
            }
        }
        foreach (rows("SELECT id FROM fx_money WHERE order_id = ? AND kind = 'expense'", array($id)) as $m) {
            if (!in_array((int) $m['id'], $keep, true)) {
                q('DELETE FROM fx_money WHERE id = ?', array($m['id']));
                q('UPDATE fx_files SET money_id = NULL WHERE money_id = ?', array($m['id']));
                $said[] = 'Expense removed';
            }
        }
    }
    update('fx_orders', $set, 'id = ?', array($id));
    // the lines the screen wrote on the timeline since the last save
    foreach (isset($a['newHist']) && is_array($a['newHist']) ? array_slice($a['newHist'], 0, 12) : array() as $h) {
        $t = $str(isset($h['t']) ? $h['t'] : '', 400);
        if ($t !== '') {
            fx_log($id, $t);
        }
    }
    fxe_out(array('ok' => true, 'id' => $id, 'no' => $o['wo_no'], 'ids' => (object) $ids, 'files' => (object) $files, 'say' => $said ? $o['wo_no'] . ': ' . implode(' · ', array_unique($said)) : $o['wo_no'] . ' saved in the database'));
}

/* ---------- a customer who agreed by phone, or has no client login: the office records the acceptance ---------- */
if ($do === 'quote_accept') {
    $o = row("SELECT * FROM fx_orders WHERE id = ? AND status NOT IN ('completed', 'cancelled')", array((int) post('id')));
    $qt = $o ? row("SELECT * FROM fx_quotes WHERE order_id = ? AND status = 'sent' ORDER BY version DESC LIMIT 1", array($o['id'])) : null;
    if (!$qt) {
        fxe_bad('There is no quotation waiting for the client on this work order.');
    }
    foreach (array('clean', 'sheet', 'deep') as $k) {
        $qt['pick_' . $k] = $qt['opt_' . $k] > 0 && post('pick_' . $k) === '1' ? 1 : 0;
    }
    $c = fx_quote_calc($qt, true);
    q("UPDATE fx_quotes SET status = 'accepted', pick_clean = ?, pick_sheet = ?, pick_deep = ?, decided_at = NOW(), client_note = ? WHERE id = ?", array($qt['pick_clean'], $qt['pick_sheet'], $qt['pick_deep'], 'Accepted by phone, recorded by ' . $USER['name'], $qt['id']));
    q("UPDATE fx_orders SET amount = ?, visit_date = COALESCE(visit_date, ?), status = CASE WHEN status IN ('new', 'confirmed') THEN 'scheduled' ELSE status END WHERE id = ?", array($c['sub'], $qt['start_date'], $o['id']));
    fx_log($o['id'], 'Quotation version ' . $qt['version'] . ' accepted for the client by the office: ' . money($c['total']) . ' with GST');
    fxe_out(array('ok' => true, 'go' => 'fx_orders.php?open=' . $o['wo_no'], 'say' => 'Recorded as accepted. The charge is ' . money($c['sub']) . ' before GST.'));
}
/* ---------- photo and video proof added in the office ---------- */
if ($do === 'proof') {
    $o = row('SELECT * FROM fx_orders WHERE id = ?', array((int) post('id')));
    $kind = post('kind');
    if (!$o || !in_array($kind, array('before', 'after', 'video'), true)) {
        fxe_bad('That work order is not in the database.');
    }
    $files = json_decode(isset($_POST['files']) ? (string) $_POST['files'] : '', true);
    $n = 0;
    foreach (is_array($files) ? array_slice($files, 0, $kind === 'video' ? 1 : 12) : array() as $f) {
        if (isset($f['data'])) {
            $r = fx_file_keep_data($o['id'], null, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $USER['name'], $kind === 'video' ? array('mp4', 'mov', 'webm') : array('jpg', 'jpeg', 'png', 'webp'));
            if (!$r[0]) {
                fxe_bad($r[1]);
            }
            q('UPDATE fx_files SET kind = ? WHERE id = ?', array($kind, $r[0]));
            $n++;
        }
    }
    if (!$n) {
        fxe_bad('The file did not arrive.');
    }
    fx_log($o['id'], $n . ' ' . ($kind === 'video' ? 'video' : $kind . ' photo' . ($n > 1 ? 's' : '')) . ' added');
    fxe_out(array('ok' => true, 'go' => 'fx_orders.php?open=' . $o['wo_no'], 'say' => 'Added.'));
}
fxe_bad('Unknown request.');
