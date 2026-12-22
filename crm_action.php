<?php
/**
 * Boxkart · Customers · every save
 *   add / done / rules      follow-ups           acc_make / acc_reset / acc_toggle   client logins
 *   req_add / req_ok / req_no   login requests   see   what clients see               rules_save   CRM settings
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('customers.php');
}
$do = post('do');

if ($do === 'add') {
    $c = row('SELECT id, company FROM jw_clients WHERE id = ?', array((int) post('client_id')));
    $due = date_or_null(post('due_date'));
    if (!$c || !$due || post('note') === '') {
        flash('err', 'Choose the customer, the date and what to do.');
    } else {
        insert('crm_followups', array('client_id' => $c['id'], 'due_date' => $due, 'note' => mb_substr(post('note'), 0, 300), 'owner' => mb_substr(post('owner'), 0, 100)));
        flash('ok', 'Follow-up added for ' . $c['company'] . '.');
    }
    redirect('crm_followups.php');
}
if ($do === 'done') {
    q("UPDATE crm_followups SET status = 'Done', outcome = ?, done_by = ?, done_at = NOW() WHERE id = ? AND status = 'Open'", array(mb_substr(post('outcome'), 0, 300), $USER['name'], (int) post('fid')));
    flash('ok', 'Follow-up done.');
    redirect('crm_followups.php');
}
if ($do === 'rules') {
    $n = 0;
    foreach (crm_customers() as $c) {
        if (in_array($c['status'], array('At risk', 'Reactivation required'), true) && !val("SELECT COUNT(*) FROM crm_followups WHERE client_id = ? AND kind = 'reactivation' AND status = 'Open'", array($c['id']))) {
            insert('crm_followups', array('client_id' => $c['id'], 'kind' => 'reactivation', 'due_date' => today(), 'owner' => $c['salesperson'] !== '—' ? $c['salesperson'] : $USER['name'],
                'note' => $c['status'] . ': last billing ' . d($c['last']) . ', ' . $c['gap'] . ' days ago' . ($c['avg_gap'] !== null ? ' (usual gap ' . round($c['avg_gap']) . ' days)' : '')));
            $n++;
        }
    }
    log_activity('CRM rules run', '', $n . ' reactivations');
    flash('ok', $n ? $n . ' reactivation follow-up' . ($n === 1 ? '' : 's') . ' made.' : 'No new reactivation is needed.');
    redirect('crm_followups.php');
}

if (in_array($do, array('acc_make', 'acc_reset', 'acc_toggle'), true)) {
    $c = row('SELECT c.id, c.company, a.id AS aid, a.login_id, a.status FROM jw_clients c LEFT JOIN client_accounts a ON a.client_id = c.id WHERE c.id = ?', array((int) post('id')));
    if ($c && $do === 'acc_make' && !$c['aid']) {
        $x = crm_make_account($c['id']);
        $_SESSION['new_client_login'] = array($c['company'], $x[0], $x[1]);
        log_activity('Client login created', $x[0], $c['company']);
        flash('ok', 'Login created for ' . $c['company'] . '.');
    } elseif ($c && $c['aid'] && $do === 'acc_reset') {
        $pw = temp_password();
        q('UPDATE client_accounts SET password_hash = ?, must_change = 1, failed_logins = 0, locked_until = NULL WHERE id = ?', array(password_hash($pw, PASSWORD_DEFAULT), $c['aid']));
        $_SESSION['new_client_login'] = array($c['company'], $c['login_id'], $pw);
        log_activity('Client password reset', $c['login_id'], $c['company']);
        flash('ok', 'New temporary password made for ' . $c['company'] . '.');
    } elseif ($c && $c['aid'] && $do === 'acc_toggle') {
        q('UPDATE client_accounts SET status = ? WHERE id = ?', array($c['status'] === 'Active' ? 'Disabled' : 'Active', $c['aid']));
        log_activity($c['status'] === 'Active' ? 'Client login disabled' : 'Client login enabled', $c['login_id'], $c['company']);
        flash('ok', $c['company'] . ($c['status'] === 'Active' ? ' can no longer sign in.' : ' can sign in again.'));
    }
    redirect('client_accounts.php');
}

if ($do === 'req_add') {
    $phone = preg_replace('/\s+/', '', post('phone'));
    if (post('firm') === '' || post('contact') === '' || $phone === '') {
        flash('err', 'Enter the firm, the contact name and the mobile number.');
    } else {
        insert('login_requests', array('firm' => mb_substr(post('firm'), 0, 150), 'contact' => mb_substr(post('contact'), 0, 100), 'phone' => mb_substr($phone, 0, 20), 'email' => mb_substr(post('email'), 0, 120),
            'gstin' => mb_strtoupper(mb_substr(post('gstin'), 0, 20)), 'city' => mb_substr(post('city'), 0, 80), 'trade' => mb_substr(post('trade'), 0, 30), 'note' => mb_substr(post('note'), 0, 300), 'source' => 'office'));
        flash('ok', 'Request added.');
    }
    redirect('login_requests.php');
}
if ($do === 'req_ok' || $do === 'req_no') {
    $r = row("SELECT * FROM login_requests WHERE id = ? AND status = 'Received'", array((int) post('rid')));
    if (!$r) {
        redirect('login_requests.php');
    }
    if ($do === 'req_no') {
        q("UPDATE login_requests SET status = 'Rejected', reason = ?, decided_by = ?, decided_at = NOW() WHERE id = ?", array(mb_substr(post('reason'), 0, 250), $USER['name'], $r['id']));
        log_activity('Login request rejected', $r['firm']);
        flash('ok', 'Request from ' . $r['firm'] . ' rejected.');
        redirect('login_requests.php');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $c = row('SELECT id, company FROM jw_clients WHERE phone = ? OR company = ? LIMIT 1', array($r['phone'], $r['firm']));
        if ($c) {
            $cid = (int) $c['id'];
        } else {
            $tier = val('SELECT id FROM trade_tiers WHERE name = ?', array($r['trade']));
            $cid = insert('jw_clients', array('client_no' => next_no('client'), 'name' => $r['contact'], 'phone' => $r['phone'], 'company' => $r['firm'], 'gstin' => $r['gstin'], 'address' => $r['city'], 'credit_limit' => 0, 'terms' => 'Advance',
                'tier_id' => $tier ? $tier : null, 'created_by' => $USER['id']));
        }
        $acc = row('SELECT login_id FROM client_accounts WHERE client_id = ?', array($cid));
        if (!$acc) {
            $x = crm_make_account($cid);
            $_SESSION['new_client_login'] = array($r['firm'], $x[0], $x[1]);
        }
        q("UPDATE login_requests SET status = 'Approved', client_id = ?, decided_by = ?, decided_at = NOW() WHERE id = ?", array($cid, $USER['name'], $r['id']));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Login request approved', $r['firm'], $c ? 'linked to an existing client' : 'client created');
    flash('ok', $r['firm'] . ' approved' . ($c ? ' and linked to the existing client ' . $c['company'] : ': client account created') . ($acc ? '. It already had the login ' . $acc['login_id'] . '.' : '.'));
    redirect('client_accounts.php');
}

if ($do === 'target') {
    if ($USER['role'] === 'super_admin') {
        save_setting('billing_target', (string) max(0, round(num(post('billing_target')))));
        flash('ok', 'Billing target saved.');
    }
    redirect('dashboard.php');
}
if ($do === 'rules_save') {
    foreach (array('crm_risk_x' => array(1, 10), 'crm_react_x' => array(1, 10), 'crm_react_days' => array(1, 3650), 'crm_dormant_days' => array(1, 3650), 'crm_new_days' => array(1, 365), 'crm_vip_pct' => array(0, 100),
        'crm_low_margin' => array(-100, 100), 'crm_growth_pct' => array(0, 1000), 'crm_growth_months' => array(1, 24)) as $k => $lim) {
        save_setting($k, (string) max($lim[0], min($lim[1], num(post($k)))));
    }
    log_activity('CRM rules saved');
    flash('ok', 'Rules saved. Customer status uses them now.');
    redirect('crm_settings.php');
}
redirect('customers.php');
