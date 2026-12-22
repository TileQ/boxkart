<?php
/** Boxkart · Orders · one order: what was ordered, money, the next step, and everything that happened */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$r = orders_list('AND o.id = ?' . order_scope(), array($id));
if (!$r) {
    flash('err', 'That order was not found.');
    redirect('orders.php');
}
$o = $r[0];
$ch = order_channels();
$st = order_stages();
$lines = rows('SELECT * FROM order_lines WHERE order_id = ? ORDER BY sort_order, id', array($id));
$pays = rows('SELECT * FROM order_payments WHERE order_id = ? ORDER BY id DESC', array($id));
$logs = rows('SELECT * FROM order_logs WHERE order_id = ? ORDER BY id DESC', array($id));
$office = is_office();
$adv_short = max(0, $o['advance'] - $o['paid']);
$bal = max(0, $o['total'] - $o['paid']);
$open = !in_array($o['stage'], array('done', 'cancelled'), true);
$page = array('title' => $o['order_no'], 'crumb' => 'Orders', 'active' => 'orders');
if (get('csv') === 'cutlist') {
    // the client's panel list as a spreadsheet for the cutting desk
    list($__ej, $__mats, $__rows, $__np) = order_cut_rows($o);
    if ($__ej) {
        $__csv = array();
        foreach ($__rows as $__r) {
            $__csv[] = array_map(function ($x) { return html_entity_decode((string) $x, ENT_QUOTES, 'UTF-8'); }, $__r);
        }
        csv_download('cutlist-' . $o['order_no'] . '.csv', array('Panel', 'Board', 'Length mm', 'Width mm', 'Qty', 'Edge band mm (L1 / L2 / W1 / W2)', 'Grain'), $__csv);
        exit;
    }
}
include __DIR__ . '/includes/header.php';
echo cmat_note_html('order', (int) $o['id']);

// material the store issued to this order (Material issue slips), for logins that may open the store
if (function_exists('mm_ready') && mm_ready() && can_open('stock_issue.php')) {
    $__mc = mm_order_cost('AND order_id = ?', array($o['id']));
    $__mc = isset($__mc[$o['id']]) ? $__mc[$o['id']] : null;
    if ($__mc || in_array($o['stage'], array('design', 'prod', 'signoff', 'dispatch'), true)) {
        echo '<div class="flash" style="background:#F4F5F1;border:1px solid var(--line);color:var(--ink)"><b>Material from the store:</b> ' . ($__mc ? money($__mc['net']) . ' at purchase rates on ' . $__mc['slips'] . ' slip' . ($__mc['slips'] === 1 ? '' : 's') . ($__mc['returned'] > 0 ? ' (' . money($__mc['issued']) . ' issued, ' . money($__mc['returned']) . ' returned)' : '') : 'nothing issued yet') . '.'
            . (in_array($o['stage'], array('design', 'prod', 'signoff', 'dispatch'), true) ? ' <a href="stock_issue.php?new=issue&order=' . (int) $o['id'] . '">New issue slip</a>' : '') . ' · <a href="stock_issue.php?q=' . rawurlencode($o['order_no']) . '">Slips</a></div>';
    }
    $__lb = lab_job('order', $o['id']);
    if ($__lb['n']) {
        echo '<div class="flash" style="background:#F4F5F1;border:1px solid var(--line);color:var(--ink)"><b>Site labour:</b> ' . e(att_hm($__lb['h'])) . ' on site over ' . (int) $__lb['n'] . ' check-in' . ($__lb['n'] === 1 ? '' : 's') . (!can_open('labour.php') ? '' : ($__lb['cost'] > 0 ? ' · ' . money($__lb['cost']) . ($__lb['unrated'] ? ' (some hours have no rate yet)' : '') : ' · no hourly rate set yet'))
            . (can_open('labour.php') ? ' · <a href="labour.php?p=month">Site labour</a>' : '') . '</div>';
    }
}
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($o['order_no']) ?> · <?= e($o['company']) ?></h2>
      <p class="note"><?= e($ch[$o['channel']]) ?><?= $o['source'] === 'portal' ? ' · ' . pill('Sent from the client portal', 'blue') : '' ?> · <?= d($o['order_date']) ?><?= $o['title'] !== '' ? ' · ' . e($o['title']) : '' ?> · <a href="client_view.php?id=<?= (int) $o['client_id'] ?>" style="color:var(--green-dark);font-weight:600"><?= e($o['client_no']) ?></a></p></div>
    <div class="tools"><a class="btn ghost" href="orders.php">← Orders</a>
