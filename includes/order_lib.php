<?php
/** Boxkart · orders: one order system for the five ways of ordering, from approval to delivery */
if (!defined('APP_NAME')) {
    exit;
}

function order_channels()
{
    return array('box' => 'Box Units', 'room' => 'Room Planner', 'cutlist' => 'Cutlist Pro', 'drawing' => 'Drawing Upload', 'm2d' => 'M2D Project');
}

/** stage => array(label, pill colour, what happens next) */
function order_stages()
{
    return array(
        'confirm'   => array('To approve', 'blue', 'Check the order and approve it.'),
        'pay'       => array('Payment due', 'amber', 'Accounts confirms the advance, then the order goes to the design check.'),
        'design'    => array('Design check', 'purple', 'Production design checks every detail and releases the order to production.'),
        'prod'      => array('In production', 'purple', 'The factory makes and packs the order.'),
        'signoff'   => array('Supervisor sign-off', 'purple', 'The factory supervisor confirms that production is complete.'),
        'dispatch'  => array('Ready to dispatch', 'amber', 'Collect the balance, then load the vehicle.'),
        'transit'   => array('Dispatched', 'blue', 'Mark delivered when the site receives it.'),
        'done'      => array('Delivered', 'green', 'Finished.'),
        'cancelled' => array('Cancelled', 'grey', 'Closed.'),
    );
}

function order_pill($stage)
{
    $s = order_stages();
    return isset($s[$stage]) ? pill($s[$stage][0], $s[$stage][1]) : pill($stage, 'grey');
}

