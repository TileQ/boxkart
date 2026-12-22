<?php
/** Boxkart · client portal · one box: choose the specification, size and quantity, see the price, add to the cart */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$b = row("SELECT b.*, c.name AS cat_name FROM boxes b JOIN box_categories c ON c.code = b.cat WHERE b.id = ? AND b.status = 'Live'", array((int) get('id')));
if (!$b || !see('ch_box')) {
    redirect('catalogue.php');
}
$tiers = box_tiers();
$tier = isset($tiers[get('tier')]) ? get('tier') : box_default_tier();
$w = (int) get('w', $b['def_w']);
$h = (int) get('h', $b['def_h']);
$d = (int) get('d', $b['def_d']);
$bk = box_build_keys(get('con'), get('top'));
$bo = isset(box_openings()[get('open')]) ? get('open') : '';
$info = box_inside($b, $tier, $w, $h, $d);
$in = box_inside_clean($info, get('sh', ''), get('dr', 0), get('rod', ''));
$inText = box_inside_text($in);
$err = '';
foreach (array(array('Width', $w, 'min_w', 'max_w'), array('Height', $h, 'min_h', 'max_h'), array('Depth', $d, 'min_d', 'max_d')) as $c) {
    if ($b[$c[3]] > 0 && ($c[1] < $b[$c[2]] || $c[1] > $b[$c[3]])) {
        $err .= $c[0] . ' must be ' . $b[$c[2]] . ' to ' . $b[$c[3]] . ' mm. ';
    }
}
$sz = box_sizes($b['id']);
portal_head($b['code'] . ' ' . $b['name'], 'catalogue.php');
?>
<p class="note"><a href="catalogue.php?cat=<?= e($b['cat']) ?>" style="color:var(--green-dark);font-weight:650">← <?= e($b['cat_name']) ?></a></p>
<h2><?= e($b['name']) ?></h2><p class="lead"><?= e($b['code']) ?><?= $b['blurb'] !== '' ? ' · ' . e($b['blurb']) : '' ?></p>
<div class="grid2" style="margin-top:18px;align-items:start">
  <div><div class="bp-wrap big"><?= box_pic_html($b['code'], $b['name']) ?></div>
  <form method="get" action="portal_box.php" class="box"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="tier" value="<?= e($tier) ?>">
    <h3>Size, mm</h3>
    <div class="form" style="grid-template-columns:repeat(3,1fr)">
<?php foreach (array('w' => array('Width', $w, 'min_w', 'max_w'), 'h' => array('Height', $h, 'min_h', 'max_h'), 'd' => array('Depth', $d, 'min_d', 'max_d')) as $k => $x): ?>
      <div class="f"><label><?= $x[0] ?></label><input type="number" name="<?= $k ?>" value="<?= (int) $x[1] ?>" min="<?= (int) $b[$x[2]] ?>" max="<?= (int) $b[$x[3]] ?>" list="std<?= $k ?>" required><datalist id="std<?= $k ?>"><?php foreach ($sz[$k] as $v): ?><option value="<?= $v ?>"><?php endforeach; ?></datalist>
        <span class="help"><?= (int) $b[$x[2]] ?> to <?= (int) $b[$x[3]] ?></span></div>
<?php endforeach; ?>
    </div>
    <p class="note" style="margin-top:10px">Standard widths: <?= e(implode(', ', $sz['w'])) ?>. Any other size within the limits is a custom size: priced from the standard sizes plus <?= e(qty(setting('box_custom_pct', 5))) ?>%.</p>
    <div class="form" style="grid-template-columns:repeat(3,1fr);margin-top:12px">
<?php foreach (array('con' => array('Box construction', box_constructions(), $bk[0]), 'top' => array('Top', box_tops(), $bk[1]), 'open' => array('Shutter opening', box_openings(), $bo)) as $__k => $__x): ?>
      <div class="f"><label><?= e($__x[0]) ?></label><select name="<?= $__k ?>" data-autosubmit><?php foreach ($__x[1] as $__v => $__t): ?><option value="<?= e($__v) ?>"<?= $__v === $__x[2] ? ' selected' : '' ?>><?= e($__t) ?></option><?php endforeach; ?></select></div>
<?php endforeach; ?>
    </div>
    <p class="note" style="margin-top:8px">Construction and top change the price. The shutter opening does not.</p>
