<?php
/** Boxkart · Orders · Assisted submission: prepare a box order, Room Planner design, cutlist, drawing upload or M2D on behalf of a client. It stays on their account and they approve it in their own login. */
require __DIR__ . '/includes/init.php';

if (!order_can('office')) {
    flash('err', 'Assisted submission is for the super admin and admins.');
    redirect('dashboard.php');
}
$accs = rows("SELECT c.id, c.company, c.address AS city, a.login_id, a.status FROM client_accounts a JOIN jw_clients c ON c.id = a.client_id ORDER BY c.company");
$sel = 0;
foreach ($accs as $a) {
    if ((int) $a['id'] === (int) get('client')) {
        $sel = (int) $a['id'];
    }
}
$live = assist_on();
$page = array('title' => 'Assisted submission', 'crumb' => 'Orders', 'active' => 'assisted');
include __DIR__ . '/includes/header.php';
echo panel_head('Admin-assisted submission', 'Prepare a box order, Room Planner design, cutlist, drawing upload or M2D on behalf of a client. It stays on their account and they approve it in their own login.');
if ($live) {
    echo '<div class="flash warn" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap"><span>An assisted session is open for <b>' . e($live['firm']) . '</b>.</span><span style="display:flex;gap:8px"><a class="btn" href="portal.php">Go back to it</a>'
        . '<form method="post" action="assist_action.php" style="margin:0">' . csrf_field() . '<input type="hidden" name="do" value="end"><button class="btn ghost" type="submit">End assisted session</button></form></span></div>';
}
$ops = array('box' => array('Create a box order', 'Pick and size boxes, then submit'), 'room' => array('Create a Room Planner design', 'Draw rooms and place boxes'), 'cutlist' => array('Upload or update a cutlist', 'Standard format, auto layout'),
    'drawing' => array('Upload drawings', 'For the backend Room Planner'), 'm2d' => array('Enter M2D measurements', 'Book or update the visit'), 'myquotes' => array('Edit a client submission', 'Their quotes and drafts'), 'dash' => array('Open the client dashboard', 'Everything on their account'));
