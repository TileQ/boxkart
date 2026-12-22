<?php
/** Boxkart · Site measurement (Step 1): site conditions once per job, then one card for each room */
require __DIR__ . '/includes/init.php';

$j = survey_job(get('job'));
if (!$j) {
    flash('err', 'That assignment is not yours to open.');
    redirect('dashboard.php');
}
$jid = (int) $j['id'];
$s = row('SELECT * FROM site_surveys WHERE job_id = ?', array($jid));
$rooms = $s ? rows('SELECT * FROM survey_rooms WHERE survey_id = ? ORDER BY id', array($s['id'])) : array();
$edit = (!$s || $s['status'] === 'draft') && in_array($j['status'], array('progress', 'accepted', 'changes'), true);
$back = can_open('partner_jobs.php') ? 'partner_jobs.php?sel=' . (int) $j['id'] : 'design_work.php';
$v = function ($k, $d = '') use ($s) {
    return $s ? $s[$k] : $d;
};
$yn = survey_yn();
$dis = $edit ? array() : array('attr' => 'disabled');
$sel = function ($name, $label, $opts, $val) use ($edit) {
    $h = '<div class="f"><label>' . e($label) . '</label><select name="' . $name . '"' . ($edit ? '' : ' disabled') . '>';
    foreach ($opts as $o) {
        $h .= '<option' . ($o === $val ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    return $h . '</select></div>';
};
$inp = function ($name, $label, $val, $o = array()) use ($edit) {
    if (!$edit) {
        $o['readonly'] = 1;
    }
    return f_input($name, $label, $val, $o);
};
$rt = array('Kitchen', 'Wardrobe', 'TV unit', 'Bedroom', 'Living', 'Study', 'Pooja', 'Bathroom vanity', 'Office', 'Other');
function survey_room_card($r, $i, $edit, $rt, $yn)
{
    $g = function ($k, $d = '') use ($r) {
        return $r ? $r[$k] : $d;
    };
    $n = 'r[' . $i . ']';
    $dz = $edit ? '' : ' disabled';
    $in = function ($k, $label, $type = 'text', $w = '') use ($n, $g, $dz) {
        return '<div class="f"><label>' . e($label) . '</label><input type="' . $type . '" name="' . $n . '[' . $k . ']" value="' . e($type === 'number' && !$g($k) ? '' : $g($k)) . '"' . ($type === 'number' ? ' min="0"' : ' maxlength="80"') . $dz . '></div>';
    };
    $se = function ($k, $label, $opts) use ($n, $g, $dz) {
        $h = '<div class="f"><label>' . e($label) . '</label><select name="' . $n . '[' . $k . ']"' . $dz . '>';
        foreach ($opts as $o) {
            $h .= '<option' . ($o === $g($k) ? ' selected' : '') . '>' . e($o) . '</option>';
        }
        return $h . '</select></div>';
    };
    $ta = function ($k, $label, $ph) use ($n, $g, $dz) {
        return '<div class="f full"><label>' . e($label) . '</label><textarea name="' . $n . '[' . $k . ']" rows="2" maxlength="800" placeholder="' . e($ph) . '"' . $dz . '>' . e($g($k)) . '</textarea></div>';
    };
    $h = '<div class="box" data-room style="margin-top:14px"><input type="hidden" name="' . $n . '[id]" value="' . ($r ? (int) $r['id'] : 0) . '"><div class="tools" style="justify-content:space-between"><h3 style="margin:0">Room ' . ($i + 1) . '</h3>' . ($edit ? '<span data-room-remove style="cursor:pointer;color:#ab322d;font-size:13px;font-weight:600">Remove this room</span>' : '') . '</div>'
        . '<p class="note" style="margin:8px 0">Room details</p><div class="form" style="grid-template-columns:repeat(4,1fr)">' . $in('name', 'Room name') . $se('rtype', 'Type', $rt) . $se('layout', 'Layout (kitchens)', array('', 'Straight', 'L-shape', 'U-shape', 'Parallel', 'Island')) . $in('floor_level', 'Floor or level')
        . $in('ceiling', 'Ceiling height mm', 'number') . $in('slab', 'Slab height mm', 'number') . $in('beam', 'Beam drop mm', 'number') . $in('qty', 'Identical rooms', 'number') . '</div>'
        . '<p class="note" style="margin:14px 0 8px">Room condition</p><div class="form" style="grid-template-columns:repeat(4,1fr)">' . $in('flooring', 'Flooring type') . $in('wall_finish', 'Wall finish') . $se('false_ceil', 'False ceiling', $yn) . $in('fc_height', 'False ceiling height mm', 'number')
        . $se('remove_old', 'Old furniture to remove', $yn) . $se('elec_ready', 'Electrical points ready', $yn) . $se('ac_point', 'AC point', $yn) . '</div>'
        . '<p class="note" style="margin:14px 0 8px">Walls, going round the room as seen from the door: A left, B back (facing you), C right, D front (the door wall)</p><div class="tblwrap" style="margin-top:0"><table><thead><tr><th>Wall</th><th>Length mm</th><th>Side</th><th>Units on this wall</th></tr></thead><tbody>';
    foreach (array('a' => 'A · left', 'b' => 'B · back', 'c' => 'C · right', 'd' => 'D · front') as $w => $label) {
        $h .= '<tr><td><b>' . $label . '</b></td><td><input type="number" min="0" name="' . $n . '[' . $w . '_len]" value="' . ($g($w . '_len') ? (int) $g($w . '_len') : '') . '" style="width:120px"' . $dz . '></td><td><select name="' . $n . '[' . $w . '_side]" data-side="' . $w . '"' . $dz . '>';
        foreach (array('' => '—', 'N' => 'North', 'E' => 'East', 'S' => 'South', 'W' => 'West') as $k => $t) {
            $h .= '<option value="' . $k . '"' . ($k === $g($w . '_side') ? ' selected' : '') . '>' . $t . '</option>';
        }
        $h .= '</select></td><td><input type="checkbox" name="' . $n . '[' . $w . '_units]" value="1"' . ($g($w . '_units') ? ' checked' : '') . $dz . '></td></tr>';
    }
    return $h . '</tbody></table></div><div class="form" style="margin-top:14px">'
        . $ta('openings', 'Doors, windows and openings (one per line: type, wall, position from the left corner, width, height, bottom level)', "Door, wall D, 300 from left, 900 x 2100\nWindow, wall B, 1200 from left, 1200 x 1200, sill 900")
        . $ta('points', 'Service points (one per line: water, RO, drain, gas, 5A, 16A, exhaust: wall, position, height from floor)', "16A, wall B, 1800 from left, 1100 high\nDrain, wall A, 600 from left, floor level")
        . $ta('works', 'List of work (one per line: work, wall, length, height, depth, quantity)', "Base units, wall A and B, 4200, 850, 560\nWall units, wall B, 2400, 720, 320") . $ta('note', 'Note', '') . '</div></div>';
}
$page = array('title' => 'Site measurement', 'crumb' => 'Partners · ' . $j['job_no'], 'active' => can_open('partner_jobs.php') ? 'flwork' : 'mywork');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head('Site measurement · ' . $j['job_no'], $j['title'] . ' · ' . $j['who'] . ($j['order_no'] ? ' · order ' . $j['order_no'] . ' (' . $j['company'] . ')' : ''), ($s ? pill($s['status'] === 'approved' ? 'Approved' : ($s['status'] === 'submitted' ? 'Handed in' : 'Draft'), $s['status'] === 'approved' ? 'green' : ($s['status'] === 'submitted' ? 'purple' : 'amber')) : pill('Not started', 'grey'))) ?>
<?php if ($j['order_note'] !== null && $j['order_note'] !== ''): ?><div class="callout" style="border-style:solid"><b>What the client gave:</b> <?= e($j['order_note']) ?></div><?php endif; ?>
<?php if ($s && ($al = survey_alerts($s))): ?><div class="flash warn" style="margin-top:14px"><b>Site alerts:</b> <?= e(implode(' ', $al)) ?></div><?php endif; ?>
<?php if (!$edit && !in_array($j['status'], array('progress', 'accepted', 'changes'), true) && !$s): ?><div class="flash warn" style="margin-top:14px">The assignment must be accepted before the measurement is entered.</div><?php endif; ?>
  <form method="post" action="survey_action.php" id="sv"><?= csrf_field() ?><input type="hidden" name="job" value="<?= $jid ?>">
    <?= sec('1A · SITE CONDITIONS (ONCE FOR THE JOB)') ?>
    <p class="note">A · Site and building</p>
    <div class="form" style="grid-template-columns:repeat(3,1fr)"><?= $sel('building_type', 'Building type', array('', 'Apartment', 'Villa', 'Independent house', 'Office', 'Shop', 'Other'), $v('building_type')) ?><?= $sel('work_kind', 'New or renovation', array('', 'New', 'Renovation'), $v('work_kind')) ?><?= $inp('floors_total', 'Total floors', $v('floors_total') ? (int) $v('floors_total') : '', array('type' => 'number', 'min' => 0)) ?>
      <?= $inp('floor_working', 'Working floor', $v('floor_working'), array('maxlength' => 30, 'placeholder' => '3')) ?><?= $sel('lift', 'Lift', $yn, $v('lift')) ?><?= $sel('wall_type', 'Wall type', array('', 'Brick', 'Concrete block', 'AAC block', 'RCC', 'Gypsum partition', 'Other'), $v('wall_type')) ?></div>
    <p class="note" style="margin-top:14px">B · Site readiness</p>
    <div class="form" style="grid-template-columns:repeat(4,1fr)"><?php foreach (array('r_putty' => 'Putty done', 'r_flooring' => 'Flooring done', 'r_ceiling' => 'Ceiling done', 'r_power' => 'Power available', 'r_lighting' => 'Lighting', 'r_water' => 'Water', 'r_restroom' => 'Restroom', 'r_stay' => 'Accommodation') as $k => $label) {
    echo $sel($k, $label, $yn, $v($k));
} ?></div>
    <p class="note" style="margin-top:14px">C · Work and installation</p>
    <div class="form" style="grid-template-columns:repeat(4,1fr)"><?= $sel('night_work', 'Night work', $yn, $v('night_work')) ?><?= $inp('work_hours', 'Working hours', $v('work_hours'), array('maxlength' => 40, 'placeholder' => '9 am to 6 pm')) ?><?= $inp('time_limit', 'Time restriction', $v('time_limit'), array('maxlength' => 80)) ?>
      <?= $sel('truck_access', 'Truck access', array('', 'Yes', 'Restricted', 'No'), $v('truck_access')) ?><?= $sel('shutdown', 'Power shutdown', $yn, $v('shutdown')) ?><?= $inp('shutdown_date', 'Shutdown date', $v('shutdown_date'), array('type' => 'date')) ?><?= $sel('storage', 'Storage space', $yn, $v('storage')) ?></div>
    <div class="form" style="margin-top:14px"><?= $inp('note', 'D · Anything else the team should know', $v('note'), array('maxlength' => 500, 'full' => 1)) ?></div>
    <?= sec('1B · ROOMS') ?>
    <div id="svRooms"><?php
foreach ($rooms as $i => $r) {
    echo survey_room_card($r, $i, $edit, $rt, $yn);
}
if (!$rooms && $edit) {
    echo survey_room_card(null, 0, true, $rt, $yn);
} ?></div>
<?php if (!$rooms && !$edit): ?><div class="empty">No room has been entered.</div><?php endif; ?>
<?php if ($edit): ?>
    <template id="svTpl"><?= survey_room_card(null, 999, true, $rt, $yn) ?></template>
    <div class="tools" style="margin-top:12px"><button class="mini" type="button" id="svAdd">+ Add a room</button></div>
    <div class="mfoot"><a class="btn ghost" href="<?= e($back) ?>">Back</a><button class="btn" type="submit">Save the site measurement</button></div>
<?php else: ?><div class="mfoot"><a class="btn ghost" href="<?= e($back) ?>">Back</a><button class="btn ghost" type="button" onclick="window.print()">Print</button></div><?php endif; ?>
  </form>
</div>
<?php if ($edit): ?><script>
(function () {
  var box = document.getElementById('svRooms'), n = box.querySelectorAll('[data-room]').length;
  document.getElementById('svAdd').addEventListener('click', function () { var d = document.createElement('div'); d.innerHTML = document.getElementById('svTpl').innerHTML.replace(/r\[999\]/g, 'r[' + n + ']').replace('Room 1000', 'Room ' + (n + 1)); box.appendChild(d.firstElementChild); n++; });
  box.addEventListener('click', function (e) { var x = e.target.closest('[data-room-remove]'); if (x && confirm('Remove this room?')) x.closest('[data-room]').remove(); });
  // setting one wall's side fills the empty ones going round: A West, B North, C East, D South
  box.addEventListener('change', function (e) { var s = e.target.closest('[data-side]'); if (!s || !s.value) return; var order = ['a', 'b', 'c', 'd'], comp = ['W', 'N', 'E', 'S'], room = s.closest('[data-room]'), at = order.indexOf(s.dataset.side), ci = comp.indexOf(s.value);
    order.forEach(function (w, i) { var o = room.querySelector('[data-side="' + w + '"]'); if (o && !o.value) o.value = comp[(ci + i - at + 8) % 4]; }); });
})();
</script><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
