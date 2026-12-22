<?php
/** Boxkart · Job Work · Lead desk: pipeline value and forecast, capture inbox, scored lead views, next steps and round-robin sharing */
require __DIR__ . '/includes/init.php';

$all = lead_desk_rows();
$k = array('pipe' => 0, 'fore' => 0, 'risk' => 0, 'won' => 0, 'lost' => 0, 'today' => 0, 'sla' => 0, 'nonext' => 0, 'stuck' => 0, 'work' => 0, 'hold' => 0, 'unowned' => 0);
foreach ($all as $l) {
    if ($l['stage'] === 'Won') {
        $k['won']++;
    } elseif ($l['stage'] === 'Lost') {
        $k['lost']++;
    } elseif ($l['on_hold']) {
        $k['hold']++;
    } else {
        $k['work']++;
        $k['pipe'] += $l['val'];
        $k['fore'] += $l['val'] * $l['win_pct'] / 100;
        $k['risk'] += $l['no_next'] || $l['overdue'] ? $l['val'] : 0;
        $k['today'] += $l['today'] || $l['overdue'] ? 1 : 0;
        $k['sla'] += $l['breach'] ? 1 : 0;
        $k['nonext'] += $l['no_next'] ? 1 : 0;
        $k['stuck'] += $l['stuck'] ? 1 : 0;
        $k['unowned'] += $l['owner_id'] ? 0 : 1;
    }
}
$closed = $k['won'] + $k['lost'];
$win = $closed ? (int) round($k['won'] / $closed * 100) : 0;
$tab = get('tab', 'work');
$views = array('work' => array('Workable', $k['work']), 'next' => array('Needs a next step', $k['nonext']), 'due' => array('Due today or late', $k['today']), 'sla' => array('SLA breached', $k['sla']),
    'stuck' => array('Untouched', $k['stuck']), 'hold' => array('On hold', $k['hold']), 'won' => array('Won', $k['won']), 'lost' => array('Lost', $k['lost']), 'all' => array('Everything', count($all)));
if (!isset($views[$tab])) {
    $tab = 'work';
}
$list = array();
foreach ($all as $l) {
    $in = $tab === 'all' || ($tab === 'work' && $l['workable']) || ($tab === 'next' && $l['no_next']) || ($tab === 'due' && ($l['today'] || $l['overdue'])) || ($tab === 'sla' && $l['breach'] && $l['workable'])
        || ($tab === 'stuck' && $l['stuck']) || ($tab === 'hold' && $l['on_hold'] && !$l['closed']) || ($tab === 'won' && $l['stage'] === 'Won') || ($tab === 'lost' && $l['stage'] === 'Lost');
    if ($in) {
        $list[] = $l;
    }
}
usort($list, function ($a, $b) {
    return $b['score'] - $a['score'];
});
$inbox = rows("SELECT * FROM login_requests WHERE lead_id IS NULL AND lead_skip = 0 AND status <> 'Rejected' AND client_id IS NULL ORDER BY id DESC LIMIT 50");
$mt = sales_master(date('Y-m'));

if (get('export')) {
    $data = array();
    foreach ($list as $l) {
        $data[] = array($l['lead_no'], $l['name'], $l['company'], $l['phone'], $l['stage'], $l['score'], (float) $l['val'], $l['idle'], $l['next_followup'], $l['owner'], $l['source']);
    }
    csv_download('lead-desk-' . $tab . '.csv', array('Lead', 'Contact', 'Company', 'Phone', 'Stage', 'Score', 'Deal value', 'Idle days', 'Next step', 'Owner', 'Source'), $data);
}
$page = array('title' => 'Lead desk', 'crumb' => 'Job Work Management', 'active' => 'leaddesk');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Lead desk', 'The pipeline in money, who needs a call today and which leads have no next step. Leads are sorted by score, highest first.', '<a class="btn ghost" href="lead_desk.php?tab=' . e($tab) . '&export=1">Export</a><a class="btn" href="lead_form.php">+ New lead</a>') ?>
  <?= stats(array(array('Open pipeline', money_short($k['pipe'])), array('Weighted forecast', money_short($k['fore'])), array('Win rate', $win . '%'), array('Due today or late', $k['today']),
      array('SLA breaches', $k['sla']), array('No next step', $k['nonext']), array('Untouched over ' . (int) setting('lead_idle_days', 14) . ' days', $k['stuck']))) ?>
  <p class="note" style="margin-top:10px"><?= $k['work'] ?> workable leads · <?= $k['won'] ?> won and <?= $k['lost'] ?> lost so far · <?= e(money($k['risk'])) ?> of the pipeline has no booked next step<?php
if ($mt && $mt['target'] > 0): ?> · the forecast is <?= sales_pct($k['fore'], $mt['target']) ?>% of this month's target of <?= e(money($mt['target'])) ?><?php endif; ?>.</p>

<?php if ($inbox): ?>
  <?= sec('CAPTURE INBOX · ' . count($inbox) . ' FROM THE WEBSITE') ?>
