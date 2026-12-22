<?php
/** Boxkart · Alerts: everything that needs someone today */
require __DIR__ . '/includes/init.php';

$al = alerts_now();
$n = array('red' => 0, 'amber' => 0, 'blue' => 0);
foreach ($al as $a) {
    $n[$a[0]]++;
}
// what just happened, for this login; opening the page marks them seen
$seen = (string) val('SELECT alerts_seen_at FROM users WHERE id = ?', array($USER['id']));
$ev = alert_events_mine(80);
q('UPDATE users SET alerts_seen_at = NOW() WHERE id = ?', array($USER['id']));
$team = rows("SELECT id, name, role, phone FROM users WHERE is_active = 1 AND phone <> '' AND id <> ?", array($USER['id']));
$page = array('title' => 'Alerts', 'crumb' => 'Orders', 'active' => 'alerts');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Alerts', 'What needs someone today, worked out from the orders, payments, leads, invoices, stock and job cards each time this page opens.', search_box()) ?>
  <p class="note" style="max-width:none">The page cannot send messages by itself: WhatsApp opens with the message written and you press send. Add each person's mobile in Team logins to get a button for them.</p>
  <div class="sec">WHAT JUST HAPPENED · <?= count($ev) ?></div>
<?php if (!$ev) { ?><div class="tblwrap"><div class="empty">No alerts yet. New orders, payments to check, client approvals, Fixio bookings and partner work appear here for the people who act on them.</div></div><?php } else { ?>
  <ul class="al-list" style="list-style:none;padding:0;margin:0 0 18px;display:flex;flex-direction:column;gap:6px">
<?php foreach ($ev as $a) {
    $new = $seen === '' || $a['at'] > $seen;
    $roles = explode(',', $a['roles']); ?>
    <li style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;padding:10px 14px;border:1px solid var(--line,#dfe3da);border-radius:12px;background:<?= $new ? '#f3f9ef' : '#fff' ?>">
      <div style="min-width:240px;flex:1"><b><?= e($a['title']) ?></b><?= $new ? ' ' . pill('New', 'green') : '' ?><div class="sub"><?= e($a['body']) ?></div><div class="sub"><?= e(date('d-m-Y · g:i a', strtotime($a['at']))) ?></div></div>
      <div class="tools" style="margin:0"><?php if ($a['link'] !== '' && can_open($a['link'])) { ?><a class="mini" href="<?= e($a['link']) ?>">Open</a><?php }
    if ($a['wa'] !== '') {
        $__wn = 0;
        foreach ($team as $t) {
            if (in_array($t['role'], $roles, true) || ($t['role'] === 'super_admin' && in_array('admin', $roles, true))) {
                if (preg_match('/^[6-9]\d{9}$/', preg_replace('/\D/', '', $t['phone']))) {
                    $__wn++; ?><a class="mini go" target="_blank" rel="noopener" href="<?= e(wa_href($t['phone'], $a['wa'])) ?>">WhatsApp <?= e(strtok($t['name'], ' ')) ?></a><?php
                }
            }
        } ?><a class="mini" target="_blank" rel="noopener" href="<?= e(wa_href('', $a['wa'])) ?>"><?= $__wn ? 'WhatsApp someone else' : 'Send on WhatsApp' ?></a><?php
    } ?></div></li>
<?php } ?>
  </ul>
<?php } ?>
  <div class="sec">WHAT NEEDS SOMEONE TODAY</div>
  <?= stats(array(array('Alerts', count($al)), array('Urgent', $n['red']), array('To do', $n['amber']), array('For information', $n['blue']))) ?>
<?php
$out = array();
$hrefs = array();
$names = array('red' => 'Urgent', 'amber' => 'To do', 'blue' => 'Info');
foreach ($al as $a) {
    $out[] = array(pill($names[$a[0]], $a[0]), e($a[1]), e($a[2]), '<a class="mini" href="' . e($a[3]) . '">Open</a>');
    $hrefs[] = $a[3];
}
echo tbl(array(array('t' => 'Level'), array('t' => 'About'), array('t' => 'What'), array('t' => '')), $out, $hrefs, 'Nothing needs attention. Well done.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
