<?php
/**
 * Boxkart · Job Work · Payments · every save for a receipt
 *   do = save     record a receipt against a quotation
 *   do = status   mark a receipt as bounced, or cleared again
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('payments.php');
}
$do = post('do');

if ($do === 'status') {
    $r = row('SELECT * FROM jw_receipts WHERE id = ?', array((int) post('id')));
    $st = post('status');
    if ($r && in_array($st, array('Cleared', 'Bounced'), true)) {
        update('jw_receipts', array('status' => $st), 'id = ?', array($r['id']));
        $c = jw_client($r['client_id']);
        log_activity('Receipt ' . strtolower($st), $r['receipt_no'], money($r['amount']));
        flash('ok', $r['receipt_no'] . ' marked as ' . strtolower($st) . '. ' . $c['company'] . ' now has a balance of ' . money($c['balance']) . '.');
    }
    redirect('payments.php');
}

if ($do === 'save') {
    $q = row('SELECT * FROM jw_quotations WHERE id = ?', array((int) post('quotation_id')));
    $date = date_or_null(post('receipt_date'));
    $amt = round(num(post('amount')), 2);
    if (!$q || (int) $q['client_id'] !== (int) post('client_id') || !$date || $amt <= 0) {
        flash('err', 'Choose the client and one of their quotations, and enter the date and the amount.');
        redirect('receipt_form.php');
    }
    if ($date > today()) {
        flash('err', 'The receipt date cannot be in the future.');
        redirect('receipt_form.php?quotation_id=' . $q['id']);
    }
    $mode = in_array(post('mode'), lookup('payment_mode'), true) ? post('mode') : 'NEFT';
    $due = jw_quote_balance($q['id']);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $no = next_no('receipt');
        $rid = insert('jw_receipts', array('receipt_no' => $no, 'receipt_date' => $date, 'client_id' => $q['client_id'], 'quotation_id' => $q['id'], 'mode' => $mode,
            'reference' => mb_substr(post('reference'), 0, 80), 'amount' => $amt, 'status' => 'Cleared', 'received_by' => $USER['name'], 'created_by' => $USER['id']));
        $c = jw_client($q['client_id']);
        update('jw_receipts', array('balance_after' => $c['balance']), 'id = ?', array($rid));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Receipt recorded', $no, $q['quote_no'] . ' · ' . money($amt));
    flash('ok', 'Receipt ' . $no . ' recorded: ' . money($amt) . ' against ' . $q['quote_no'] . '.');
    if ($amt > $due + 0.004) {
        flash('warn', 'Note: this is ' . money($amt - $due) . ' more than was due on ' . $q['quote_no'] . ' (' . money($due) . ').');
    }
    redirect('payments.php');
}
redirect('payments.php');
