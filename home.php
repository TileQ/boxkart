<?php
/** Boxkart · public website · home: the HTML's v224-v259 page (dark green top with the kitchen and its prices, the five ways with their demos, the box shop with a basket, what a box is, how Boxkart works, Material Mart and Partner Network, Talk to us). */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

require __DIR__ . '/includes/home_slides.php';
$ways = $slides;
$first = isset($slides[get('way')]) ? get('way') : (isset($slides['box']) ? 'box' : key($slides));
$tour = json_decode((string) @file_get_contents(__DIR__ . '/assets/tour/tour.json'), true);
$tour = is_array($tour) ? $tour : array();
if (portal_client()) {
    redirect(see('ch_box') ? 'portal_units.php' : 'portal.php');   // a client's home is the app, as in the HTML
}
$ST = require __DIR__ . '/includes/home_static.php';
$money0 = 'money';
$tiers = box_tiers();
$all = box_list($tier, "AND b.status = 'Live'");
$catNames = box_cats();
// every standard size of every box with its price in the Standard specification
$PR = array();
if ($show) {
    foreach (rows('SELECT box_id, w, h, d, sell FROM box_prices WHERE tier = ? AND sell > 0', array($tier)) as $r) {
        $PR[$r['box_id']][$r['h'] . 'x' . $r['w'] . 'x' . $r['d']] = (float) $r['sell'];
    }
}
$SZ = array();
foreach (rows('SELECT box_id, w, h, d FROM box_prices WHERE tier = ?', array($tier)) as $r) {
    $SZ[$r['box_id']]['w'][$r['w']] = 1;
    $SZ[$r['box_id']]['h'][$r['h']] = 1;
    $SZ[$r['box_id']]['d'][$r['d']] = 1;
}
$pid = function ($b) {
    return !empty($b['model_id']) ? $b['model_id'] : strtolower(preg_replace('/[^A-Za-z0-9]/', '', $b['code']));
};
$byCode = array();
$shop = array();
$count = array();
foreach ($all as $b) {
    $byCode[$b['code']] = $b;
    if (empty($SZ[$b['id']])) {
        continue;
    }
    $s = $SZ[$b['id']];
    foreach ($s as $k => $v) {
        $s[$k] = array_keys($v);
        sort($s[$k]);
    }
    // the size first shown: the box's own, at 580 deep where it is made 560 and 580 (as on the HTML page)
    $d0 = (int) $b['def_d'] === 560 && in_array(580, $s['d']) ? 580 : (int) $b['def_d'];
    $pr = array();
    if (isset($PR[$b['id']])) {
        foreach ($PR[$b['id']] as $k => $v) {
            $pr[$k] = box_adjusted($v, $b, $tier);
        }
    }
    $shop[] = array('b' => $b, 'pid' => $pid($b), 's' => $s, 'def' => array((int) $b['def_h'], (int) $b['def_w'], $d0), 'pr' => $pr);
    $count[$b['cat']] = isset($count[$b['cat']]) ? $count[$b['cat']] + 1 : 1;
}
$nBoxes = count($shop);
// the kitchen of the drawing: code, H, W, D, how many
$kit = array();
foreach (array(array('TU-PN', 2100, 600, 580, 1), array('BU-3D', 720, 600, 580, 1), array('SK-1S', 720, 600, 580, 1), array('HB-2S', 720, 800, 580, 1), array('BU-1S', 720, 450, 580, 1), array('WU-1S', 720, 450, 300, 1),
             array('PN-FL', 2100, 100, 18, 1), array('PN-FL', 720, 150, 18, 2)) as $k) {
    if (!isset($byCode[$k[0]])) {
        continue;
    }
    $b = $byCode[$k[0]];
    $hit = null;
    foreach ($shop as $sh) {
        if ($sh['b']['id'] === $b['id']) {
            $hit = $sh;
        }
    }
    if (!$hit) {
        continue;
    }
    if (!in_array($k[3], $hit['s']['d'])) {
        $k[3] = (int) $b['def_d'];
    }
    if (!in_array($k[1], $hit['s']['h']) || !in_array($k[2], $hit['s']['w'])) {
        continue;
    }
    $key = $k[1] . 'x' . $k[2] . 'x' . $k[3];
    for ($i = 0; $i < $k[4]; $i++) {
        $kit[] = array('pid' => $hit['pid'], 'name' => $b['name'], 'H' => $k[1], 'W' => $k[2], 'D' => $k[3], 'price' => isset($hit['pr'][$key]) ? $hit['pr'][$key] : 0);
    }
}
$kitTotal = 0;
foreach ($kit as $k) {
    $kitTotal += $k['price'];
}
$__ph = trim((string) setting('company_phone'));
$__tel = preg_replace('/[^0-9+]/', '', $__ph);
$__wa = preg_replace('/[^0-9]/', '', (string) setting('company_whatsapp')) ?: preg_replace('/[^0-9]/', '', $__ph);
if (strlen($__wa) === 10) {
    $__wa = '91' . $__wa;
}
$__map = function ($a) {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($a);
};
$topCats = array('base', 'wall', 'tall', 'drawer', 'sink', 'corner', 'loft');
$ICO = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 10h15l-1.6 9.1a2 2 0 0 1-2 1.6H8.1a2 2 0 0 1-2-1.6z"/><path d="M9 10l3-6 3 6"/><path d="M10 14v3M14 14v3"/></svg>';
$PIN = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.800 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(setting('site_headline')) ?> · Boxkart</title><meta name="description" content="<?= e(setting('site_intro')) ?>">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/css/app.css?v=2"><link rel="stylesheet" href="assets/css/theme.css?v=5"><link rel="stylesheet" href="assets/css/site.css?v=10"><link rel="stylesheet" href="assets/css/home266.css?v=3">
</head><body class="guest view-home">
<header class="nhh" id="nhh">
  <a class="nhh-b" href="home.php" aria-label="Boxkart, modular units and box ordering platform: home"><img src="assets/logo-full.svg" alt="Boxkart"></a>
  <nav aria-label="On this page"><a href="#nh-shop">Order box units</a><a href="#nh-how">How it works</a><a href="#nh-ways">Ways to order</a><a href="#nh-contact">Contact</a></nav>
  <div class="nhh-r"><?php if ($__tel !== ''): ?><a class="nhh-call" href="tel:<?= e($__tel) ?>" aria-label="Call Boxkart on <?= e($__ph) ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></a><?php endif; ?>
    <a class="nhh-btn" href="join.php">Request a login</a><a class="nhh-btn pri" href="portal_login.php">Login</a></div>
