<?php
/** Boxkart · Purchasing · one purchase order: write it, send it, print it, receive the goods */
require __DIR__ . '/includes/init.php';
if (!pur_ready()) {
    redirect('purchasing.php');
}
$id = (int) get('id');
$o = $id ? pur_order($id) : null;
if ($id && !$o) {
    flash('err', 'That purchase order was not found.');
    redirect('purchasing.php?tab=po');
}
$draft = !$o || $o['status'] === 'draft';
$items = lib_items();
$page = array('title' => $o ? $o['po_no'] : 'New purchase order', 'active' => 'purpo');
include __DIR__ . '/includes/header.php';
echo doc_bar('purchasing.php?tab=po', '← Purchase orders');

if ($draft):
    $sups = rows('SELECT id, code, name FROM pur_suppliers WHERE is_active = 1 OR id = ? ORDER BY name', array($o ? $o['supplier_id'] : 0));
    $lines = $o ? $o['lines'] : array();
    $optHtml = '<option value="">Not in the library: type it →</option>';
    foreach ($items as $it) {
        foreach ($it['opts'] as $op) {
            $optHtml .= '<option value="' . (int) $op['id'] . '" data-rate="' . e($op['buy_rate'] > 0 ? qty($op['buy_rate']) : '') . '" data-unit="' . e($it['unit']) . '">' . e(trim($it['brand'] . ' ' . $it['name'] . ' · ' . $op['label'])) . '</option>';
        }
    }
    $rowHtml = function ($l) use ($optHtml) {
        $sel = $l && $l['option_id'] ? str_replace('value="' . (int) $l['option_id'] . '"', 'value="' . (int) $l['option_id'] . '" selected', $optHtml) : $optHtml;
        return '<tr><td><select name="l_opt[]" style="max-width:300px" aria-label="Material">' . $sel . '</select><input name="l_text[]" maxlength="200" placeholder="or type the item" value="' . e($l ? $l['item_text'] : '') . '" style="margin-top:6px;width:100%" aria-label="Item"></td>'
            . '<td><input name="l_col[]" maxlength="60" value="' . e($l ? $l['colour'] : '') . '" style="width:110px" aria-label="Colour or shade"></td>'
            . '<td><input type="number" name="l_qty[]" min="0" step="0.01" value="' . e($l ? qty($l['qty']) : '') . '" style="width:90px" aria-label="Quantity"></td>'
            . '<td><input name="l_unit[]" maxlength="20" value="' . e($l ? $l['unit'] : '') . '" style="width:80px" aria-label="Unit"></td>'
            . '<td><input type="number" name="l_rate[]" min="0" step="0.01" value="' . e($l && $l['rate'] > 0 ? qty($l['rate']) : '') . '" style="width:110px" aria-label="Rate"></td>'
            . '<td><input type="number" name="l_gst[]" min="0" max="28" step="0.01" value="' . e($l ? qty($l['gst_pct']) : '18') . '" style="width:70px" aria-label="GST percent"></td>'
            . '<td><button type="button" class="btn ghost sm" data-del>Remove</button></td></tr>';
    };
    ?>
<div class="panel">
  <?= panel_head($o ? 'Purchase order ' . $o['po_no'] . ' (draft)' : 'New purchase order', 'Rates are left empty unless the material has a rate: enter what the supplier quotes. Nothing reaches stock until the goods are received.') ?>
  <form method="post" action="purchasing_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="po_save"><input type="hidden" name="id" value="<?= $o ? (int) $o['id'] : 0 ?>">
    <div class="form" style="max-width:860px">
      <div class="f"><label>Supplier</label><select name="supplier_id" required><option value="">Choose…</option><?php foreach ($sups as $s): ?><option value="<?= (int) $s['id'] ?>"<?= $o && (int) $o['supplier_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name'] . ' · ' . $s['code']) ?></option><?php endforeach; ?></select></div>
      <div class="f"><label>Order date</label><input type="date" name="po_date" value="<?= e($o ? $o['po_date'] : date('Y-m-d')) ?>" required></div>
      <div class="f"><label>Goods due on</label><input type="date" name="expected_date" value="<?= e($o ? (string) $o['expected_date'] : '') ?>"></div>
      <div class="f full"><label>Note to the supplier</label><input name="note" maxlength="300" value="<?= e($o ? $o['note'] : '') ?>"></div>
    </div>
    <?= sec('LINES') ?>
    <div class="tblwrap"><table id="poLines"><thead><tr><th>Material</th><th>Colour</th><th>Qty</th><th>Unit</th><th>Rate ₹</th><th>GST %</th><th></th></tr></thead><tbody>
