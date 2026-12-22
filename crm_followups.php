<?php
/** Boxkart · Customers · Follow-ups and reactivations */
require __DIR__ . '/includes/init.php';

$tab = in_array(get('tab'), array('open', 'today', 'overdue', 'done', 'all'), true) ? get('tab') : 'open';
$all = rows('SELECT f.*, c.company, c.phone, c.client_no FROM crm_followups f JOIN jw_clients c ON c.id = f.client_id ORDER BY f.status = \'Done\', f.due_date, f.id LIMIT 500');
$t = today();
$n = array('open' => 0, 'today' => 0, 'overdue' => 0, 'done' => 0);
$list = array();
foreach ($all as $f) {
    $o = $f['status'] === 'Open';
    $k = !$o ? 'done' : ($f['due_date'] < $t ? 'overdue' : ($f['due_date'] === $t ? 'today' : 'later'));
    $n['open'] += $o ? 1 : 0;
    if (isset($n[$k]) && $k !== 'open') {
        $n[$k]++;
    }
    if ($tab === 'all' || ($tab === 'open' && $o) || $tab === $k) {
        $list[] = $f;
    }
}
$react = array();
foreach (crm_customers() as $c) {
    if (in_array($c['status'], array('At risk', 'Reactivation required'), true)) {
        $react[] = $c;
    }
}
$clients = rows('SELECT id, company, client_no FROM jw_clients ORDER BY company');
$page = array('title' => 'Follow-ups', 'crumb' => 'Customers', 'active' => 'crmfu');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Follow-ups', 'Calls and visits to make, and customers who are billing less often than usual.', search_box() . post_button('crm_action.php', array('do' => 'rules'), 'Run the rules now', 'btn ghost')) ?>
  <?= stats(array(array('Open', $n['open']), array('Due today', $n['today']), array('Overdue', $n['overdue']), array('Done', $n['done']), array('Customers to reactivate', count($react)))) ?>
  <form method="post" action="crm_action.php" class="box" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="do" value="add">
    <h3>Add a follow-up</h3>
    <div class="form" style="grid-template-columns:1.4fr 1fr 2fr 1fr auto;align-items:end">
      <div class="f"><label>Customer</label><select name="client_id" required><option value="">Choose…</option><?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['company']) ?></option><?php endforeach; ?></select></div>
      <?= f_input('due_date', 'Due', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('note', 'What to do', '', array('required' => 1, 'maxlength' => 300, 'placeholder' => 'Call about the wardrobe order')) ?>
      <?= f_select('owner', 'Owner', array_column(rows('SELECT name FROM users WHERE is_active = 1 ORDER BY name'), 'name'), $USER['name']) ?>
      <div class="f"><button class="btn" type="submit">Add</button></div>
    </div>
  </form>
  <?= tabs('crm_followups.php', array('open' => array('Open', $n['open']), 'today' => array('Due today', $n['today']), 'overdue' => array('Overdue', $n['overdue']), 'done' => array('Done', $n['done']), 'all' => 'All'), $tab) ?>
<?php
$out = array();
foreach ($list as $f) {
    $late = $f['status'] === 'Open' && $f['due_date'] < $t;
    $act = $f['status'] === 'Done' ? e($f['outcome']) . '<span class="sub">' . e($f['done_by']) . ' · ' . d($f['done_at']) . '</span>'
        : '<form method="post" action="crm_action.php" class="inline" style="display:flex;gap:6px">' . csrf_field() . '<input type="hidden" name="do" value="done"><input type="hidden" name="fid" value="' . (int) $f['id'] . '"><input name="outcome" placeholder="Outcome" maxlength="300" required style="width:190px"><button class="mini go" type="submit">Done</button></form>';
    $out[] = array('<span' . ($late ? ' style="color:#ab322d;font-weight:650"' : '') . '>' . d($f['due_date']) . '</span>', '<a href="client_view.php?id=' . (int) $f['client_id'] . '" style="font-weight:650;color:var(--green-dark)">' . e($f['company']) . '</a><span class="sub">' . e($f['phone']) . '</span>',
        pill($f['kind'] === 'reactivation' ? 'Reactivation' : 'Follow-up', $f['kind'] === 'reactivation' ? 'amber' : 'blue'), e($f['note']), e($f['owner']), $act);
}
echo tbl(array(array('t' => 'Due'), array('t' => 'Customer'), array('t' => 'Type'), array('t' => 'What to do'), array('t' => 'Owner'), array('t' => 'Outcome')), $out, null, 'No follow-up here.');
echo sec('REACTIVATION · CUSTOMERS BILLING LESS OFTEN THAN USUAL');
$out = array();
$hrefs = array();
foreach ($react as $c) {
    $out[] = array('<b>' . e($c['company']) . '</b><span class="sub">' . e($c['phone']) . '</span>', crm_status_pill($c['status']), d($c['last']), $c['gap'] . ' days', $c['avg_gap'] === null ? '—' : round($c['avg_gap']) . ' days', money($c['revenue']), (int) $c['orders']);
    $hrefs[] = 'client_view.php?id=' . $c['id'];
}
echo tbl(array(array('t' => 'Customer'), array('t' => 'Status'), array('t' => 'Last billing'), array('t' => 'Current gap'), array('t' => 'Usual gap'), array('t' => 'Revenue', 'n' => 1), array('t' => 'Orders', 'n' => 1)), $out, $hrefs, 'No customer needs reactivation.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
