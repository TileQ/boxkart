<?php
/**
 * Boxkart · Site labour attendance and labour cost (the HTML's "Site attendance and labour cost", v222, v247, v250).
 * Fixio technicians, supervisors and inspectors check in and out of each Fixio job in their app; Boxkart's own site staff
 * check in and out of each order under Site work. Each entry keeps the time and, if the person allows it, the place.
 * Hours × the person's hourly rate is the labour cost; a check-out keeps the rate of that day. Nobody's rate is made up:
 * until a rate is set the hours are counted and the cost is not.
 *   site_att    one row for each check-in        site_rates  the hourly rate of each person
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function lab_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM site_att LIMIT 1');
            q('SELECT rate FROM site_rates LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** Hours of one entry; an open entry counts nothing yet. */
function lab_hours($e)
{
    return $e['out_at'] ? max(0, (strtotime($e['out_at']) - strtotime($e['in_at'])) / 3600) : 0;
}

/** who_kind:who_id => hourly rate */
function lab_rates()
{
    static $r = null;
    if ($r === null) {
        $r = array();
        foreach (rows('SELECT * FROM site_rates') as $x) {
            $r[$x['who_kind'] . ':' . $x['who_id']] = (float) $x['rate'];
        }
    }
    return $r;
}

function lab_rate($kind, $id)
{
    $r = lab_rates();
    return isset($r[$kind . ':' . $id]) ? $r[$kind . ':' . $id] : 0;
}

/** The rate an entry is costed at: the rate kept at check-out, else the person's rate now. */
function lab_entry_rate($e)
{
    return (float) $e['rate'] > 0 ? (float) $e['rate'] : lab_rate($e['who_kind'], $e['who_id']);
}

function lab_cost($e)
{
    return lab_hours($e) * lab_entry_rate($e);
}

/** who_kind:who_id => array(name, role, kind label) for everyone who can check in at a site. */
function lab_people()
{
    static $p = null;
    if ($p === null) {
        $p = array();
        $R = fx_roles();
        foreach (rows('SELECT id, name, role, is_active FROM fx_people ORDER BY name') as $t) {
            $p['fx:' . $t['id']] = array('name' => $t['name'], 'role' => isset($R[$t['role']]) ? (is_array($R[$t['role']]) ? $R[$t['role']][0] : $R[$t['role']]) : $t['role'], 'kind' => 'Fixio', 'on' => (bool) $t['is_active']);
        }
        $U = roles();
        foreach (rows('SELECT id, name, role, is_active FROM users ORDER BY name') as $u) {
            $p['user:' . $u['id']] = array('name' => $u['name'], 'role' => isset($U[$u['role']]) ? $U[$u['role']][0] : $u['role'], 'kind' => 'Boxkart', 'on' => (bool) $u['is_active'], 'r' => $u['role']);
        }
    }
    return $p;
}

function lab_who($kind, $id)
{
    $p = lab_people();
    return isset($p[$kind . ':' . $id]) ? $p[$kind . ':' . $id] : array('name' => '#' . $id, 'role' => '', 'kind' => '', 'on' => false);
}

/** "Fixio FX-2612007" or "ORD-2612030 · the client" */
function lab_where($e)
{
    if ($e['job_kind'] === 'fx') {
        return 'Fixio ' . $e['job_no'];
    }
    static $c = array();
    if (!isset($c[$e['job_id']])) {
        $c[$e['job_id']] = (string) val('SELECT c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.id = ?', array($e['job_id']));
    }
    return $e['job_no'] . ($c[$e['job_id']] !== '' ? ' · ' . $c[$e['job_id']] : '');
}

/** The entry a person is checked in on now, or null. */
function lab_open($kind, $id)
{
    return row('SELECT * FROM site_att WHERE who_kind = ? AND who_id = ? AND out_at IS NULL ORDER BY id DESC LIMIT 1', array($kind, (int) $id));
}

/** lat, lng, acc from the posted form: array(lat, lng, acc), nulls when the place was not shared. */
function lab_geo()
{
    $lat = post('lat');
    $lng = post('lng');
    if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
        return array(null, null, null);
    }
    return array(round((float) $lat, 5), round((float) $lng, 5), is_numeric(post('acc')) ? max(0, min(100000, (int) post('acc'))) : null);
}

/**
 * Check a person in at a site. Returns array(ok, message).
 * A Boxkart team member who checks in at a site has checked in for the day (att_days), as in the HTML.
 */
