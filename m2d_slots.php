<?php
/** Boxkart · Orders · M2D slots: the measurement visits booked by clients, day by day. Confirm a visit, move it, mark it measured, note the fee; set the number of teams, the visit length and the fees. */
require __DIR__ . '/includes/init.php';

if (!order_can('office')) {
    flash('err', 'Visits are managed by the office.');
    redirect('dashboard.php');
}
$cfg = m2d_cfg();
if (is_post()) {
    $do = post('do');
    if ($do === 'settings') {
        save_setting('m2d_teams', max(1, min(20, (int) post('teams'))));
        save_setting('m2d_visit_hours', max(1, min(8, (float) num(post('hours')))));
        foreach (array('fee1', 'fee2', 'fee3') as $k) {
            save_setting('m2d_' . $k, max(0, min(100000, round(num(post($k)), 2))));
        }
        log_activity('M2D visit settings changed', 'M2D slots');
        flash('ok', 'Saved. Clients see the free times with these numbers.');
        redirect('m2d_slots.php');
    }
    $o = row("SELECT * FROM orders WHERE id = ? AND channel = 'm2d'", array((int) post('id')));
    if (!$o || $o['stage'] !== 'confirm') {
        flash('warn', 'That visit can no longer be changed.');
        redirect('m2d_slots.php');
    }
    if ($do === 'confirm' && $o['visit_state'] === 'booked') {
        q("UPDATE orders SET visit_state = 'scheduled', visit_by = ? WHERE id = ?", array(mb_substr(post('by'), 0, 100), $o['id']));
        order_log($o['id'], 'Measurement visit confirmed for ' . date('d-m-Y, g:i a', strtotime($o['visit_at'])) . (post('by') !== '' ? ' · ' . mb_substr(post('by'), 0, 100) . ' will measure' : ''));
        flash('ok', 'Visit confirmed. The client sees "Visit confirmed".');
    } elseif ($do === 'move' && in_array($o['visit_state'], array('booked', 'scheduled'), true)) {
        $ts = strtotime(post('day') . ' ' . post('time'));
        if (!$ts || $ts < time()) {
            flash('err', 'Choose a day and time in the future.');
        } elseif (m2d_busy($ts, $o['id']) >= $cfg['cap']) {
            flash('err', 'All ' . $cfg['cap'] . ' teams are busy around that time. Choose another.');
        } else {
            q('UPDATE orders SET visit_at = ?, need_by = ? WHERE id = ?', array(date('Y-m-d H:i:s', $ts), date('Y-m-d', $ts), $o['id']));
            order_log($o['id'], 'Measurement visit moved to ' . date('d-m-Y, g:i a', $ts));
            flash('ok', 'Visit moved. The client sees the new time.');
        }
    } elseif ($do === 'measured' && in_array($o['visit_state'], array('booked', 'scheduled'), true)) {
        q("UPDATE orders SET visit_state = 'measured', visit_done_at = NOW() WHERE id = ?", array($o['id']));
        order_log($o['id'], 'Site measured. Boxkart prepares the estimation next.');
        flash('ok', 'Marked as measured. Price the request and send the estimation from its order page.');
    } elseif ($do === 'fee') {
        q('UPDATE orders SET visit_fee = ?, visit_fee_paid_at = ' . (post('paid') === '1' ? 'NOW()' : 'NULL') . ' WHERE id = ?', array(max(0, min(100000, round(num(post('fee')), 2))), $o['id']));
        order_log($o['id'], post('paid') === '1' ? 'Visit fee of ' . money(num(post('fee'))) . ' received' : 'Visit fee set to ' . money(num(post('fee'))));
        flash('ok', 'Fee saved.');
    }
    redirect('m2d_slots.php' . (post('show') !== '' ? '?id=' . (int) $o['id'] : ''));
}

