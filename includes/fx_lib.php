<?php
/** Boxkart · Fixio (installation and service) and the partner network */
if (!defined('APP_NAME')) {
    exit;
}

function fx_services()
{
    // HTML v217: Fixio offers Furniture, Commercial and After-care only. Jobs booked earlier keep the service they were booked with.
    return array('Furniture' => array('Modular kitchen', 'Wardrobe', 'TV unit', 'Office furniture', 'Loose furniture'),
        'Commercial' => array('Fit-out', 'Site rectification', 'Dismantling and reinstallation'), 'After-care' => array('Warranty service', 'AMC visit', 'Handyman'));
}

/** Services that are switched on, as a flat list. */
function fx_service_list()
{
    $off = array_filter(array_map('trim', explode('|', (string) setting('fx_services_off', ''))));
    $out = array();
    foreach (fx_services() as $list) {
        foreach ($list as $s) {
            if (!in_array($s, $off, true)) {
                $out[] = $s;
            }
        }
    }
    return $out;
}

/** status => array(label, pill colour). The order is the order of the work. */
function fx_flow()
{
    return array('new' => array('Booked', 'blue'), 'scheduled' => array('Scheduled', 'blue'), 'assigned' => array('Team assigned', 'purple'), 'enroute' => array('On the way', 'amber'), 'onsite' => array('At the site', 'amber'),
        'working' => array('Work', 'amber'), 'qc' => array('Quality check', 'purple'), 'approval' => array('Customer approval', 'amber'), 'completed' => array('Completed', 'green'), 'cancelled' => array('Cancelled', 'grey'), 'confirmed' => array('Confirmed', 'blue'), 'hold' => array('On hold', 'amber'));
}

function fx_pill($s)
{
    $f = fx_flow();
    return isset($f[$s]) ? pill($f[$s][0], $f[$s][1]) : pill($s, 'grey');
}

function fx_checks()
{
    return array('Material checked against the job list', 'Installed level, plumb and aligned', 'Doors, drawers and hardware adjusted', 'Electrical and plumbing points left safe', 'Site cleaned and debris removed', 'Customer shown use and care');
}

function fx_qc()
{
    return array('Finish free of scratches and chips', 'Gaps and alignment within tolerance', 'Fixings secure; load tested', 'Shutters, drawers and fittings work smoothly', 'Photos match the work done');
}

function fx_list_setting($key)
{
    return array_values(array_filter(array_map('trim', explode(',', (string) setting($key, '')))));
}

function fx_orders($where = '', $params = array())
{
    return rows("SELECT o.*, t.name AS team FROM fx_orders o LEFT JOIN fx_teams t ON t.id = o.team_id WHERE 1 = 1 $where ORDER BY o.id DESC", $params);
}

/** Is this timeline line about Boxkart's own cost (a sub-contractor, a payment to one, an expense)? The client never sees such a line. */
function fx_log_internal($note)
{
    return (bool) preg_match('/^(Work offered to|Work taken back|Sub-contract|Sub-contractor|Paid the partner|Paid to the sub-contractor|Payment to the partner|Extra claim|Approved extra for the partner|Expense|Offer withdrawn)|sub-contractor|claimed extra work/i', (string) $note);
}

function fx_log($id, $note, $who = null)
{
    global $USER;
    insert('fx_logs', array('order_id' => $id, 'note' => mb_substr($note, 0, 400), 'by_name' => $who !== null ? mb_substr($who, 0, 100) : $USER['name'], 'internal' => fx_log_internal($note) ? 1 : 0));
    if ($who !== null && ($__t = alert_for_fx_note($note)) !== null) {
        // a customer, a technician or a partner firm did this: the office hears about it
        $__no = (string) val('SELECT wo_no FROM fx_orders WHERE id = ?', array($id));
        alert_add(array('admin'), $__t . ' · ' . $__no, preg_replace('/ \(client\)$/', '', $who) . ': ' . $note, 'fx_orders.php?open=' . $__no, 'Boxkart Fixio · ' . $__t . ' · ' . $__no . '. ' . mb_substr($note, 0, 300) . ' Open Boxkart admin → Fixio → Work orders.');
    }
}

function fx_roles()
{
    return array('tech' => 'Technician', 'sup' => 'Supervisor', 'qc' => 'Quality inspector');
}

/* ---------- partner network ---------- */
function partner_roles()
{
    return array('Designer', 'Architect', 'Engineer', 'QC', 'Site Supervisor', 'Other');
}

function partner_types()
{
    return array('visit' => 'Site visit and measurement', 'design' => 'Interior design and drawing', 'docs' => 'Project documentation and updates', 'qc' => 'Delivery and production QC', 'inspect' => 'Site inspection and verification');
}

function partner_statuses()
{
    return array('pending' => array('To verify', 'blue'), 'info' => array('Info asked', 'amber'), 'approved' => array('To activate', 'purple'), 'active' => array('Active', 'green'), 'rejected' => array('Rejected', 'grey'), 'off' => array('Suspended', 'grey'));
}

function pjob_statuses()
{
    return array('open' => array('Offered', 'blue'), 'accepted' => array('Accepted', 'blue'), 'declined' => array('Not accepted', 'grey'), 'progress' => array('In progress', 'amber'), 'changes' => array('Changes asked', 'amber'), 'review' => array('To review', 'purple'), 'done' => array('Completed', 'green'), 'cancelled' => array('Cancelled', 'grey'));
}

/* ---------- partner network on the HTML's own screens (phase 46) ---------- */

/** The stored status of an assignment and the name the HTML screens use for it. */
function pjob_engine_map()
{
    return array('open' => 'assigned', 'accepted' => 'accepted', 'progress' => 'progress', 'review' => 'submitted', 'changes' => 'changes', 'done' => 'approved', 'cancelled' => 'cancelled', 'declined' => 'cancelled');
}

function partner_log_add($partnerId, $t, $msg = '', $who = null)
{
    global $USER;
    insert('partner_log', array('partner_id' => $partnerId, 'who' => mb_substr($who !== null ? $who : (isset($USER['name']) ? $USER['name'] : 'Boxkart'), 0, 100), 't' => mb_substr($t, 0, 200), 'msg' => mb_substr($msg, 0, 1000)));
}

function pjob_log_add($jobId, $t, $msg = '', $who = null)
{
    global $USER;
    insert('partner_job_log', array('job_id' => $jobId, 'who' => mb_substr($who !== null ? $who : (isset($USER['name']) ? $USER['name'] : 'Boxkart'), 0, 100), 't' => mb_substr($t, 0, 200), 'msg' => mb_substr($msg, 0, 1000)));
}

/** Step 1 of every site visit (site conditions, rooms, lists) in the shape of the HTML's form, keyed by assignment. */
function survey_engine_load()
{
    $ms = function ($d) {
        return $d ? strtotime($d) * 1000 : 0;
    };
    $n = function ($v) {
        return (int) $v > 0 ? (string) (int) $v : '';
    };
    $kids = array('open' => array(), 'pts' => array(), 'wl' => array());
    foreach (rows('SELECT * FROM survey_openings ORDER BY id') as $o) {
        $kids['open'][$o['room_id']][] = array('t' => $o['otype'], 'wall' => $o['wall'], 'pos' => $n($o['pos_mm']), 'w' => $n($o['w_mm']), 'h' => $n($o['h_mm']), 'bl' => $n($o['bl_mm']));
    }
    foreach (rows('SELECT * FROM survey_points ORDER BY id') as $o) {
        $kids['pts'][$o['room_id']][] = array('k' => $o['pkind'], 'wall' => $o['wall'], 'pos' => $n($o['pos_mm']), 'hff' => $n($o['hff_mm']), 'size' => $o['size']);
    }
    foreach (rows('SELECT * FROM survey_works ORDER BY id') as $o) {
        $kids['wl'][$o['room_id']][] = array('name' => $o['name'], 'wall' => $o['wall'], 'w' => $n($o['w_mm']), 'h' => $n($o['h_mm']), 'd' => $n($o['d_mm']), 'qty' => (string) max(1, (int) $o['qty']), 'sf' => $o['shutter'], 'inf' => $o['inside'], 'rem' => $o['remarks']);
    }
    $rooms = array();
    foreach (rows('SELECT * FROM survey_rooms ORDER BY id') as $r) {
        $walls = array();
        foreach (array('A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd') as $K => $k) {
            $walls[$K] = array('len' => $n($r[$k . '_len']), 'side' => $r[$k . '_side'], 'units' => (bool) $r[$k . '_units']);
        }
        $wl = isset($kids['wl'][$r['id']]) ? $kids['wl'][$r['id']] : array();
        $rooms[$r['survey_id']][] = array('name' => $r['name'], 'type' => $r['rtype'] !== '' ? $r['rtype'] : 'other', 'layout' => $r['layout'] !== '' ? $r['layout'] : 'L', 'h' => $n($r['ceiling']), 'n' => (string) max(1, (int) $r['qty']), 'note' => $r['note'],
            'floor' => $r['floor_level'], 'slab' => $n($r['slab']), 'beam' => $n($r['beam']), 'cf' => $r['flooring'], 'cw' => $r['wall_finish'], 'cc' => $r['false_ceil'], 'ch' => $n($r['fc_height']), 'ce' => $r['remove_old'], 'cl' => $r['elec_ready'], 'ca' => $r['ac_point'],
            'walls' => $walls, 'open' => isset($kids['open'][$r['id']]) ? $kids['open'][$r['id']] : array(), 'pts' => isset($kids['pts'][$r['id']]) ? $kids['pts'][$r['id']] : array(), 'wl' => $wl, 'works' => array_values(array_filter(array_map(function ($x) {
                return $x['name'];
            }, $wl))));
    }
    $out = array();
    foreach (rows('SELECT * FROM site_surveys') as $s) {
        if (empty($rooms[$s['id']])) {
            continue;
        }
        $hours = explode(' to ', (string) $s['work_hours']);
        $out[$s['job_id']] = array('v' => 3, 'at' => $ms($s['saved_at']), 'by' => $s['by_name'], 'rooms' => $rooms[$s['id']],
            'site' => array('btype' => $s['building_type'], 'status' => $s['work_kind'], 'floors' => $n($s['floors_total']), 'wfl' => array_values(array_filter(array_map('trim', explode(',', (string) $s['floor_working'])), 'strlen')), 'lift' => $s['lift'], 'wall' => $s['wall_type'],
                'putty' => $s['r_putty'] === 'Partly' ? 'Partial' : $s['r_putty'], 'flooring' => $s['r_flooring'] === 'Partly' ? 'Partial' : $s['r_flooring'], 'ceiling' => $s['r_ceiling'] === 'Partly' ? 'Partial' : $s['r_ceiling'], 'power' => $s['r_power'], 'lighting' => $s['r_lighting'],
                'water' => $s['r_water'], 'restroom' => $s['r_restroom'], 'accom' => $s['r_stay'], 'night' => $s['night_work'], 'from' => preg_match('/^\d\d:\d\d$/', $hours[0]) ? $hours[0] : '', 'to' => isset($hours[1]) && preg_match('/^\d\d:\d\d$/', $hours[1]) ? $hours[1] : '',
                'tnote' => $s['time_limit'], 'truck' => $s['truck_access'], 'shut' => $s['shutdown'] !== '' ? $s['shutdown'] : 'No', 'shutAt' => $s['shutdown_at'] ? date('Y-m-d\TH:i', strtotime($s['shutdown_at'])) : '', 'storage' => $s['storage'], 'notes' => $s['note']));
    }
    return $out;
}