/** Orders with client name and money received. $where starts with AND. */
function orders_list($where = '', $params = array())
{
    $list = rows("SELECT o.*, c.company, c.client_no, c.phone AS client_phone,
                         (SELECT COALESCE(SUM(CASE WHEN p.kind = 'refund' THEN -p.amount ELSE p.amount END), 0) FROM order_payments p WHERE p.order_id = o.id AND p.status = 'Confirmed') AS paid,
                         (SELECT COALESCE(SUM(p.amount), 0) FROM order_payments p WHERE p.order_id = o.id AND p.status = 'To check' AND p.kind = 'receipt') AS checking,
                         (SELECT COALESCE(SUM(l.qty), 0) FROM order_lines l WHERE l.order_id = o.id) AS pieces
                    FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE 1 = 1 $where ORDER BY o.id DESC", $params);
    foreach ($list as $i => $o) {
        $list[$i]['advance'] = round($o['total'] * $o['advance_pct'] / 100, 2);
        $list[$i]['balance'] = round($o['total'] - $o['paid'], 2);
        // what the office must collect now
        $due = 0;
        if ($o['stage'] === 'pay') {
            $due = max(0, $list[$i]['advance'] - $o['paid']);
        } elseif (in_array($o['stage'], array('dispatch', 'transit', 'done'), true)) {
            $due = max(0, $o['total'] - $o['paid']);
        }
        $list[$i]['due'] = round($due, 2);
    }
    return $list;
}

function order_get($id)
{
    $r = orders_list('AND o.id = ?', array((int) $id));
    return $r ? $r[0] : null;
}

function order_log($order_id, $note)
{
    global $USER;
    insert('order_logs', array('order_id' => $order_id, 'note' => mb_substr($note, 0, 400), 'by_name' => $USER ? $USER['name'] : ''));
}

/** A history line that is Boxkart's own working note (price checks, design queries, factory problems, job cards): the client does not see it. */
function order_log_internal($note)
{
    return (bool) preg_match('/^(Box studio prices checked|Design check query|Office answered the design query|Factory problem|Job card|Store slip|Package .* not found|Cutting planned)/i', (string) $note);
}

/** Totals of an order from its lines. */
function order_recalc($order_id)
{
    $sub = (float) val('SELECT COALESCE(SUM(amount), 0) FROM order_lines WHERE order_id = ?', array($order_id));
    $o = row('SELECT gst_pct, delivery_amount, gst_intra FROM orders WHERE id = ?', array($order_id));
    $g = (float) $o['gst_pct'];
    // delivery is taxed with the goods; inside Tamil Nadu the tax is half CGST and half SGST, outside it is IGST
    $taxable = $sub + (float) $o['delivery_amount'];
    if ($o['gst_intra']) {
        $c = round($taxable * $g / 200, 2);
        $split = array($c, $c, 0);
    } else {
        $split = array(0, 0, round($taxable * $g / 100, 2));
    }
    $gst = $split[0] + $split[1] + $split[2];
    q('UPDATE orders SET sub_total = ?, gst_amount = ?, cgst = ?, sgst = ?, igst = ?, total = ? WHERE id = ?', array($sub, $gst, $split[0], $split[1], $split[2], round($taxable + $gst), $order_id));
}

/** What a role may do to an order. */
function order_can($do)
{
    global $USER;
    $r = $USER ? $USER['role'] : '';
    if (in_array($r, array('super_admin', 'admin'), true)) {
        return true;
    }
    if ($do === 'office') {
        return false;
    }
    if ($r === 'accounts') {
        return $do === 'pay';
    }
    if ($r === 'pdesign') {
        return $do === 'design';
    }
    if ($r === 'prod') {
        return $do === 'ready' || ($do === 'signoff' && $USER['is_supervisor']);
    }
    if ($r === 'dispatch') {
        return in_array($do, array('dispatch', 'deliver'), true);
    }
    return false;
}

/** The orders a role sees. */
function order_scope()
{
    global $USER;
    if ($USER['role'] === 'prod') {
        return " AND o.stage IN ('prod', 'signoff', 'dispatch')";
    }
    if ($USER['role'] === 'pdesign') {
        return " AND o.stage IN ('design', 'prod', 'signoff')";
    }
    if ($USER['role'] === 'dispatch') {
        return " AND o.stage IN ('dispatch', 'transit', 'done')";
    }
    return '';
}

/** Send a stored order file to the browser as a download. $f is a row of order_files, or null. */
function order_file_send($f)
{
    $path = $f ? dirname(__DIR__) . '/uploads/orders/' . basename($f['stored']) : '';
    if (!$f || !preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,5}$/', $f['stored']) || !is_file($path)) {
        http_response_code(404);
        exit('File not found.');
    }
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $f['name']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

/** What production design ticks before an order is released to production. */
function design_checklist()
{
    return array('Sizes of every box checked against the order', 'Specification and materials confirmed', 'Construction and shutter opening set for every box', 'Hardware and accessories listed',
        'Client notes and drawings read', 'Cutlist prepared', 'Advance payment confirmed by accounts', 'Signed off by production design');
}


/* ---------- HTML v213: the client's material specification on an M2D or drawing request ---------- */
function spec_fields()
{
    return array('carcass' => 'Carcass board (material, thickness, brand)', 'shutter' => 'Shutter board (material, thickness, brand)', 'back' => 'Back sheet', 'inner' => 'Inside finish (type, shade, brand)', 'outer' => 'Outside finish (type, shade, brand)',
        'design' => 'Shutter design', 'edge' => 'Shutter edge band (type, thickness, shade)', 'hw_brand' => 'Hardware brand', 'hw_by' => 'Hardware supplied by', 'handle' => 'Handle type', 'light' => 'Profile light provision',
        'counter' => 'Counter top', 'accessories' => 'Kitchen accessories', 'theme' => 'Colour theme', 'brands' => 'Brand preferences', 'notes' => 'Notes');
}

/** Read the posted specification into the text stored on the order ('' when nothing was given). */
function spec_from_post()
{
    $tiers = box_tiers();
    if (post('spec_mode') === 'preset') {
        return isset($tiers[post('spec_tier')]) ? json_encode(array('mode' => 'preset', 'tier' => post('spec_tier'))) : '';
    }
    if (post('spec_mode') !== 'own') {
        return '';
    }
    $out = array('mode' => 'own');
    foreach (spec_fields() as $k => $label) {
        $v = mb_substr(post('spec_' . $k), 0, 160);
        if ($v !== '') {
            $out[$k] = $v;
        }
    }
    return count($out) > 1 ? json_encode($out) : '';
}

/** The stored specification as rows for kv(); empty array when there is none. */
function spec_rows($json)
{
    $s = $json ? json_decode($json, true) : null;
    if (!is_array($s)) {
        return array();
    }
    if (isset($s['mode']) && $s['mode'] === 'preset') {
        $t = box_tiers();
        $k = isset($s['tier']) ? $s['tier'] : '';
        return isset($t[$k]) ? array(array('Specification', '<b>Boxkart ' . e($t[$k]['name']) . '</b>'), array('Carcass', e($t[$k]['box_mat'])), array('Shutter', e($t[$k]['shutter_mat'])), array('Back', e($t[$k]['back_mat']))) : array();
    }
    $rows = array(array('Specification', '<b>The client\'s own</b>'));
    foreach (spec_fields() as $k => $label) {
        if (isset($s[$k]) && $s[$k] !== '') {
            $rows[] = array(preg_replace('/\s*\(.*\)$/', '', $label), e($s[$k]));
        }
    }
    return $rows;
}

/* ---------- the quotation steps of an order: review, estimation, revision or acceptance, quotation, approval ---------- */

function qf_states()
{
    return array(
        'review'   => array('With Boxkart for review', 'blue', 'Check the order, then send the estimation.'),
        'estimate' => array('Estimation sent', 'amber', 'The client accepts it or asks for a revision.'),
        'revise'   => array('Revision asked', 'red', 'Change the order as asked, then send the estimation again.'),
        'accepted' => array('Estimation accepted', 'green', 'Send the quotation.'),
        'quoted'   => array('Quotation sent', 'amber', 'The client approves it to confirm the order.'),
        'approved' => array('Quotation approved', 'green', 'The order is confirmed. The advance is due.'),
    );
}

/** The next estimation or quotation number, as in the HTML: BK-EST-yymmdd-nnn and BK-QT-yymmdd-nnn. */
function qf_no($kind)
{
    $col = $kind === 'QT' ? 'qt_no' : 'est_no';
    $pre = 'BK-' . $kind . '-' . date('ymd') . '-';
    $n = (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING($col, ?, 3) AS UNSIGNED)), 0) FROM orders WHERE $col LIKE ?", array(strlen($pre) + 1, $pre . '%'));
    return $pre . str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT);
}

