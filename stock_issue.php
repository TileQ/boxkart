<?php
/** Boxkart · Purchasing & stock › Store › Material issue: slips that take material out of the store for an order or a job card, and bring it back from the floor */
require __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/doc.php';
$page = array('title' => 'Material issue', 'active' => 'mmissue');
if (!mm_ready()) {
    include __DIR__ . '/includes/header.php';
    echo '<div class="flash warn"><b>Material issue needs its tables.</b> Import database/phase76.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$S = get('id') !== '' ? mm_slip(get('id')) : null;
if ($S) {
    // ---------- one slip, as a document ----------
    $page['title'] = $S['slip_no'];
    include __DIR__ . '/includes/header.php';
    $for = $S['ref_kind'] === 'order' ? 'Order ' . $S['ref_no'] : ($S['ref_kind'] === 'job' ? 'Job card ' . $S['ref_no'] : ($S['ref_no'] !== '' ? $S['ref_no'] : 'Factory use'));
    echo doc_bar('stock_issue.php', '← Material issue');
    echo '<div class="doc">' . doc_head($S['kind'] === 'issue' ? 'MATERIAL ISSUE SLIP' : 'MATERIAL RETURN SLIP', array(array('Slip No.', $S['slip_no']), array('Date', d($S['slip_date'])), array('For', $for)));
    $r = array();
    $n = 0;
    foreach ($S['lines'] as $l) {
        $r[] = array(++$n, e(trim($l['brand'] . ' ' . $l['name']) . ' · ' . $l['label'] . ($l['colour'] !== '' ? ' · ' . $l['colour'] : '')), e(qty($l['qty']) . ' ' . $l['unit']), money($l['rate']), money($l['amount']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Material', 'w' => 1), array('t' => 'Quantity', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Value', 'n' => 1)), $r);
    echo '<p style="text-align:right;margin:10px 0"><b>Value at purchase rates: ' . money($S['amount']) . '</b></p>';
    echo kv(array(array($S['kind'] === 'issue' ? 'Taken by' : 'Brought back by', $S['taken_by'] !== '' ? $S['taken_by'] : '—'), array('Note', $S['note'] !== '' ? $S['note'] : '—'), array('Entered by', $S['by_name'] . ' · ' . date('d-m-Y H:i', strtotime($S['created_at'])))));
    echo doc_sign($S['kind'] === 'issue' ? 'Received by' : 'Returned by') . '</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
include __DIR__ . '/includes/header.php';
$LN = mm_lines();
$TG = mm_targets();
$new = get('new') === 'return' ? 'return' : (get('new') === 'issue' ? 'issue' : '');
$pre = (int) get('order');
$q = trim(get('q'));
$w = '';
$p = array();
if ($q !== '') {
    $w = ' AND (s.slip_no LIKE ? OR s.ref_no LIKE ? OR s.taken_by LIKE ?)';
    $p = array('%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
}
$slips = rows("SELECT s.*, (SELECT COUNT(*) FROM mi_lines l WHERE l.slip_id = s.id) AS n FROM mi_slips s WHERE 1 = 1 $w ORDER BY s.id DESC LIMIT 200", $p);
$mon = (float) val("SELECT COALESCE(SUM(CASE WHEN kind = 'issue' THEN amount ELSE -amount END), 0) FROM mi_slips WHERE DATE_FORMAT(slip_date, '%Y-%m') = ?", array(date('Y-m')));
?>
<div class="panel">
  <?= panel_head('Material issue', 'A slip takes material out of the store for an order or a job card. Its value at purchase rates becomes that order\'s material cost. What comes back from the floor goes in on a return slip.',
      '<a class="btn" href="stock_issue.php?new=issue">New issue slip</a><a class="btn ghost" href="stock_issue.php?new=return">Return from the floor</a>') ?>
  <?= stats(array(array('Slips', (int) val('SELECT COUNT(*) FROM mi_slips')), array('Issued this month, net', money($mon)), array('Orders that can take material', count($TG['order']) . ' · ' . count($TG['job']) . ' job cards'))) ?>
<?php if ($new !== ''): ?>
  <?= sec($new === 'issue' ? 'NEW ISSUE SLIP' : 'RETURN FROM THE FLOOR') ?>
  <form method="post" action="stock_action.php" class="form" style="max-width:980px"><?= csrf_field() ?><input type="hidden" name="do" value="slip_save"><input type="hidden" name="kind" value="<?= $new ?>">
    <div class="f"><label>Date</label><input type="date" name="slip_date" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></div>
    <div class="f"><label>For</label><select name="target" required><option value="">Choose…</option>
      <optgroup label="Orders"><?php foreach ($TG['order'] as $id => $t): ?><option value="order:<?= (int) $id ?>"<?= $pre === (int) $id ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></optgroup>
      <optgroup label="Job cards"><?php foreach ($TG['job'] as $id => $t): ?><option value="job:<?= (int) $id ?>"><?= e($t) ?></option><?php endforeach; ?></optgroup>
      <option value="other:0">Factory use (no order)</option></select></div>
    <div class="f"><label><?= $new === 'issue' ? 'Taken by' : 'Brought back by' ?></label><input name="taken_by" maxlength="80" placeholder="e.g. Murugan, cutting" required></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="160"></div>
    <div class="f full"><label>Materials</label>
      <table class="tbl" id="miT" style="width:100%"><thead><tr><th>Material</th><th class="num" style="width:150px">Quantity</th></tr></thead><tbody>
<?php for ($i = 0; $i < 8; $i++): ?>
        <tr<?= $i > 2 ? ' hidden' : '' ?>><td><select name="line[]" style="width:100%"><option value="">—</option><?php $g = ''; foreach ($LN as $k => $l): if ($new === 'issue' && $l['qty'] <= 0) { continue; } if ($l['cat_name'] !== $g) { echo ($g !== '' ? '</optgroup>' : '') . '<optgroup label="' . e($l['cat_name']) . '">'; $g = $l['cat_name']; } ?><option value="<?= e($k) ?>"><?= e($l['name'] . ' · ' . qty($l['qty']) . ' ' . $l['unit'] . ' in stock') ?></option><?php endforeach; echo $g !== '' ? '</optgroup>' : ''; ?></select></td>
          <td class="num"><input type="number" name="qty[]" min="0" step="0.5" style="width:120px;text-align:right"></td></tr>
<?php endfor; ?>
      </tbody></table>
      <button class="btn ghost sm" type="button" style="margin-top:8px" onclick="var r=document.querySelector('#miT tr[hidden]');if(r){r.hidden=false}if(!document.querySelector('#miT tr[hidden]')){this.hidden=true}">Add a line</button></div>
    <div class="f full"><button class="btn" type="submit"><?= $new === 'issue' ? 'Save the slip and take the material out' : 'Save the slip and put the material back' ?></button> <a class="btn ghost" href="stock_issue.php">Cancel</a></div>
  </form>
<?php endif; ?>
  <?= sec('SLIPS') ?>
  <form method="get" action="stock_issue.php" style="margin:0 0 10px;display:flex;gap:8px"><input class="search" type="search" name="q" value="<?= e($q) ?>" placeholder="Slip, order or person"><button class="btn ghost" type="submit">Search</button></form>
<?php
$r = array();
$hr = array();
foreach ($slips as $s) {
    $r[] = array('<b>' . e($s['slip_no']) . '</b>', e(d($s['slip_date'])), $s['kind'] === 'issue' ? pill('Issue', 'amber') : pill('Return', 'green'), e($s['ref_kind'] === 'other' ? 'Factory use' : $s['ref_no']), e($s['taken_by']), (int) $s['n'], '<b>' . ($s['kind'] === 'return' ? '−' : '') . money($s['amount']) . '</b>');
    $hr[] = 'stock_issue.php?id=' . $s['id'];
}
echo tbl(array(array('t' => 'Slip'), array('t' => 'Date'), array('t' => ''), array('t' => 'For'), array('t' => 'By', 'w' => 1), array('t' => 'Lines', 'n' => 1), array('t' => 'Value', 'n' => 1)), $r, $hr, 'No slips yet.');
echo '</div>';
include __DIR__ . '/includes/footer.php';
