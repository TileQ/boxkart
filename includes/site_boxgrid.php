<?php /** Boxkart · public site · every box with its pictures and starting price; used by the home page and the Box / units & prices page. Needs $client, $cats, $tiers, $tier, $cat, $show, $all, $count, $pm, $gridTag. */ ?>
<div class="cathead">
  <div><div class="eyebrow">BOX / UNITS MODULES AND PRICES</div><<?= $gridTag ?>>Every box and unit we make<?= $show ? ', with its starting price' : '' ?>.</<?= $gridTag ?>>
    <p class="lead"><?= $show ? 'Starting prices are per box in the ' . e($tiers[$tier]['name']) . ' specification, before GST. ' . ($client ? 'Open a box to choose the size and specification and get the exact price.' : 'Log in to choose the size and specification and get the exact price for your project.') : 'Log in to see your prices and to order.' ?></p></div>
  <?php if (!$client): ?><a class="btn" href="portal_login.php">Login for full details</a><?php endif; ?>
</div>
<div class="cattools">
  <div class="catchips" id="chips"><button type="button" data-cat="" aria-pressed="<?= $cat === '' ? 'true' : 'false' ?>">All units <i><?= count($all) ?></i></button><?php foreach ($cats as $k => $c): if (!empty($count[$k])): ?><button type="button" data-cat="<?= e($k) ?>" aria-pressed="<?= $cat === $k ? 'true' : 'false' ?>"><?= e($c['name']) ?> <i><?= (int) $count[$k] ?></i></button><?php endif; endforeach; ?></div>
  <div class="catright">
    <label><span>SEARCH</span><input type="search" id="q" placeholder="Name or code, e.g. WD-2S"></label>
    <label><span>SPECIFICATION</span><select onchange="location.href='catalogue.php?tier='+this.value"><?php foreach ($tiers as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $tier ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></label>
    <label><span>PICTURES</span><div class="bpall"><?php foreach (array('2d' => '2D', '3d' => '3D render', 'open' => 'Open', '360' => '360°') as $m => $t): ?><button type="button" data-bpall="<?= $m ?>" aria-pressed="<?= $m === $pm ? 'true' : 'false' ?>"><?= $t ?></button><?php endforeach; ?></div></label>
  </div>
</div>
<div class="cards wide" id="cards">
<?php foreach ($all as $b):
    $href = $client && see('ch_box') ? 'portal_box.php?id=' . (int) $b['id'] . '&tier=' . $tier : ($client ? '' : 'portal_login.php'); ?>
  <div class="bcard" data-c="<?= e($b['cat']) ?>" data-t="<?= e(mb_strtolower($b['code'] . ' ' . $b['name'] . ' ' . $b['cat_name'])) ?>"<?= $cat !== '' && $cat !== $b['cat'] ? ' hidden' : '' ?>>
    <?= box_pic_html($b['code'], $b['name'], $pm) ?>
    <span class="code"><?= e($b['code']) ?> · <?= e($b['cat_name']) ?></span><b><?= e($b['name']) ?></b>
    <span class="sz"><?= (int) $b['def_w'] ?> × <?= (int) $b['def_h'] ?> × <?= (int) $b['def_d'] ?> mm</span>
    <div class="prrow"><?php if ($show && $b['sell']): ?><span class="pr"><small>from</small> <?= money(portal_price($b['sell'], $client)) ?> <small><?= $client && $client['tier_pct'] > 0 ? 'your price' : '+ GST' ?></small></span><?php elseif (!$show): ?><span class="pr"><small>Log in for the price</small></span><?php else: ?><span class="pr"><small>Price on request</small></span><?php endif; ?>
      <?php if ($href !== ''): ?><a class="mini go" href="<?= e($href) ?>"><?= $client ? 'Choose size' : 'Login to order' ?></a><?php endif; ?></div>
  </div>
<?php endforeach; ?>
</div>
<div class="empty" id="none" hidden>No box matches. Clear the search or choose All units.</div>
<script>
(function () {
  var cat = <?= json_encode($cat) ?>, q = document.getElementById('q'), cards = document.querySelectorAll('#cards .bcard');
  function apply() { var s = q.value.trim().toLowerCase(), n = 0; cards.forEach(function (c) { var ok = (!cat || c.dataset.c === cat) && (!s || c.dataset.t.indexOf(s) >= 0); c.hidden = !ok; if (ok) n++; }); document.getElementById('none').hidden = n > 0; }
  document.getElementById('chips').addEventListener('click', function (e) { var b = e.target.closest('[data-cat]'); if (!b) return; cat = b.dataset.cat; this.querySelectorAll('[data-cat]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); }); apply(); });
  q.addEventListener('input', apply);
})();
</script>
