<?php
/**
 * Boxkart · Job Work · Leads
 * Tabs: All leads, Today follow-up, Stage board, SLA breaches, Closed, Stage definitions, Funnel
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'all');
$stage_filter = get('stage');
$leads = jw_leads();
$stages = jw_lead_stages();

$open = $won = $lost = $breach = $due = 0;
$pipeline = 0;
foreach ($leads as $l) {
    if ($l['stage'] === 'Won') {
        $won++;
    } elseif ($l['stage'] === 'Lost') {
        $lost++;
    } else {
        $open++;
        $pipeline += $l['val'];
    }
    if ($l['breach']) {
        $breach++;
    }
    if ($l['due']) {
        $due++;
    }
}

/** The lead table used by four of the tabs. */
function lead_table($list)
{
    $cols = array(array('t' => 'Lead No.'), array('t' => 'Name'), array('t' => 'Company'), array('t' => 'Work Type'), array('t' => 'Value', 'n' => 1), array('t' => 'Stage'),
        array('t' => 'Days in stage', 'n' => 1), array('t' => 'SLA'), array('t' => 'Follow-up owner'), array('t' => 'Next step'), array('t' => 'Action'));
    $out = array();
    $hrefs = array();
    foreach ($list as $l) {
        $next = jw_next_lead_stage($l['stage']);
        $step = $l['closed'] ? e($l['stage'] === 'Lost' ? ($l['loss_reason'] ? $l['loss_reason'] : 'Lost') : 'Converted') : e($next ? $next['name'] : '—');
        if ($l['due']) {
            $step .= '<span class="sub" style="color:#9a6a10">follow up today</span>';
        }
        $co = e($l['company'] ? $l['company'] : '—');
        if ($l['client_id']) {
            $co .= '<span class="sub" style="color:var(--green-dark)">Client</span>';
        }
        if ($l['location_link']) {
            $co .= ' <a href="' . e($l['location_link']) . '" target="_blank" rel="noopener" title="Location link">📍</a>';
        }
        $act = '<a class="mini" href="lead_form.php?id=' . (int) $l['id'] . '">Edit</a>';
        if (!$l['closed']) {
            $act .= ' <a class="mini go" href="lead_advance.php?id=' . (int) $l['id'] . '">Advance</a>';
            if (!$l['client_id']) {
                $act .= ' <a class="mini" href="lead_convert.php?id=' . (int) $l['id'] . '">To client</a>';
            }
        }
        $out[] = array(e($l['lead_no']), e($l['name']) . '<span class="sub">' . e($l['phone']) . '</span>', $co, e($l['work'] ? $l['work'] : '—'),
            $l['val'] > 0 ? money($l['val']) : '—', pill($l['stage']), (int) $l['days'],
            $l['closed'] ? '—' : ($l['breach'] ? pill('Breach') : pill('On track')), e($l['owner'] ? $l['owner'] : '—'), $step, $act);
        $hrefs[] = 'lead_view.php?id=' . (int) $l['id'];
    }
    return tbl($cols, $out, $hrefs);
}

$page = array('title' => 'Leads', 'crumb' => 'Job Work Management', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Leads', 'Eight defined stages, each with an entry rule and an SLA. A lead can only move one stage at a time, and the stage decides what the owner must do next.',
      search_box() . '<a class="btn" href="lead_form.php">+ New Lead</a><a class="btn ghost" href="lead_import.php">Import (template)</a><a class="btn ghost" href="lead_export.php">Export</a>') ?>
  <?= stats(array(array('Today follow-up', $due), array('Open leads', $open), array('SLA breached', $breach),
      array('Pipeline', '₹' . number_format($pipeline / 100000, 1) . ' L'), array('Won', $won), array('Lost', $lost))) ?>
  <?= tabs('leads.php', array('all' => 'All leads', 'today' => array('Today follow-up', $due), 'board' => 'Stage board', 'sla' => array('SLA breaches', $breach),
      'closed' => 'Closed', 'defs' => 'Stage definitions', 'funnel' => 'Funnel'), $tab) ?>

