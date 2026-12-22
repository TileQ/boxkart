<?php
/**
 * Boxkart · client portal · everything a client can send
 *   cart_add cart_del   the cart            order     send the cart as an order
 *   request             a requirement with files      paid   tell Boxkart a payment was made      profile   contact details
 * Every price is worked out again here from the price list; nothing sent by the browser is trusted for money.
 */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
if (!is_post()) {
    redirect('portal.php');
}
$do = post('do');
$who = $C['person'] . ' (client)';
// what the client does here reaches the team as an alert (from the history lines this request writes)
if (!in_array($do, array('comms_sync', 'draft_save', 'cart_add', 'cart_del', 'studio_cart', 'studio_add', 'mart_cart', 'profile', 'team'), true)) {
    $__alMax = (int) val('SELECT COALESCE(MAX(id), 0) FROM order_logs');
    $__alMart = (int) val('SELECT COALESCE(MAX(id), 0) FROM mart_orders');
    register_shutdown_function(function () use ($C, $__alMax, $__alMart) {
        alert_from_order_logs($__alMax, $C['id'], $C['company']);
        try {
            foreach (rows('SELECT id, order_no FROM mart_orders WHERE client_id = ? AND id > ?', array($C['id'], $__alMart)) as $m) {
                alert_add(array('admin'), 'Material order · ' . $m['order_no'], $C['company'] . ' sent a Material Mart order.', 'order_mart.php', 'Boxkart · Material order ' . $m['order_no'] . ' from ' . $C['company'] . '. Open Boxkart admin → Material orders.');
            }
        } catch (Exception $e) {
        }
    });
}
$AS = assist_on();
if ($AS) {
    $who = 'Boxkart (' . $AS['name'] . ') on the client\'s behalf';
    // accepting, approving, asking for a revision, paying and the firm's logins stay with the client
    if (in_array($do, array('est_accept', 'est_revise', 'qt_approve', 'paid', 'team'), true)) {
        if (post('ajax') === '1' || $do === 'team') {
            header('Content-Type: application/json');
            echo json_encode(array('ok' => false, 'msg' => assist_blocked_msg()));
            exit;
        }
        flash('warn', assist_blocked_msg());
        redirect(isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'portal') !== false ? basename(parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH)) . (parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY) ? '?' . parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY) : '') : 'portal.php');
    }
    // whatever this request creates or changes is marked and logged with the staff member's name
    $__asMax = (int) val('SELECT COALESCE(MAX(id), 0) FROM orders');
    $__asMart = (int) val('SELECT COALESCE(MAX(id), 0) FROM mart_orders');
    register_shutdown_function(function () use ($AS, $C, $do, $__asMax, $__asMart) {
        try {
            $n = 0;
            foreach (rows('SELECT id, order_no, channel FROM orders WHERE client_id = ? AND id > ?', array($C['id'], $__asMax)) as $o) {
                q('UPDATE orders SET assist_by = ?, assist_name = ?, assist_at = NOW() WHERE id = ?', array($AS['by'], $AS['name'], $o['id']));
                insert('order_logs', array('order_id' => $o['id'], 'note' => (in_array($o['channel'], array('drawing', 'm2d', 'cutlist', 'room'), true) ? 'Sent' : 'Submitted') . ' by Boxkart (' . $AS['name'] . ') on your behalf', 'by_name' => $AS['name']));
                assist_note(in_array($o['channel'], array('drawing', 'm2d', 'cutlist'), true) ? 'Created request' : 'Created order', $o['order_no']);
                $n++;
            }
            foreach (rows('SELECT order_no FROM mart_orders WHERE client_id = ? AND id > ?', array($C['id'], $__asMart)) as $o) {
                assist_note('Created material order', $o['order_no']);
                $n++;
            }
            $map = array('draft_save' => 'Edited the quote or room design', 'profile' => 'Edited the profile', 'site_ready' => 'Confirmed the site is ready', 'visit_cancel' => 'Cancelled the M2D visit', 'cart_add' => 'Added to the cart', 'studio_cart' => 'Added to the cart',
                'studio_add' => 'Added to the cart', 'mart_cart' => 'Changed the Material Mart cart');
            if (!$n && isset($map[$do])) {
                assist_note($map[$do]);
            }
        } catch (Exception $e) {
            // the log never stops the work
        }
    });
}
// what a team login of the firm may do: the firm's own login and its super admins do everything
$__deny = array('admin' => array('team'), 'designer' => array('team', 'paid'),
    'site' => '*', 'viewer' => '*');