</header>
<?php foreach (array('ok', 'err', 'warn') as $__f): if (!empty($_SESSION['flash'][$__f])): ?><div class="nh-flash"><div class="flash <?= $__f ?>"><?= e($_SESSION['flash'][$__f]) ?></div></div><?php unset($_SESSION['flash'][$__f]); endif; endforeach; ?>
<div class="nh" id="view-home">
<section class="nh-top" id="nh-top" aria-labelledby="nh-h1"><div class="nh-in">
    <p class="nh-eye lt">Made in Coimbatore · B2B platform</p>
    <h1 class="nh-h1" id="nh-h1"><?= e(setting('site_headline')) ?></h1>
    <p class="nh-sub">For designers, architects, engineers and carpenters.</p>
    <div class="nh-btns c"><button type="button" class="nh-btn wh" data-go="nh-shop">Order box units</button><button type="button" class="nh-btn ln" data-href="join.php">Request a login</button></div>
    <h2 class="nh-h2t">From your drawing to boxes at your site.</h2>
    <div class="nh-figs"><figure class="nh-f2d"><img src="assets/home/kit1.svg" width="852" height="592" alt="Front drawing of a kitchen from wall to wall, 3300 mm, sizes in mm: a tall pantry unit, drawer unit, sink unit, hob unit and base unit, with wall units over them and filler strips at the ends." decoding="async"><figcaption>2D drawing, sizes in mm. Figures with + are heights from the floor.</figcaption></figure>
      <span class="nh-arr"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"/></svg></span>
      <figure class="nh-f3d"><img src="assets/home/kit2.svg" alt="The same kitchen in 3D. Base units are 580 deep and wall units 300 deep." decoding="async"><figcaption>The same boxes in 3D, depths in mm</figcaption></figure></div>
    <div class="nh-chips"><?php foreach ($kit as $__n => $k): ?><span class="nh-chip"><span class="nh-num"><?= $__n + 1 ?></span><span class="nh-cn"><?= e($k['name']) ?><span class="mono nh-csz"><?= $k['H'] ?> H × <?= $k['W'] ?> W × <?= $k['D'] ?> D mm</span></span><?php if ($show && $k['price'] > 0): ?><b class="mono"><?= $money0($k['price']) ?></b><?php endif; ?></span><?php endforeach; ?></div>
