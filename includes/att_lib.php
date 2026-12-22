<?php
/** Boxkart · Attendance (the HTML's check in and check out, v247) and the owner's daily report. */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function att_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM att_days LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** Today's row of this login, or null. */
function att_mine()
{
    global $USER;
    if (!$USER || !att_ready()) {
        return null;
    }
    return row('SELECT * FROM att_days WHERE user_id = ? AND att_date = ?', array($USER['id'], date('Y-m-d')));
}

function att_hours($in, $out)
{
    if (!$in || !$out) {
        return null;
    }
    return round(max(0, strtotime($out) - strtotime($in)) / 3600, 2);
}

function att_hm($h)
{
    if ($h === null) {
        return '—';
    }
    $m = (int) round($h * 60);
    return floor($m / 60) . ' h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . ' m';
}

function att_map_link($lat, $lng, $text = 'Map')
{
    if ($lat === null || $lng === null) {
        return '<span class="sub">no place saved</span>';
    }
    return '<a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' . e((float) $lat) . ',' . e((float) $lng) . '">' . e($text) . '</a>';
}

/**
 * Every point saved for a day: check-ins, check-outs and the Fixio trip points.
 * Each: array(time, who, what, lat, lng, colour).
 */
function att_points($date)
{
    $out = array();
    if (att_ready()) {
        foreach (rows('SELECT a.*, u.name FROM att_days a JOIN users u ON u.id = a.user_id WHERE a.att_date = ? ORDER BY a.in_at', array($date)) as $a) {
            if ($a['in_lat'] !== null) {
                $out[] = array('time' => substr($a['in_at'], 11, 5), 'who' => $a['name'], 'what' => 'Check in', 'lat' => (float) $a['in_lat'], 'lng' => (float) $a['in_lng'], 'c' => '#2f7d24');
            }
            if ($a['out_at'] && $a['out_lat'] !== null) {
                $out[] = array('time' => substr($a['out_at'], 11, 5), 'who' => $a['name'], 'what' => 'Check out', 'lat' => (float) $a['out_lat'], 'lng' => (float) $a['out_lng'], 'c' => '#8a5a00');
            }
        }
    }
    try {
        foreach (rows('SELECT t.label, t.lat, t.lng, t.by_name, t.at, o.wo_no FROM fx_track t JOIN fx_orders o ON o.id = t.order_id WHERE t.at BETWEEN ? AND ? AND t.lat IS NOT NULL ORDER BY t.at', array($date . ' 00:00:00', $date . ' 23:59:59')) as $t) {
            $out[] = array('time' => substr($t['at'], 11, 5), 'who' => $t['by_name'], 'what' => 'Fixio · ' . $t['label'] . ' · ' . $t['wo_no'], 'lat' => (float) $t['lat'], 'lng' => (float) $t['lng'], 'c' => '#2563c9');
        }
    } catch (Exception $e) {
        // no Fixio trips
    }
    // check-ins and check-outs at a site (site labour attendance)
    if (function_exists('lab_ready') && lab_ready()) {
        foreach (rows('SELECT * FROM site_att WHERE (in_at BETWEEN ? AND ?) OR (out_at BETWEEN ? AND ?) ORDER BY in_at', array($date . ' 00:00:00', $date . ' 23:59:59', $date . ' 00:00:00', $date . ' 23:59:59')) as $s) {
            $w = lab_who($s['who_kind'], $s['who_id']);
            if ($s['in_lat'] !== null && substr($s['in_at'], 0, 10) === $date) {
                $out[] = array('time' => substr($s['in_at'], 11, 5), 'who' => $w['name'], 'what' => 'Site check in · ' . $s['job_no'], 'lat' => (float) $s['in_lat'], 'lng' => (float) $s['in_lng'], 'c' => '#2f7d24');
            }
            if ($s['out_at'] && $s['out_lat'] !== null && substr($s['out_at'], 0, 10) === $date) {
                $out[] = array('time' => substr($s['out_at'], 11, 5), 'who' => $w['name'], 'what' => 'Site check out · ' . $s['job_no'], 'lat' => (float) $s['out_lat'], 'lng' => (float) $s['out_lng'], 'c' => '#5C8FD6');
            }
        }
    }
    usort($out, function ($a, $b) {
        return strcmp($a['time'], $b['time']);
    });
    return $out;
}