if (isset($__deny[$C['role']]) && ($__deny[$C['role']] === '*' ? !in_array($do, $C['role'] === 'site' ? array('comms_sync', 'draft_save', 'site_ready') : array('comms_sync', 'draft_save'), true) : in_array($do, $__deny[$C['role']], true))) {
    if (post('ajax') === '1' || in_array($do, array('quote_submit', 'studio_cart', 'studio_add', 'cancel_req', 'change_req', 'change_withdraw', 'team', 'visit_cancel', 'mart_cart', 'mart_send', 'site_ready'), true)) {
        header('Content-Type: application/json');
        echo json_encode(array('ok' => false, 'msg' => 'Your login cannot do that. Ask your firm\'s super admin.'));
        exit;
    }
    flash('err', 'Your login cannot do that. Ask your firm\'s super admin.');
    redirect('portal.php');
}
if ($do === 'draft_save' && in_array($C['role'], array('site', 'viewer'), true)) {
    header('Content-Type: application/json');
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'team') {
    // the firm's super admin manages the team logins: add a person, new password, turn off or on, change the role
    header('Content-Type: application/json');
    $act = post('act');
    $roles = array('super', 'admin', 'designer', 'site', 'viewer');
    $out = array('ok' => true);
    if ($act === 'add') {
        $name = mb_substr(trim(post('name')), 0, 60);
        $ph = preg_replace('/\D/', '', post('ph'));
        $ph = strlen($ph) > 10 ? substr($ph, -10) : $ph;
        $role = in_array(post('role'), $roles, true) ? post('role') : 'viewer';
        if (mb_strlen($name) < 2 || strlen($ph) !== 10) {
            $out = array('ok' => false, 'msg' => 'Enter a name and a 10-digit mobile.');
        } elseif (val('SELECT COUNT(*) FROM client_members WHERE phone = ?', array($ph)) || val("SELECT COUNT(*) FROM jw_clients WHERE RIGHT(REPLACE(REPLACE(phone, ' ', ''), '-', ''), 10) = ?", array($ph))) {
            $out = array('ok' => false, 'msg' => 'That mobile already has a Boxkart login. Use another number.');
        } elseif (val('SELECT COUNT(*) FROM client_members WHERE client_id = ?', array($C['id'])) >= 30) {
            $out = array('ok' => false, 'msg' => 'A firm can have 30 team logins. Turn one off or call Boxkart.');
        } else {
            $base = val('SELECT login_id FROM client_accounts WHERE id = ?', array($C['aid']));
            $n = (int) val('SELECT COUNT(*) FROM client_members WHERE account_id = ?', array($C['aid'])) + 2;
            while (val('SELECT COUNT(*) FROM client_members WHERE login_id = ?', array($base . '-' . $n))) {
                $n++;
            }
            $pw = temp_password();
            insert('client_members', array('client_id' => $C['id'], 'account_id' => $C['aid'], 'login_id' => $base . '-' . $n, 'name' => $name, 'phone' => $ph, 'role' => $role, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => date('Y-m-d H:i:s')));
            $out['issued'] = array('id' => $base . '-' . $n, 'pw' => $pw, 'name' => $name, 'phone' => $ph);
        }
    } else {
        $m = row('SELECT * FROM client_members WHERE login_id = ? AND client_id = ?', array((string) post('id'), $C['id']));
        if (!$m) {
            $out = array('ok' => false, 'msg' => 'That person was not found.');
        } elseif ($act === 'reset') {
            $pw = temp_password();
            q('UPDATE client_members SET password_hash = ?, must_change = 1, failed_logins = 0, locked_until = NULL WHERE id = ?', array(password_hash($pw, PASSWORD_DEFAULT), $m['id']));
            $out['issued'] = array('id' => $m['login_id'], 'pw' => $pw, 'name' => $m['name'], 'phone' => $m['phone']);
        } elseif ($act === 'toggle') {
            q('UPDATE client_members SET status = ? WHERE id = ?', array($m['status'] === 'Active' ? 'Off' : 'Active', $m['id']));
            $out['msg'] = $m['name'] . '\'s login is ' . ($m['status'] === 'Active' ? 'off' : 'on');
        } elseif ($act === 'role' && in_array(post('role'), $roles, true)) {
            q('UPDATE client_members SET role = ? WHERE id = ?', array(post('role'), $m['id']));
        } else {
            $out = array('ok' => false, 'msg' => 'Not saved.');
        }
    }
    $out['members'] = portal_members($C['id']);
    echo json_encode($out);
    exit;
}
$tiers = box_tiers();

