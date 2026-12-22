<?php
/** Boxkart · Purchasing & stock › Materials & stock › Material master: one purchase rate for each material, used by the costing sheet, the Material library and Job work */
require __DIR__ . '/includes/init.php';

if (!mat_ready()) {
    $page = array('title' => 'Material master', 'active' => 'matmaster');
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>The Material master needs its tables.</b> Import database/phase61.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$super = $USER['role'] === 'super_admin';
$added = mat_seed();
$cats = mat_cats();
$K = mat_kinds();
$id = (int) get('id');

// ---------- one material ----------
if ($id) {
    $m = row('SELECT * FROM mat_master WHERE id = ?', array($id));
    if (!$m) {
        flash('err', 'That material is no longer in the master.');
        redirect('mat_master.php');
    }
    $links = mat_links($id);
    $lb = mat_last_buy($id);
    $page = array('title' => $m['code'] . ' · ' . $m['name'], 'active' => 'matmaster');
    include __DIR__ . '/includes/header.php';
    $ro = $super ? '' : ' disabled';
    ?>
<div class="panel">
  <?= panel_head($m['name'], $m['code'] . ' · one rate, used in ' . count($links) . ' place' . (count($links) === 1 ? '' : 's') . '.', '<a class="btn ghost" href="mat_master.php?cat=' . e($m['cat']) . '">← Material master</a>') ?>
  <form method="post" action="mat_master_action.php" class="form" style="max-width:760px"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="f full"><label>Name</label><input name="name" value="<?= e($m['name']) ?>" maxlength="160" required<?= $ro ?>></div>
    <div class="f"><label>Category</label><select name="cat"<?= $ro ?>><?php foreach ($cats as $k => $v): ?><option value="<?= e($k) ?>"<?= $m['cat'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Counted in</label><input value="<?= e($m['unit']) ?>" disabled></div>
    <div class="f"><label>Purchase rate ₹ per <?= e($m['unit']) ?></label><input type="number" min="0" step="any" name="rate" value="<?= e(qty($m['buy_rate'])) ?>"<?= $ro ?>></div>
    <div class="f"><label>In use</label><select name="is_active"<?= $ro ?>><option value="1"<?= $m['is_active'] ? ' selected' : '' ?>>Yes</option><option value="0"<?= $m['is_active'] ? '' : ' selected' ?>>No longer bought</option></select></div>
    <div class="f full"><label>Note</label><input name="note" value="<?= e($m['note']) ?>" maxlength="200"<?= $ro ?>></div>
<?php if ($super): ?><div class="f full"><button class="btn" type="submit">Save</button></div><?php endif; ?>
  </form>
<?php if ($lb && abs($lb['rate'] - $m['buy_rate']) > 0.004): ?>
  <div class="flash warn" style="margin-top:14px"><b>The last purchase was at <?= e(money($lb['rate'])) ?></b> on <?= e(d($lb['date'])) ?><?= $lb['party'] !== '' ? ' from ' . e($lb['party']) : '' ?>; the master says <?= e(money($m['buy_rate'])) ?>.
<?php if ($super): ?> <form method="post" action="mat_master_action.php" style="display:inline"><?= csrf_field() ?><input type="hidden" name="do" value="uselast"><input type="hidden" name="id" value="<?= (int) $id ?>"><button class="btn sm" type="submit">Use <?= e(money($lb['rate'])) ?> as the rate</button></form><?php endif; ?></div>
<?php endif; ?>

  <?= sec('WHERE THIS RATE IS USED') ?>
<?php
    $rowsL = array();
    foreach ($links as $l) {
        $f = $super
            ? '<form method="post" action="mat_master_action.php" style="display:flex;gap:6px;align-items:center">' . csrf_field() . '<input type="hidden" name="do" value="factor"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="kind" value="' . e($l['kind']) . '"><input type="hidden" name="lid" value="' . (int) $l['id'] . '"><input type="number" min="0.000001" step="any" name="factor" value="' . e(rtrim(rtrim(number_format($l['factor'], 6, '.', ''), '0'), '.')) . '" style="width:100px" aria-label="Multiplier"><button class="btn ghost sm" type="submit">Set</button></form>'
            : e(qty($l['factor']));
        $rowsL[] = array(pill($K[$l['kind']]['name'], $l['kind'] === 'cost' ? 'green' : 'grey'), e($l['label']) . '<span class="sub">per ' . e(mat_unit_norm($l['unit'])) . '</span>', $f, money($l['rate']), '<a href="' . e($K[$l['kind']]['page']) . '">Open</a>');
    }
    echo tbl(array(array('t' => 'Where'), array('t' => 'Line'), array('t' => 'Rate there = master ×'), array('t' => 'Rate there', 'n' => 1), array('t' => '')), $rowsL, null, 'Not used anywhere yet.');
    ?>
  <p class="note" style="max-width:none">A costing sheet line here means every box price that uses this material follows this rate, after Recalculate box prices. The multiplier is 1 unless that place counts the material differently (for example a rate per sq.ft against a master rate per sheet).</p>

<?php if ($super): ?>
  <?= sec('SAME MATERIAL LISTED TWICE?') ?>
<?php
    $same = array();
    foreach (rows('SELECT id, code, name, unit, buy_rate FROM mat_master WHERE id <> ? ORDER BY name', array($id)) as $o) {
        if (mat_unit_norm($o['unit']) === mat_unit_norm($m['unit'])) {
            $same[] = $o;
        }
    }
    ?>
  <form method="post" action="mat_master_action.php" class="form" style="max-width:760px" onsubmit="return confirm('Merge this material into the one chosen? Its uses take that material\'s rate. This cannot be undone.');"><?= csrf_field() ?><input type="hidden" name="do" value="merge"><input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="f full"><label>This is the same material as</label><select name="into" required><option value="">Choose…</option><?php foreach ($same as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e($o['name'] . ' · ' . $o['code'] . ' · ' . money($o['buy_rate'])) ?></option><?php endforeach; ?></select></div>
    <div class="f full"><button class="btn ghost" type="submit">Merge into that material</button></div>
  </form>
<?php if (!$links): ?>
  <form method="post" action="mat_master_action.php" style="margin-top:10px" onsubmit="return confirm('Remove this material from the master? It is not used anywhere.');"><?= csrf_field() ?><input type="hidden" name="do" value="del"><input type="hidden" name="id" value="<?= (int) $id ?>"><button class="btn ghost" type="submit">Remove from the master</button></form>
<?php endif; ?>
<?php endif; ?>

  <?= sec('RATE HISTORY') ?>
<?php
    $src = array('manual' => 'Material master', 'cost' => 'Costing sheet', 'lib' => 'Material library', 'jw' => 'Job work materials', 'purchase' => 'Last purchase', 'merge' => 'Merged');
    $h = array();
    foreach (rows('SELECT * FROM mat_rate_log WHERE material_id = ? ORDER BY id DESC LIMIT 60', array($id)) as $r) {
        $h[] = array(e(d(substr($r['created_at'], 0, 10))) . '<span class="sub">' . e(substr($r['created_at'], 11, 5)) . '</span>', money($r['old_rate']), '<b>' . money($r['new_rate']) . '</b>', e(isset($src[$r['source']]) ? $src[$r['source']] : $r['source']) . ($r['source'] === 'merge' ? '<span class="sub">' . e($r['ref']) . '</span>' : ''), e($r['by_name']));
    }
    echo tbl(array(array('t' => 'When'), array('t' => 'From', 'n' => 1), array('t' => 'To', 'n' => 1), array('t' => 'Changed in'), array('t' => 'By')), $h, null, 'The rate has not changed since it came into the master.');
    ?>
</div>
<?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// ---------- the list ----------
$cat = isset($cats[get('cat')]) ? get('cat') : '';
$all = rows('SELECT m.*,
        (SELECT COUNT(*) FROM cost_rates x WHERE x.material_id = m.id) AS n_cost,
        (SELECT COUNT(*) FROM lib_item_options x WHERE x.material_id = m.id) AS n_lib,
        (SELECT COUNT(*) FROM jw_materials x WHERE x.material_id = m.id) AS n_jw
    FROM mat_master m ORDER BY m.cat, m.name');
$st = array('all' => count($all), 'zero' => 0, 'box' => 0, 'multi' => 0);
$cnt = array();
$by = array();
foreach ($all as $m) {
    $st['zero'] += $m['buy_rate'] <= 0 ? 1 : 0;
    $st['box'] += $m['n_cost'] ? 1 : 0;
    $st['multi'] += ($m['n_cost'] > 0) + ($m['n_lib'] > 0) + ($m['n_jw'] > 0) > 1 ? 1 : 0;
    $cnt[$m['cat']] = (isset($cnt[$m['cat']]) ? $cnt[$m['cat']] : 0) + 1;
    if ($cat !== '' && $m['cat'] !== $cat) {
        continue;
    }
    $use = ($m['n_cost'] ? pill('Box costing' . ($m['n_cost'] > 1 ? ' ×' . $m['n_cost'] : ''), 'green') . ' ' : '') . ($m['n_lib'] ? pill('Library' . ($m['n_lib'] > 1 ? ' ×' . $m['n_lib'] : ''), 'grey') . ' ' : '') . ($m['n_jw'] ? pill('Job work' . ($m['n_jw'] > 1 ? ' ×' . $m['n_jw'] : ''), 'grey') : '');
    $by[$m['cat']][] = array('<span class="mono">' . e($m['code']) . '</span>', '<a href="mat_master.php?id=' . (int) $m['id'] . '"><b>' . e($m['name']) . '</b></a>' . ($m['is_active'] ? '' : ' ' . pill('No longer bought', 'amber')), 'per ' . e($m['unit']),
        $super ? '<input type="number" min="0" step="any" name="rate[' . (int) $m['id'] . ']" value="' . e($m['buy_rate'] > 0 ? qty($m['buy_rate']) : '') . '" style="width:120px" aria-label="Purchase rate">' : money($m['buy_rate']),
        $use !== '' ? $use : '<span class="sub">not used yet</span>', $m['updated_at'] ? e(d(substr($m['updated_at'], 0, 10))) . '<span class="sub">' . e($m['updated_by']) . '</span>' : '—');
}
$changed = setting('rates_changed_at');
$calc = setting('prices_calc_at');
$stale = $changed !== '' && ($calc === '' || $calc < $changed);
$page = array('title' => 'Material master', 'active' => 'matmaster');
include __DIR__ . '/includes/header.php';
?>
<?php if (!$super): ?><div class="flash warn">You can look at the rates. Only the super admin can change them.</div><?php endif; ?>
<div class="panel">
  <?= panel_head('Material master', 'One purchase rate for each material. Box costing, the Material library and Job work all read it: change a rate here, or in any of those places, and it changes in all of them.', search_box('Search a material')) ?>
<?php if ($added): ?><div class="flash ok"><?= (int) $added ?> material<?= $added === 1 ? ' was' : 's were' ?> brought into the master from the costing sheet, the Material library and Job work. If the same material is listed twice, open one and merge it into the other.</div><?php endif; ?>
<?php $asks = mat_asks_pending(); if ($asks): ?>
  <div class="card" id="asks" style="padding:16px;margin:14px 0;border:1.5px solid #e2b23c;background:#fffaf0">
    <b><?= count($asks) ?> purchase<?= count($asks) === 1 ? '' : 's' ?> at a new rate <?= count($asks) === 1 ? 'is' : 'are' ?> waiting for your decision.</b>
    <span class="note">Approve: the material takes the purchase rate everywhere, and the box prices are recalculated. Reject: the master keeps its rate.</span>
<?php
    $ar = array();
    foreach ($asks as $a) {
        $pct = (float) $a['buy_rate'] > 0 ? round(($a['new_rate'] - $a['buy_rate']) / $a['buy_rate'] * 100, 1) : null;
        $btn = $super ? '<form method="post" action="mat_master_action.php" style="display:flex;gap:6px">' . csrf_field() . '<input type="hidden" name="ask" value="' . (int) $a['id'] . '"><button class="btn sm" type="submit" name="do" value="ask_ok">Approve</button><button class="btn ghost sm" type="submit" name="do" value="ask_no">Reject</button></form>' : pill('Waiting for the super admin', 'amber');
        $ar[] = array('<a href="mat_master.php?id=' . (int) $a['material_id'] . '"><b>' . e($a['name']) . '</b></a><span class="sub">' . e($a['code']) . ' · per ' . e($a['unit']) . '</span>', money($a['buy_rate']), '<b>' . money($a['new_rate']) . '</b>',
            $pct === null ? '—' : '<span style="color:' . ($pct > 0 ? '#ab322d' : '#2f7d24') . '">' . ($pct > 0 ? '+' : '') . e($pct) . '%</span>',
            e($a['party'] !== '' ? $a['party'] : '—') . '<span class="sub">' . e(($a['buy_date'] ? d($a['buy_date']) : '') . ($a['ref_no'] !== '' ? ' · ' . $a['ref_no'] : '') . ' · ' . qty($a['qty']) . ' ' . $a['unit']) . '</span>',
            $a['n_cost'] ? pill('Box prices follow', 'green') : '<span class="sub">no box price</span>', $btn);
    }
    echo tbl(array(array('t' => 'Material'), array('t' => 'Master rate', 'n' => 1), array('t' => 'Bought at', 'n' => 1), array('t' => 'Change', 'n' => 1), array('t' => 'Vendor and purchase'), array('t' => 'Effect'), array('t' => '')), $ar);
    if ($super && count($asks) > 1): ?>
    <form method="post" action="mat_master_action.php" style="margin-top:10px" onsubmit="return confirm('Approve all <?= count($asks) ?> new rates?');"><?= csrf_field() ?><button class="btn" type="submit" name="do" value="ask_all">Approve all <?= count($asks) ?></button></form>
<?php endif; ?>
  </div>
<?php endif; ?>
<?php if ($stale): ?><div class="flash warn"><b>A rate used in box costing changed on <?= e(d($changed)) ?> and the box prices are not recalculated yet.</b> Clients still see the old prices. <a href="box_rates.php">Open Costing and rates</a> and press Recalculate box prices.</div><?php endif; ?>
  <?= stats(array(array('Materials', $st['all']), array('Used in box costing', $st['box']), array('Shared by two or more places', $st['multi']), array('Without a rate', $st['zero']))) ?>
  <div class="tabs" style="margin:14px 0"><a class="<?= $cat === '' ? 'on' : '' ?>" href="mat_master.php">All <?= (int) $st['all'] ?></a><?php foreach ($cats as $k => $v): if (!empty($cnt[$k])): ?><a class="<?= $cat === $k ? 'on' : '' ?>" href="mat_master.php?cat=<?= e($k) ?>"><?= e($v) ?> <?= (int) $cnt[$k] ?></a><?php endif; endforeach; ?></div>
  <form method="post" action="mat_master_action.php">
    <?= csrf_field() ?><input type="hidden" name="do" value="rates"><input type="hidden" name="cat" value="<?= e($cat) ?>">
<?php foreach ($cats as $k => $v): if (!empty($by[$k])): ?>
    <?= sec(mb_strtoupper($v)) ?>
    <?= tbl(array(array('t' => 'Code'), array('t' => 'Material'), array('t' => 'Unit'), array('t' => 'Purchase rate ₹'), array('t' => 'Used in'), array('t' => 'Last changed')), $by[$k]) ?>
<?php endif; endforeach; ?>
<?php if (!$by): ?><div class="empty">No materials here.</div><?php elseif ($super): ?>
    <div class="mfoot" style="position:sticky;bottom:0;background:#fff;padding-bottom:12px"><button class="btn" type="submit">Save all rates</button></div>
<?php endif; ?>
  </form>
<?php if ($super): ?>
  <?= sec('ADD A MATERIAL') ?>
  <form method="post" action="mat_master_action.php" class="form" style="max-width:760px"><?= csrf_field() ?><input type="hidden" name="do" value="add">
    <div class="f full"><label>Name</label><input name="name" maxlength="160" placeholder="e.g. Century BWP plywood 18 mm" required></div>
    <div class="f"><label>Category</label><select name="cat"><?php foreach ($cats as $k => $v): ?><option value="<?= e($k) ?>"<?= $cat === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Counted in</label><select name="unit"><?php foreach (array('sheet', 'm', 'each', 'pair', 'set', 'sq.ft', 'kg', 'roll', 'litre') as $u): ?><option><?= e($u) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Purchase rate ₹</label><input type="number" min="0" step="any" name="rate"></div>
    <div class="f full"><button class="btn" type="submit">Add to the master</button></div>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
