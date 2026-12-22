<?php
/** Boxkart · People › Site labour: who checked in at which site and for how long (Fixio technicians and Boxkart site staff), the hourly rates and the labour cost */
require __DIR__ . '/includes/init.php';

$page = array('title' => 'Site labour attendance', 'active' => 'sitelab');
if (!lab_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>Site labour attendance needs its tables.</b> Import database/phase79.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$pers = array('today' => 'Today', 'week' => 'This week', 'last' => 'Last week', 'month' => 'This month');
$per = isset($pers[get('p')]) ? get('p') : 'week';
list($from, $to) = lab_period($per);
$E = $to ? rows('SELECT * FROM site_att WHERE in_at >= ? AND in_at < ? ORDER BY in_at DESC', array($from, $to)) : rows('SELECT * FROM site_att WHERE in_at >= ? ORDER BY in_at DESC', array($from));
$open = rows('SELECT * FROM site_att WHERE out_at IS NULL ORDER BY in_at');
$canRate = is_office() || hr_can_pay(); // rates are wages: the office, HR and accounts
$P = array();
$H = 0;
$C = 0;
$anyUnrated = false;
foreach ($E as $e) {
    $k = $e['who_kind'] . ':' . $e['who_id'];
    if (!isset($P[$k])) {
        $P[$k] = array('h' => 0, 'c' => 0, 'n' => 0, 'sites' => array(), 'unrated' => false);
    }
    $h = lab_hours($e);
    $c = lab_cost($e);
    $P[$k]['h'] += $h;
    $P[$k]['c'] += $c;
    $P[$k]['n']++;
    $P[$k]['sites'][$e['job_kind'] . $e['job_id']] = 1;
    if ($h > 0 && lab_entry_rate($e) <= 0) {
        $P[$k]['unrated'] = true;
        $anyUnrated = true;
    }
    $H += $h;
    $C += $c;
}
// CSV of the register
if (get('dl') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Boxkart-site-labour-' . $per . '-' . date('Ymd') . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, array('Day', 'Person', 'Role', 'Site', 'In', 'Out', 'Hours', 'Rate per hour', 'Cost', 'Closed by'));
    foreach ($E as $e) {
        $w = lab_who($e['who_kind'], $e['who_id']);
        $r = lab_entry_rate($e);
        fputcsv($f, array(substr($e['in_at'], 0, 10), $w['name'], $w['kind'] . ' ' . $w['role'], lab_where($e), substr($e['in_at'], 11, 5), $e['out_at'] ? substr($e['out_at'], 11, 5) : '', $e['out_at'] ? round(lab_hours($e), 2) : '', $r > 0 ? $r : '', $e['out_at'] && $r > 0 ? round(lab_cost($e), 2) : '', $e['closed_by']));
    }
    exit;
}
$map = function ($lat, $lng) {
    return $lat !== null ? ' ' . att_map_link($lat, $lng, 'map') : '';
};
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Site labour attendance', 'Who checked in at which site and for how long: Fixio technicians in their app on each job, and Boxkart site staff under Site work on each order. Hours × the hourly rate is the labour cost; a Fixio job\'s site labour goes into its profit or loss.',
      '<a class="btn ghost" href="labour.php?p=' . e($per) . '&amp;dl=csv">Download CSV</a>') ?>
  <div class="tabs" style="margin:0 0 14px"><?php foreach ($pers as $k => $t): ?><a class="<?= $k === $per ? 'on' : '' ?>" href="labour.php?p=<?= $k ?>"><?= e($t) ?></a><?php endforeach; ?></div>
  <?= stats(array(array('On site now', count($open)), array('Hours on site · ' . count($E) . ' check-in' . (count($E) === 1 ? '' : 's'), att_hm($H)), array('Labour cost · ' . ($anyUnrated ? 'some people have no rate yet' : 'hours × hourly rate'), $C > 0 ? money(round($C)) : '—'), array('People', count($P)))) ?>

<?php if ($open): ?>
  <?= sec('ON SITE NOW') ?>
<?php   $r = array();
        foreach ($open as $e) {
            $w = lab_who($e['who_kind'], $e['who_id']);
            $r[] = array('<b>' . e($w['name']) . '</b><span class="sub">' . e(trim($w['kind'] . ' · ' . $w['role'], ' ·')) . '</span>', e(lab_where($e)), 'since ' . e(date('g:i A', strtotime($e['in_at']))) . ', ' . e(d($e['in_at'])) . $map($e['in_lat'], $e['in_lng']),
                is_office() ? post_button('labour_action.php', array('do' => 'close', 'id' => (int) $e['id'], 'p' => $per), 'Check out now', 'btn ghost sm', 'Check ' . $w['name'] . ' out now? The hours are counted up to this minute.') : '');
        }
        echo tbl(array(array('t' => 'Person'), array('t' => 'Site'), array('t' => 'Checked in'), array('t' => '')), $r);
endif; ?>

  <?= sec('ON THE MAP') ?>