<?php
$__co = setting('company_name', BRAND);
$__adv = round($o['total'] * $o['advance_pct'] / 100);
$__wa = $o['stage'] === 'confirm' && $o['qf_state'] === 'estimate' ? $__co . ': estimation ' . $o['est_no'] . ' for ' . $o['order_no'] . ' is in your Boxkart login: ' . money($o['total']) . '. Please accept it or ask for a revision.'
    : ($o['stage'] === 'confirm' && $o['qf_state'] === 'quoted' ? $__co . ': quotation ' . $o['qt_no'] . ' for ' . $o['order_no'] . ' is in your Boxkart login: ' . money($o['total']) . '. Please approve it to confirm the order.'
    : ($o['stage'] === 'pay' ? $__co . ': your order ' . $o['order_no'] . ' is approved. The proforma invoice is in your Boxkart login.' . ($o['due'] > 0.5 ? ' Advance of ' . money($o['due']) . ' is due to start production.' : '')
    : ($o['stage'] === 'transit' ? $__co . ': your order ' . $o['order_no'] . ' is on the way' . ($o['vehicle_no'] !== '' && $o['vehicle_no'] !== null ? ' in ' . $o['vehicle_no'] : '') . '. Please keep the site ready to receive it.'
    : ($o['stage'] === 'dispatch' ? $__co . ': your order ' . $o['order_no'] . ' is made and packed. Please confirm in your Boxkart login that the site is ready.' : ''))));
if ($office && $__wa !== '' && preg_match('/^[6-9]\d{9}$/', preg_replace('/^91(?=\d{10}$)/', '', preg_replace('/\D/', '', (string) $o['client_phone'])))): ?><a class="btn ghost" target="_blank" rel="noopener" href="<?= e(wa_href($o['client_phone'], $__wa)) ?>" title="Opens WhatsApp with the message written; you press send">WhatsApp the client</a><?php endif; ?>
<?php if ($office && $o['stage'] === 'confirm'): ?><a class="btn ghost" href="order_form.php?id=<?= $id ?>">Edit</a><?php endif; ?>
<?php if (in_array($o['stage'], array('prod', 'signoff', 'dispatch', 'transit', 'done'), true) && can_open('prod_order.php')): ?><a class="btn ghost" href="prod_order.php?id=<?= $id ?>">Pieces</a><?php endif; ?>
<?php if ($office && !in_array($o['stage'], array('confirm', 'cancelled'), true) && can_open('com_edit.php')): ?><a class="btn ghost" href="com_edit.php?kind=i&order=<?= $id ?>">Create GST invoice</a><?php endif; ?>
<?php if (in_array($o['stage'], array('dispatch', 'transit', 'done'), true) && can_open('fx_order_form.php')): ?><a class="btn ghost" href="fx_order_form.php?order=<?= $id ?>">Book installation</a><?php endif; ?></div>
  </div>
  <div class="steps" style="margin-top:14px">
<?php $seq = array_keys($st);
$pos = array_search($o['stage'], $seq);
foreach ($st as $k => $s):
    if ($k === 'cancelled') {
        continue;
    } ?>
    <span class="stp <?= $o['stage'] === 'cancelled' ? '' : (array_search($k, $seq) < $pos ? 'done' : ($k === $o['stage'] ? 'now' : '')) ?>"><?= e($s[0]) ?></span>
<?php endforeach;
if ($o['stage'] === 'cancelled'): ?><span class="stp lost">Cancelled</span><?php endif; ?>
  </div>
  <?= stats(array(array('Order total', money($o['total'])), array('Advance ' . qty($o['advance_pct']) . '%', money($o['advance'])), array('Received', money($o['paid'])), array('Balance', money($bal)), array('Being checked', money($o['checking'])))) ?>

  <div class="grid2" style="margin-top:16px">
    <div>
      <?= sec('NEXT STEP') ?>
      <p style="font-size:15px;font-weight:600;margin-bottom:12px"><?= order_pill($o['stage']) ?> &nbsp;<?= e($st[$o['stage']][2]) ?></p>
