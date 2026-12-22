<?php
/** Boxkart · Purchasing · a purchase return: material going back to the supplier against a purchase order, with the debit note */
require __DIR__ . '/includes/init.php';
if (!pur_ready() || !pur_ret_ready()) {
    redirect('purchasing.php?tab=ret');
}
$id = (int) get('id');
$R = $id ? pur_return($id) : null;
if ($id && !$R) {
    flash('err', 'That return was not found.');
    redirect('purchasing.php?tab=ret');
}
$po = !$R && get('po') !== '' ? pur_order((int) get('po')) : null;
$page = array('title' => $R ? $R['ret_no'] : 'New purchase return', 'active' => 'purret');
include __DIR__ . '/includes/header.php';
echo doc_bar('purchasing.php?tab=ret', '← Purchase returns');

if ($R):
    $S = pur_ret_states();
    $rows = array();
    foreach ($R['lines'] as $i => $l) {
        $rows[] = array($i + 1, '<b>' . e($l['text']) . '</b><span class="sub">' . e($l['reason']) . '</span>', e(qty($l['qty'])) . ' ' . e($l['unit']), money($l['rate']), e(qty($l['gst_pct'])) . '%', money($l['amount']));
    }
    $wa = 'Debit note ' . $R['ret_no'] . ' from ' . setting('company_name') . ' dated ' . d($R['ret_date']) . ', against your order ' . $R['po_no'] . ":\n";
    foreach ($R['lines'] as $l) {
        $wa .= '- ' . $l['text'] . ': ' . qty($l['qty']) . ' ' . $l['unit'] . ' · ' . $l['reason'] . "\n";
    }
    $wa .= 'Value ₹' . qty($R['total']) . ' with GST.' . ($R['challan'] !== '' ? ' Our challan ' . $R['challan'] . '.' : '') . ' Please send your credit note or the replacement.'; ?>
