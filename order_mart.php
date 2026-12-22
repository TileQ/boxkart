<?php
/** Boxkart · Orders · Material orders: order requests sent by clients from Material Mart. Confirm the total, set the status and reply to the client. */
require __DIR__ . '/includes/init.php';

if (!order_can('office')) {
    flash('err', 'Material orders are handled by the office.');
    redirect('dashboard.php');
}
$states = mart_states();
if (is_post()) {
    $o = row('SELECT * FROM mart_orders WHERE id = ?', array((int) post('id')));
    $st = post('status');
    if (!$o || !isset($states[$st])) {
        flash('err', 'That order could not be read.');
        redirect('order_mart.php');
    }
    $quote = trim(post('quote')) === '' ? null : max(0, min(99999999, round(num(post('quote')), 2)));
    $reply = mb_substr(trim(post('reply')), 0, 160);
    q('UPDATE mart_orders SET quote = ?, status = ?, reply = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($quote, $st, $reply, $USER ? $USER['name'] : '', $o['id']));
    log_activity('Material order ' . $o['order_no'] . ': ' . $states[$st] . ($quote !== null ? ', total ' . money($quote) : ''), 'Material orders');
    flash('ok', $o['order_no'] . ' saved. The client sees the status' . ($quote !== null ? ', the total' : '') . ($reply !== '' ? ' and your reply' : '') . ' in Material Mart.');
    redirect('order_mart.php' . (get('st') !== '' ? '?st=' . urlencode(get('st')) : ''));
}
$f = isset($states[get('st')]) ? get('st') : '';
$list = rows('SELECT o.*, c.company, c.phone AS cphone FROM mart_orders o JOIN jw_clients c ON c.id = o.client_id' . ($f !== '' ? ' WHERE o.status = ?' : '') . ' ORDER BY o.id DESC LIMIT 300', $f !== '' ? array($f) : array());
$cnt = pairs('SELECT status, COUNT(*) FROM mart_orders GROUP BY status');
$n = function ($k) use ($cnt) { return isset($cnt[$k]) ? (int) $cnt[$k] : 0; };

$page = array('title' => 'Material orders', 'crumb' => 'Orders', 'active' => 'mmord');
include __DIR__ . '/includes/header.php';
echo panel_head('Material orders', 'Order requests from Material Mart: confirm the price and stock, set the status and reply to the client.');
echo stats(array(array('To price or confirm', $n('received'), $n('received') ? 'warn' : ''), array('Price confirmed', $n('quoted')), array('Confirmed', $n('confirmed')), array('Dispatched', $n('dispatched')), array('Delivered', $n('delivered'))));
echo '<div class="tools"><a class="mini' . ($f === '' ? ' on' : '') . '" href="order_mart.php">All</a>';
foreach ($states as $k => $t) {
    echo '<a class="mini' . ($f === $k ? ' on' : '') . '" href="order_mart.php?st=' . e($k) . '">' . e($t) . ' ' . $n($k) . '</a>';
}
echo '</div>';
if (!$list) {
    echo '<p class="note">No Material Mart orders' . ($f !== '' ? ' with this status' : ' yet. Clients send them from Menu → Material Mart') . '.</p>';
}
foreach ($list as $o) {
    $lines = rows('SELECT * FROM mart_order_lines WHERE order_id = ? ORDER BY id', array($o['id']));
    echo '<div class="callout" style="border-style:solid;margin-top:12px"><div style="display:flex;gap:18px;flex-wrap:wrap;justify-content:space-between"><div><b>' . e($o['order_no']) . '</b> · ' . e(d($o['created_at'])) . ' · <b>' . e($o['company']) . '</b>'
        . ($o['by_name'] !== '' ? ' · ' . e($o['by_name']) : '') . ($o['cphone'] !== '' ? ' · ' . e($o['cphone']) : '') . '<div class="sub">' . e($o['note']) . '</div></div><div>' . pill($states[$o['status']], $o['status'] === 'received' ? 'amber' : ($o['status'] === 'cancelled' ? 'red' : 'green')) . '</div></div>';
    $out = array();
    foreach ($lines as $l) {
        $out[] = array('<b>' . e($l['brand']) . '</b> ' . e($l['name']), e($l['opt']) . ($l['colour'] !== '' ? ' · ' . e($l['colour']) : ''), qty($l['qty']) . ' ' . e($l['unit']), $l['price'] > 0 ? money($l['price']) : '<span class="sub">no rate</span>', $l['price'] > 0 ? money($l['price'] * $l['qty']) : '—');
    }
    echo tbl(array(array('t' => 'Item', 'w' => 1), array('t' => 'Thickness or option · colour'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out, array());
    echo '<div class="sub" style="margin-top:6px">By the catalogue rates: materials ' . money($o['sub']) . ' + GST 18% ' . money($o['gst']) . ' = <b>' . money($o['total']) . '</b>' . ($o['open_price'] ? ' · some items have no rate: type the full total' : '') . '</div>';
    echo '<form method="post" class="tools" style="margin-top:10px;align-items:flex-end">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $o['id'] . '">'
        . '<label class="fld" style="width:170px"><span>Total ₹ incl. GST</span><input type="number" name="quote" min="0" step="1" value="' . e($o['quote'] !== null ? $o['quote'] + 0 : ($o['open_price'] ? '' : $o['total'] + 0)) . '" placeholder="₹ incl. GST"></label>'
        . '<label class="fld" style="width:180px"><span>Status</span><select name="status">';
    foreach ($states as $k => $t) {
        echo '<option value="' . e($k) . '"' . ($o['status'] === $k ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    echo '</select></label><label class="fld" style="flex:1;min-width:240px"><span>Reply to the client</span><input type="text" name="reply" maxlength="160" value="' . e($o['reply']) . '" placeholder="e.g. Delivery on Friday"></label><button class="btn" type="submit">Save</button></form>'
        . ($o['updated_at'] ? '<div class="sub">Last saved ' . e(d($o['updated_at'])) . ' by ' . e($o['updated_by']) . '</div>' : '') . '</div>';
}
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