function lab_in($whoKind, $whoId, $jobKind, $jobId, $jobNo, $geo)
{
    $o = lab_open($whoKind, $whoId);
    if ($o) {
        return array(false, 'Already checked in at ' . lab_where($o) . ' since ' . date('g:i A', strtotime($o['in_at'])) . '. Check out there first.');
    }
    $now = date('Y-m-d H:i:s');
    insert('site_att', array('who_kind' => $whoKind, 'who_id' => (int) $whoId, 'job_kind' => $jobKind, 'job_id' => (int) $jobId, 'job_no' => $jobNo, 'in_at' => $now, 'in_lat' => $geo[0], 'in_lng' => $geo[1], 'in_acc' => $geo[2]));
    if ($whoKind === 'user' && att_ready() && !row('SELECT id FROM att_days WHERE user_id = ? AND att_date = ?', array((int) $whoId, date('Y-m-d')))) {
        insert('att_days', array('user_id' => (int) $whoId, 'att_date' => date('Y-m-d'), 'in_at' => $now, 'in_lat' => $geo[0], 'in_lng' => $geo[1], 'in_acc' => $geo[2], 'note' => mb_substr('At the site: ' . $jobNo, 0, 200)));
    }
    return array(true, 'Checked in at ' . date('g:i A') . ($geo[0] === null ? ' (location not shared).' : '.'));
}

/** Check an entry out; $closedBy is the name of someone else who closed it, else ''. Returns array(ok, message). */
function lab_out($e, $geo, $closedBy = '')
{
    if (!$e || $e['out_at']) {
        return array(false, 'Not checked in.');
    }
    $now = date('Y-m-d H:i:s');
    q('UPDATE site_att SET out_at = ?, out_lat = ?, out_lng = ?, out_acc = ?, rate = ?, closed_by = ? WHERE id = ? AND out_at IS NULL', array($now, $geo[0], $geo[1], $geo[2], lab_rate($e['who_kind'], $e['who_id']), mb_substr($closedBy, 0, 80), $e['id']));
    // the day's attendance that began with a site check-in ends with the last site check-out of that day
    if ($e['who_kind'] === 'user' && att_ready()) {
        q("UPDATE att_days SET out_at = ?, out_lat = ?, out_lng = ?, out_acc = ? WHERE user_id = ? AND att_date = ? AND note LIKE 'At the site:%'", array($now, $geo[0], $geo[1], $geo[2], (int) $e['who_id'], substr($e['in_at'], 0, 10)));
    }
    $e['out_at'] = $now;
    return array(true, 'Checked out: ' . att_hm(lab_hours($e)) . ' on site.');
}

/** Hours and cost of the site labour on one job: array(h, cost, unrated, n). */
function lab_job($jobKind, $jobId)
{
    $o = array('h' => 0, 'cost' => 0, 'unrated' => false, 'n' => 0);
    if (!lab_ready()) {
        return $o;
    }
    foreach (rows('SELECT * FROM site_att WHERE job_kind = ? AND job_id = ?', array($jobKind, (int) $jobId)) as $e) {
        $h = lab_hours($e);
        $o['h'] += $h;
        $o['cost'] += lab_cost($e);
        $o['n']++;
        if ($h > 0 && lab_entry_rate($e) <= 0) {
            $o['unrated'] = true;
        }
    }
    $o['cost'] = round($o['cost']);
    return $o;
}

/** The period of the register: array(from, to) as datetimes; to is null for "until now". */
function lab_period($per)
{
    $day = strtotime(date('Y-m-d'));
    $mon = $day - ((int) date('N') - 1) * 86400;
    if ($per === 'today') {
        return array(date('Y-m-d 00:00:00', $day), null);
    }
    if ($per === 'last') {
        return array(date('Y-m-d 00:00:00', $mon - 7 * 86400), date('Y-m-d 00:00:00', $mon));
    }
    if ($per === 'month') {
        return array(date('Y-m-01 00:00:00'), null);
    }
    return array(date('Y-m-d 00:00:00', $mon), null);
}

