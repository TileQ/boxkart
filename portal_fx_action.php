<?php
/**
 * Boxkart · client portal · Fixio on the HTML's own pages: everything the client can send (JSON)
 *   book      a new booking            qok      accept the charge         resch    ask for a new date      cancel   cancel the booking
 *   plan_ok   accept the schedule and quotation   plan_chg   ask for changes    paid     "I have paid" with the UTR
 *   approve   approve the completed work, with a rating   fix   something is not right   sr   a service request   amc   ask for an AMC plan
 * A client reaches only their own work orders. Every amount is worked out here; nothing sent by the browser is trusted for money.
 */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
function pfx_out($a)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a);
    exit;
}
function pfx_bad($m)
{
    pfx_out(array('ok' => false, 'msg' => $m));
}
if (!is_post()) {
    redirect('portal_units.php?pg=fixio');
}
if (in_array($C['role'], array('site', 'viewer'), true)) {
    pfx_bad('Your login cannot do that. Ask your firm\'s super admin.');
}
$op = post('op');
if (assist_on()) {
    if (in_array($op, array('qok', 'plan_ok', 'plan_chg', 'paid', 'approve', 'fix', 'cancel'), true)) {
        pfx_bad(assist_blocked_msg());
    }
    if ($op !== 'seen') {
        assist_note($op === 'book' ? 'Booked a Fixio installation' : ($op === 'sr' ? 'Sent a Fixio service request' : ($op === 'amc' ? 'Asked for an AMC plan' : 'Fixio: ' . $op)));
    }
}
$who = $C['person'] . ' (client)';
$cid = (int) $C['id'];
$txt = function ($k, $n) {
    return mb_substr(trim(preg_replace('/\s+/', ' ', isset($_POST[$k]) ? (string) $_POST[$k] : '')), 0, $n);
};
$ph10 = function ($s) {
    $d = preg_replace('/\D/', '', (string) $s);
    return strlen($d) === 12 && substr($d, 0, 2) === '91' ? substr($d, 2) : $d;
};
$log = function ($id, $note) use ($who) {
    fx_log($id, $note, $who);
};
$done = function ($o, $say) {
    pfx_out(array('ok' => true, 'tab' => 'jobs', 'sel' => $o['wo_no'], 'say' => $say));
};
$canMove = array('new', 'confirmed', 'scheduled', 'assigned', 'hold');

