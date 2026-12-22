<?php
/**
 * Boxkart · Orders · every save for an order
 *   save       create or edit (while To approve)      approve    To approve -> Payment due
 *   payment    record a receipt or refund             pay_check  the bank check of a receipt
 *   to_prod    Payment due -> In production           ready      In production -> Ready to dispatch
 *   dispatch   Ready -> Dispatched                    deliver    Dispatched -> Delivered         cancel
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('orders.php');
}
$do = post('do');
$pdo = db();
// who may do each step: the office everything; accounts the payments; production design the release; the supervisor the sign-off
$__need = array('save' => 'office', 'quote_lines' => 'office', 'cancel' => 'office', 'chg_answer' => 'office', 'approve' => 'office', 'estimate' => 'office', 'quotation' => 'office', 'to_prod' => 'office', 'answer' => 'office', 'payment' => 'pay', 'pay_check' => 'pay', 'release' => 'design', 'query' => 'design',
    'ready' => 'ready', 'signoff' => 'signoff', 'dispatch' => 'dispatch', 'deliver' => 'deliver');
if (!isset($__need[$do]) || !order_can($__need[$do])) {
    flash('err', 'Your login cannot do that step.');
    redirect('orders.php');
}

if ($do === 'save') {
    $id = (int) post('id');
    $back = 'order_form.php' . ($id ? '?id=' . $id : '');
    $o = $id ? order_get($id) : null;
    if ($id && (!$o || $o['stage'] !== 'confirm')) {
        redirect('orders.php');
    }
    if ($id && !in_array($o['qf_state'], array('', 'review', 'revise'), true)) {
        flash('err', 'The estimation is with the client. The order can be changed again if the client asks for a revision.');
        redirect('order_view.php?id=' . $id);
    }
    $ch = order_channels();
    $client = row('SELECT id, company FROM jw_clients WHERE id = ?', array((int) post('client_id')));
    $date = date_or_null(post('order_date'));
    $desc = isset($_POST['description']) && is_array($_POST['description']) ? $_POST['description'] : array();
    $lines = array();
    foreach ($desc as $i => $t) {
        $t = mb_substr(trim((string) $t), 0, 300);
        $qty = isset($_POST['qty'][$i]) ? num($_POST['qty'][$i]) : 0;
        if ($t === '' || $qty <= 0) {
            continue;
        }
        $rate = isset($_POST['rate'][$i]) ? max(0, num($_POST['rate'][$i])) : 0;
        $disc = isset($_POST['disc_pct'][$i]) ? max(0, min(100, num($_POST['disc_pct'][$i]))) : 0;
        $box = isset($_POST['box_id'][$i]) ? (int) $_POST['box_id'][$i] : 0;
        $dm = array(0, 0, 0);
        if ($box && isset($_POST['dims'][$i]) && preg_match('/^(\d+)x(\d+)x(\d+)$/', $_POST['dims'][$i], $m)) {
            $dm = array((int) $m[1], (int) $m[2], (int) $m[3]);
        }
        $tier = isset($_POST['tier'][$i]) && preg_match('/^[A-Z]$/', $_POST['tier'][$i]) ? $_POST['tier'][$i] : null;
        $lines[] = array('box_id' => $box && val('SELECT COUNT(*) FROM boxes WHERE id = ?', array($box)) ? $box : null, 'tier' => $box ? $tier : null, 'inside' => $box && isset($_POST['inside'][$i]) ? mb_substr((string) $_POST['inside'][$i], 0, 100) : '', 'construction' => $box && isset($_POST['con'][$i]) ? mb_substr((string) $_POST['con'][$i], 0, 60) : '', 'opening' => $box && isset($_POST['open'][$i]) ? mb_substr((string) $_POST['open'][$i], 0, 40) : '', 'w' => $dm[0], 'h' => $dm[1], 'd' => $dm[2], 'description' => $t, 'qty' => $qty,
            'unit' => mb_substr(isset($_POST['unit'][$i]) ? trim((string) $_POST['unit'][$i]) : 'nos', 0, 12), 'rate' => $rate, 'disc_pct' => $disc, 'amount' => round($qty * $rate * (1 - $disc / 100), 2), 'sort_order' => count($lines));
    }
    if (!$client || !$date || !isset($ch[post('channel')]) || !$lines) {
        flash('err', 'Choose the client and the date, and add at least one line with a quantity.');
        redirect($back);
    }
    $data = array('client_id' => $client['id'], 'channel' => post('channel'), 'title' => mb_substr(post('title'), 0, 150), 'order_date' => $date, 'need_by' => date_or_null(post('need_by')),
        'site_address' => mb_substr(post('site_address'), 0, 255), 'note' => mb_substr(post('note'), 0, 500), 'gst_pct' => max(0, min(28, num(post('gst_pct')))), 'advance_pct' => max(0, min(100, num(post('advance_pct')))));
    $pdo->beginTransaction();
    try {
        if ($id) {
            update('orders', $data, 'id = ?', array($id));
            // boxes from the client's box studio keep their specification when the office edits the order
            $__old = rows("SELECT box_id, sku, cfg_json, spec_json, client_rate, rate, price_checked FROM order_lines WHERE order_id = ? AND price_src = 'studio'", array($id));
            foreach ($lines as $__k => $__l) {
                foreach ($__old as $__j => $__s) {
                    if ($__l['box_id'] && (int) $__l['box_id'] === (int) $__s['box_id'] && $__s['sku'] !== '' && strpos($__l['description'], $__s['sku']) !== false) {
                        $lines[$__k] += array('sku' => $__s['sku'], 'cfg_json' => $__s['cfg_json'], 'spec_json' => $__s['spec_json'], 'price_src' => 'studio', 'client_rate' => $__s['client_rate'],
                            'price_checked' => $__s['price_checked'] && abs($__l['rate'] - $__s['rate']) < 0.01 ? 1 : 0);
                        unset($__old[$__j]);
                        break;
                    }
                }
            }
            q('DELETE FROM order_lines WHERE order_id = ?', array($id));
            $no = $o['order_no'];
        } else {
            $no = next_no('order');
            $data['order_no'] = $no;
            $data['created_by'] = $USER['id'];
            $id = insert('orders', $data);
        }
        foreach ($lines as $l) {
            $l['order_id'] = $id;
            insert('order_lines', $l);
        }
        order_recalc($id);
        order_log($id, $o ? 'Order edited' : 'Order entered by the office for ' . $client['company']);
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity($o ? 'Order edited' : 'Order created', $no, $client['company']);
    flash('ok', $no . ' saved. It is waiting to be approved.');
    redirect('order_view.php?id=' . $id);
}

if ($do === 'pay_check') {
    $p = row('SELECT * FROM order_payments WHERE id = ?', array((int) post('pid')));
    if ($p && $p['status'] === 'To check') {
        $ok = post('ok') === '1';
        q('UPDATE order_payments SET status = ?, checked_by = ?, checked_at = NOW() WHERE id = ?', array($ok ? 'Confirmed' : 'Rejected', $USER['name'], $p['id']));
        order_log($p['order_id'], ($ok ? 'Payment in the bank: ' : 'Payment not received: ') . money($p['amount']) . ($p['ref_no'] !== '' ? ' · ' . $p['ref_no'] : ''));
        log_activity($ok ? 'Order payment confirmed' : 'Order payment rejected', val('SELECT order_no FROM orders WHERE id = ?', array($p['order_id'])), money($p['amount']));
        flash('ok', $ok ? 'Payment confirmed.' : 'Payment marked as not received.');
    }
    redirect(post('back') === 'pay' ? 'order_payments.php' : 'order_view.php?id=' . ($p ? (int) $p['order_id'] : 0));
}

if ($do === 'quote_lines') {
    // the office built the quote on the Box Units screens (order_quote.php): its lines go on the order, priced with the real rates
    header('Content-Type: application/json');
    $id = (int) post('id');
    $o = $id ? order_get($id) : null;
    if ($id && !$o) {
        echo json_encode(array('ok' => false, 'msg' => 'That order was not found.'));
        exit;
    }
    $r = json_decode((string) post('data'), true);
    $err = '';
    $cart = is_array($r) ? portal_studio_lines(isset($r['lines']) ? $r['lines'] : null, $err) : array();
    if ($err === '' && !$cart) {
        $err = 'The quote is empty. Add boxes first.';
    }
    if ($id && ($o['stage'] !== 'confirm' || !in_array($o['qf_state'], array('', 'review', 'revise'), true))) {
        $err = 'This order can no longer be changed.';
    }
    $cl = row('SELECT c.*, COALESCE(t.pct, 0) AS tier_pct FROM jw_clients c LEFT JOIN trade_tiers t ON t.id = c.tier_id WHERE c.id = ?', array($id ? $o['client_id'] : (int) post('client')));
    if ($err === '' && !$cl) {
        $err = 'Choose the client first.';
    }
    if ($err !== '') {
        echo json_encode(array('ok' => false, 'msg' => $err));
        exit;
    }
    $pdo->beginTransaction();
    if (!$id) {
        $no = next_no('order');
        $pin = isset($r['pincode']) && preg_match('/^[1-9][0-9]{5}$/', (string) $r['pincode']) ? (string) $r['pincode'] : '';
        $id = insert('orders', array('order_no' => $no, 'client_id' => $cl['id'], 'channel' => 'box', 'title' => mb_substr(isset($r['name']) ? (string) $r['name'] : '', 0, 150), 'order_date' => today(), 'site_address' => (string) $cl['address'],
            'gst_pct' => (float) setting('order_gst_pct', 18), 'advance_pct' => (float) setting('order_advance_pct', 80), 'source' => 'office', 'qf_state' => 'review', 'site_pincode' => $pin, 'gst_intra' => substr((string) $cl['gstin'], 0, 2) === '33' || $cl['gstin'] === '' ? 1 : 0,
            'spec_name' => mb_substr(isset($r['specName']) ? (string) $r['specName'] : '', 0, 100)));
        order_log($id, 'Order placed by the office in the client\'s name, on Box Units');
        $first = true;
    } else {
        q("DELETE FROM order_lines WHERE order_id = ? AND price_src = 'studio'", array($id));
        if ($o['qf_state'] === '') {
            q("UPDATE orders SET qf_state = 'review' WHERE id = ?", array($id));
        }
        $first = false;
    }
    $base = (int) val('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM order_lines WHERE order_id = ?', array($id));
    $disc = (float) $cl['tier_pct'];
    foreach ($cart as $k => $it) {
        insert('order_lines', array('order_id' => $id, 'box_id' => $it['box_id'], 'tier' => null, 'w' => $it['w'], 'h' => $it['h'], 'd' => $it['d'],
            'description' => $it['code'] . ' ' . $it['name'] . ' · ' . $it['h'] . ' H × ' . $it['w'] . ' W × ' . $it['d'] . ' D mm · ' . $it['sku'] . ($it['note'] !== '' ? ' · Note: ' . $it['note'] : ''),
            'sku' => $it['sku'], 'cfg_json' => $it['cfg'], 'spec_json' => $it['spec'], 'price_src' => 'studio', 'price_checked' => 1, 'client_rate' => $it['unit'],
            'qty' => $it['qty'], 'unit' => 'nos', 'rate' => $it['unit'], 'disc_pct' => $disc, 'amount' => round($it['qty'] * $it['unit'] * (1 - $disc / 100), 2), 'sort_order' => $base + $k));
    }
    order_recalc($id);
    $new = order_get($id);
    if (!$first) {
        order_log($id, 'Quote built on Box Units by the office: ' . count($cart) . ' line' . (count($cart) === 1 ? '' : 's') . ', total ' . money($new['total']));
    }
    $pdo->commit();
    echo json_encode(array('ok' => true, 'id' => (int) $id));
    exit;
}
$id = (int) post('id');
$o = order_get($id);
if (!$o) {
    redirect('orders.php');
}
$back = 'order_view.php?id=' . $id;
$move = function ($from, $set, $note) use ($o, $id, $back) {
    if ($o['stage'] !== $from) {
        flash('warn', $o['order_no'] . ' has already moved. Check its stage.');
        redirect($back);
    }
    // the stage in the WHERE stops a second click from moving the order twice
    $sql = array();
    $par = array();
    foreach ($set as $k => $v) {
        if ($v === 'NOW()') {
            $sql[] = "$k = NOW()";
        } else {
            $sql[] = "$k = ?";
            $par[] = $v;
        }
    }
    $par[] = $id;
    $par[] = $from;
    if (q('UPDATE orders SET ' . implode(', ', $sql) . ' WHERE id = ? AND stage = ?', $par)->rowCount()) {
        order_log($id, $note);
        log_activity($note, $o['order_no'], $o['company']);
    }
};

if ($do === 'estimate' || $do === 'quotation') {
    // steps 3 and 5: Boxkart sends the estimation (again after each revision), and after the client accepts it, the quotation
    if ($o['stage'] !== 'confirm') {
        flash('warn', $o['order_no'] . ' has already moved. Check its stage.');
        redirect($back);
    }
    $days = max(1, min(90, (int) post('valid_days') ?: 15));
    $valid = date('Y-m-d', strtotime('+' . $days . ' days'));
    if ($do === 'estimate') {
        if (!in_array($o['qf_state'], array('review', 'revise'), true)) {
            flash('warn', 'The estimation is already with the client.');
            redirect($back);
        }
        if (val("SELECT COUNT(*) FROM order_lines WHERE order_id = ? AND price_src = 'studio' AND price_checked = 0", array($id))) {
            flash('err', 'Press Check the studio prices first.');
            redirect($back);
        }
        if (isset($_POST['delivery_amount'])) {
            q('UPDATE orders SET delivery_amount = ? WHERE id = ?', array(max(0, min(500000, round(num(post('delivery_amount')), 2))), $id));
            order_recalc($id);
            $o = order_get($id);
        }
        if ($o['total'] <= 0) {
            flash('err', 'The order has no value. Edit it and add the lines first.');
            redirect($back);
        }
        $rev = (int) $o['est_rev'] + 1;
        $base = $o['est_no'] !== '' ? preg_replace('~/R\d+$~', '', $o['est_no']) : qf_no('EST');
        $no = $base . ($rev > 1 ? '/R' . $rev : '');
        q("UPDATE orders SET qf_state = 'estimate', est_no = ?, est_rev = ?, est_at = NOW(), est_valid = ?, est_amount = ? WHERE id = ? AND stage = 'confirm'", array($no, $rev, $valid, $o['total'], $id));
        order_log($id, 'Estimation ' . $no . ' is ready: ' . money($o['total']) . ', valid until ' . d($valid) . '. The client accepts it or asks for a revision.');
        flash('ok', 'Estimation ' . $no . ' sent to the client.');
    } else {
        if ($o['qf_state'] !== 'accepted') {
            flash('warn', 'The quotation is sent after the client accepts the estimation.');
            redirect($back);
        }
        $no = qf_no('QT');
        q("UPDATE orders SET qf_state = 'quoted', qt_no = ?, qt_at = NOW(), qt_valid = ? WHERE id = ? AND stage = 'confirm' AND qf_state = 'accepted'", array($no, $valid, $id));
        order_log($id, 'Quotation ' . $no . ': ' . money($o['total']) . ', valid until ' . d($valid) . '. The client approves it to confirm the order; the ' . qty($o['advance_pct']) . '% advance of ' . money($o['advance']) . ' then becomes due.');
        flash('ok', 'Quotation ' . $no . ' sent to the client.');
    }
    redirect($back);
}
if ($do === 'approve') {
    if ($o['qf_state'] !== '') {
        flash('err', 'This order follows the quotation steps: send the estimation, then the quotation. The client approves it.');
        redirect($back);
    }
    if (val("SELECT COUNT(*) FROM order_lines WHERE order_id = ? AND price_src = 'studio' AND price_checked = 0", array($o['id']))) {
        flash('err', 'This order has boxes priced in the client\'s box studio. Press Check the studio prices first.');
        redirect($back);
    }
    if ($o['total'] <= 0) {
        flash('err', 'The order has no value. Edit it and add the lines first.');
        redirect($back);
    }
    $move('confirm', array('stage' => 'pay', 'approved_at' => 'NOW()'), 'Order approved. Advance due ' . money($o['advance']));
    flash('ok', $o['order_no'] . ' approved. Advance due: ' . money($o['advance']) . '.');
    redirect($back);
}
if ($do === 'payment') {
    $amt = round(num(post('amount')), 2);
    $date = date_or_null(post('pay_date'));
    $kind = post('kind') === 'refund' ? 'refund' : 'receipt';
    $mode = in_array(post('mode'), array('Bank transfer', 'UPI', 'Cheque', 'Cash', 'Card'), true) ? post('mode') : 'Bank transfer';
    if ($o['stage'] === 'confirm' || $amt <= 0 || !$date || $date > today()) {
        flash('err', 'Enter the amount and the date. Payments are recorded after the order is approved.');
        redirect($back);
    }
    if ($kind === 'refund' && $amt > $o['paid'] + 0.004) {
        flash('err', 'A refund cannot be more than the ' . money($o['paid']) . ' received.');
        redirect($back);
    }
    $now = $kind === 'refund' || $mode === 'Cash';
    insert('order_payments', array('order_id' => $id, 'kind' => $kind, 'amount' => $amt, 'mode' => $mode, 'ref_no' => mb_substr(post('ref_no'), 0, 60), 'pay_date' => $date,
        'status' => $now ? 'Confirmed' : 'To check', 'checked_by' => $now ? $USER['name'] : '', 'checked_at' => $now ? date('Y-m-d H:i:s') : null, 'created_by' => $USER['id']));
    order_log($id, ($kind === 'refund' ? 'Refund recorded: ' : 'Payment recorded: ') . money($amt) . ' by ' . $mode . ($now ? '' : ' · to check with the bank'));
    log_activity($kind === 'refund' ? 'Order refund recorded' : 'Order payment recorded', $o['order_no'], money($amt));
    flash('ok', $now ? money($amt) . ' recorded.' : money($amt) . ' recorded. Confirm it once it shows in the bank.');
    redirect($back);
}
if ($do === 'to_prod') {
    $short = $o['advance'] - $o['paid'];
    $reason = mb_substr(post('reason'), 0, 200);
    if ($short > 0.5 && $reason === '') {
        flash('err', 'The advance is short by ' . money($short) . '. Give a reason to go ahead without it.');
        redirect($back);
    }
    $move('pay', array('stage' => 'design'), 'Sent to the design check' . ($short > 0.5 ? ' with the advance short by ' . money($short) . ': ' . $reason : ''));
    flash('ok', $o['order_no'] . ' is with production design for the design check.');
    redirect($back);
}
if ($do === 'release' || $do === 'query' || $do === 'answer') {
    $dback = $do === 'answer' ? $back : 'design_check.php?id=' . $id;
    if ($o['stage'] !== 'design') {
        flash('warn', $o['order_no'] . ' is not at the design check.');
        redirect($dback);
    }
    if ($do === 'query') {
        $qn = mb_substr(post('query'), 0, 300);
        if ($qn === '') {
            flash('err', 'Write the question for the office.');
            redirect($dback);
        }
        q('UPDATE orders SET design_query = ? WHERE id = ?', array($qn, $id));
        order_log($id, 'Design check query to the office: ' . $qn);
        flash('ok', 'Query sent to the office.');
        redirect($dback);
    }
    if ($do === 'answer') {
        $an = mb_substr(post('answer'), 0, 300);
        if ($an === '' || $o['design_query'] === '') {
            flash('err', 'Write the answer.');
            redirect($dback);
        }
        q("UPDATE orders SET design_query = '' WHERE id = ?", array($id));
        order_log($id, 'Office answered the design query: ' . $an);
        flash('ok', 'Answer sent to production design.');
        redirect($dback);
    }
    $list = design_checklist();
    $chk = isset($_POST['chk']) && is_array($_POST['chk']) ? array_unique(array_map('intval', $_POST['chk'])) : array();
    q('UPDATE orders SET design_checks = ? WHERE id = ?', array(implode('|', $chk), $id));
    if (count($chk) < count($list)) {
        flash('err', 'Tick every line before releasing. ' . count($chk) . ' of ' . count($list) . ' ticked; they are saved.');
        redirect($dback);
    }
    if ($o['design_query'] !== '') {
        flash('err', 'A query to the office is still open. Wait for the answer.');
        redirect($dback);
    }
    $move('design', array('stage' => 'prod', 'prod_at' => 'NOW()', 'design_by' => $USER['name'], 'design_at' => 'NOW()'), 'Design check passed: released to production');
    prod_make_pieces($o);
    flash('ok', $o['order_no'] . ' is released to production.');
    redirect('design_check.php');
}
if ($do === 'ready') {
    if ($o['stage'] === 'prod') {
        prod_make_pieces($o);
        q('UPDATE order_pieces SET station = ?, updated_at = NOW(), updated_by = ? WHERE order_id = ? AND station < ?', array(prod_last(), $USER['name'], $id, prod_last()));
    }
    $move('prod', array('stage' => 'signoff'), 'Every piece marked made and packed: waiting for the supervisor to sign off');
    flash('ok', $o['order_no'] . ' is waiting for the supervisor to sign off.');
    redirect($back);
}
if ($do === 'signoff') {
    $sb = post('back') === 'list' ? 'prod_signoff.php' : $back;
    $n = row('SELECT COUNT(*) AS n, SUM(station >= ' . prod_last() . ') AS p FROM order_pieces WHERE order_id = ?', array($id));
    if ((int) $n['n'] !== (int) $n['p']) {
        flash('err', 'Not every piece is packed yet.');
        redirect($sb);
    }
    $move('signoff', array('stage' => 'dispatch', 'ready_at' => 'NOW()', 'signoff_by' => $USER['name'], 'signoff_at' => 'NOW()'), 'Supervisor confirmed production complete: ready to dispatch');
    flash('ok', $o['order_no'] . ' is ready to dispatch.');
    redirect($sb);
}
if ($do === 'dispatch') {
    $bal = $o['total'] - $o['paid'];
    $reason = mb_substr(post('reason'), 0, 200);
    $veh = mb_strtoupper(mb_substr(post('vehicle_no'), 0, 30));
    if ($veh === '' || ($bal > 0.5 && $reason === '')) {
        flash('err', $veh === '' ? 'Enter the vehicle number.' : 'The balance of ' . money($bal) . ' is not in. Give a reason to dispatch without it.');
        redirect($back);
    }
    if ($o['stage'] === 'dispatch') {
        prod_make_pieces($o);
        q('UPDATE order_pieces SET station = ? WHERE order_id = ? AND station < ?', array(prod_last(), $id, prod_last()));
        prod_make_load($o, array(), $veh, mb_substr(post('driver'), 0, 80), $bal > 0.5 ? 'balance ' . money($bal) . ' still due: ' . $reason : '');
    }
    $move('dispatch', array('stage' => 'transit', 'dispatched_at' => 'NOW()', 'vehicle_no' => $veh, 'driver' => mb_substr(post('driver'), 0, 80)), 'Dispatched in ' . $veh . ($bal > 0.5 ? ' with ' . money($bal) . ' still due: ' . $reason : ''));
    flash('ok', $o['order_no'] . ' dispatched.');
    redirect($back);
}
if ($do === 'deliver') {
    q("UPDATE order_pieces SET site_status = 'ok' WHERE order_id = ? AND site_status = ''", array($id));
    q('UPDATE order_loads SET received_at = NOW(), received_by = ? WHERE order_id = ? AND received_at IS NULL', array($USER['name'], $id));
    $move('transit', array('stage' => 'done', 'delivered_at' => 'NOW()'), 'Delivered');
    flash('ok', $o['order_no'] . ' delivered.');
    redirect($back);
}
if ($do === 'chg_answer') {
    // the client asked for a change on Track Orders: Boxkart agrees (the lines are changed here) or declines, with a note
    $cg = row("SELECT * FROM order_changes WHERE id = ? AND order_id = ? AND status = 'open'", array((int) post('chg'), $id));
    $agree = post('answer') === 'agree';
    $note = mb_substr(post('note'), 0, 500);
    if (!$cg || (!$agree && $note === '')) {
        flash('err', $cg ? 'Say why the change is declined.' : 'That change request is already answered.');
        redirect($back);
    }
    if ($agree && !in_array($o['stage'], array('confirm', 'pay', 'design'), true)) {
        flash('err', 'Production has started. The change can only be declined now.');
        redirect($back);
    }
    $pdo->beginTransaction();
    $done = array();
    if ($agree) {
        $lines = rows("SELECT * FROM order_lines WHERE order_id = ? AND price_src = 'studio' ORDER BY sort_order, id", array($id));
        $snap = $o['engine_json'] ? json_decode($o['engine_json'], true) : null;
        $drop = array();
        foreach (json_decode((string) $cg['items_json'], true) ?: array() as $c) {
            $i = isset($c['i']) ? (int) $c['i'] : -1;
            if (!isset($lines[$i])) {
                continue;
            }
            $l = $lines[$i];
            if ((int) $c['qty'] <= 0) {
                q('DELETE FROM order_lines WHERE id = ?', array($l['id']));
                $drop[$i] = 1;
                $done[] = $l['sku'] . ' removed';
                continue;
            }
            $rate = isset($c['unit']) && $c['unit'] >= 10 ? (float) $c['unit'] : (float) $l['rate'];
            $cfg = json_decode((string) $l['cfg_json'], true);
            if (is_array($cfg)) {
                $cfg['H'] = (int) $c['H'];
                $cfg['W'] = (int) $c['W'];
                $cfg['D'] = (int) $c['D'];
                $cfg['qty'] = (int) $c['qty'];
            }
            q('UPDATE order_lines SET h = ?, w = ?, d = ?, qty = ?, rate = ?, client_rate = ?, amount = ROUND(? * ? * (1 - disc_pct / 100), 2), cfg_json = ?, description = ? WHERE id = ?', array((int) $c['H'], (int) $c['W'], (int) $c['D'], (int) $c['qty'], $rate, $rate,
                (int) $c['qty'], $rate, is_array($cfg) ? json_encode($cfg) : $l['cfg_json'], preg_replace('/\d+ H × \d+ W × \d+ D mm/u', (int) $c['H'] . ' H × ' . (int) $c['W'] . ' W × ' . (int) $c['D'] . ' D mm', $l['description']), $l['id']));
            if (is_array($snap) && isset($snap['lines'][$i])) {
                $snap['lines'][$i]['H'] = (int) $c['H'];
                $snap['lines'][$i]['W'] = (int) $c['W'];
                $snap['lines'][$i]['D'] = (int) $c['D'];
                $snap['lines'][$i]['qty'] = (int) $c['qty'];
                $snap['lines'][$i]['unit'] = $rate;
            }
            $done[] = $l['sku'] . ' → ' . (int) $c['H'] . ' × ' . (int) $c['W'] . ' × ' . (int) $c['D'] . ', qty ' . (int) $c['qty'] . ', ' . money($rate);
        }
        if (is_array($snap) && $drop) {
            $keep = array();
            foreach ($snap['lines'] as $k => $sl) {
                if (!isset($drop[$k])) {
                    $keep[] = $sl;
                }
            }
            $snap['lines'] = $keep;
        }
        if (is_array($snap)) {
            q('UPDATE orders SET engine_json = ? WHERE id = ?', array(json_encode($snap), $id));
        }
        order_recalc($id);
    }
    q('UPDATE order_changes SET status = ?, answer = ?, closed_by = ?, closed_at = NOW() WHERE id = ?', array($agree ? 'agreed' : 'declined', $note, $USER['name'], $cg['id']));
    $new = order_get($id);
    order_log($id, $agree ? 'Change agreed' . ($done ? ': ' . implode('; ', $done) : '') . '. New total ' . money($new['total']) . ($note !== '' ? ' · ' . $note : '') : 'Change declined: ' . $note);
    $pdo->commit();
    flash('ok', $agree ? 'The change is made. New total ' . money($new['total']) . '.' : 'The change is declined and the client is told.');
    redirect($back);
}
if ($do === 'cancel') {
    $reason = mb_substr(post('reason'), 0, 250);
    if ($reason === '' || !in_array($o['stage'], array('confirm', 'pay', 'design', 'prod', 'signoff', 'dispatch'), true)) {
        flash('err', 'Give the reason. An order that has left the factory cannot be cancelled.');
        redirect($back);
    }
    $move($o['stage'], array('stage' => 'cancelled', 'cancelled_at' => 'NOW()', 'cancel_reason' => $reason), 'Cancelled: ' . $reason);
    flash('ok', $o['order_no'] . ' cancelled.' . ($o['paid'] > 0 ? ' ' . money($o['paid']) . ' was received: record the refund under Payments.' : ''));
    redirect($back);
}
redirect($back);