<?php if ($show && $kitTotal > 0): ?>
    <p class="nh-note">Actual price of each box at the size in the drawing, <?= e($tiers[$tier]['name']) ?> specification, before GST.</p>
    <div class="nh-btns c gb-kitrow"><button type="button" class="nh-btn wh" data-act="gb-kit"><span aria-hidden="true"><?= $ICO ?></span><span>Add all these boxes to your basket</span><b class="mono gb-kitt"><?= $money0($kitTotal) ?></b></button></div>
<?php endif; ?>
  </div></section>
<?php if ($slides): ?><div class="nh-car">
<div class="hc" id="ways">
  <div class="hc-tabs" role="tablist" aria-label="Ways to order">
<?php $__i = 0;
foreach ($slides as $k => $w): $__i++; ?>
    <button type="button" role="tab" class="hc-tab" data-way="<?= e($k) ?>" aria-selected="<?= $k === $first ? 'true' : 'false' ?>"><small><?= sprintf('%02d', $__i) ?></small><?= e($w['name']) ?></button>
<?php endforeach; ?>
    <span class="hc-arrows"><button type="button" data-hc="-1" aria-label="Previous">&#8249;</button><button type="button" data-hc="1" aria-label="Next">&#8250;</button></span>
  </div>
<?php $__i = 0;
foreach ($slides as $k => $w): $__i++;
    $T = isset($tour[$w['tour']]) ? $tour[$w['tour']] : null; ?>
  <section class="hc-slide" data-way="<?= e($k) ?>" role="tabpanel"<?= $k === $first ? '' : ' hidden' ?>>
    <div class="hc-text">
      <div class="eyebrow"><?= sprintf('%02d', $__i) ?> · <?= e(strtoupper($w['lab'])) ?></div>
      <h2><?= e($w['h']) ?></h2><p><?= e($w['p']) ?></p>
      <ol class="hc-steps"><?php foreach ($w['steps'] as $__n => $__s): ?><li><i><?= $__n + 1 ?></i><span><b><?= e($__s[0]) ?></b><?= e($__s[1]) ?></span></li><?php endforeach; ?></ol>
      <div class="hc-cta"><?php if (portal_client()): ?><a class="btn" href="<?= $k === 'box' ? 'catalogue.php' : 'portal_request.php?ch=' . e($k) ?>"><?= $k === 'box' ? 'Order boxes' : 'Open ' . e($w['name']) ?></a>
<?php else: ?><a class="btn" href="portal_login.php">&#128274; <?= e($w['cta']) ?></a><a class="btn ghost" href="join.php">Request a login</a><?php endif; ?>
<?php if (isset($w['more'])): ?><a class="hc-more" href="<?= e($w['more'][0]) ?>"><?= e($w['more'][1]) ?> &rarr;</a><?php endif; ?></div>
    </div>
<?php if ($T): ?>
    <div class="hv" data-tour="<?= e($w['tour']) ?>">
      <div class="hv-bar"><span class="lab"><?= e(strtoupper($w['name'])) ?></span><b><?= e($T['title']) ?></b><span class="rec"><i></i>Auto-playing demo</span></div>
      <div class="hv-stage"><img alt="<?= e($T['title']) ?>" src="assets/tour/<?= e($w['tour']) ?>-0.webp" width="900" height="863"<?= $k === $first ? '' : ' loading="lazy"' ?>>
        <div class="hv-cap"><span class="n"><?= e($T['frames'][0]['n']) ?></span><span><b><?= e($T['frames'][0]['b']) ?></b><span class="s"><?= e($T['frames'][0]['s']) ?></span></span></div></div>
      <div class="hv-ctl"><button type="button" class="hv-play" aria-label="Pause the demo">&#10074;&#10074;</button>
        <div class="hv-prog" style="grid-template-columns:repeat(<?= count($T['ch']) ?>,minmax(0,1fr))"><?php foreach ($T['ch'] as $__n => $__c): ?><button type="button" data-ch="<?= $__n ?>"><i><u></u></i><span><?= $__n + 1 ?> · <?= e($__c) ?></span></button><?php endforeach; ?></div></div>
    </div>