/* ---------- a new booking: the HTML's five-part form ---------- */
if ($op === 'book') {
    $a = json_decode(isset($_POST['data']) ? (string) $_POST['data'] : '', true);
    if (!is_array($a)) {
        pfx_bad('The booking did not arrive.');
    }
    $s = function ($v, $n) {
        return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $n);
    };
    $g = function ($path, $n = 255) use ($a, $s) {
        $x = $a;
        foreach (explode('.', $path) as $k) {
            if (!is_array($x) || !array_key_exists($k, $x)) {
                return '';
            }
            $x = $x[$k];
        }
        return $s($x, $n);
    };
    $list = fx_service_list();
    $svc = array();
    foreach (isset($a['svc']) && is_array($a['svc']) ? $a['svc'] : array() as $x) {
        if (in_array($s($x, 60), $list, true)) {
            $svc[] = $s($x, 60);
        }
    }
    $phone = $ph10($g('client.phone', 20) !== '' ? $g('client.phone', 20) : $g('phone', 20));
    $name = $g('client.name', 150) !== '' ? $g('client.name', 150) : $g('name', 150);
    $date = date_or_null($g('date', 10));
    if (!$svc) {
        pfx_bad('Pick at least one thing to install.');
    }
    if (mb_strlen($name) < 2 || !preg_match('/^[6-9]\d{9}$/', $phone) || mb_strlen($g('site')) < 2 || mb_strlen($g('addr')) < 6 || !preg_match('/^\d{6}$/', $g('pin'))) {
        pfx_bad('Enter your name, a 10-digit mobile number, the site, its address and the 6-digit pincode.');
    }
    if (!$date || $date <= today()) {
        pfx_bad('Pick a date from tomorrow.');
    }
    $rows = array();
    $sum = 0;
    foreach (isset($a['work']) && is_array($a['work']) ? array_slice($a['work'], 0, 80) : array() as $w) {
        $wd = isset($w['w']) ? (int) $w['w'] : 0;
        $h = isset($w['h']) ? (int) $w['h'] : 0;
        $qty = isset($w['qty']) ? max(1, min(99, (int) $w['qty'])) : 1;
        if ($s(isset($w['room']) ? $w['room'] : '', 80) === '' || $s(isset($w['work']) ? $w['work'] : '', 150) === '' || $wd < 100 || $wd > 15000 || $h < 50 || $h > 5000) {
            pfx_bad('Each work needs its room name, work, type, width and height (mm) and quantity.');
        }
        $sq = round($wd * $h / 92903.04 * $qty, 2);
        $sum += $sq;
        $rows[] = array('room' => $s($w['room'], 80), 'work' => $s($w['work'], 150), 'wtype' => $s(isset($w['type']) ? $w['type'] : '', 20), 'w' => $wd, 'h' => $h, 'd' => isset($w['d']) ? max(0, min(5000, (int) $w['d'])) : 0, 'qty' => $qty, 'sqft' => $sq);
    }
    if (!$rows) {
        pfx_bad('Add at least one work with its room, type and size.');
    }
    if ((int) val('SELECT COUNT(*) FROM fx_orders WHERE client_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', array($cid)) >= 10) {
        pfx_bad('That is many bookings in one hour. Please call Fixio.');
    }
    $fac = array('accom' => $g('fac.accom', 40), 'food' => $g('fac.food', 40), 'bath' => $g('fac.bath', 40));
    $facNote = array();
    foreach (array('accom' => 'Accommodation', 'food' => 'Food') as $k => $t) {
        if ($fac[$k] !== '' && !in_array($fac[$k], array('Provided by client', 'Not available', 'Not provided', 'Yes', 'No'), true)) {
            $facNote[] = $t . ': ' . $fac[$k];
        }
    }
    $shut = isset($a['shut']) && is_array($a['shut']);
    $no = next_no('fxwo');
    $id = insert('fx_orders', array('wo_no' => $no, 'client_id' => $cid, 'company' => $g('client.firm', 150) !== '' ? $g('client.firm', 150) : $C['company'], 'customer' => $name, 'phone' => $phone, 'email' => filter_var($g('client.email', 120), FILTER_VALIDATE_EMAIL) ? $g('client.email', 120) : '',
        'site_contact' => $g('client.contact', 100), 'site_phone' => preg_match('/^[6-9]\d{9}$/', $ph10($g('client.cphone', 20))) ? $ph10($g('client.cphone', 20)) : '', 'site_name' => $g('site', 150), 'address' => $g('addr'), 'pincode' => $g('pin', 6), 'city' => $g('loc.city', 80),
        'map_link' => preg_match('#^https?://#i', $g('loc.map')) ? $g('loc.map') : '', 'floor_no' => $g('loc.floorNo', 20) !== '' ? $g('loc.floorNo', 20) : $g('floor', 20), 'service' => $svc[0], 'svc_list' => mb_substr(implode(', ', $svc), 0, 300), 'title' => $g('notes', 200), 'notes' => $g('notes', 600),
        'order_ref' => $g('order', 40), 'pref_date' => $date, 'pref_slot' => $g('slot', 30), 'sd_on' => $shut ? 1 : 0, 'sd_date' => $shut ? date_or_null($g('shut.date', 10)) : null, 'sd_from' => $g('shut.from', 10), 'sd_to' => $g('shut.to', 10),
        'sd_hours' => trim($g('shut.from', 10) . ($g('shut.to', 10) !== '' ? ' to ' . $g('shut.to', 10) : '')), 'sd_note' => mb_substr(trim(($g('shut.what', 40) !== '' ? $g('shut.what', 40) . '. ' : '') . $g('shut.note', 160)), 0, 200),
        'fac_stay' => in_array($fac['accom'], array('Provided by client', 'Yes'), true) ? 1 : 0, 'fac_food' => in_array($fac['food'], array('Provided by client', 'Yes'), true) ? 1 : 0, 'fac_bath' => in_array($fac['bath'], array('Available', 'Yes'), true) ? 1 : 0,
        'fac_note' => mb_substr(trim(implode('; ', $facNote) . ($g('fac.note', 160) !== '' ? ($facNote ? '. ' : '') . $g('fac.note', 160) : '')), 0, 200), 'cad_link' => preg_match('#^https?://#i', $g('cadLink')) ? $g('cadLink') : '', 'sqft' => round($sum, 2),
        'status' => 'new', 'gst_pct' => num(setting('fx_gst', 18)), 'approve_code' => (string) random_int(1000, 9999), 'source' => 'portal'));
    foreach ($rows as $r) {
        insert('fx_works', $r + array('order_id' => $id));
    }
    $log($id, 'Booking received · ' . count($rows) . ' work' . (count($rows) === 1 ? '' : 's') . ', ' . number_format($sum, 2) . ' sq.ft');
    log_activity('Fixio booking from a client', $no, $C['company']);
    pfx_out(array('ok' => true, 'tab' => 'jobs', 'sel' => $no, 'say' => 'Booked ' . $no . '. Boxkart confirms the team, the time and the charge.'));
}