<?php foreach ($lines as $l) { echo $rowHtml($l); } if (!$lines) { echo $rowHtml(null); } ?>
    </tbody></table></div>
    <div class="tools" style="margin-top:10px"><button type="button" class="btn ghost" id="poAdd">Add a line</button></div>
    <div class="mfoot" style="margin-top:16px"><button class="btn" type="submit" name="then" value="draft">Save as draft</button> <button class="btn" type="submit" name="then" value="sent">Save and mark as sent to the supplier</button></div>
  </form>
<?php if ($o): ?><div style="margin-top:12px"><?= post_button('purchasing_action.php', array('do' => 'po_cancel', 'id' => $o['id']), 'Cancel this draft', 'btn ghost', 'Cancel ' . $o['po_no'] . '?') ?></div><?php endif; ?>
</div>
<template id="poRow"><?= $rowHtml(null) ?></template>
<script>
(function () {
  var tb = document.querySelector('#poLines tbody'), tpl = document.getElementById('poRow');
  document.getElementById('poAdd').addEventListener('click', function () { tb.appendChild(tpl.content.cloneNode(true)); });
  tb.addEventListener('click', function (e) { var b = e.target.closest('[data-del]'); if (!b) return; if (tb.rows.length > 1) b.closest('tr').remove(); });
  tb.addEventListener('change', function (e) { var s = e.target; if (s.name !== 'l_opt[]') return; var o = s.options[s.selectedIndex], tr = s.closest('tr'); if (!o.value) return;
    var r = tr.querySelector('[name="l_rate[]"]'), u = tr.querySelector('[name="l_unit[]"]'); if (!r.value && o.dataset.rate) r.value = o.dataset.rate; if (o.dataset.unit) u.value = o.dataset.unit; tr.querySelector('[name="l_text[]"]').value = ''; });
})();
</script>
<?php
else:
    $co = setting('company_name', BRAND);
    $rows = array();
    $openQty = 0;
    foreach ($o['lines'] as $n => $l) {
        $openQty += max(0, $l['qty'] - $l['received']);
        $rows[] = array($n + 1, e($l['text']), e(qty($l['qty'])) . ' ' . e($l['unit']), $l['rate'] > 0 ? money($l['rate']) : '—', e(qty($l['gst_pct'])) . '%', money($l['amount']), e(qty($l['received'])) . ($l['received'] >= $l['qty'] ? ' ' . pill('All in', 'green') : ''));
    }
    $wa = $co . ': purchase order ' . $o['po_no'] . ' dated ' . d($o['po_date']) . ".\n";
    foreach ($o['lines'] as $l) {
        $wa .= '• ' . $l['text'] . ': ' . qty($l['qty']) . ' ' . $l['unit'] . ($l['rate'] > 0 ? ' @ ₹' . qty($l['rate']) : '') . "\n";
    }
    $wa .= 'Value ₹' . qty($o['total']) . ' with GST.' . ($o['expected_date'] ? ' Needed by ' . d($o['expected_date']) . '.' : '') . ($o['note'] !== '' ? ' ' . $o['note'] : '');
    $grns = rows('SELECT * FROM pur_grn WHERE po_id = ? ORDER BY id', array($o['id']));
    $bills = pur_bills('b.po_id = ?', array($o['id']));
    ?>