/** The panel list a client sent from Cutlist Pro, for the office: array(the sent record or null, boards by id, table rows, number of panels). */
function order_cut_rows($o)
{
    $ej = $o['channel'] === 'cutlist' && !empty($o['engine_json']) ? json_decode($o['engine_json'], true) : null;
    if (!is_array($ej) || !isset($ej['cut']['parts']) || !is_array($ej['cut']['parts'])) {
        return array(null, array(), array(), 0);
    }
    $mats = array();
    foreach (isset($ej['cut']['mats']) && is_array($ej['cut']['mats']) ? $ej['cut']['mats'] : array() as $m) {
        $mats[isset($m['id']) ? $m['id'] : ''] = (isset($m['name']) ? $m['name'] : '') . ' · ' . (isset($m['L']) ? (int) $m['L'] : 0) . ' × ' . (isset($m['W']) ? (int) $m['W'] : 0) . ' × ' . (isset($m['t']) ? (int) $m['t'] : 0);
    }
    $rows = array();
    $np = 0;
    foreach ($ej['cut']['parts'] as $p) {
        if (!is_array($p)) {
            continue;
        }
        $q = max(1, isset($p['qty']) ? (int) $p['qty'] : 1);
        $np += $q;
        $eb = isset($p['et']) && is_array($p['et']) ? implode(' / ', array_map(function ($x) {
            return $x === '' || $x === null ? '–' : $x;
        }, $p['et'])) : '';
        $rows[] = array(e(isset($p['label']) ? $p['label'] : ''), e(isset($p['mat']) && isset($mats[$p['mat']]) ? $mats[$p['mat']] : ''), (int) (isset($p['L']) ? $p['L'] : 0), (int) (isset($p['W']) ? $p['W'] : 0), $q, e($eb), !empty($p['grain']) ? 'Yes' : '');
    }
    return array($ej, $mats, $rows, $np);
}