<?php if ($o['stage'] === 'cancelled'): ?>
      <p class="note">Cancelled on <?= d($o['cancelled_at']) ?>: <?= e($o['cancel_reason']) ?></p>
<?php endif; ?>
<?php if ($o['stage'] === 'confirm' && order_can('approve')): ?>
<?php if ($o['qf_state'] === ''): ?>
      <?= post_button('order_action.php', array('do' => 'approve', 'id' => $id), 'Approve the order', 'btn', $lines ? '' : '') ?>
<?php endif; ?>
<?php elseif ($o['stage'] === 'pay' && order_can('to_prod')): ?>
      <form method="post" action="order_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="to_prod"><input type="hidden" name="id" value="<?= $id ?>">
<?php if ($adv_short > 0.5): ?>
        <div class="flash warn" style="margin-bottom:12px">The advance is short by <?= money($adv_short) ?>. Record and confirm the payment, or give a reason to start without it.</div>
        <div class="f" style="margin-bottom:12px"><label>Reason to start without the full advance</label><input name="reason" maxlength="200" required placeholder="Approved by the owner on phone"></div>
<?php endif; ?>
        <button class="btn" type="submit">Send to the design check</button></form>
<?php elseif ($o['stage'] === 'design'): ?>
<?php if ($o['design_query'] !== ''): ?>
      <div class="flash warn" style="margin-bottom:12px">Production design asks: <b><?= e($o['design_query']) ?></b></div>
<?php if ($office): ?><form method="post" action="order_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="answer"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="f" style="margin-bottom:12px"><label>Answer for production design</label><input name="answer" maxlength="300" required></div><button class="btn" type="submit">Send the answer</button></form><?php endif; ?>
<?php endif; ?>
<?php if (can_open('design_check.php')): ?><a class="btn<?= $o['design_query'] !== '' ? ' ghost' : '' ?>" href="design_check.php?id=<?= $id ?>" style="margin-top:8px;display:inline-block">Open the design check</a><?php elseif ($o['design_query'] === ''): ?><p class="note">Production design is checking this order.</p><?php endif; ?>
<?php elseif ($o['stage'] === 'signoff'): ?>
<?php if (order_can('signoff')): ?><?= post_button('order_action.php', array('do' => 'signoff', 'id' => $id), 'Production complete: sign off', 'btn') ?><?php else: ?><p class="note">The factory supervisor signs this off.</p><?php endif; ?>
<?php elseif ($o['stage'] === 'prod' && order_can('ready')): ?>
      <?= post_button('order_action.php', array('do' => 'ready', 'id' => $id), 'Made and packed: ready to dispatch', 'btn') ?>
<?php elseif ($o['stage'] === 'dispatch' && order_can('dispatch')): ?>
      <form method="post" action="order_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="dispatch"><input type="hidden" name="id" value="<?= $id ?>">
<?php if ($bal > 0.5): ?><div class="flash warn" style="margin-bottom:12px">The balance of <?= money($bal) ?> is not in yet. Give a reason to load without it.</div>
        <div class="f" style="margin-bottom:12px"><label>Reason to dispatch before the balance</label><input name="reason" maxlength="200" required></div><?php endif; ?>
        <div class="form"><?= f_input('vehicle_no', 'Vehicle no.', '', array('required' => 1, 'maxlength' => 30, 'placeholder' => 'TN 37 AB 1234')) ?><?= f_input('driver', 'Driver and phone', '', array('maxlength' => 80)) ?></div>
        <div class="tools" style="margin-top:12px"><button class="btn" type="submit">Dispatch</button></div></form>
<?php elseif ($o['stage'] === 'transit' && order_can('deliver')): ?>
      <p class="note" style="margin-bottom:12px">Vehicle <?= e($o['vehicle_no']) ?><?= $o['driver'] !== '' ? ' · ' . e($o['driver']) : '' ?> · left <?= d($o['dispatched_at']) ?></p>
      <?= post_button('order_action.php', array('do' => 'deliver', 'id' => $id), 'Mark delivered', 'btn') ?>
