<?php
/** Boxkart · Products and prices · Trade tiers: a % off the list price for each tier, and the tier of each client */
require __DIR__ . '/includes/init.php';

$tiers = rows('SELECT t.*, (SELECT COUNT(*) FROM jw_clients c WHERE c.tier_id = t.id) AS clients FROM trade_tiers t ORDER BY t.id');
$clients = rows('SELECT id, client_no, company, tier_id FROM jw_clients ORDER BY company');
$page = array('title' => 'Trade price tiers', 'crumb' => 'Products and prices', 'active' => 'ttier');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head('Trade price tiers', 'Designers, dealers and contractors: a % off the list price for each tier, and the tier of each client.', post_button('library_action.php', array('do' => 'tier_add'), '+ Add a tier', 'btn')) ?>
  <form method="post" action="library_action.php">
    <?= csrf_field() ?><input type="hidden" name="do" value="tiers">
    <?= sec('TIERS') ?>
    <p class="note">Name each tier and its discount on the list price (0 to 50%).</p>
<?php
$out = array();
foreach ($tiers as $t) {
    $out[] = array('<input name="name[' . (int) $t['id'] . ']" value="' . e($t['name']) . '" maxlength="30" required style="border:1px solid var(--line);border-radius:6px;padding:7px 8px;font:inherit;width:220px" aria-label="Tier name">',
        '<input type="number" name="pct[' . (int) $t['id'] . ']" value="' . e(qty($t['pct'])) . '" min="0" max="50" step="0.5" style="border:1px solid var(--line);border-radius:6px;padding:7px 8px;font:inherit;width:100px" aria-label="% off">',
        (int) $t['clients'], $t['clients'] ? '—' : '<button class="mini danger" type="submit" name="delete_tier" value="' . (int) $t['id'] . '" formnovalidate>Delete</button>');
}
echo tbl(array(array('t' => 'Tier'), array('t' => '% off the list price'), array('t' => 'Clients', 'n' => 1), array('t' => '')), $out);
echo sec('CLIENTS');
echo '<p class="note">A client\'s prices use their tier from the next quotation on. Quotations and orders already made keep their prices.</p>';
$out = array();
foreach ($clients as $c) {
    $sel = '<select name="tier[' . (int) $c['id'] . ']" style="border:1px solid var(--line);border-radius:6px;padding:7px 8px;font:inherit" aria-label="Tier"><option value="">List price</option>';
    foreach ($tiers as $t) {
        $sel .= '<option value="' . (int) $t['id'] . '"' . ((int) $c['tier_id'] === (int) $t['id'] ? ' selected' : '') . '>' . e($t['name'] . ($t['pct'] > 0 ? ' · ' . qty($t['pct']) . '% off' : '')) . '</option>';
    }
    $out[] = array('<b>' . e($c['company']) . '</b>', e($c['client_no']), $sel . '</select>');
}
echo tbl(array(array('t' => 'Client'), array('t' => 'Client no.'), array('t' => 'Tier')), $out, null, 'No client yet.');
?>
    <?= form_foot('Save tiers', 'library.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