<?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
<script>window.B360_TOUR = <?= json_encode($tour) ?>;</script>
<script src="assets/js/tour.js?v=1"></script>
</div><?php endif; ?>
<div class="nh-main">
<section class="nh-sec gb-shop" id="nh-shop" aria-labelledby="nh-shop-h"><div class="nh-head l"><p class="nh-eye">Order box units</p><h2 class="nh-h2" id="nh-shop-h">Pick your boxes</h2>
    <p class="nh-lead"><?= $show ? 'Choose a size, see the actual price and add boxes to your basket. Log in when you are ready to order.' : 'Every box we make, with its standard sizes. Log in to see prices and order.' ?></p></div>
    <div class="gb-tools"><div class="gb-cats" id="gb-cats" role="group" aria-label="Categories"><button type="button" class="gb-cat" data-cat="all" aria-pressed="true"><span>All units</span><span class="n mono"><?= $nBoxes ?></span></button><?php
foreach ($topCats as $c): if (!empty($count[$c])): ?><button type="button" class="gb-cat" data-cat="<?= e($c) ?>" aria-pressed="false"><span><?= e($catNames[$c]['name']) ?></span><span class="n mono"><?= $count[$c] ?></span></button><?php endif; endforeach; ?>
<label class="gb-sel"><span class="sr">More categories</span><select id="gb-catsel"><option value="">More categories</option><?php foreach ($catNames as $c => $cn): if (!in_array($c, $topCats, true) && !empty($count[$c])): ?><option value="<?= e($c) ?>"><?= e($cn['name']) ?> · <?= $count[$c] ?></option><?php endif; endforeach; ?></select></label></div>
      <div class="gb-tr"><label class="gb-search" for="gb-q"><span class="sr">Search boxes</span><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg><input type="search" id="gb-q" placeholder="Search, e.g. wall unit or WU-1S" autocomplete="off"></label>
      <div class="gb-vm" id="gb-vm" role="group" aria-label="Pictures"><button type="button" data-vm="3d" aria-pressed="false">3D</button><button type="button" data-vm="2d" aria-pressed="true">2D with sizes</button></div></div></div>
    <p class="gb-count" id="gb-count" aria-live="polite"></p>
    <div class="gb-grid" id="gb-grid">
<?php foreach ($shop as $sh): $b = $sh['b']; $pk = box_pic_key($b['code']); $dk = implode('x', $sh['def']); ?>
<article class="gb-card" hidden data-pid="<?= e($sh['pid']) ?>" data-cat="<?= e($b['cat']) ?>" data-name="<?= e($b['name']) ?>" data-t="<?= e(mb_strtolower($b['code'] . ' ' . $b['name'] . ' ' . $b['cat_name'])) ?>"<?= $show ? " data-pr='" . e(json_encode($sh['pr'])) . "'" : '' ?>>
  <?php if ($pk !== ''): ?><div class="gb-pic"><img data-k="<?= e($pk) ?>" data-src="assets/boxpics/<?= e($pk) ?>-2d.svg" alt="<?= e($b['name']) ?>" width="480" height="400"></div><?php else: ?><div class="gb-pic none"><svg viewBox="0 0 64 64"><path d="M32 8 10 19v26l22 11 22-11V19z"/><path d="M10 19l22 11 22-11M32 30v26"/></svg></div><?php endif; ?>
  <div class="gb-body"><p class="gb-catl"><?= e($b['cat_name']) ?></p><h3><?= e($b['name']) ?></h3>
    <div class="gb-szs"><?php foreach (array('H' => array('h', 0, 'Height'), 'W' => array('w', 1, 'Width'), 'D' => array('d', 2, 'Depth')) as $L => $x): ?><label class="gb-sz"><span><?= $L ?></span><select data-gbsz="<?= $L ?>" aria-label="<?= $x[2] ?> in mm"><?php foreach ($sh['s'][$x[0]] as $v): ?><option value="<?= $v ?>"<?= $v === $sh['def'][$x[1]] ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label><?php endforeach; ?><span class="gb-mm">mm</span></div>
    <div class="gb-buy"><p class="gb-price"><?php if ($show): ?><b class="mono"><?= isset($sh['pr'][$dk]) ? $money0($sh['pr'][$dk]) : '—' ?></b> <span>+ GST</span><?php endif; ?></p><div class="gb-ctl"><?php if ($show): ?><button type="button" class="gb-add" data-act="gb-add" aria-label="Add <?= e($b['name']) ?> to your basket"><span aria-hidden="true">+</span> <span>Add</span></button><?php else: ?><a class="gb-add" href="portal_login.php" style="text-decoration:none">Login</a><?php endif; ?></div></div></div></article>