<?php elseif ($open): ?>
      <p class="note">This step is done by another team.</p>
<?php endif; ?>
<?php if ($office && in_array($o['stage'], array('confirm', 'pay', 'design', 'prod', 'signoff', 'dispatch'), true)): ?>
      <details style="margin-top:18px"><summary style="cursor:pointer;color:#ab322d;font-weight:600;font-size:13.5px">Cancel this order</summary>
        <form method="post" action="order_action.php" style="margin-top:10px" data-confirm="Cancel this order?"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="f"><label>Reason</label><input name="reason" maxlength="250" required></div>
          <div class="tools" style="margin-top:10px"><button class="mini danger" type="submit">Cancel the order</button></div></form></details>
<?php endif; ?>
    </div>
    <div>
      <?= sec('ORDER') ?>
      <?= kv(array(array('Needed by', $o['need_by'] ? d($o['need_by']) : '—'), array('Delivery address', e($o['site_address'] !== '' ? $o['site_address'] : '—')), array('Note', e($o['note'] !== '' ? $o['note'] : '—')),
          array('Approved', $o['approved_at'] ? d($o['approved_at']) : '—'), array('Design check', $o['design_at'] ? d($o['design_at']) . ' · ' . e($o['design_by']) : '—'), array('In production', $o['prod_at'] ? d($o['prod_at']) : '—'), array('Supervisor sign-off', $o['signoff_at'] ? d($o['signoff_at']) . ' · ' . e($o['signoff_by']) : '—'),
          array('Dispatched', $o['dispatched_at'] ? d($o['dispatched_at']) . ' · ' . e($o['vehicle_no']) : '—'), array('Delivered', $o['delivered_at'] ? d($o['delivered_at']) : '—'))) ?>
    </div>
  </div>

  <?= sec('WHAT IS ORDERED') ?>
<?php
$out = array();
foreach ($lines as $l) {
    $out[] = array(e($l['description']) . ($l['box_id'] ? '<span class="sub"><a href="box_view.php?id=' . (int) $l['box_id'] . '" style="color:var(--green-dark)">Box list</a></span>' : ''), qty($l['qty']) . ' ' . e($l['unit']), money($l['rate']), $l['disc_pct'] > 0 ? qty($l['disc_pct']) . '%' : '—', '<b>' . money($l['amount']) . '</b>');
}
$out[] = array('<b>Sub-total</b>', '', '', '', '<b>' . money($o['sub_total']) . '</b>');
$out[] = array('GST ' . qty($o['gst_pct']) . '%', '', '', '', money($o['gst_amount']));
$out[] = array('<b>Total</b>', '', '', '', '<b>' . money($o['total']) . '</b>');
echo tbl(array(array('t' => 'Description'), array('t' => 'Qty'), array('t' => 'Rate', 'n' => 1), array('t' => 'Disc'), array('t' => 'Amount', 'n' => 1)), $out);
?>

<?php $__files = rows('SELECT * FROM order_files WHERE order_id = ? ORDER BY id', array($id));
if ($__files): ?>
  <?= sec('FILES FROM THE CLIENT') ?>
  <div class="tools"><?php foreach ($__files as $__f): ?><a class="mini" href="order_file.php?id=<?= (int) $__f['id'] ?>"><?= e($__f['name']) ?> · <?= (int) $__f['size_kb'] ?> KB</a><?php endforeach; ?></div>
<?php endif; ?>
<?php list($__ej, $__mats, $__rows, $__np) = order_cut_rows($o);
if ($__ej): ?>
  <?= sec('CUTLIST FROM THE CLIENT') ?>
  <div class="callout" style="border-style:solid"><b><?= $__np ?> panels</b> on <?= count($__mats) ?> board<?= count($__mats) === 1 ? '' : 's' ?> · kerf <?= (int) (isset($__ej['cut']['kerf']) ? $__ej['cut']['kerf'] : 0) ?> mm · trim <?= (int) (isset($__ej['cut']['trim']) ? $__ej['cut']['trim'] : 0) ?> mm · <?= isset($__ej['cut']['deliv']) && $__ej['cut']['deliv'] === 'pickup' ? 'client collects from the factory' : 'deliver to site' ?>
    <a class="mini" style="margin-left:10px" href="order_view.php?id=<?= $id ?>&amp;csv=cutlist">Download as CSV</a>
    <?php foreach ($__mats as $__m): ?><div class="sub">Board: <?= e($__m) ?> mm</div><?php endforeach; ?></div>
  <?= tbl(array(array('t' => 'Panel', 'w' => 1), array('t' => 'Board', 'w' => 1), array('t' => 'Length', 'n' => 1), array('t' => 'Width', 'n' => 1), array('t' => 'Qty', 'n' => 1), array('t' => 'Edge band'), array('t' => 'Grain')), array_slice($__rows, 0, 300)) ?>
