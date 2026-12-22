<?php
/** Boxkart · public website · a page of its own for each way to order (the HTML's v229 pages): the tabs, the way's slide with its auto-playing demo, the way in detail, prices timing and delivery, questions, a login band, the other ways, Talk to us. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/home_slides.php';
$k = get('k');
if (!isset($slides[$k])) {
    redirect('home.php#ways');
}
if (portal_client()) {
    redirect($k === 'box' ? 'portal_units.php' : 'portal_request.php?ch=' . $k);
}
$W = require __DIR__ . '/includes/way_static.php';
$ST = require __DIR__ . '/includes/home_static.php';
$w = $slides[$k];
$keys = array_keys($slides);
$pos = array_search($k, $keys, true);
$__i = $pos + 1;
$prev = $keys[($pos - 1 + count($keys)) % count($keys)];
$next = $keys[($pos + 1) % count($keys)];
$tour = json_decode((string) @file_get_contents(__DIR__ . '/assets/tour/tour.json'), true);
$tour = is_array($tour) ? $tour : array();
$T = isset($tour[$w['tour']]) ? $tour[$w['tour']] : null;
$adv = (int) setting('order_advance_pct', 80);
$fill = array('{ADV}' => $adv, '{BAL}' => 100 - $adv, '{GST}' => qty(num(setting('order_gst_pct', 18))), '{CUST}' => qty(num(setting('box_custom_pct', 5))), '{N}' => $__nb, '{C}' => count($cats));
$__ph = trim((string) setting('company_phone'));
$__tel = preg_replace('/[^0-9+]/', '', $__ph);
$__wa = preg_replace('/[^0-9]/', '', (string) setting('company_whatsapp')) ?: preg_replace('/[^0-9]/', '', $__ph);
if (strlen($__wa) === 10) {
    $__wa = '91' . $__wa;
}
$PIN = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';
$pic = array('box' => 'way1', 'room' => 'way2', 'cutlist' => 'way3', 'drawing' => 'way4', 'm2d' => 'way5');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($W[$k]['title']) ?> · Boxkart</title><meta name="description" content="<?= e($w['p']) ?>">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/css/app.css?v=2"><link rel="stylesheet" href="assets/css/theme.css?v=5"><link rel="stylesheet" href="assets/css/site.css?v=10"><link rel="stylesheet" href="assets/css/home266.css?v=3">
</head><body class="guest view-home">
<header class="nhh" id="nhh">
  <a class="nhh-b" href="home.php" aria-label="Boxkart, modular units and box ordering platform: home"><img src="assets/logo-full.svg" alt="Boxkart"></a>
  <nav aria-label="Boxkart"><a href="home.php#nh-shop">Order box units</a><a href="home.php#nh-how">How it works</a><a href="home.php#nh-ways">Ways to order</a><a href="#nh-contact">Contact</a></nav>
  <div class="nhh-r"><?php if ($__tel !== ''): ?><a class="nhh-call" href="tel:<?= e($__tel) ?>" aria-label="Call Boxkart on <?= e($__ph) ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></a><?php endif; ?>
    <a class="nhh-btn" href="join.php">Request a login</a><a class="nhh-btn pri" href="portal_login.php">Login</a></div>
</header>
<div class="nh w229" id="view-home">
  <div class="w229-bar"><a class="w229-back" href="home.php" style="text-decoration:none">← Home</a><span class="w229-crumb">Ways to order · <b><?= e($W[$k]['title']) ?></b></span></div>
  <h1 class="w229-sr"><?= e($W[$k]['title']) ?> · Boxkart</h1>
  <div class="hc-tabs" role="navigation" aria-label="Ways to order">
<?php $__n = 0; foreach ($slides as $kk => $ww): $__n++; ?>
    <a class="hc-tab" href="way.php?k=<?= e($kk) ?>"<?= $kk === $k ? ' aria-current="page" aria-selected="true"' : ' aria-selected="false"' ?>><small><?= sprintf('%02d', $__n) ?></small><?= e($ww['name']) ?></a>
<?php endforeach; ?>
    <span class="hc-arrows"><button type="button" onclick="location.href='way.php?k=<?= e($prev) ?>'" aria-label="Previous way to order">&#8249;</button><button type="button" onclick="location.href='way.php?k=<?= e($next) ?>'" aria-label="Next way to order">&#8250;</button></span>
  </div>
  <div class="nh-car w229-car"><div class="hc" id="ways">
  <section class="hc-slide" data-way="<?= e($k) ?>" role="tabpanel">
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
      <div class="hv-stage"><img alt="<?= e($T['title']) ?>" src="assets/tour/<?= e($w['tour']) ?>-0.webp" width="900" height="863">
        <div class="hv-cap"><span class="n"><?= e($T['frames'][0]['n']) ?></span><span><b><?= e($T['frames'][0]['b']) ?></b><span class="s"><?= e($T['frames'][0]['s']) ?></span></span></div></div>
      <div class="hv-ctl"><button type="button" class="hv-play" aria-label="Pause the demo">&#10074;&#10074;</button>
        <div class="hv-prog" style="grid-template-columns:repeat(<?= count($T['ch']) ?>,minmax(0,1fr))"><?php foreach ($T['ch'] as $__n => $__c): ?><button type="button" data-ch="<?= $__n ?>"><i><u></u></i><span><?= $__n + 1 ?> · <?= e($__c) ?></span></button><?php endforeach; ?></div></div>
    </div>
<?php endif; ?>
  </section>
  </div></div>
  <script>window.B360_TOUR = <?= json_encode($tour) ?>;</script>
  <script src="assets/js/tour.js?v=1"></script>
  <div class="nh-main">
<?= strtr($W[$k]['body'], $fill) ?>
    <section class="w229-band" aria-labelledby="w229-go"><div><h2 id="w229-go"><?= e($W[$k]['band_h']) ?></h2><p><?= e($W[$k]['band_p']) ?></p></div>
      <div class="nh-btns"><a class="nh-btn wh" href="join.php" style="text-decoration:none">Request a login</a><a class="nh-btn ln" href="portal_login.php" style="text-decoration:none"><?= e($W[$k]['login']) ?></a></div></section>
<?php if (count($slides) > 1): ?>
    <section class="nh-sec" aria-labelledby="w229-oth"><div class="nh-head l"><p class="nh-eye">How to order</p><h2 class="nh-h2" id="w229-oth">Other ways to order</h2></div><div class="nh-wgrid w229-oth"><?php $__n = 0; foreach ($slides as $kk => $ww): $__n++; if ($kk !== $k): ?><a class="nh-way" href="way.php?k=<?= e($kk) ?>" style="text-decoration:none"><span class="nh-wn mono"><?= sprintf('%02d', $__n) ?></span><span class="nh-wpic"><img src="assets/home/<?= $pic[$kk] ?>.svg" alt="" decoding="async"></span><span class="nh-wtx"><b><?= e($W[$kk]['name']) ?></b><span><?= e($W[$kk]['line']) ?></span></span></a><?php endif; endforeach; ?></div></section>
<?php endif; ?>
    <section class="nh-contact" id="nh-contact" aria-labelledby="nh-contact-h"><div class="nh-ct-l"><h2 class="nh-h2s" id="nh-contact-h">Talk to us</h2><div class="nh-btns">
      <?php if ($__tel !== ''): ?><a class="nh-btn pri mono" href="tel:<?= e($__tel) ?>"><?= e($__ph) ?></a><?php endif; ?>
      <?php if ($__wa !== ''): ?><a class="nh-btn out" href="https://wa.me/<?= e($__wa) ?>?text=<?= rawurlencode('Hello Boxkart, I would like to know more about ' . $W[$k]['title'] . '.') ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      <a class="nh-btn out" href="enquiry.php">Send an enquiry</a></div></div>
    <div class="nh-locs"><?php foreach (array('Office' => setting('company_address'), 'Factory' => setting('factory_address')) as $__t => $__a): if (trim((string) $__a) !== ''): ?><a class="nh-loc" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($__a) ?>" target="_blank" rel="noopener"><?= $PIN ?><span><b><?= $__t ?></b><span><?= e($__a) ?></span></span></a><?php endif; endforeach; ?></div></section>
  </div>
  <footer class="nh-foot" id="nh-foot"><div class="nh-fin"><span class="nh-fb">Boxkart<?= trim((string) setting('company_web')) !== '' ? ' · ' . e(setting('company_web')) : '' ?></span>
    <nav class="nh-fl" aria-label="Footer"><button type="button" onclick="location.href='home.php#nh-how'">How it works</button><button type="button" onclick="location.href='home.php#nh-shop'">Order box units</button><button type="button" onclick="location.href='portal_login.php'">Log in</button><button type="button" onclick="location.href='#nh-contact'">Contact</button></nav></div>
    <div class="nh-fin sm"><span>© <?= date('Y') ?> Boxkart.</span>
    <nav class="nh-fl" aria-label="More"><button type="button" onclick="location.href='join.php'">Request a login</button><button type="button" onclick="location.href='policy.php?p=terms'">Terms of use</button><button type="button" onclick="location.href='policy.php?p=privacy'">Privacy policy</button><button type="button" onclick="location.href='policy.php?p=refund'">Refund and cancellation</button><button type="button" onclick="location.href='login.php'">Boxkart team login</button></nav></div></footer>
</div>
<script src="assets/js/lang.js?v=1"></script>
</body></html>