<?php $out = array();
    foreach ($inbox as $r) {
        $out[] = array('<b>' . e($r['firm']) . '</b><span class="sub">' . e($r['contact']) . ' · ' . e($r['phone']) . '</span>', e($r['city']) . '<span class="sub">' . e($r['trade']) . '</span>', e($r['note'] !== '' ? $r['note'] : '—'), d($r['created_at']),
            post_button('lead_desk_action.php', array('do' => 'inbox_take', 'rid' => $r['id']), 'Make a lead', 'mini go') . ' ' . post_button('lead_desk_action.php', array('do' => 'inbox_skip', 'rid' => $r['id']), 'Dismiss', 'mini', 'Dismiss this from the inbox? The login request itself stays.'));
    }
    echo tbl(array(array('t' => 'Firm'), array('t' => 'City'), array('t' => 'Note', 'w' => 1), array('t' => 'Came in'), array('t' => '')), $out); ?>
<?php endif; ?>

  <?= tabs('lead_desk.php', $views, $tab) ?>
  <form method="post" action="lead_desk_action.php" id="ld"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>">
<?php if (!in_array($tab, array('won', 'lost'), true)): ?>
    <div class="tools" style="margin:12px 0;flex-wrap:wrap;gap:8px"><input type="date" name="next_date" min="<?= today() ?>" style="width:160px;border:1px solid var(--line-2);border-radius:8px;padding:7px 9px;font:inherit"><input name="next_note" maxlength="200" placeholder="Next step: call, visit, send quote" style="width:260px;border:1px solid var(--line-2);border-radius:8px;padding:7px 9px;font:inherit">
      <button class="mini go" name="do" value="next" type="submit">Book next step</button><button class="mini" name="do" value="share" type="submit">Reassign round-robin</button>
      <button class="mini" name="do" value="<?= $tab === 'hold' ? 'unhold' : 'hold' ?>" type="submit"><?= $tab === 'hold' ? 'Take off hold' : 'Put on hold' ?></button>
<?php if ($k['unowned']): ?><button class="mini" name="do" value="share_open" type="submit" title="Gives every workable lead without an owner to the sales owners in turn">Share out <?= $k['unowned'] ?> unassigned</button><?php endif; ?>
      <span class="note">Tick leads first.</span></div>
<?php endif; ?>
<?php $out = array();
$hrefs = array();
foreach ($list as $l) {
    $b = lead_band($l['score']);
    $tip = array();
    foreach ($l['parts'] as $pk => $pv) {
        $tip[] = $pk . ' ' . $pv;
    }
    $nx = $l['closed'] ? '—' : ($l['on_hold'] ? pill('On hold', 'grey') : (!$l['next_followup'] ? pill('None booked', 'red') : ($l['overdue'] ? pill('Late · ' . d($l['next_followup']), 'red') : ($l['today'] ? pill('Today', 'amber') : e(d($l['next_followup']))))));
    $out[] = array($l['closed'] ? '' : '<input type="checkbox" name="ids[]" value="' . (int) $l['id'] . '" onclick="event.stopPropagation()">',
        '<b>' . e($l['name']) . '</b><span class="sub">' . e($l['lead_no']) . ($l['company'] !== '' ? ' · ' . e($l['company']) : '') . '</span>',
        pill($l['stage'], $l['stage'] === 'Won' ? 'green' : ($l['stage'] === 'Lost' ? 'red' : 'blue')) . ($l['breach'] && $l['workable'] ? '<span class="sub" style="color:#ab322d">SLA passed · ' . (int) $l['days'] . ' d</span>' : '<span class="sub">' . (int) $l['days'] . ' d in stage</span>'),
        $l['closed'] ? '—' : '<span title="' . e(implode(' · ', $tip)) . '"><b>' . (int) $l['score'] . '</b> ' . pill($b[0], $b[1]) . '</span>',
        $l['val'] > 0 ? e(money($l['val'])) . ($l['closed'] ? '' : '<span class="sub">' . (int) $l['win_pct'] . '% · ' . e(money_short($l['val'] * $l['win_pct'] / 100)) . '</span>') : '—',
        $l['closed'] ? '—' : ($l['idle'] . ' d' . ($l['stuck'] ? '<span class="sub" style="color:#ab322d">untouched</span>' : '')), $nx, e($l['owner'] ? $l['owner'] : 'Unassigned') . '<span class="sub">' . e($l['source']) . '</span>');
    $hrefs[] = 'lead_view.php?id=' . (int) $l['id'];
}
echo tbl(array(array('t' => ''), array('t' => 'Lead'), array('t' => 'Stage'), array('t' => 'Score'), array('t' => 'Deal value', 'n' => 1), array('t' => 'Idle'), array('t' => 'Next step'), array('t' => 'Owner')), $out, $hrefs, 'No lead in this view.'); ?>
  </form>
  <p class="note" style="margin-top:12px">Score out of 100: deal value up to 30, stage up to 30, source up to 15, a booked next step 15, recent contact 10. Hold the pointer on a score to see its parts. The forecast is each deal value times the chance of winning at its stage (Master &gt; Lead stages &gt; edit a stage).</p>
</div>
<?php include __DIR__ . '/includes/footer.php';
