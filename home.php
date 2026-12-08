<?php
/** B360 · public website · home */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$tier = box_default_tier();
$show = see('prices_public') || portal_client();
$cats = array();
foreach (box_cats() as $k => $c) {
  $n = (int) val("SELECT COUNT(*) FROM boxes WHERE cat = ? AND status = 'Live'", array($k));
  if ($n) {
    $from = val("SELECT MIN(p.sell) FROM box_prices p JOIN boxes b ON b.id = p.box_id WHERE b.cat = ? AND b.status = 'Live' AND p.tier = ? AND p.sell > 0", array($k, $tier));
    $cats[] = array($k, $c['name'], $n, $from, box_pic_key(val("SELECT code FROM boxes WHERE cat = ? AND status = 'Live' ORDER BY id LIMIT 1", array($k))));
  }
}
$__nb = (int) val("SELECT COUNT(*) FROM boxes WHERE status = 'Live'");
$__adv = (int) setting('order_advance_pct', 50);
// the five ways to order, as on the HTML site: text on the left, its auto-playing demo on the right
$slides = array(
  'room' => array(
    'tour' => 'rooms',
    'name' => 'Room planner',
    'lab' => 'Room planner',
    'h' => 'Draw the room. Fit the boxes wall by wall.',
    'p' => 'Enter the room with its doors and windows, then place base units, wall units and lofts. Every run, corner, opening and the ceiling height is checked to the millimetre.',
    'steps' => array(array('Draw the room', 'Its size, doors and windows.'), array('Fit the boxes', 'Base units, wall units and lofts.'), array('Check the fit', 'Each problem with its fix, or auto-fit.'), array('See it in 3D', 'Walk around the room before you order.'), array('Place the order', 'Approve the quotation and pay the advance.')),
    'cta' => 'Login to open the room planner'
  ),
  'box' => array(
    'tour' => 'box',
    'name' => 'Box / units',
    'lab' => 'Box / units modules and prices',
    'h' => 'Every box and unit we make, with its price.',
    'p' => $__nb . ' modular units: kitchen, wardrobes, living and TV, study, bedroom, bathroom, pooja and utility, plus shutters and panels. The price follows the size and specification you choose.',
    'steps' => array(array('Pick a box', $__nb . ' models in ' . count($cats) . ' categories.'), array('Set the size', 'Standard, or custom to the millimetre.'), array('Choose the spec', 'Economy to Premium, or your own.'), array('Place the order', 'Send the quote to B360 and confirm it.')),
    'cta' => 'Login for full details',
    'more' => array('catalogue.php', 'See all box / unit prices')
  ),
  'cutlist' => array(
    'tour' => 'cut',
    'name' => 'Cutlist Pro',
    'lab' => 'Cutlist Pro',
    'h' => 'Send your cutlist. We cut, edge-band and deliver.',
    'p' => 'Upload your cutlist or type it in. B360 sorts the panels by material, plans the sheets, prices the boards, cutting and edge band, and sends the quotation for you to approve.',
    'steps' => array(array('Send your cutlist', 'Upload CSV or Excel, or type it.'), array('Materials sorted', 'Each board matched to a B360 board.'), array('Quotation', 'Sheets, cutting, edge band, delivery.'), array('Place the order', 'Approve the quotation; we cut, edge-band and deliver.')),
    'cta' => 'Login to open Cutlist Pro'
  ),
  'drawing' => array(
    'tour' => 'design',
    'name' => 'Upload design',
    'lab' => 'Upload design',
    'h' => 'Send your drawings. B360 prepares the quote.',
    'p' => 'Upload your design with the sizes you know. The B360 estimator breaks it into boxes, panels and other modular parts and sends you a priced quote. Nothing is charged for the quote.',
    'steps' => array(array('Send the drawings', 'PDF, DWG, DXF, SketchUp or images.'), array('B360 estimates', 'Every box worked out from your drawing.'), array('Review the quote', 'Approve it or ask for changes.'), array('Place the order', 'Pay the ' . $__adv . '% advance to start.')),
    'cta' => 'Login to upload a design'
  ),
  'm2d' => array(
    'tour' => 'm2d',
    'name' => 'M2D Project',
    'lab' => 'M2D · measurement to delivery',
    'h' => 'Give us the site. We measure, make and deliver.',
    'p' => 'B360 visits the site, measures every wall, prepares the quote and delivers the boxes.',
    'steps' => array(array('Book the visit', 'We fix the day with you.'), array('B360 measures', 'Every wall, opening and service point.'), array('Quote and plans', 'Approve it or ask for changes.'), array('Place the order', 'Approve, pay the advance; track it to your site.')),
    'cta' => 'Login to start an M2D project'
  ),
);
foreach (array_keys($slides) as $k) {
  if (!see('ch_' . $k)) {
    unset($slides[$k]);
  }
}
$ways = $slides;
$first = isset($slides[get('way')]) ? get('way') : (isset($slides['box']) ? 'box' : key($slides));
$tour = json_decode((string) @file_get_contents(__DIR__ . '/assets/tour/tour.json'), true);
$tour = is_array($tour) ? $tour : array();
portal_head('Modular boxes at factory prices', 'home.php');
?>
<section class="ghero">
  <div class="eyebrow">B360 · MODULAR UNITS ORDER PLATFORM</div>
  <h1><?= e(setting('site_headline')) ?></h1>
  <p><?= e(setting('site_intro')) ?></p>
  <div class="gchips"><span>Standard and custom unit models</span><span>Custom
      specifications</span><span><?= count($slides) ?> ways to order</span><span>Tracked to delivery QC</span><span>Made
      in Coimbatore</span></div>
  <div class="gsteps"><a class="on" href="join.php"><i>1</i>Request login</a><b>›</b><a href="catalogue.php"><i>2</i>See
      box prices</a><b>›</b><a href="portal_login.php"><i>3</i>Select and
      order</a><b>›</b><span><i>4</i>Manufacture</span><b>›</b><span><i>5</i>Delivery</span></div>