<style>.doc .dh .dt{white-space:nowrap;text-align:right}.doc .dh > div:last-child{min-width:230px}</style>
<div class="doc">
  <?= doc_head('PURCHASE ORDER', array(array('PO No.', $o['po_no']), array('Date', d($o['po_date'])), array('Goods due', $o['expected_date'] ? d($o['expected_date']) : '—'))) ?>
  <?= doc_party('SUPPLIER', array('company' => $o['sup_name'], 'name' => $o['contact'], 'phone' => $o['phone'], 'address' => $o['address'], 'gstin' => $o['gstin']), array(array('Status', pur_state_pill($o['state_now'])), array('Credit', (int) $o['credit_days'] . ' days'), array('Raised by', e($o['by_name'])))) ?>
  <div class="sec">ITEMS ORDERED</div>
  <?= tbl(array(array('t' => '#'), array('t' => 'Item'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'GST', 'n' => 1), array('t' => 'Amount', 'n' => 1), array('t' => 'Received', 'n' => 1)), $rows) ?>
  <?= kv(array(array('Value before GST', money($o['sub'])), array('GST', money($o['gst'])), array('Total', '<b>' . money($o['total']) . '</b>'))) ?>
<?php if ($o['note'] !== ''): ?><p class="note" style="max-width:none"><b>Note:</b> <?= e($o['note']) ?></p><?php endif; ?>
  <?= doc_sign('Accepted by the supplier') ?>
</div>
<div class="tools noprint" style="max-width:860px;margin:14px auto 0">
  <a class="btn ghost" target="_blank" rel="noopener" href="<?= e(wa_href($o['phone'], $wa)) ?>">Send on WhatsApp</a>
<?php if ($o['status'] === 'sent'): ?><a class="btn ghost" href="purchasing.php?tab=bills&sup=<?= (int) $o['supplier_id'] ?>&po=<?= (int) $o['id'] ?>&amt=<?= e($o['total']) ?>&gst=<?= e($o['gst']) ?>">Book the supplier's bill</a><?php endif; ?>
<?php if ($grns && pur_ret_ready()): ?><a class="btn ghost" href="pur_return.php?po=<?= (int) $o['id'] ?>">Return material to the supplier</a><?php endif; ?>
<?php if ($o['status'] === 'sent' && !$grns): ?><?= post_button('purchasing_action.php', array('do' => 'po_reopen', 'id' => $o['id']), 'Back to draft', 'btn ghost', 'Open ' . $o['po_no'] . ' for changes?') ?> <?= post_button('purchasing_action.php', array('do' => 'po_cancel', 'id' => $o['id']), 'Cancel the order', 'btn ghost', 'Cancel ' . $o['po_no'] . '?') ?><?php endif; ?>
</div>

<?php if ($o['status'] === 'sent' && $openQty > 0): ?>
<div class="panel noprint" style="max-width:860px;margin:18px auto 0" id="receive">
  <?= panel_head('Receive goods', 'Enter what came in. Library materials go straight into Stock and purchases. A rate that differs from the Material master asks the super admin before anything changes.') ?>
  <form method="post" action="purchasing_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="grn"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
<?php
        $rr = array();
        foreach ($o['lines'] as $l) {
            $bal = round(max(0, $l['qty'] - $l['received']), 2);
            if ($bal <= 0) {
                continue;
            }
            $rr[] = array(e($l['text']) . ($l['option_id'] ? '' : '<span class="sub">not a library item: recorded here only</span>'), e(qty($l['qty'])) . ' ' . e($l['unit']), e(qty($l['received'])),
                '<input type="number" name="rec[' . (int) $l['id'] . ']" min="0" max="' . e($bal) . '" step="0.01" value="' . e(qty($bal)) . '" style="width:100px" aria-label="Received now">');
        }
        echo tbl(array(array('t' => 'Item'), array('t' => 'Ordered', 'n' => 1), array('t' => 'Received before', 'n' => 1), array('t' => 'Received now')), $rr);
        ?>
    <div class="form" style="max-width:860px;margin-top:12px">
      <div class="f"><label>Received on</label><input type="date" name="grn_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="f"><label>Supplier's invoice or challan no.</label><input name="doc_no" maxlength="60"></div>
      <div class="f"><label>Inward expenses ₹ (freight, loading, unloading)</label><input type="number" name="expenses" min="0" step="0.01" value="0"></div>
      <div class="f full"><label>Note</label><input name="note" maxlength="200"></div>
      <div class="f full"><button class="btn" type="submit">Receive the goods</button></div>
    </div>
  </form>
