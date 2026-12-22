<?php
/** Boxkart · Purchasing & stock › Materials & stock › Client material: material clients send for their own orders, kept apart from Boxkart stock */
require __DIR__ . '/includes/init.php';

$page = array('title' => 'Client material', 'active' => 'cmat');
if (!cmat_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>The client material store needs its table.</b> Import database/phase65.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$can = true; // every login that may open the store pages (the Store area) may move client material
$pulled = cmat_pull_grn();
$T = cmat_targets();
$K = cmat_kinds();
$ref = isset($T[get('ref')]) ? get('ref') : '';
$show = get('show') === 'all' ? 'all' : 'open';
$B = cmat_balances();
$open = array_filter($B, function ($b) {
    return $b['bal'] > 0;
});
$list = $show === 'open' ? $open : $B;
if ($ref !== '') {
    $list = array_filter($B, function ($b) use ($ref) {
        return $b['ref_type'] . ':' . $b['ref_id'] === $ref;
    });
}
$refs = array();
foreach ($open as $b) {
    $refs[$b['ref_type'] . ':' . $b['ref_id']] = 1;
}
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Client material', 'Material clients send for their own orders: received per client and order, kept apart from Boxkart stock, not valued, issued only to that order, and what is left returned or noted.', search_box('Search order, client or material')) ?>
<?php if ($pulled): ?><div class="flash ok"><?= (int) $pulled ?> client-supplied line<?= $pulled === 1 ? '' : 's' ?> from Job work goods received came into the store.</div><?php endif; ?>
  <?= stats(array(array('Orders and job cards holding client material', count($refs)), array('Lines in the store', count($open)), array('Lines ever received', count($B)))) ?>
  <p class="note" style="max-width:none;margin-top:12px">Client material is not Boxkart stock: it does not appear in Stock and purchases, has no value in the books and cannot be issued to another client's order or to the factory's own work.</p>

<?php if ($can): ?>
  <?= sec('RECEIVE MATERIAL FROM A CLIENT') ?>
  <form method="post" action="client_material_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="in">
    <div class="f full"><label>Order or job card it came for</label><select name="ref" required><option value="">Choose…</option>
<?php foreach ($T as $k => $t): ?><option value="<?= e($k) ?>"<?= $ref === $k ? ' selected' : '' ?>><?= e($t['no'] . ' · ' . $t['client'] . ($t['what'] !== '' ? ' · ' . $t['what'] : '') . ($t['type'] === 'job' ? ' (job card)' : '')) ?></option><?php endforeach; ?></select></div>
    <div class="f full"><label>Material</label><input name="item" maxlength="120" list="cmatNames" placeholder="e.g. Century BWR plywood 18 mm" required><datalist id="cmatNames"><?php if (mat_ready()): foreach (rows('SELECT name FROM mat_master WHERE is_active = 1 ORDER BY name LIMIT 600') as $m): ?><option value="<?= e($m['name']) ?>"><?php endforeach; endif; ?></datalist></div>
    <div class="f"><label>Quantity</label><input type="number" name="qty" min="0.01" step="0.01" required></div>
    <div class="f"><label>Unit</label><select name="unit"><?php foreach (cmat_units() as $u): ?><option><?= e($u) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Received on</label><input type="date" name="move_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>Client's challan or bill no.</label><input name="doc_no" maxlength="60"></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="200" placeholder="Condition, shade, where it is kept"></div>
    <div class="f full"><button class="btn" type="submit">Receive into the client material store</button></div>
  </form>
<?php endif; ?>

  <div class="tabs" style="margin:18px 0 10px"><a class="<?= $ref === '' && $show === 'open' ? 'on' : '' ?>" href="client_material.php">In the store <?= count($open) ?></a><a class="<?= $ref === '' && $show === 'all' ? 'on' : '' ?>" href="client_material.php?show=all">All, with closed <?= count($B) ?></a><?php if ($ref !== ''): ?><a class="on" href="client_material.php?ref=<?= e($ref) ?>"><?= e($T[$ref]['no']) ?></a><?php endif; ?></div>
<?php
$rowsT = array();
foreach ($list as $b) {
    $move = '';
    if ($can && $b['bal'] > 0) {
        $move = '<form method="post" action="client_material_action.php" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">' . csrf_field() . '<input type="hidden" name="do" value="out"><input type="hidden" name="ref" value="' . e($b['ref_type'] . ':' . $b['ref_id']) . '"><input type="hidden" name="item" value="' . e($b['item']) . '"><input type="hidden" name="unit" value="' . e($b['unit']) . '">'
            . '<select name="kind" aria-label="What happened" required><option value="issue">Issue to ' . e($b['ref_no']) . '</option><option value="ret">Return to the client</option><option value="left">Leftover noted</option></select>'
            . '<input type="number" name="qty" min="0.01" max="' . e($b['bal']) . '" step="0.01" value="' . e(qty($b['bal'])) . '" style="width:90px" aria-label="Quantity" required>'
            . '<input name="note" maxlength="200" placeholder="Note" style="width:150px" aria-label="Note"><button class="btn sm" type="submit">Save</button></form>';
    }
    $href = $b['ref_type'] === 'job' ? 'job_view.php?id=' . $b['ref_id'] : 'order_view.php?id=' . $b['ref_id'];
    $rowsT[] = array('<a href="' . e($href) . '"><span class="mono">' . e($b['ref_no']) . '</span></a><span class="sub">' . e($b['client']) . ($b['ref_type'] === 'job' ? ' · job card' : '') . '</span>', e($b['item']),
        e(qty($b['in'])) . ' ' . e($b['unit']), e(qty($b['issue'])), e(qty($b['ret'])), e(qty($b['left'])), '<b>' . e(qty($b['bal'])) . '</b>', $move !== '' ? $move : ($b['bal'] > 0 ? '' : pill('Closed', 'grey')));
}
echo tbl(array(array('t' => 'Order · client'), array('t' => 'Material'), array('t' => 'Received', 'n' => 1), array('t' => 'Issued', 'n' => 1), array('t' => 'Returned', 'n' => 1), array('t' => 'Leftover noted', 'n' => 1), array('t' => 'In the store', 'n' => 1), array('t' => 'Move')), $rowsT, null, 'No client material is in the store.');

$mv = array();
$w = $ref !== '' ? ' WHERE ref_type = ? AND ref_id = ?' : '';
$pp = $ref !== '' ? array($T[$ref]['type'], $T[$ref]['id']) : array();
foreach (rows('SELECT * FROM client_mat_moves' . $w . ' ORDER BY id DESC LIMIT 80', $pp) as $m) {
    $mv[] = array(e(d($m['move_date'])), '<span class="mono">' . e($m['ref_no']) . '</span><span class="sub">' . e($m['client_name']) . '</span>', e($m['item']), e(isset($K[$m['kind']]) ? $K[$m['kind']][0] : $m['kind']), e(qty($m['qty'])) . ' ' . e($m['unit']),
        e(trim($m['doc_no'] . ($m['doc_no'] !== '' && $m['note'] !== '' ? ' · ' : '') . $m['note'])), e($m['by_name']));
}
if ($mv) {
    echo sec('MOVEMENTS');
    echo tbl(array(array('t' => 'Date'), array('t' => 'Order'), array('t' => 'Material'), array('t' => 'What'), array('t' => 'Qty', 'n' => 1), array('t' => 'Note', 'w' => 1), array('t' => 'By')), $mv);
}
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
