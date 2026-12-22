<?php
/** Boxkart · Home › Calendar: the master calendar and a calendar for each team. Boxkart's own dates are read-only and open their page. */
require __DIR__ . '/includes/init.php';

$T = cal_teams();
$K = cal_kinds();
$team = isset($T[get('team')]) ? get('team') : '';
$view = in_array(get('view'), array('list', 'board', 'tasks'), true) ? get('view') : 'month';
$boards = cal_ready() && cal_boards_ready();
$isBoard = $view === 'board' || $view === 'tasks';
$edit = $boards && get('edit') !== '' ? row('SELECT * FROM cal_events WHERE id = ?', array((int) get('edit'))) : null;
$m = preg_match('/^\d{4}-\d{2}$/', get('m')) ? get('m') : date('Y-m');
$first = $m . '-01';
$last = date('Y-m-t', strtotime($first));
$today = date('Y-m-d');
$page = array('title' => $team === '' ? 'Master calendar' : $T[$team][0] . ' calendar', 'active' => $view === 'board' ? 'calnotes' : ($view === 'tasks' ? 'caltasks' : 'cal'));
if (!cal_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>The calendar needs its table.</b> Import database/phase68.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
// the month grid starts on the Monday on or before the 1st and ends on the Sunday on or after the last day
$gridFrom = date('Y-m-d', strtotime($first . ' -' . ((int) date('N', strtotime($first)) - 1) . ' days'));
$gridTo = date('Y-m-d', strtotime($last . ' +' . (7 - (int) date('N', strtotime($last))) . ' days'));
$from = $view === 'list' ? ($m === date('Y-m') ? date('Y-m-d', strtotime('-14 days')) : $first) : $gridFrom;
$to = $view === 'list' ? $last : $gridTo;
$all = $isBoard ? array() : cal_all($from, $to, $team);
$by = array();
foreach ($all as $e) {
    $by[$e['date']][] = $e;
}
$qs = function ($o = array()) use ($team, $view, $m) {
    $p = array_merge(array('team' => $team, 'view' => $view, 'm' => $m, 'tv' => $view === 'tasks' && get('tv') === 'table' ? 'table' : ''), $o);
    return 'calendar.php?' . http_build_query(array_filter($p, function ($v) {
        return $v !== '';
    }));
};
$chip = function ($e) use ($T, $boards, $qs) {
    $c = isset($T[$e['team']]) ? $T[$e['team']][1] : '#666';
    $t = ($e['time'] !== '' ? $e['time'] . ' ' : '') . $e['title'];
    $cls = 'cal-ev' . (!empty($e['done']) ? ' done' : '') . ($e['late'] ? ' late' : '') . ($e['own'] ? ' own' : '');
    $in = '<i style="background:' . e($c) . '"></i>' . e($t);
    if ($e['own'] && $boards) {
        $e['href'] = $qs(array('edit' => (int) $e['own'])) . '#calform';
    }
    return $e['href'] !== '' ? '<a class="' . $cls . '" href="' . e($e['href']) . '" title="' . e($e['title'] . ' · ' . $e['sub']) . '">' . $in . '</a>' : '<span class="' . $cls . '" title="' . e($e['title'] . ' · ' . $e['sub']) . '">' . $in . '</span>';
};
include __DIR__ . '/includes/header.php';
?>
<style>
.cal-top{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:10px 0 14px}.cal-top h3{margin:0 8px;font-size:18px;min-width:170px;text-align:center}
.cal-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border:1px solid var(--line);border-radius:12px;overflow:hidden;background:var(--line);gap:1px}
.cal-h{background:#f4f6f1;padding:8px 10px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6b7567}
.cal-d{background:#fff;min-height:112px;padding:6px 6px 8px;display:flex;flex-direction:column;gap:3px;min-width:0}.cal-d.out{background:#fafbf8}.cal-d.out .n{color:#b3bbaf}.cal-d.now{box-shadow:inset 0 0 0 2px var(--green)}
.cal-d .n{font-size:12.5px;font-weight:650;color:#41493f;margin-bottom:2px}
.cal-ev{display:flex;align-items:center;gap:5px;font-size:12px;line-height:1.25;padding:3px 6px;border-radius:6px;background:#f3f5f0;color:#1e241c;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cal-ev i{flex:0 0 7px;width:7px;height:7px;border-radius:50%}.cal-ev.own{background:#eef4ff}.cal-ev.late{background:#fdeeee;color:#8f2420}.cal-ev.done{opacity:.55;text-decoration:line-through}a.cal-ev:hover{background:#e6ebe1}
.cal-more{font-size:11.5px;color:#6b7567;padding:0 6px}.cal-leg{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;font-size:12.5px;color:#41493f}.cal-leg i{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:5px}
@media (max-width:820px){.cal-d{min-height:74px}.cal-ev{font-size:0;padding:4px}.cal-ev i{flex-basis:9px;width:9px;height:9px}.cal-h{font-size:9.5px;padding:6px 4px}}
</style>
<div class="panel">
  <?= panel_head($team === '' ? 'Master calendar' : $T[$team][0] . ' calendar', $team === ''
      ? 'Every team\'s activities and Boxkart\'s own dates in one place: dispatch due, loads on the road, site visits, installations, follow-ups, goods due, supplier bills, quotations about to expire and invoices due.'
      : 'The Boxkart dates that belong to this team, with its own tasks, meetings, deadlines and notes. Whatever is added here also shows in the Master calendar.') ?>
  <div class="tabs" style="margin:0 0 4px"><a class="<?= $team === '' ? 'on' : '' ?>" href="<?= e($qs(array('team' => ''))) ?>">Master</a><?php foreach ($T as $k => $t): ?><a class="<?= $team === $k ? 'on' : '' ?>" href="<?= e($qs(array('team' => $k))) ?>"><?= e($t[0]) ?></a><?php endforeach; ?></div>
  <div class="cal-top">
<?php if (!$isBoard): ?>
    <a class="btn ghost" href="<?= e($qs(array('m' => date('Y-m', strtotime($first . ' -1 month'))))) ?>" aria-label="Previous month">‹</a>
    <h3><?= e(date('F Y', strtotime($first))) ?></h3>
    <a class="btn ghost" href="<?= e($qs(array('m' => date('Y-m', strtotime($first . ' +1 month'))))) ?>" aria-label="Next month">›</a>
    <a class="btn ghost" href="<?= e($qs(array('m' => date('Y-m')))) ?>">Today</a>
<?php endif; ?>
    <span style="flex:1"></span>
    <a class="btn <?= $view === 'month' ? '' : 'ghost' ?>" href="<?= e($qs(array('view' => 'month'))) ?>">Month</a><a class="btn <?= $view === 'list' ? '' : 'ghost' ?>" href="<?= e($qs(array('view' => 'list'))) ?>">List</a><a class="btn <?= $view === 'board' ? '' : 'ghost' ?>" href="<?= e($qs(array('view' => 'board'))) ?>">Notes Board</a><a class="btn <?= $view === 'tasks' ? '' : 'ghost' ?>" href="<?= e($qs(array('view' => 'tasks'))) ?>">Task Board</a>
  </div>
<?php if ($isBoard && !$boards): ?>
  <div class="flash warn"><b>The boards need their columns.</b> Import database/phase79.sql once, then open this page again.</div>
<?php elseif ($isBoard): ?>
  <p style="margin:-4px 0 12px"><span class="sub" style="font-size:13px;display:block"><?= $view === 'board' ? 'Every entry the teams added, by status. Drag a card to another column, or open it to change it.' : 'The teams\' tasks by stage. Drag a card to the next stage, or open it to change it.' ?> Completed entries stay for 60 days.</span></p>
<?php include __DIR__ . '/includes/cal_board.php';
elseif ($view === 'month'): ?>
  <div class="cal-grid">
<?php foreach (array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun') as $dn): ?><div class="cal-h"><?= $dn ?></div><?php endforeach; ?>
<?php for ($d = $gridFrom; $d <= $gridTo; $d = date('Y-m-d', strtotime($d . ' +1 day'))):
        $ev = isset($by[$d]) ? $by[$d] : array(); ?>
    <div class="cal-d<?= substr($d, 0, 7) !== $m ? ' out' : '' ?><?= $d === $today ? ' now' : '' ?>"><span class="n"><?= (int) substr($d, 8, 2) ?></span>
<?php foreach (array_slice($ev, 0, 4) as $e) { echo $chip($e); } ?>
<?php if (count($ev) > 4): ?><a class="cal-more" href="<?= e($qs(array('view' => 'list'))) ?>#d<?= e($d) ?>">+<?= count($ev) - 4 ?> more</a><?php endif; ?>
    </div>
<?php endfor; ?>
  </div>
  <div class="cal-leg"><?php foreach ($T as $t): ?><span><i style="background:<?= e($t[1]) ?>"></i><?= e($t[0]) ?></span><?php endforeach; ?><span><i style="background:#fdeeee;border:1px solid #e3a7a3"></i>Overdue</span></div>
<?php else:
    $r = array();
    foreach ($all as $e) {
        $act = '';
        if ($e['own']) {
            $act = '<form method="post" action="calendar_action.php" style="display:flex;gap:6px">' . ($boards ? '<a class="btn ghost sm" href="' . e($qs(array('edit' => (int) $e['own']))) . '#calform">Open</a>' : '') . csrf_field() . '<input type="hidden" name="id" value="' . (int) $e['own'] . '"><input type="hidden" name="back" value="' . e($qs()) . '">'
                . ($e['kind'] !== 'note' ? '<button class="btn ghost sm" type="submit" name="do" value="' . (empty($e['done']) ? 'done' : 'undo') . '">' . (empty($e['done']) ? 'Mark done' : 'Not done') . '</button>' : '')
                . '<button class="btn ghost sm" type="submit" name="do" value="del" onclick="return confirm(\'Remove this from the calendar?\')">Remove</button></form>';
        } elseif ($e['href'] !== '') {
            $act = '<a href="' . e($e['href']) . '">Open</a>';
        }
        $r[] = array('<span id="d' . e($e['date']) . '">' . e(d($e['date'])) . '</span><span class="sub">' . e(date('D', strtotime($e['date']))) . ($e['time'] !== '' ? ' · ' . e($e['time']) : '') . '</span>',
            '<b' . (!empty($e['done']) ? ' style="text-decoration:line-through;opacity:.6"' : '') . '>' . e($e['title']) . '</b><span class="sub">' . e($e['sub']) . '</span>', pill($T[$e['team']][0], 'grey'),
            !empty($e['done']) ? pill('Done', 'green') : ($e['late'] ? pill('Overdue', 'red') : ($e['date'] === $today ? pill('Today', 'amber') : '')), $act);
    }
    echo tbl(array(array('t' => 'Date'), array('t' => 'What', 'w' => 1), array('t' => 'Team'), array('t' => ''), array('t' => '')), $r, null, 'Nothing on the calendar in this period.');
endif;

$F = $edit ? $edit : array('id' => 0, 'title' => '', 'kind' => get('kind') === 'note' || $view === 'board' ? 'note' : 'task', 'team' => $team !== '' ? $team : 'sales', 'ev_date' => $today >= $first && $today <= $last ? $today : $first, 'ev_time' => '', 'note' => '',
    'status' => get('status'), 'stage' => get('stage'), 'priority' => 'Medium', 'category' => '', 'owner' => '', 'client' => '', 'place' => '', 'dept' => '', 'work' => '', 'progress' => 0, 'ref_no' => '', 'by_name' => '');
$canEdit = !$edit || cal_can_edit($edit);
$sel = function ($name, $opts, $cur, $blank = null) {
    $h = '<select name="' . $name . '">' . ($blank !== null ? '<option value="">' . e($blank) . '</option>' : '');
    foreach ($opts as $k => $v) {
        $h .= '<option value="' . e($k) . '"' . ((string) $cur === (string) $k ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $h . '</select>';
};
?>
  <span id="calform"></span>
  <?= sec($edit ? ($edit['ref_no'] !== '' ? $edit['ref_no'] . ' · ' : '') . mb_strtoupper($edit['title']) : 'ADD TO THE CALENDAR') ?>
<?php if ($edit && !$canEdit): ?><p class="sub" style="margin:0 0 10px">Added by <?= e($edit['by_name']) ?>. Only <?= e($edit['by_name']) ?><?= $edit['owner'] !== '' && $edit['owner'] !== $edit['by_name'] ? ', ' . e($edit['owner']) : '' ?> or the office can change it.</p><?php endif; ?>
  <form method="post" action="calendar_action.php" class="form" style="max-width:860px" id="calF"><?= csrf_field() ?><input type="hidden" name="do" value="<?= $edit ? 'save' : 'add' ?>"><input type="hidden" name="id" value="<?= (int) $F['id'] ?>"><input type="hidden" name="back" value="<?= e($qs()) ?>">
   <fieldset style="border:0;padding:0;margin:0;display:contents"<?= $canEdit ? '' : ' disabled' ?>>
    <div class="f full"><label>What</label><input name="title" maxlength="160" value="<?= e($F['title']) ?>" placeholder="e.g. Call the laminate supplier about the shade card" required></div>
    <div class="f"><label>Kind</label><?= $sel('kind', $K, $F['kind']) ?></div>
    <div class="f"><label>Team</label><?= $sel('team', array_map(function ($t) { return $t[0]; }, $T), $F['team']) ?></div>
    <div class="f"><label><span data-k="task">Due date</span><span data-k="other">Date</span></label><input type="date" name="ev_date" value="<?= e($F['ev_date']) ?>" required></div>
    <div class="f"><label>Time (optional)</label><input type="time" name="ev_time" value="<?= e($F['ev_time']) ?>"></div>
<?php if ($boards): ?>
    <div class="f" data-k="task"><label>Stage</label><?= $sel('stage', array_map(function ($t) { return $t[0]; }, cal_stages()), $F['stage'] !== '' ? $F['stage'] : 'assigned') ?></div>
    <div class="f" data-k="other"><label>Status</label><?= $sel('status', array_map(function ($t) { return $t[0]; }, cal_statuses()), $F['status'] !== '' ? $F['status'] : 'scheduled') ?></div>
    <div class="f"><label>Priority</label><?= $sel('priority', array_combine(array_keys(cal_priorities()), array_keys(cal_priorities())), $F['priority']) ?></div>
    <div class="f"><label><span data-k="task">Assigned to</span><span data-k="other">Owner</span></label><input name="owner" maxlength="80" list="calWho" value="<?= e($F['owner']) ?>"><datalist id="calWho"><?php foreach (rows('SELECT name FROM users WHERE is_active = 1 ORDER BY name') as $u): ?><option value="<?= e($u['name']) ?>"><?php endforeach; ?></datalist></div>
    <div class="f"><label>Category</label><?= $sel('category', array_combine(cal_categories(), cal_categories()), $F['category'], '—') ?></div>
    <div class="f"><label><span data-k="task">Project / site</span><span data-k="other">Client</span></label><input name="client" maxlength="120" value="<?= e($F['client']) ?>"></div>
    <div class="f"><label><span data-k="task">Room</span><span data-k="other">Location</span></label><input name="place" maxlength="80" value="<?= e($F['place']) ?>"></div>
    <div class="f" data-k="task"><label>Department</label><?= $sel('dept', array_combine(array_keys(cal_depts()), array_keys(cal_depts())), $F['dept'], '—') ?></div>
    <div class="f" data-k="task"><label>List of work</label><input name="work" maxlength="120" value="<?= e($F['work']) ?>" placeholder="e.g. Kitchen carcass fitting"></div>
    <div class="f" data-k="task"><label>Progress %</label><input type="number" name="progress" min="0" max="100" step="5" value="<?= (int) $F['progress'] ?>"></div>
<?php endif; ?>
    <div class="f full"><label>Note</label><input name="note" maxlength="300" value="<?= e($F['note']) ?>"></div>
    <div class="f full" style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn" type="submit"><?= $edit ? 'Save' : 'Add' ?></button>
<?php if ($edit): ?><a class="btn ghost" href="<?= e($qs()) ?>">Close</a><button class="btn ghost" type="submit" name="do" value="del" formnovalidate onclick="return confirm('Remove this from the calendar?')">Remove</button><span class="sub" style="align-self:center">Added by <?= e($edit['by_name']) ?> on <?= e(d($edit['created_at'])) ?><?= $edit['done_at'] ? ' · completed by ' . e($edit['done_by']) . ' on ' . e(d($edit['done_at'])) : '' ?></span><?php endif; ?></div>
   </fieldset>
  </form>
  <script>
  (function () { var f = document.getElementById('calF'), k = f.elements.kind; function show() { var t = k.value === 'task'; f.querySelectorAll('[data-k]').forEach(function (el) { var on = (el.dataset.k === 'task') === t; el.style.display = on ? '' : 'none'; el.querySelectorAll('select,input').forEach(function (i) { i.disabled = !on; }); }); } k.addEventListener('change', show); show(); })();
  </script>
</div>
<?php include __DIR__ . '/includes/footer.php';