$up = rows("SELECT o.*, c.company, c.phone AS cphone FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.channel = 'm2d' AND o.stage = 'confirm' AND o.visit_state IN ('booked', 'scheduled') ORDER BY o.visit_at");
$done = rows("SELECT o.*, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.channel = 'm2d' AND o.visit_state = 'measured' ORDER BY o.visit_done_at DESC LIMIT 30");
$byDay = array();
foreach ($up as $r) {
    $byDay[$r['visit_at'] ? date('Y-m-d', strtotime($r['visit_at'])) : ''][] = $r;
}
$sel = get('id') !== '' ? row("SELECT o.*, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.id = ? AND o.channel = 'm2d'", array((int) get('id'))) : null;
$today = count(isset($byDay[today()]) ? $byDay[today()] : array());
$feeDue = count(array_filter($up, function ($r) { return $r['visit_fee'] > 0 && !$r['visit_fee_paid_at']; }));

$page = array('title' => 'M2D slots', 'crumb' => 'Orders', 'active' => 'slots');
include __DIR__ . '/includes/header.php';
echo panel_head('M2D slots', 'Measurement visits booked by clients. ' . $cfg['cap'] . ' team' . ($cfg['cap'] === 1 ? '' : 's') . ' can be out at the same time; one visit blocks a team for ' . qty($cfg['hrs']) . ' hours.');
echo stats(array(array('Visits ahead', count($up)), array('Today', $today, $today ? 'warn' : ''), array('To confirm', count(array_filter($up, function ($r) { return $r['visit_state'] === 'booked'; })), 'warn'), array('Fee not yet received', $feeDue)));

if ($sel && $sel['stage'] === 'confirm' && in_array($sel['visit_state'], array('booked', 'scheduled'), true)) {
    echo sec('VISIT · ' . mb_strtoupper($sel['company']) . ' · ' . $sel['order_no']);
    echo '<div class="callout" style="border-style:solid"><b>' . e($sel['title']) . '</b> · ' . e(date('D d-m-Y, g:i a', strtotime($sel['visit_at']))) . ' · ' . e($sel['site_address']) . ($sel['site_pincode'] !== '' ? ' · ' . e($sel['site_pincode']) : '')
        . '<div class="sub">' . e($sel['contact_name'] . ' ' . $sel['contact_phone']) . ' · ' . e($sel['note']) . '</div>';
    $hid = csrf_field() . '<input type="hidden" name="id" value="' . (int) $sel['id'] . '"><input type="hidden" name="show" value="1">';
    if ($sel['visit_state'] === 'booked') {
        echo '<form method="post" class="tools" style="margin-top:12px;align-items:flex-end">' . $hid . '<input type="hidden" name="do" value="confirm"><label class="fld" style="width:220px"><span>Who will measure</span><input type="text" name="by" maxlength="100"></label><button class="btn" type="submit">Confirm the visit</button></form>';
    }
    echo '<form method="post" class="tools" style="margin-top:12px;align-items:flex-end">' . $hid . '<input type="hidden" name="do" value="move"><label class="fld" style="width:170px"><span>Move to day</span><input type="date" name="day" value="' . e(date('Y-m-d', strtotime($sel['visit_at']))) . '" required></label>'
        . '<label class="fld" style="width:130px"><span>Time</span><input type="time" name="time" step="1800" value="' . e(date('H:i', strtotime($sel['visit_at']))) . '" required></label><button class="btn ghost" type="submit">Move the visit</button></form>';
    echo '<form method="post" class="tools" style="margin-top:12px;align-items:flex-end">' . $hid . '<input type="hidden" name="do" value="fee"><label class="fld" style="width:150px"><span>Visit fee ₹</span><input type="number" name="fee" step="0.01" min="0" value="' . e($sel['visit_fee']) . '"></label>'
        . '<label class="fld" style="width:170px"><span>Fee</span><select name="paid"><option value="0">Not yet received</option><option value="1"' . ($sel['visit_fee_paid_at'] ? ' selected' : '') . '>Received</option></select></label><button class="btn ghost" type="submit">Save the fee</button></form>';
    echo '<div class="tools" style="margin-top:12px">' . post_button('m2d_slots.php', array('do' => 'measured', 'id' => $sel['id']), 'Mark as measured', 'btn') . '<a class="mini" href="order_view.php?id=' . (int) $sel['id'] . '">Open the request</a></div></div>';
}

