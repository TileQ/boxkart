<?php
/** Boxkart · Sales & CRM › Customers › Client daily updates: a note for each client on their open orders, posted to their portal and sent on WhatsApp */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Client daily updates', 'active' => 'cdup');
include __DIR__ . '/includes/header.php';
if (!cu_ready()) {
    echo '<div class="flash warn"><b>Client daily updates need their table.</b> Import database/phase75.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$cfg = cu_cfg();
$day = date_or_null(get('d')) && get('d') <= today() ? get('d') : today();
$isToday = $day === today();
$all = get('all') !== '' ? get('all') === '1' : $cfg['all'];
$L = cu_list($day, $all);
$posted = array();
foreach (rows('SELECT * FROM client_updates WHERE upd_date = ?', array($day)) as $r) {
    $posted[$r['client_id']] = $r;
}
$mv = function ($n) use ($day) {
    return date('Y-m-d', strtotime($day . ' ' . ($n > 0 ? '+1' : '-1') . ' day'));
};
$qs = 'd=' . $day . '&all=' . ($all ? 1 : 0);
?>
<div class="panel">
  <?= panel_head('Client daily updates · ' . d($day), 'Each update lists every open order with its step, what Boxkart did that day and what comes next. Edit the text before you send it. Posting puts it in the client\'s portal under Daily updates; WhatsApp opens with it written, and you press send.',
      '<a class="btn ghost" href="client_updates.php?d=' . $mv(-1) . '&all=' . ($all ? 1 : 0) . '">‹</a>' . ($isToday ? '' : '<a class="btn ghost" href="client_updates.php?all=' . ($all ? 1 : 0) . '">Today</a><a class="btn ghost" href="client_updates.php?d=' . $mv(1) . '&all=' . ($all ? 1 : 0) . '">›</a>')
      . '<a class="btn ghost" href="client_updates.php?d=' . e($day) . '&all=' . ($all ? 0 : 1) . '">' . ($all ? 'Only clients with news' : 'Every client with open work') . '</a>') ?>
  <?= stats(array(array('Clients ' . ($all ? 'with open work' : 'with news'), count($L)), array('Posted to their portal', count(array_intersect_key($posted, array_flip(array_map(function ($U) {
      return $U['c']['id'];
  }, $L))))), array('By themselves', $cfg['auto'] ? 'at ' . $cfg['time'] : 'off, posted by hand'))) ?>
<?php if (!$L): ?>
  <div class="empty"><?= $all ? 'No client has open work on this day.' : 'Boxkart did nothing on a client\'s order on this day. Choose "Every client with open work" to write to them anyway.' ?></div>
<?php else: ?>
  <form method="post" action="client_updates_action.php" id="cuAll"><?= csrf_field() ?><input type="hidden" name="do" value="postall"><input type="hidden" name="d" value="<?= e($day) ?>"><input type="hidden" name="all" value="<?= $all ? 1 : 0 ?>">
  <div style="margin:0 0 12px"><button class="btn" type="submit">Post the ticked updates to the portals</button></div>
<?php foreach ($L as $U): $c = $U['c']; $id = (int) $c['id']; $p = isset($posted[$id]) ? $posted[$id] : null; $txt = $p ? $p['body'] : cu_text($U, $day); $okPh = (bool) preg_match('/[6-9]\d{9}$/', preg_replace('/\D/', '', (string) $c['phone'])); ?>
  <div style="border:1px solid var(--line);border-radius:12px;padding:14px 16px;margin:0 0 12px;background:#fff">
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:8px">
      <label style="display:flex;gap:8px;align-items:center;font-weight:650"><input type="checkbox" name="pick[]" value="<?= $id ?>"<?= $p ? '' : ' checked' ?>> <?= e($c['company'] !== '' ? $c['company'] : $c['name']) ?></label>
      <span class="sub" style="display:inline"><?= e($c['client_no'] . ' · ' . $c['name'] . ' · ' . count($U['orders']) . ' order' . (count($U['orders']) === 1 ? '' : 's') . ($U['fx'] ? ' · ' . count($U['fx']) . ' Fixio' : '')) ?></span>
      <?= $U['news'] ? pill('News today', 'green') : pill('No news today', 'grey') ?>
      <?= $p ? pill('Posted ' . date('H:i', strtotime($p['posted_at'])) . ' · ' . $p['by_name'] . ($p['seen_at'] ? ' · read' : ''), 'blue') : '' ?>
      <?= $p && $p['wa_at'] ? pill('WhatsApp opened', 'grey') : '' ?>
    </div>
    <textarea name="txt[<?= $id ?>]" rows="<?= min(16, max(6, substr_count($txt, "\n") + 2)) ?>" style="width:100%;font:14px/1.5 ui-monospace,Menlo,Consolas,monospace" maxlength="6000"><?= e($txt) ?></textarea>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
      <button class="btn ghost sm" type="submit" name="one" value="<?= $id ?>"><?= $p ? 'Post again' : 'Post to the portal' ?></button>
      <?php if ($okPh): ?><button class="btn ghost sm" type="submit" name="wa" value="<?= $id ?>" formtarget="_blank">Post and open WhatsApp</button><?php else: ?><span class="sub" style="display:inline;align-self:center">No mobile number on the client: add it in Customers to use WhatsApp.</span><?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
  </form>
<?php endif; ?>
  <?= sec('SETTINGS') ?>
  <form method="post" action="client_updates_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="cfg">
    <div class="f"><label>Post by themselves</label><select name="auto"><option value="0"<?= $cfg['auto'] ? '' : ' selected' ?>>No, by hand</option><option value="1"<?= $cfg['auto'] ? ' selected' : '' ?>>Yes, every day</option></select></div>
    <div class="f"><label>After this time</label><input type="time" name="time" value="<?= e($cfg['time']) ?>" required></div>
    <div class="f"><label>This page lists</label><select name="all"><option value="0"<?= $cfg['all'] ? '' : ' selected' ?>>Only clients with news</option><option value="1"<?= $cfg['all'] ? ' selected' : '' ?>>Every client with open work</option></select></div>
    <div class="f full"><button class="btn ghost" type="submit">Save</button> <span class="sub" style="display:inline">By themselves: posted to the portals when someone from the office opens Boxkart after that time, for clients with news that were not posted by hand. WhatsApp is always sent by a person.</span></div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
