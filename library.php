<?php
/** Boxkart · Products and prices · Material library: every material Boxkart buys, with brands, options, colours, rates, stock and where it is used */
require __DIR__ . '/includes/init.php';

$cats = lib_categories();
$cat = get('cat', 'all');
if ($cat !== 'all' && !isset($cats[$cat])) {
    $cat = 'all';
}
$all = lib_items();
$counts = array();
foreach ($all as $it) {
    $counts[$it['cat']] = isset($counts[$it['cat']]) ? $counts[$it['cat']] + 1 : 1;
}
$tabs = array('all' => array('All', count($all)));
foreach ($cats as $k => $c) {
    $tabs[$k] = array($c['name'], isset($counts[$k]) ? $counts[$k] : 0);
}
$oh = (float) setting('cost_overhead', 10);
$mp = (float) setting('markup_panels', 15);

$page = array('title' => 'Material library', 'crumb' => 'Products and prices', 'active' => 'mmcat');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Material library', 'Every material Boxkart buys, with its brands, thicknesses, colours, rates and stock, and where it is used: making units, finished panels and Material Mart.',
      '<input class="search" type="search" placeholder="Search brand or material" data-lib-filter><a class="btn" href="library_item.php' . ($cat !== 'all' ? '?cat=' . e($cat) : '') . '">+ Add an item</a>') ?>

  <form method="post" action="library_action.php" class="box" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="markups">
    <h3>Markups (profit margins) <span class="muted" style="font-weight:400;font-size:12px">· each use prices the same material from its buy rate</span></h3>
    <div class="grid3">
      <?= f_input('markup_units', 'Units (making boxes) %', qty(setting('markup_units', 15)), array('type' => 'number', 'min' => 0, 'max' => 300, 'step' => '0.5', 'help' => 'The costing margin on every box, after ' . qty($oh) . '% overheads.')) ?>
      <?= f_input('markup_panels', 'Finished panels (Cutlist Pro) %', qty($mp), array('type' => 'number', 'min' => 0, 'max' => 300, 'step' => '0.5', 'help' => 'On cutlist quotations, after ' . qty($oh) . '% overheads.')) ?>
      <?= f_input('markup_mart', 'Material Mart %', qty(setting('markup_mart', 12)), array('type' => 'number', 'min' => 0, 'max' => 300, 'step' => '0.5', 'help' => 'Sell rate = buy rate + this, where no sell rate is typed.')) ?>
    </div>
    <details style="margin-top:12px"<?= val('SELECT COUNT(*) FROM lib_categories WHERE mart_markup IS NOT NULL') ? ' open' : '' ?>><summary style="cursor:pointer;color:var(--green-dark);font-weight:600;font-size:13px">Material Mart markup by group, and overheads</summary>
      <div class="grid3" style="margin-top:10px">
<?php foreach ($cats as $k => $c) {
    echo f_input('cat_markup[' . $k . ']', $c['name'] . ' %', $c['mart_markup'] !== null ? qty($c['mart_markup']) : '', array('type' => 'number', 'min' => 0, 'max' => 300, 'step' => '0.5', 'placeholder' => qty(setting('markup_mart', 12))));
} ?>
        <?= f_input('cost_overhead', 'Overheads %', qty($oh), array('type' => 'number', 'min' => 0, 'max' => 100, 'step' => '0.5')) ?>
      </div></details>
    <div class="tools" style="margin-top:12px"><button class="btn ghost" type="submit">Save markups</button></div>
  </form>

  <?= tabs('library.php', $tabs, $cat, '', 'cat') ?>
  <p class="note" style="margin-top:12px;max-width:none">One library for every use. Sell rate: what clients pay in Material Mart (empty = buy rate + markup). Buy rate: what Boxkart pays. Stock is counted per thickness; record purchases and issues under Stock and purchases.</p>