<?php endif; ?>
<?php if ($o['cancel_req_at'] && $o['stage'] !== 'cancelled'): ?>
  <div class="flash warn"><b>The client asks to cancel this order</b> · <?= d($o['cancel_req_at']) ?>. Use Cancel the order below if cutting has not started, or write to the client.</div>
<?php endif; ?>
<?php $__cg = row("SELECT * FROM order_changes WHERE order_id = ? ORDER BY id DESC LIMIT 1", array($id));
if ($__cg):
    $__sl = rows("SELECT * FROM order_lines WHERE order_id = ? AND price_src = 'studio' ORDER BY sort_order, id", array($id)); ?>
  <?= sec('CHANGE ASKED BY THE CLIENT') ?>
  <div class="<?= $__cg['status'] === 'open' ? 'flash warn' : 'callout' ?>" style="<?= $__cg['status'] === 'open' ? '' : 'border-style:solid' ?>"><b><?= $__cg['status'] === 'open' ? 'Waiting for your answer' : ($__cg['status'] === 'agreed' ? 'Agreed' : 'Declined') ?></b> · asked <?= d($__cg['created_at']) ?> by <?= e($__cg['by_name']) ?><?= $__cg['note'] !== '' ? ' · “' . e($__cg['note']) . '”' : '' ?><?= $__cg['status'] !== 'open' && $__cg['answer'] !== '' ? ' · Answer: ' . e($__cg['answer']) : '' ?>
<?php $__it = json_decode((string) $__cg['items_json'], true) ?: array();
    if ($__it && $__cg['status'] === 'open'):
        $__rows = array();
        foreach ($__it as $__c) {
            $__l = isset($__sl[(int) $__c['i']]) ? $__sl[(int) $__c['i']] : null;
            if ($__l) {
                $__rows[] = array(e($__l['sku']), (int) $__l['h'] . ' × ' . (int) $__l['w'] . ' × ' . (int) $__l['d'] . ' · qty ' . qty($__l['qty']) . ' · ' . money($__l['rate']),
                    (int) $__c['qty'] <= 0 ? '<b>Remove the line</b>' : '<b>' . (int) $__c['H'] . ' × ' . (int) $__c['W'] . ' × ' . (int) $__c['D'] . ' · qty ' . (int) $__c['qty'] . ' · ' . money($__c['unit']) . '</b>');
            }
        }
        echo tbl(array(array('t' => 'Line'), array('t' => 'Now (H × W × D)'), array('t' => 'Asked')), $__rows);
        if ($__cg['new_total'] > 0) {
            echo '<p class="note" style="max-width:none">New total the client saw: ' . money($__cg['new_total']) . ' (list prices, before the trade discount). The new rates come from the client\'s page: check them before you agree.</p>';
        }
    endif; ?>
<?php if ($__cg['status'] === 'open' && order_can('office')): ?>
    <form method="post" action="order_action.php" class="tools" style="margin-top:10px;align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="do" value="chg_answer"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="chg" value="<?= (int) $__cg['id'] ?>">
      <label class="fld" style="flex:1;min-width:240px"><span>Note to the client (needed to decline)</span><input type="text" name="note" maxlength="500"></label>
      <button class="btn" type="submit" name="answer" value="agree">Agree and change the order</button><button class="btn ghost" type="submit" name="answer" value="decline">Decline</button></form>