/** Keep Step 1 as the HTML's form sends it, checked by the HTML's own rules. Returns array(ok, message, rooms, works). */
function survey_engine_save($jobId, $init, $who)
{
    $S = isset($init['site']) && is_array($init['site']) ? $init['site'] : array();
    $R = isset($init['rooms']) && is_array($init['rooms']) ? array_values($init['rooms']) : array();
    $t = function ($a, $k, $n) {
        return mb_substr(trim(isset($a[$k]) && is_scalar($a[$k]) ? (string) $a[$k] : ''), 0, $n);
    };
    $i = function ($a, $k) {
        return isset($a[$k]) && is_scalar($a[$k]) ? (int) preg_replace('/\D/', '', (string) $a[$k]) : 0;
    };
    $in = function ($v, $lo, $hi) {
        return $v >= $lo && $v <= $hi;
    };
    $wfl = array();
    foreach (isset($S['wfl']) && is_array($S['wfl']) ? $S['wfl'] : array() as $f) {
        if (is_scalar($f) && preg_match('/^(G|\d{1,2})$/', (string) $f)) {
            $wfl[] = (string) $f;
        }
    }
    foreach (array('btype' => 'building type', 'status' => 'project status', 'floors' => 'total floors', 'lift' => 'lift', 'wall' => 'wall type') as $k => $lab) {
        if ($t($S, $k, 40) === '') {
            return array(false, 'Site conditions: ' . $lab . ' is needed.', 0, 0);
        }
    }
    if (!$wfl) {
        return array(false, 'Site conditions: tick the working floor.', 0, 0);
    }
    if (!$in($i($S, 'floors'), 1, 60)) {
        return array(false, 'Site conditions: total floors 1 to 60.', 0, 0);
    }
    if (!$R || count($R) > 40) {
        return array(false, $R ? 'Up to 40 rooms can be entered for one job.' : 'Add at least one room.', 0, 0);
    }
    $rows = array();
    foreach ($R as $n => $r) {
        if (!is_array($r)) {
            return array(false, 'Check the rooms.', 0, 0);
        }
        $nm = $t($r, 'name', 40) !== '' ? $t($r, 'name', 40) : 'Room ' . ($n + 1);
        if ($t($r, 'name', 40) === '') {
            return array(false, $nm . ': give the room a name.', 0, 0);
        }
        $row = array('name' => $t($r, 'name', 40), 'rtype' => $t($r, 'type', 30), 'layout' => $t($r, 'layout', 20), 'floor_level' => $t($r, 'floor', 12), 'ceiling' => $i($r, 'h'), 'slab' => $i($r, 'slab'), 'beam' => $i($r, 'beam'), 'qty' => $i($r, 'n'),
            'flooring' => $t($r, 'cf', 40), 'wall_finish' => $t($r, 'cw', 40), 'false_ceil' => $t($r, 'cc', 20), 'fc_height' => $i($r, 'ch'), 'remove_old' => $t($r, 'ce', 20), 'elec_ready' => $t($r, 'cl', 20), 'ac_point' => $t($r, 'ca', 20), 'note' => $t($r, 'note', 200));
        $any = false;
        $sides = array();
        foreach (array('A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd') as $K => $k) {
            $w = isset($r['walls'][$K]) && is_array($r['walls'][$K]) ? $r['walls'][$K] : array();
            $len = $i($w, 'len');
            if ($len && !$in($len, 300, 15000)) {
                return array(false, $nm . ': Wall ' . $K . ' 300 to 15,000 mm.', 0, 0);
            }
            if (!empty($w['units']) && !$len) {
                return array(false, $nm . ': Wall ' . $K . ' has units, give its length.', 0, 0);
            }
            $side = in_array($t($w, 'side', 1), array('N', 'E', 'S', 'W'), true) ? $t($w, 'side', 1) : '';
            if ($side !== '' && in_array($side, $sides, true)) {
                return array(false, $nm . ': two walls on the same side.', 0, 0);
            }
            if ($side !== '') {
                $sides[] = $side;
            }
            $any = $any || $len > 0;
            $row[$k . '_len'] = $len;
            $row[$k . '_side'] = $side;
            $row[$k . '_units'] = empty($w['units']) ? 0 : 1;
        }
        if (!$any) {
            return array(false, $nm . ': give at least one wall length.', 0, 0);
        }
        if (!$in($row['ceiling'], 2000, 5000)) {
            return array(false, $nm . ': ceiling 2,000 to 5,000 mm.', 0, 0);
        }
        if (!$in($row['qty'], 1, 6)) {
            return array(false, $nm . ': quantity 1 to 6.', 0, 0);
        }
        if ($row['slab'] > 1000 || $row['beam'] > 1500) {
            return array(false, $nm . ': slab up to 1,000 mm and beam up to 1,500 mm.', 0, 0);
        }
        $open = array();
        foreach (isset($r['open']) && is_array($r['open']) ? array_slice($r['open'], 0, 20) : array() as $o) {
            if (!is_array($o) || !$in($i($o, 'w'), 300, 6000) || !$in($i($o, 'h'), 300, 5000)) {
                return array(false, $nm . ': each door, window or opening needs its width and height.', 0, 0);
            }
            $open[] = array('otype' => $t($o, 't', 30), 'wall' => $t($o, 'wall', 6), 'pos_mm' => min(15000, $i($o, 'pos')), 'w_mm' => $i($o, 'w'), 'h_mm' => $i($o, 'h'), 'bl_mm' => min(5000, $i($o, 'bl')));
        }
        $pts = array();
        foreach (isset($r['pts']) && is_array($r['pts']) ? array_slice($r['pts'], 0, 30) : array() as $o) {
            if (is_array($o)) {
                $pts[] = array('pkind' => $t($o, 'k', 12), 'wall' => $t($o, 'wall', 6), 'pos_mm' => min(15000, $i($o, 'pos')), 'hff_mm' => min(5000, $i($o, 'hff')), 'size' => $t($o, 'size', 60));
            }
        }
        $wl = array();
        foreach (isset($r['wl']) && is_array($r['wl']) ? array_slice($r['wl'], 0, 40) : array() as $o) {
            if (!is_array($o) || $t($o, 'name', 50) === '' || !$in($i($o, 'w'), 100, 15000) || ($i($o, 'h') && !$in($i($o, 'h'), 50, 5000)) || ($i($o, 'd') && !$in($i($o, 'd'), 20, 1500)) || !$in(max(1, $i($o, 'qty')), 1, 99)) {
                return array(false, $nm . ': each work needs its name and length (height up to 5,000, depth up to 1,500, quantity 1 to 99).', 0, 0);
            }
            $wl[] = array('name' => $t($o, 'name', 50), 'wall' => $t($o, 'wall', 6), 'w_mm' => $i($o, 'w'), 'h_mm' => $i($o, 'h'), 'd_mm' => $i($o, 'd'), 'qty' => max(1, $i($o, 'qty')), 'shutter' => $t($o, 'sf', 40), 'inside' => $t($o, 'inf', 40), 'remarks' => $t($o, 'rem', 100));
        }
        if (!$wl) {
            return array(false, $nm . ': add the list of work.', 0, 0);
        }
        // the same lists in words, for the pages that read the room as text
        $row['openings'] = mb_substr(implode('; ', array_map(function ($o) {
            return $o['otype'] . ' on wall ' . $o['wall'] . ' ' . $o['w_mm'] . ' x ' . $o['h_mm'] . ($o['pos_mm'] ? ' at ' . $o['pos_mm'] : '');
        }, $open)), 0, 800);
        $row['points'] = mb_substr(implode('; ', array_map(function ($o) {
            return $o['pkind'] . ' on wall ' . $o['wall'] . ($o['pos_mm'] ? ' at ' . $o['pos_mm'] : '') . ($o['hff_mm'] ? ', ' . $o['hff_mm'] . ' from floor' : '') . ($o['size'] !== '' ? ' (' . $o['size'] . ')' : '');
        }, $pts)), 0, 800);
        $row['works'] = mb_substr(implode('; ', array_map(function ($o) {
            return $o['name'] . ' ' . $o['w_mm'] . ($o['h_mm'] ? ' x ' . $o['h_mm'] : '') . ($o['d_mm'] ? ' x ' . $o['d_mm'] : '') . ' × ' . $o['qty'];
        }, $wl)), 0, 800);
        $rows[] = array($row, $open, $pts, $wl);
    }
    $yn = function ($v) {
        return $v === 'Partial' ? 'Partly' : (in_array($v, array('Yes', 'No'), true) ? $v : '');
    };
    $from = preg_match('/^\d\d:\d\d$/', $t($S, 'from', 5)) ? $t($S, 'from', 5) : '';
    $to = preg_match('/^\d\d:\d\d$/', $t($S, 'to', 5)) ? $t($S, 'to', 5) : '';
    $shutAt = $t($S, 'shut', 3) === 'Yes' && strtotime($t($S, 'shutAt', 16)) ? date('Y-m-d H:i:s', strtotime($t($S, 'shutAt', 16))) : null;
    $d = array('building_type' => $t($S, 'btype', 40), 'work_kind' => in_array($t($S, 'status', 20), array('New', 'Renovation'), true) ? $t($S, 'status', 20) : '', 'floors_total' => $i($S, 'floors'), 'floor_working' => mb_substr(implode(',', $wfl), 0, 30), 'lift' => $yn($t($S, 'lift', 8)),
        'wall_type' => $t($S, 'wall', 40), 'r_putty' => $yn($t($S, 'putty', 8)), 'r_flooring' => $yn($t($S, 'flooring', 8)), 'r_ceiling' => $yn($t($S, 'ceiling', 8)), 'r_power' => $yn($t($S, 'power', 8)), 'r_lighting' => $yn($t($S, 'lighting', 8)), 'r_water' => $yn($t($S, 'water', 8)),
        'r_restroom' => $yn($t($S, 'restroom', 8)), 'r_stay' => $yn($t($S, 'accom', 8)), 'night_work' => $t($S, 'night', 20), 'work_hours' => $from !== '' && $to !== '' ? $from . ' to ' . $to : '', 'time_limit' => $t($S, 'tnote', 80), 'truck_access' => $t($S, 'truck', 20),
        'shutdown' => $yn($t($S, 'shut', 3)), 'shutdown_date' => $shutAt ? substr($shutAt, 0, 10) : null, 'shutdown_at' => $shutAt, 'storage' => $t($S, 'storage', 20), 'note' => $t($S, 'notes', 400), 'by_name' => mb_substr($who, 0, 100), 'saved_at' => date('Y-m-d H:i:s'));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $sid = (int) val('SELECT id FROM site_surveys WHERE job_id = ?', array($jobId));
        if ($sid) {
            update('site_surveys', $d, 'id = ?', array($sid));
            $old = array_keys(pairs('SELECT id, 1 FROM survey_rooms WHERE survey_id = ?', array($sid)));
            if ($old) {
                $ids = implode(',', array_map('intval', $old));
                q('DELETE FROM survey_openings WHERE room_id IN (' . $ids . ')');
                q('DELETE FROM survey_points WHERE room_id IN (' . $ids . ')');
                q('DELETE FROM survey_works WHERE room_id IN (' . $ids . ')');
                q('DELETE FROM survey_rooms WHERE survey_id = ?', array($sid));
            }
        } else {
            $sid = insert('site_surveys', $d + array('job_id' => $jobId, 'status' => 'draft'));
        }
        $nw = 0;
        foreach ($rows as $x) {
            $rid = insert('survey_rooms', $x[0] + array('survey_id' => $sid));
            foreach (array(1 => 'survey_openings', 2 => 'survey_points', 3 => 'survey_works') as $k => $tbl) {
                foreach ($x[$k] as $o) {
                    insert($tbl, $o + array('room_id' => $rid));
                }
            }
            $nw += count($x[3]);
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return array(true, '', count($rows), $nw);
}

/** Count what a Room Planner room holds: walls in use, openings, boxes (as the HTML's summary does). */
function pjob_room_sum($r)
{
    $boxes = 0;
    foreach (isset($r['walls']) && is_array($r['walls']) ? $r['walls'] : array() as $w) {
        foreach (array('loft', 'wall', 'base') as $l) {
            foreach (isset($w[$l]) && is_array($w[$l]) ? $w[$l] : array() as $b) {
                if (is_array($b) && empty($b['gap'])) {
                    $boxes += isset($b['qty']) && (int) $b['qty'] > 0 ? (int) $b['qty'] : 1;
                }
            }
        }
    }
    return array('walls' => isset($r['on']) && is_array($r['on']) ? count($r['on']) : 0, 'open' => isset($r['open']) && is_array($r['open']) ? count($r['open']) : 0, 'boxes' => $boxes);
}

/** Keep the Room Planner record of an assignment: the sizes and counts in columns, each room's walls and boxes as the room's own record. Returns the number of rooms kept. */
function pjob_rooms_save($jobId, $rooms, $activeId)
{
    $keep = array();
    $now = date('Y-m-d H:i:s');
    foreach (array_slice(array_values(is_array($rooms) ? $rooms : array()), 0, 30) as $i => $r) {
        if (!is_array($r) || empty($r['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $r['id'])) {
            continue;
        }
        $r['qid'] = null;
        $json = json_encode($r);
        if ($json === false || strlen($json) > 400000) {
            continue;
        }
        $sum = pjob_room_sum($r);
        $data = array('name' => mb_substr(trim(isset($r['name']) ? (string) $r['name'] : ''), 0, 100), 'type' => mb_substr(isset($r['type']) ? (string) $r['type'] : '', 0, 20), 'x_mm' => isset($r['X']) ? max(0, min(99999, (int) $r['X'])) : 0,
            'y_mm' => isset($r['Y']) ? max(0, min(99999, (int) $r['Y'])) : 0, 'h_mm' => isset($r['H']) ? max(0, min(99999, (int) $r['H'])) : 0, 'walls_on' => mb_substr(implode(',', isset($r['on']) && is_array($r['on']) ? array_filter($r['on'], 'is_string') : array()), 0, 60),
            'openings' => $sum['open'], 'boxes' => $sum['boxes'], 'room_json' => $json, 'is_active' => (string) $activeId === (string) $r['id'] ? 1 : 0, 'sort_order' => $i, 'updated_at' => $now);
        $id = val('SELECT id FROM partner_job_rooms WHERE job_id = ? AND rid = ?', array($jobId, $r['id']));
        if ($id) {
            update('partner_job_rooms', $data, 'id = ?', array($id));
        } else {
            $id = insert('partner_job_rooms', $data + array('job_id' => $jobId, 'rid' => $r['id']));
        }
        $keep[] = (int) $id;
    }
    if ($keep) {
        q('DELETE FROM partner_job_rooms WHERE job_id = ? AND id NOT IN (' . implode(',', $keep) . ')', array($jobId));
    }
    return count($keep);
}

/** On approval: the rooms of the site visit are added to the client's own Room Planner, once. Returns the number added. */
function pjob_rooms_to_client($job)
{
    $cid = $job['client_id'] ? (int) $job['client_id'] : ($job['order_id'] ? (int) val('SELECT client_id FROM orders WHERE id = ?', array($job['order_id'])) : 0);
    if (!$cid || $job['cp_at']) {
        return 0;
    }
    $n = 0;
    $sort = (int) val('SELECT COALESCE(MAX(sort_order), -1) FROM portal_rooms WHERE client_id = ?', array($cid));
    foreach (rows('SELECT * FROM partner_job_rooms WHERE job_id = ? ORDER BY sort_order, id', array($job['id'])) as $r) {
        $room = json_decode((string) $r['room_json'], true);
        if (!is_array($room)) {
            continue;
        }
        $rid = 'sv' . (int) $job['id'] . 'r' . (int) $r['id'];
        if (val('SELECT id FROM portal_rooms WHERE client_id = ? AND rid = ?', array($cid, $rid))) {
            continue;
        }
        $room['id'] = $rid;
        $room['name'] = mb_substr($r['name'] . ' · ' . $job['job_no'], 0, 100);
        $room['qid'] = null;
        insert('portal_rooms', array('client_id' => $cid, 'rid' => $rid, 'name' => $room['name'], 'type' => $r['type'], 'x_mm' => $r['x_mm'], 'y_mm' => $r['y_mm'], 'h_mm' => $r['h_mm'], 'wall_at' => isset($room['wallAt']) ? (int) $room['wallAt'] : 0,
            'top_mm' => isset($room['top']) ? (int) $room['top'] : 0, 'walls_on' => $r['walls_on'], 'boxes' => $r['boxes'], 'room_json' => json_encode($room), 'is_active' => 0, 'sort_order' => ++$sort, 'updated_at' => date('Y-m-d H:i:s')));
        $n++;
    }
    if ($n) {
        q('UPDATE partner_jobs SET cp_at = NOW() WHERE id = ?', array($job['id']));
        pjob_log_add($job['id'], "Room Planner record added to the client's Room Planner (" . $n . ' ' . ($n === 1 ? 'room' : 'rooms') . ')');
    }
    return $n;
}

/** Everything the HTML's Registration desk, Partner assignments and Partners screens read, in their own shape. */
function partner_engine_data($only = null)
{
    // $only: the id of the signed-in partner, who gets just their own record and work, without the desk's notes
    $ms = function ($d) {
        return $d ? strtotime($d) * 1000 : 0;
    };
    $logs = array();
    foreach (rows('SELECT partner_id, at, who, t, msg FROM partner_log ORDER BY id') as $l) {
        $logs[$l['partner_id']][] = array('at' => $ms($l['at']), 'who' => $l['who'], 't' => $l['t'], 'msg' => $l['msg']);
    }
    $pf = array();
    $jf = array();
    foreach (rows('SELECT id, partner_id, job_id, kind, name, mime, size FROM partner_files' . ($only ? ' WHERE partner_id = ' . (int) $only . ' OR job_id IN (SELECT id FROM partner_jobs WHERE partner_id = ' . (int) $only . ')' : '') . ' ORDER BY id') as $f) {
        $x = array('id' => 'php' . $f['id'], 'name' => $f['name'], 'type' => $f['mime'], 'size' => (int) $f['size']);
        if ($f['job_id']) {
            $jf[$f['job_id']][$f['kind']][] = $x;
        } else {
            $pf[$f['partner_id']][$f['kind']][] = $x;
        }
    }
    $ap = array();
    foreach (rows('SELECT * FROM partners' . ($only ? ' WHERE id = ' . (int) $only : '') . ' ORDER BY id DESC LIMIT 2000') as $p) {
        $log = isset($logs[$p['id']]) ? $logs[$p['id']] : array();
        if (!$log) {
            // registered before the history was kept
            $log[] = array('at' => $ms($p['created_at']), 'who' => $p['name'], 't' => 'Registration submitted', 'msg' => '');
            if ($p['decided_at']) {
                $st = partner_statuses();
                $log[] = array('at' => $ms($p['decided_at']), 'who' => $p['decided_by'], 't' => isset($st[$p['status']]) ? $st[$p['status']][0] : $p['status'], 'msg' => '');
            }
        }
        $has = in_array($p['status'], array('approved', 'active', 'off'), true);
        $ap[] = array('ref' => $p['partner_no'], 'id' => $has ? $p['partner_no'] : '', 'phpId' => (int) $p['id'], 'st' => $p['status'], 'at' => $ms($p['created_at']), 'upd' => $ms($p['updated_at'] ?: ($p['decided_at'] ?: $p['created_at'])), 'log' => $log, 'agree' => true,
            'name' => $p['name'], 'mobile' => $p['phone'], 'wa' => $p['wa'] !== '' ? $p['wa'] : $p['phone'], 'email' => $p['email'], 'city' => $p['city'], 'role' => $p['role'], 'exp' => $p['experience'], 'pwork' => $p['pwork'], 'avail' => $p['availability'],
            'skills' => $p['skills'], 'port' => $p['portfolio'], 'photo' => isset($pf[$p['id']]['photo']) ? end($pf[$p['id']]['photo']) : null, 'samples' => isset($pf[$p['id']]['sample']) ? $pf[$p['id']]['sample'] : array(), 'docs' => isset($pf[$p['id']]['doc']) ? $pf[$p['id']]['doc'] : array(),
            'desk' => $only ? array('chk' => (object) array()) : array('chk' => array('id' => (bool) $p['chk_id'], 'port' => (bool) $p['chk_port'], 'cred' => (bool) $p['chk_cred']), 'notes' => $p['desk_notes'], 'by' => $p['desk_by']),
            'deskMsg' => $p['desk_msg'], 'code' => $only ? '' : $p['act_code'], 'apAt' => $ms($p['approved_at']), 'hasPw' => $p['pw_hash'] !== '', 'actAt' => $ms($p['activated_at']));
    }
    $jl = array();
    foreach (rows('SELECT job_id, at, who, t, msg FROM partner_job_log ORDER BY id') as $l) {
        $jl[$l['job_id']][] = array('at' => $ms($l['at']), 'who' => $l['who'], 't' => $l['t'], 'msg' => $l['msg']);
    }
    $jm = array();
    foreach (rows('SELECT job_id, at, sender, name, body FROM partner_job_msgs ORDER BY id') as $m) {
        $jm[$m['job_id']][] = array('at' => $ms($m['at']), 'from' => $m['sender'] === 'fl' ? 'fl' : 'b360', 'name' => $m['name'], 'text' => $m['body']);
    }
    $meas = array();
    // a Boxkart designer's measurement, entered on the PHP page: one line per wall
    foreach (rows('SELECT s.job_id, r.name, r.ceiling, r.a_len, r.b_len, r.c_len, r.d_len, r.note FROM site_surveys s JOIN survey_rooms r ON r.survey_id = s.id JOIN partner_jobs pj ON pj.id = s.job_id WHERE pj.user_id IS NOT NULL ORDER BY r.id') as $r) {
        foreach (array('A' => 'a_len', 'B' => 'b_len', 'C' => 'c_len', 'D' => 'd_len') as $w => $col) {
            if ((int) $r[$col] > 0) {
                $meas[$r['job_id']][] = array('lab' => $r['name'] . ' · wall ' . $w, 'w' => (string) (int) $r[$col], 'h' => (int) $r['ceiling'] > 0 ? (string) (int) $r['ceiling'] : '', 'd' => '', 'note' => $w === 'A' ? (string) $r['note'] : '', 'sv' => true);
            }
        }
    }
    foreach (rows('SELECT job_id, lab, w, h, d, note, from_rp FROM partner_job_meas ORDER BY from_rp, id') as $r) {
        $m = array('lab' => $r['lab'], 'w' => (string) (int) $r['w'], 'h' => $r['h'] ? (string) (int) $r['h'] : '', 'd' => $r['d'] ? (string) (int) $r['d'] : '', 'note' => $r['note']);
        if ($r['from_rp']) {
            $m['rp203'] = true;
        }
        $meas[$r['job_id']][] = $m;
    }
    $inits = survey_engine_load();
    // the Room Planner record of a site visit
    $jrooms = array();
    $jroom0 = array();
    foreach (rows('SELECT job_id, rid, room_json, is_active FROM partner_job_rooms ORDER BY job_id, sort_order, id') as $r) {
        $ro = json_decode((string) $r['room_json'], true);
        if (is_array($ro)) {
            $jrooms[$r['job_id']][] = $ro;
            if ($r['is_active']) {
                $jroom0[$r['job_id']] = $r['rid'];
            }
        }
    }
    $qc = array();
    foreach (rows('SELECT job_id, item, result FROM partner_job_qc') as $r) {
        $qc[$r['job_id']][$r['item']] = $r['result'];
    }
    $map = pjob_engine_map();
    $types = partner_types();
    $asg = array();
    foreach (rows("SELECT j.*, p.partner_no, p.name AS pname, u.name AS uname, o.order_no, o.title AS otitle, o.client_id AS ocid FROM partner_jobs j LEFT JOIN partners p ON p.id = j.partner_id LEFT JOIN users u ON u.id = j.user_id LEFT JOIN orders o ON o.id = j.order_id" . ($only ? ' WHERE j.partner_id = ' . (int) $only : '') . " ORDER BY j.id DESC LIMIT 3000") as $j) {
        $who = $j['partner_no'] !== null ? $j['pname'] : ($j['uname'] !== null ? $j['uname'] : 'the partner');
        $log = isset($jl[$j['id']]) ? $jl[$j['id']] : array();
        if (!$log || strpos($log[0]['t'], 'Assigned to ') !== 0) {
            // made before the timeline was kept: it starts with the assignment
            array_unshift($log, array('at' => $ms($j['created_at']), 'who' => $j['created_by'], 't' => 'Assigned to ' . $who . ($j['created_by'] !== '' ? ' by ' . $j['created_by'] : ''), 'msg' => ''));
        }
        if (count($log) === 1 && !isset($jl[$j['id']])) {
            if ($j['status'] === 'declined') {
                $log[] = array('at' => $ms($j['created_at']), 'who' => '', 't' => 'Not accepted by ' . $who, 'msg' => '');
            }
            if ($j['closed_at']) {
                $log[] = array('at' => $ms($j['closed_at']), 'who' => '', 't' => 'Approved: assignment completed', 'msg' => $j['review']);
            }
        }
        $cid = $j['client_id'] ? (int) $j['client_id'] : ($j['ocid'] ? (int) $j['ocid'] : 0);
        $site = (string) $j['site'];
        $parts = array_map('trim', explode(',', $site));
        $a = array('id' => 'j' . $j['id'], 'phpId' => (int) $j['id'], 'no' => $j['job_no'], 'type' => isset($types[$j['jtype']]) ? $j['jtype'] : 'visit', 'fl' => $j['partner_no'] !== null ? $j['partner_no'] : ($j['user_id'] ? 'D-U' . (int) $j['user_id'] : ''),
            'cid' => $cid ? 'PHP-' . $cid : '', 'ref' => $j['order_no'] !== null ? $j['order_no'] : $j['ref'], 'pname' => (string) $j['otitle'], 'site' => $site, 'area' => implode(', ', array_slice($parts, -2)), 'title' => $j['title'], 'instr' => $j['brief'],
            'due' => $j['due_date'] ? $ms($j['due_date'] . ' 12:00:00') : $ms($j['created_at']) + 3 * 86400000, 'fee' => (float) $j['fee'], 'feeSt' => $j['paid'] ? 'paid' : ($j['status'] === 'done' && $j['fee'] > 0 ? 'payable' : 'none'),
            'st' => isset($map[$j['status']]) ? $map[$j['status']] : 'assigned', 'by' => $j['created_by'], 'at' => $ms($j['created_at']), 'log' => $log, 'msgs' => isset($jm[$j['id']]) ? $jm[$j['id']] : array(),
            'up' => (object) array(), 'unreadB' => $only ? 0 : (int) $j['unread_office'], 'phpSurvey' => !$only && $j['user_id'] && in_array($j['jtype'], array('visit', 'design', 'inspect'), true), 'declined' => $j['status'] === 'declined');
        if (isset($inits[$j['id']])) {
            $a['init'] = $inits[$j['id']];
        }
        if (isset($jrooms[$j['id']])) {
            $a['rooms'] = $jrooms[$j['id']];
            $a['room0'] = isset($jroom0[$j['id']]) ? $jroom0[$j['id']] : $jrooms[$j['id']][0]['id'];
            $a['rpAt'] = $ms($j['rp_at']);
        }
        if ($j['cp_at']) {
            $a['cpAt'] = $ms($j['cp_at']);
        }
        $up = array();
        if (isset($meas[$j['id']])) {
            $up['meas'] = $meas[$j['id']];
        }
        foreach (array('jphoto' => 'photos', 'jdoc' => 'docs', 'design' => 'design') as $k => $to) {
            if (isset($jf[$j['id']][$k])) {
                $up[$to] = $jf[$j['id']][$k];
            }
        }
        if (isset($qc[$j['id']]) || $j['qc_rem'] !== '') {
            $up['qc'] = array('items' => isset($qc[$j['id']]) ? $qc[$j['id']] : (object) array(), 'rem' => $j['qc_rem']);
        }
        if ($up) {
            $a['up'] = $up;
        }
        if ($only) {
            $a['cid'] = '';
        }
        if ($j['report'] !== '') {
            $a['sub'] = array('at' => $ms($j['submitted_at'] ?: $j['created_at']), 'note' => $j['report']);
        }
        if ($j['review'] !== '' && $j['status'] === 'changes') {
            $a['rev'] = array('at' => $ms($j['review_at']), 'by' => $j['review_by'], 'msg' => $j['review']);
        }
        if ($j['closed_at']) {
            $a['doneAt'] = $ms($j['closed_at']);
        }
        if ($j['paid_at']) {
            $a['paidAt'] = $ms($j['paid_at']);
        }
        $asg[] = $a;
    }
    if ($only) {
        return array('ap' => $ap, 'asg' => $asg, 'clients' => array(), 'designers' => array());
    }
    // clients and their orders, for the New assignment form
    $proj = array();
    foreach (rows("SELECT client_id, order_no, title, site_address FROM orders WHERE stage <> 'cancelled' ORDER BY id DESC LIMIT 5000") as $o) {
        $proj[$o['client_id']][] = array('ref' => $o['order_no'], 'name' => $o['title'], 'site' => (string) $o['site_address']);
    }
    $clients = array();
    foreach (rows('SELECT id, company FROM jw_clients ORDER BY company LIMIT 3000') as $c) {
        $clients[] = array('id' => 'PHP-' . $c['id'], 'firm' => $c['company'], 'proj' => isset($proj[$c['id']]) ? $proj[$c['id']] : array());
    }
    $staff = array();
    foreach (rows("SELECT id, name, phone, is_active FROM users WHERE role = 'designer' ORDER BY name") as $u) {
        $staff[] = array('id' => 'U' . $u['id'], 'name' => $u['name'], 'phone' => (string) $u['phone'], 'on' => (int) $u['is_active'] === 1);
    }
    return array('ap' => $ap, 'asg' => $asg, 'clients' => $clients, 'designers' => $staff);
}

/* ================= HTML v219: full booking, schedule and quotation, progress, sub-contractors, profit and loss ================= */

function fx_wtypes()
{
    return array('Box', 'Frame', 'Panelling', 'Kitchen box');
}

/** The booking form fields, used by the office and by the client portal. $pre holds values to start from. */
function fx_booking_fields($pre, $for_client)
{
    $v = function ($k, $d = '') use ($pre) {
        return isset($pre[$k]) ? $pre[$k] : $d;
    };
    $yn = function ($name, $label, $val) {
        return '<div class="f"><label>' . e($label) . '</label><select name="' . $name . '"><option value="0">No</option><option value="1"' . ($val ? ' selected' : '') . '>Yes</option></select></div>';
    };
    $svc = fx_service_list();
    $h = sec('1 · CLIENT DETAILS') . '<div class="form" style="grid-template-columns:repeat(3,1fr)">'
        . f_input('customer', 'Name', $v('customer'), array('required' => 1, 'maxlength' => 150)) . f_input('company', 'Company', $v('company'), array('maxlength' => 150)) . f_input('phone', 'Mobile', $v('phone'), array('required' => 1, 'maxlength' => 20))
        . f_input('email', 'Email', $v('email'), array('type' => 'email', 'maxlength' => 120)) . f_input('site_contact', 'Person at the site', $v('site_contact'), array('maxlength' => 100)) . f_input('site_phone', 'Their mobile', $v('site_phone'), array('maxlength' => 20)) . '</div>'
        . sec('2 · SITE LOCATION') . '<div class="form" style="grid-template-columns:repeat(3,1fr)">'
        . f_input('site_name', 'Site name', $v('site_name'), array('maxlength' => 150)) . f_input('address', 'Address', $v('address'), array('required' => 1, 'maxlength' => 255)) . f_input('city', 'Area or city', $v('city'), array('maxlength' => 80))
        . f_input('pincode', 'Pincode', $v('pincode'), array('maxlength' => 10)) . f_input('map_link', 'Map link', $v('map_link'), array('type' => 'url', 'maxlength' => 255, 'placeholder' => 'https://maps.app.goo.gl/…')) . f_input('floor_no', 'Floor number', $v('floor_no'), array('maxlength' => 20))
        . f_input('access_note', 'Floor and access (lift, stairs, parking)', $v('access_note'), array('maxlength' => 200)) . f_input('visit_date', 'Preferred date', $v('visit_date'), array('type' => 'date', 'min' => today()))
        . f_select('slot', 'Preferred time', array_merge(array(''), fx_list_setting('fx_slots')), $v('slot')) . f_input('order_ref', 'Linked Boxkart order', $v('order_ref'), array('maxlength' => 40)) . '</div>'
        . sec('3 · SHUTDOWN DETAILS') . '<div class="form" style="grid-template-columns:repeat(4,1fr)">' . $yn('sd_on', 'Scheduled shutdown', $v('sd_on', 0)) . f_input('sd_date', 'Shutdown date', $v('sd_date'), array('type' => 'date'))
        . f_input('sd_hours', 'Hours (from to)', $v('sd_hours'), array('maxlength' => 40, 'placeholder' => '10 am to 2 pm')) . f_input('sd_note', 'Shutdown note', $v('sd_note'), array('maxlength' => 200)) . '</div>'
        . sec('4 · FACILITIES FOR THE CREW') . '<div class="form" style="grid-template-columns:repeat(4,1fr)">' . $yn('fac_stay', 'Accommodation available', $v('fac_stay', 0)) . $yn('fac_food', 'Food provided', $v('fac_food', 0)) . $yn('fac_bath', 'Bathroom facility', $v('fac_bath', 0))
        . f_input('fac_note', 'Note', $v('fac_note'), array('maxlength' => 200)) . '</div>'
        . sec('5 · WHAT SHOULD WE INSTALL?') . '<div class="form">' . f_select('service', 'Service', $svc, in_array($v('service'), $svc, true) ? $v('service') : (isset($svc[0]) ? $svc[0] : '')) . f_input('title', 'In short', $v('title'), array('maxlength' => 200, 'placeholder' => 'Kitchen and two wardrobes')) . '</div>';
    $row = '<tr data-row><td><input name="w_room[]" maxlength="80" placeholder="Kitchen" style="width:130px"></td><td><input name="w_work[]" maxlength="150" placeholder="Base units, wall units" style="width:100%;min-width:180px"></td><td><select name="w_type[]">';
    foreach (fx_wtypes() as $t) {
        $row .= '<option>' . e($t) . '</option>';
    }
    $row .= '</select></td><td><input type="number" name="w_w[]" min="0" style="width:84px"></td><td><input type="number" name="w_h[]" min="0" style="width:84px"></td><td><input type="number" name="w_d[]" min="0" style="width:84px"></td><td><input type="number" name="w_qty[]" min="1" value="1" style="width:64px"></td><td class="num" data-sqft>—</td><td><span data-remove style="cursor:pointer" title="Remove">×</span></td></tr>';
    $h .= '<div class="tblwrap"><table><thead><tr><th>Room</th><th>List of work</th><th>Type</th><th>W mm</th><th>H mm</th><th>D mm</th><th>Qty</th><th class="num">Sq.ft</th><th></th></tr></thead><tbody id="fxWorks">' . $row . '</tbody></table></div>'
        . '<template id="fxWorkTpl">' . $row . '</template><div class="tools" style="margin-top:10px"><button class="mini" type="button" id="fxWorkAdd">+ Add work</button><span class="note" style="margin:0">Total <b id="fxSqft">0</b> sq.ft (width × height of each line).</span></div>'
        . '<div class="form" style="margin-top:14px">' . f_input('cad_link', 'Link to CAD or drawings', $v('cad_link'), array('type' => 'url', 'maxlength' => 255))
        . '<div class="f"><label>Drawings and photos (up to 5; PDF, JPG, PNG, DWG, DXF)</label><input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.dwg,.dxf"></div></div>'
        . ($for_client ? '' : '<div class="form" style="margin-top:14px">' . f_select('branch', 'Branch', fx_list_setting('fx_branches'), $v('branch')) . f_input('amount', 'Charge before GST ₹ (0 = to quote)', $v('amount', 0), array('type' => 'number', 'min' => 0, 'step' => 'any')) . '</div>')
        . "<script>(function(){var b=document.getElementById('fxWorks');function c(){var t=0;b.querySelectorAll('[data-row]').forEach(function(r){var s=(+r.querySelector('[name=\"w_w[]\"]').value||0)*(+r.querySelector('[name=\"w_h[]\"]').value||0)/92903*(+r.querySelector('[name=\"w_qty[]\"]').value||0);r.querySelector('[data-sqft]').textContent=s?s.toFixed(1):'—';t+=s;});document.getElementById('fxSqft').textContent=t.toFixed(1);}"
        . "document.getElementById('fxWorkAdd').addEventListener('click',function(){var f=document.getElementById('fxWorkTpl').content.cloneNode(true),l=b.querySelector('[data-row]:last-child [name=\"w_room[]\"]');f.querySelector('[name=\"w_room[]\"]').value=l?l.value:'';b.appendChild(f);});"
        . "b.addEventListener('input',c);b.addEventListener('click',function(e){var x=e.target.closest('[data-remove]');if(x&&b.querySelectorAll('[data-row]').length>1){x.closest('[data-row]').remove();c();}});})();</script>";
    return $h;
}

/** Save uploaded files of a Fixio job. Returns array(count, error message). Nothing is stored when one file is refused. */
function fx_take_files($order_id, $progress_id, $who, $max = 5, $allowed = array('pdf', 'jpg', 'jpeg', 'png', 'dwg', 'dxf'))
{
    $F = isset($_FILES['files']) ? $_FILES['files'] : null;
    $ok = array();
    if ($F && is_array($F['name'])) {
        foreach ($F['name'] as $i => $name) {
            if ($F['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($F['error'][$i] !== UPLOAD_ERR_OK || !in_array($ext, $allowed, true) || $F['size'][$i] > UPLOAD_MAX_MB * 1048576 || !is_uploaded_file($F['tmp_name'][$i])) {
                return array(0, 'The file "' . mb_substr($name, 0, 60) . '" cannot be taken. Use ' . strtoupper(implode(', ', $allowed)) . ', up to ' . UPLOAD_MAX_MB . ' MB.');
            }
            $ok[] = array($name, $F['tmp_name'][$i], $ext, $F['size'][$i]);
        }
    }
    if (count($ok) > $max) {
        return array(0, 'Send up to ' . $max . ' files.');
    }
    $dir = dirname(__DIR__) . '/uploads/fixio';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $n = 0;
    foreach ($ok as $f) {
        $stored = bin2hex(random_bytes(16)) . '.' . $f[2];
        if (move_uploaded_file($f[1], $dir . '/' . $stored)) {
            insert('fx_files', array('order_id' => $order_id, 'progress_id' => $progress_id, 'name' => mb_substr(basename($f[0]), 0, 200), 'stored' => $stored, 'size_kb' => (int) ceil($f[3] / 1024), 'by_name' => $who));
            $n++;
        }
    }
    return array($n, '');
}

function fx_file_send($f)
{
    $path = $f ? dirname(__DIR__) . '/uploads/fixio/' . basename($f['stored']) : '';
    if (!$f || !preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,5}$/', $f['stored']) || !is_file($path)) {
        http_response_code(404);
        exit('File not found.');
    }
    $img = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime');
    $ext = pathinfo($f['stored'], PATHINFO_EXTENSION);
    header('Content-Type: ' . (isset($img[$ext]) ? $img[$ext] : 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . (isset($img[$ext]) ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $f['name']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

/**
 * Book a work order from the posted booking form. Returns array(id or 0, message).
 * $client is the signed-in portal client or null; $by is the team user id or null.
 */
function fx_booking_save($client, $by, $who)
{
    $svc = fx_service_list();
    $phone = preg_replace('/[^0-9+]/', '', post('phone'));
    if (post('customer') === '' || strlen($phone) < 8 || post('address') === '' || !in_array(post('service'), $svc, true)) {
        return array(0, 'Enter the name, a mobile number, the site address and the service.');
    }
    $works = array();
    $total = 0;
    foreach (isset($_POST['w_work']) && is_array($_POST['w_work']) ? $_POST['w_work'] : array() as $i => $w) {
        $w = mb_substr(trim((string) $w), 0, 150);
        if ($w === '') {
            continue;
        }
        $ww = isset($_POST['w_w'][$i]) ? max(0, (int) $_POST['w_w'][$i]) : 0;
        $hh = isset($_POST['w_h'][$i]) ? max(0, (int) $_POST['w_h'][$i]) : 0;
        $qty = isset($_POST['w_qty'][$i]) ? max(1, min(500, (int) $_POST['w_qty'][$i])) : 1;
        $sq = round($ww * $hh / 92903 * $qty, 2);
        $total += $sq;
        $works[] = array('room' => mb_substr(isset($_POST['w_room'][$i]) ? trim((string) $_POST['w_room'][$i]) : '', 0, 80), 'work' => $w, 'wtype' => isset($_POST['w_type'][$i]) && in_array($_POST['w_type'][$i], fx_wtypes(), true) ? $_POST['w_type'][$i] : 'Box',
            'w' => $ww, 'h' => $hh, 'd' => isset($_POST['w_d'][$i]) ? max(0, (int) $_POST['w_d'][$i]) : 0, 'qty' => $qty, 'sqft' => $sq);
    }
    if (count($works) > 60) {
        return array(0, 'Up to 60 work lines can be booked at once.');
    }
    $date = date_or_null(post('visit_date'));
    $url = function ($k) {
        $u = mb_substr(post($k), 0, 255);
        return preg_match('#^https?://#i', $u) ? $u : '';
    };
    $no = next_no('fxwo');
    $id = insert('fx_orders', array('wo_no' => $no, 'client_id' => $client ? $client['id'] : null, 'customer' => mb_substr(post('customer'), 0, 150), 'company' => mb_substr(post('company'), 0, 150), 'phone' => mb_substr($phone, 0, 20),
        'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ? mb_substr(post('email'), 0, 120) : '', 'site_contact' => mb_substr(post('site_contact'), 0, 100), 'site_phone' => mb_substr(preg_replace('/[^0-9+]/', '', post('site_phone')), 0, 20),
        'site_name' => mb_substr(post('site_name'), 0, 150), 'address' => mb_substr(post('address'), 0, 255), 'city' => mb_substr(post('city'), 0, 80), 'pincode' => mb_substr(preg_replace('/[^0-9]/', '', post('pincode')), 0, 10), 'map_link' => $url('map_link'),
        'floor_no' => mb_substr(post('floor_no'), 0, 20), 'access_note' => mb_substr(post('access_note'), 0, 200), 'sd_on' => post('sd_on') === '1' ? 1 : 0, 'sd_date' => date_or_null(post('sd_date')), 'sd_hours' => mb_substr(post('sd_hours'), 0, 40),
        'sd_note' => mb_substr(post('sd_note'), 0, 200), 'fac_stay' => post('fac_stay') === '1' ? 1 : 0, 'fac_food' => post('fac_food') === '1' ? 1 : 0, 'fac_bath' => post('fac_bath') === '1' ? 1 : 0, 'fac_note' => mb_substr(post('fac_note'), 0, 200),
        'cad_link' => $url('cad_link'), 'sqft' => $total, 'branch' => $client ? '' : mb_substr(post('branch'), 0, 60), 'service' => post('service'), 'title' => mb_substr(post('title'), 0, 200), 'status' => 'new', 'visit_date' => $date,
        'slot' => in_array(post('slot'), fx_list_setting('fx_slots'), true) ? post('slot') : '', 'amount' => $client ? 0 : max(0, num(post('amount'))), 'gst_pct' => num(setting('fx_gst', 18)), 'order_ref' => mb_substr(post('order_ref'), 0, 40),
        'source' => $client ? 'portal' : 'office', 'created_by' => $by));
    foreach ($works as $w) {
        $w['order_id'] = $id;
        insert('fx_works', $w);
    }
    insert('fx_logs', array('order_id' => $id, 'note' => ($client ? 'Booked by the client from the portal' : 'Work order booked') . ($date ? ', preferred date ' . d($date) : '') . ' · ' . count($works) . ' work line' . (count($works) === 1 ? '' : 's'), 'by_name' => $who));
    $r = fx_take_files($id, null, $who);
    return array($id, $no . ' booked.' . ($r[1] !== '' ? ' ' . $r[1] : ''));
}

/** The money of a quotation. $use_picks: count only the optional services the client ticked. */
function fx_quote_calc($q, $use_picks = true)
{
    $opt = 0;
    foreach (array('clean', 'sheet', 'deep') as $k) {
        if (!$use_picks || $q['pick_' . $k]) {
            $opt += $q['opt_' . $k];
        }
    }
    $travel = round($q['travel_km'] * $q['km_rate'] + $q['stay_nights'] * $q['stay_rate'] + $q['da_days'] * (isset($q['da_crew']) && $q['da_crew'] > 0 ? $q['da_crew'] : $q['crew']) * $q['da_rate'], 2);
    $sub = round($q['install'] + $opt + $travel, 2);
    $gst = round($sub * $q['gst_pct'] / 100, 2);
    return array('install' => (float) $q['install'], 'options' => $opt, 'travel' => $travel, 'sub' => $sub, 'gst' => $gst, 'total' => round($sub + $gst));
}

function fx_quote_latest($order_id, $for_client = false)
{
    return row('SELECT * FROM fx_quotes WHERE order_id = ?' . ($for_client ? " AND status <> 'draft'" : '') . ' ORDER BY version DESC LIMIT 1', array($order_id));
}

function fx_quote_pill($s)
{
    $m = array('draft' => array('Draft', 'grey'), 'sent' => array('Sent to the client', 'blue'), 'accepted' => array('Accepted', 'green'), 'changes' => array('Changes asked', 'amber'), 'old' => array('Replaced', 'grey'));
    return isset($m[$s]) ? pill($m[$s][0], $m[$s][1]) : pill($s, 'grey');
}

/** The working days of a schedule: array of dates. */
function fx_quote_days($q)
{
    $out = array();
    if (!$q['start_date']) {
        return $out;
    }
    $t = strtotime($q['start_date']);
    while (count($out) < min(60, (int) $q['days'])) {
        if (!$q['skip_sunday'] || date('w', $t) !== '0') {
            $out[] = date('Y-m-d', $t);
        }
        $t += 86400;
    }
    return $out;
}

function fx_money_heads()
{
    return array('Material', 'Transport', 'Travel', 'Stay', 'Food', 'Helpers', 'In-house wages', 'Tools', 'Other');
}

function fx_bases()
{
    return array('lump' => 'Lump sum', 'sqft' => 'Per sq.ft', 'crewday' => 'Per crew-day', 'unit' => 'Per unit');
}

/** Profit or loss of one Fixio project, with the cash position. */
function fx_pnl($o)
{
    $m = array('receipt' => 0, 'partner' => 0, 'expense' => 0);
    foreach (rows('SELECT kind, SUM(amount) AS a FROM fx_money WHERE order_id = ? GROUP BY kind', array($o['id'])) as $r) {
        $m[$r['kind']] = (float) $r['a'];
    }
    $agreed = (float) val("SELECT COALESCE(SUM(amount), 0) FROM fx_sub_jobs WHERE order_id = ? AND status IN ('accepted', 'complete', 'closed')", array($o['id']));
    $extra = (float) val("SELECT COALESCE(SUM(c.amount), 0) FROM fx_claims c JOIN fx_sub_jobs j ON j.id = c.sub_job_id WHERE j.order_id = ? AND c.status = 'Approved'", array($o['id']));
    $charge = (float) $o['amount'];
    $partner = $agreed + $extra;
    // site labour from attendance: hours × hourly rate goes into the project's cost
    $lab = lab_job('fx', $o['id']);
    $m['expense'] += $lab['cost'];
    return array('charge' => $charge, 'partner' => $partner, 'expense' => $m['expense'], 'labour' => $lab['cost'], 'labour_h' => $lab['h'], 'labour_unrated' => $lab['unrated'], 'profit' => $charge - $partner - $m['expense'], 'margin' => $charge > 0 ? ($charge - $partner - $m['expense']) / $charge * 100 : null,
        'received' => $m['receipt'], 'client_due' => max(0, round($charge * (1 + $o['gst_pct'] / 100)) - $m['receipt']), 'partner_paid' => $m['partner'], 'partner_due' => max(0, $partner - $m['partner']));
}

/* ---------- the Fixio partner (sub-contractor) login ---------- */
function fxp_sub()
{
    static $s = false;
    if ($s === false) {
        $s = empty($_SESSION['fxp']) ? null : row('SELECT * FROM fx_subs WHERE id = ? AND is_active = 1', array($_SESSION['fxp']));
    }
    return $s;
}

function fxp_require()
{
    $s = fxp_sub();
    if (!$s || (isset($_SESSION['fxpseen']) && time() - $_SESSION['fxpseen'] > SESSION_IDLE_MINUTES * 60)) {
        unset($_SESSION['fxp'], $_SESSION['fxpseen']);
        header('Location: fxp_login.php');
        exit;
    }
    $_SESSION['fxpseen'] = time();
    return $s;
}

function fxp_attempt($login_id, $pin)
{
    $bad = 'The partner ID or PIN is not correct.';
    $id = mb_strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $login_id));
    $s = row("SELECT * FROM fx_subs WHERE REPLACE(login_id, '-', '') = ? OR phone = ?", array($id, preg_replace('/[^0-9+]/', '', $login_id)));
    if (!$s) {
        password_verify($pin, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return array(false, $bad);
    }
    if (!$s['is_active']) {
        return array(false, 'This login is disabled. Please call Boxkart.');
    }
    if ($s['locked_until'] && strtotime($s['locked_until']) > time()) {
        return array(false, 'Too many wrong PINs. Try again in ' . (int) ceil((strtotime($s['locked_until']) - time()) / 60) . ' minutes.');
    }
    if (!password_verify($pin, $s['pin_hash'])) {
        $f = (int) $s['failed_logins'] + 1;
        if ($f >= LOGIN_MAX_FAILS) {
            q('UPDATE fx_subs SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE) WHERE id = ?', array($s['id']));
            return array(false, 'Too many wrong PINs. This login is locked for ' . LOGIN_LOCK_MINUTES . ' minutes.');
        }
        q('UPDATE fx_subs SET failed_logins = ? WHERE id = ?', array($f, $s['id']));
        return array(false, $bad);
    }
    q('UPDATE fx_subs SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', array($s['id']));
    session_regenerate_id(true);
    $_SESSION['fxp'] = (int) $s['id'];
    $_SESSION['fxpseen'] = time();
    return array(true, $s);
}

/* ================= site measurement (Step 1 of a site visit or design job) ================= */

/** The job, with who it is for, when the signed-in person may open it; null otherwise. */
function survey_job($job_id)
{
    global $USER;
    $j = row("SELECT j.*, COALESCE(p.name, u.name) AS who, o.order_no, o.note AS order_note, o.title AS order_title, o.channel, c.company
                FROM partner_jobs j LEFT JOIN partners p ON p.id = j.partner_id LEFT JOIN users u ON u.id = j.user_id LEFT JOIN orders o ON o.id = j.order_id LEFT JOIN jw_clients c ON c.id = o.client_id WHERE j.id = ?", array((int) $job_id));
    if (!$j || (!can_open('partner_jobs.php') && (int) $j['user_id'] !== (int) $USER['id'])) {
        return null;
    }
    return $j;
}

function survey_yn()
{
    return array('', 'Yes', 'No', 'Partly');
}

/** Things the team must know before going, worked out from the saved answers. */
function survey_alerts($s)
{
    $a = array();
    if ($s['lift'] === 'No' && (int) preg_replace('/\D/', '', $s['floor_working']) > 2) {
        $a[] = 'No lift and the work is above floor 2: plan extra hands for carrying.';
    }
    if ($s['truck_access'] !== '' && !in_array($s['truck_access'], array('Yes', 'Available'), true)) {
        $a[] = 'Truck access is restricted: plan a smaller vehicle or shifting from the gate.';
    }
    foreach (array('r_flooring' => 'Flooring', 'r_putty' => 'Putty', 'r_ceiling' => 'Ceiling', 'r_power' => 'Power') as $k => $label) {
        if ($s[$k] === 'No') {
            $a[] = $label . ' is not ready at the site.';
        }
    }
    if ($s['shutdown'] === 'Yes') {
        $a[] = 'Power shutdown' . ($s['shutdown_date'] ? ' on ' . d($s['shutdown_date']) : '') . ': plan the work around it.';
    }
    if ($s['time_limit'] !== '') {
        $a[] = 'Time restriction: ' . $s['time_limit'];
    }
    if ($s['night_work'] === 'Yes') {
        $a[] = 'Night work is expected.';
    }
    return $a;
}

/* ---------- partner login (phase 47) ---------- */

/** The signed-in network partner, or null. */
function partner_me()
{
    static $p = false;
    if ($p === false) {
        $p = empty($_SESSION['pnid']) ? null : row("SELECT * FROM partners WHERE id = ? AND status = 'active'", array($_SESSION['pnid']));
    }
    return $p;
}

function partner_require()
{
    $p = partner_me();
    if (!$p || (isset($_SESSION['pnseen']) && time() - $_SESSION['pnseen'] > SESSION_IDLE_MINUTES * 60)) {
        unset($_SESSION['pnid'], $_SESSION['pnseen']);
        header('Location: partner_login.php');
        exit;
    }
    $_SESSION['pnseen'] = time();
    return $p;
}

/** The same rule as the HTML: 8 characters, a letter and a number, not the ID itself. Returns '' when good. */
function partner_pw_rule($id, $pw)
{
    if (strlen($pw) < 8) {
        return 'Use at least 8 characters.';
    }
    if (!preg_match('/[a-z]/i', $pw) || !preg_match('/\d/', $pw)) {
        return 'Use at least one letter and one number.';
    }
    if (strtoupper(trim($pw)) === strtoupper($id)) {
        return 'Do not use your partner ID as the password.';
    }
    return '';
}

function partner_find($idOrPhone)
{
    $id = mb_strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $idOrPhone));
    $ph = preg_replace('/[^0-9]/', '', $idOrPhone);
    return $id === '' ? null : row("SELECT * FROM partners WHERE REPLACE(partner_no, '-', '') = ? OR (? <> '' AND phone = ?) ORDER BY status = 'active' DESC LIMIT 1", array($id, strlen($ph) >= 8 ? $ph : '', $ph));
}

function partner_lock_note($p)
{
    return $p['locked_until'] && strtotime($p['locked_until']) > time() ? 'Too many wrong tries. Try again in ' . (int) ceil((strtotime($p['locked_until']) - time()) / 60) . ' minutes.' : '';
}

function partner_fail($p)
{
    $f = (int) $p['failed_logins'] + 1;
    if ($f >= LOGIN_MAX_FAILS) {
        q('UPDATE partners SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE) WHERE id = ?', array($p['id']));
    } else {
        q('UPDATE partners SET failed_logins = ? WHERE id = ?', array($f, $p['id']));
    }
}

function partner_start($p)
{
    q('UPDATE partners SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', array($p['id']));
    session_regenerate_id(true);
    $_SESSION['pnid'] = (int) $p['id'];
    $_SESSION['pnseen'] = time();
}

/** Returns array(true) or array(false, message). */
function partner_attempt($login, $pw)
{
    $p = partner_find($login);
    if (!$p || $p['pw_hash'] === '') {
        password_verify($pw, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return array(false, $p && in_array($p['status'], array('approved', 'active'), true) ? 'Activate your account first, with the code Boxkart sent you.' : 'That ID and password do not match.');
    }
    if (($lock = partner_lock_note($p)) !== '') {
        return array(false, $lock);
    }
    if (!password_verify($pw, $p['pw_hash'])) {
        partner_fail($p);
        return array(false, 'That ID and password do not match.');
    }
    if ($p['status'] !== 'active') {
        return array(false, 'This account is suspended. Contact Boxkart.');
    }
    partner_start($p);
    return array(true);
}

/** Activation with the code from the Registration desk: sets the password and signs the partner in. */
function partner_activate($login, $code, $pw)
{
    $p = partner_find($login);
    $bad = 'That ID and activation code do not match.';
    if (!$p || $p['act_code'] === '' || !(($p['status'] === 'approved') || ($p['status'] === 'active' && $p['pw_hash'] === ''))) {
        return array(false, $bad);
    }
    if (($lock = partner_lock_note($p)) !== '') {
        return array(false, $lock);
    }
    if (!hash_equals($p['act_code'], preg_replace('/\D/', '', $code))) {
        partner_fail($p);
        return array(false, $bad);
    }
    if (($r = partner_pw_rule($p['partner_no'], $pw)) !== '') {
        return array(false, $r);
    }
    q("UPDATE partners SET pw_hash = ?, status = 'active', act_code = '', activated_at = NOW(), updated_at = NOW() WHERE id = ?", array(password_hash($pw, PASSWORD_DEFAULT), $p['id']));
    partner_log_add($p['id'], 'Account activated by the partner', '', $p['name']);
    $p['status'] = 'active';
    partner_start($p);
    return array(true);
}

/* ---------- partner files ---------- */

function partner_file_dir()
{
    $d = dirname(__DIR__) . '/uploads/partners';
    if (!is_dir($d)) {
        @mkdir($d, 0775, true);
        @file_put_contents($d . '/index.php', "<?php\nhttp_response_code(403);\n");
    }
    return $d;
}

/** Which file types each kind accepts: the same as the HTML's file pickers. */
function partner_file_types($kind)
{
    $img = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp');
    $doc = array('pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    $xls = array('xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $cad = array('dwg' => 'application/octet-stream', 'dxf' => 'application/octet-stream', 'skp' => 'application/octet-stream');
    $by = array('photo' => $img, 'sample' => $img + array('pdf' => 'application/pdf'), 'doc' => $img + $doc, 'jphoto' => $img, 'jdoc' => $img + $doc + $xls, 'design' => $img + array('pdf' => 'application/pdf') + $cad);
    return isset($by[$kind]) ? $by[$kind] : array();
}

/** Keep one file. $bytes is the content. Returns array(id, '') or array(0, reason). */
function partner_file_keep($kind, $name, $bytes, $partnerId, $jobId, $by)
{
    $types = partner_file_types($kind);
    $name = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename((string) $name)), 0, 160);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $max = 2 * 1024 * 1024;
    if (!isset($types[$ext])) {
        return array(0, $name . ': this kind of file is not accepted here.');
    }
    if (strlen($bytes) < 1 || strlen($bytes) > $max) {
        return array(0, $name . ': keep each file under 2 MB.');
    }
    if (strpos($types[$ext], 'image/') === 0 && @getimagesizefromstring($bytes) === false) {
        return array(0, $name . ': this is not a picture.');
    }
    if ($ext === 'pdf' && strncmp($bytes, '%PDF', 4) !== 0) {
        return array(0, $name . ': this is not a PDF.');
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (@file_put_contents(partner_file_dir() . '/' . $stored, $bytes) === false) {
        return array(0, $name . ': the file could not be stored on the server.');
    }
    $id = insert('partner_files', array('partner_id' => $partnerId, 'job_id' => $jobId, 'kind' => $kind, 'name' => $name, 'mime' => $types[$ext], 'size' => strlen($bytes), 'stored' => $stored, 'by_name' => mb_substr($by, 0, 100)));
    return array($id, '');
}

/** Keep the files of one upload field of a posted form. Returns the list of reasons for files that were refused. */
function partner_files_posted($field, $kind, $partnerId, $by, $maxFiles = 6)
{
    $errs = array();
    if (empty($_FILES[$field])) {
        return $errs;
    }
    $f = $_FILES[$field];
    $names = is_array($f['name']) ? $f['name'] : array($f['name']);
    $tmp = is_array($f['tmp_name']) ? $f['tmp_name'] : array($f['tmp_name']);
    $er = is_array($f['error']) ? $f['error'] : array($f['error']);
    $n = 0;
    foreach ($names as $i => $nm) {
        if ($er[$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (++$n > $maxFiles) {
            $errs[] = 'Only the first ' . $maxFiles . ' files were taken.';
            break;
        }
        if ($er[$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp[$i])) {
            $errs[] = $nm . ': not received (too large?).';
            continue;
        }
        $r = partner_file_keep($kind, $nm, (string) file_get_contents($tmp[$i]), $partnerId, null, $by);
        if (!$r[0]) {
            $errs[] = $r[1];
        }
    }
    return $errs;
}

function partner_file_send($f)
{
    $path = $f ? partner_file_dir() . '/' . basename($f['stored']) : '';
    if (!$f || !preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,5}$/', $f['stored']) || !is_file($path)) {
        http_response_code(404);
        exit('File not found.');
    }
    $inline = strpos($f['mime'], 'image/') === 0;
    header('Content-Type: ' . ($inline ? $f['mime'] : 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $f['name']) . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=600');
    readfile($path);
    exit;
}

/** The HTML's QC checklist lines for a kind of work: key => text. */
function partner_qc_items($type)
{
    $all = array('qc' => array('count' => 'Boxes and packages counted against the packing list', 'damage' => 'No damage, scratches or chipped edges', 'size' => 'Sizes match the drawings', 'fit' => 'Installed level, aligned and fixed', 'hw' => 'Shutters, drawers and hardware work', 'finish' => 'Laminate, edge band and finish are clean', 'site' => 'Site left clean, packaging removed'),
        'inspect' => array('site' => 'Site matches the drawings and measurements', 'walls' => 'Walls plumb and ready for fixing', 'services' => 'Electrical and plumbing points as marked', 'access' => 'Access, lift and storage confirmed', 'ready' => 'Site ready for delivery and installation'));
    return isset($all[$type]) ? $all[$type] : array();
}

/* ================= Fixio office on the HTML's own screens (phase 48) ================= */

/** The HTML's three skill groups: key => name. */
function fx_skill_keys()
{
    return array('furn' => 'Furniture', 'comm' => 'Commercial', 'care' => 'After-care');
}

/** Free text of skills or services, as the HTML's keys. */
function fx_skills_to_keys($text)
{
    $out = array();
    foreach (fx_skill_keys() as $k => $name) {
        if (stripos((string) $text, $name) !== false || stripos((string) $text, $k) !== false) {
            $out[] = $k;
        }
    }
    if (!$out && trim((string) $text) !== '') {
        foreach (fx_services() as $group => $list) {
            foreach ($list as $svc) {
                if (stripos((string) $text, $svc) !== false) {
                    $out[] = array_search($group, fx_skill_keys(), true);
                }
            }
        }
    }
    return array_values(array_unique(array_filter($out)));
}

function fx_keys_to_skills($keys, $glue = '|')
{
    $names = fx_skill_keys();
    $out = array();
    foreach (is_array($keys) ? $keys : array() as $k) {
        if (isset($names[$k])) {
            $out[] = $names[$k];
        }
    }
    return implode($glue, array_unique($out));
}

function fx_tech_code($id)
{
    return $id ? 'FXT-' . str_pad((string) (int) $id, 3, '0', STR_PAD_LEFT) : '';
}

function fx_team_code($id)
{
    return $id ? 'FXTM-' . str_pad((string) (int) $id, 2, '0', STR_PAD_LEFT) : '';
}

/** Everything the HTML's Fixio office screens read, in their own shape. */
function fixio_engine_data()
{
    $ms = function ($d) {
        return $d ? strtotime($d) * 1000 : 0;
    };
    $gst = (float) setting('fx_gst', 18);
    $logs = array();
    foreach (rows('SELECT order_id, note, by_name, logged_at, internal FROM fx_logs ORDER BY id') as $l) {
        $logs[$l['order_id']][] = array('at' => $ms($l['logged_at']), 't' => $l['note'], 'who' => strpos($l['by_name'], '(client)') !== false ? 'customer' : $l['by_name'], 'int' => (int) $l['internal']);
    }
    $heads = array('Material' => 'mat', 'Transport' => 'trans', 'Travel' => 'travel', 'Stay' => 'stay', 'Food' => 'food', 'Helpers' => 'help', 'In-house wages' => 'wage', 'Tools' => 'tools', 'Other' => 'other');
    // files: a bill on an expense, the photos of a day's update, the drawings of the booking
    $mf = array();
    $pfiles = array();
    $cad = array();
    $mimes = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime');
    $chkList = fx_checks();
    $tracks = array();
    foreach (rows('SELECT order_id, label, lat, lng, acc, at FROM fx_track ORDER BY id') as $tk) {
        $tracks[$tk['order_id']][] = array('at' => $ms($tk['at']), 't' => $tk['label'], 'lat' => (float) $tk['lat'], 'lng' => (float) $tk['lng'], 'acc' => (int) $tk['acc']);
    }
    $rfiles = array();
    $proofs = array();
    $cfiles = array();
    foreach (rows('SELECT id, order_id, progress_id, money_id, request_id, claim_id, kind, name, stored, size_kb FROM fx_files ORDER BY id') as $f) {
        $ext = strtolower(pathinfo($f['stored'], PATHINFO_EXTENSION));
        $x = array('id' => 'fxf' . $f['id'], 'name' => $f['name'], 'type' => isset($mimes[$ext]) ? $mimes[$ext] : 'application/octet-stream', 'size' => (int) $f['size_kb'] * 1024);
        if ($f['claim_id']) {
            $cfiles[$f['claim_id']][] = $x;
        } elseif (in_array($f['kind'], array('before', 'after', 'video'), true)) {
            $proofs[$f['order_id']][$f['kind']][] = $x;
        } elseif ($f['request_id']) {
            $rfiles[$f['request_id']][] = $x;
        } elseif ($f['money_id']) {
            $mf[$f['money_id']][] = $x;
        } elseif ($f['progress_id']) {
            $pfiles[$f['progress_id']][] = $x;
        } else {
            $cad[$f['order_id']][] = $x;
        }
    }
    $exp = array();
    $recv = array();
    $pays = array();
    foreach (rows('SELECT * FROM fx_money ORDER BY id') as $m) {
        if ($m['kind'] === 'expense') {
            $exp[$m['order_id']][] = array('id' => 'm' . $m['id'], 'date' => $m['mdate'], 'cat' => isset($heads[$m['head']]) ? $heads[$m['head']] : 'other', 'amt' => (float) $m['amount'], 'to' => $m['paid_to'], 'note' => $m['note'], 'at' => $ms($m['created_at']), 'by' => $m['by_name'], 'files' => isset($mf[$m['id']]) ? $mf[$m['id']] : array());
        } elseif ($m['kind'] === 'receipt') {
            $recv[$m['order_id']] = (isset($recv[$m['order_id']]) ? $recv[$m['order_id']] : 0) + (float) $m['amount'];
        } elseif ($m['kind'] === 'partner') {
            $pays[(int) $m['sub_job_id']][] = array('id' => 'm' . $m['id'], 'date' => $m['mdate'], 'amt' => (float) $m['amount'], 'kind' => $m['pay_kind'] !== '' ? $m['pay_kind'] : 'Part payment', 'mode' => $m['pay_mode'], 'ref' => $m['pay_ref'], 'note' => $m['note'], 'at' => $ms($m['created_at']));
        }
    }
    $claims = array();
    foreach (rows('SELECT * FROM fx_claims ORDER BY id') as $c) {
        $claims[$c['sub_job_id']][] = array('id' => 'c' . $c['id'], 'at' => $ms($c['created_at']), 't' => $c['note'], 'amt' => (float) $c['amount'], 'st' => $c['status'] === 'Approved' ? 'approved' : ($c['status'] === 'Claimed' ? 'claimed' : 'rejected'), 'why' => $c['answer'], 'by' => $c['decided_by'], 'files' => isset($cfiles[$c['id']]) ? $cfiles[$c['id']] : array());
    }
    $scMap = array('offered' => 'offered', 'accepted' => 'accepted', 'complete' => 'done', 'declined' => 'declined', 'closed' => 'closed');
    $bas = array('lump' => 'lump', 'sqft' => 'sqft', 'crewday' => 'day', 'unit' => 'unit');
    $sc = array();
    foreach (rows("SELECT j.*, s.login_id FROM fx_sub_jobs j JOIN fx_subs s ON s.id = j.sub_id WHERE j.status <> 'withdrawn' ORDER BY j.id") as $j) {
        $sc[$j['order_id']] = array('sub' => $j['login_id'], 'scope' => $j['scope'], 'basis' => isset($bas[$j['basis']]) ? $bas[$j['basis']] : 'lump', 'rate' => (float) $j['rate'], 'qty' => (float) $j['qty'], 'amt' => (float) $j['amount'], 'phpId' => (int) $j['id'], 'closedAt' => $ms($j['closed_at']), 'why' => $j['status'] === 'declined' ? $j['note'] : '', 'by' => (string) $j['finish_by'], 'note' => $j['note'],
            'st' => isset($scMap[$j['status']]) ? $scMap[$j['status']] : 'offered', 'at' => $ms($j['created_at']), 'accAt' => $ms($j['decided_at']), 'doneAt' => $ms($j['done_at']), 'claims' => isset($claims[$j['id']]) ? $claims[$j['id']] : array(), 'pays' => isset($pays[(int) $j['id']]) ? $pays[(int) $j['id']] : array());
    }
    $qok = pairs("SELECT order_id, 1 FROM fx_quotes WHERE status = 'accepted'");
    $tn = pairs('SELECT id, name FROM fx_teams');
    $num = function ($v) {
        return (float) $v > 0 ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '';
    };
    $qdays = array();
    foreach (rows('SELECT quote_id, pdate, crew, work FROM fx_quote_days ORDER BY quote_id, day_no') as $d) {
        $qdays[$d['quote_id']][] = array('date' => (string) $d['pdate'], 'crew' => $d['crew'] ? (string) (int) $d['crew'] : '', 'work' => $d['work']);
    }
    $quotes = array();
    foreach (rows('SELECT * FROM fx_quotes ORDER BY order_id, version') as $qr) {
        $quotes[$qr['order_id']][] = $qr;
    }
    $planOf = function ($q, $sqft) use ($qdays) {
        return fx_plan_view($q, $sqft, isset($qdays[$q['id']]) ? $qdays[$q['id']] : null);
    };
    $daily = array();
    foreach (rows('SELECT * FROM fx_progress ORDER BY pdate DESC, id DESC') as $pr) {
        if (isset($daily[$pr['order_id']][$pr['pdate']])) {
            // an earlier update of the same day: its photos stay with the day
            $daily[$pr['order_id']][$pr['pdate']]['photos'] = array_merge($daily[$pr['order_id']][$pr['pdate']]['photos'], isset($pfiles[$pr['id']]) ? $pfiles[$pr['id']] : array());
            continue;
        }
        $daily[$pr['order_id']][$pr['pdate']] = array('id' => 'p' . $pr['id'], 'date' => $pr['pdate'], 'day' => (int) $pr['day_no'], 'done' => $pr['done'], 'pct' => (int) $pr['pct'], 'crew' => (int) $pr['crew'], 'issue' => $pr['issues'], 'next' => $pr['tomorrow'],
            'photos' => isset($pfiles[$pr['id']]) ? $pfiles[$pr['id']] : array(), 'by' => $pr['by_name'], 'at' => $ms($pr['created_at']));
    }
    $works = array();
    foreach (rows('SELECT * FROM fx_works ORDER BY id') as $w) {
        $works[$w['order_id']][] = array('room' => $w['room'], 'work' => $w['work'], 'type' => $w['wtype'], 'w' => (int) $w['w'], 'h' => (int) $w['h'], 'd' => (int) $w['d'], 'qty' => max(1, (int) $w['qty']), 'sqft' => (float) $w['sqft'], 'f2' => array(), 'f3' => array());
    }
    $flow = fx_flow();
    $src = array('office' => 'admin', 'portal' => 'portal', 'site' => 'web', 'request' => 'request');
    foreach (rows("SELECT id FROM fx_orders WHERE approve_code = ''") as $__o) {
        q('UPDATE fx_orders SET approve_code = ? WHERE id = ?', array((string) random_int(1000, 9999), $__o['id']));
    }
    $jobs = array();
    foreach (rows('SELECT o.*, c.company AS client_company FROM fx_orders o LEFT JOIN jw_clients c ON c.id = o.client_id ORDER BY o.id DESC LIMIT 5000') as $o) {
        $total = round($o['amount'] * (1 + $gst / 100));
        $got = isset($recv[$o['id']]) ? $recv[$o['id']] : 0;
        $j = array('no' => $o['wo_no'], 'phpId' => (int) $o['id'], 'at' => $ms($o['created_at']), 'src' => isset($src[$o['source']]) ? $src[$o['source']] : 'admin', 'acc' => $o['client_id'] ? 'PHP-' . (int) $o['client_id'] : '',
            'firm' => $o['company'] !== '' ? $o['company'] : (string) $o['client_company'], 'name' => $o['customer'], 'phone' => $o['phone'], 'site' => $o['site_name'] !== '' ? $o['site_name'] : ($o['title'] !== '' ? $o['title'] : $o['address']), 'addr' => $o['address'],
            'pin' => $o['pincode'], 'floor' => trim($o['floor_no'] . ' ' . $o['access_note']), 'svc' => array($o['service']), 'st' => isset($flow[$o['status']]) ? $o['status'] : 'new', 'quote' => (float) $o['amount'],
            'team' => fx_team_code($o['team_id']), 'teamName' => isset($tn[$o['team_id']]) ? $tn[$o['team_id']] : '', 'tech' => fx_tech_code($o['tech_id']), 'sup' => fx_tech_code($o['sup_id']), 'qc' => fx_tech_code($o['qc_id']),
            'date' => (string) $o['pref_date'], 'slot' => $o['pref_slot'], 'order' => $o['order_ref'], 'notes' => $o['notes'] !== '' ? $o['notes'] : $o['title'], 'otp' => $o['approve_code'], 'sched' => array('date' => '', 'slot' => ''),
            'client' => array('name' => $o['customer'], 'firm' => $o['company'], 'phone' => $o['phone'], 'email' => $o['email'], 'contact' => $o['site_contact'], 'cphone' => $o['site_phone']), 'loc' => array('city' => $o['city'], 'map' => $o['map_link'], 'floorNo' => $o['floor_no']),
            'fac' => array('accom' => $o['fac_stay'] ? 'Yes' : 'No', 'food' => $o['fac_food'] ? 'Yes' : 'No', 'bath' => $o['fac_bath'] ? 'Yes' : 'No', 'note' => $o['fac_note']), 'shut' => $o['sd_on'] ? array('date' => (string) $o['sd_date'], 'from' => $o['sd_from'], 'to' => $o['sd_to'], 'note' => trim($o['sd_note'] . ($o['sd_from'] === '' && $o['sd_hours'] !== '' ? ' (' . $o['sd_hours'] . ')' : ''))) : null, 'hist' => isset($logs[$o['id']]) ? $logs[$o['id']] : array(), 'exp' => isset($exp[$o['id']]) ? $exp[$o['id']] : array(),
            'qOk' => false, 'phpRecv' => $got, 'proof' => array('before' => array(), 'after' => array(), 'video' => array()), 'check' => (object) array(), 'track' => array());
        if ($o['visit_date']) {
            $j['sched'] = array('date' => $o['visit_date'], 'slot' => $o['slot']);
        }
        if ($o['svc_list'] !== '') {
            $j['svc'] = array_values(array_filter(array_map('trim', explode(',', $o['svc_list']))));
        }
        if (isset($works[$o['id']])) {
            $j['work'] = $works[$o['id']];
            $j['sqft'] = (float) $o['sqft'];
        }
        if (isset($quotes[$o['id']])) {
            $L = $quotes[$o['id']];
            $last = $L[count($L) - 1];
            $meta = $last;
            if ($last['status'] === 'draft') {
                for ($i = count($L) - 2; $i >= 0; $i--) {
                    if (in_array($L[$i]['status'], array('sent', 'accepted', 'changes'), true)) {
                        $meta = $L[$i];
                        break;
                    }
                }
            }
            $P = $planOf($last, $o['sqft']);
            if ($meta !== $last) {
                $j['planDraft'] = $P;
            }
            $ch = array();
            foreach (array('clean' => 'clean', 'sheet' => 'floor', 'deep' => 'deep') as $k => $ek) {
                if ($meta['pick_' . $k]) {
                    $ch[] = $ek;
                }
            }
            // the charge counts as accepted only while the latest quotation sent is the accepted one
            if ($meta['status'] === 'accepted') {
                $j['qOk'] = $ms($meta['decided_at']) ?: $ms($meta['sent_at']);
            }
            $j['plan'] = $P + array('st' => in_array($meta['status'], array('sent', 'accepted', 'changes'), true) ? $meta['status'] : 'draft', 'v' => $meta['status'] === 'draft' ? 0 : (int) $meta['version'], 'sentAt' => $ms($meta['sent_at']), 'accAt' => $ms($meta['decided_at']), 'by' => $meta['by_name'], 'chosen' => $ch, 'chg' => $meta['status'] === 'changes' ? $meta['client_note'] : '', 'phpQ' => (int) $last['id']);
        }
        if (isset($daily[$o['id']])) {
            $j['daily'] = array_values($daily[$o['id']]);
        }
        if (isset($cad[$o['id']])) {
            $j['cad'] = $cad[$o['id']];
        }
        if ($o['charge_ok_at'] && !$j['qOk']) {
            $j['qOk'] = $ms($o['charge_ok_at']);
        }
        $j['cSeen'] = $ms($o['client_seen_at']);
        foreach (array('before', 'after', 'video') as $k) {
            if (isset($proofs[$o['id']][$k])) {
                $j['proof'][$k] = $proofs[$o['id']][$k];
            }
        }
        $ck = array();
        foreach (array_filter(explode('|', (string) $o['checks']), 'strlen') as $ci) {
            if (isset($chkList[(int) $ci])) {
                $ck[$chkList[(int) $ci]] = true;
            }
        }
        $j['check'] = (object) $ck;
        $j['track'] = isset($tracks[$o['id']]) ? $tracks[$o['id']] : array();
        if ($o['work_start_at']) {
            $j['wStart'] = $ms($o['work_start_at']);
        }
        if ($o['work_end_at']) {
            $j['wEnd'] = $ms($o['work_end_at']);
        }
        if ($o['qc_ok'] !== null) {
            $j['qcRes'] = array('at' => $ms($o['qc_at']), 'by' => fx_tech_code($o['qc_by']), 'ok' => (bool) $o['qc_ok'], 'notes' => $o['qc_notes']);
        }
        if ($o['rq_date']) {
            $j['rq'] = array('date' => $o['rq_date'], 'slot' => $o['rq_slot'], 'why' => $o['rq_why']);
        }
        if ($o['pay_state'] !== '') {
            $j['pay'] = array('st' => $o['pay_state'], 'mode' => $o['pay_mode'], 'ref' => $o['pay_ref'], 'utr' => $o['pay_state'] === 'claimed' ? $o['pay_ref'] : '', 'at' => $ms($o['pay_at']));
        }
        if (isset($sc[$o['id']])) {
            $j['sc'] = $sc[$o['id']];
        }
        if ($o['pay_state'] === '' && $o['amount'] > 0 && $got >= $total) {
            $j['pay'] = array('st' => 'paid', 'mode' => '', 'at' => 0);
        }
        if ($o['status'] === 'completed' && $o['completed_at']) {
            $j['done'] = $ms($o['completed_at']);
            $mo = (int) $o['warranty_months'];
            if ($mo > 0) {
                $j['war'] = array('from' => $j['done'], 'to' => strtotime($o['completed_at'] . ' +' . $mo . ' months') * 1000, 'months' => $mo);
            }
            $j['appr'] = array('at' => $j['done'], 'by' => $o['approved_by'] !== '' ? $o['approved_by'] : 'admin', 'rating' => (int) $o['rating'], 'fb' => $o['feedback']);
        }
        if ($o['status'] === 'cancelled') {
            $j['cancel'] = array('by' => 'Boxkart', 'why' => $o['cancel_reason'], 'at' => $j['at']);
        }
        $jobs[] = $j;
    }
    $techs = array();
    foreach (rows('SELECT * FROM fx_people ORDER BY id') as $p) {
        $techs[] = array('id' => fx_tech_code($p['id']), 'phpId' => (int) $p['id'], 'name' => $p['name'], 'phone' => $p['phone'], 'role' => in_array($p['role'], array('tech', 'sup', 'qc'), true) ? $p['role'] : 'tech', 'skills' => fx_skills_to_keys($p['skills']),
            'team' => fx_team_code($p['team_id']), 'pin' => '', 'on' => (bool) $p['is_active'], 'at' => $ms($p['created_at']), 'city' => $p['city']);
    }
    $teams = array();
    foreach (rows('SELECT * FROM fx_teams ORDER BY id') as $t) {
        $teams[] = array('id' => fx_team_code($t['id']), 'phpId' => (int) $t['id'], 'name' => $t['name'], 'branch' => $t['branch'], 'lead' => fx_tech_code($t['lead_id']));
    }
    $wono = pairs('SELECT id, wo_no FROM fx_orders');
    $reqs = array();
    foreach (rows('SELECT r.*, o.wo_no FROM fx_requests r LEFT JOIN fx_orders o ON o.id = r.fx_order_id ORDER BY r.id DESC LIMIT 2000') as $r) {
        $reqs[] = array('no' => $r['req_no'], 'phpId' => (int) $r['id'], 'at' => $ms($r['created_at']), 'acc' => $r['client_id'] ? 'PHP-' . (int) $r['client_id'] : '', 'firm' => $r['customer'] . ($r['phone'] !== '' ? ' · ' . $r['phone'] : ''),
            'job' => $r['job_id'] && isset($wono[$r['job_id']]) ? $wono[$r['job_id']] : ($r['source'] === 'site' ? 'Website' : ($r['source'] === 'portal' ? 'Portal' : 'By phone')), 'phpJob' => (int) $r['job_id'],
            'type' => $r['rtype'] !== '' ? $r['rtype'] : $r['service'], 'txt' => $r['note'] . ($r['address'] !== '' ? ' · ' . $r['address'] : '') . ($r['status'] === 'Closed' && $r['answer'] !== '' ? ' · Answer: ' . $r['answer'] : ''), 'ph' => isset($rfiles[$r['id']]) ? $rfiles[$r['id']] : array(),
            'st' => $r['status'] === 'New' ? 'open' : ($r['status'] === 'Converted' ? 'job' : 'resolved'), 'newJob' => (string) $r['wo_no'], 'war' => (bool) $r['under_warranty']);
    }
    $parts = array();
    foreach (rows('SELECT * FROM fx_partners ORDER BY id DESC LIMIT 2000') as $p) {
        $st = strtolower($p['status']);
        $parts[] = array('no' => 'FXR-' . str_pad((string) $p['id'], 3, '0', STR_PAD_LEFT), 'phpId' => (int) $p['id'], 'at' => $ms($p['created_at']), 'name' => $p['contact'] !== '' ? $p['contact'] : $p['firm'], 'phone' => $p['phone'], 'city' => $p['city'],
            'role' => in_array($p['prole'], array('tech', 'team', 'sup', 'qc'), true) ? $p['prole'] : 'team', 'skills' => fx_skills_to_keys($p['services']), 'exp' => (int) $p['exp_years'], 'size' => max(1, (int) $p['team_size']),
            'about' => trim(($p['firm'] !== '' && $p['firm'] !== $p['contact'] ? $p['firm'] . '. ' : '') . $p['about'] . ($p['services'] !== '' ? ' Installs: ' . $p['services'] : '')), 'docs' => array(),
            'st' => $st === 'approved' ? 'approved' : ($st === 'rejected' ? 'rejected' : 'pending'), 'tech' => $p['person_id'] ? fx_tech_code($p['person_id']) : '');
    }
    $used = pairs('SELECT contract_id, COUNT(*) FROM fx_orders WHERE contract_id IS NOT NULL GROUP BY contract_id');
    $amc = array();
    foreach (rows('SELECT c.*, p.name AS plan FROM fx_contracts c LEFT JOIN fx_plans p ON p.id = c.plan_id ORDER BY c.id DESC LIMIT 2000') as $c) {
        $months = $c['start_date'] && $c['end_date'] ? max(1, (int) round((strtotime($c['end_date']) - strtotime($c['start_date'])) / 2629800)) : 12;
        $amc[] = array('no' => ($c['kind'] === 'Warranty' ? 'WAR-' : 'AMC-') . str_pad((string) $c['id'], 3, '0', STR_PAD_LEFT), 'phpId' => (int) $c['id'], 'at' => $ms($c['created_at']), 'acc' => $c['client_id'] ? 'PHP-' . (int) $c['client_id'] : '',
            'firm' => $c['customer'] . ($c['phone'] !== '' ? ' · ' . $c['phone'] : ''), 'site' => $c['address'] . ($c['covers'] !== '' ? ' · ' . $c['covers'] : ''), 'plan' => $c['plan'] !== null ? $c['plan'] : ($c['kind'] === 'Warranty' ? 'Warranty cover' : 'AMC'),
            'planId' => $c['plan_id'] ? 'p' . (int) $c['plan_id'] : '', 'visits' => max((int) $c['visits'], isset($used[$c['id']]) ? (int) $used[$c['id']] : 0, 1), 'months' => $months, 'price' => (float) $c['price'],
            'st' => $c['status'] === 'requested' ? 'requested' : ($c['end_date'] && $c['end_date'] < today() ? 'ended' : 'active'), 'from' => $ms($c['start_date']), 'to' => $ms($c['end_date']), 'used' => isset($used[$c['id']]) ? (int) $used[$c['id']] : 0);
    }
    $plans = array();
    foreach (rows('SELECT * FROM fx_plans WHERE is_active = 1 ORDER BY id') as $p) {
        $plans[] = array('id' => 'p' . $p['id'], 'name' => $p['name'], 'visits' => (int) $p['visits'], 'months' => (int) $p['months'], 'price' => (float) $p['price'], 'note' => $p['included']);
    }
    $subs = array();
    foreach (rows('SELECT * FROM fx_subs ORDER BY id DESC') as $s) {
        $subs[] = array('id' => $s['login_id'], 'phpId' => (int) $s['id'], 'firm' => $s['firm'], 'name' => $s['contact'], 'phone' => $s['phone'], 'email' => $s['email'], 'city' => $s['city'], 'gstin' => $s['gstin'], 'pan' => $s['pan'],
            'skills' => fx_skills_to_keys($s['skills']), 'crew' => (int) $s['crew'], 'bank' => array('name' => $s['bank_name'], 'acc' => $s['bank_acc'] !== '' ? $s['bank_acc'] : $s['bank'], 'ifsc' => $s['bank_ifsc'], 'upi' => $s['upi']),
            'pin' => '', 'st' => $s['is_active'] ? 'active' : 'paused', 'at' => $ms($s['created_at']), 'note' => $s['note']);
    }
    foreach ($amc as $i => $c) {
        if ($c['st'] === 'requested') {
            // asked for by the client; the period starts when the office activates it
            $amc[$i]['from'] = null;
            $amc[$i]['to'] = null;
        }
    }
    // site labour from attendance, for the project's profit or loss (office screens only): each entry with the rate it is costed at
    $att = array();
    $attRate = array();
    if (lab_ready()) {
        foreach (rows("SELECT * FROM site_att WHERE job_kind = 'fx' ORDER BY in_at DESC LIMIT 5000") as $a) {
            $att[] = array('id' => 'php' . $a['id'], 'who' => fx_tech_code($a['who_id']), 'kind' => 'fx', 'job' => $a['job_no'], 'acct' => '', 'in' => $ms($a['in_at']), 'out' => $a['out_at'] ? $ms($a['out_at']) : null, 'inLoc' => null, 'outLoc' => null,
                'rate' => (float) $a['rate'] > 0 ? (float) $a['rate'] : '');
        }
        foreach (rows("SELECT who_id, rate FROM site_rates WHERE who_kind = 'fx' AND rate > 0") as $r) {
            $attRate[fx_tech_code($r['who_id'])] = (float) $r['rate'];
        }
    }
    return array('jobs' => $jobs, 'techs' => $techs, 'teams' => $teams, 'reqs' => $reqs, 'parts' => $parts, 'amc' => $amc, 'plans' => $plans, 'subs' => $subs, 'att' => $att, 'attRate' => (object) $attRate,
        'set' => array('warranty' => (int) setting('fx_warranty_months', 12), 'slots' => (string) setting('fx_slots', ''), 'branches' => (string) setting('fx_branches', 'Coimbatore'), 'rates' => (object) array(), 'gst' => $gst));
}

/** One stored schedule and quotation in the shape the HTML screen uses. $dayRows: its day plan when it has one, as array of date, crew, work. */
function fx_plan_view($q, $sqft, $dayRows = null)
{
    $num = function ($v) {
        return (float) $v > 0 ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '';
    };
    if ($dayRows !== null) {
        $days = $dayRows;
    } else {
        // made on the earlier page: one crew for every day and the plan as lines of text
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $q['plan']))));
        $days = array();
        foreach (fx_quote_days($q) as $i => $dt) {
            $days[] = array('date' => $dt, 'crew' => (string) (int) $q['crew'], 'work' => isset($lines[$i]) ? mb_substr($lines[$i], 0, 160) : (count($lines) === 1 ? mb_substr($lines[0], 0, 160) : ''));
        }
    }
    $trav = $q['travel_km'] > 0 || $q['stay_nights'] > 0 || $q['da_days'] > 0;
    return array('start' => (string) $q['start_date'], 'ndays' => (string) count($days), 'skipSun' => (bool) $q['skip_sunday'], 'days' => $days,
        'inst' => array('mode' => $q['basis'] === 'sqft' ? 'sqft' : 'lump', 'rate' => $num($q['rate']), 'sqft' => $num($q['inst_sqft'] > 0 ? $q['inst_sqft'] : $sqft), 'amt' => $q['basis'] === 'sqft' ? '' : $num($q['install'])),
        'opts' => array('clean' => array('on' => $q['opt_clean'] > 0, 'amt' => $num($q['opt_clean']), 'note' => $q['note_clean']), 'floor' => array('on' => $q['opt_sheet'] > 0, 'amt' => $num($q['opt_sheet']), 'note' => $q['note_sheet']), 'deep' => array('on' => $q['opt_deep'] > 0, 'amt' => $num($q['opt_deep']), 'note' => $q['note_deep'])),
        'travel' => array('on' => $trav, 'place' => $q['travel_place'], 'km' => $num($q['travel_km']), 'kmRate' => $num($q['km_rate']), 'nights' => $num($q['stay_nights']), 'nightRate' => $num($q['stay_rate']), 'daDays' => $num($q['da_days']), 'daCrew' => $num($q['da_crew'] > 0 ? $q['da_crew'] : ($trav ? $q['crew'] : 0)), 'daRate' => $num($q['da_rate'])),
        'valid' => (string) $q['valid_until'], 'notes' => $q['terms']);
}

/** The content of a plan, made comparable: numbers as numbers, blanks as blanks, nothing about its status. */
function fx_plan_canon($P)
{
    $n = function ($v) {
        $f = (float) preg_replace('/[^0-9.]/', '', is_scalar($v) ? (string) $v : '');
        return $f > 0 ? (string) round($f, 2) : '';
    };
    $out = array('start' => isset($P['start']) ? (string) $P['start'] : '', 'skip' => !empty($P['skipSun']), 'days' => array(), 'valid' => isset($P['valid']) ? (string) $P['valid'] : '', 'notes' => trim(isset($P['notes']) ? (string) $P['notes'] : ''));
    foreach (isset($P['days']) && is_array($P['days']) ? $P['days'] : array() as $d) {
        if (!empty($d['date'])) {
            $out['days'][] = array((string) $d['date'], $n(isset($d['crew']) ? $d['crew'] : ''), trim(isset($d['work']) ? (string) $d['work'] : ''));
        }
    }
    $I = isset($P['inst']) && is_array($P['inst']) ? $P['inst'] : array();
    $lump = isset($I['mode']) && $I['mode'] === 'lump';
    $out['inst'] = $lump ? array('lump', $n(isset($I['amt']) ? $I['amt'] : '')) : array('sqft', $n(isset($I['rate']) ? $I['rate'] : ''), $n(isset($I['sqft']) ? $I['sqft'] : ''));
    foreach (array('clean', 'floor', 'deep') as $k) {
        $o = isset($P['opts'][$k]) && is_array($P['opts'][$k]) ? $P['opts'][$k] : array();
        $amt = !empty($o['on']) ? $n(isset($o['amt']) ? $o['amt'] : '') : '';
        $out['opts'][$k] = array($amt, $amt !== '' ? trim(isset($o['note']) ? (string) $o['note'] : '') : '');
    }
    $T = isset($P['travel']) && is_array($P['travel']) && !empty($P['travel']['on']) ? $P['travel'] : array();
    $out['travel'] = array();
    foreach (array('km', 'kmRate', 'nights', 'nightRate', 'daDays', 'daCrew', 'daRate') as $k) {
        $out['travel'][] = $n(isset($T[$k]) ? $T[$k] : '');
    }
    if (implode('', $out['travel']) === '' || ($out['travel'][0] === '' && $out['travel'][2] === '' && $out['travel'][4] === '')) {
        $out['travel'] = array();
    }
    return json_encode($out);
}

/** Keep one Fixio file whose content arrives as a data URL from the HTML screen. Returns array(id, '') or array(0, reason). */
function fx_file_keep_data($orderId, $progressId, $moneyId, $name, $dataUrl, $by, $allowed = array('jpg', 'jpeg', 'png', 'webp', 'pdf'))
{
    $name = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename((string) $name)), 0, 200);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!preg_match('#^data:([^;,]*);base64,(.+)$#s', (string) $dataUrl, $m) || ($bytes = base64_decode($m[2], true)) === false) {
        return array(0, $name . ' did not arrive whole.');
    }
    if (!in_array($ext, $allowed, true)) {
        // a photo shrunk by the browser is a JPEG whatever its first name was
        $ext = $m[1] === 'image/jpeg' ? 'jpg' : ($m[1] === 'image/png' ? 'png' : '');
        if ($ext === '') {
            return array(0, $name . ': this kind of file is not accepted here.');
        }
    }
    if (strlen($bytes) < 1 || strlen($bytes) > UPLOAD_MAX_MB * 1048576) {
        return array(0, $name . ' is too large.');
    }
    if (in_array($ext, array('mp4', 'mov', 'webm'), true)) {
        // a video: an MP4 / MOV file names its type in bytes 4 to 8, a WebM file starts with the EBML mark
        if ($ext === 'webm' ? strncmp($bytes, "\x1A\x45\xDF\xA3", 4) !== 0 : substr($bytes, 4, 4) !== 'ftyp') {
            return array(0, $name . ' is not a video.');
        }
    } elseif ($ext === 'pdf' ? strncmp($bytes, '%PDF', 4) !== 0 : @getimagesizefromstring($bytes) === false) {
        return array(0, $name . ' is not a ' . ($ext === 'pdf' ? 'PDF' : 'picture') . '.');
    }
    $dir = dirname(__DIR__) . '/uploads/fixio';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (@file_put_contents($dir . '/' . $stored, $bytes) === false) {
        return array(0, $name . ' could not be stored on the server.');
    }
    return array(insert('fx_files', array('order_id' => $orderId, 'progress_id' => $progressId, 'money_id' => $moneyId, 'name' => $name, 'stored' => $stored, 'size_kb' => (int) ceil(strlen($bytes) / 1024), 'by_name' => mb_substr($by, 0, 100))), '');
}

/** Fixio for one client, for the HTML's client pages: only that client's jobs, requests and AMC, and nothing about Boxkart's own cost. */
function fixio_client_data($clientId)
{
    $all = fixio_engine_data();
    $me = 'PHP-' . (int) $clientId;
    $jobs = array();
    $people = array();
    foreach ($all['jobs'] as $j) {
        if ($j['acc'] !== $me) {
            continue;
        }
        unset($j['sc'], $j['exp'], $j['phpRecv'], $j['otpOffice']);
        $h = array();
        foreach ($j['hist'] as $x) {
            if (empty($x['int'])) {
                unset($x['int']);
                $x['who'] = $x['who'] === 'customer' ? 'customer' : 'Fixio';
                $h[] = $x;
            }
        }
        $j['hist'] = $h;
        foreach (isset($j['daily']) ? $j['daily'] : array() as $i => $d) {
            // who posted a day's update is shown as Boxkart or the team, never a partner firm's name
            $j['daily'][$i]['by'] = 'the Fixio team';
        }
        foreach (array('tech', 'sup', 'qc') as $k) {
            if ($j[$k] !== '') {
                $people[$j[$k]] = 1;
            }
        }
        $jobs[] = $j;
    }
    $techs = array();
    foreach ($all['techs'] as $t) {
        if (isset($people[$t['id']])) {
            $techs[] = array('id' => $t['id'], 'name' => $t['name'], 'phone' => $t['phone'], 'role' => $t['role'], 'skills' => array(), 'team' => '', 'on' => true);
        }
    }
    $mine = function ($L) use ($me) {
        return array_values(array_filter($L, function ($x) use ($me) {
            return $x['acc'] === $me;
        }));
    };
    return array('jobs' => $jobs, 'techs' => $techs, 'reqs' => $mine($all['reqs']), 'amc' => $mine($all['amc']), 'plans' => $all['plans'], 'set' => $all['set']);
}

/* ---------- the Fixio technician app ---------- */

/** The signed-in technician, supervisor or quality inspector, or null. Signed out after 12 hours without use, or when the office turns the person off. */
function fxt_me()
{
    if (empty($_SESSION['fxt'])) {
        return null;
    }
    if (empty($_SESSION['fxtseen']) || $_SESSION['fxtseen'] < time() - 43200) {
        unset($_SESSION['fxt'], $_SESSION['fxtseen']);
        return null;
    }
    $p = row('SELECT * FROM fx_people WHERE id = ? AND is_active = 1', array((int) $_SESSION['fxt']));
    if (!$p || $p['pin_hash'] === '') {
        unset($_SESSION['fxt'], $_SESSION['fxtseen']);
        return null;
    }
    $_SESSION['fxtseen'] = time();
    return $p;
}

/** Sign in with the technician ID (FXT-001) and the PIN. Returns array(ok, message). */
function fxt_attempt($code, $pin)
{
    $bad = 'That ID and PIN do not match an active Fixio account.';
    $id = preg_match('/^FXT-?0*(\d{1,9})$/', mb_strtoupper(trim((string) $code)), $m) ? (int) $m[1] : 0;
    $p = $id ? row('SELECT * FROM fx_people WHERE id = ?', array($id)) : null;
    if (!$p || !$p['is_active'] || $p['pin_hash'] === '') {
        password_verify((string) $pin, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return array(false, $bad);
    }
    if ($p['locked_until'] && strtotime($p['locked_until']) > time()) {
        return array(false, 'Too many wrong PINs. Try again in ' . (int) ceil((strtotime($p['locked_until']) - time()) / 60) . ' minutes.');
    }
    if (!password_verify((string) $pin, $p['pin_hash'])) {
        $f = (int) $p['failed_logins'] + 1;
        if ($f >= LOGIN_MAX_FAILS) {
            q('UPDATE fx_people SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE) WHERE id = ?', array($p['id']));
            return array(false, 'Too many wrong PINs. This login is locked for ' . LOGIN_LOCK_MINUTES . ' minutes.');
        }
        q('UPDATE fx_people SET failed_logins = ? WHERE id = ?', array($f, $p['id']));
        return array(false, $bad);
    }
    q('UPDATE fx_people SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', array($p['id']));
    session_regenerate_id(true);
    $_SESSION['fxt'] = (int) $p['id'];
    $_SESSION['fxtseen'] = time();
    return array(true, '');
}

/** One work order this person is on (as technician, supervisor or inspector), or null. */
function fxt_job($person, $orderId)
{
    return row("SELECT * FROM fx_orders WHERE id = ? AND status <> 'cancelled' AND (tech_id = ? OR sup_id = ? OR qc_id = ?)", array((int) $orderId, $person['id'], $person['id'], $person['id']));
}

/** Fixio for one technician: only the jobs they are on. No charge, payment, cost, sub-contract or the customer's completion code. */
function fixio_tech_data($personId)
{
    $all = fixio_engine_data();
    $me = fx_tech_code($personId);
    $jobs = array();
    foreach ($all['jobs'] as $j) {
        if ($j['st'] === 'cancelled' || !in_array($me, array($j['tech'], $j['sup'], $j['qc']), true)) {
            continue;
        }
        unset($j['sc'], $j['exp'], $j['phpRecv'], $j['otpOffice'], $j['otp'], $j['pay'], $j['rq']);
        $j['quote'] = 0;
        $j['qOk'] = false;
        if (isset($j['plan']) && is_array($j['plan'])) {
            $p = $j['plan'];
            $j['plan'] = array('v' => isset($p['v']) ? $p['v'] : 0, 'st' => isset($p['st']) ? $p['st'] : '', 'days' => isset($p['days']) ? $p['days'] : array(), 'chosen' => isset($p['chosen']) ? $p['chosen'] : array());
        }
        $h = array();
        foreach ($j['hist'] as $x) {
            if (empty($x['int']) && !preg_match('/₹|charge|quotation|payment|paid|UTR/i', $x['t'])) {
                unset($x['int']);
                $h[] = $x;
            }
        }
        $j['hist'] = $h;
        $jobs[] = $j;
    }
    $techs = array();
    $teams = array();
    foreach ($all['techs'] as $t) {
        if ($t['id'] === $me) {
            $techs[] = array('id' => $t['id'], 'name' => $t['name'], 'phone' => $t['phone'], 'role' => $t['role'], 'skills' => $t['skills'], 'team' => isset($t['team']) ? $t['team'] : '', 'on' => true);
            foreach ($all['teams'] as $tm) {
                if (isset($t['team']) && $tm['id'] === $t['team']) {
                    $teams[] = array('id' => $tm['id'], 'name' => $tm['name']);
                }
            }
        }
    }
    // site attendance: this person's entries and the others' hours on the same jobs; never a rate or a cost
    $att = array();
    $ids = array();
    foreach ($jobs as $j) {
        $ids[] = (int) $j['phpId'];
    }
    foreach (lab_engine_entries($ids) as $a) {
        if ($a['who'] === $me || ($a['kind'] === 'fx' && $a['out'])) {
            $att[] = $a;
        }
    }
    return array('me' => $me, 'jobs' => $jobs, 'techs' => $techs, 'teams' => $teams, 'set' => $all['set'], 'att' => $att);
}

/* ---------- the Fixio partner (sub-contractor) app ---------- */

/** Fixio for one sub-contractor firm: only the work offered or given to it. No client charge, payment or Boxkart expense; the site address and the client's contact only after the firm accepts. */
function fixio_sub_data($sub)
{
    $all = fixio_engine_data();
    $me = $sub['login_id'];
    $jobs = array();
    foreach ($all['jobs'] as $j) {
        if (!isset($j['sc']) || !is_array($j['sc']) || $j['sc']['sub'] !== $me || $j['sc']['st'] === 'declined' || $j['st'] === 'cancelled') {
            continue;
        }
        unset($j['exp'], $j['phpRecv'], $j['otpOffice'], $j['otp'], $j['pay'], $j['rq'], $j['appr']);
        $j['quote'] = 0;
        $j['qOk'] = false;
        $j['hist'] = array();
        $j['track'] = array();
        if (isset($j['plan']) && is_array($j['plan'])) {
            $p = $j['plan'];
            $j['plan'] = array('v' => isset($p['v']) ? $p['v'] : 0, 'st' => isset($p['st']) ? $p['st'] : '', 'days' => isset($p['days']) ? $p['days'] : array(), 'chosen' => isset($p['chosen']) ? $p['chosen'] : array());
        }
        if ($j['sc']['st'] === 'offered') {
            // before the firm accepts: the area and the pincode only
            $city = isset($j['loc']['city']) ? (string) $j['loc']['city'] : '';
            $parts = explode(',', (string) $j['site']);
            $j['loc'] = array('city' => $city !== '' ? $city : (count($parts) > 1 ? trim(end($parts)) : 'Area on acceptance'), 'map' => '', 'floorNo' => '');
            $j['site'] = '';
            $j['addr'] = '';
            $j['name'] = '';
            $j['firm'] = '';
            $j['phone'] = '';
            $j['notes'] = '';
            $j['client'] = array();
            $j['daily'] = array();
            $j['proof'] = array('before' => array(), 'after' => array(), 'video' => array());
            unset($j['work'], $j['plan'], $j['shut'], $j['fac']);
        }
        $jobs[] = $j;
    }
    $subs = array();
    foreach ($all['subs'] as $s) {
        if ($s['id'] === $me) {
            $subs[] = $s;
        }
    }
    return array('me' => $me, 'jobs' => $jobs, 'subs' => $subs, 'set' => $all['set']);
}

/** The HTML's work app for a Boxkart designer: their own record (as the HTML shows a designer in the work list) and the work the office gave to them. */
function staff_work_data($user)
{
    $all = partner_engine_data();
    $id = 'D-U' . (int) $user['id'];
    $asg = array();
    foreach ($all['asg'] as $a) {
        if ($a['fl'] === $id) {
            $a['phpSurvey'] = false;
            $a['unreadB'] = 0;
            $asg[] = $a;
        }
    }
    $me = array('ref' => 'TEAM-' . (int) $user['id'], 'id' => $id, 'phpId' => 0, 'st' => 'active', 'staff' => 'U' . (int) $user['id'], 'team' => true, 'at' => time() * 1000, 'upd' => time() * 1000, 'agree' => true,
        'name' => $user['name'] . ' · Boxkart designer', 'mobile' => '', 'wa' => '', 'email' => '', 'city' => '', 'role' => 'Boxkart designer', 'exp' => '', 'pwork' => '', 'avail' => '', 'skills' => '', 'port' => '', 'photo' => null, 'samples' => array(), 'docs' => array(),
        'desk' => array('chk' => (object) array()), 'deskMsg' => '', 'code' => '', 'apAt' => 0, 'hasPw' => true, 'actAt' => time() * 1000, 'log' => array(array('at' => time() * 1000, 'who' => 'Boxkart', 't' => 'Boxkart designer added to the work list', 'msg' => '')));
    return array('me' => $me, 'asg' => $asg);
}

