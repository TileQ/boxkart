<?php
/** Boxkart · Finance · save the cash balance, the monthly budget and other expenses */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !fin_ready()) {
    redirect('cashflow.php');
}
$do = post('do');
$m = preg_match('/^\d{4}-\d{2}$/', post('m')) ? post('m') : date('Y-m');
$H = fin_heads();
if ($do === 'cash_open') {
    if (!is_numeric(post('amt'))) {
        flash('err', 'Enter the balance as a number.');
        redirect('cashflow.php');
    }
    save_setting('cash_open_amt', (string) round((float) post('amt')));
    save_setting('cash_open_date', today());
    log_activity('Cash balance entered', 'Cash flow', money(round((float) post('amt'))));
    flash('ok', 'Balance saved.');
    redirect('cashflow.php');
}
if ($do === 'bud_save') {
    $in = isset($_POST['bud']) && is_array($_POST['bud']) ? $_POST['bud'] : array();
    foreach ($H as $k => $n) {
        $v = isset($in[$k]) ? round(max(0, num($in[$k]))) : 0;
        q('INSERT INTO fin_budget (head, amount, updated_by, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE amount = VALUES(amount), updated_by = VALUES(updated_by), updated_at = NOW()', array($k, $v, mb_substr($USER['name'], 0, 80)));
    }
    log_activity('Budget saved', 'Budget');
    flash('ok', 'Budget saved.');
} elseif ($do === 'exp_add') {
    $d = date_or_null(post('exp_date'));
    $amt = round(num(post('amount')));
    $note = trim(post('note'));
    $head = post('head');
    if (!$d || $amt <= 0 || $note === '' || !isset($H[$head]) || $head === 'material' || $head === 'salary') {
        flash('err', 'Enter the date, the cost head, the amount and what it was for.');
    } else {
        insert('fin_expenses', array('exp_date' => $d, 'head' => $head, 'amount' => $amt, 'note' => mb_substr($note, 0, 120), 'by_name' => mb_substr($USER['name'], 0, 80)));
        log_activity('Expense added', $H[$head], money($amt) . ' · ' . $note);
        flash('ok', 'Expense of ' . money($amt) . ' added.');
        $m = substr($d, 0, 7);
    }
} elseif ($do === 'exp_del') {
    $x = row('SELECT * FROM fin_expenses WHERE id = ?', array((int) post('id')));
    if ($x) {
        q('DELETE FROM fin_expenses WHERE id = ?', array($x['id']));
        log_activity('Expense removed', isset($H[$x['head']]) ? $H[$x['head']] : $x['head'], money($x['amount']) . ' · ' . $x['note']);
        flash('ok', 'Removed.');
    }
}
redirect('budget.php?m=' . $m);