<?php endif; ?></div>
<?php endif; ?>
<?php if ($o['qf_state'] !== ''):
    $__qf = qf_states();
    $__q = $__qf[$o['qf_state']];
    $__rev = rows('SELECT * FROM order_revisions WHERE order_id = ? ORDER BY id DESC', array($id)); ?>
  <?= sec('QUOTATION STEPS') ?>
  <div class="callout" style="border-style:solid"><?= pill($__q[0], $__q[1]) ?> <b style="margin-left:6px"><?= e($__q[2]) ?></b>
  <?= kv(array_filter(array(
      array('Estimation', $o['est_no'] !== '' ? e($o['est_no']) . ' · ' . money($o['est_amount']) . ' · valid until ' . d($o['est_valid']) : '—'),
      array('Quotation', $o['qt_no'] !== '' ? e($o['qt_no']) . ' · valid until ' . d($o['qt_valid']) : '—'),
      array('Site', e($o['site_address']) . ($o['site_pincode'] !== '' ? ' · ' . e($o['site_pincode']) : '')),
      array('Delivery charge', money($o['delivery_amount']) . ($o['delivery_note'] !== '' ? ' · ' . e($o['delivery_note']) : '')),
      array('GST', $o['gst_intra'] ? 'CGST ' . money($o['cgst']) . ' + SGST ' . money($o['sgst']) : 'IGST ' . money($o['igst'])),
      $o['po_no'] !== '' ? array('Client PO', e($o['po_no'])) : null,
      $o['contact_name'] . $o['contact_phone'] !== '' ? array('Site contact', e(trim($o['contact_name'] . ' ' . $o['contact_phone']))) : null,
      $o['bill_address'] !== '' ? array('Bill to', e($o['bill_address']) . ($o['bill_gstin'] !== '' ? ' · GSTIN ' . e($o['bill_gstin']) : '')) : null,
      $o['spec_name'] !== '' ? array('Project specification', e($o['spec_name'])) : null,
      $o['client_ok_at'] ? array('Approved by the client', d($o['client_ok_at']) . ' · ' . e($o['client_ok_by'])) : null))) ?>
<?php foreach ($__rev as $__r): ?><p class="note" style="max-width:none;margin:6px 0 0"><b>Revision <?= (int) $__r['rev_no'] ?> asked<?= $__r['on_est'] !== '' ? ' on ' . e($__r['on_est']) : '' ?></b> · <?= d($__r['created_at']) ?> · <?= e($__r['by_name']) ?>: <?= e($__r['message']) ?></p><?php endforeach; ?>
<?php if ($o['stage'] === 'confirm' && order_can('office') && in_array($o['qf_state'], array('review', 'revise'), true)): ?>
    <div class="tools" style="margin-top:12px"><a class="btn ghost" href="order_quote.php?id=<?= $id ?>">Build the quote with Box Units</a><a class="mini" href="order_form.php?id=<?= $id ?>">or type the lines</a></div>
    <form method="post" action="order_action.php" class="tools" style="margin-top:12px;align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="do" value="estimate"><input type="hidden" name="id" value="<?= $id ?>">
      <label class="fld" style="width:150px"><span>Delivery charge ₹</span><input type="number" name="delivery_amount" step="0.01" min="0" value="<?= e($o['delivery_amount']) ?>"></label>
      <label class="fld" style="width:130px"><span>Valid for (days)</span><input type="number" name="valid_days" min="1" max="90" value="15"></label>
      <button class="btn" type="submit"><?= $o['est_rev'] ? 'Send the revised estimation' : 'Send the estimation' ?></button></form>
<?php elseif ($o['stage'] === 'confirm' && order_can('office') && $o['qf_state'] === 'accepted'): ?>
    <form method="post" action="order_action.php" class="tools" style="margin-top:12px;align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="do" value="quotation"><input type="hidden" name="id" value="<?= $id ?>">
      <label class="fld" style="width:130px"><span>Valid for (days)</span><input type="number" name="valid_days" min="1" max="90" value="15"></label>
      <button class="btn" type="submit">Send the quotation</button></form>
