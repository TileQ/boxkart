<?php
/**
 * Boxkart · Sales Management rules in one place.
 * One sales master per month holds the targets. One sales record per prospect holds the date of each step.
 * Every number on every Sales screen is counted from those two; nothing is typed twice.
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
function sales_month_names()
{
    return array(1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
}

/** The month being looked at, from ?y=&m= (this month when not given), as array(year, month, 'YYYY-MM'). */
function sales_ym()
{
    $y = (int) get('y', date('Y'));
    $m = (int) get('m', date('n'));
    if ($y < 2000 || $y > 2100) {
        $y = (int) date('Y');
    }
    if ($m < 1 || $m > 12) {
        $m = (int) date('n');
    }
    return array($y, $m, sprintf('%04d-%02d', $y, $m));
}

/** Month and year boxes at the top of a Sales screen. */
function sales_month_picker($page, $y, $m, $extra = array())
{
    $h = '<form class="ym" method="get" action="' . e($page) . '">';
    foreach ($extra as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $h .= '<select name="m" data-autosubmit>';
    foreach (sales_month_names() as $i => $n) {
        $h .= '<option value="' . $i . '"' . ($i === $m ? ' selected' : '') . '>' . $n . '</option>';
    }
    $h .= '</select><select name="y" data-autosubmit>';
    $first = (int) val('SELECT MIN(LEFT(ym, 4)) FROM sales_masters');
    $from = min((int) date('Y') - 1, $first ? $first : 9999, $y);
    for ($i = $from; $i <= max((int) date('Y') + 1, $y); $i++) {
        $h .= '<option' . ($i === $y ? ' selected' : '') . '>' . $i . '</option>';
    }
    return $h . '</select></form>';
}

function sales_qs($y, $m)
{
    return 'y=' . (int) $y . '&m=' . (int) $m;
}

// ---- category bands -------------------------------------------------------------
/** The three bands, from the two thresholds in Category bands. */
function sales_bands()
{
    $big = (float) setting('sales_big_min', 2000000);
    $med = (float) setting('sales_small_max', 700000);
    return array(
        'big'    => array('key' => 'big', 'label' => 'Big projects', 'short' => 'Big', 'range' => money($big) . ' and above', 'min' => $big, 'max' => INF, 'share' => 0.55, 'col' => 'blue'),
        'medium' => array('key' => 'medium', 'label' => 'Medium projects', 'short' => 'Medium', 'range' => money($med) . ' to under ' . money($big), 'min' => $med, 'max' => $big, 'share' => 0.35, 'col' => 'amber'),
        'small'  => array('key' => 'small', 'label' => 'Small projects', 'short' => 'Small', 'range' => 'Under ' . money($med), 'min' => 0, 'max' => $med, 'share' => 0.10, 'col' => 'green'),
    );
}

function sales_band_of($value, $bands)
{
    if ($value >= $bands['big']['min']) {
        return 'big';
    }
    return $value < $bands['medium']['min'] ? 'small' : 'medium';
}

/** A typical deal in a band, used to turn the budget target into a count of projects to close. */
function sales_rep_deal($b)
{
    if ($b['key'] === 'big') {
        return $b['min'] * 1.4;
    }
    if ($b['key'] === 'medium') {
        return ($b['min'] + $b['max']) / 2;
    }
    return max(1, $b['max'] * 0.6);
}

/** Met at 100% or more · On track from 90% · Behind from 50% · At risk below 50%. */
function sales_status($pct)
{
    if ($pct >= 100) {
        return 'Met';
    }
    if ($pct >= 90) {
        return 'On track';
    }
    return $pct >= 50 ? 'Behind' : 'At risk';
}

function sales_pct($a, $b)
{
    return $b > 0 ? (int) round($a / $b * 100) : 0;
}

function sales_meter($pct, $status = null)
{
    $cls = array('Met' => '', 'On track' => '', 'Behind' => 'amber', 'At risk' => 'red');
    $c = $status !== null && isset($cls[$status]) ? $cls[$status] : '';
    return '<div style="display:flex;align-items:center;gap:8px"><div class="meter" style="flex:1"><i class="' . $c . '" style="width:' . max(0, min(100, (int) $pct)) . '%"></i></div><span style="min-width:38px;text-align:right">' . (int) $pct . '%</span></div>';
}

// ---- the sales master of a month ---------------------------------------------------
function sales_master($ym)
{
    $m = row('SELECT * FROM sales_masters WHERE ym = ?', array($ym));
    if (!$m) {
        return null;
    }
    $m['holidays'] = rows('SELECT holiday_date, name FROM sales_master_holidays WHERE master_id = ? ORDER BY holiday_date', array($m['id']));
    $m['splits'] = array();
    foreach (rows('SELECT s.owner_id, s.pct, o.name FROM sales_master_splits s JOIN sales_owners o ON o.id = s.owner_id WHERE s.master_id = ? ORDER BY s.pct DESC, o.name', array($m['id'])) as $s) {
        $m['splits'][$s['owner_id']] = $s;
    }
    return $m;
}

/**
 * The calendar of a month: every day with its week number and whether it carries a target.
 * Sundays and the month's holidays are off; working days fall out of that.
 */
function sales_calendar($ym, $holidays = array())
{
    $hol = array();
    foreach ($holidays as $h) {
        $hol[$h['holiday_date']] = $h['name'];
    }
    $y = (int) substr($ym, 0, 4);
    $m = (int) substr($ym, 5, 2);
    $n = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
    $days = array();
    $work = 0;
    for ($d = 1; $d <= $n; $d++) {
        $date = sprintf('%04d-%02d-%02d', $y, $m, $d);
        $t = strtotime($date);
        $sunday = date('w', $t) === '0';
        $off = $sunday || isset($hol[$date]);
        if (!$off) {
            $work++;
        }
        $days[] = array('date' => $date, 'dow' => date('l', $t), 'week' => (int) date('W', $t), 'off' => $off, 'holiday' => isset($hol[$date]) ? $hol[$date] : '');
    }
    return array('days' => $days, 'work' => $work, 'first' => $days[0]['date'], 'last' => $days[$n - 1]['date']);
}

// ---- everything a Sales screen needs for one month ------------------------------------
function sales_all_records()
{
    static $all = null;
    if ($all === null) {
        $all = rows('SELECT r.*, o.name AS owner FROM sales_records r LEFT JOIN sales_owners o ON o.id = r.owner_id ORDER BY r.lead_date DESC, r.id DESC');
    }
    return $all;
}

function sales_in_month($date, $ym)
{
    return $date && substr($date, 0, 7) === $ym;
}

/**
 * Counted by the date each step happened in the month, so a lead from June that got its design in
 * August shows at the design step of August and not at the lead step.
 */
function sales_month($ym)
{
    $S = array('ym' => $ym, 'y' => (int) substr($ym, 0, 4), 'mi' => (int) substr($ym, 5, 2));
    $names = sales_month_names();
    $S['label'] = $names[$S['mi']] . ' ' . $S['y'];
    $S['tgt'] = sales_master($ym);
    $S['cal'] = sales_calendar($ym, $S['tgt'] ? $S['tgt']['holidays'] : array());
    $S['bands'] = sales_bands();
    $steps = array('leads' => 'lead_date', 'measures' => 'measure_date', 'designs' => 'design_date', 'quotes' => 'quote_date', 'meets' => 'meet_date', 'visits' => 'visit_date', 'closes' => 'close_date');
    foreach ($steps as $k => $f) {
        $S[$k] = array();
    }
    $S['cats'] = array();
    foreach ($S['bands'] as $k => $b) {
        $S['cats'][$k] = array('leads' => 0, 'quotes' => 0, 'meets' => 0, 'visits' => 0, 'closes' => 0, 'value' => 0);
    }
    $S['touched'] = array();
    foreach (sales_all_records() as $r) {
        $r['band'] = sales_band_of((float) $r['value'], $S['bands']);
        $hit = false;
        foreach ($steps as $k => $f) {
            if (sales_in_month($r[$f], $ym)) {
                $S[$k][] = $r;
                $hit = true;
                if (isset($S['cats'][$r['band']][$k])) {
                    $S['cats'][$r['band']][$k]++;
                }
                if ($k === 'closes') {
                    $S['cats'][$r['band']]['value'] += $r['value'];
                }
            }
        }
        if ($hit) {
            $S['touched'][] = $r;
        }
    }
    $S['achieved'] = 0;
    foreach ($S['closes'] as $r) {
        $S['achieved'] += $r['value'];
    }
    $S['target'] = $S['tgt'] ? (float) $S['tgt']['target'] : 0;
    $S['pending'] = max(0, $S['target'] - $S['achieved']);
    $S['pct'] = sales_pct($S['achieved'], $S['target']);
    return $S;
}

/** The target rows of a month: budget, the six activity counts, and the project counts per band. */
function sales_target_rows($S)
{
    if (!$S['tgt']) {
        return array();
    }
    $t = $S['tgt'];
    $rows = array(
        array('Budget achievement', (float) $t['target'], $S['achieved'], true),
        array('Lead generation', (int) $t['leads'], count($S['leads']), false),
        array('Site measurements', (int) $t['measures'], count($S['measures']), false),
        array('Designs presented', (int) $t['designs'], count($S['designs']), false),
        array('Quotation sent', (int) $t['quotes'], count($S['quotes']), false),
        array('Meetings', (int) $t['meetings'], count($S['meets']), false),
        array('Factory visits', (int) $t['visits'], count($S['visits']), false),
    );
    foreach ($S['bands'] as $k => $b) {
        $n = max(1, (int) round($t['target'] * $b['share'] / sales_rep_deal($b)));
        $rows[] = array($b['label'] . ' closed (' . $b['range'] . ')', $n, $S['cats'][$k]['closes'], false);
    }
    return $rows;
}

/** The "Actuals" table shown on the dashboard and the plan. */
function sales_actuals_table($S)
{
    $live = 0;
    $lapsed = 0;
    foreach ($S['quotes'] as $r) {
        if ($r['lost_date']) {
            $lapsed++;
        } elseif (!$r['close_date']) {
            $live++;
        }
    }
    $list = array();
    foreach ($S['bands'] as $k => $b) {
        $list[] = array(e($b['label']), (int) $S['cats'][$k]['leads']);
    }
    $list[] = array('<b>Total projects</b>', '<b>' . count($S['leads']) . '</b>');
    foreach (array(array('Leads', count($S['leads'])), array('Site measurements', count($S['measures'])), array('Designs presented', count($S['designs'])), array('Quotations', count($S['quotes'])),
        array('Quotations still live', $live), array('Quotations lapsed', $lapsed), array('Meetings', count($S['meets'])), array('Factory visits', count($S['visits'])), array('Approved quotations', count($S['closes']))) as $x) {
        $list[] = array(e($x[0]), (int) $x[1]);
    }
    return '<div class="box"><h3>Actuals — ' . e($S['label']) . '</h3>' . tbl(array(array('t' => 'Metric'), array('t' => 'Actual count', 'n' => 1)), $list) . '</div>';
}

/** The category breakdown table shown on three screens. */
function sales_category_table($S)
{
    $out = array();
    $tot = array(0, 0, 0, 0, 0, 0);
    foreach ($S['bands'] as $k => $b) {
        $c = $S['cats'][$k];
        $out[] = array(pill($b['label'], $b['col']), e($b['range']), $c['leads'], $c['quotes'], $c['meets'], $c['visits'], $c['closes'], $c['value'] > 0 ? money_short($c['value']) : '—');
        $tot[0] += $c['leads'];
        $tot[1] += $c['quotes'];
        $tot[2] += $c['meets'];
        $tot[3] += $c['visits'];
        $tot[4] += $c['closes'];
        $tot[5] += $c['value'];
    }
    $out[] = array('<b>Total</b>', '—', '<b>' . $tot[0] . '</b>', '<b>' . $tot[1] . '</b>', '<b>' . $tot[2] . '</b>', '<b>' . $tot[3] . '</b>', '<b>' . $tot[4] . '</b>', '<b>' . ($tot[5] > 0 ? money_short($tot[5]) : '—') . '</b>');
    return tbl(array(array('t' => 'Category'), array('t' => 'Value range'), array('t' => 'Leads', 'n' => 1), array('t' => 'Quotations', 'n' => 1), array('t' => 'Meetings', 'n' => 1),
        array('t' => 'Factory visits', 'n' => 1), array('t' => 'Closures', 'n' => 1), array('t' => 'Closure value', 'n' => 1)), $out);
}

/** Shown in place of the numbers when the month has no sales master yet. */
function sales_no_master($S)
{
    return '<div class="flash warn" style="margin-top:16px">There is no sales master for ' . e($S['label']) . ', so this month has no targets. '
        . '<a href="sales_master_form.php?ym=' . e($S['ym']) . '" style="font-weight:700;text-decoration:underline">Create the sales master for ' . e($S['label']) . '</a>.</div>';
}

/** Where a record stands today, in one word. */
function sales_record_status($r)
{
    if ($r['close_date']) {
        return 'Closed';
    }
    if ($r['lost_date']) {
        return 'Lapsed';
    }
    foreach (array('quote_date' => 'Quoted', 'design_date' => 'Designed', 'measure_date' => 'Measured') as $f => $l) {
        if ($r[$f]) {
            return $l;
        }
    }
    return 'Lead';
}