/** The points drawn at their true places on a plain grid, each numbered as in the list beside it. */
function att_grid_svg($pts)
{
    if (!$pts) {
        return '';
    }
    $la = array_column($pts, 'lat');
    $ln = array_column($pts, 'lng');
    $minA = min($la);
    $maxA = max($la);
    $minN = min($ln);
    $maxN = max($ln);
    $padA = max(0.002, ($maxA - $minA) * 0.12);
    $padN = max(0.002, ($maxN - $minN) * 0.12);
    $minA -= $padA;
    $maxA += $padA;
    $minN -= $padN;
    $maxN += $padN;
    $W = 720;
    $H = 420;
    $h = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Places of the day on a plain grid" style="width:100%;height:auto;background:#f6f8f3;border:1px solid var(--line);border-radius:12px">';
    for ($i = 1; $i < 8; $i++) {
        $h .= '<line x1="' . ($W * $i / 8) . '" y1="0" x2="' . ($W * $i / 8) . '" y2="' . $H . '" stroke="#e1e6dc"/>';
    }
    for ($i = 1; $i < 5; $i++) {
        $h .= '<line x1="0" y1="' . ($H * $i / 5) . '" x2="' . $W . '" y2="' . ($H * $i / 5) . '" stroke="#e1e6dc"/>';
    }
    foreach ($pts as $n => $p) {
        $x = round(($p['lng'] - $minN) / ($maxN - $minN) * ($W - 40) + 20, 1);
        $y = round((1 - ($p['lat'] - $minA) / ($maxA - $minA)) * ($H - 40) + 20, 1);
        $h .= '<a href="https://www.google.com/maps?q=' . e($p['lat']) . ',' . e($p['lng']) . '" target="_blank" rel="noopener"><circle cx="' . $x . '" cy="' . $y . '" r="11" fill="' . e($p['c']) . '"/><text x="' . $x . '" y="' . ($y + 4) . '" text-anchor="middle" font-size="11" font-weight="700" fill="#fff">' . ($n + 1) . '</text><title>' . e($p['time'] . ' · ' . $p['who'] . ' · ' . $p['what']) . '</title></a>';
    }
    return $h . '<text x="12" y="' . ($H - 10) . '" font-size="11" fill="#6b7567">North is up. Each number opens Google Maps at that place.</text></svg>';
}

