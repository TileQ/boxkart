<?php
/** Boxkart · public website · every box and unit with its picture (2D, 3D, open, 360°) and starting price. A signed-in client sees their own prices. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$client = portal_client();
$cats = box_cats();
$tiers = box_tiers();
$tier = isset($tiers[get('tier')]) ? get('tier') : box_default_tier();
$cat = isset($cats[get('cat')]) ? get('cat') : '';
$show = see('prices_public') || $client;
$all = box_list($tier, "AND b.status = 'Live'");
$count = array();
foreach ($all as $b) {
    $count[$b['cat']] = isset($count[$b['cat']]) ? $count[$b['cat']] + 1 : 1;
}
$pm = in_array(get('pic'), array('2d', '3d', 'open', '360'), true) ? get('pic') : '3d';
portal_head('Box / units and prices', 'catalogue.php');
?>
<?php $gridTag = 'h1';
include __DIR__ . '/includes/site_boxgrid.php'; ?>
<script src="assets/js/boxpic.js?v=1"></script>
<?php portal_foot();