/* ---------- M2D measurement visits ---------- */

/** Teams that measure on the same day-part, and how long one visit blocks a team (hours). */
function m2d_cfg()
{
    return array('cap' => max(1, (int) setting('m2d_teams', 3)), 'hrs' => max(1, (float) setting('m2d_visit_hours', 2)),
        'fee1' => (float) setting('m2d_fee1', 2500), 'fee2' => (float) setting('m2d_fee2', 3500), 'fee3' => (float) setting('m2d_fee3', 4500));
}

/** Visits already booked around a time (within one visit length), leaving out one order. */
function m2d_busy($ts, $exceptId = 0)
{
    $c = m2d_cfg();
    $w = (int) round($c['hrs'] * 3600) - 1;
    return (int) val("SELECT COUNT(*) FROM orders WHERE channel = 'm2d' AND stage = 'confirm' AND visit_state IN ('booked', 'scheduled') AND visit_at IS NOT NULL AND id <> ? AND visit_at BETWEEN ? AND ?",
        array($exceptId, date('Y-m-d H:i:s', $ts - $w), date('Y-m-d H:i:s', $ts + $w)));
}

/** The visit fee for a site pincode, by the three zones of the HTML (0 when the pincode is outside them). */
function m2d_fee($pin)
{
    $c = m2d_cfg();
    $p = substr((string) $pin, 0, 3);
    if (in_array($p, array('641', '638', '642'), true)) {
        return $c['fee1'];
    }
    if (in_array($p, array('643', '639', '636', '637', '624'), true)) {
        return $c['fee2'];
    }
    return in_array($p, array('620', '621', '625'), true) ? $c['fee3'] : 0;
}

/** The client's "site is ready" confirmation of an order, in the shape of the engine (null when not confirmed). */
function order_site_ready($r)
{
    if (empty($r['site_ready_at'])) {
        return null;
    }
    return array('day' => (string) $r['site_day'], 'slot' => $r['site_slot'], 'who' => $r['site_person'], 'ph' => $r['site_phone'], 'floor' => $r['site_floor'], 'lift' => $r['site_lift'], 'road' => $r['site_road'],
        'unload' => $r['site_unload'], 'note' => $r['site_note'], 'at' => strtotime($r['site_ready_at']) * 1000, 'by' => $r['site_ready_by']);
}

/** The loads of an order as the engine keeps them: delivery note number, vehicle, the packages on it, and whether the site received it. */
function order_engine_loads($r)
{
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $r['order_no']) . '-';
    $out = array();
    foreach (rows('SELECT * FROM order_loads WHERE order_id = ? ORDER BY id', array($r['id'])) as $L) {
        $pk = array();
        $bad = 0;
        foreach (rows('SELECT package_no, site_status FROM order_pieces WHERE load_id = ? ORDER BY id', array($L['id'])) as $p) {
            $pk[] = strpos($p['package_no'], $pre) === 0 ? substr($p['package_no'], strlen($pre)) : $p['package_no'];
            $bad += in_array($p['site_status'], array('short', 'damaged'), true) ? 1 : 0;
        }
        $at = strtotime($L['dispatched_at']) * 1000;
        $drv = explode(' · ', $L['driver']);
        $ld = array('no' => $L['load_no'], 'at' => $at, 'veh' => $L['vehicle_no'], 'drv' => $drv[0], 'ph' => isset($drv[1]) ? $drv[1] : '', 'pk' => $pk, 'by' => $L['by_name'], 'st' => $L['received_at'] ? 'done' : 'road', 'eta' => $at + 86400000);
        if (strpos($L['note'], 'Sent without') === 0) {
            $ld['ovr'] = trim(substr($L['note'], strpos($L['note'], ':') + 1));
        }
        if ($L['received_at']) {
            $ld['rcv'] = array('at' => strtotime($L['received_at']) * 1000, 'by' => $L['received_by'], 'who' => $L['received_by'], 'bad' => $bad, 'note' => '');
        }
        $out[] = $ld;
    }
    return $out;
}