<?php endif; ?></div>
<?php endif; ?>
<?php $__st = row("SELECT COUNT(*) AS n, SUM(price_checked = 0) AS todo FROM order_lines WHERE order_id = ? AND price_src = 'studio'", array($id));
if ($__st && $__st['n']): ?>
  <?= sec('BOXES FROM THE CLIENT\'S BOX STUDIO') ?>
  <div class="<?= $__st['todo'] ? 'flash warn' : 'callout' ?>" id="stChk" style="<?= $__st['todo'] ? '' : 'border-style:solid' ?>"><b><?= (int) $__st['n'] ?> line<?= $__st['n'] == 1 ? '' : 's' ?></b> on this order <?= $__st['n'] == 1 ? 'was' : 'were' ?> set in the box studio with <?= $__st['n'] == 1 ? 'its' : 'their' ?> own specification. <?= $__st['todo'] ? 'The price came from the client\'s browser, so it must be checked before the order is approved.' : 'The prices were checked with the pricing engine.' ?>
<?php if ($o['stage'] === 'confirm' && order_can('office')): ?><div class="tools" style="margin-top:10px"><button class="mini go" type="button" id="stChkGo"><?= $__st['todo'] ? 'Check the studio prices' : 'Check again' ?></button><span class="note" id="stChkMsg"></span></div><?php endif; ?></div>
<?php if ($o['stage'] === 'confirm' && order_can('office')): ?>
  <script>
  document.getElementById('stChkGo').addEventListener('click', function () {
    var btn = this, msg = document.getElementById('stChkMsg'); btn.disabled = true; msg.textContent = 'Starting the pricing engine…';
    function fail(m) { msg.textContent = 'Stopped: ' + m; btn.disabled = false; }
    fetch('order_check.php?id=<?= $id ?>', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (data) {
      try { localStorage.setItem('b360-costing-v1', JSON.stringify(data.cost)); } catch (e) {}
      try { if (data.cat && data.cat.uxr) localStorage.setItem('b360-unit-rates-v1', JSON.stringify(data.cat.uxr)); else localStorage.removeItem('b360-unit-rates-v1'); } catch (e) {}
      var fr = document.createElement('iframe'); fr.style.cssText = 'position:absolute;width:1px;height:1px;left:-9999px;border:0'; fr.src = 'assets/engine/e.php?raw=1&t=' + Date.now(); document.body.appendChild(fr);
      var n = 0; (function wait() {
        var ok = false; try { ok = fr.contentWindow.B360Studio && fr.contentWindow.B360Studio.ready(); } catch (e) {}
        if (!ok) { if (++n > 200) return fail('the pricing engine did not start.'); return setTimeout(wait, 250); }
        var out = [];
        try { fr.contentWindow.B360Studio.catalog(data.cat); data.lines.forEach(function (l) { var u = fr.contentWindow.__ev("(function(l){var p=PRODUCTS.filter(function(x){return x.code===l.code})[0];if(!p)return 0;return priceDetail(p,l.cfg,l.spec,S.rates).unit;})(" + JSON.stringify(l) + ")"); if (u > 0) out.push({ id: l.id, unit: u }); }); } catch (e) { return fail(String(e)); }
        fr.remove();
        var b = new URLSearchParams(); b.append('_csrf', <?= json_encode(csrf_token()) ?>); b.append('id', '<?= $id ?>'); b.append('rows', JSON.stringify(out));
        fetch('order_check.php', { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); }).then(function (j) { if (!j.ok) return fail(j.msg || 'not saved'); msg.textContent = j.n + ' checked' + (j.fixed.length ? ', ' + j.fixed.length + ' corrected' : ', all correct') + '. Reloading…'; setTimeout(function () { location.reload(); }, 900); }).catch(function () { fail('not saved.'); });
      })();
    }).catch(function () { fail('could not read the order.'); });
  });
  </script>
<?php endif; endif; ?>
<?php if ($__sp = spec_rows($o['spec_json'])): ?>
  <?= sec('MATERIAL SPECIFICATION FROM THE CLIENT') ?>
  <div class="box"><?= kv($__sp) ?></div>
