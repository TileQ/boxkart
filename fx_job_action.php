<?php
/**
 * Boxkart · Fixio · saves added with HTML v219
 *   quote      schedule and quotation (draft or sent)      progress   a daily update with photos
 *   sub_give / sub_withdraw / claim   sub-contractor work   money / money_del   project money
 *   sub_save / sub_pin / sub_toggle   the sub-contractor register
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('fx_orders.php');
}
$do = post('do');

if (in_array($do, array('sub_save', 'sub_pin', 'sub_toggle'), true)) {
    $new_pin = function () {
        return (string) random_int(100000, 999999);
    };
    if ($do === 'sub_save') {
        $sid = (int) post('sid');
        if (post('firm') === '') {
            flash('err', 'Enter the firm name.');
            redirect('fx_subs.php');
        }
        $d = array('firm' => mb_substr(post('firm'), 0, 150), 'contact' => mb_substr(post('contact'), 0, 100), 'phone' => mb_substr(preg_replace('/[^0-9+]/', '', post('phone')), 0, 20), 'gstin' => mb_strtoupper(mb_substr(post('gstin'), 0, 20)),
            'skills' => mb_substr(post('skills'), 0, 250), 'crew' => max(1, min(500, (int) post('crew'))), 'bank' => mb_substr(post('bank'), 0, 200), 'upi' => mb_substr(post('upi'), 0, 80));
        if ($sid) {
            update('fx_subs', $d, 'id = ?', array($sid));
            flash('ok', $d['firm'] . ' saved.');
        } else {
            $pin = $new_pin();
            $d['login_id'] = next_no('fxsub');
            $d['pin_hash'] = password_hash($pin, PASSWORD_DEFAULT);
            insert('fx_subs', $d);
            $_SESSION['new_fxp'] = array($d['firm'], $d['login_id'], $pin);
            log_activity('Fixio sub-contractor added', $d['login_id'], $d['firm']);
            flash('ok', $d['firm'] . ' added.');
        }
        redirect('fx_subs.php');
    }
    $s = row('SELECT * FROM fx_subs WHERE id = ?', array((int) post('sid')));
    if ($s && $do === 'sub_pin') {
        $pin = $new_pin();
        q('UPDATE fx_subs SET pin_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', array(password_hash($pin, PASSWORD_DEFAULT), $s['id']));
        $_SESSION['new_fxp'] = array($s['firm'], $s['login_id'], $pin);
        flash('ok', 'New PIN made for ' . $s['firm'] . '.');
    } elseif ($s) {
        q('UPDATE fx_subs SET is_active = 1 - is_active WHERE id = ?', array($s['id']));
        flash('ok', $s['firm'] . ($s['is_active'] ? ' can no longer sign in.' : ' can sign in again.'));
    }
    redirect('fx_subs.php');
}

if ($do === 'claim') {
    $c = row("SELECT c.*, j.order_id FROM fx_claims c JOIN fx_sub_jobs j ON j.id = c.sub_job_id WHERE c.id = ? AND c.status = 'Claimed'", array((int) post('cid')));
    if ($c) {
        $ok = post('ok') === '1';
        q('UPDATE fx_claims SET status = ?, decided_by = ? WHERE id = ?', array($ok ? 'Approved' : 'Rejected', $USER['name'], $c['id']));
        fx_log($c['order_id'], 'Extra-work claim of ' . money($c['amount']) . ($ok ? ' approved' : ' rejected') . ': ' . $c['note']);
        flash('ok', $ok ? 'Claim approved. It is added to the partner cost.' : 'Claim rejected.');
        redirect('fx_order_view.php?id=' . $c['order_id']);
    }
    redirect('fx_orders.php');
}
if ($do === 'sub_withdraw') {
    $j = row("SELECT * FROM fx_sub_jobs WHERE id = ? AND status = 'offered'", array((int) post('jid')));
    if ($j) {
        q("UPDATE fx_sub_jobs SET status = 'withdrawn', decided_at = NOW() WHERE id = ?", array($j['id']));
        fx_log($j['order_id'], 'Offer to the sub-contractor withdrawn');
        redirect('fx_order_view.php?id=' . $j['order_id']);
    }
    redirect('fx_orders.php');
}
if ($do === 'money_del') {
    $m = row('SELECT * FROM fx_money WHERE id = ?', array((int) post('mid')));
    if ($m) {
        q('DELETE FROM fx_money WHERE id = ?', array($m['id']));
        fx_log($m['order_id'], 'Money entry removed: ' . $m['kind'] . ' ' . money($m['amount']));
        redirect('fx_order_view.php?id=' . $m['order_id']);
    }
    redirect('fx_orders.php');
}

$r = fx_orders('AND o.id = ?', array((int) post('id')));
if (!$r) {
    redirect('fx_orders.php');
}
$o = $r[0];
$id = (int) $o['id'];
$back = 'fx_order_view.php?id=' . $id;
$open = !in_array($o['status'], array('completed', 'cancelled'), true);

if ($do === 'quote' && $open) {
    $start = date_or_null(post('start_date'));
    if (!$start) {
        flash('err', 'Enter the start date.');
        redirect('fx_quote.php?id=' . $id);
    }
    $basis = post('basis') === 'sqft' && $o['sqft'] > 0 ? 'sqft' : 'lump';
    $rate = max(0, num(post('rate')));
    $d = array('start_date' => $start, 'days' => max(1, min(60, (int) post('days'))), 'skip_sunday' => post('skip_sunday') === '1' ? 1 : 0, 'crew' => max(1, min(50, (int) post('crew'))), 'plan' => mb_substr(isset($_POST['plan']) ? trim((string) $_POST['plan']) : '', 0, 2000),
        'basis' => $basis, 'rate' => $rate, 'install' => $basis === 'sqft' ? round($o['sqft'] * $rate) : max(0, num(post('install'))), 'opt_clean' => max(0, num(post('opt_clean'))), 'opt_sheet' => max(0, num(post('opt_sheet'))), 'opt_deep' => max(0, num(post('opt_deep'))),
        'travel_km' => max(0, num(post('travel_km'))), 'km_rate' => max(0, num(post('km_rate'))), 'stay_nights' => max(0, (int) post('stay_nights')), 'stay_rate' => max(0, num(post('stay_rate'))), 'da_days' => max(0, (int) post('da_days')), 'da_rate' => max(0, num(post('da_rate'))),
        'gst_pct' => max(0, min(28, num(post('gst_pct')))), 'valid_until' => date_or_null(post('valid_until')), 'terms' => mb_substr(isset($_POST['terms']) ? trim((string) $_POST['terms']) : '', 0, 500), 'by_name' => $USER['name']);
    $send = post('send') === '1';
    $d['status'] = $send ? 'sent' : 'draft';
    $d['sent_at'] = $send ? date('Y-m-d H:i:s') : null;
    $last = fx_quote_latest($id);
    if ($last && $last['status'] === 'draft') {
        update('fx_quotes', $d, 'id = ?', array($last['id']));
        $ver = $last['version'];
    } else {
        if ($last) {
            q("UPDATE fx_quotes SET status = 'old' WHERE order_id = ? AND status IN ('sent', 'changes')", array($id));
        }
        $ver = $last ? $last['version'] + 1 : 1;
        $d['order_id'] = $id;
        $d['version'] = $ver;
        insert('fx_quotes', $d);
    }
    fx_log($id, 'Schedule and quotation version ' . $ver . ($send ? ' sent to the client' : ' saved as a draft'));
    flash('ok', $send ? 'Sent. The client sees it in the portal.' . ($o['client_id'] ? '' : ' This customer has no client login, so show or send it to them yourself.') : 'Draft saved.');
    redirect($back);
}
if ($do === 'quote_accept' && $open) {
    // for a customer who agreed by phone or has no client login; every offered option is counted unless unticked
    $qt = row("SELECT * FROM fx_quotes WHERE order_id = ? AND status = 'sent' ORDER BY version DESC LIMIT 1", array($id));
    if ($qt) {
        foreach (array('clean', 'sheet', 'deep') as $k) {
            $qt['pick_' . $k] = $qt['opt_' . $k] > 0 && post('pick_' . $k) === '1' ? 1 : 0;
        }
        $c = fx_quote_calc($qt, true);
        q("UPDATE fx_quotes SET status = 'accepted', pick_clean = ?, pick_sheet = ?, pick_deep = ?, decided_at = NOW(), client_note = ? WHERE id = ?", array($qt['pick_clean'], $qt['pick_sheet'], $qt['pick_deep'], 'Accepted by phone, recorded by ' . $USER['name'], $qt['id']));
        q("UPDATE fx_orders SET amount = ?, gst_pct = ?, visit_date = ?, status = CASE WHEN status = 'new' THEN 'scheduled' ELSE status END WHERE id = ?", array($c['sub'], $qt['gst_pct'], $qt['start_date'], $id));
        fx_log($id, 'Quotation version ' . $qt['version'] . ' accepted for the client by the office: ' . money($c['total']) . ' with GST');
        flash('ok', 'Recorded as accepted. The charge is ' . money($c['sub']) . ' before GST.');
    }
    redirect($back);
}
if ($do === 'progress' && $open) {
    $date = date_or_null(post('pdate'));
    if (!$date || $date > today() || post('done') === '') {
        flash('err', 'Enter the date and the work done.');
        redirect($back);
    }
    $day = (int) val('SELECT COUNT(DISTINCT pdate) FROM fx_progress WHERE order_id = ? AND pdate < ?', array($id, $date)) + 1;
    $pid = insert('fx_progress', array('order_id' => $id, 'pdate' => $date, 'day_no' => $day, 'done' => mb_substr(post('done'), 0, 500), 'pct' => max(0, min(100, (int) post('pct'))), 'crew' => max(0, min(100, (int) post('crew'))),
        'issues' => mb_substr(post('issues'), 0, 300), 'tomorrow' => mb_substr(post('tomorrow'), 0, 300), 'by_name' => $USER['name']));
    $f = fx_take_files($id, $pid, $USER['name'], 6, array('jpg', 'jpeg', 'png'));
    flash($f[1] === '' ? 'ok' : 'warn', 'Update posted.' . ($f[1] !== '' ? ' ' . $f[1] : ($f[0] ? ' ' . $f[0] . ' photo' . ($f[0] === 1 ? '' : 's') . ' added.' : '')));
    redirect($back);
}
if ($do === 'sub_give' && $open) {
    $s = row('SELECT * FROM fx_subs WHERE id = ? AND is_active = 1', array((int) post('sub_id')));
    $bs = fx_bases();
    $amt = round(num(post('amount')), 2);
    if (!$s || $amt <= 0 || post('scope') === '' || !isset($bs[post('basis')])) {
        flash('err', 'Choose the sub-contractor, and give the scope and the agreed amount.');
        redirect($back);
    }
    if (val("SELECT COUNT(*) FROM fx_sub_jobs WHERE order_id = ? AND status IN ('offered', 'accepted')", array($id))) {
        flash('err', 'This work order is already with a sub-contractor. Withdraw that offer first.');
        redirect($back);
    }
    insert('fx_sub_jobs', array('order_id' => $id, 'sub_id' => $s['id'], 'scope' => mb_substr(post('scope'), 0, 500), 'basis' => post('basis'), 'amount' => $amt, 'finish_by' => date_or_null(post('finish_by')), 'by_name' => $USER['name']));
    fx_log($id, 'Work offered to ' . $s['firm'] . ' for ' . money($amt) . ' (' . $bs[post('basis')] . ')');
    flash('ok', 'Offered to ' . $s['firm'] . '. They accept or decline in the Fixio partner login.');
    redirect($back);
}
if ($do === 'money') {
    $amt = round(num(post('amount')), 2);
    $date = date_or_null(post('mdate'));
    $kind = in_array(post('kind'), array('receipt', 'partner', 'expense'), true) ? post('kind') : '';
    if ($kind === '' || $amt <= 0 || !$date || $date > today()) {
        flash('err', 'Choose the entry and enter the amount and the date.');
        redirect($back);
    }
    $sj = null;
    if ($kind === 'partner') {
        $sj = val("SELECT id FROM fx_sub_jobs WHERE order_id = ? AND status IN ('accepted', 'complete', 'closed') ORDER BY id DESC LIMIT 1", array($id));
        if (!$sj) {
            flash('err', 'No sub-contractor has accepted this work order yet.');
            redirect($back);
        }
    }
    insert('fx_money', array('order_id' => $id, 'kind' => $kind, 'head' => $kind === 'expense' && in_array(post('head'), fx_money_heads(), true) ? post('head') : '', 'amount' => $amt, 'mdate' => $date, 'sub_job_id' => $sj, 'note' => mb_substr(post('note'), 0, 250), 'by_name' => $USER['name']));
    fx_log($id, ($kind === 'receipt' ? 'Received from the client: ' : ($kind === 'partner' ? 'Paid to the sub-contractor: ' : 'Expense (' . post('head') . '): ')) . money($amt));
    flash('ok', 'Added.');
    redirect($back);
}
redirect($back);