?>
<style>.as-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px;margin-top:12px}.as-op{display:flex;flex-direction:column;gap:3px;text-align:left;padding:12px 14px;border:1px solid var(--line,#dfe3da);border-radius:12px;background:#fff;cursor:pointer;font:inherit;width:100%}.as-op:hover:not(:disabled){border-color:#4ea72e}.as-op:disabled{opacity:.5;cursor:not-allowed}.as-op small{color:#6b7566}</style>
<div class="card" style="padding:18px 20px;margin-bottom:16px">
  <p class="lab" style="margin:0 0 6px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;font-size:11px;color:#5a6657">Work on behalf of a client</p>
  <p class="note" style="max-width:none;margin:0 0 12px">For clients who cannot use the platform themselves. You open their account in assisted mode and prepare the submission; it stays on their account, every change is logged with your name, and the client reviews, asks for revisions, approves and pays in their own login.</p>
  <form method="get" action="assist.php" style="max-width:520px"><div class="f"><label for="as-acc">Client</label><select id="as-acc" name="client" onchange="this.form.submit()"><option value="">Choose a client…</option>
<?php foreach ($accs as $a) { ?><option value="<?= (int) $a['id'] ?>"<?= (int) $a['id'] === $sel ? ' selected' : '' ?>><?= e($a['company']) ?> · <?= e($a['login_id']) ?><?= $a['status'] !== 'Active' ? ' · switched off' : '' ?></option><?php } ?>
  </select></div></form>
  <form method="post" action="assist_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="start"><input type="hidden" name="client" value="<?= $sel ?>">
    <div class="as-grid"><?php foreach ($ops as $k => $t) { ?><button type="submit" class="as-op" name="k" value="<?= $k ?>"<?= $sel ? '' : ' disabled' ?>><b><?= e($t[0]) ?></b><small><?= e($t[1]) ?></small></button><?php } ?></div></form>
<?php if (!$accs) { ?><p class="note" style="max-width:none">No client has a login yet. Give one in Clients → Client logins.</p><?php } ?>
<?php
if ($sel) {
    $drafts = rows('SELECT q.name, (SELECT COUNT(*) FROM portal_quote_lines l WHERE l.quote_id = q.id) AS lines_n FROM portal_quotes q WHERE q.client_id = ? ORDER BY q.sort_order, q.id LIMIT 8', array($sel));
    if ($drafts) {
        echo '<p class="lab" style="margin:14px 0 6px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;font-size:11px;color:#5a6657">Drafts on this account</p><p style="margin:0">';
        foreach ($drafts as $d) {
            echo '<span class="pill" style="margin-right:6px">' . e($d['name'] !== '' ? $d['name'] : 'Quote') . ' · ' . (int) $d['lines_n'] . ' line' . ((int) $d['lines_n'] === 1 ? '' : 's') . '</span>';
        }
        echo '</p><p class="note" style="max-width:none">Open them with "Create a box order" or "Edit a client submission".</p>';
    }
}
echo '</div>';

// assisted submissions and the client's approval
$steps = array('' => 'Order placed', 'review' => 'Boxkart review', 'estimate' => 'Estimation sent', 'revise' => 'Revision asked', 'accepted' => 'Estimation accepted', 'quoted' => 'Quotation sent', 'approved' => 'Approved by the client');
$turn = array('review' => 'b360', 'revise' => 'b360', 'accepted' => 'b360', 'estimate' => 'client', 'quoted' => 'client');
$out = array();
$hrefs = array();
foreach (rows('SELECT o.id, o.order_no, o.title, o.channel, o.stage, o.qf_state, o.assist_name, o.assist_at, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.assist_by IS NOT NULL ORDER BY o.assist_at DESC LIMIT 200') as $o) {
    $now = $o['stage'] === 'cancelled' ? 'Cancelled' : ($o['stage'] !== 'confirm' ? ucfirst($o['stage'] === 'pay' ? 'Advance due' : ($o['stage'] === 'done' ? 'Delivered' : 'In production')) : (isset($steps[$o['qf_state']]) ? $steps[$o['qf_state']] : $o['qf_state']));
    $t = $o['stage'] === 'confirm' && isset($turn[$o['qf_state']]) ? $turn[$o['qf_state']] : ($o['stage'] === 'pay' ? 'client' : '');
    $out[] = array('<span class="mono">' . e($o['order_no']) . '</span>', e($o['company']), e($o['title']), e($o['assist_name']) . '<br><small>' . e(d(substr($o['assist_at'], 0, 10))) . '</small>', e($now), $t === 'client' ? pill('Client', 'amber') : ($t === 'b360' ? pill('Boxkart', 'blue') : pill('—', 'grey')));
    $hrefs[] = 'order_view.php?id=' . (int) $o['id'];
}
echo sec('Assisted submissions and the client\'s approval') . tbl(array(array('t' => 'Ref.'), array('t' => 'Client', 'w' => 1), array('t' => 'What'), array('t' => 'Prepared by'), array('t' => 'Now'), array('t' => 'Turn')), $out, $hrefs, 'Nothing prepared on behalf of a client yet.');

// activity log
$out = array();
$firm = '';
foreach (rows('SELECT l.*, c.company FROM assist_log l JOIN jw_clients c ON c.id = l.client_id' . ($sel ? ' WHERE l.client_id = ' . (int) $sel : '') . ' ORDER BY l.id DESC LIMIT 60') as $l) {
    $firm = $l['company'];
    $out[] = array('<span class="mono">' . e(date('d-m-Y g:i a', strtotime($l['at']))) . '</span>', e($l['user_name']), e($l['company']), e($l['what']), '<span class="mono">' . e($l['ref']) . '</span>');
}
echo sec('Activity log' . ($sel && $firm !== '' ? ' · ' . $firm : '')) . tbl(array(array('t' => 'When'), array('t' => 'Admin'), array('t' => 'Client'), array('t' => 'What', 'w' => 1), array('t' => 'Ref.')), $out, array(), 'No assisted work logged yet.');
include __DIR__ . '/includes/footer.php';