<?php if ($info['edit']): ?>
    <div class="sec" style="margin-top:16px">INSIDE OF THIS BOX</div>
    <div class="grid2" style="align-items:center;gap:16px">
      <div><?= box_inside_svg($w, $h, $in['sh'] === null ? $info['shelves'] : $in['sh'], $in['dr'], $in['rod'] === '' ? $info['rod'] : $in['rod'] === 'yes') ?></div>
      <div class="form" style="grid-template-columns:1fr">
        <div class="f"><label>Shelves (standard: <?= (int) $info['shelves'] ?>)</label><div class="stepper"><button type="button" data-step="-1" aria-label="One shelf less">−</button><input type="number" name="sh" min="0" max="<?= (int) $info['max'] ?>" value="<?= $in['sh'] === null ? (int) $info['shelves'] : (int) $in['sh'] ?>"><button type="button" data-step="1" aria-label="One shelf more">+</button></div></div>
<?php if ($info['drawers']): ?>
        <div class="f"><label>Inside drawers</label><div class="stepper"><button type="button" data-step="-1" aria-label="One drawer less">−</button><input type="number" name="dr" min="0" max="4" value="<?= (int) $in['dr'] ?>"><button type="button" data-step="1" aria-label="One drawer more">+</button></div></div>
<?php endif; ?>
        <div class="f"><label>Hanging rod</label><select name="rod" data-autosubmit><option value="">Standard (<?= $info['rod'] ? 'with rod' : 'no rod' ?>)</option><option value="yes"<?= $in['rod'] === 'yes' ? ' selected' : '' ?>>With rod</option><option value="no"<?= $in['rod'] === 'no' ? ' selected' : '' ?>>No rod</option></select></div>
      </div>
    </div>
    <p class="note" style="margin-top:8px">Each shelf and each inside drawer changes the price. The rod does not; it is hardware.</p>
<?php endif; ?>
    <div class="tools" style="margin-top:12px"><button class="btn ghost" type="submit">Show the price</button></div>
  </form></div>
  <div class="box"><h3>Your price, before GST</h3>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php else:
    foreach ($tiers as $k => $t):
        $p = box_price($b, $k, $w, $h, $d, $bk[0], $bk[1], $in);
        if (!$p || $p['sell'] <= 0) {
            continue;
        } ?>
    <form method="post" action="portal_action.php" style="display:grid;grid-template-columns:1fr auto 74px auto;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--line)"><?= csrf_field() ?><input type="hidden" name="do" value="cart_add">
      <input type="hidden" name="box_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="tier" value="<?= e($k) ?>"><input type="hidden" name="w" value="<?= $w ?>"><input type="hidden" name="h" value="<?= $h ?>"><input type="hidden" name="d" value="<?= $d ?>"><input type="hidden" name="con" value="<?= e($bk[0]) ?>"><input type="hidden" name="top" value="<?= e($bk[1]) ?>"><input type="hidden" name="open" value="<?= e($bo) ?>"><input type="hidden" name="sh" value="<?= $in['sh'] === null ? '' : (int) $in['sh'] ?>"><input type="hidden" name="dr" value="<?= (int) $in['dr'] ?>"><input type="hidden" name="rod" value="<?= e($in['rod']) ?>">
      <span><b><?= e($t['name']) ?></b><span class="sub"><?= e($t['box_mat']) ?><?= $t['shutter_mat'] !== '' ? ' · shutter ' . e($t['shutter_mat']) : '' ?></span></span>
      <b style="font-size:18px"><?= money(portal_price($p['sell'], $C)) ?></b><input type="number" name="qty" value="1" min="1" max="200" aria-label="Quantity" style="border:1px solid var(--line-2);border-radius:8px;padding:8px;font:inherit;width:74px">
      <button class="btn" type="submit">Add</button></form>
<?php endforeach; ?>
    <p class="note" style="margin-top:10px"><?= $w ?> × <?= $h ?> × <?= $d ?> mm<?= isset($p) && $p && $p['how'] === 'custom' ? ' · custom size, ' . qty(setting('box_custom_pct', 5)) . '% added' : '' ?><?= $bk[0] !== '' ? ' · ' . e($bk[0]) : '' ?><?= $bk[1] !== '' ? ' · ' . e($bk[1]) : '' ?><?= $bo !== '' ? ' · ' . e($bo) : '' ?><?= $inText !== '' ? ' · ' . e($inText) : '' ?><?= $C['tier_pct'] > 0 ? ' · your ' . e($C['tier_name']) . ' price, ' . qty($C['tier_pct']) . '% off the list' : '' ?>. Hardware is by the client unless quoted.</p>
<?php endif; ?></div>
</div>
<script src="assets/js/boxpic.js?v=1"></script>
<script>document.addEventListener('click', function (e) { var b = e.target.closest('.stepper [data-step]'); if (!b) return; var i = b.parentNode.querySelector('input'), v = Math.max(+i.min || 0, Math.min(+i.max || 99, (+i.value || 0) + (+b.dataset.step))); if (v !== +i.value) { i.value = v; i.form.submit(); } });
document.addEventListener('change', function (e) { if (e.target.closest('.stepper input')) e.target.form.submit(); });</script>
<?php portal_foot();
