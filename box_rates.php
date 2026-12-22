<?php
/** Boxkart · Products and prices · Costing and rates: every rate the box price is made from. The super admin changes them and recalculates every box price. */
require __DIR__ . '/includes/init.php';

$super = $USER['role'] === 'super_admin';
$rates = rows('SELECT * FROM cost_rates ORDER BY seq, id');
$grp = array();
foreach ($rates as $r) {
    $grp[$r['grp']][] = $r;
}
$changed = setting('rates_changed_at');
$calc = setting('prices_calc_at');
$stale = $changed !== '' && ($calc === '' || $calc < $changed);
$page = array('title' => 'Costing and rates', 'crumb' => 'Products and prices', 'active' => 'boxrates');
include __DIR__ . '/includes/header.php';
?>
<?php if (!$super): ?><div class="flash warn">You can look at the rates. Only the super admin can change them.</div><?php endif; ?>
<div class="panel">
  <?= panel_head('Costing and rates', 'Every box price is worked out from these: boards and laminates per sheet, edge band, hardware, factory work, packing, overheads and margin. Change a rate, save, then recalculate the box prices.') ?>
<?php if ($stale): ?><div class="flash warn"><b>Rates were changed on <?= e(d($changed)) ?> and the box prices are not recalculated yet.</b> Clients still see the old prices. Press Recalculate box prices below.</div>
<?php elseif ($calc !== ''): ?><div class="flash ok">Box prices were last recalculated on <?= e(d($calc)) ?> at <?= e(substr($calc, 11, 5)) ?>.</div><?php endif; ?>
  <form method="post" action="box_rates_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="save">
    <div class="form" style="max-width:520px"><div class="f full"><label>Price mode</label><select name="price_mode"<?= $super ? '' : ' disabled' ?>><option value="cost"<?= setting('price_mode', 'cost') === 'cost' ? ' selected' : '' ?>>Cost sheet: each box priced from its cutlist (as now)</option><option value="rate"<?= setting('price_mode', 'cost') === 'rate' ? ' selected' : '' ?>>Rate card: priced per sq.ft</option></select></div></div>
<?php foreach ($grp as $g => $list): ?>
    <?= sec(mb_strtoupper($g)) ?>
    <div class="tblwrap" style="margin-top:0"><table><thead><tr><th>Item</th><th>Unit</th><th class="num" style="width:150px">Rate</th><th class="num" style="width:120px">HTML default</th></tr></thead><tbody>
<?php foreach ($list as $r): $diff = abs($r['rate'] - $r['def_rate']) > 0.004; ?>
      <tr><td><b><?= e($r['label']) ?></b><?php if ($r['updated_at']): ?><span class="sub">changed <?= e(d($r['updated_at'])) ?> by <?= e($r['updated_by']) ?></span><?php endif; ?></td><td><?= e($r['unit']) ?></td>
        <td class="num"><input type="number" step="0.01" min="0" name="rate[<?= (int) $r['id'] ?>]" value="<?= e(rtrim(rtrim(number_format($r['rate'], 2, '.', ''), '0'), '.')) ?>" style="width:120px;text-align:right<?= $diff ? ';border-color:#b7791f;background:#fffaf0' : '' ?>"<?= $super ? '' : ' disabled' ?>></td>
        <td class="num" style="color:var(--muted)"><?= e(rtrim(rtrim(number_format($r['def_rate'], 2, '.', ''), '0'), '.')) ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
<?php endforeach; ?>
<?php if ($super): ?><div class="mfoot"><button class="btn" type="submit">Save the rates</button></div><?php endif; ?>
  </form>
</div>
<?php if ($super): ?>
<div class="panel" id="recalc">
  <?= panel_head('Recalculate box prices', 'Works out the price of every box, in every specification and standard size, from the rates above, and saves it in the price table. It runs in this browser with the Boxkart pricing engine and takes a few minutes. Keep this page open until it finishes.') ?>
  <div class="tools"><button class="btn" type="button" id="rcGo">Recalculate box prices</button><span class="note" id="rcMsg"><?= (int) val('SELECT COUNT(*) FROM box_prices WHERE raw IS NOT NULL') ?> prices of <?= (int) val('SELECT COUNT(DISTINCT box_id) FROM box_prices WHERE raw IS NOT NULL') ?> boxes will be recalculated.</span></div>
  <div style="height:8px;background:#e3e7df;border-radius:5px;overflow:hidden;margin-top:12px"><div id="rcBar" style="height:100%;width:0;background:#2f7d24;transition:width .2s"></div></div>
  <p class="note" style="margin-top:10px">A price typed by hand in the Box list is replaced by the recalculated price. Price master adjustments (the % up or down) still apply on top. Boxes added in the Box list that the engine does not know keep their price.</p>
</div>
<script src="assets/js/box_recalc.js?v=4"></script>
<script>B360Recalc(<?= json_encode(csrf_token()) ?>);<?php if (get('auto') === '1' && $stale): ?> setTimeout(function () { var g = document.getElementById('rcGo'); if (g && !g.disabled) { g.scrollIntoView({ block: 'center' }); g.click(); } }, 400);<?php endif; ?></script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