<?php
$shown = 0;
foreach ($all as $it):
    if ($cat !== 'all' && $it['cat'] !== $cat) {
        continue;
    }
    $shown++;
    $uses = array();
    if ($it['use_units']) {
        $uses[] = pill('Units', 'green');
    }
    if ($it['use_panels']) {
        $uses[] = pill('Finished panels', 'blue');
    }
    $uses[] = $it['show_mart'] ? pill('Material Mart', 'purple') : pill('Hidden from Mart', 'grey');
    $cols = array(array('t' => ''));
    $buy = array('Buy');
    $pan = array('Panels, ' . qty($mp) . '%');
    $mart = array('Material Mart, ' . qty($it['markup']) . '%');
    $stk = array('In stock');
    foreach ($it['opts'] as $o) {
        $cols[] = array('t' => $o['label'], 'n' => 1);
        $buy[] = $o['buy_rate'] > 0 ? money($o['buy_rate']) : '—';
        $pan[] = $o['buy_rate'] > 0 ? money(lib_panel_price($o['buy_rate'])) : '—';
        $s = lib_sell($o, $it['markup']);
        $mart[] = $s[1] === 'typed' ? money($s[0]) . ' <span class="muted" style="font-size:11px">typed</span>' : ($s[0] ? money($s[0]) : '<span class="muted">On request</span>');
        $low = $it['reorder_level'] > 0 && $o['stock'] <= $it['reorder_level'];
        $stk[] = '<b' . ($low ? ' style="color:#a83a36"' : '') . '>' . qty($o['stock']) . '</b>';
    }
    $rows_t = array($buy);
    if ($it['use_panels']) {
        $rows_t[] = $pan;
    }
    if ($it['show_mart']) {
        $rows_t[] = $mart;
    }
    $rows_t[] = $stk; ?>
  <div class="box" style="margin-top:14px" data-lib-item>
    <div class="pagehead">
      <div style="display:flex;gap:12px;align-items:flex-start"><span style="width:34px;height:34px;border-radius:8px;border:1px solid var(--line);background:<?= e($it['swatch'] ? $it['swatch'] : '#ddd') ?>;flex:0 0 auto"></span>
        <div><h3 style="margin:0"><?= e($it['brand']) ?> · <?= e($it['name']) ?></h3><p class="note" style="margin:2px 0 0"><?= e($it['cat_name']) ?> · per <?= e($it['unit']) ?><?= $it['colours'] ? ' · ' . e($it['colours']) : '' ?></p>
          <div style="margin-top:6px"><?= implode(' ', $uses) ?><?= $it['reorder_level'] > 0 ? ' <span class="muted" style="font-size:12px">· reorder at ' . qty($it['reorder_level']) . '</span>' : '' ?></div></div></div>
      <div class="tools"><a class="mini" href="library_item.php?id=<?= (int) $it['id'] ?>">Edit</a><a class="mini go" href="stock.php?item=<?= (int) $it['id'] ?>">Purchase or issue →</a>
        <?= post_button('library_action.php', array('do' => 'mart', 'id' => $it['id'], 'cat' => $cat), $it['show_mart'] ? 'Hide from Material Mart' : 'Show in Material Mart', 'mini') ?>
        <?= post_button('library_action.php', array('do' => 'delete', 'id' => $it['id'], 'cat' => $cat), 'Delete', 'mini danger', 'Delete ' . $it['brand'] . ' ' . $it['name'] . ' with its rates, stock and movements? This cannot be undone.') ?></div>
    </div>
<?php if ($it['opts']): ?>
    <?= tbl($cols, $rows_t) ?>
<?php else: ?>
    <p class="note">No thickness or option yet. Edit the item to add them.</p>
<?php endif; ?>
<?php $sp = lib_spec_rows($it['spec']); if ($sp): ?>
    <details style="margin-top:10px"><summary style="cursor:pointer;font-size:12.5px;color:var(--muted)">Specification</summary><div style="margin-top:8px"><?php
        $kvs = array();
        foreach ($sp as $r) {
            $kvs[] = array($r[0] !== '' ? $r[0] : '·', e($r[1]));
        }
        echo kv($kvs); ?></div></details>
<?php endif; ?>
  </div>
<?php endforeach;
if (!$shown): ?>
  <div class="empty">Nothing in this group yet. Add an item.</div>
<?php endif; ?>
</div>
<script>
/* the search box filters the material cards on this page */
document.querySelector('[data-lib-filter]').addEventListener('input', function () {
  var q = this.value.toLowerCase();
  document.querySelectorAll('[data-lib-item]').forEach(function (b) { b.style.display = b.querySelector('.pagehead').textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; });
});
</script>
<?php include __DIR__ . '/includes/footer.php';