<?php if ($tab === 'all'): ?>
  <form class="tools" method="get" action="leads.php" style="margin-top:14px">
    <input type="hidden" name="tab" value="all">
    <span class="note">Filter by stage</span>
    <select class="search" style="width:180px" name="stage" data-autosubmit>
      <option value="">All stages</option>
<?php foreach ($stages as $s): ?>
      <option value="<?= e($s['name']) ?>"<?= $s['name'] === $stage_filter ? ' selected' : '' ?>><?= e($s['name']) ?></option>
<?php endforeach; ?>
    </select>
  </form>
<?php
    $list = array();
    foreach ($leads as $l) {
        if ($stage_filter === '' || $l['stage'] === $stage_filter) {
            $list[] = $l;
        }
    }
    echo lead_table($list);

elseif ($tab === 'today'):
    $list = array();
    foreach ($leads as $l) {
        if ($l['due']) {
            $list[] = $l;
        }
    }
    echo lead_table($list);

elseif ($tab === 'board'): ?>
  <div class="board">
<?php foreach ($stages as $s):
        if ($s['name'] === 'Lost') {
            continue;
        }
        $ls = array();
        foreach ($leads as $l) {
            if ($l['stage'] === $s['name']) {
                $ls[] = $l;
            }
        } ?>
    <div class="col"><h4><?= e($s['name']) ?><span><?= count($ls) ?></span></h4>
<?php if (!$ls): ?><span style="font-size:11px;color:#9aa39a">—</span><?php endif; ?>
<?php foreach ($ls as $l): ?>
      <div class="card" data-go="lead_view.php?id=<?= (int) $l['id'] ?>"><b><?= e($l['company'] ? $l['company'] : $l['name']) ?></b><span><?= e($l['work']) ?> · <?= money($l['val']) ?></span><br><span><?= (int) $l['days'] ?>d <?= $l['breach'] ? '· ⚠ SLA' : '' ?></span></div>
<?php endforeach; ?>
    </div>
<?php endforeach; ?>
  </div>
<?php
elseif ($tab === 'sla'):
    $list = array();
    foreach ($leads as $l) {
        if ($l['breach']) {
            $list[] = $l;
        }
    }
    echo lead_table($list);

elseif ($tab === 'closed'):
    $list = array();
    foreach ($leads as $l) {
        if ($l['closed']) {
            $list[] = $l;
        }
    }
    echo lead_table($list);

elseif ($tab === 'defs'):
    $out = array();
    foreach ($stages as $s) {
        $out[] = array((int) $s['seq'], pill($s['name']), e($s['meaning']), e($s['entry_rule']), e($s['exit_action']), e($s['sla_text']), e($s['owner_role']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Stage'), array('t' => 'What it means', 'w' => 1), array('t' => 'Entry criteria', 'w' => 1),
        array('t' => 'Exit action', 'w' => 1), array('t' => 'SLA'), array('t' => 'Owner')), $out);
    echo '<p class="note" style="margin-top:10px">The entry rule, SLA and owner of each stage are changed in <a href="master.php?tab=lstages" style="color:var(--green-dark);font-weight:600">Master → Lead stage master</a>.</p>';

else: // funnel
    $tot = count($leads);
    $out = array();
    foreach ($stages as $s) {
        $n = 0;
        $v = 0;
        $dsum = 0;
        foreach ($leads as $l) {
            if ($l['stage'] === $s['name']) {
                $n++;
                $v += $l['val'];
                $dsum += $l['days'];
            }
        }
        $out[] = array(pill($s['name']), $n, money($v), bar($tot ? $n / $tot * 100 : 0), $n ? (int) round($dsum / $n) : 0);
    }
    echo tbl(array(array('t' => 'Stage'), array('t' => 'Leads', 'n' => 1), array('t' => 'Value', 'n' => 1), array('t' => 'Share'), array('t' => 'Avg. days in stage', 'n' => 1)), $out);
endif; ?>

  <div class="callout"><b>Import obeys the same rules as the screen:</b> a bulk row cannot move a lead backwards, skip straight to Won or Lost, or use a work type that is not in the master. <b>Stages move forward one step at a time</b> and each has a required field — no quotation number, no “Quoted”; no loss reason, no “Lost”. That is what makes the funnel report trustworthy.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
