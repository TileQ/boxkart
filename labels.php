<?php
/** Boxkart · Labels and scan: print a label for every piece of an order, and look up any label */
require __DIR__ . '/includes/init.php';

$orders = prod_orders("AND o.stage IN ('prod', 'signoff', 'dispatch', 'transit')");
$oid = (int) get('order');
$cur = $oid ? order_get($oid) : null;
$look = mb_strtoupper(trim(get('code')));
$found = $look !== '' ? row('SELECT p.*, o.order_no, o.stage, o.id AS oid, c.company, l.load_no FROM order_pieces p JOIN orders o ON o.id = p.order_id JOIN jw_clients c ON c.id = o.client_id LEFT JOIN order_loads l ON l.id = p.load_id WHERE p.code = ?', array($look)) : null;
$st = prod_stations();
$page = array('title' => 'Labels and scan', 'crumb' => 'Production and delivery', 'active' => 'trace', 'js' => array('assets/vendor/qrcode.min.js'));
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="noprint">
  <?= panel_head('Labels and scan', 'Print a label with a QR code for every piece of an order, and look up where any label is now.') ?>
  <div class="grid2" style="margin-top:16px">
    <form method="get" action="labels.php" class="box"><h3>Look up any label</h3>
      <div class="tools" style="align-items:flex-end"><div class="f" style="flex:1"><label>Scan or type the label</label><input name="code" value="<?= e($look) ?>" placeholder="ORD-2611001-01" autocomplete="off" required></div><button class="btn ghost" type="submit">Look up</button></div>
<?php if ($look !== '' && !$found): ?><p class="note" style="color:#ab322d">No piece has the label <?= e($look) ?>.</p><?php elseif ($found): ?>
      <div style="margin-top:14px"><?= kv(array(array('Piece', e($found['description'])), array('Order', '<a href="prod_order.php?id=' . (int) $found['oid'] . '" style="color:var(--green-dark);font-weight:650">' . e($found['order_no']) . '</a> · ' . e($found['company'])),
          array('Station', e($st[$found['station']]) . ($found['updated_at'] ? ' · ' . d($found['updated_at']) . ' · ' . e($found['updated_by']) : '')), array('Package', e($found['package_no'] !== '' ? $found['package_no'] : '—')),
          array('Load', e($found['load_no'] ? $found['load_no'] : '—')), array('At the site', $found['site_status'] === '' ? '—' : e(ucfirst($found['site_status'])) . ($found['fixed_at'] ? ' · fixed ' . d($found['fixed_at']) : '')), array('Recuts', (int) $found['recuts']))) ?></div>
<?php endif; ?>
    </form>
    <form method="get" action="labels.php" class="box"><h3>Print labels for an order</h3>
      <div class="f"><label>Order</label><select name="order" data-autosubmit><option value="">Choose an order…</option>
<?php foreach ($orders as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) $o['id'] === $oid ? ' selected' : '' ?>><?= e($o['order_no'] . ' · ' . $o['company'] . ' · ' . $o['n_pieces'] . ' pieces') ?></option><?php endforeach; ?></select></div>
<?php if ($cur): ?><div class="tools" style="margin-top:12px"><button class="btn" type="button" onclick="window.print()">Print the labels</button></div><?php endif; ?>
    </form>
  </div>
  </div>
<?php if ($cur):
    $pieces = rows('SELECT * FROM order_pieces WHERE order_id = ? ORDER BY id', array($cur['id'])); ?>
  <div class="labels">
<?php foreach ($pieces as $i => $p): ?>
    <div class="label"><div class="qr" data-qr="<?= e($p['code']) ?>"></div>
      <div><b><?= e($p['code']) ?></b><span><?= e($cur['company']) ?></span><span><?= e(mb_substr($p['description'], 0, 90)) ?></span><span><?= ($i + 1) ?> of <?= count($pieces) ?><?= $p['package_no'] !== '' ? ' · package ' . e($p['package_no']) : '' ?><?= $cur['need_by'] ? ' · by ' . d($cur['need_by']) : '' ?></span></div></div>
<?php endforeach; ?>
  </div>
  <script>document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('[data-qr]').forEach(function (el) { new QRCode(el, { text: el.dataset.qr, width: 84, height: 84, correctLevel: QRCode.CorrectLevel.M }); }); });</script>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