<?php endif;
$__jobs = rows('SELECT j.id, j.job_no, j.status, j.title, COALESCE(p.name, u.name) AS who, s.status AS sv FROM partner_jobs j LEFT JOIN partners p ON p.id = j.partner_id LEFT JOIN users u ON u.id = j.user_id LEFT JOIN site_surveys s ON s.job_id = j.id WHERE j.order_id = ? ORDER BY j.id', array($id));
if ($__jobs || (in_array($o['channel'], array('m2d', 'drawing', 'room'), true) && in_array($o['stage'], array('confirm', 'pay'), true) && can_open('partner_jobs.php'))): ?>
  <?= sec('SITE VISIT AND DESIGN WORK') ?>
  <div class="tools"><?php $__ps = pjob_statuses();
    foreach ($__jobs as $__j): ?><span style="font-size:14px"><b><?= e($__j['job_no']) ?></b> · <?= e($__j['who']) ?> · <?= pill($__ps[$__j['status']][0], $__ps[$__j['status']][1]) ?><?php if ($__j['sv'] && can_open('survey.php')): ?> <a class="mini" href="survey.php?job=<?= (int) $__j['id'] ?>">Site measurement</a><?php endif; ?></span><?php endforeach; ?>
<?php if ($open && can_open('partner_jobs.php')): ?><a class="mini go" href="partner_jobs.php?new=1&order=<?= $id ?>">Assign a site visit or design work</a><?php endif; ?></div>
<?php endif; ?>
  <?= sec('PAYMENTS') ?>
<?php if (order_can('pay') && $o['stage'] !== 'confirm'): ?>
  <form method="post" action="order_action.php" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="payment"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form" style="grid-template-columns:repeat(5,1fr) auto;align-items:end">
      <?= f_select('kind', 'Type', array('receipt' => 'Receipt', 'refund' => 'Refund'), 'receipt', array('assoc' => 1)) ?>
      <?= f_input('amount', 'Amount ₹', $o['due'] > 0 ? (float) $o['due'] : '', array('type' => 'number', 'min' => 1, 'step' => 'any', 'required' => 1)) ?>
      <?= f_select('mode', 'Paid by', array('Bank transfer', 'UPI', 'Cheque', 'Cash', 'Card'), 'Bank transfer') ?>
      <?= f_input('ref_no', 'Reference / UTR', '', array('maxlength' => 60)) ?>
      <?= f_input('pay_date', 'Date', today(), array('type' => 'date', 'required' => 1, 'max' => today())) ?>
      <div class="f"><button class="btn ghost" type="submit">Record</button></div>
    </div>
    <p class="note" style="margin-top:8px">A receipt counts only after it is checked with the bank. Cash counts at once.</p>
  </form>
<?php endif;
$out = array();
foreach ($pays as $p) {
    $act = '—';
    if (order_can('pay') && $p['status'] === 'To check') {
        $act = post_button('order_action.php', array('do' => 'pay_check', 'pid' => $p['id'], 'ok' => 1), 'In the bank', 'mini go') . ' ' . post_button('order_action.php', array('do' => 'pay_check', 'pid' => $p['id'], 'ok' => 0), 'Not received', 'mini', 'Mark this payment as not received?');
    }
    $out[] = array(d($p['pay_date']), $p['kind'] === 'refund' ? pill('Refund', 'purple') : 'Receipt', '<b>' . money($p['amount']) . '</b>', e($p['mode']) . ($p['ref_no'] !== '' ? '<span class="sub">' . e($p['ref_no']) . '</span>' : ''),
        pill($p['status'], $p['status'] === 'Confirmed' ? 'green' : ($p['status'] === 'To check' ? 'amber' : 'red')) . ($p['checked_by'] !== '' ? '<span class="sub">' . e($p['checked_by']) . '</span>' : ''), $act);
}
echo tbl(array(array('t' => 'Date'), array('t' => 'Type'), array('t' => 'Amount', 'n' => 1), array('t' => 'Paid by'), array('t' => 'Status'), array('t' => '')), $out, null, $o['stage'] === 'confirm' ? 'Payments are recorded after the order is approved.' : 'No payment recorded yet.');

echo sec('WHAT HAPPENED');
$out = array();
foreach ($logs as $g) {
    $out[] = array(d($g['logged_at']) . '<span class="sub">' . e(date('H:i', strtotime($g['logged_at']))) . '</span>', e($g['note']), e($g['by_name']));
}
echo tbl(array(array('t' => 'When'), array('t' => 'What'), array('t' => 'By')), $out);
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
