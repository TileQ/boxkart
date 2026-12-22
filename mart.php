<?php
/** Boxkart · public website · Material Mart: the boards, laminates and hardware Boxkart sells */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$client = portal_client();
$show = see('mart_rates_public') || $client;
// two switches of the super admin: one for visitors, one for signed-in clients
$open = $client ? see('mart') : see('mart_public');
$items = $open ? lib_items('AND i.show_mart = 1') : array();
portal_head('Material Mart', 'mart.php');
?>
<h2>Material Mart</h2>
<p class="lead">Boards, laminates and hardware from the brands Boxkart uses in its own factory. <?= $show ? 'Rates are per unit, before GST.' : 'Sign in to see the rates.' ?> To order, call us or send a requirement from your client login.</p>
<?php if (!$items): ?><div class="empty" style="margin-top:18px">Material Mart is not open at the moment.</div><?php endif;
$last = '';
foreach ($items as $it):
    if ($it['cat_name'] !== $last) {
        echo ($last ? '</div>' : '') . '<div class="sec">' . e(mb_strtoupper($it['cat_name'])) . '</div><div class="cards" style="margin-top:0">';
        $last = $it['cat_name'];
    } ?>
  <div class="bcard"><span class="code"><?= e($it['brand']) ?></span><b><?= e($it['name']) ?></b><span class="sz"><?= e($it['colours'] !== '' ? $it['colours'] : 'per ' . $it['unit']) ?></span>
    <div style="margin-top:10px;font-size:13.5px">
<?php foreach ($it['opts'] as $o):
        $s = lib_sell($o, $it['markup']); ?>
      <div style="display:flex;justify-content:space-between;padding:4px 0;border-top:1px solid var(--line)"><span><?= e($o['label']) ?></span><b><?= !$show ? '—' : ($s[0] ? money($s[0]) : 'On request') ?></b></div>
<?php endforeach; ?></div></div>
<?php endforeach;
echo $last ? '</div>' : '';
portal_foot();
