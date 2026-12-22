<?php
/** Boxkart · Production › Machines: capacity for the week, bookings for a day, service and breakdowns (the HTML's machPage265) */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Machines', 'active' => 'machines');
include __DIR__ . '/includes/header.php';
if (!fin_ready()) {
    echo '<div class="flash warn"><b>Machines need their tables.</b> Import database/phase71.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$ed = mc_can_edit();
$day = date_or_null(get('d')) ? get('d') : today();
$mv = function ($n) use ($day) {
    return date('Y-m-d', strtotime($day . ' ' . ($n > 0 ? '+1' : '-1') . ' day'));
};
$MS = mc_states();
$list = rows('SELECT * FROM mc_machines ORDER BY code');
$W = array();
for ($i = 0; $i < 7; $i++) {
    $W[] = date('Y-m-d', strtotime($day . ' +' . $i . ' days'));
}
$load = array();
foreach (rows('SELECT machine_id, alloc_date, SUM(hrs) AS h FROM mc_alloc WHERE alloc_date BETWEEN ? AND ? GROUP BY machine_id, alloc_date', array($W[0], $W[6])) as $x) {
    $load[$x['machine_id']][$x['alloc_date']] = (float) $x['h'];
}
$L = function ($mid, $d) use ($load) {
    return isset($load[$mid][$d]) ? $load[$mid][$d] : 0;
};
$up = 0;
$capT = 0;
$loadT = 0;
$svc = 0;
$byId = array();
foreach ($list as $m) {
    $byId[$m['id']] = $m;
    if ($m['status'] === 'ok') {
        $up++;
        $capT += mc_cap($m);
        $loadT += $L($m['id'], $day);
    }
    if ($m['next_service'] && $m['next_service'] <= date('Y-m-d', strtotime('+7 days'))) {
        $svc++;
    }
}
$edit = $ed && get('edit') !== '' ? (get('edit') === 'new' ? array('id' => 0, 'name' => '', 'mtype' => 'Panel saw', 'hrs' => 8, 'shifts' => 1, 'status' => 'ok', 'next_service' => '', 'note' => '') : row('SELECT * FROM mc_machines WHERE id = ?', array((int) get('edit')))) : null;
?>
<style>td.mfull{background:#fff7e6}td.mover{background:#fdf1f0;color:#b3261e;font-weight:650}td.moff{color:#9aa39a;background:#f7f8f6}</style>
<div class="panel">
  <?= panel_head('Machines · ' . d($day), 'Hours booked against what each machine can do in a day. Sundays and holidays are closed.',
      '<a class="btn ghost" href="machines.php?d=' . $mv(-1) . '">‹</a><a class="btn ghost" href="machines.php">Today</a><a class="btn ghost" href="machines.php?d=' . $mv(1) . '">›</a>' . ($ed ? '<a class="btn" href="machines.php?d=' . e($day) . '&edit=new">Add a machine</a>' : '')) ?>
  <?= stats(array(array('Machines', count($list) . ' · ' . $up . ' working'), array('Booked on ' . d($day), qty($loadT) . ' of ' . qty($capT) . ' h' . ($capT > 0 ? ' · ' . round($loadT / $capT * 100) . '% used' : '')), array('Service due in 7 days', $svc))) ?>
<?php if ($edit): ?>
  <?= sec($edit['id'] ? 'EDIT ' . mb_strtoupper($edit['name']) : 'ADD A MACHINE') ?>
  <form method="post" action="machines_action.php" class="form" style="max-width:900px"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><input type="hidden" name="d" value="<?= e($day) ?>">
    <div class="f"><label>Name</label><input name="name" maxlength="60" value="<?= e($edit['name']) ?>" placeholder="e.g. Panel saw 2" required></div>
    <div class="f"><label>Kind</label><select name="mtype"><?php foreach (mc_types() as $t): ?><option<?= $edit['mtype'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Hours a shift</label><input type="number" name="hrs" min="1" max="12" value="<?= e(qty($edit['hrs'])) ?>"></div>
    <div class="f"><label>Shifts a day</label><input type="number" name="shifts" min="1" max="3" value="<?= (int) $edit['shifts'] ?>"></div>
    <div class="f"><label>Status</label><select name="status"><?php foreach ($MS as $k => $s): ?><option value="<?= e($k) ?>"<?= $edit['status'] === $k ? ' selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Next service</label><input type="date" name="next_service" value="<?= e($edit['next_service']) ?>"></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="160" value="<?= e($edit['note']) ?>"></div>
    <div class="f full"><button class="btn" type="submit">Save</button> <a class="btn ghost" href="machines.php?d=<?= e($day) ?>">Cancel</a></div>
  </form>
<?php endif;
if (!$list) {
    echo '<div class="empty">No machines yet. Add each machine with its hours.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
// the week
echo '<div class="tblwrap"><table><thead><tr><th>Machine</th><th>Status</th>';
foreach ($W as $d) {
    echo '<th class="num">' . e(date('D j', strtotime($d))) . '</th>';
}
echo '<th></th></tr></thead><tbody>';
foreach ($list as $m) {
    $c = mc_cap($m);
    echo '<tr><td><b>' . e($m['name']) . '</b><span class="sub">' . e($m['code'] . ' · ' . $m['mtype'] . ' · ' . qty($c) . ' h a day' . ($m['next_service'] ? ' · service ' . d($m['next_service']) : '')) . '</span></td><td>' . pill($MS[$m['status']][0], $MS[$m['status']][1]) . '</td>';
    foreach ($W as $d) {
        $l = $L($m['id'], $d);
        $p = $c > 0 ? $l / $c : 0;
        $wd = mc_work_day($d);
        echo '<td class="num ' . (!$wd ? 'moff' : ($p > 1 ? 'mover' : ($p >= 0.8 ? 'mfull' : ''))) . '">' . ($l > 0 ? e(qty($l)) . ' h<span class="sub">' . round($p * 100) . '%</span>' : ($wd ? '—' : '<span class="sub">closed</span>')) . '</td>';
    }
    echo '<td>' . ($ed ? '<a class="btn ghost sm" href="machines.php?d=' . e($day) . '&edit=' . (int) $m['id'] . '">Edit</a>' : '') . '</td></tr>';
}
echo '</tbody></table></div>';
// the day
$r = array();
foreach (rows('SELECT * FROM mc_alloc WHERE alloc_date = ? ORDER BY machine_id, id', array($day)) as $a) {
    $r[] = array(e(isset($byId[$a['machine_id']]) ? $byId[$a['machine_id']]['name'] : '—'), '<b>' . e($a['ref']) . '</b>', e(qty($a['hrs'])), e($a['note']) . '<span class="sub">' . e($a['by_name']) . '</span>',
        $ed ? post_button('machines_action.php', array('do' => 'alloc_del', 'id' => $a['id'], 'd' => $day), 'Remove', 'btn ghost sm', 'Remove this booking?') : '');
}
echo sec('WORK ON ' . d($day));
echo tbl(array(array('t' => 'Machine'), array('t' => 'Order or job card'), array('t' => 'Hours', 'n' => 1), array('t' => 'Note', 'w' => 1), array('t' => '')), $r, null, 'Nothing booked on this day.');
if ($ed): ?>
  <form method="post" action="machines_action.php" class="form" style="max-width:900px;margin-top:10px"><?= csrf_field() ?><input type="hidden" name="do" value="alloc_add"><input type="hidden" name="d" value="<?= e($day) ?>">
    <div class="f"><label>Machine</label><select name="machine_id"><?php foreach ($list as $m): if ($m['status'] !== 'down'): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name'] . ' · ' . qty(mc_cap($m) - $L($m['id'], $day)) . ' h free') ?></option><?php endif; endforeach; ?></select></div>
    <div class="f"><label>Order or job card</label><select name="ref"><?php foreach (mc_work() as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Hours</label><input type="number" name="hrs" min="0.5" max="24" step="0.5" value="2"></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="120" placeholder="e.g. Carcass panels, 18 mm"></div>
    <div class="f full"><button class="btn" type="submit">Book the machine</button></div>
  </form>
<?php endif;
$r = array();
foreach (rows('SELECT * FROM mc_log ORDER BY id DESC LIMIT 30') as $x) {
    $r[] = array(e(d($x['log_date'])), '<b>' . e(isset($byId[$x['machine_id']]) ? $byId[$x['machine_id']]['name'] : '—') . '</b>', pill($x['kind'], $x['kind'] === 'Breakdown' ? 'red' : 'green'), e($x['note']) . '<span class="sub">' . e($x['by_name']) . '</span>');
}
echo sec('SERVICE AND BREAKDOWNS');
echo tbl(array(array('t' => 'Date'), array('t' => 'Machine'), array('t' => 'What'), array('t' => 'Note', 'w' => 1)), $r, null, 'Nothing recorded yet.');
if ($ed): ?>
  <form method="post" action="machines_action.php" class="form" style="max-width:900px;margin-top:10px"><?= csrf_field() ?><input type="hidden" name="do" value="log"><input type="hidden" name="d" value="<?= e($day) ?>">
    <div class="f"><label>Machine</label><select name="machine_id"><?php foreach ($list as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>What</label><select name="kind"><option>Service done</option><option>Breakdown</option><option>Repaired</option></select></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="160"></div>
    <div class="f full"><button class="btn ghost" type="submit">Record it</button></div>
  </form>
<?php endif;
echo '</div>';
include __DIR__ . '/includes/footer.php';
