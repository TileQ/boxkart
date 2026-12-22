<?php
/** Boxkart · Products and prices · Price master: move box selling prices for everything, one specification, or one category */
require __DIR__ . '/includes/init.php';

$tiers = box_tiers();
$adj = rows('SELECT b.id, b.code, b.name, b.price_adj FROM boxes b WHERE b.price_adj <> 0 ORDER BY b.code');
$st = row('SELECT COUNT(*) AS n, SUM(sell < cost) AS below, COUNT(DISTINCT box_id) AS boxes FROM box_prices');
$page = array('title' => 'Price master', 'crumb' => 'Products and prices', 'active' => 'price');
include __DIR__ . '/includes/header.php';
?>
<?php if ($USER['role'] !== 'super_admin'): ?><div class="flash warn">You can look at boxes and prices. Only the super admin can change them.</div><?php endif; ?>
<div class="panel formpanel wide">
  <?= panel_head('Price master', 'Box selling prices come from the price list of each box. Here you move them up or down without retyping the lists.') ?>
  <?= stats(array(array('Prices on file', number_format((int) $st['n'])), array('Boxes priced', (int) $st['boxes']), array('Sizes selling below cost', number_format((int) $st['below'])), array('Boxes with own adjustment', count($adj)))) ?>
  <form method="post" action="box_action.php">
    <?= csrf_field() ?><input type="hidden" name="do" value="master">
    <?= sec('1 · EVERY BOX') ?>
    <div class="form">
      <?= f_input('box_price_adj', 'Adjustment on every box selling price %', qty(setting('box_price_adj', 0)), array('type' => 'number', 'min' => -50, 'max' => 200, 'step' => '0.5', 'help' => '0 = the list price. 5 = five percent more. Rounded to ₹10.')) ?>
      <div class="f"><label>Specification used when none is chosen</label><select name="box_default_tier"><?php foreach ($tiers as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === box_default_tier() ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <?= sec('2 · BY SPECIFICATION') ?>
    <div class="form" style="grid-template-columns:repeat(4,1fr)">
<?php foreach ($tiers as $k => $t): ?>
      <?= f_input('tier_adj[' . $k . ']', $t['name'] . ' %', qty($t['price_adj']), array('type' => 'number', 'min' => -50, 'max' => 200, 'step' => '0.5')) ?>
<?php endforeach; ?>
    </div>
    <?= form_foot('Save adjustments', 'boxes.php') ?>
  </form>

  <?= sec('3 · RAISE THE LIST PRICES THEMSELVES') ?>
  <p class="note">Use this for a yearly price revision. It rewrites the selling prices on file (rounded to ₹10) and cannot be undone, so the adjustments above are the safer way for a temporary change.</p>
  <form method="post" action="box_action.php" class="tools" style="margin-top:12px;align-items:flex-end" data-confirm="Rewrite the selling prices on file? This cannot be undone.">
    <?= csrf_field() ?><input type="hidden" name="do" value="revise">
    <div class="f" style="width:200px"><label>Change selling prices by %</label><input type="number" name="pct" min="-30" max="100" step="0.5" required></div>
    <div class="f" style="width:220px"><label>For</label><select name="tier"><option value="">Every specification</option><?php foreach ($tiers as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
    <div class="f" style="width:240px"><label>Category</label><select name="cat"><option value="">Every category</option><?php foreach (box_cats() as $k => $c): ?><option value="<?= e($k) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="f" style="width:240px"><label>Only</label><select name="only"><option value="">Every price</option><option value="below">Prices selling below cost</option></select></div>
    <button class="btn ghost" type="submit">Rewrite prices</button>
  </form>

  <?= sec('BOXES WITH THEIR OWN ADJUSTMENT') ?>
<?php
$out = array();
$hrefs = array();
foreach ($adj as $a) {
    $out[] = array('<b>' . e($a['code']) . '</b>', e($a['name']), qty($a['price_adj']) . '%');
    $hrefs[] = 'box_form.php?id=' . (int) $a['id'];
}
echo tbl(array(array('t' => 'Box ID'), array('t' => 'Name'), array('t' => 'Adjustment', 'n' => 1)), $out, $hrefs, 'No box has its own adjustment. Set one by editing the box.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