</div>
<?php endif; ?>

<?php if ($grns): ?>
<div class="panel noprint" style="max-width:860px;margin:18px auto 0">
  <?= panel_head('Goods received', 'Landed cost = purchase price + inward expenses, shared over the lines by value. Final cost = landed cost + ' . qty(setting('mat_final_pct', 5)) . '%.') ?>
<?php
        $fp = (float) setting('mat_final_pct', 5);
        foreach ($grns as $g) {
            $gl = rows('SELECT gl.qty, l.rate, l.unit, l.option_id, l.item_text, l.colour, i.brand, i.name AS item_name, op.label AS opt_label FROM pur_grn_lines gl JOIN pur_order_lines l ON l.id = gl.po_line_id
                        LEFT JOIN lib_item_options op ON op.id = l.option_id LEFT JOIN lib_items i ON i.id = op.item_id WHERE gl.grn_id = ?', array($g['id']));
            $val = 0;
            foreach ($gl as $x) {
                $val += $x['qty'] * $x['rate'];
            }
            $rr = array();
            foreach ($gl as $x) {
                $share = $val > 0 ? $g['expenses'] * ($x['qty'] * $x['rate']) / $val : 0;
                $landed = $x['qty'] > 0 ? $x['rate'] + $share / $x['qty'] : 0;
                $rr[] = array(e($x['option_id'] && $x['item_name'] !== null ? trim($x['brand'] . ' ' . $x['item_name'] . ' · ' . $x['opt_label'] . ($x['colour'] !== '' ? ' · ' . $x['colour'] : '')) : $x['item_text']), e(qty($x['qty'])) . ' ' . e($x['unit']),
                    money($x['rate']), money(round($landed, 2)), '<b>' . money(round($landed * (1 + $fp / 100), 2)) . '</b>');
            }
            echo '<p style="margin:14px 0 6px"><b class="mono">' . e($g['grn_no']) . '</b> · ' . e(d($g['grn_date'])) . ($g['doc_no'] !== '' ? ' · ' . e($g['doc_no']) : '') . ' · inward expenses ' . money($g['expenses']) . ' · ' . e($g['by_name']) . ($g['note'] !== '' ? ' · ' . e($g['note']) : '') . '</p>';
            echo tbl(array(array('t' => 'Item'), array('t' => 'Received', 'n' => 1), array('t' => 'Purchase rate', 'n' => 1), array('t' => 'Landed cost', 'n' => 1), array('t' => 'Final cost', 'n' => 1)), $rr);
        }
        ?>
</div>
<?php endif; ?>
<?php if ($bills): ?>
<div class="panel noprint" style="max-width:860px;margin:18px auto 0">
  <?= panel_head('Supplier bills on this order', '') ?>
<?php
        $rr = array();
        foreach ($bills as $b) {
            $rr[] = array(e($b['bill_no']), e(d($b['bill_date'])), money($b['amount']), money($b['paid']), $b['due'] > 0 ? '<b>' . money($b['due']) . '</b>' . ($b['late'] ? ' ' . pill('Overdue', 'red') : '') : pill('Paid', 'green'));
        }
        echo tbl(array(array('t' => 'Bill'), array('t' => 'Date'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid', 'n' => 1), array('t' => 'Due', 'n' => 1)), $rr);
        ?>
  <div class="tools"><a class="btn ghost" href="purchasing.php?tab=bills">Open Supplier bills</a></div>
</div>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
