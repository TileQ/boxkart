<?php
/** Boxkart · People › Attendance: the day, the month, and the movement of the day on a grid with Google Maps links */
require __DIR__ . '/includes/init.php';

$tabs = array('day' => array('Attendance', 'attday'), 'month' => array('Month', 'attend'), 'move' => array('Movement map', 'movemap'));
$tab = isset($tabs[get('tab')]) ? get('tab') : 'day';
$page = array('title' => $tabs[$tab][0], 'active' => $tabs[$tab][1]);
if (!att_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>Attendance needs its table.</b> Import database/phase69.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$all = is_office() || $USER['role'] === 'hr'; // the office and HR see everyone; another login sees its own days
$date = date_or_null(get('d'));
$date = $date && $date <= date('Y-m-d') ? $date : date('Y-m-d');
$m = preg_match('/^\d{4}-\d{2}$/', get('m')) ? get('m') : date('Y-m');
$roles = roles();
include __DIR__ . '/includes/header.php';
if (empty($GLOBALS['__tabrow'])) { // the row of tabs of the menu entry is already at the top
echo '<div class="tabs" style="margin:0 0 16px">';
    foreach ($tabs as $k => $t) {
        if ($k === 'move' && !$all) {
            continue;
        }
        echo '<a class="' . ($k === $tab ? 'on' : '') . '" href="attendance.php?tab=' . $k . '">' . e($t[0]) . '</a>';
    }
    echo '</div>';
}
echo '<div class="panel">';

if ($tab === 'day') {
    $users = $all ? rows('SELECT id, name, role FROM users WHERE is_active = 1 ORDER BY name') : array(array('id' => $USER['id'], 'name' => $USER['name'], 'role' => $USER['role']));
    $att = array();
    foreach (rows('SELECT * FROM att_days WHERE att_date = ?', array($date)) as $a) {
        $att[$a['user_id']] = $a;
    }
    $in = 0;
    $out = 0;
    $r = array();
    foreach ($users as $u) {
        $a = isset($att[$u['id']]) ? $att[$u['id']] : null;
        $in += $a ? 1 : 0;
        $out += $a && $a['out_at'] ? 1 : 0;
        $r[] = array('<b>' . e($u['name']) . '</b><span class="sub">' . e(isset($roles[$u['role']]) ? $roles[$u['role']][0] : $u['role']) . '</span>',
            $a ? e(substr($a['in_at'], 11, 5)) . '<span class="sub">' . att_map_link($a['in_lat'], $a['in_lng'], 'where') . '</span>' : pill('Not checked in', 'grey'),
            $a && $a['out_at'] ? e(substr($a['out_at'], 11, 5)) . '<span class="sub">' . att_map_link($a['out_lat'], $a['out_lng'], 'where') . '</span>' : ($a ? pill('Still in', 'amber') : '—'),
            $a ? e(att_hm(att_hours($a['in_at'], $a['out_at'] ? $a['out_at'] : ($date === date('Y-m-d') ? date('Y-m-d H:i:s') : null)))) . ($a['out_at'] ? '' : '<span class="sub">so far</span>') : '—', $a ? e($a['note']) : '');
    }
    echo panel_head('Attendance', $all ? 'Who checked in and out on the day, when and where. Everyone checks in from the top bar; the phone\'s place is saved with it when the phone allows.' : 'Your own check-ins. Check in and out from the top bar.',
        '<form method="get" action="attendance.php" style="display:flex;gap:6px"><input type="hidden" name="tab" value="day"><input type="date" name="d" value="' . e($date) . '" max="' . e(date('Y-m-d')) . '" aria-label="Day"><button class="btn ghost" type="submit">Show</button></form>');
    echo stats(array(array('Day', d($date)), array('Checked in', $in . ' of ' . count($users)), array('Checked out', $out), array('Not checked in', count($users) - $in)));
    echo tbl(array(array('t' => 'Who'), array('t' => 'In'), array('t' => 'Out'), array('t' => 'Time at work'), array('t' => 'Note', 'w' => 1)), $r);
} elseif ($tab === 'month') {
    $first = $m . '-01';
    $days = (int) date('t', strtotime($first));
    $users = $all ? rows('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name') : array(array('id' => $USER['id'], 'name' => $USER['name']));
    $att = array();
    foreach (rows('SELECT user_id, att_date, in_at, out_at FROM att_days WHERE att_date BETWEEN ? AND ?', array($first, date('Y-m-t', strtotime($first)))) as $a) {
        $att[$a['user_id']][(int) substr($a['att_date'], 8, 2)] = $a;
    }
    echo panel_head('Attendance for ' . date('F Y', strtotime($first)), 'A green day is a day checked in and out; amber is checked in only. Sundays are shaded.',
        '<a class="btn ghost" href="attendance.php?tab=month&m=' . e(date('Y-m', strtotime($first . ' -1 month'))) . '">‹</a><a class="btn ghost" href="attendance.php?tab=month&m=' . e(date('Y-m')) . '">This month</a>' . ($m < date('Y-m') ? '<a class="btn ghost" href="attendance.php?tab=month&m=' . e(date('Y-m', strtotime($first . ' +1 month'))) . '">›</a>' : ''));
    echo '<div class="tblwrap"><table style="font-size:12px"><thead><tr><th>Who</th>';
    for ($d = 1; $d <= $days; $d++) {
        echo '<th style="padding:6px 3px;text-align:center">' . $d . '</th>';
    }
    echo '<th class="n">Days</th><th class="n">Hours</th></tr></thead><tbody>';
    foreach ($users as $u) {
        $n = 0;
        $hrs = 0;
        echo '<tr><td><b>' . e($u['name']) . '</b></td>';
        for ($d = 1; $d <= $days; $d++) {
            $a = isset($att[$u['id']][$d]) ? $att[$u['id']][$d] : null;
            $sun = date('N', strtotime($m . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT))) === '7';
            $bg = $a ? ($a['out_at'] ? '#cfeac3' : '#fbe4b4') : ($sun ? '#eef0eb' : 'transparent');
            if ($a) {
                $n++;
                $hrs += (float) att_hours($a['in_at'], $a['out_at']);
            }
            echo '<td style="padding:6px 3px;text-align:center;background:' . $bg . '" title="' . e($a ? substr($a['in_at'], 11, 5) . ($a['out_at'] ? ' to ' . substr($a['out_at'], 11, 5) : ' · not checked out') : '') . '">' . ($a ? 'P' : '') . '</td>';
        }
        echo '<td class="n"><b>' . $n . '</b></td><td class="n">' . e(qty(round($hrs, 1))) . '</td></tr>';
    }
    echo '</tbody></table></div>';
} else {
    if (!$all) {
        echo '<div class="flash warn">Only the office can see everyone\'s movement.</div>';
    } else {
        $pts = att_points($date);
        echo panel_head('Movement map', 'Every place saved on the day: check-ins, check-outs and Fixio trips, in time order. The points are drawn at their true places on a plain grid; each opens Google Maps.',
            '<form method="get" action="attendance.php" style="display:flex;gap:6px"><input type="hidden" name="tab" value="move"><input type="date" name="d" value="' . e($date) . '" max="' . e(date('Y-m-d')) . '" aria-label="Day"><button class="btn ghost" type="submit">Show</button></form>');
        if (!$pts) {
            echo '<div class="empty">No place was saved on ' . e(d($date)) . '. A place is saved when someone checks in or out and their phone allows it, and on Fixio trips.</div>';
        } else {
            echo '<div style="display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:16px;align-items:start">' . '<div>' . att_grid_svg($pts) . '</div><div>';
            $r = array();
            foreach ($pts as $i => $p) {
                $r[] = array('<b style="display:inline-block;min-width:22px;height:22px;line-height:22px;border-radius:50%;text-align:center;color:#fff;font-size:11px;background:' . e($p['c']) . '">' . ($i + 1) . '</b>', e($p['time']), '<b>' . e($p['who']) . '</b><span class="sub">' . e($p['what']) . ' · ' . att_map_link($p['lat'], $p['lng'], 'Google Maps') . '</span>');
            }
            echo tbl(array(array('t' => '#'), array('t' => 'Time'), array('t' => 'Who and what', 'w' => 1)), $r) . '</div></div>';
        }
    }
}
echo '</div>';
include __DIR__ . '/includes/footer.php';
