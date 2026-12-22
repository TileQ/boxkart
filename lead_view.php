<?php
/** Boxkart · Job Work · Leads · one lead: stage, rule, activity and actions */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = jw_leads('AND l.id = ?', array($id));
if (!$r) {
    flash('err', 'That lead was not found.');
    redirect('leads.php');
}
$l = $r[0];
$stages = jw_lead_stages();
$def = $stages[$l['stage_id']];
$next = jw_next_lead_stage($l['stage']);
$logs = rows('SELECT g.*, u.name AS user FROM jw_lead_logs g LEFT JOIN users u ON u.id = g.user_id WHERE g.lead_id = ? ORDER BY g.log_date DESC, g.id DESC', array($id));
$client = $l['client_id'] ? row('SELECT id, client_no, company FROM jw_clients WHERE id = ?', array($l['client_id'])) : null;

$page = array('title' => ($l['company'] ? $l['company'] . ' — ' : '') . $l['name'], 'crumb' => 'Job Work Management · Leads', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e(($l['company'] ? $l['company'] . ' — ' : '') . $l['name']) ?></h2>
      <p class="note"><?= e($l['lead_no']) ?> · <?= e($l['source'] ? $l['source'] : '—') ?> · owner <?= e($l['owner'] ? $l['owner'] : '—') ?></p></div>
    <div class="tools"><a class="btn ghost" href="leads.php">← All leads</a><a class="btn ghost" href="lead_form.php?id=<?= $id ?>">Edit</a></div>
  </div>

  <div class="steps">
<?php foreach ($stages as $s):
    if ($s['name'] === 'Lost') {
        continue;
    }
    $cls = $l['stage'] === 'Lost' ? '' : ($s['seq'] < $l['seq'] ? 'done' : ($s['seq'] == $l['seq'] ? 'now' : '')); ?>
    <span class="stp <?= $cls ?>"><?= e($s['name']) ?></span>
<?php endforeach; ?>
<?php if ($l['stage'] === 'Lost'): ?><span class="stp lost">Lost</span><?php endif; ?>
  </div>

  <div class="grid2" style="margin-top:18px">
    <div>
      <?= sec('LEAD') ?>
      <?= kv(array(
          array('Stage', pill($l['stage']) . ($l['stage'] === 'Lost' && $l['loss_reason'] ? ' — ' . e($l['loss_reason']) : '')),
          array('Days in stage', (int) $l['days'] . ($l['breach'] ? ' · <span style="color:#a83a36">SLA breached</span>' : '')),
          array('Work type', e($l['work'] ? $l['work'] : '—')),
          array('Value', $l['val'] > 0 ? money($l['val']) : '—'),
          array('Next follow-up', d($l['next_followup']) . ($l['due'] ? ' · <span style="color:#9a6a10">follow up today</span>' : '')),
          array('Phone', e($l['phone'])),
          array('Address', e($l['address'] ? $l['address'] : '—')),
          array('Location', $l['location_link'] ? '<a href="' . e($l['location_link']) . '" target="_blank" rel="noopener" style="color:var(--green-dark)">Open map 📍</a>' : '—'),
          array('Client account', $client ? '<a href="client_view.php?id=' . (int) $client['id'] . '" style="color:var(--green-dark);font-weight:600">' . e($client['client_no'] . ' · ' . $client['company']) . '</a>' : '<a href="lead_convert.php?id=' . $id . '" style="color:var(--green-dark);font-weight:600">Not a client yet · convert</a>'),
      )) ?>
    </div>
    <div>
      <?= sec('STAGE RULE — ' . mb_strtoupper($def['name'])) ?>
      <?= kv(array(array('Means', e($def['meaning'])), array('Entry criteria', e($def['entry_rule'])), array('Exit action', e($def['exit_action'])),
          array('SLA', e($def['sla_text'])), array('Owner', e($def['owner_role'])))) ?>
    </div>
  </div>

  <?= sec('ACTIONS') ?>
<?php if ($l['closed']): ?>
  <p class="note">Lead closed.</p>
<?php else: ?>
  <div class="tools">
    <a class="btn" href="lead_advance.php?id=<?= $id ?>">Advance to <?= e($next['name']) ?></a>
<?php if (!$client): ?>    <a class="btn ghost" href="lead_convert.php?id=<?= $id ?>">Convert to client</a>
<?php endif; ?>    <a class="btn ghost" href="lead_lost.php?id=<?= $id ?>">Mark lost</a>
  </div>
  <form method="post" action="lead_action.php" style="margin-top:14px;max-width:760px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="followup"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form">
      <?= f_input('note', 'Log follow-up', '', array('required' => 1, 'placeholder' => 'Called — asked to send the rate card', 'maxlength' => 400)) ?>
      <?= f_input('next_followup', 'Next follow-up date', '', array('type' => 'date')) ?>
    </div>
    <div style="margin-top:10px"><button class="btn ghost" type="submit">Log follow-up</button></div>
  </form>
<?php endif; ?>

  <?= sec('ACTIVITY') ?>
<?php
$out = array();
foreach ($logs as $g) {
    $out[] = array(d($g['log_date']), e($g['note']), e($g['user'] ? $g['user'] : '—'));
}
echo tbl(array(array('t' => 'Date'), array('t' => 'Note', 'w' => 1), array('t' => 'By')), $out, null, 'No activity yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