if ($do === 'cart_add') {
    $b = row("SELECT * FROM boxes WHERE id = ? AND status = 'Live'", array((int) post('box_id')));
    $w = (int) post('w');
    $h = (int) post('h');
    $d = (int) post('d');
    $ok = $b && see('ch_box') && isset($tiers[post('tier')]);
    foreach (array(array($w, 'min_w', 'max_w'), array($h, 'min_h', 'max_h'), array($d, 'min_d', 'max_d')) as $c) {
        if ($ok && ($c[0] < 1 || ($b[$c[2]] > 0 && ($c[0] < $b[$c[1]] || $c[0] > $b[$c[2]])))) {
            $ok = false;
        }
    }
    $__bk = box_build_keys(post('con'), post('top'));
    $__in = $ok ? box_inside_clean(box_inside($b, post('tier'), $w, $h, $d), post('sh', ''), post('dr', 0), post('rod', '')) : null;
    $p = $ok ? box_price($b, post('tier'), $w, $h, $d, $__bk[0], $__bk[1], $__in) : null;
    if (post('ajax') && (!$p || $p['sell'] <= 0)) {
        header('Content-Type: application/json');
        echo json_encode(array('ok' => false, 'msg' => 'That box cannot be ordered in that size. Check the size limits.'));
        exit;
    }
    if (!$p || $p['sell'] <= 0) {
        flash('err', 'That box cannot be ordered in that size. Check the size limits.');
        redirect($b ? 'portal_box.php?id=' . $b['id'] : 'catalogue.php');
    }
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    if (count($_SESSION['cart']) >= 100) {
        flash('err', 'The cart is full. Send this order first.');
        redirect('portal_cart.php');
    }
    $__bb = box_build_clean(post('con'), post('top'), post('open'));
    $_SESSION['cart'][] = array('box_id' => (int) $b['id'], 'tier' => post('tier'), 'w' => $w, 'h' => $h, 'd' => $d, 'qty' => max(1, min(200, (int) post('qty'))), 'con' => $__bb[0], 'open' => $__bb[1], 'ck' => $__bk[0], 'tk' => $__bk[1], 'in' => $__in);
    if (post('ajax')) {
        header('Content-Type: application/json');
        echo json_encode(array('ok' => true, 'msg' => $b['name'] . ' added to the quote.'));
        exit;
    }
    flash('ok', $b['code'] . ' added to the cart.');
    redirect('portal_cart.php');
}
if ($do === 'draft_save') {
    // the client's quotes in progress on the Box Units page, stored in tables so they open the same on any device
    header('Content-Type: application/json');
    $d = (string) post('data');
    $j = json_decode($d, true);
    if (is_array($j) && isset($j['quotes']) && is_array($j['quotes']) && strlen($d) < 900000) {
        portal_draft_save($C['id'], $j);
    }
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'req_submit') {
    // Drawing Upload and M2D booking of the Box Units engine: a request for Boxkart with its files, which then follows the quotation steps
    header('Content-Type: application/json');
    $r = json_decode((string) post('data'), true);
    $kind = is_array($r) && isset($r['kind']) && in_array($r['kind'], array('drawing', 'm2d', 'cutlist'), true) ? $r['kind'] : '';
    $bad = function ($m) {
        echo json_encode(array('ok' => false, 'msg' => $m));
        exit;
    };
    if ($kind === '' || !see('ch_' . $kind) || empty($r['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $r['id']) || trim((string) (isset($r['name']) ? $r['name'] : '')) === '') {
        $bad('The request could not be read. Open the page again.');
    }
    if (val("SELECT COUNT(*) FROM orders WHERE client_id = ? AND engine_json LIKE ?", array($C['id'], '%"id":"' . $r['id'] . '"%'))) {
        echo json_encode(array('ok' => true, 'dup' => true));
        exit;
    }
    $files = array();
    $F = isset($_FILES['files']) ? $_FILES['files'] : null;
    $allowed = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'xlsx', 'xls', 'csv', 'dwg', 'dxf');
    if ($F && is_array($F['name'])) {
        foreach ($F['name'] as $i => $name) {
            if ($F['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($F['error'][$i] !== UPLOAD_ERR_OK || !in_array($ext, $allowed, true) || $F['size'][$i] > UPLOAD_MAX_MB * 1048576 || !is_uploaded_file($F['tmp_name'][$i])) {
                $bad('The file "' . mb_substr($name, 0, 60) . '" cannot be taken. Use PDF, JPG, PNG, XLSX, CSV, DWG or DXF, up to ' . UPLOAD_MAX_MB . ' MB.');
            }
            $files[] = array($name, $F['tmp_name'][$i], $ext, $F['size'][$i]);
        }
    }
    if (count($files) > 12) {
        $bad('Send up to 12 files.');
    }
    $st = function ($k, $n) use ($r) {
        return isset($r[$k]) && is_scalar($r[$k]) ? mb_substr(trim((string) $r[$k]), 0, $n) : '';
    };
    $pin = preg_match('/^[1-9][0-9]{5}$/', $st('pincode', 10)) ? $st('pincode', 10) : '';
    $need = $kind === 'm2d' && isset($r['slotTs']) && is_numeric($r['slotTs']) ? date('Y-m-d', (int) ($r['slotTs'] / 1000)) : date_or_null($st('need', 10));
    $visit = $kind === 'm2d' && isset($r['slotTs']) && is_numeric($r['slotTs']) ? (int) ($r['slotTs'] / 1000) : 0;
    if ($kind === 'm2d') {
        $mc = m2d_cfg();
        if ($visit < time() || $visit > time() + 90 * 86400) {
            $bad('Choose a visit day and time.');
        }
        if (m2d_busy($visit) >= $mc['cap']) {
            $bad('That visit time was just taken. Choose another time.');
        }
    }
    $snap = $r;
    unset($snap['summary']);
    foreach (isset($snap['files']) && is_array($snap['files']) ? $snap['files'] : array() as $k => $fl) {
        unset($snap['files'][$k]['thumb']);
    }
    $dir = __DIR__ . '/uploads/orders';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $no = next_no('order');
    $id = insert('orders', array('order_no' => $no, 'client_id' => $C['id'], 'channel' => $kind, 'title' => $st('name', 150), 'order_date' => today(), 'need_by' => $need,
        'site_address' => $st('site', 255) !== '' ? $st('site', 255) : ($pin !== '' ? 'Pincode ' . $pin : ''), 'note' => mb_substr(isset($r['summary']) ? (string) $r['summary'] : '', 0, 500),
        'gst_pct' => (float) setting('order_gst_pct', 18), 'advance_pct' => (float) setting('order_advance_pct', 80), 'source' => 'portal', 'qf_state' => 'review', 'site_pincode' => $pin,
        'contact_name' => $st('contact', 100), 'contact_phone' => $st('phone', 30), 'engine_json' => json_encode($snap),
        'visit_at' => $visit ? date('Y-m-d H:i:s', $visit) : null, 'visit_state' => $kind === 'm2d' ? 'booked' : '', 'visit_fee' => $kind === 'm2d' ? m2d_fee($pin) : 0));
    foreach ($files as $f) {
        $stored = bin2hex(random_bytes(16)) . '.' . $f[2];
        if (move_uploaded_file($f[1], $dir . '/' . $stored)) {
            insert('order_files', array('order_id' => $id, 'name' => mb_substr(basename($f[0]), 0, 200), 'stored' => $stored, 'size_kb' => (int) ceil($f[3] / 1024), 'by_name' => $who));
        }
    }
    insert('order_logs', array('order_id' => $id, 'note' => ($kind === 'cutlist' ? 'Cutlist sent by the client for a quotation' : ($kind === 'm2d' ? 'M2D measurement visit booked by the client' . ($need ? ' for ' . d($need) : '') : 'Drawings sent by the client' . ($files ? ' with ' . count($files) . ' file' . (count($files) === 1 ? '' : 's') : ''))) . '. With Boxkart for review; the estimation comes next.', 'by_name' => $who));
    echo json_encode(array('ok' => true, 'id' => (int) $id, 'no' => $no));
    exit;
}
if ($do === 'comms_sync') {
    // chat and support pages of the Box Units engine: what the client wrote
    header('Content-Type: application/json');
    $d = (string) post('data');
    $j = json_decode($d, true);
    // attachments: each file comes with the id of the message it belongs to
    $mf = array();
    $F = isset($_FILES['mf']) ? $_FILES['mf'] : null;
    $mids = isset($_POST['mf_mid']) && is_array($_POST['mf_mid']) ? $_POST['mf_mid'] : array();
    $skipped = 0;
    if ($F && is_array($F['name'])) {
        foreach ($F['name'] as $i => $name) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $mid = isset($mids[$i]) ? (string) $mids[$i] : '';
            if ($F['error'][$i] !== UPLOAD_ERR_OK || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', $mid) || !in_array($ext, array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'xlsx', 'xls', 'csv', 'dwg', 'dxf'), true)
                || $F['size'][$i] > UPLOAD_MAX_MB * 1048576 || !is_uploaded_file($F['tmp_name'][$i])) {
                $skipped++;
                continue;
            }
            $mf[$mid][] = array($name, $F['tmp_name'][$i], $ext, $F['size'][$i]);
        }
    }
    if (is_array($j) && strlen($d) < 1500000) {
        portal_comms_save($C['id'], $j, $who, $mf);
    }
    if ($skipped) {
        echo json_encode(array('ok' => true, 'msg' => $skipped . ' file' . ($skipped === 1 ? ' was' : 's were') . ' not taken. Use PDF, JPG, PNG, XLSX, CSV, DWG or DXF, up to ' . UPLOAD_MAX_MB . ' MB each.'));
        exit;
    }
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'quote_submit') {
    // "Submit" on the checkout of the Box Units page: the quote becomes an order that starts at step 2, Boxkart review
    header('Content-Type: application/json');
    $r = json_decode((string) post('data'), true);
    $err = '';
    $cart = is_array($r) && see('ch_box') ? portal_studio_lines(isset($r['lines']) ? $r['lines'] : null, $err) : array();
    if ($err === '' && !$cart) {
        $err = 'The quote is empty.';
    }
    $fm = is_array($r) && isset($r['form']) && is_array($r['form']) ? $r['form'] : array();
    $tt = is_array($r) && isset($r['totals']) && is_array($r['totals']) ? $r['totals'] : array();
    $fs = function ($k, $n) use ($fm) {
        return isset($fm[$k]) && is_scalar($fm[$k]) ? mb_substr(trim((string) $fm[$k]), 0, $n) : '';
    };
    $pin = isset($r['pincode']) && preg_match('/^[1-9][0-9]{5}$/', (string) $r['pincode']) ? (string) $r['pincode'] : '';
    if ($err === '' && ($fs('site', 255) === '' || $pin === '')) {
        $err = 'Enter the site address and its pincode.';
    }
    if ($err !== '') {
        echo json_encode(array('ok' => false, 'msg' => $err));
        exit;
    }
    $del = isset($tt['del']) && is_numeric($tt['del']) ? max(0, min(500000, round((float) $tt['del'], 2))) : 0;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $no = next_no('order');
        $id = insert('orders', array('order_no' => $no, 'client_id' => $C['id'], 'channel' => 'box', 'title' => mb_substr(isset($r['name']) ? (string) $r['name'] : '', 0, 150), 'order_date' => today(), 'need_by' => date_or_null($fs('date', 10)),
            'site_address' => $fs('site', 255), 'note' => $fs('notes', 500), 'gst_pct' => (float) setting('order_gst_pct', 18), 'advance_pct' => (float) setting('order_advance_pct', 80), 'source' => 'portal',
            'qf_state' => 'review', 'po_no' => $fs('po', 60), 'site_pincode' => $pin, 'delivery_amount' => $del,
            'delivery_note' => mb_substr((isset($tt['loads']) ? (int) $tt['loads'] . ' load' . ((int) $tt['loads'] === 1 ? '' : 's') : '') . (isset($tt['km']) && is_numeric($tt['km']) ? ' · about ' . (int) $tt['km'] . ' km' : '') . (isset($tt['place']) ? ' · ' . (string) $tt['place'] : ''), 0, 150),
            'gst_intra' => empty($tt['intra']) ? 0 : 1, 'bill_address' => $fs('bill', 255), 'bill_gstin' => mb_strtoupper($fs('gstin', 20)), 'contact_name' => $fs('contact', 100), 'contact_phone' => $fs('phone', 30),
            'pay_terms' => $fs('terms', 20), 'spec_name' => mb_substr(isset($r['specName']) ? (string) $r['specName'] : '', 0, 100)));
        // what the client saw at submit, for the Track Orders screen
        $snap = isset($r['order']) && is_array($r['order']) && isset($r['order']['lines']) ? json_encode($r['order']) : null;
        if ($snap !== null && strlen($snap) < 3000000) {
            q('UPDATE orders SET engine_json = ? WHERE id = ?', array($snap, $id));
        }
        $disc = (float) $C['tier_pct'];
        foreach ($cart as $k => $it) {
            insert('order_lines', array('order_id' => $id, 'box_id' => $it['box_id'], 'tier' => null, 'w' => $it['w'], 'h' => $it['h'], 'd' => $it['d'],
                'description' => $it['code'] . ' ' . $it['name'] . ' · ' . $it['h'] . ' H × ' . $it['w'] . ' W × ' . $it['d'] . ' D mm · ' . $it['sku'] . ($it['note'] !== '' ? ' · Note: ' . $it['note'] : ''),
                'sku' => $it['sku'], 'cfg_json' => $it['cfg'], 'spec_json' => $it['spec'], 'price_src' => 'studio', 'price_checked' => 0, 'client_rate' => $it['unit'],
                'qty' => $it['qty'], 'unit' => 'nos', 'rate' => $it['unit'], 'disc_pct' => $disc, 'amount' => round($it['qty'] * $it['unit'] * (1 - $disc / 100), 2), 'sort_order' => $k));
        }
        $fit = isset($tt['fit']) && is_numeric($tt['fit']) ? max(0, min(2000000, round((float) $tt['fit'], 2))) : 0;
        if ($fit > 0) {
            // the client ticked "Box fitting (factory fitting only)" on the quote
            insert('order_lines', array('order_id' => $id, 'description' => 'Box fitting in the Boxkart factory: assembled and hardware fitted', 'qty' => 1, 'unit' => 'job', 'rate' => $fit, 'disc_pct' => 0, 'amount' => $fit, 'sort_order' => count($cart)));
        }
        order_recalc($id);
        insert('order_logs', array('order_id' => $id, 'note' => 'Order submitted by the client from Box Units. With Boxkart for review; the estimation comes next.', 'by_name' => $who));
        if (isset($r['qid']) && is_string($r['qid'])) {
            q('DELETE FROM portal_quotes WHERE client_id = ? AND qid = ?', array($C['id'], $r['qid']));
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        echo json_encode(array('ok' => false, 'msg' => 'The order could not be saved. Try again.'));
        exit;
    }
    unset($_SESSION['cart'], $_SESSION['cart_title']);
    echo json_encode(array('ok' => true, 'id' => (int) $id, 'no' => $no));
    exit;
}
if ($do === 'est_accept' || $do === 'est_revise' || $do === 'qt_approve') {
    // step 4 and step 6 of the order: the client accepts the estimation or asks for a revision, then approves the quotation
    $o = row('SELECT * FROM orders WHERE id = ? AND client_id = ?', array((int) post('id'), $C['id']));
    $back = 'portal_order.php?id=' . (int) post('id');
    if (!$o || $o['stage'] !== 'confirm') {
        flash('warn', 'That order has already moved on.');
        redirect($o ? $back : 'portal_orders.php');
    }
    if ($do === 'est_accept' && $o['qf_state'] === 'estimate') {
        q("UPDATE orders SET qf_state = 'accepted', accepted_at = NOW() WHERE id = ? AND qf_state = 'estimate'", array($o['id']));
        insert('order_logs', array('order_id' => $o['id'], 'note' => 'Estimation ' . $o['est_no'] . ' accepted by the client', 'by_name' => $who));
        flash('ok', 'Estimation accepted. Boxkart will send the quotation.');
    } elseif ($do === 'est_revise' && $o['qf_state'] === 'estimate') {
        $msg = mb_substr(post('message'), 0, 1000);
        if (mb_strlen($msg) < 5) {
            flash('err', 'Say what should change.');
            redirect($back);
        }
        insert('order_revisions', array('order_id' => $o['id'], 'rev_no' => (int) val('SELECT COUNT(*) FROM order_revisions WHERE order_id = ?', array($o['id'])) + 1, 'message' => $msg, 'on_est' => $o['est_no'], 'by_name' => $who, 'created_at' => date('Y-m-d H:i:s')));
        q("UPDATE orders SET qf_state = 'revise' WHERE id = ? AND qf_state = 'estimate'", array($o['id']));
        insert('order_logs', array('order_id' => $o['id'], 'note' => 'Revision asked on ' . $o['est_no'] . ': ' . $msg, 'by_name' => $who));
        flash('ok', 'Sent. Boxkart will revise the estimation.');
    } elseif ($do === 'qt_approve' && $o['qf_state'] === 'quoted') {
        $n = q("UPDATE orders SET qf_state = 'approved', stage = 'pay', approved_at = NOW(), client_ok_at = NOW(), client_ok_by = ? WHERE id = ? AND qf_state = 'quoted' AND stage = 'confirm'", array($C['name'], $o['id']));
        $adv = round($o['total'] * $o['advance_pct'] / 100, 2);
        insert('order_logs', array('order_id' => $o['id'], 'note' => 'Quotation ' . $o['qt_no'] . ' approved by the client. Order confirmed. Advance due ' . money($adv), 'by_name' => $who));
        flash('ok', 'Quotation approved. The order is confirmed. Pay ' . money($adv) . ' to start production.');
    } else {
        flash('warn', 'That step is not open now.');
    }
    redirect($back);
}
if ($do === 'studio_cart') {
    // the whole quote of the Box Units page replaces the cart, every line checked (kept for the simple page)
    header('Content-Type: application/json');
    $r = json_decode((string) post('data'), true);
    $err = '';
    $cart = is_array($r) ? portal_studio_lines(isset($r['lines']) ? $r['lines'] : null, $err) : array();
    if ($err === '' && (!$cart || !see('ch_box'))) {
        $err = 'The quote is empty.';
    }
    if ($err !== '') {
        echo json_encode(array('ok' => false, 'msg' => $err));
        exit;
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_title'] = mb_substr(isset($r['name']) ? (string) $r['name'] : '', 0, 150);
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'studio_add') {
    // a box set in the box studio (the HTML engine in the browser): its size, choices and 16-line specification
    header('Content-Type: application/json');
    $r = json_decode((string) post('data'), true);
    $b = is_array($r) && isset($r['code']) ? row("SELECT * FROM boxes WHERE code = ? AND status = 'Live'", array((string) $r['code'])) : null;
    $cfg = $b && isset($r['cfg']) && is_array($r['cfg']) ? $r['cfg'] : null;
    $spec = $b && isset($r['spec']) && is_array($r['spec']) ? $r['spec'] : null;
    $bad = function ($m) {
        echo json_encode(array('ok' => false, 'msg' => $m));
        exit;
    };
    if (!$b || !$cfg || !$spec || !see('ch_box')) {
        $bad('That box could not be added. Open it again.');
    }
    $w = isset($cfg['W']) ? (int) $cfg['W'] : 0;
    $h = isset($cfg['H']) ? (int) $cfg['H'] : 0;
    $d = isset($cfg['D']) ? (int) $cfg['D'] : 0;
    foreach (array(array($w, 'min_w', 'max_w', 'Width'), array($h, 'min_h', 'max_h', 'Height'), array($d, 'min_d', 'max_d', 'Depth')) as $c) {
        if ($c[0] < 1 || ($b[$c[2]] > 0 && ($c[0] < $b[$c[1]] || $c[0] > $b[$c[2]]))) {
            $bad($c[3] . ': ' . $c[0] . ' mm is outside the ' . (int) $b[$c[1]] . '–' . (int) $b[$c[2]] . ' mm range for this box.');
        }
    }
    $unit = isset($r['unit']) && is_numeric($r['unit']) ? round((float) $r['unit'], 2) : 0;
    $cj = json_encode($cfg);
    $sj = json_encode($spec);
    if ($unit < 10 || $unit > 20000000 || strlen($cj) > 20000 || strlen($sj) > 20000) {
        $bad('That box could not be priced. Open it again.');
    }
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    if (count($_SESSION['cart']) >= 100) {
        $bad('The quote is full. Send this order first.');
    }
    $_SESSION['cart'][] = array('studio' => 1, 'box_id' => (int) $b['id'], 'tier' => '', 'w' => $w, 'h' => $h, 'd' => $d, 'qty' => max(1, min(200, isset($r['qty']) ? (int) $r['qty'] : 1)), 'unit' => $unit,
        'sku' => mb_substr(isset($r['sku']) ? (string) $r['sku'] : $b['code'], 0, 80), 'custom' => !empty($r['custom']), 'cfg' => $cj, 'spec' => $sj);
    echo json_encode(array('ok' => true, 'msg' => $b['name'] . ' added to the quote.'));
    exit;
}
if ($do === 'cart_del') {
    $i = (int) post('i');
    if (isset($_SESSION['cart'][$i])) {
        unset($_SESSION['cart'][$i]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    if (post('ajax')) {
        header('Content-Type: application/json');
        echo json_encode(array('ok' => true));
        exit;
    }
    redirect('portal_cart.php');
}

if ($do === 'order') {
    $cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : array();
    $lines = array();
    foreach ($cart as $it) {
        $b = row("SELECT * FROM boxes WHERE id = ? AND status = 'Live'", array($it['box_id']));
        if ($b && !empty($it['studio'])) {
            $qty = max(1, min(200, (int) $it['qty']));
            $disc = (float) $C['tier_pct'];
            $lines[] = array('box_id' => $b['id'], 'tier' => null, 'w' => $it['w'], 'h' => $it['h'], 'd' => $it['d'], 'description' => $b['code'] . ' ' . $b['name'] . ' · ' . $it['h'] . ' H × ' . $it['w'] . ' W × ' . $it['d'] . ' D mm · ' . $it['sku'] . ' · box studio specification' . (!empty($it['note']) ? ' · Note: ' . $it['note'] : ''),
                'sku' => $it['sku'], 'cfg_json' => $it['cfg'], 'spec_json' => $it['spec'], 'price_src' => 'studio', 'price_checked' => 0, 'client_rate' => $it['unit'],
                'qty' => $qty, 'unit' => 'nos', 'rate' => $it['unit'], 'disc_pct' => $disc, 'amount' => round($qty * $it['unit'] * (1 - $disc / 100), 2), 'sort_order' => count($lines));
            continue;
        }
        $p = $b && isset($tiers[$it['tier']]) ? box_price($b, $it['tier'], $it['w'], $it['h'], $it['d'], isset($it['ck']) ? $it['ck'] : '', isset($it['tk']) ? $it['tk'] : '', isset($it['in']) ? $it['in'] : null) : null;
        if (!$p || $p['sell'] <= 0) {
            continue;
        }
        $qty = max(1, min(200, (int) $it['qty']));
        // the list price goes on the line and the trade tier as its discount, so the office sees both
        $disc = (float) $C['tier_pct'];
        $lines[] = array('box_id' => $b['id'], 'tier' => $it['tier'], 'w' => $it['w'], 'h' => $it['h'], 'd' => $it['d'], 'description' => $b['code'] . ' ' . $b['name'] . ' · ' . $it['w'] . ' × ' . $it['h'] . ' × ' . $it['d'] . ' mm · ' . $tiers[$it['tier']]['name'] . (!empty($it['con']) ? ' · ' . $it['con'] : '') . (!empty($it['open']) ? ' · ' . $it['open'] : '') . (!empty($it['in']) && box_inside_text($it['in']) !== '' ? ' · ' . box_inside_text($it['in']) : ''), 'inside' => !empty($it['in']) ? box_inside_text($it['in']) : '', 'construction' => isset($it['con']) ? $it['con'] : '', 'opening' => isset($it['open']) ? $it['open'] : '',
            'qty' => $qty, 'unit' => 'nos', 'rate' => $p['sell'], 'disc_pct' => $disc, 'amount' => round($qty * $p['sell'] * (1 - $disc / 100), 2), 'sort_order' => count($lines));
    }
    if (!$lines || post('site_address') === '') {
        flash('err', $lines ? 'Enter the delivery address.' : 'The cart is empty.');
        redirect('portal_cart.php');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $no = next_no('order');
        $id = insert('orders', array('order_no' => $no, 'client_id' => $C['id'], 'channel' => 'box', 'title' => mb_substr(post('title'), 0, 150), 'order_date' => today(), 'need_by' => date_or_null(post('need_by')), 'site_address' => mb_substr(post('site_address'), 0, 255),
            'note' => mb_substr(post('note'), 0, 500), 'gst_pct' => (float) setting('order_gst_pct', 18), 'advance_pct' => (float) setting('order_advance_pct', 80), 'source' => 'portal'));
        foreach ($lines as $l) {
            $l['order_id'] = $id;
            insert('order_lines', $l);
        }
        order_recalc($id);
        insert('order_logs', array('order_id' => $id, 'note' => 'Order sent by the client from the portal', 'by_name' => $who));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    unset($_SESSION['cart'], $_SESSION['cart_title']);
    q('DELETE FROM portal_drafts WHERE client_id = ?', array($C['id']));
    flash('ok', 'Order ' . $no . ' sent. Boxkart will approve it and tell you the advance to pay.');
    redirect('portal_order.php?id=' . $id);
}

if ($do === 'request') {
    $ch = post('channel');
    $note = mb_substr(isset($_POST['note']) ? trim((string) $_POST['note']) : '', 0, 500);
    if (!in_array($ch, array('cutlist', 'drawing', 'room', 'm2d'), true) || !see('ch_' . $ch) || post('title') === '' || $note === '' || post('site_address') === '') {
        flash('err', 'Give the project name, the site address and what you need.');
        redirect('portal_request.php?ch=' . urlencode($ch));
    }
    // check every file before anything is saved
    $files = array();
    $F = isset($_FILES['files']) ? $_FILES['files'] : null;
    $allowed = array('pdf', 'jpg', 'jpeg', 'png', 'xlsx', 'xls', 'csv', 'dwg', 'dxf');
    if ($F && is_array($F['name'])) {
        foreach ($F['name'] as $i => $name) {
            if ($F['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($F['error'][$i] !== UPLOAD_ERR_OK || !in_array($ext, $allowed, true) || $F['size'][$i] > UPLOAD_MAX_MB * 1048576 || !is_uploaded_file($F['tmp_name'][$i])) {
                flash('err', 'The file "' . mb_substr($name, 0, 60) . '" cannot be taken. Use PDF, JPG, PNG, XLSX, CSV, DWG or DXF, up to ' . UPLOAD_MAX_MB . ' MB.');
                redirect('portal_request.php?ch=' . $ch);
            }
            $files[] = array($name, $F['tmp_name'][$i], $ext, $F['size'][$i]);
        }
    }
    if (count($files) > 5) {
        flash('err', 'Send up to 5 files.');
        redirect('portal_request.php?ch=' . $ch);
    }
    $dir = __DIR__ . '/uploads/orders';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $no = next_no('order');
    $id = insert('orders', array('order_no' => $no, 'client_id' => $C['id'], 'channel' => $ch, 'title' => mb_substr(post('title'), 0, 150), 'order_date' => today(), 'need_by' => date_or_null(post('need_by')), 'site_address' => mb_substr(post('site_address'), 0, 255),
        'note' => $note, 'gst_pct' => (float) setting('order_gst_pct', 18), 'advance_pct' => (float) setting('order_advance_pct', 80), 'source' => 'portal', 'spec_json' => spec_from_post() !== '' ? spec_from_post() : null));
    foreach ($files as $f) {
        // stored under a random name; the real name is kept only in the database
        $stored = bin2hex(random_bytes(16)) . '.' . $f[2];
        if (move_uploaded_file($f[1], $dir . '/' . $stored)) {
            insert('order_files', array('order_id' => $id, 'name' => mb_substr(basename($f[0]), 0, 200), 'stored' => $stored, 'size_kb' => (int) ceil($f[3] / 1024), 'by_name' => $who));
        }
    }
    $names = order_channels();
    insert('order_logs', array('order_id' => $id, 'note' => $names[$ch] . ' requirement sent by the client' . ($files ? ' with ' . count($files) . ' file' . (count($files) === 1 ? '' : 's') : ''), 'by_name' => $who));
    flash('ok', 'Requirement ' . $no . ' sent. Boxkart will price it and you will see the amount here.');
    redirect('portal_order.php?id=' . $id);
}

/** Answer a client action: JSON for the Box Units engine, a message and a redirect for the PHP pages. */
function pa_reply($kind, $msg, $url)
{
    if (post('ajax') === '1') {
        header('Content-Type: application/json');
        echo json_encode(array('ok' => $kind === 'ok', 'msg' => $msg));
        exit;
    }
    flash($kind, $msg);
    redirect($url);
}

if ($do === 'paid') {
    $o = row("SELECT * FROM orders WHERE id = ? AND client_id = ? AND stage IN ('pay', 'design', 'prod', 'signoff', 'dispatch', 'transit', 'done')", array((int) post('id'), $C['id']));
    $amt = round(num(post('amount')), 2);
    $date = date_or_null(post('pay_date'));
    if (!$o || $amt <= 0 || $amt > $o['total'] * 1.05 || !$date || $date > today() || post('ref_no') === '') {
        pa_reply('err', 'Enter the amount, the date and the bank reference (UTR) of the payment.', 'portal_order.php?id=' . (int) post('id'));
    }
    if (val("SELECT COUNT(*) FROM order_payments WHERE order_id = ? AND status = 'To check'", array($o['id'])) >= 3) {
        pa_reply('warn', 'Three payments are already waiting to be checked. Please wait for Boxkart to confirm them.', 'portal_order.php?id=' . $o['id']);
    }
    insert('order_payments', array('order_id' => $o['id'], 'kind' => 'receipt', 'amount' => $amt, 'mode' => in_array(post('mode'), array('Bank transfer', 'UPI', 'Cheque'), true) ? post('mode') : 'Bank transfer', 'ref_no' => mb_substr(post('ref_no'), 0, 60),
        'pay_date' => $date, 'status' => 'To check', 'note' => 'Told by the client from the portal'));
    insert('order_logs', array('order_id' => $o['id'], 'note' => 'Client says ' . money($amt) . ' was paid · ' . mb_substr(post('ref_no'), 0, 60) . ' · to check with the bank', 'by_name' => $who));
    pa_reply('ok', 'Thank you. Boxkart will check ' . money($amt) . ' with the bank and confirm it.', 'portal_order.php?id=' . $o['id']);
}

if ($do === 'mart_cart' || $do === 'mart_send') {
    // Material Mart: keep the client's material list, or send it to Boxkart as an order request (rates are read again here, never taken from the browser)
    header('Content-Type: application/json');
    if (!see('mart')) {
        echo json_encode(array('ok' => false, 'msg' => 'Material Mart is not open at the moment.'));
        exit;
    }
    $lines = mart_lines(json_decode((string) post('data'), true));
    if ($do === 'mart_cart') {
        q('DELETE FROM mart_cart WHERE client_id = ?', array($C['id']));
        foreach ($lines as $l) {
            insert('mart_cart', array('client_id' => $C['id'], 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => $l['qty']));
        }
        echo json_encode(array('ok' => true));
        exit;
    }
    $note = mb_substr(trim(post('note')), 0, 400);
    if (!$lines || $note === '') {
        echo json_encode(array('ok' => false, 'msg' => !$lines ? 'Your material list is empty.' : 'Add the delivery site (and anything Boxkart should know).'));
        exit;
    }
    $sub = 0;
    $open = 0;
    foreach ($lines as $l) {
        $sub += $l['price'] * $l['qty'];
        $open = $open || $l['price'] <= 0 ? 1 : 0;
    }
    $gst = round($sub * 0.18);
    $no = 'MM-' . date('ymd') . '-' . str_pad((string) ((int) val('SELECT COALESCE(MAX(id), 0) FROM mart_orders') + 1), 3, '0', STR_PAD_LEFT);
    $oid = insert('mart_orders', array('order_no' => $no, 'client_id' => $C['id'], 'by_name' => $C['person'], 'note' => $note, 'sub' => $sub, 'gst' => $gst, 'total' => $sub + $gst, 'open_price' => $open));
    foreach ($lines as $l) {
        $l['order_id'] = $oid;
        insert('mart_order_lines', $l);
    }
    q('DELETE FROM mart_cart WHERE client_id = ?', array($C['id']));
    echo json_encode(array('ok' => true, 'no' => $no));
    exit;
}
if ($do === 'site_ready') {
    // Track Orders: the client says the site can take the boxes, and on which day (owner, admin, designer or the site login)
    header('Content-Type: application/json');
    $o = row("SELECT * FROM orders WHERE id = ? AND client_id = ? AND stage IN ('pay', 'design', 'prod', 'signoff', 'dispatch', 'transit')", array((int) post('id'), $C['id']));
    $day = post('day');
    $ph = preg_replace('/\D/', '', post('ph'));
    $ph = strlen($ph) > 10 ? substr($ph, -10) : $ph;
    $pickOf = function ($k, $ok) {
        return in_array(post($k), $ok, true) ? post($k) : $ok[0];
    };
    if (!$o) {
        echo json_encode(array('ok' => false, 'msg' => 'That order is not waiting for delivery.'));
        exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || $day <= date('Y-m-d') || $day > date('Y-m-d', time() + 400 * 86400) || mb_strlen(trim(post('who'))) < 2 || !preg_match('/^[6-9]\d{9}$/', $ph) || trim(post('floor')) === '') {
        echo json_encode(array('ok' => false, 'msg' => 'Pick a delivery day from tomorrow on, the person on site with a 10-digit mobile, and the floor.'));
        exit;
    }
    $first = !$o['site_ready_at'];
    update('orders', array('site_day' => $day, 'site_slot' => $pickOf('slot', array('am', 'pm')), 'site_person' => mb_substr(trim(post('who')), 0, 60), 'site_phone' => $ph, 'site_floor' => mb_substr(trim(post('floor')), 0, 30),
        'site_lift' => $pickOf('lift', array('none', 'small', 'goods')), 'site_road' => $pickOf('road', array('truck', 'small', 'carry')), 'site_unload' => $pickOf('unload', array('b360', 'client')),
        'site_note' => mb_substr(trim(post('note')), 0, 300), 'site_ready_at' => date('Y-m-d H:i:s'), 'site_ready_by' => $C['person']), 'id = ?', array($o['id']));
    insert('order_logs', array('order_id' => $o['id'], 'note' => 'Site ready ' . ($first ? 'confirmed' : 'changed') . ' by the client: deliver on ' . date('d-m-Y', strtotime($day)) . ', ' . (post('slot') === 'pm' ? 'afternoon' : 'morning') . ' · on site ' . mb_substr(trim(post('who')), 0, 60) . ' ' . $ph, 'by_name' => $who));
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'visit_cancel') {
    // M2D Slots: the client cancels a booked visit that Boxkart has not yet confirmed (the same rule as the HTML: only while the fee is due)
    header('Content-Type: application/json');
    $o = row("SELECT * FROM orders WHERE id = ? AND client_id = ? AND channel = 'm2d' AND stage = 'confirm' AND visit_state = 'booked' AND qf_state = 'review'", array((int) post('id'), $C['id']));
    if (!$o) {
        echo json_encode(array('ok' => false, 'msg' => 'That visit can no longer be cancelled here. Write to Boxkart.'));
        exit;
    }
    q("UPDATE orders SET stage = 'cancelled', cancelled_at = NOW(), cancel_reason = 'Booking cancelled by the client' WHERE id = ?", array($o['id']));
    insert('order_logs', array('order_id' => $o['id'], 'note' => 'The client cancelled the measurement visit booking', 'by_name' => $who));
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'cancel_req' || $do === 'change_req' || $do === 'change_withdraw') {
    // Track Orders: the client asks Boxkart to cancel the order, or to change sizes and quantities, before cutting starts
    header('Content-Type: application/json');
    $o = row("SELECT * FROM orders WHERE id = ? AND client_id = ? AND stage IN ('confirm', 'pay', 'design', 'prod')", array((int) post('id'), $C['id']));
    if (!$o) {
        echo json_encode(array('ok' => false, 'msg' => 'That order can no longer be changed here. Write to Boxkart.'));
        exit;
    }
    if ($do === 'change_withdraw') {
        if (q("UPDATE order_changes SET status = 'withdrawn', closed_by = ?, closed_at = NOW() WHERE order_id = ? AND status = 'open'", array($who, $o['id']))->rowCount()) {
            insert('order_logs', array('order_id' => $o['id'], 'note' => 'The client withdrew the change request', 'by_name' => $who));
        }
        echo json_encode(array('ok' => true));
        exit;
    }
    if ($do === 'cancel_req') {
        if (!$o['cancel_req_at']) {
            q('UPDATE orders SET cancel_req_at = NOW() WHERE id = ?', array($o['id']));
            insert('order_logs', array('order_id' => $o['id'], 'note' => 'The client asks Boxkart to cancel the order', 'by_name' => $who));
        }
        echo json_encode(array('ok' => true));
        exit;
    }
    $in = json_decode((string) post('data'), true);
    $items = array();
    foreach (is_array($in) && isset($in['items']) && is_array($in['items']) ? array_slice($in['items'], 0, 100) : array() as $c) {
        if (!is_array($c) || !isset($c['i'])) {
            continue;
        }
        $it = array('i' => (int) $c['i']);
        foreach (array('H', 'W', 'D', 'qty') as $k) {
            $it[$k] = isset($c[$k]) && is_numeric($c[$k]) ? max(0, min(100000, (int) $c[$k])) : 0;
        }
        $it['qty'] = min(99, $it['qty']);
        $it['unit'] = isset($c['unit']) && is_numeric($c['unit']) ? round((float) $c['unit'], 2) : 0;
        $items[] = $it;
    }
    $note = mb_substr(trim(preg_replace('/\s+/', ' ', isset($in['note']) ? (string) $in['note'] : '')), 0, 400);
    if ((!$items && $note === '') || val("SELECT COUNT(*) FROM order_changes WHERE order_id = ? AND status = 'open'", array($o['id']))) {
        echo json_encode(array('ok' => false, 'msg' => $items || $note !== '' ? 'A change is already with Boxkart for this order.' : 'Nothing has changed yet.'));
        exit;
    }
    insert('order_changes', array('order_id' => $o['id'], 'items_json' => json_encode($items), 'note' => $note, 'new_total' => isset($in['newTotal']) && is_numeric($in['newTotal']) ? round((float) $in['newTotal'], 2) : null,
        'status' => 'open', 'by_name' => $who, 'created_at' => date('Y-m-d H:i:s')));
    insert('order_logs', array('order_id' => $o['id'], 'note' => 'Change requested by the client: ' . ($items ? count($items) . ' line' . (count($items) === 1 ? '' : 's') : 'see note') . ($note !== '' ? ' · ' . $note : ''), 'by_name' => $who));
    echo json_encode(array('ok' => true));
    exit;
}

if ($do === 'profile') {
    $phone = preg_replace('/[^0-9+]/', '', post('phone'));
    if (post('name') === '' || strlen($phone) < 8) {
        flash('err', 'Enter your name and a mobile number.');
    } else {
        update('jw_clients', array('name' => mb_substr(post('name'), 0, 100), 'phone' => mb_substr($phone, 0, 20), 'address' => mb_substr(post('address'), 0, 255)), 'id = ?', array($C['id']));
        flash('ok', 'Saved.');
    }
    redirect('portal_profile.php');
}
redirect('portal.php');