</section>
<div class="hc" id="ways">
  <div class="hc-tabs" role="tablist" aria-label="Ways to order">
    <?php $__i = 0;
    foreach ($slides as $k => $w):
      $__i++; ?>
      <button type="button" role="tab" class="hc-tab" data-way="<?= e($k) ?>"
        aria-selected="<?= $k === $first ? 'true' : 'false' ?>"><small><?= sprintf('%02d', $__i) ?></small><?= e($w['name']) ?></button>
    <?php endforeach; ?>
    <span class="hc-arrows"><button type="button" data-hc="-1" aria-label="Previous">&#8249;</button><button
        type="button" data-hc="1" aria-label="Next">&#8250;</button></span>
  </div>
  <?php $__i = 0;
  foreach ($slides as $k => $w):
    $__i++;
    $T = isset($tour[$w['tour']]) ? $tour[$w['tour']] : null; ?>
    <section class="hc-slide" data-way="<?= e($k) ?>" role="tabpanel" <?= $k === $first ? '' : ' hidden' ?>>
      <div class="hc-text">
        <div class="eyebrow"><?= sprintf('%02d', $__i) ?> · <?= e(strtoupper($w['lab'])) ?></div>
        <h2><?= e($w['h']) ?></h2>
        <p><?= e($w['p']) ?></p>
        <ol class="hc-steps"><?php foreach ($w['steps'] as $__n => $__s): ?>
            <li><i><?= $__n + 1 ?></i><span><b><?= e($__s[0]) ?></b><?= e($__s[1]) ?></span></li><?php endforeach; ?>
        </ol>
        <div class="hc-cta"><?php if (portal_client()): ?><a class="btn"
              href="<?= $k === 'box' ? 'catalogue.php' : 'portal_request.php?ch=' . e($k) ?>"><?= $k === 'box' ? 'Order boxes' : 'Open ' . e($w['name']) ?></a>
          <?php else: ?><a class="btn" href="portal_login.php">&#128274; <?= e($w['cta']) ?></a><a class="btn ghost"
              href="join.php">Request a login</a><?php endif; ?>
          <?php if (isset($w['more'])): ?><a class="hc-more" href="<?= e($w['more'][0]) ?>"><?= e($w['more'][1]) ?>
              &rarr;</a><?php endif; ?>
        </div>
      </div>
      <?php if ($T): ?>
        <div class="hv" data-tour="<?= e($w['tour']) ?>">
          <div class="hv-bar"><span class="lab"><?= e(strtoupper($w['name'])) ?></span><b><?= e($T['title']) ?></b><span
              class="rec"><i></i>Auto-playing demo</span></div>
          <div class="hv-stage"><img alt="<?= e($T['title']) ?>" src="assets/tour/<?= e($w['tour']) ?>-0.webp" width="900"
              height="718" <?= $k === $first ? '' : ' loading="lazy"' ?>>
            <div class="hv-cap"><span
                class="n"><?= e($T['frames'][0]['n']) ?></span><span><b><?= e($T['frames'][0]['b']) ?></b><span
                  class="s"><?= e($T['frames'][0]['s']) ?></span></span></div>
          </div>
          <div class="hv-ctl"><button type="button" class="hv-play" aria-label="Pause the demo">&#10074;&#10074;</button>
            <div class="hv-prog" style="grid-template-columns:repeat(<?= count($T['ch']) ?>,minmax(0,1fr))">
              <?php foreach ($T['ch'] as $__n => $__c): ?><button type="button"
                  data-ch="<?= $__n ?>"><i><u></u></i><span><?= $__n + 1 ?> ·
                    <?= e($__c) ?></span></button><?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>