/** The card on a job for the person signed in: where they stand, and the button. $post = the action file. */
function lab_card($whoKind, $whoId, $jobKind, $jobId, $jobNo, $post, $back)
{
    $open = lab_open($whoKind, $whoId);
    $here = $open && $open['job_kind'] === $jobKind && (int) $open['job_id'] === (int) $jobId;
    $mineH = 0;
    $mineN = 0;
    $allH = 0;
    foreach (rows('SELECT * FROM site_att WHERE job_kind = ? AND job_id = ?', array($jobKind, (int) $jobId)) as $e) {
        $allH += lab_hours($e);
        if ($e['who_kind'] === $whoKind && (int) $e['who_id'] === (int) $whoId) {
            $mineH += lab_hours($e);
            $mineN++;
        }
    }
    $h = '<div class="box" style="margin-top:14px" id="labCard"><div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><b>Site attendance</b>'
        . ($here ? pill('On site since ' . date('g:i A', strtotime($open['in_at'])), 'green') : ($open ? pill('Checked in elsewhere', 'amber') : pill('Not checked in', 'grey'))) . '</div>'
        . '<form method="post" action="' . e($post) . '" class="labF" style="margin:10px 0 6px">' . csrf_field() . '<input type="hidden" name="back" value="' . e($back) . '"><input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="acc">';
    if ($here || $open) {
        $h .= '<input type="hidden" name="do" value="out"><input type="hidden" name="att" value="' . (int) $open['id'] . '"><button class="btn' . ($here ? '' : ' ghost') . '" type="submit">' . ($here ? 'Check out' : 'Check out of ' . e(lab_where($open))) . '</button>';
    } else {
        $h .= '<input type="hidden" name="do" value="in"><input type="hidden" name="id" value="' . (int) $jobId . '"><button class="btn" type="submit">Check in at this site</button>';
    }
    $h .= '</form><p class="sub" style="margin:0">' . ($mineN ? 'You: ' . att_hm($mineH) . ' here over ' . $mineN . ($mineN === 1 ? ' visit. ' : ' visits. ') : '') . 'Everyone: ' . att_hm($allH) . '. Your location is saved with each check-in and check-out if you allow it.</p></div>'
        . '<script>(function(){document.querySelectorAll(".labF").forEach(function(f){var sent=false;f.addEventListener("submit",function(e){if(sent)return;e.preventDefault();var b=f.querySelector("button");b.disabled=true;function go(p){if(p&&p.coords){f.lat.value=p.coords.latitude;f.lng.value=p.coords.longitude;f.acc.value=Math.round(p.coords.accuracy||0);}sent=true;f.submit();}if(navigator.geolocation){var t=setTimeout(function(){go(null);},9000);navigator.geolocation.getCurrentPosition(function(p){clearTimeout(t);if(!sent)go(p);},function(){clearTimeout(t);if(!sent)go(null);},{enableHighAccuracy:true,timeout:8000,maximumAge:60000});}else go(null);});});})();</script>';
    return $h;
}

/** Entries for the Fixio technician app, in the HTML's own shape: the person's own entries and the hours of the others on their jobs. No rate, no cost. */
function lab_engine_entries($orderIds)
{
    if (!lab_ready() || !$orderIds) {
        return array();
    }
    $out = array();
    $in = implode(',', array_map('intval', $orderIds));
    foreach (rows("SELECT * FROM site_att WHERE (job_kind = 'fx' AND job_id IN ($in)) OR out_at IS NULL ORDER BY in_at DESC") as $e) {
        $loc = function ($a, $b, $c) {
            return $a === null ? null : array('lat' => (float) $a, 'lng' => (float) $b, 'acc' => (int) $c);
        };
        $out[] = array('id' => 'php' . $e['id'], 'who' => $e['who_kind'] === 'fx' ? fx_tech_code($e['who_id']) : 'U' . $e['who_id'], 'kind' => $e['job_kind'] === 'fx' ? 'fx' : 'site', 'job' => $e['job_no'], 'acct' => '',
            'in' => strtotime($e['in_at']) * 1000, 'out' => $e['out_at'] ? strtotime($e['out_at']) * 1000 : null, 'inLoc' => $loc($e['in_lat'], $e['in_lng'], $e['in_acc']), 'outLoc' => $loc($e['out_lat'], $e['out_lng'], $e['out_acc']), 'rate' => '');
    }
    return $out;
}

/** Site labour on box orders: order id => array(h, cost, unrated, n). */
function lab_orders_cost()
{
    $out = array();
    if (!lab_ready()) {
        return $out;
    }
    foreach (rows("SELECT * FROM site_att WHERE job_kind = 'order'") as $e) {
        $k = (int) $e['job_id'];
        if (!isset($out[$k])) {
            $out[$k] = array('h' => 0, 'cost' => 0, 'unrated' => false, 'n' => 0);
        }
        $h = lab_hours($e);
        $out[$k]['h'] += $h;
        $out[$k]['cost'] += lab_cost($e);
        $out[$k]['n']++;
        if ($h > 0 && lab_entry_rate($e) <= 0) {
            $out[$k]['unrated'] = true;
        }
    }
    foreach ($out as $k => $o) {
        $out[$k]['cost'] = round($o['cost']);
    }
    return $out;
}