echo sec('VISITS AHEAD, DAY BY DAY');
if (!$up) {
    echo '<p class="note">No visits are booked.</p>';
}
foreach ($byDay as $day => $list) {
    $out = array();
    $hrefs = array();
    foreach ($list as $r) {
        $out[] = array('<b>' . e($r['visit_at'] ? date('g:i a', strtotime($r['visit_at'])) : '—') . '</b>', '<b>' . e($r['company']) . '</b><span class="sub">' . e($r['title']) . ' · ' . e($r['order_no']) . '</span>', e($r['site_address']) . ($r['site_pincode'] !== '' ? ' · ' . e($r['site_pincode']) : ''),
            e(trim($r['contact_name'] . ' ' . $r['contact_phone'])), $r['visit_state'] === 'scheduled' ? pill('Confirmed', 'green') . ($r['visit_by'] !== '' ? '<span class="sub">' . e($r['visit_by']) . '</span>' : '') : pill('To confirm', 'amber'),
            $r['visit_fee'] > 0 ? money($r['visit_fee']) . ' ' . ($r['visit_fee_paid_at'] ? pill('received', 'green') : pill('due', 'red')) : '<span class="sub">outside the fee zones</span>');
        $hrefs[] = 'm2d_slots.php?id=' . (int) $r['id'];
    }
    echo '<h3 style="margin:18px 0 6px;font-size:15px">' . e($day ? date('l, d-m-Y', strtotime($day)) : 'No time set') . ' · ' . count($list) . ' visit' . (count($list) === 1 ? '' : 's') . '</h3>';
    echo tbl(array(array('t' => 'Time'), array('t' => 'Client', 'w' => 1), array('t' => 'Site', 'w' => 1), array('t' => 'Contact'), array('t' => 'Visit'), array('t' => 'Fee')), $out, $hrefs);
}
if ($done) {
    echo sec('MEASURED');
    $out = array();
    $hrefs = array();
    foreach ($done as $r) {
        $out[] = array(d($r['visit_done_at']), '<b>' . e($r['company']) . '</b><span class="sub">' . e($r['title']) . ' · ' . e($r['order_no']) . '</span>', e($r['visit_by']), $r['qf_state'] === 'review' ? pill('Price it and send the estimation', 'amber') : pill('Estimation sent', 'green'));
        $hrefs[] = 'order_view.php?id=' . (int) $r['id'];
    }
    echo tbl(array(array('t' => 'Measured'), array('t' => 'Client', 'w' => 1), array('t' => 'By'), array('t' => 'Next')), $out, $hrefs);
}
echo sec('SETTINGS');
echo '<form method="post" class="tools" style="align-items:flex-end">' . csrf_field() . '<input type="hidden" name="do" value="settings">'
    . '<label class="fld" style="width:150px"><span>Teams out at one time</span><input type="number" name="teams" min="1" max="20" value="' . (int) $cfg['cap'] . '"></label>'
    . '<label class="fld" style="width:150px"><span>One visit blocks (hours)</span><input type="number" name="hours" min="1" max="8" step="0.5" value="' . e($cfg['hrs']) . '"></label>'
    . '<label class="fld" style="width:190px"><span>Fee: Coimbatore, Tiruppur, Erode, Pollachi ₹</span><input type="number" name="fee1" min="0" step="1" value="' . e($cfg['fee1']) . '"></label>'
    . '<label class="fld" style="width:190px"><span>Fee: Nilgiris, Karur, Salem, Namakkal, Dindigul ₹</span><input type="number" name="fee2" min="0" step="1" value="' . e($cfg['fee2']) . '"></label>'
    . '<label class="fld" style="width:150px"><span>Fee: Trichy, Madurai ₹</span><input type="number" name="fee3" min="0" step="1" value="' . e($cfg['fee3']) . '"></label>'
    . '<button class="btn" type="submit">Save</button></form>';
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