<?php
$pts = array();
foreach (array_reverse($E) as $e) {
    $w = lab_who($e['who_kind'], $e['who_id']);
    if ($e['in_lat'] !== null) {
        $pts[] = array('time' => date('d M H:i', strtotime($e['in_at'])), 'who' => $w['name'], 'what' => 'Checked in · ' . lab_where($e), 'lat' => (float) $e['in_lat'], 'lng' => (float) $e['in_lng'], 'c' => '#2f7d24');
    }
    if ($e['out_at'] && $e['out_lat'] !== null) {
        $pts[] = array('time' => date('d M H:i', strtotime($e['out_at'])), 'who' => $w['name'], 'what' => 'Checked out · ' . lab_where($e), 'lat' => (float) $e['out_lat'], 'lng' => (float) $e['out_lng'], 'c' => '#5C8FD6');
    }
}
$pts = array_slice($pts, -60);
if ($pts): ?>
  <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(240px,340px);gap:14px;align-items:start" class="lab-map"><div><?= att_grid_svg($pts) ?></div><ol style="margin:0;padding-left:22px;font-size:12.5px;max-height:330px;overflow:auto"><?php foreach ($pts as $p): ?><li style="margin-bottom:5px"><b><?= e($p['who']) ?></b> · <?= e($p['what']) ?><span class="sub"><?= e($p['time']) ?> · <?= att_map_link($p['lat'], $p['lng'], 'Google Maps') ?></span></li><?php endforeach; ?></ol></div>
  <style>@media (max-width:820px){.lab-map{grid-template-columns:1fr!important}}</style>
<?php else: ?><p class="sub" style="margin:0">No check-in with a location in this period.</p><?php endif; ?>

  <?= sec('BY PERSON') ?>
<?php
$r = array();
foreach ($P as $k => $o) {
    list($wk, $wid) = explode(':', $k);
    $w = lab_who($wk, $wid);
    $rate = lab_rate($wk, $wid);
    $r[] = array('<b>' . e($w['name']) . '</b><span class="sub">' . e(trim($w['kind'] . ' · ' . $w['role'], ' ·')) . '</span>', count($o['sites']), e(att_hm($o['h'])), $canRate ? ($rate > 0 ? money($rate) . '/h' : '—') : '', $canRate ? ($o['c'] > 0 ? money(round($o['c'])) . ($o['unrated'] ? '<span class="sub">part without a rate</span>' : '') : ($o['h'] > 0 ? '<span class="sub">set a rate</span>' : '—')) : '');
}
echo tbl(array(array('t' => 'Person'), array('t' => 'Sites', 'n' => 1), array('t' => 'Hours', 'n' => 1), array('t' => $canRate ? 'Rate' : '', 'n' => 1), array('t' => $canRate ? 'Cost' : '', 'n' => 1)), $r, null, 'No check-ins in this period.');
?>

  <?= sec('REGISTER') ?>
<?php
$r = array();
foreach (array_slice($E, 0, 200) as $e) {
    $w = lab_who($e['who_kind'], $e['who_id']);
    $c = lab_cost($e);
    $r[] = array(e(d($e['in_at'])), e($w['name']) . '<span class="sub">' . e($w['role']) . '</span>', e(lab_where($e)), e(date('g:i A', strtotime($e['in_at']))) . $map($e['in_lat'], $e['in_lng']),
        ($e['out_at'] ? e(date('g:i A', strtotime($e['out_at']))) . $map($e['out_lat'], $e['out_lng']) : pill('On site', 'green')) . ($e['closed_by'] !== '' ? '<span class="sub">closed by ' . e($e['closed_by']) . '</span>' : ''),
        $e['out_at'] ? e(att_hm(lab_hours($e))) : '—', $canRate ? ($c > 0 ? money(round($c)) : '—') : '');
}
echo tbl(array(array('t' => 'Day'), array('t' => 'Person'), array('t' => 'Site'), array('t' => 'In'), array('t' => 'Out'), array('t' => 'Hours', 'n' => 1), array('t' => $canRate ? 'Cost' : '', 'n' => 1)), $r, null, '—');
if (count($E) > 200) {
    echo '<p class="sub">The first 200 of ' . count($E) . ' entries. The CSV has them all.</p>';
}

if ($canRate):
    // Fixio people, Boxkart site staff, and anyone who has checked in at a site
    $people = array();
    $seen = array();
    foreach (rows('SELECT DISTINCT who_kind, who_id FROM site_att') as $x) {
        $seen[$x['who_kind'] . ':' . $x['who_id']] = 1;
    }
    foreach (lab_people() as $k => $w) {
        if (isset($seen[$k]) || ($w['on'] && ($w['kind'] === 'Fixio' || in_array($w['r'], array('fitter', 'dispatch'), true)))) {
            $people[$k] = $w;
        }
    }
    $R = lab_rates(); ?>
  <?= sec('HOURLY RATES') ?>
  <form method="post" action="labour_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="rates"><input type="hidden" name="p" value="<?= e($per) ?>">
<?php foreach ($people as $k => $w): ?>
    <div class="f"><label><?= e($w['name']) ?> <small style="text-transform:none;letter-spacing:0;font-weight:400"><?= e($w['kind'] . ' · ' . $w['role']) ?></small></label><input type="number" name="r[<?= e($k) ?>]" min="0" max="5000" step="1" value="<?= isset($R[$k]) && $R[$k] > 0 ? e(rtrim(rtrim(number_format($R[$k], 2, '.', ''), '0'), '.')) : '' ?>" placeholder="₹ per hour" inputmode="decimal"></div>
<?php endforeach; if (!$people): ?><p class="sub f full" style="margin:0">Nobody to rate yet: add Fixio technicians under Fixio › Teams and technicians, or a Site fitter login under Settings › Team logins.</p><?php endif; ?>
    <div class="f full"><?php if ($people): ?><button class="btn" type="submit">Save the rates</button><?php endif; ?><p class="sub" style="margin:8px 0 0">What Boxkart pays each person per hour on site, wages and allowances included. A check-out keeps the rate of that day, so changing a rate later does not change past costs. Hours checked out before a rate was set take the rate set now.</p></div>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