/* ---------- a service request, and an AMC plan ---------- */
if ($op === 'sr') {
    $job = row("SELECT * FROM fx_orders WHERE id = ? AND client_id = ? AND status = 'completed'", array((int) post('job'), $cid));
    $t = $txt('txt', 600);
    $type = in_array(post('type'), array('Repair under warranty', 'Adjustment', 'Damage', 'Other'), true) ? post('type') : 'Other';
    if (!$job) {
        pfx_bad('Choose a completed job.');
    }
    if (mb_strlen($t) < 5) {
        pfx_bad('Describe what needs attention.');
    }
    $war = $job['completed_at'] && $job['warranty_months'] > 0 && strtotime($job['completed_at'] . ' +' . (int) $job['warranty_months'] . ' months') > time();
    $no = next_no('fxreq');
    $rid = insert('fx_requests', array('req_no' => $no, 'customer' => $job['company'] !== '' ? $job['company'] : $job['customer'], 'phone' => $job['phone'], 'address' => $job['address'], 'service' => $job['service'], 'note' => mb_substr($t, 0, 400), 'source' => 'portal', 'status' => 'New',
        'client_id' => $cid, 'job_id' => $job['id'], 'rtype' => $type, 'under_warranty' => $war ? 1 : 0));
    $ph = json_decode(isset($_POST['photos']) ? (string) $_POST['photos'] : '', true);
    foreach (is_array($ph) ? array_slice($ph, 0, 6) : array() as $f) {
        if (isset($f['data'])) {
            $r = fx_file_keep_data($job['id'], null, null, isset($f['name']) ? $f['name'] : 'photo.jpg', $f['data'], $who, array('jpg', 'jpeg', 'png', 'webp'));
            if ($r[0]) {
                q('UPDATE fx_files SET request_id = ?, order_id = ? WHERE id = ?', array($rid, $job['id'], $r[0]));
            }
        }
    }
    $log($job['id'], 'Service request ' . $no . ': ' . $type);
    pfx_out(array('ok' => true, 'tab' => 'sr', 'sel' => '', 'say' => 'Request ' . $no . ' sent. Fixio calls you to book the visit.'));
}
if ($op === 'amc') {
    $p = row('SELECT * FROM fx_plans WHERE id = ? AND is_active = 1', array((int) preg_replace('/\D/', '', post('plan'))));
    $site = $txt('site', 200);
    if (!$p) {
        pfx_bad('That plan is not offered any more.');
    }
    if ((int) val("SELECT COUNT(*) FROM fx_contracts WHERE client_id = ? AND status = 'requested'", array($cid)) >= 5) {
        pfx_bad('Your earlier AMC requests are still with Fixio.');
    }
    $last = row('SELECT phone, address FROM fx_orders WHERE client_id = ? ORDER BY (site_name = ?) DESC, id DESC LIMIT 1', array($cid, $site));
    insert('fx_contracts', array('plan_id' => $p['id'], 'kind' => 'AMC', 'customer' => $C['company'], 'phone' => $last ? $last['phone'] : '', 'address' => $site !== '' ? $site : ($last ? $last['address'] : ''), 'covers' => '', 'start_date' => today(), 'end_date' => date('Y-m-d', strtotime('+' . max(1, (int) $p['months']) . ' months')), 'visits' => (int) $p['visits'], 'price' => (float) $p['price'], 'status' => 'requested', 'client_id' => $cid));
    log_activity('AMC requested by a client', $p['name'], $C['company']);
    alert_add(array('admin'), 'AMC requested · ' . $C['company'], $p['name'] . ($site !== '' ? ' · ' . $site : ''), 'fx_warranty.php', 'Boxkart Fixio · AMC requested by ' . $C['company'] . ': ' . $p['name'] . '. Open Boxkart admin → Fixio → Warranty and AMC.');
    pfx_out(array('ok' => true, 'tab' => 'war', 'sel' => '', 'say' => 'AMC requested. Fixio confirms the price and the start date.'));
}

