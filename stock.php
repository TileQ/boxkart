<?php
/** Boxkart · Products and prices · Stock and purchases: record what Boxkart buys and what goes out; stock is kept per option and colour */
require __DIR__ . '/includes/init.php';

$items = lib_items();
if (!$items) {
    flash('warn', 'Add materials to the Material library first.');
    redirect('library.php');
}
$cur = null;
foreach ($items as $it) {
    if ((int) $it['id'] === (int) get('item')) {
        $cur = $it;
    }
}
if (!$cur) {
    $cur = $items[0];
}
$board = $cur['grp'] === 'board';
$opt_sel = '<select name="option_id" required>';
foreach ($cur['opts'] as $o) {
    $opt_sel .= '<option value="' . (int) $o['id'] . '">' . e($o['label'] . ' · ' . qty($o['stock']) . ' in stock') . '</option>';
}
$opt_sel .= '</select>';
$col_sel = '<select name="colour"><option value="">Any / not tracked</option>';
foreach (lib_colours($cur) as $c) {
    $col_sel .= '<option>' . e($c) . '</option>';
}
$col_sel .= '</select>';
$uses = function_exists("mm_move_names") ? mm_move_names() : lib_use_names();
$levels = rows("SELECT s.qty, s.colour, o.label, o.buy_rate, o.id AS option_id, i.id AS item_id, i.brand, i.name, i.unit, i.reorder_level, i.use_units, i.use_panels, i.show_mart, c.name AS cat_name,
                       (SELECT COALESCE(SUM(x.qty), 0) FROM lib_stock x WHERE x.option_id = o.id) AS opt_total
                  FROM lib_stock s JOIN lib_item_options o ON o.id = s.option_id JOIN lib_items i ON i.id = o.item_id JOIN lib_categories c ON c.code = i.cat
                 ORDER BY c.sort_order, i.brand, i.name, o.sort_order, s.colour");
$value = 0;
foreach ($levels as $l) {
    $value += max(0, $l['qty']) * $l['buy_rate'];
}
$moves = rows('SELECT m.*, i.brand, i.name, o.label FROM lib_stock_moves m JOIN lib_items i ON i.id = m.item_id JOIN lib_item_options o ON o.id = m.option_id ORDER BY m.id DESC LIMIT 80');

$page = array('title' => 'Stock and purchases', 'crumb' => 'Products and prices', 'active' => 'stock');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Stock and purchases', 'Record what Boxkart buys and what goes out to units, finished panels and Material Mart. Stock is kept per thickness and colour.', search_box()) ?>
  <form method="get" action="stock.php" style="margin-top:16px;max-width:520px">
    <div class="f"><label>Choose the material</label><select name="item" data-autosubmit>
<?php $last = '';
foreach ($items as $it):
    if ($it['cat_name'] !== $last) {
        echo ($last ? '</optgroup>' : '') . '<optgroup label="' . e($it['cat_name']) . '">';
        $last = $it['cat_name'];
    } ?>
      <option value="<?= (int) $it['id'] ?>"<?= (int) $it['id'] === (int) $cur['id'] ? ' selected' : '' ?>><?= e($it['brand'] . ' · ' . $it['name']) ?></option>
<?php endforeach; ?></optgroup>
    </select></div>
  </form>
<?php if (!$cur['opts']): ?>
  <div class="flash warn" style="margin-top:14px">This material has no thickness or option yet. <a href="library_item.php?id=<?= (int) $cur['id'] ?>" style="font-weight:700;text-decoration:underline">Add them</a> first.</div>
<?php else: ?>
  <div class="grid2" style="margin-top:16px">
    <form method="post" action="library_action.php" class="box">
      <?= csrf_field() ?><input type="hidden" name="do" value="buy"><input type="hidden" name="item_id" value="<?= (int) $cur['id'] ?>">
      <h3>Record a purchase</h3>
      <div class="form">
        <div class="f"><label><?= $board ? 'Thickness' : 'Option' ?></label><?= $opt_sel ?></div>
        <div class="f"><label>Colour</label><?= $col_sel ?></div>
        <?= f_input('qty', 'Quantity (' . $cur['unit'] . 's)', '', array('type' => 'number', 'min' => 0.5, 'step' => '0.5', 'required' => 1)) ?>
        <?= f_input('rate', 'Rate, ₹ per ' . $cur['unit'], '', array('type' => 'number', 'min' => 0, 'step' => 'any', 'placeholder' => 'buy rate')) ?>
        <?= f_input('party', 'Supplier', '', array('maxlength' => 60)) ?>
        <?= f_input('ref_no', 'Invoice no.', '', array('maxlength' => 40)) ?>
        <?= f_input('move_date', 'Date', today(), array('type' => 'date', 'required' => 1, 'max' => today())) ?>
      </div>
      <div class="tools" style="margin-top:12px"><button class="btn" type="submit">Add to stock</button></div>
    </form>
    <form method="post" action="library_action.php" class="box">
      <?= csrf_field() ?><input type="hidden" name="do" value="issue"><input type="hidden" name="item_id" value="<?= (int) $cur['id'] ?>">
      <h3>Issue stock</h3>
      <div class="form">
        <div class="f"><label><?= $board ? 'Thickness' : 'Option' ?></label><?= $opt_sel ?></div>
        <div class="f"><label>Colour</label><?= $col_sel ?></div>
        <?= f_input('qty', 'Quantity (' . $cur['unit'] . 's)', '', array('type' => 'number', 'min' => 0.5, 'step' => '0.5', 'required' => 1)) ?>
        <?= f_select('kind', 'Used for', array('units' => $uses['units'], 'panels' => $uses['panels'], 'mart' => $uses['mart'], 'adjust' => $uses['adjust'], 'ret' => $uses['ret']), '', array('assoc' => 1)) ?>
        <?= f_input('ref_no', 'Order or reference', '', array('maxlength' => 40, 'placeholder' => 'JC-… / CUT-… / HMK/INV/…')) ?>
        <?= f_input('note', 'Note', '', array('maxlength' => 120)) ?>
        <?= f_input('move_date', 'Date', today(), array('type' => 'date', 'required' => 1, 'max' => today())) ?>
      </div>
      <div class="tools" style="margin-top:12px"><button class="btn ghost" type="submit">Take out of stock</button></div>
    </form>
  </div>
<?php endif; ?>

  <?= sec('STOCK ON HAND') ?>
  <p class="note"><?= count($levels) ?> line<?= count($levels) === 1 ? '' : 's' ?><?= $value > 0 ? ' · value at buy rate ' . money(round($value)) : '' ?></p>
<?php
$out = array();
foreach ($levels as $l) {
    $low = $l['reorder_level'] > 0 && $l['opt_total'] <= $l['reorder_level'];
    $u = array_filter(array($l['use_units'] ? 'Units' : '', $l['use_panels'] ? 'Panels' : '', $l['show_mart'] ? 'Mart' : ''));
    $out[] = array('<b>' . e($l['brand']) . '</b> ' . e($l['name']) . '<span class="sub">' . e($l['cat_name']) . '</span>', e($l['label']), e($l['colour'] !== '' ? $l['colour'] : '—'),
        '<b' . ($low ? ' style="color:#a83a36"' : '') . '>' . qty($l['qty']) . '</b> ' . e($l['unit']) . ($l['qty'] == 1 ? '' : 's') . ($low ? ' ' . pill('Low', 'red') : ''), $l['reorder_level'] > 0 ? qty($l['reorder_level']) : '—', e(implode(' · ', $u)),
        '<a class="mini" href="stock.php?item=' . (int) $l['item_id'] . '">Purchase or issue</a>');
}
echo tbl(array(array('t' => 'Material'), array('t' => 'Thickness / option'), array('t' => 'Colour'), array('t' => 'On hand'), array('t' => 'Reorder at'), array('t' => 'Used for'), array('t' => '')), $out, null, 'No stock recorded yet. Record a purchase above.');

echo sec('MOVEMENTS');
$out = array();
foreach ($moves as $m) {
    $out[] = array(d($m['move_date']), '<b>' . e($m['brand']) . '</b> ' . e($m['name']) . '<span class="sub">' . e($m['label'] . ($m['colour'] !== '' ? ' · ' . $m['colour'] : '')) . '</span>',
        '<b style="color:' . ($m['qty'] > 0 ? '#2f7d1e' : '#a83a36') . '">' . ($m['qty'] > 0 ? '+' : '') . qty($m['qty']) . '</b>', e(isset($uses[$m['kind']]) ? $uses[$m['kind']] : $m['kind']) . ($m['rate'] > 0 ? '<span class="sub">' . money($m['rate']) . ' each</span>' : ''),
        e($m['ref_no']) . ($m['party'] ? '<span class="sub">' . e($m['party']) . '</span>' : '') . ($m['note'] ? '<span class="sub">' . e($m['note']) . '</span>' : ''), e($m['by_name']));
}
echo tbl(array(array('t' => 'When'), array('t' => 'Material'), array('t' => 'Qty', 'n' => 1), array('t' => 'What'), array('t' => 'Reference'), array('t' => 'By')), $out, null, 'Every purchase and issue is listed here.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
