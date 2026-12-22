<?php
/** Boxkart · Products and prices · one box: details, price for any size, and the full price list by size */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$b = row('SELECT b.*, c.name AS cat_name FROM boxes b JOIN box_categories c ON c.code = b.cat WHERE b.id = ?', array($id));
if (!$b) {
    flash('err', 'That box was not found.');
    redirect('boxes.php');
}
$tiers = box_tiers();
$tier = isset($tiers[get('tier')]) ? get('tier') : box_default_tier();
$edit = get('edit') === '1';
$w = (int) get('w', $b['def_w']);
$h = (int) get('h', $b['def_h']);
$d = (int) get('d', $b['def_d']);
$err = '';
foreach (array(array('Width', $w, 'min_w', 'max_w'), array('Height', $h, 'min_h', 'max_h'), array('Depth', $d, 'min_d', 'max_d')) as $c) {
    if ($b[$c[3]] > 0 && ($c[1] < $b[$c[2]] || $c[1] > $b[$c[3]])) {
        $err .= $c[0] . ' must be ' . $b[$c[2]] . ' to ' . $b[$c[3]] . ' mm. ';
    }
}
$pr = array();
foreach ($tiers as $k => $t) {
    $pr[$k] = $err === '' ? box_price($b, $k, $w, $h, $d) : null;
}
$grid = array();
foreach (rows('SELECT * FROM box_prices WHERE box_id = ? ORDER BY w, h, d', array($id)) as $r) {
    $grid[$r['w'] . '×' . $r['h'] . '×' . $r['d']][$r['tier']] = $r;
}
$page = array('title' => $b['code'] . ' · ' . $b['name'], 'crumb' => 'Products and prices · Box list', 'active' => 'blist');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($b['code'] . ' · ' . $b['name']) ?></h2><p class="note"><?= e($b['cat_name']) ?> · <?= pill($b['status'], $b['status'] === 'Live' ? 'green' : 'grey') ?> · version <?= (int) $b['version'] ?><?= $b['blurb'] ? ' · ' . e($b['blurb']) : '' ?></p></div>
    <div class="tools"><a class="btn ghost" href="boxes.php">← Box list</a><a class="btn ghost" href="box_form.php?id=<?= $id ?>">Edit</a>
      <?= post_button('box_action.php', array('do' => 'status', 'id' => $id), $b['status'] === 'Live' ? 'Hide' : 'Make live', 'btn ghost') ?></div>
  </div>
  <div class="bp-wrap big" style="max-width:520px;margin-top:16px"><?= box_pic_html($b['code'], $b['name']) ?></div><script src="assets/js/boxpic.js?v=1"></script>
  <div class="grid2" style="margin-top:18px">
    <div>
      <?= sec('BOX') ?>
      <?= kv(array(array('Default size', $b['def_w'] . ' × ' . $b['def_h'] . ' × ' . $b['def_d'] . ' mm (W × H × D)'),
          array('Size limits', $b['max_w'] > 0 ? 'W ' . $b['min_w'] . '–' . $b['max_w'] . ' · H ' . $b['min_h'] . '–' . $b['max_h'] . ' · D ' . $b['min_d'] . '–' . $b['max_d'] . ' mm' : '—'),
          array('Fronts', e($b['fronts'] !== '' ? ucfirst($b['fronts']) . ($b['front_cols'] ? ' · ' . $b['front_cols'] . ' across' : '') : 'None')), array('Shelves', (int) $b['shelves']),
          array('Price adjustment', $b['price_adj'] != 0 ? qty($b['price_adj']) . '% on this box' : 'None'), array('Type', $b['builtin'] ? 'Boxkart standard box' : 'Own box model'))) ?>
    </div>
    <div>
      <?= sec('PRICE FOR A SIZE') ?>
      <form method="get" action="box_view.php" class="form" style="grid-template-columns:repeat(3,1fr) auto;align-items:end">
        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tier" value="<?= e($tier) ?>">
        <?= f_input('w', 'Width mm', $w, array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
        <?= f_input('h', 'Height mm', $h, array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
        <?= f_input('d', 'Depth mm', $d, array('type' => 'number', 'min' => 1, 'required' => 1)) ?>
        <div class="f"><button class="btn" type="submit">Price</button></div>
      </form>
<?php if ($err): ?><div class="flash err" style="margin-top:14px"><?= e($err) ?></div><?php else:
    $out = array();
    foreach ($tiers as $k => $t) {
        $p = $pr[$k];
        $out[] = array('<b>' . e($t['name']) . '</b><span class="sub">' . e($t['box_mat']) . '</span>', $p ? money($p['cost']) : '—', $p ? '<b>' . money($p['sell']) . '</b>' : pill('No price', 'amber'),
            $p ? box_margin_pill($p['sell'] > 0 ? ($p['sell'] - $p['cost']) / $p['sell'] * 100 : null) : '—');
    }
    echo tbl(array(array('t' => 'Specification'), array('t' => 'Cost', 'n' => 1), array('t' => 'Selling', 'n' => 1), array('t' => 'Margin')), $out);
    $p = $pr[$tier];
    if ($p && $p['how'] === 'custom') {
        echo '<p class="note">Custom size: read between the standard sizes, plus ' . e(qty(setting('box_custom_pct', 5))) . '%.</p>';
    } elseif ($p && $p['how'] === 'next') {
        echo '<p class="note">Not a standard size: priced at the next standard size up, ' . $p['w'] . ' × ' . $p['h'] . ' × ' . $p['d'] . ' mm.</p>';
    } elseif ($p && $p['how'] === 'scaled') {
        echo '<p class="note">Larger than the largest standard size: the price of ' . $p['w'] . ' × ' . $p['h'] . ' × ' . $p['d'] . ' mm is raised in proportion. Check it before quoting.</p>';
    }
endif; ?>
    </div>
  </div>

  <?= sec('PRICE LIST BY STANDARD SIZE') ?>
  <div class="tools"><p class="note" style="margin:0;flex:1"><?= count($grid) ?> standard size<?= count($grid) === 1 ? '' : 's' ?> · list prices before any adjustment in Price master.</p>
    <a class="mini" href="box_view.php?id=<?= $id ?>&tier=<?= e($tier) ?><?= $edit ? '' : '&edit=1' ?>"><?= $edit ? 'Stop editing' : 'Edit prices' ?></a></div>
<?php if ($edit): ?><form method="post" action="box_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="prices"><input type="hidden" name="id" value="<?= $id ?>"><?php endif;
$cols = array(array('t' => 'W × H × D, mm'));
foreach ($tiers as $t) {
    $cols[] = array('t' => $t['name'] . ' cost', 'n' => 1);
    $cols[] = array('t' => $t['name'] . ' selling', 'n' => 1);
}
$out = array();
foreach ($grid as $size => $g) {
    $r = array('<b>' . e($size) . '</b>' . ($size === $b['def_w'] . '×' . $b['def_h'] . '×' . $b['def_d'] ? ' ' . pill('Default', 'grey') : ''));
    foreach ($tiers as $k => $t) {
        $x = isset($g[$k]) ? $g[$k] : null;
        if ($edit) {
            $nm = '[' . e($size) . '][' . e($k) . ']';
            $r[] = '<input type="number" min="0" step="1" name="cost' . $nm . '" value="' . ($x ? (float) $x['cost'] : '') . '" style="width:92px">';
            $r[] = '<input type="number" min="0" step="10" name="sell' . $nm . '" value="' . ($x ? (float) $x['sell'] : '') . '" style="width:92px">';
        } else {
            $r[] = $x ? money($x['cost']) : '—';
            $r[] = $x ? '<b' . ($x['sell'] < $x['cost'] ? ' style="color:#b03530"' : '') . '>' . money($x['sell']) . '</b>' : '—';
        }
    }
    $out[] = $r;
}
echo tbl($cols, $out, null, 'No price list yet. Press Edit prices, or edit the box to add its default size.');
if ($edit): ?>
    <div class="mfoot" style="position:sticky;bottom:0;background:#fff;padding-bottom:12px"><a class="btn ghost" href="box_view.php?id=<?= $id ?>">Cancel</a><button class="btn" type="submit">Save prices</button></div></form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