/* ---------- everything else is about one of the client's own work orders ---------- */
$o = row('SELECT * FROM fx_orders WHERE id = ? AND client_id = ?', array((int) post('id'), $cid));
if (!$o) {
    pfx_bad('That job is not yours.');
}
$id = (int) $o['id'];
$gst = (float) $o['gst_pct'];
$money = function ($v) {
    return '₹' . number_format((float) $v);
};
if ($op === 'seen') {
    q('UPDATE fx_orders SET client_seen_at = NOW() WHERE id = ?', array($id));
    pfx_out(array('ok' => true, 'quiet' => 1));
}
if ($op === 'qok') {
    if ($o['amount'] <= 0 || in_array($o['status'], array('completed', 'cancelled'), true)) {
        pfx_bad('There is no charge to accept on this job.');
    }
    q('UPDATE fx_orders SET charge_ok_at = NOW() WHERE id = ? AND charge_ok_at IS NULL', array($id));
    $log($id, 'Customer accepted the charge: ' . $money($o['amount']) . ' + GST');
    $done($o, 'Thank you. The team goes ahead as scheduled.');
}
if ($op === 'resch') {
    $d = date_or_null(post('date'));
    if (!in_array($o['status'], $canMove, true)) {
        pfx_bad('The visit can no longer be moved here. Call Fixio.');
    }
    if (!$d || $d <= today()) {
        pfx_bad('Pick a date from tomorrow.');
    }
    $slot = in_array(post('slot'), fx_list_setting('fx_slots'), true) ? post('slot') : '';
    update('fx_orders', array('rq_date' => $d, 'rq_slot' => $slot, 'rq_why' => $txt('why', 160)), 'id = ?', array($id));
    $log($id, 'Customer asked to move the visit to ' . d($d) . ($slot !== '' ? ', ' . $slot : '') . ($txt('why', 160) !== '' ? ' — ' . $txt('why', 160) : ''));
    $done($o, 'Sent. Fixio confirms the new time.');
}
if ($op === 'cancel') {
    if (!in_array($o['status'], $canMove, true)) {
        pfx_bad('The booking can no longer be cancelled here. Call Fixio.');
    }
    $why = in_array(post('why'), array('Site not ready', 'Booked by mistake', 'Found another installer', 'Charge too high', 'Other'), true) ? post('why') : 'Other';
    update('fx_orders', array('status' => 'cancelled', 'cancel_reason' => 'By the customer: ' . $why, 'rq_date' => null, 'rq_slot' => '', 'rq_why' => ''), 'id = ?', array($id));
    $log($id, 'Cancelled by the customer: ' . $why);
    log_activity('Fixio booking cancelled by the client', $o['wo_no'], $C['company']);
    $done($o, 'Booking cancelled.');
}
if ($op === 'paid') {
    $utr = mb_substr(preg_replace('/[^A-Za-z0-9]/', '', post('utr')), 0, 30);
    if ($o['amount'] <= 0 || $o['status'] === 'cancelled' || $o['pay_state'] === 'paid') {
        pfx_bad('There is nothing to pay on this job.');
    }
    if (strlen($utr) < 6) {
        pfx_bad('Enter the UPI reference number (UTR) from your payment app.');
    }
    update('fx_orders', array('pay_state' => 'claimed', 'pay_mode' => 'UPI', 'pay_ref' => $utr, 'pay_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
    $log($id, 'Customer reported payment of ' . $money(round($o['amount'] * (1 + $gst / 100))) . ' · UTR ' . $utr);
    $done($o, 'Thank you. Boxkart confirms the payment.');
}
if ($op === 'approve') {
    if ($o['status'] !== 'approval') {
        pfx_bad('This job is not waiting for your approval.');
    }
    $rating = max(1, min(5, (int) post('rating')));
    update('fx_orders', array('status' => 'completed', 'completed_at' => date('Y-m-d H:i:s'), 'warranty_months' => (int) setting('fx_warranty_months', 12), 'approval' => 'Approved by the customer (' . $C['person'] . ')', 'approved_by' => 'customer', 'rating' => $rating, 'feedback' => $txt('fb', 400)), 'id = ?', array($id));
    $log($id, 'Approved by the customer');
    log_activity('Fixio work order completed', $o['wo_no'], $C['company']);
    $done($o, 'Thank you. The job is complete and your warranty has started.');
}
if ($op === 'fix') {
    $why = $txt('why', 400);
    if ($o['status'] !== 'approval') {
        pfx_bad('This job is not waiting for your approval.');
    }
    if (mb_strlen($why) < 3) {
        pfx_bad('Write what needs fixing.');
    }
    update('fx_orders', array('status' => 'working'), 'id = ?', array($id));
    $log($id, 'Customer asked for a fix: ' . $why);
    $done($o, 'Sent to the team.');
}
if ($op === 'plan_ok' || $op === 'plan_chg') {
    $qt = in_array($o['status'], array('completed', 'cancelled'), true) ? null : row("SELECT * FROM fx_quotes WHERE order_id = ? AND status <> 'draft' ORDER BY version DESC LIMIT 1", array($id));
    if (!$qt || $qt['status'] !== 'sent') {
        pfx_bad('There is no schedule and quotation waiting for you on this job.');
    }
    if ($op === 'plan_chg') {
        $why = $txt('why', 300);
        if (mb_strlen($why) < 4) {
            pfx_bad('Say what should change.');
        }
        q("UPDATE fx_quotes SET status = 'changes', client_note = ?, decided_at = NOW() WHERE id = ?", array($why, $qt['id']));
        $log($id, 'Customer asked for changes to the schedule and quotation: ' . $why);
        $done($o, 'Sent. Boxkart sends a revised schedule and quotation.');
    }
    $ch = array_filter(explode(',', post('chosen')));
    $names = array('clean' => 'product cleaning', 'sheet' => 'floor protection sheet', 'deep' => 'deep cleaning');
    $with = array();
    foreach (array('clean' => 'clean', 'sheet' => 'floor', 'deep' => 'deep') as $k => $ek) {
        $qt['pick_' . $k] = $qt['opt_' . $k] > 0 && in_array($ek, $ch, true) ? 1 : 0;
        if ($qt['pick_' . $k]) {
            $with[] = $names[$k];
        }
    }
    $c = fx_quote_calc($qt, true);
    $start = (string) val('SELECT pdate FROM fx_quote_days WHERE quote_id = ? ORDER BY day_no LIMIT 1', array($qt['id']));
    $start = $start !== '' ? $start : $qt['start_date'];
    q("UPDATE fx_quotes SET status = 'accepted', pick_clean = ?, pick_sheet = ?, pick_deep = ?, decided_at = NOW() WHERE id = ?", array($qt['pick_clean'], $qt['pick_sheet'], $qt['pick_deep'], $qt['id']));
    q("UPDATE fx_orders SET amount = ?, visit_date = ?, charge_ok_at = NOW(), status = CASE WHEN status IN ('new', 'confirmed') THEN 'scheduled' ELSE status END WHERE id = ?", array($c['sub'], $start, $id));
    $log($id, 'Customer accepted the schedule and quotation v' . $qt['version'] . ($with ? ' with ' . implode(', ', $with) : '') . ': ' . $money($c['sub']) . ' + GST');
    $done($o, 'Accepted. The team starts as scheduled.');
}
pfx_bad('Unknown request.');
