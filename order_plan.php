<?php
/**
 * Boxkart · Job Work · Order Plan
 * Tabs: Job cards, Factory floor, Production board, Stage-wise progress, Stage master, Delayed & on hold
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'jobs');
$jobs = jw_jobs();
$stages = rows('SELECT * FROM jw_stages ORDER BY sort_order');

$n = array('open' => 0, 'In progress' => 0, 'On hold' => 0, 'Delayed' => 0, 'Ready' => 0);
foreach ($jobs as $j) {
    if ($j['status'] !== 'Dispatched') {
        $n['open']++;
    }
    if (isset($n[$j['status']])) {
        $n[$j['status']]++;
    }
}

function job_table($list)
{
    $out = array();
    $hrefs = array();
    foreach ($list as $j) {
        $out[] = array(e($j['job_no']), e($j['quote_no']), e($j['client']), e($j['work_name']), qty($j['qty']) . ' ' . e($j['uom']), pill($j['cur_stage']),
            bar($j['progress'], $j['status'] === 'Delayed'), d($j['target_date']), pill($j['status']),
            $j['status'] === 'Dispatched' ? '—' : '<a class="mini go" href="job_stage.php?id=' . (int) $j['id'] . '">Update stage</a>');
        $hrefs[] = 'job_view.php?id=' . (int) $j['id'];
    }
    return tbl(array(array('t' => 'Job Card'), array('t' => 'Quotation'), array('t' => 'Client'), array('t' => 'Work Type'), array('t' => 'Qty', 'n' => 1), array('t' => 'Current stage'),
        array('t' => 'Progress'), array('t' => 'Target'), array('t' => 'Status'), array('t' => 'Action')), $out, $hrefs);
}
function stage_initials($s)
{
    $o = '';
    foreach (preg_split('/[\s\/]+/', $s) as $w) {
        $o .= mb_substr($w, 0, 1);
    }
    return mb_strtoupper(mb_substr($o, 0, 2));
}

$page = array('title' => 'Order Plan', 'crumb' => 'Job Work Management', 'active' => 'order');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Order Plan', 'A job card carries the production route from its work type. Each stage is updated with quantity completed, so progress is measured, not guessed.',
      search_box() . '<a class="btn" href="job_form.php">+ New Job Card</a><a class="btn ghost" href="order_plan.php?tab=floor">Factory floor</a>') ?>
  <?= stats(array(array('Open job cards', $n['open']), array('In progress', $n['In progress']), array('On hold', $n['On hold']), array('Delayed', $n['Delayed']), array('Ready to dispatch', $n['Ready']))) ?>
  <?= tabs('order_plan.php', array('jobs' => 'Job cards', 'floor' => 'Factory floor', 'board' => 'Production board', 'progress' => 'Stage-wise progress', 'stages' => 'Stage master',
      'late' => array('Delayed & on hold', $n['Delayed'] + $n['On hold'])), $tab) ?>

<?php if ($tab === 'floor'):
    $live = array();
    foreach ($jobs as $j) {
        if ($j['status'] !== 'Dispatched') {
            $live[] = $j;
        }
    }
    if (!$live): ?>
  <div class="empty">Nothing on the floor.</div>
<?php else: ?>
  <div class="ffgrid">
<?php foreach ($live as $j):
        $late = $j['status'] === 'Delayed' || $j['hold_reason']; ?>
    <div class="ffcard" data-go="job_view.php?id=<?= (int) $j['id'] ?>">
      <span class="tagr"><?= e($j['hold_reason'] ? 'On hold' : $j['cur_stage']) ?></span>
      <div class="id"><?= e($j['job_no']) ?> · <?= e($j['quote_no']) ?></div>
      <h4><?= e($j['client']) ?></h4>
      <div class="who"><?= e($j['work_name']) ?> · <?= qty($j['qty']) ?> <?= e($j['uom']) ?></div>
      <div class="dots">
<?php foreach ($j['stages'] as $i => $sg):
            $done = $sg['status'] === 'Completed';
            $prev_done = $i > 0 && $j['stages'][$i - 1]['status'] === 'Completed';
            if ($i): ?><span class="lnk <?= ($done || $prev_done) ? 'ok' : '' ?>"></span><?php endif; ?>
<span class="dt <?= $done ? 'ok' : ($sg['stage_name'] === $j['cur_stage'] ? 'now' : '') ?>" title="<?= e($sg['stage_name'] . ' · ' . qty($sg['done_qty']) . '/' . qty($sg['planned_qty'])) ?>"><?= $done ? '✓' : e(stage_initials($sg['stage_name'])) ?></span>
<?php endforeach; ?>
      </div>
      <div class="ffmeta" style="margin-bottom:2px"><span>Progress</span><b><?= (int) $j['progress'] ?>%</b></div>
      <div class="ffbar"><i class="<?= $late ? 'late' : '' ?>" style="width:<?= (int) $j['progress'] ?>%"></i></div>
      <div class="ffmeta"><span>👷 <?= e($j['cur'] && $j['cur']['operator'] ? $j['cur']['operator'] : '—') ?></span><span>🚚 Due <?= d($j['target_date']) ?></span><span style="color:var(--green-dark);font-weight:600">Open →</span></div>
    </div>
<?php endforeach; ?>
  </div>
<?php endif;

elseif ($tab === 'board'): ?>
  <div class="board">
<?php foreach ($stages as $s):
        $js = array();
        foreach ($jobs as $j) {
            if ($j['cur_stage'] === $s['name']) {
                $js[] = $j;
            }
        } ?>
    <div class="col"><h4><?= e($s['name']) ?><span><?= count($js) ?></span></h4>
<?php if (!$js): ?><span style="font-size:11px;color:#9aa39a">—</span><?php endif; ?>
<?php foreach ($js as $j): ?>
      <div class="card" data-go="job_view.php?id=<?= (int) $j['id'] ?>"><b><?= e($j['job_no']) ?></b><span><?= e($j['client']) ?></span><br>
        <span><?= qty($j['cur']['done_qty']) ?> / <?= qty($j['cur']['planned_qty']) ?> <?= e($j['uom']) ?> <?= $j['hold_reason'] ? '· ⚠ hold' : '' ?></span></div>
<?php endforeach; ?>
    </div>
<?php endforeach; ?>
  </div>
<?php
elseif ($tab === 'progress'):
    $out = array();
    foreach ($jobs as $j) {
        foreach ($j['stages'] as $s) {
            $out[] = array(e($j['job_no']), e($j['client']), e($s['stage_name']), qty($s['planned_qty']), qty($s['done_qty']), qty($s['planned_qty'] - $s['done_qty']),
                e($s['operator'] ? $s['operator'] : '—'), d($s['completed_on']), pill($s['status']));
        }
    }
    echo tbl(array(array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Stage'), array('t' => 'Planned', 'n' => 1), array('t' => 'Completed', 'n' => 1), array('t' => 'Pending', 'n' => 1),
        array('t' => 'Operator'), array('t' => 'Completed on'), array('t' => 'Status')), $out);

elseif ($tab === 'stages'):
    $out = array();
    foreach ($stages as $i => $s) {
        $out[] = array($i + 1, e($s['name']), e($s['default_resource']), e($s['uom']), $s['qc_gate'] ? pill('Mandatory') : '—', e($s['note']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Stage'), array('t' => 'Default resource'), array('t' => 'Measured in'), array('t' => 'QC gate'), array('t' => 'What happens here', 'w' => 1)), $out);
    echo '<p class="note" style="margin-top:10px">Stages are changed in <a href="master.php?tab=stages" style="color:var(--green-dark);font-weight:600">Master → Stage master</a>.</p>';

elseif ($tab === 'late'):
    $list = array();
    foreach ($jobs as $j) {
        if ($j['hold_reason'] || $j['status'] === 'Delayed') {
            $list[] = $j;
        }
    }
    echo job_table($list);

else:
    echo job_table($jobs);
endif; ?>

  <div class="callout"><b>Stage-wise update is the whole point:</b> a supervisor enters quantity done per stage. Progress %, delays and machine load are all derived from that one entry — nobody types a percentage.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