/** One day of Boxkart in figures, for the owner. Sections of array(label, value, note). */
function daily_report($date)
{
    $a = $date . ' 00:00:00';
    $b = $date . ' 23:59:59';
    $R = array();
    $try = function ($fn) {
        try {
            return $fn();
        } catch (Exception $e) {
            return null;
        }
    };
    $n = function ($sql, $p) use ($try) {
        return $try(function () use ($sql, $p) {
            return val($sql, $p);
        });
    };
    $R['Sales'] = array(
        array('New leads', (int) $n('SELECT COUNT(*) FROM jw_leads WHERE created_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Website enquiries', (int) $n('SELECT COUNT(*) FROM enquiries WHERE created_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Login requests', (int) $n('SELECT COUNT(*) FROM login_requests WHERE created_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Estimations sent', (int) $n("SELECT COUNT(*) FROM orders WHERE est_at BETWEEN ? AND ?", array($a, $b)), ''),
        array('Quotations sent', (int) $n("SELECT COUNT(*) FROM orders WHERE qt_at BETWEEN ? AND ?", array($a, $b)) + (int) $n("SELECT COUNT(*) FROM com_docs WHERE kind = 'q' AND shared_at BETWEEN ? AND ?", array($a, $b)), 'orders and manual'),
        array('Orders received', (int) $n('SELECT COUNT(*) FROM orders WHERE created_at BETWEEN ? AND ?', array($a, $b)), money((float) $n('SELECT COALESCE(SUM(total), 0) FROM orders WHERE created_at BETWEEN ? AND ?', array($a, $b))) . ' with GST'),
        array('Orders approved', (int) $n('SELECT COUNT(*) FROM orders WHERE approved_at BETWEEN ? AND ?', array($a, $b)), ''),
    );
    $R['Money in'] = array(
        array('Order payments confirmed', money((float) $n("SELECT COALESCE(SUM(amount), 0) FROM order_payments WHERE status = 'Confirmed' AND pay_date = ?", array($date))), (int) $n("SELECT COUNT(*) FROM order_payments WHERE status = 'Confirmed' AND pay_date = ?", array($date)) . ' payments'),
        array('Payments waiting to be checked', (int) $n("SELECT COUNT(*) FROM order_payments WHERE status = 'To check'", array()), 'in total, not only this day'),
        array('Job work receipts', money((float) $n('SELECT COALESCE(SUM(amount), 0) FROM jw_receipts WHERE receipt_date = ?', array($date))), ''),
        array('Manual invoice payments', money((float) $n('SELECT COALESCE(SUM(amount), 0) FROM com_doc_payments WHERE pay_date = ?', array($date))), ''),
    );
    $R['Factory and delivery'] = array(
        array('Released to production', (int) $n('SELECT COUNT(*) FROM orders WHERE prod_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Ready to dispatch', (int) $n('SELECT COUNT(*) FROM orders WHERE ready_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Loads dispatched', (int) $n('SELECT COUNT(*) FROM order_loads WHERE dispatched_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Loads received at the site', (int) $n('SELECT COUNT(*) FROM order_loads WHERE received_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Orders delivered', (int) $n('SELECT COUNT(*) FROM orders WHERE delivered_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Fixio jobs completed', (int) $n('SELECT COUNT(*) FROM fx_orders WHERE completed_at BETWEEN ? AND ?', array($a, $b)), ''),
        array('Orders in production now', (int) $n("SELECT COUNT(*) FROM orders WHERE stage IN ('prod', 'signoff')", array()), 'today\'s position'),
        array('Dispatch overdue now', (int) $n("SELECT COUNT(*) FROM orders WHERE need_by < ? AND stage IN ('pay', 'design', 'prod', 'signoff', 'dispatch')", array(date('Y-m-d'))), 'today\'s position'),
    );
    if (pur_ready()) {
        $R['Purchasing'] = array(
            array('Purchase orders raised', (int) $n('SELECT COUNT(*) FROM pur_orders WHERE po_date = ? AND status <> ?', array($date, 'cancelled')), ''),
            array('Goods received notes', (int) $n('SELECT COUNT(*) FROM pur_grn WHERE grn_date = ?', array($date)), ''),
            array('Supplier bills booked', money((float) $n('SELECT COALESCE(SUM(amount), 0) FROM pur_bills WHERE bill_date = ?', array($date))), ''),
            array('Paid to suppliers', money((float) $n('SELECT COALESCE(SUM(amount), 0) FROM pur_payments WHERE pay_date = ?', array($date))), ''),
            array('Rate changes waiting for approval', mat_asks_count(), 'today\'s position'),
        );
    }
    if (att_ready()) {
        $team = (int) $n('SELECT COUNT(*) FROM users WHERE is_active = 1', array());
        $in = (int) $n('SELECT COUNT(*) FROM att_days WHERE att_date = ?', array($date));
        $R['Team'] = array(
            array('Checked in', $in . ' of ' . $team, ''),
            array('Checked out', (int) $n('SELECT COUNT(*) FROM att_days WHERE att_date = ? AND out_at IS NOT NULL', array($date)), ''),
        );
    }
    return $R;
}
