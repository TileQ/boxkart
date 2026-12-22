<?php
/** Boxkart · Products and prices · Material rates: every material and option in one table — buy rate, sell rate, and the rate clients see */
require __DIR__ . '/includes/init.php';

$only = get('only') === '1';
$items = lib_items();
$n = array('all' => 0, 'typed' => 0, 'buy' => 0, 'none' => 0);
$by_cat = array();
foreach ($items as $it) {
    foreach ($it['opts'] as $i => $o) {
        $s = lib_sell($o, $it['markup']);
        $n['all']++;
        $n[$s[1]]++;
        if ($only && $s[1] !== 'none') {
            continue;
        }
        $src = $s[1] === 'typed' ? pill('Typed', 'green') : ($s[1] === 'buy' ? pill('Buy ' . money($o['buy_rate']) . ' + ' . qty($s[2]) . '%', 'grey') : pill('On request', 'amber'));
        $by_cat[$it['cat_name']][] = array('<b>' . e($it['brand']) . '</b><span class="sub">' . e($it['name']) . ($it['show_mart'] ? '' : ' · hidden from Mart') . '</span>', e($o['label']) . '<span class="sub">per ' . e($it['unit']) . '</span>',
            '<input type="number" min="0" step="any" name="buy[' . (int) $o['id'] . ']" value="' . e($o['buy_rate'] > 0 ? qty($o['buy_rate']) : '') . '" style="width:110px" aria-label="Buy rate">',
            '<input type="number" min="0" step="any" name="sell[' . (int) $o['id'] . ']" value="' . e($o['sell_rate'] > 0 ? qty($o['sell_rate']) : '') . '" placeholder="auto" style="width:110px" aria-label="Sell rate">',
            $s[0] ? money($s[0]) : '—', $src);
    }
}
$page = array('title' => 'Material rates', 'crumb' => 'Products and prices', 'active' => 'mmrates');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Material rates', 'Every material and option in one table: buy rate, sell rate, and the rate clients see.', search_box('Search brand or product')
      . '<a class="btn ghost" href="library_rates.php' . ($only ? '' : '?only=1') . '">' . ($only ? 'Show every option' : 'Show only "still on request"') . '</a>') ?>
  <?= stats(array(array('Options', $n['all']), array('Sell rate typed', $n['typed']), array('Buy rate + markup', $n['buy']), array('Still on request', $n['none']))) ?>
  <p class="note" style="margin-top:12px;max-width:none">Clients see the typed sell rate; otherwise the buy rate plus the Material Mart markup (<?= e(qty(setting('markup_mart', 12))) ?>%, or the group's or item's own), rounded to ₹10. With neither, the option shows as On request.</p>
  <form method="post" action="library_action.php">
    <?= csrf_field() ?><input type="hidden" name="do" value="rates"><input type="hidden" name="only" value="<?= $only ? 1 : 0 ?>">
<?php foreach ($by_cat as $cn => $list): ?>
    <?= sec(mb_strtoupper($cn)) ?>
    <?= tbl(array(array('t' => 'Product'), array('t' => 'Option'), array('t' => 'Buy rate ₹'), array('t' => 'Sell rate ₹ (empty = auto)'), array('t' => 'Clients see', 'n' => 1), array('t' => 'From')), $list) ?>
<?php endforeach; ?>
<?php if (!$by_cat): ?><div class="empty">Nothing here.</div><?php else: ?>
    <div class="mfoot" style="position:sticky;bottom:0;background:#fff;padding-bottom:12px"><button class="btn" type="submit">Save all rates</button></div>
<?php endif; ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
