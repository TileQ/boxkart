<?php
/** Boxkart · Production · the pieces of one order: move them station by station, report a problem, raise a recut */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = prod_orders("AND o.id = ? AND o.stage IN ('prod', 'signoff', 'dispatch', 'transit', 'done')", array($id));
if (!$r) {
    flash('err', 'That order is not in production.');
    redirect('prod_update.php');
}
$o = $r[0];
if ($o['stage'] === 'prod' && !$o['n_pieces']) {
    prod_make_pieces($o);
    redirect('prod_order.php?id=' . $id);
}
$st = prod_stations();
$pieces = rows('SELECT p.*, l.load_no FROM order_pieces p LEFT JOIN order_loads l ON l.id = p.load_id WHERE p.order_id = ? ORDER BY p.id', array($id));
$probs = rows('SELECT pr.*, p.code FROM order_problems pr LEFT JOIN order_pieces p ON p.id = pr.piece_id WHERE pr.order_id = ? ORDER BY pr.id DESC', array($id));
$live = $o['stage'] === 'prod';
$sup = is_office() || $USER['is_supervisor'];
$page = array('title' => $o['order_no'] . ' · pieces', 'crumb' => 'Production and delivery · Production update', 'active' => 'prod');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($o['order_no']) ?> · <?= e($o['company']) ?></h2><p class="note"><?= order_pill($o['stage']) ?> · <?= $o['n_packed'] ?> of <?= $o['n_pieces'] ?> packed · <?= $o['need_by'] ? 'needed by ' . d($o['need_by']) : 'no needed date' ?><?= $o['note'] !== '' ? ' · ' . e($o['note']) : '' ?></p></div>
    <div class="tools"><a class="btn ghost" href="prod_update.php">← Production</a><a class="btn ghost" href="labels.php?order=<?= $id ?>">Print labels</a><?php if (can_open('order_view.php')): ?><a class="btn ghost" href="order_view.php?id=<?= $id ?>">Order</a><?php endif; ?></div>
  </div>
  <form method="post" action="prod_action.php" id="pcs"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<?php
$out = array();
foreach ($pieces as $p) {
    $steps = '';
    foreach ($st as $k => $name) {
        if ($k === 0) {
            continue;
        }
        $steps .= '<span title="' . e($name) . '" style="display:inline-block;width:18px;height:8px;border-radius:4px;margin-right:3px;background:' . ($p['station'] >= $k ? 'var(--green)' : '#dfe2da') . '"></span>';
    }
    $out[] = array($live ? '<input type="checkbox" name="pid[]" value="' . (int) $p['id'] . '">' : '', '<b style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px">' . e($p['code']) . '</b>', e($p['description']) . ($p['recuts'] ? ' ' . pill('Recut ' . $p['recuts'], 'amber') : ''),
        $steps . '<span class="sub">' . e($st[$p['station']]) . ($p['updated_by'] !== '' ? ' · ' . e($p['updated_by']) : '') . '</span>', e($p['package_no'] !== '' ? $p['package_no'] : '—'),
        $p['load_no'] ? e($p['load_no']) : '—', $p['site_status'] === '' ? '—' : pill($p['site_status'] === 'ok' ? 'Received' : ucfirst($p['site_status']), $p['site_status'] === 'ok' ? 'green' : 'red') . ($p['fixed_at'] ? ' ' . pill('Fixed', 'green') : ''));
}
echo tbl(array(array('t' => $live ? '<input type="checkbox" id="pall" aria-label="All">' : '', 'raw' => 1), array('t' => 'Label'), array('t' => 'Piece'), array('t' => 'Station'), array('t' => 'Package'), array('t' => 'Load'), array('t' => 'At the site')), $out, null, 'This order has no pieces.');
if ($live): ?>
    <div class="box" style="margin-top:14px"><div class="tools" style="align-items:flex-end">
      <button class="btn" type="submit" name="do" value="advance">Move the ticked pieces one station on</button>
<?php if ($sup): ?><button class="btn ghost" type="submit" name="do" value="undo">Undo one station</button><?php endif; ?>
      <button class="btn ghost" type="submit" name="do" value="recut">Raise a recut (back to Cutting)</button>
      <div class="f" style="width:200px"><label>Problem</label><select name="kind"><option>Damage</option><option>Wrong size</option><option>Missing part</option><option>Material short</option><option>Drawing unclear</option><option>Other</option></select></div>
      <div class="f" style="flex:1;min-width:200px"><label>What is wrong</label><input name="note" maxlength="300"></div>
      <button class="btn ghost" type="submit" name="do" value="problem">Report a problem</button>
    </div><p class="note" style="margin-top:8px">Tick pieces first. A problem can also be reported for the whole order with nothing ticked.</p></div>
<?php endif; ?>
  </form>
  <?= sec('PROBLEMS') ?>
<?php
$out = array();
foreach ($probs as $pr) {
    $out[] = array(d($pr['raised_at']), e($pr['place'] === 'site' ? 'Site' : 'Factory'), e($pr['kind']) . ($pr['code'] ? '<span class="sub">' . e($pr['code']) . '</span>' : ''), e($pr['note']), e($pr['raised_by']),
        pill($pr['status'], $pr['status'] === 'Open' ? 'red' : 'green') . ($pr['answer'] !== '' ? '<span class="sub">' . e($pr['answer']) . ' · ' . e($pr['closed_by']) . '</span>' : ''));
}
echo tbl(array(array('t' => 'When'), array('t' => 'Where'), array('t' => 'Problem'), array('t' => 'Details'), array('t' => 'By'), array('t' => 'Status')), $out, null, 'No problem reported.');
?>
</div>
<script>var a = document.getElementById('pall'); if (a) a.addEventListener('change', function () { document.querySelectorAll('#pcs [name="pid[]"]').forEach(function (c) { c.checked = a.checked; }); });</script>
<?php include __DIR__ . '/includes/footer.php';
