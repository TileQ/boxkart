<?php
/** Boxkart · Purchasing & stock › Store › Stock count: a count sheet of the store, what was found against the books, and the correction */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Stock count', 'active' => 'mmcount');
include __DIR__ . '/includes/header.php';
if (!mm_ready()) {
    echo '<div class="flash warn"><b>Stock count needs its tables.</b> Import database/phase76.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$cats = lib_categories();
$C = get('id') !== '' ? row('SELECT * FROM sc_counts WHERE id = ?', array((int) get('id'))) : null;
if ($C) {
    $L = rows('SELECT l.*, i.brand, i.name, i.unit, o.label, c.name AS cat_name FROM sc_lines l JOIN lib_items i ON i.id = l.item_id JOIN lib_item_options o ON o.id = l.option_id JOIN lib_categories c ON c.code = i.cat
                WHERE l.count_id = ? ORDER BY c.sort_order, i.sort_order, i.id, o.sort_order, o.id, l.colour', array($C['id']));
    $draft = $C['status'] === 'draft';
    $done = 0;
    $short = 0;
    $over = 0;
    foreach ($L as $l) {
        if ($l['counted'] !== null) {
            $done++;
            $dv = ((float) $l['counted'] - (float) $l['sys_qty']) * (float) $l['rate'];
            $short += $dv < 0 ? -$dv : 0;
            $over += $dv > 0 ? $dv : 0;
        }
    }
    echo '<div class="panel">';
    echo panel_head($C['count_no'] . ' · ' . d($C['count_date']), ($C['cat'] !== '' && isset($cats[$C['cat']]) ? $cats[$C['cat']]['name'] : 'The whole store') . ($C['note'] !== '' ? ' · ' . $C['note'] : '') . ' · made by ' . $C['by_name']
        . ($draft ? '. Leave a line empty if it was not counted: it is not changed.' : ' · posted by ' . $C['posted_by'] . ' on ' . date('d-m-Y H:i', strtotime($C['posted_at']))),
        '<a class="btn ghost noprint" href="stock_count.php">← Counts</a><button class="btn ghost noprint" type="button" onclick="window.print()">Print the sheet</button>');
    echo stats(array(array('Lines', count($L) . ' · ' . $done . ' counted'), array('Short', money($short)), array('Over', money($over)), array('Status', $draft ? 'Open' : 'Posted')));
    if ($draft) {
        echo '<form method="post" action="stock_action.php">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $C['id'] . '">';
    }
    $r = array();
    $g = '';
    foreach ($L as $l) {
        if ($l['cat_name'] !== $g) {
            $g = $l['cat_name'];
            $r[] = array('<b style="text-transform:uppercase;letter-spacing:.04em;font-size:12px;color:#56605A">' . e($g) . '</b>', '', '', '', '');
        }
        $diff = $l['counted'] === null ? null : round((float) $l['counted'] - (float) $l['sys_qty'], 2);
        $r[] = array(e(trim($l['brand'] . ' ' . $l['name']) . ' · ' . $l['label'] . ($l['colour'] !== '' ? ' · ' . $l['colour'] : '')), e(qty($l['sys_qty']) . ' ' . $l['unit']),
            $draft ? '<input type="number" name="c[' . (int) $l['id'] . ']" min="0" step="0.5" value="' . ($l['counted'] === null ? '' : e(qty($l['counted']))) . '" style="width:110px;text-align:right" aria-label="Counted">' : ($l['counted'] === null ? '<span class="sub" style="display:inline">not counted</span>' : e(qty($l['counted']))),
            $diff === null || $diff == 0 ? ($diff === null ? '' : '—') : '<b style="color:' . ($diff < 0 ? '#b3261e' : '#2f7d1e') . '">' . ($diff > 0 ? '+' : '−') . e(qty(abs($diff))) . '</b>',
            $diff === null || $diff == 0 ? '' : ($diff < 0 ? '−' : '+') . money(abs($diff * $l['rate'])));
    }
    echo tbl(array(array('t' => 'Material', 'w' => 1), array('t' => $draft ? 'In the books' : 'In the books when posted', 'n' => 1), array('t' => 'Counted', 'n' => 1), array('t' => 'Difference', 'n' => 1), array('t' => 'Value', 'n' => 1)), $r);
    if ($draft) {
        echo '<div class="noprint" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap"><button class="btn ghost" type="submit" name="do" value="count_save">Save</button>'
            . '<button class="btn" type="submit" name="do" value="count_post" onclick="return confirm(\'Post the count? The stock of every counted line becomes what was counted.\')">Post the count and correct the stock</button>'
            . '<button class="btn ghost" type="submit" name="do" value="count_del" onclick="return confirm(\'Delete this count sheet? Stock is not changed.\')">Delete the sheet</button></div></form>';
    }
    echo '</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
?>
<div class="panel">
  <?= panel_head('Stock count', 'Make a count sheet, print it, count the store, enter what was found and post it. Posting corrects the stock and records every difference with its value.') ?>
  <form method="post" action="stock_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="count_new">
    <div class="f"><label>Date of the count</label><input type="date" name="count_date" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></div>
    <div class="f"><label>What is counted</label><select name="cat"><option value="">The whole store</option><?php foreach ($cats as $k => $c): ?><option value="<?= e($k) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="160" placeholder="e.g. Month-end count"></div>
    <div class="f full"><button class="btn" type="submit">Make the count sheet</button></div>
  </form>
<?php
$r = array();
$hr = array();
foreach (rows('SELECT c.*, (SELECT COUNT(*) FROM sc_lines l WHERE l.count_id = c.id) AS n, (SELECT COUNT(*) FROM sc_lines l WHERE l.count_id = c.id AND l.counted IS NOT NULL) AS done FROM sc_counts c ORDER BY c.id DESC LIMIT 100') as $c) {
    $r[] = array('<b>' . e($c['count_no']) . '</b>', e(d($c['count_date'])), e($c['cat'] !== '' && isset($cats[$c['cat']]) ? $cats[$c['cat']]['name'] : 'The whole store'), e($c['note']), (int) $c['done'] . ' of ' . (int) $c['n'],
        $c['status'] === 'posted' ? ($c['diff_value'] < 0 ? '−' : '+') . money(abs($c['diff_value'])) : '', $c['status'] === 'posted' ? pill('Posted', 'green') : pill('Open', 'amber'));
    $hr[] = 'stock_count.php?id=' . $c['id'];
}
echo sec('COUNTS');
echo tbl(array(array('t' => 'Count'), array('t' => 'Date'), array('t' => 'What'), array('t' => 'Note', 'w' => 1), array('t' => 'Counted', 'n' => 1), array('t' => 'Difference', 'n' => 1), array('t' => '')), $r, $hr, 'No counts yet.');
echo '</div>';
include __DIR__ . '/includes/footer.php';