<style>.doc .dh .dt{white-space:nowrap;text-align:right}.doc .dh > div:last-child{min-width:230px}</style>
<div class="doc">
  <?= doc_head('DEBIT NOTE · PURCHASE RETURN', array(array('No.', $R['ret_no']), array('Date', d($R['ret_date'])), array('Against', $R['po_no']))) ?>
  <?= doc_party('SUPPLIER', array('company' => $R['sup_name'], 'name' => $R['contact'], 'phone' => $R['phone'], 'address' => $R['address'], 'gstin' => $R['gstin']), array(array('Status', pill($S[$R['status']][0], $S[$R['status']][1])), array('Our challan', e($R['challan'] !== '' ? $R['challan'] : '—')), array('Vehicle', e($R['vehicle'] !== '' ? $R['vehicle'] : '—')), array('Raised by', e($R['by_name'])))) ?>
  <div class="sec">MATERIAL RETURNED</div>
  <?= tbl(array(array('t' => '#'), array('t' => 'Item and reason'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'GST', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $rows) ?>
  <?= kv(array(array('Value before GST', money($R['sub'])), array('GST', money($R['gst'])), array('Debit note total', '<b>' . money($R['total']) . '</b>'))) ?>
<?php if ($R['note'] !== ''): ?><p class="note" style="max-width:none"><b>Note:</b> <?= e($R['note']) ?></p><?php endif; ?>
<?php if ($R['status'] !== 'open'): ?><p class="note" style="max-width:none"><b><?= e($S[$R['status']][0]) ?></b><?= $R['status'] === 'adjusted' && $R['bill_no'] !== null ? ' · bill ' . e($R['bill_no']) : '' ?><?= $R['settle_ref'] !== '' ? ' · ' . e($R['settle_ref']) : '' ?> · <?= e($R['settled_by']) ?>, <?= e(d($R['settled_at'])) ?></p><?php endif; ?>
  <?= doc_sign('Received back by the supplier') ?>
</div>
<div class="tools noprint" style="max-width:860px;margin:14px auto 0">
  <a class="btn ghost" target="_blank" rel="noopener" href="<?= e(wa_href($R['phone'], $wa)) ?>">Send on WhatsApp</a>
  <a class="btn ghost" href="pur_po.php?id=<?= (int) $R['po_id'] ?>">Open <?= e($R['po_no']) ?></a>
</div>
<?php if ($R['status'] === 'open' && is_office()):
        $bills = array_filter(pur_bills('b.supplier_id = ?', array($R['supplier_id'])), function ($b) { return $b['due'] > 0; }); ?>
<div class="panel noprint" style="max-width:860px;margin:18px auto 0">
  <?= sec('HOW DID THE SUPPLIER SETTLE IT?') ?>
  <p class="sub" style="margin:-4px 0 12px">While it is open, this debit note is taken off what Boxkart owes <?= e($R['sup_name']) ?>.</p>
  <form method="post" action="purchasing_action.php" class="form" id="retSet"><?= csrf_field() ?><input type="hidden" name="do" value="ret_settle"><input type="hidden" name="id" value="<?= (int) $R['id'] ?>">
    <div class="f full"><label>Settled by</label><select name="how" required><option value="">Choose…</option><option value="adjusted">Their credit note: set it against one of their bills</option><option value="refunded">They paid the money back</option><option value="replaced">They replaced the material (it comes back into stock)</option></select></div>
    <div class="f full" data-h="adjusted"><label>Bill to reduce</label><select name="bill_id"><option value="">Choose the bill…</option><?php foreach ($bills as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['bill_no'] . ' · ' . d($b['bill_date']) . ' · due ' . money($b['due'])) ?></option><?php endforeach; ?></select><?php if (!$bills): ?><span class="sub">No bill of this supplier has an amount due. Book their bill first, or record a refund.</span><?php endif; ?></div>
    <div class="f" data-h="replaced"><label>Replacement received on</label><input type="date" name="rep_date" value="<?= e(date('Y-m-d')) ?>" min="<?= e($R['ret_date']) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
    <div class="f"><label>Reference <small style="text-transform:none;letter-spacing:0;font-weight:400">credit note no., UTR, or their challan</small></label><input name="ref" maxlength="80"></div>
    <div class="f full"><button class="btn" type="submit">Close the debit note</button></div>
  </form>
  <script>(function () { var f = document.getElementById('retSet'); function s() { f.querySelectorAll('[data-h]').forEach(function (e) { e.style.display = e.dataset.h === f.how.value ? '' : 'none'; }); } f.how.addEventListener('change', s); s(); })();</script>
</div>
<?php endif;

elseif ($po):
    $L = pur_ret_lines($po['id']);
    $any = false;
    $rows = array();
    foreach ($L as $l) {
        $any = $any || $l['can'] > 0;
        $opts = '<option value="">Reason…</option>';
        foreach (pur_ret_reasons() as $x) {
            $opts .= '<option>' . e($x) . '</option>';
        }
        $rows[] = array('<b>' . e($l['text']) . '</b><span class="sub">' . money($l['rate']) . ' a ' . e($l['unit']) . ' · GST ' . e(qty($l['gst_pct'])) . '%</span>', e(qty($l['received'])), $l['returned'] > 0 ? e(qty($l['returned'])) : '—', e(qty($l['stock'])),
            $l['can'] > 0 ? '<input type="number" name="q[' . (int) $l['id'] . ']" min="0" max="' . e($l['can']) . '" step="0.01" style="width:100px" aria-label="Quantity going back"><span class="sub">at most ' . e(qty($l['can'])) . '</span>' : '<span class="sub">nothing to return</span>',
            $l['can'] > 0 ? '<select name="why[' . (int) $l['id'] . ']" aria-label="Reason">' . $opts . '</select>' : '');
    } ?>
<div class="panel" style="max-width:980px;margin:0 auto">
  <?= panel_head('Return material to ' . $po['sup_name'], 'Against ' . $po['po_no'] . '. Posting takes the material out of stock and raises a debit note that reduces what Boxkart owes the supplier. It is not a stock adjustment.') ?>
  <form method="post" action="purchasing_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="ret_save"><input type="hidden" name="id" value="<?= (int) $po['id'] ?>">
  <?= tbl(array(array('t' => 'Material received on this order', 'w' => 1), array('t' => 'Received', 'n' => 1), array('t' => 'Returned', 'n' => 1), array('t' => 'In stock', 'n' => 1), array('t' => 'Going back'), array('t' => 'Reason')), $rows, null, 'No library material has been received on this order yet.') ?>
<?php if ($any): ?>
  <div class="form" style="max-width:860px;margin-top:16px">
    <div class="f"><label>Date it left</label><input type="date" name="ret_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>Our challan no.</label><input name="challan" maxlength="60"></div>
    <div class="f"><label>Vehicle</label><input name="vehicle" maxlength="40"></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="200"></div>
    <div class="f full"><button class="btn" type="submit" onclick="return confirm('Post this return? The material leaves stock now and a debit note is raised.')">Post the return and raise the debit note</button></div>
  </div>
<?php else: ?><p class="sub" style="margin-top:12px">A line can go back only while the material is still in stock, and only up to what was received.</p><?php endif; ?>
  </form>
</div>
<?php else:
    // choose the purchase order: those with something received
    $r = array();
    $h = array();
    foreach (pur_orders_list() as $o) {
        if ($o['q_got'] > 0) {
            $r[] = array('<span class="mono">' . e($o['po_no']) . '</span>', e(d($o['po_date'])), '<b>' . e($o['sup_name']) . '</b>', e(qty($o['q_got'])) . ' of ' . e(qty($o['q_ord'])), pur_state_pill($o['state_now']));
            $h[] = 'pur_return.php?po=' . (int) $o['id'];
        }
    } ?>
<div class="panel" style="max-width:980px;margin:0 auto">
  <?= panel_head('New purchase return', 'Choose the purchase order the material came on. The supplier and the rates are taken from it.', search_box('Search number or supplier')) ?>
  <?= tbl(array(array('t' => 'PO no.'), array('t' => 'Date'), array('t' => 'Supplier'), array('t' => 'Received', 'n' => 1), array('t' => 'Status')), $r, $h, 'No purchase order has goods received yet.') ?>
</div>
<?php endif;
include __DIR__ . '/includes/footer.php';
