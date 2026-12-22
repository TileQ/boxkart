<?php
/** Boxkart · Customers · What clients see: a default for every client and a change for any one client. The same list as the HTML. */
require __DIR__ . '/includes/init.php';

$items = vis_items();
$cid = (int) (is_post() ? post('client') : get('client'));
$client = $cid ? row('SELECT id, company FROM jw_clients WHERE id = ?', array($cid)) : null;
if (is_post()) {
    if ($client) {
        foreach ($items as $list) {
            foreach ($list as $k => $it) {
                $v = post('v_' . $k);
                if ($v === '1' || $v === '0') {
                    q('INSERT INTO client_vis (client_id, vkey, shown, updated_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE shown = VALUES(shown), updated_at = NOW(), updated_by = VALUES(updated_by)', array($client['id'], $k, (int) $v, $USER['name']));
                } else {
                    q('DELETE FROM client_vis WHERE client_id = ? AND vkey = ?', array($client['id'], $k));
                }
            }
        }
        log_activity('Changed what a client sees', $client['company']);
        flash('ok', 'Saved for ' . $client['company'] . '. It applies the next time they open a page.');
        redirect('client_see.php?client=' . (int) $client['id']);
    }
    foreach ($items as $list) {
        foreach ($list as $k => $it) {
            save_setting($it[3], post('v_' . $k) === '1' ? '1' : '0');
        }
    }
    log_activity('Changed what clients see');
    flash('ok', 'Saved. Every client follows these, unless a setting is changed for one client.');
    redirect('client_see.php');
}
$def = vis_defaults();
$mine = $client ? vis_client($client['id']) : array();
$clients = rows('SELECT c.id, c.company, COALESCE((SELECT a.login_id FROM client_accounts a WHERE a.client_id = c.id LIMIT 1), c.client_no) AS client_code, (SELECT COUNT(*) FROM client_vis v WHERE v.client_id = c.id) AS n FROM jw_clients c ORDER BY c.company LIMIT 1000');
$page = array('title' => 'What clients see', 'crumb' => 'Customers', 'active' => 'cview');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('What clients see', 'Choose what clients can see in their login and their documents: a default for every client, and a change for any one client. The office still sees everything.') ?>
  <form method="get" class="tools" style="align-items:flex-end"><label class="fld" style="min-width:320px"><span>Settings for</span><select name="client" onchange="this.form.submit()"><option value="0">Every client (default)</option>
<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $client && (int) $client['id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['company']) ?><?= $c['client_code'] !== '' ? ' · ' . e($c['client_code']) : '' ?><?= $c['n'] ? ' · ' . (int) $c['n'] . ' changed' : '' ?></option><?php endforeach; ?></select></label><noscript><button class="btn ghost" type="submit">Open</button></noscript></form>
  <p class="note" style="max-width:none"><?= $client ? 'For <b>' . e($client['company']) . '</b>: each line follows the default unless you choose Shown or Hidden here.' : 'Every client follows these, unless you change a setting for one client. The switches for the public site and Material Mart are on <a href="public_site.php" style="color:var(--green-dark);font-weight:650">Public site</a>.' ?></p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="client" value="<?= $client ? (int) $client['id'] : 0 ?>">
<?php foreach ($items as $title => $list): ?>
    <?= sec(mb_strtoupper($title)) ?>
<?php foreach ($list as $k => $it): ?>
<?php if ($client): $has = array_key_exists($k, $mine); ?>
    <div style="display:flex;gap:14px;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line)"><span><b style="font-size:15px"><?= e($it[0]) ?></b><?= $has ? ' ' . pill('changed for this client', 'amber') : '' ?><span class="sub" style="display:block"><?= e($it[1]) ?></span></span>
      <select name="v_<?= e($k) ?>" aria-label="<?= e($it[0]) ?>" style="min-width:210px"><option value="">Default (<?= $def[$k] ? 'Shown' : 'Hidden' ?>)</option><option value="1"<?= $has && $mine[$k] ? ' selected' : '' ?>>Shown</option><option value="0"<?= $has && !$mine[$k] ? ' selected' : '' ?>>Hidden</option></select></div>
<?php else: ?>
    <label style="display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--line);cursor:pointer"><input type="checkbox" name="v_<?= e($k) ?>" value="1"<?= $def[$k] ? ' checked' : '' ?> style="margin-top:3px">
      <span><b style="font-size:15px"><?= e($it[0]) ?></b> <?= $def[$k] ? pill('Shown', 'green') : pill('Hidden', 'red') ?><span class="sub" style="display:block"><?= e($it[1]) ?></span></span></label>
<?php endif; endforeach; endforeach; ?>
    <?= form_foot($client ? 'Save for ' . $client['company'] : 'Save the default', 'customers.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