<?php endforeach; ?>
    </div>
    <div class="gb-more" id="gb-more" hidden><button type="button" class="nh-btn out" id="gb-morebtn"><span>Show more boxes</span> <span class="mono" id="gb-moren"></span></button></div>
    <p class="gb-fine"><?= $show ? 'Prices are per box at the ' . e($tiers[$tier]['name']) . ' specification, before GST. After you log in you can also choose custom sizes and your own specification.' : 'After you log in you can choose custom sizes and your own specification.' ?></p></section>
<?php if ($slides): echo $ST['ways_head'], '<div class="nh-wgrid">';
    $__n = 0;
    foreach ($ST['ways'] as $k => $h) {
        if (isset($slides[$k])) {
            $__n++;
            echo preg_replace('/<span class="nh-wn mono">\d+<\/span>/', '<span class="nh-wn mono">' . sprintf('%02d', $__n) . '</span>', str_replace('{N}', $nBoxes, $h));
        }
    }
    echo '</div></section>';
endif;
echo $ST['box'];
echo $ST['how'];
echo $ST['also_open'];
if (see('mart_public')) {
    echo str_replace(array('data-act="pub187" data-k="mart"', '<span class="nh-badge mono">When switched on</span>'), array('data-href="mart.php"', ''), $ST['mart']);
} else {
    echo str_replace(array('data-act="pub187" data-k="mart"', 'When switched on'), array('data-href="portal_login.php"', 'For clients, after login'), $ST['mart']);
}
echo $ST['partner'], '</section>';
?>
<section class="nh-contact" id="nh-contact" aria-labelledby="nh-contact-h"><div class="nh-ct-l"><h2 class="nh-h2s" id="nh-contact-h">Talk to us</h2><div class="nh-btns">
      <?php if ($__tel !== ''): ?><a class="nh-btn pri mono" href="tel:<?= e($__tel) ?>"><?= e($__ph) ?></a><?php endif; ?>
      <?php if ($__wa !== ''): ?><a class="nh-btn out" href="https://wa.me/<?= e($__wa) ?>?text=<?= rawurlencode('Hello Boxkart, I would like to know more about ordering modular units and boxes.') ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      <a class="nh-btn out" href="enquiry.php">Send an enquiry</a></div></div>
    <div class="nh-locs"><?php foreach (array('Office' => setting('company_address'), 'Factory' => setting('factory_address')) as $__t => $__a): if (trim((string) $__a) !== ''): ?><a class="nh-loc" href="<?= e($__map($__a)) ?>" target="_blank" rel="noopener"><?= $PIN ?><span><b><?= $__t ?></b><span><?= e($__a) ?></span></span></a><?php endif; endforeach; ?></div></section>
</div>
<footer class="nh-foot" id="nh-foot"><div class="nh-fin"><span class="nh-fb">Boxkart<?= trim((string) setting('company_web')) !== '' ? ' · ' . e(setting('company_web')) : '' ?></span>
    <nav class="nh-fl" aria-label="Footer"><button type="button" data-go="nh-how">How it works</button><button type="button" data-go="nh-shop">Order box units</button><button type="button" data-href="portal_login.php">Log in</button><button type="button" data-go="nh-contact">Contact</button></nav></div>
    <div class="nh-fin sm"><span>© <?= date('Y') ?> Boxkart.</span>
    <nav class="nh-fl" aria-label="More"><button type="button" data-href="join.php">Request a login</button><button type="button" data-href="policy.php?p=terms">Terms of use</button><button type="button" data-href="policy.php?p=privacy">Privacy policy</button><button type="button" data-href="policy.php?p=refund">Refund and cancellation</button><button type="button" data-href="login.php">Boxkart team login</button></nav></div></footer>
</div>
<script>window.BK_KIT = <?= json_encode($show ? $kit : array()) ?>;</script>
<script src="assets/js/basket.js?v=2"></script>
<script src="assets/js/lang.js?v=1"></script>
</body></html>
