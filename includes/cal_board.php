<?php
/**
 * Boxkart · Calendar · the Notes Board (every team entry by status) and the Task Board (tasks by stage,
 * with the summary, today's schedule, department productivity and the coming deadlines), as in the HTML's Activity Calendar.
 * Included by calendar.php: $view, $team, $T (teams), $qs, $today.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
$S = cal_statuses();
$G = cal_stages();
$P = cal_priorities();
$D = cal_depts();
$isT = $view === 'tasks';
$items = cal_board_items($team, $isT ? 'task' : '');
$find = trim(get('q'));
$ini = function ($n) {
    $n = trim(preg_replace('/^(Mr\.|Mrs\.|Ms\.)\s*/', '', $n));
    $o = '';
    foreach (array_slice(preg_split('/\s+/', $n), 0, 2) as $w) {
        $o .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $o;
};
$card = function ($e) use ($T, $P, $G, $S, $qs, $isT, $ini) {
    $due = cal_due($e);
    $pri = isset($P[$e['priority']]) ? $P[$e['priority']] : $P['Medium'];
    $can = cal_can_edit($e);
    $h = '<div class="kb-card"' . ($can ? ' draggable="true"' : '') . ' data-id="' . (int) $e['id'] . '"><a class="kb-t" href="' . e($qs(array('edit' => (int) $e['id']))) . '#calform">' . e($e['title']) . '</a>'
        . '<span class="kb-pri" style="color:' . $pri[0] . ';background:' . $pri[1] . '">' . e($e['priority']) . '</span>';
    $meta = array();
    if ($e['ref_no'] !== '') {
        $meta[] = '<b>' . e($e['ref_no']) . '</b>';
    } elseif (!$isT) {
        $K = cal_kinds();
        $meta[] = e(isset($K[$e['kind']]) ? $K[$e['kind']] : $e['kind']);
    }
    foreach (array($isT ? $e['dept'] : $e['category'], $e['client'], $e['place']) as $x) {
        if ($x !== '') {
            $meta[] = e($x);
        }
    }
    $h .= '<div class="kb-m">' . implode(' · ', $meta) . '</div>';
    if ($isT && $e['work'] !== '') {
        $h .= '<div class="kb-m">' . e($e['work']) . '</div>';
    }
    if ($e['kind'] === 'task') {
        $h .= '<div class="kb-bar"><i style="width:' . (int) $e['progress'] . '%"></i></div>';
    }
    $h .= '<div class="kb-f"><span>' . ($e['owner'] !== '' ? '<i class="kb-av">' . e($ini($e['owner'])) . '</i>' . e($e['owner']) : '<i class="kb-dot" style="background:' . e($T[$e['team']][1]) . '"></i>' . e($T[$e['team']][0])) . '</span>'
        . '<span class="kb-due' . ($due[1] ? ' late' : '') . '">' . e($due[0] === 'Done' ? 'Done' : d($e['ev_date']) . ($due[0] === 'Overdue' || $due[0] === 'Today' ? ' · ' . $due[0] : '')) . '</span></div>';
    if ($can) {
        $cols = $isT ? $G : $S;
        $cur = $isT ? $e['stage'] : $e['status'];
        $h .= '<form method="post" action="calendar_action.php" class="kb-mv">' . csrf_field() . '<input type="hidden" name="do" value="move"><input type="hidden" name="id" value="' . (int) $e['id'] . '"><input type="hidden" name="back" value="' . e($qs()) . '"><label class="sr">Move ' . e($e['title']) . ' to</label><select name="to" onchange="this.form.submit()">';
        foreach ($cols as $k => $c) {
            $h .= '<option value="' . $k . '"' . ($k === $cur ? ' selected' : '') . '>' . ($k === $cur ? '' : 'Move to: ') . e($c[0]) . '</option>';
        }
        $h .= '</select></form>';
    }
    return $h . '</div>';
};
$board = function ($cols, $field, $list, $addLabel, $addKey) use ($card, $qs) {
    echo '<div class="kb" data-back="' . e($qs()) . '">';
    foreach ($cols as $k => $c) {
        $in = array_values(array_filter($list, function ($e) use ($k, $field) {
            return ($e[$field] !== '' ? $e[$field] : ($field === 'stage' ? 'assigned' : 'scheduled')) === $k;
        }));
        echo '<div class="kb-col" data-to="' . $k . '" style="border-top-color:' . $c[1] . '"><div class="kb-h"><span><i style="background:' . $c[1] . '"></i>' . e($c[0]) . '</span><b style="color:' . $c[1] . '">' . count($in) . '</b></div><div class="kb-cards">';
        foreach ($in as $e) {
            echo $card($e);
        }
        if (!$in) {
            echo '<div class="kb-none">—</div>';
        }
        echo '<a class="kb-add" href="' . e($qs(array($addKey => $k, 'kind' => $addKey === 'stage' ? 'task' : 'note'))) . '#calform">+ ' . $addLabel . '</a></div></div>';
    }
    echo '</div>';
};
?>
<style>
.kb{display:flex;gap:12px;overflow-x:auto;padding-bottom:8px;align-items:flex-start}.kb-col{flex:1 0 220px;min-width:220px;background:#f6f7f3;border:1px solid var(--line);border-top:3px solid #888;border-radius:10px;padding:10px}.kb-col.over{background:#eaf2e4;outline:2px dashed var(--green)}
.kb-h{display:flex;justify-content:space-between;align-items:center;font-size:12.5px;font-weight:700;color:#334155;margin-bottom:8px}.kb-h span{display:flex;align-items:center;gap:6px}.kb-h i{width:8px;height:8px;border-radius:50%}.kb-h b{font-size:11.5px;background:#fff;border-radius:9px;padding:1px 8px}
.kb-cards{display:flex;flex-direction:column;gap:8px;min-height:40px}.kb-card{background:#fff;border:1px solid var(--line);border-radius:8px;padding:9px 10px;box-shadow:0 1px 2px rgba(20,30,15,.05);position:relative}.kb-card[draggable=true]{cursor:grab}.kb-card.drag{opacity:.4}
.kb-t{display:block;font-size:13px;font-weight:650;color:#1e241c;text-decoration:none;padding-right:58px;line-height:1.3}.kb-t:hover{text-decoration:underline}.kb-pri{position:absolute;right:8px;top:8px;font-size:10.5px;font-weight:700;border-radius:6px;padding:1px 6px}
.kb-m{font-size:11.5px;color:#64748b;margin-top:4px}.kb-bar{height:5px;border-radius:3px;background:#eef0ec;margin-top:8px;overflow:hidden}.kb-bar i{display:block;height:100%;background:var(--green)}
.kb-f{display:flex;justify-content:space-between;gap:8px;align-items:center;font-size:11.5px;color:#64748b;margin-top:8px}.kb-f span:first-child{display:flex;align-items:center;gap:5px;min-width:0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}.kb-av{font-style:normal;flex:0 0 20px;width:20px;height:20px;border-radius:50%;background:#e3ecdc;color:#2c5a1e;font-size:9.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}.kb-dot{flex:0 0 8px;width:8px;height:8px;border-radius:50%}
.kb-due{white-space:nowrap}.kb-due.late{color:#b42318;font-weight:700}.kb-mv{margin-top:8px}.kb-mv select{width:100%;font-size:12px;padding:4px 6px}.kb-none{font-size:12px;color:#a3ab9f;text-align:center;padding:6px 0}.kb-add{font-size:12.5px;color:var(--green-dark);text-decoration:none;padding:6px 2px}.kb-add:hover{text-decoration:underline}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.tk-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:14px}.tk-sum div{border:1px solid var(--line);border-radius:10px;padding:12px;background:#fff}.tk-sum span{font-size:12px;color:#64748b;font-weight:600}.tk-sum b{display:block;font-size:24px;margin:4px 0 0}.tk-sum small{font-size:11px;color:#94a3b8}
.tk-split{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:14px;align-items:start}.tk-rail{display:flex;flex-direction:column;gap:12px}.tk-p{border:1px solid var(--line);border-radius:10px;padding:12px;background:#fff}.tk-p h4{margin:0 0 10px;font-size:13.5px}.tk-p .r{display:flex;justify-content:space-between;gap:8px;font-size:12px;color:#475569;padding:4px 0}.tk-p .r i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:6px}
.tk-tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px}.tk-tools form{margin-left:auto;display:flex;gap:6px}
@media (max-width:980px){.tk-split{grid-template-columns:1fr}}
</style>
<?php if (!$isT):
    $board($S, 'status', $items, 'Add note', 'status');
else:
    $cnt = array_fill_keys(array_keys($G), 0);
    $over = 0;
    $tod = 0;
    $depts = array();
    foreach ($items as $e) {
        $cnt[isset($G[$e['stage']]) ? $e['stage'] : 'assigned']++;
        $du = cal_due($e);
        $over += $du[0] === 'Overdue' ? 1 : 0;
        $tod += $du[0] === 'Today' ? 1 : 0;
        if ($e['dept'] !== '') {
            $depts[$e['dept']] = 1;
        }
    }
    $tv = get('tv') === 'table' ? 'table' : 'board';
    $tab = in_array(get('tt'), array('Overdue', 'Upcoming', 'Completed'), true) ? get('tt') : 'All';
    $sum = array(array('Total Tasks', count($items), 'All tasks'), array('In Progress', $cnt['progress'], 'Active now'), array('Waiting Material', $cnt['material'], 'Material pending'), array('QC Review', $cnt['qc'], 'Under review'),
        array('Completed', $cnt['completed'], 'Done'), array('Overdue', $over, 'Past due'), array('Today', $tod, 'Due today'), array('Departments', count($depts), 'With tasks')); ?>
  <div class="tk-sum"><?php foreach ($sum as $x): ?><div><span><?= e($x[0]) ?></span><b><?= (int) $x[1] ?></b><small><?= e($x[2]) ?></small></div><?php endforeach; ?></div>
  <div class="tk-split"><div style="min-width:0">
    <div class="tk-tools"><a class="btn sm <?= $tv === 'board' ? '' : 'ghost' ?>" href="<?= e($qs(array('tv' => ''))) ?>">Kanban View</a><a class="btn sm <?= $tv === 'table' ? '' : 'ghost' ?>" href="<?= e($qs(array('tv' => 'table'))) ?>">Table View</a>
      <form method="get" action="calendar.php"><input type="hidden" name="view" value="tasks"><input type="hidden" name="tv" value="table"><?php if ($team !== ''): ?><input type="hidden" name="team" value="<?= e($team) ?>"><?php endif; ?><input name="q" value="<?= e($find) ?>" placeholder="Search tasks…" aria-label="Search tasks" style="max-width:200px"><button class="btn ghost sm" type="submit">Search</button></form></div>
<?php if ($tv === 'board'):
        $board($G, 'stage', $items, 'Add task', 'stage');
    else:
        $list = array_values(array_filter($items, function ($e) use ($tab, $find) {
            $du = cal_due($e);
            if ($tab === 'Overdue' && $du[0] !== 'Overdue') {
                return false;
            }
            if ($tab === 'Completed' && $e['stage'] !== 'completed') {
                return false;
            }
            if ($tab === 'Upcoming' && !preg_match('/Left|Today/', $du[0])) {
                return false;
            }
            return $find === '' || mb_stripos($e['title'] . ' ' . $e['client'] . ' ' . $e['owner'] . ' ' . $e['ref_no'], $find) !== false;
        })); ?>
    <div class="tabs" style="margin:0 0 6px"><?php foreach (array('All', 'Overdue', 'Upcoming', 'Completed') as $t): ?><a class="<?= $tab === $t ? 'on' : '' ?>" href="<?= e($qs(array('tv' => 'table', 'tt' => $t === 'All' ? '' : $t, 'q' => $find))) ?>"><?= $t ?> Tasks</a><?php endforeach; ?></div>
<?php   $r = array();
        $hr = array();
        foreach ($list as $e) {
            $du = cal_due($e);
            $g = isset($G[$e['stage']]) ? $G[$e['stage']] : $G['assigned'];
            $pri = isset($P[$e['priority']]) ? $P[$e['priority']] : $P['Medium'];
            $r[] = array('<b>' . e($e['ref_no'] !== '' ? $e['ref_no'] : '—') . '</b>', e($e['client'] !== '' ? $e['client'] : '—'), e($e['place'] !== '' ? $e['place'] : '—'), e($e['work'] !== '' ? $e['work'] : '—'), e($e['dept'] !== '' ? $e['dept'] : '—'), '<b>' . e($e['title']) . '</b>', e($e['owner'] !== '' ? $e['owner'] : '—'),
                '<span class="kb-pri" style="position:static;color:' . $pri[0] . ';background:' . $pri[1] . '">' . e($e['priority']) . '</span>', e(d($e['ev_date'])) . '<span class="sub"' . ($du[1] ? ' style="color:#b42318;font-weight:700"' : '') . '>' . e($du[0]) . '</span>', (int) $e['progress'] . '%',
                '<span style="color:' . $g[1] . ';font-weight:650">' . e($g[0]) . '</span>');
            $hr[] = $qs(array('tv' => 'table', 'edit' => (int) $e['id'])) . '#calform';
        }
        echo tbl(array(array('t' => 'Task ID'), array('t' => 'Project / Site'), array('t' => 'Room'), array('t' => 'List of Work'), array('t' => 'Department'), array('t' => 'Task Title', 'w' => 1), array('t' => 'Assigned To'), array('t' => 'Priority'), array('t' => 'Due Date'), array('t' => 'Progress', 'n' => 1), array('t' => 'Stage')), $r, $hr, 'No tasks match.');
    endif; ?>
  </div><div class="tk-rail">
    <div class="tk-p"><h4>Task Summary</h4><?php foreach ($G as $k => $g): ?><div class="r"><span><i style="background:<?= $g[1] ?>"></i><?= e($g[0]) ?></span><b><?= $cnt[$k] ?></b></div><?php endforeach; ?></div>
    <div class="tk-p"><h4>Today's Schedule</h4><?php $n = 0; foreach ($items as $e): if ($e['ev_date'] !== $today) { continue; } $n++; ?><div class="r"><span><b><?= e($e['ev_time'] !== '' ? $e['ev_time'] : 'All day') ?></b> · <?= e($e['title']) ?><?= $e['client'] . $e['place'] !== '' ? '<br><small style="color:#94a3b8">' . e(implode(' - ', array_filter(array($e['client'], $e['place'])))) . '</small>' : '' ?></span></div><?php endforeach; if (!$n): ?><div class="r">No tasks today.</div><?php endif; ?></div>
    <div class="tk-p"><h4>Team Productivity</h4><small style="display:block;color:#94a3b8;margin:-6px 0 8px;font-size:11px">Tasks completed in each department</small><?php foreach ($D as $dn => $dc):
        $tot = 0; $dn2 = 0;
        foreach ($items as $e) { if ($e['dept'] === $dn) { $tot++; $dn2 += $e['stage'] === 'completed' ? 1 : 0; } }
        $pc = $tot ? (int) round($dn2 / $tot * 100) : 0; ?><div class="r"><span><?= e($dn) ?></span><b><?= $tot ? $pc . '% · ' . $dn2 . '/' . $tot : '—' ?></b></div><div class="kb-bar" style="margin:0 0 6px"><i style="width:<?= $pc ?>%;background:<?= $dc ?>"></i></div><?php endforeach; ?></div>
    <div class="tk-p"><h4>Upcoming Deadlines</h4><?php $n = 0; foreach ($items as $e): $du = cal_due($e); if ($du[0] === 'Done' || $n >= 5) { continue; } $n++; ?><div class="r"><span><?= e(($e['client'] !== '' ? $e['client'] . ' — ' : '') . $e['title']) ?></span><b style="white-space:nowrap;color:<?= $du[1] ? '#ef4444' : '#f59e0b' ?>"><?= e($du[0]) ?></b></div><?php endforeach; if (!$n): ?><div class="r">No upcoming deadlines.</div><?php endif; ?></div>
  </div></div>
<?php endif; ?>
<script>
/* drag a card to another column: the server checks and saves it, then the board is drawn again */
(function () {
  var csrf = <?= json_encode(csrf_token()) ?>, id = null;
  document.querySelectorAll('.kb-card[draggable=true]').forEach(function (c) {
    c.addEventListener('dragstart', function (e) { id = c.dataset.id; c.classList.add('drag'); try { e.dataTransfer.setData('text/plain', id); e.dataTransfer.effectAllowed = 'move'; } catch (x) {} });
    c.addEventListener('dragend', function () { id = null; c.classList.remove('drag'); });
  });
  document.querySelectorAll('.kb-col').forEach(function (col) {
    col.addEventListener('dragover', function (e) { if (id) { e.preventDefault(); col.classList.add('over'); } });
    col.addEventListener('dragleave', function () { col.classList.remove('over'); });
    col.addEventListener('drop', function (e) {
      e.preventDefault(); col.classList.remove('over'); if (!id) return;
      var card = document.querySelector('.kb-card[data-id="' + id + '"]'); if (card && card.closest('.kb-col') === col) return;
      var f = new URLSearchParams(); f.append('_csrf', csrf); f.append('do', 'move'); f.append('ajax', '1'); f.append('id', id); f.append('to', col.dataset.to);
      fetch('calendar_action.php', { method: 'POST', credentials: 'same-origin', body: f }).then(function (r) { return r.json(); }).then(function (j) { if (j.ok) location.reload(); else alert(j.msg); }).catch(function () { alert('Not saved. Check your connection.'); });
    });
  });
})();
</script>