<script>window.B360_TOUR = <?= json_encode($tour) ?>;</script>
<script src="assets/js/tour.js?v=1"></script>
<?php
$SC = require __DIR__ . '/includes/site_content.php';
$__advt = function ($t) use ($__adv) {
  return str_replace('{adv}', $__adv, $t);
};
$__ph = trim((string) setting('company_phone'));
$__tel = preg_replace('/[^0-9+]/', '', $__ph);
$__map = function ($a) {
  return 'https://maps.google.com/?q=' . rawurlencode($a);
};
// the box grid, as on the Box / units & prices page
$client = portal_client();
$cats = box_cats();
$tiers = box_tiers();
$cat = '';
$all = box_list($tier, "AND b.status = 'Live'");
$count = array();
foreach ($all as $b) {
  $count[$b['cat']] = isset($count[$b['cat']]) ? $count[$b['cat']] + 1 : 1;
}
$pm = '3d';
$gridTag = 'h2';
?>
<a class="flband" href="partner_join.php"><span><small>B360 PARTNER NETWORK</small><b>Are you a designer or
      engineer?</b> Be part of the B360 team</span><i>Become a Partner &rarr;</i></a>

<section class="hsec" id="models"><?php include __DIR__ . '/includes/site_boxgrid.php'; ?></section>
<script src="assets/js/boxpic.js?v=1"></script>

<section class="hsec" id="access">
  <div class="eyebrow">CLIENT ACCOUNT</div>
  <h2>Everything else opens after login.</h2>
  <div class="htwo">
    <div class="hbox">
      <h3>What you get in your account</h3>
      <ul class="hlocked"><?php foreach ($SC['account'] as $__a): ?>
          <li><i>&#128274;</i>
            <div><b><?= e($__a[0]) ?></b><span><?= e($__a[1]) ?></span></div>
          </li><?php endforeach; ?>
      </ul>
    </div>
    <div class="hbox">
      <h3>How to get access</h3>
      <ol class="hsteps">
        <li><i>1</i>
          <div><b>Request a login</b><span>Fill in the login request form with your firm details.</span></div>
        </li>
        <li><i>2</i>
          <div><b>B360 approves</b><span>We review the login request and send your login details. The login is free: you
              pay only for what you order.</span></div>
        </li>
        <li><i>3</i>
          <div><b>Login and order</b><span>Pick boxes or send your requirement, and send the order for
              confirmation.</span></div>
        </li>
      </ol>
      <div class="hc-cta"><a class="btn" href="join.php">Request a login</a><a class="btn ghost"
          href="portal_login.php">Login</a></div>
    </div>
  </div>
</section>

<?php if (isset($slides['room'])): ?>
  <section class="hsec" id="layouts">
    <div class="eyebrow">PLAN YOUR KITCHEN</div>
    <h2>Pick a layout. We plan the room with it.</h2>
    <p class="lead">Tell us the room size and openings; every run is checked against walls, corners, windows and the
      ceiling.</p>
    <div class="hlays"><?php foreach ($SC['layouts'] as $__l): ?><a
          href="<?= $client ? 'portal_request.php?ch=room' : 'portal_login.php' ?>"><svg viewBox="0 0 28 22"
            aria-hidden="true">
            <rect x="3" y="3" width="22" height="16" fill="none" stroke="currentColor" stroke-width="1" opacity=".35" />
            <path d="<?= e($__l[2]) ?>" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="square" />
          </svg><b><?= e($__l[0]) ?></b><span><?= e($__l[1]) ?></span></a><?php endforeach; ?></div>
  </section>
<?php endif; ?>

<section class="hsec" id="factory">
  <div class="hsec-head">
    <div>
      <div class="eyebrow">OUR FACTORY</div>
      <h2>Every box is made in our own factory.</h2>
      <p class="lead">We cut, edge-band, bore and assemble every box ourselves, so we control the quality, the cost and
        the dispatch date from raw board to your site.</p>
    </div>
    <?php if ($__tel !== ''): ?><a class="btn ghost" href="tel:<?= e($__tel) ?>">Book a factory visit</a><?php endif; ?>
  </div>
  <ol class="hflow"><?php foreach ($SC['factory_steps'] as $__n => $__s): ?>
      <li><small><?= sprintf('%02d', $__n + 1) ?></small><b><?= e($__s[0]) ?></b><span><?= e($__s[1]) ?></span></li>
    <?php endforeach; ?>
  </ol>
  <div class="htwo" style="margin-top:16px">
    <div class="hbox">
      <h3>Our machines</h3>
      <div class="hchips"><?php foreach ($SC['machines'] as $__m): ?><span><?= e($__m) ?></span><?php endforeach; ?>
      </div>
    </div>
    <div class="hbox">
      <h3>Checked before it leaves</h3>
      <div class="hnums"><?php foreach ($SC['checks'] as $__c): ?>
          <div><b><?= e($__c[0]) ?></b><span><?= e($__c[1]) ?></span></div><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="hsec" id="process">
  <div class="eyebrow">HOW AN ORDER WORKS</div>
  <h2>From quote to your site in six steps.</h2>
  <ol class="hflow six"><?php foreach ($SC['process'] as $__n => $__s): ?>
      <li><small><?= sprintf('%02d', $__n + 1) ?></small><b><?= e($__s[0]) ?></b><span><?= e($__advt($__s[1])) ?></span>
      </li><?php endforeach; ?>
  </ol>
</section>

<section class="hsec" id="visit">
  <div class="hsec-head">
    <div>
      <div class="eyebrow">VISIT US</div>
      <h2>Office and factory.</h2>
      <p class="lead">See the boards, finishes and finished boxes in person. Call before you come.</p>
    </div>
    <?php if ($__tel !== ''): ?><a class="btn ghost" href="tel:<?= e($__tel) ?>">Book a factory visit</a><?php endif; ?>
  </div>
  <div class="htwo">
    <?php foreach (array(array('Office · Coimbatore', setting('company_address')), array('Factory · Coimbatore', $SC['factory_address'])) as $__v):
      if (trim((string) $__v[1]) !== ''): ?>
        <div class="hbox">
          <h3><?= e($__v[0]) ?></h3>
          <p><?= nl2br(e($__v[1])) ?></p>
          <div class="hc-cta" style="margin-top:12px"><?php if ($__tel !== ''): ?><a class="btn ghost"
                href="tel:<?= e($__tel) ?>">&#9742; <?= e($__ph) ?></a><?php endif; ?><a class="btn ghost" target="_blank"
              rel="noopener" href="<?= e($__map($__v[1])) ?>">Map</a></div>
        </div>
      <?php endif; endforeach; ?>
  </div>
</section>

<section class="hsec" id="faq">
  <div class="hsec-head">
    <div>
      <div class="eyebrow">QUESTIONS</div>
      <h2>Frequently asked questions</h2>
    </div>
    <div class="hc-cta"><a class="btn ghost" href="join.php">Ask us something else</a><?php if ($__tel !== ''): ?><a
          class="btn ghost" href="tel:<?= e($__tel) ?>">Call us</a><?php endif; ?></div>
  </div>
  <div class="hfaq"><?php foreach ($SC['faq'] as $__n => $__f): ?>
      <details<?= $__n === 0 ? ' open' : '' ?>>
        <summary><?= e($__f[0]) ?></summary>
        <p><?= e($__advt($__f[1])) ?></p>
        </details><?php endforeach; ?>
  </div>
</section>
<?php portal_foot();
