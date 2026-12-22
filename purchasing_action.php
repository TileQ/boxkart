<?php
/** Boxkart · Purchasing · save suppliers, purchase orders, goods received, bills and payments */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !pur_ready()) {
    redirect('purchasing.php');
}
$pdo = db();
$do = post('do');
$id = (int) post('id');
$today = date('Y-m-d');

// ---------- suppliers ----------
if ($do === 'sup_save') {
    $name = trim(post('name'));
    $back = 'purchasing.php?tab=sup' . ($id ? '&edit=' . $id : '');
    if (mb_strlen($name) < 2) {
        flash('err', 'Give the supplier a name.');
        redirect($back);
    }
    if (val('SELECT id FROM pur_suppliers WHERE name = ? AND id <> ?', array($name, $id))) {
        flash('err', '"' . $name . '" is already a supplier.');
        redirect($back);
    }
    $gst = mb_strtoupper(trim(post('gstin')));
    if ($gst !== '' && !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $gst)) {
        flash('err', 'A GSTIN has 15 characters and starts with the two-digit state code.');
        redirect($back);
    }
    $data = array('name' => mb_substr($name, 0, 140), 'contact' => mb_substr(post('contact'), 0, 100), 'phone' => mb_substr(post('phone'), 0, 30), 'email' => mb_substr(post('email'), 0, 120), 'gstin' => $gst,
        'state' => mb_substr(post('state'), 0, 60), 'address' => mb_substr(post('address'), 0, 300), 'credit_days' => max(0, min(365, (int) post('credit_days'))), 'supplies' => mb_substr(post('supplies'), 0, 200));
    if ($id) {
        $data['is_active'] = post('is_active') === '0' ? 0 : 1;
        update('pur_suppliers', $data, 'id = ?', array($id));
    } else {
        $data['code'] = next_no('pur_sup');
        insert('pur_suppliers', $data);
    }
    log_activity($id ? 'Supplier changed' : 'Supplier added', $name);
    flash('ok', $name . ($id ? ' saved.' : ' added.'));
    redirect('purchasing.php?tab=sup');
}

// ---------- purchase order: from Material needs ----------
if ($do === 'po_from_needs') {
    $sup = row('SELECT * FROM pur_suppliers WHERE id = ? AND is_active = 1', array((int) post('supplier_id')));
    $pick = isset($_POST['pick']) && is_array($_POST['pick']) ? array_map('intval', $_POST['pick']) : array();
    $qtys = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
    if (!$sup || (!$pick && empty($_POST['cpick']))) {
        flash('err', 'Tick at least one line and choose the supplier.');
        redirect('purchasing.php?tab=needs');
    }
    $lines = array();
    $by = array(); // option id => line
    foreach (pur_needs() as $n) {
        $q = isset($qtys[$n['option_id']]) ? round(num($qtys[$n['option_id']]), 2) : 0;
        if (in_array($n['option_id'], $pick, true) && $q > 0) {
            $by[$n['option_id']] = array('option_id' => $n['option_id'], 'unit' => $n['unit'], 'qty' => $q, 'rate' => $n['rate'], 'gst_pct' => 18);
        }
    }
    // board sheets from the cutting plans: any library option that stands for a board or back sheet of the box builder
    $cpick = isset($_POST['cpick']) && is_array($_POST['cpick']) ? array_map('intval', $_POST['cpick']) : array();
    $cqty = isset($_POST['cqty']) && is_array($_POST['cqty']) ? $_POST['cqty'] : array();
    if ($cpick) {
        foreach (pur_cut_map() as $m) {
            foreach ($m['opts'] as $o) {
                $q = isset($cqty[$o['option_id']]) ? (float) ceil(num($cqty[$o['option_id']])) : 0;
                if (!in_array($o['option_id'], $cpick, true) || $q <= 0 || $q > 5000) {
                    continue;
                }
                if (isset($by[$o['option_id']])) {
                    $by[$o['option_id']]['qty'] += $q;
                } else {
                    $by[$o['option_id']] = array('option_id' => $o['option_id'], 'unit' => $o['unit'], 'qty' => $q, 'rate' => $o['rate'], 'gst_pct' => 18);
                }
                $cpick = array_diff($cpick, array($o['option_id'])); // an option linked to two board lines is counted once
            }
        }
    }
    $lines = array_values($by);
    if (!$lines) {
        flash('err', 'Enter a quantity for the lines you ticked.');
        redirect('purchasing.php?tab=needs');
    }
    $pdo->beginTransaction();
    $no = next_no('pur_po');
    $pid = insert('pur_orders', array('po_no' => $no, 'po_date' => $today, 'supplier_id' => $sup['id'], 'status' => 'draft', 'by_name' => mb_substr($USER['name'], 0, 80)));
    foreach ($lines as $l) {
        $l['po_id'] = $pid;
        insert('pur_order_lines', $l);
    }
    $pdo->commit();
    log_activity('Purchase order drafted', $no, $sup['name'] . ' · ' . count($lines) . ' lines from Material needs');
    flash('ok', $no . ' is drafted for ' . $sup['name'] . '. Check the rates, then mark it as sent.');
    redirect('pur_po.php?id=' . $pid);
}

// ---------- purchase order: save ----------
if ($do === 'po_save') {
    $o = $id ? row('SELECT * FROM pur_orders WHERE id = ?', array($id)) : null;
    $back = 'pur_po.php' . ($id ? '?id=' . $id : '');
    if ($id && (!$o || $o['status'] !== 'draft')) {
        flash('err', 'Only a draft can be changed.');
        redirect('purchasing.php?tab=po');
    }
    $sup = row('SELECT * FROM pur_suppliers WHERE id = ?', array((int) post('supplier_id')));
    $date = date_or_null(post('po_date'));
    if (!$sup || !$date) {
        flash('err', 'Choose the supplier and the order date.');
        redirect($back);
    }
    $lines = array();
    $n = isset($_POST['l_qty']) && is_array($_POST['l_qty']) ? count($_POST['l_qty']) : 0;
    $arr = function ($k, $i) {
        return isset($_POST[$k][$i]) ? trim((string) $_POST[$k][$i]) : '';
    };
    for ($i = 0; $i < $n && $i < 200; $i++) {
        $q = round(num($arr('l_qty', $i)), 2);
        $opt = (int) $arr('l_opt', $i);
        $text = mb_substr($arr('l_text', $i), 0, 200);
        if ($q <= 0 || (!$opt && $text === '')) {
            continue;
        }
        $unit = mb_substr($arr('l_unit', $i), 0, 20);
        if ($opt) {
            $u = val('SELECT i.unit FROM lib_item_options o JOIN lib_items i ON i.id = o.item_id WHERE o.id = ?', array($opt));
            if ($u === null || $u === false) {
                continue;
            }
            $unit = $u;
            $text = '';
        }
        $lines[] = array('option_id' => $opt ? $opt : null, 'colour' => mb_substr($arr('l_col', $i), 0, 60), 'item_text' => $text, 'unit' => $unit !== '' ? $unit : 'piece', 'qty' => $q,
            'rate' => round(max(0, num($arr('l_rate', $i))), 2), 'gst_pct' => max(0, min(28, round(num($arr('l_gst', $i)), 2))));
    }
    if (!$lines) {
        flash('err', 'Add at least one line with a quantity.');
        redirect($back);
    }
    $send = post('then') === 'sent';
    if ($send) {
        foreach ($lines as $l) {
            if ($l['rate'] <= 0) {
                flash('err', 'Enter the rate on every line before the order goes to the supplier.');
                redirect($back);
            }
        }
    }
    $exp = date_or_null(post('expected_date'));
    $pdo->beginTransaction();
    $head = array('po_date' => $date, 'supplier_id' => $sup['id'], 'expected_date' => $exp, 'status' => $send ? 'sent' : 'draft', 'note' => mb_substr(post('note'), 0, 300));
    if ($id) {
        update('pur_orders', $head, 'id = ?', array($id));
        q('DELETE FROM pur_order_lines WHERE po_id = ?', array($id));
        $no = $o['po_no'];
    } else {
        $no = next_no('pur_po');
        $id = insert('pur_orders', $head + array('po_no' => $no, 'by_name' => mb_substr($USER['name'], 0, 80)));
    }
    foreach ($lines as $l) {
        $l['po_id'] = $id;
        insert('pur_order_lines', $l);
    }
    $pdo->commit();
    log_activity($send ? 'Purchase order sent' : 'Purchase order saved', $no, $sup['name'] . ' · ' . count($lines) . ' lines');
    flash('ok', $no . ($send ? ' is marked as sent to ' . $sup['name'] . '. Print it or send it on WhatsApp.' : ' saved as a draft.'));
    redirect('pur_po.php?id=' . $id);
}
if ($do === 'po_cancel' || $do === 'po_reopen') {
    $o = pur_order($id);
    if (!$o || !in_array($o['status'], array('draft', 'sent'), true) || val('SELECT COUNT(*) FROM pur_grn WHERE po_id = ?', array($id))) {
        flash('err', 'An order with goods received cannot be cancelled or reopened.');
        redirect('pur_po.php?id=' . $id);
    }
    update('pur_orders', array('status' => $do === 'po_cancel' ? 'cancelled' : 'draft'), 'id = ?', array($id));
    log_activity($do === 'po_cancel' ? 'Purchase order cancelled' : 'Purchase order back to draft', $o['po_no']);
    flash('ok', $o['po_no'] . ($do === 'po_cancel' ? ' cancelled.' : ' is a draft again.'));
    redirect($do === 'po_cancel' ? 'purchasing.php?tab=po&f=all' : 'pur_po.php?id=' . $id);
}

// ---------- goods received ----------
if ($do === 'grn') {
    $back = 'pur_po.php?id=' . $id;
    $date = date_or_null(post('grn_date'));
    $rec = isset($_POST['rec']) && is_array($_POST['rec']) ? $_POST['rec'] : array();
    if (!$date || $date > $today) {
        flash('err', 'Enter the date the goods came in; it cannot be in the future.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        $head = row('SELECT * FROM pur_orders WHERE id = ? FOR UPDATE', array($id));
        $o = $head ? pur_order($id) : null;
        if (!$o || $o['status'] !== 'sent') {
            throw new RuntimeException('Goods can be received only on an order sent to the supplier.');
        }
        $got = array();
        foreach ($o['lines'] as $l) {
            $q = isset($rec[$l['id']]) ? round(num($rec[$l['id']]), 2) : 0;
            if ($q <= 0) {
                continue;
            }
            if ($q > $l['qty'] - $l['received'] + 0.0001) {
                throw new RuntimeException($l['text'] . ': only ' . qty($l['qty'] - $l['received']) . ' (' . $l['unit'] . ') still to come.');
            }
            $got[] = array($l, $q);
        }
        if (!$got) {
            throw new RuntimeException('Enter what was received on at least one line.');
        }
        $no = next_no('pur_grn');
        $doc = mb_substr(post('doc_no'), 0, 60);
        $gid = insert('pur_grn', array('grn_no' => $no, 'po_id' => $id, 'grn_date' => $date, 'doc_no' => $doc, 'expenses' => round(max(0, num(post('expenses'))), 2), 'note' => mb_substr(post('note'), 0, 200), 'by_name' => mb_substr($USER['name'], 0, 80)));
        $asks = 0;
        if (mat_ready()) {
            mat_seed();
        }
        foreach ($got as $g) {
            list($l, $q) = $g;
            insert('pur_grn_lines', array('grn_id' => $gid, 'po_line_id' => $l['id'], 'qty' => $q));
            if ($l['option_id']) {
                // into Stock and purchases, as a purchase from this supplier
                lib_stock_move(array('item_id' => (int) val('SELECT item_id FROM lib_item_options WHERE id = ?', array($l['option_id'])), 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => $q, 'kind' => 'buy',
                    'rate' => $l['rate'] > 0 ? $l['rate'] : null, 'party' => mb_substr($o['sup_name'], 0, 60), 'ref_no' => mb_substr($o['po_no'] . ' ' . $no, 0, 40), 'move_date' => $date));
                if ($l['rate'] > 0) {
                    if (mat_ready() && val('SELECT material_id FROM lib_item_options WHERE id = ?', array($l['option_id']))) {
                        $asks += mat_ask_from_purchase($l['option_id'], $l['rate'], $q, $o['sup_name'], $o['po_no'] . ($doc !== '' ? ' · ' . $doc : ''), $date) ? 1 : 0;
                    } else {
                        update('lib_item_options', array('buy_rate' => $l['rate']), 'id = ?', array($l['option_id']));
                    }
                }
            }
        }
        $pdo->commit();
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        flash('err', $ex->getMessage());
        redirect($back);
    }
    log_activity('Goods received', $no, $o['po_no'] . ' · ' . $o['sup_name'] . ' · ' . count($got) . ' lines');
    flash('ok', $no . ': goods received on ' . $o['po_no'] . '. Library materials are in Stock and purchases.' . ($asks ? ' ' . $asks . ' rate' . ($asks === 1 ? ' differs' : 's differ') . ' from the Material master: the super admin has been asked to approve.' : ''));
    redirect($back);
}

// ---------- supplier bills and payments ----------
if ($do === 'bill_add') {
    $sup = row('SELECT * FROM pur_suppliers WHERE id = ?', array((int) post('supplier_id')));
    $date = date_or_null(post('bill_date'));
    $amt = round(num(post('amount')), 2);
    $no = trim(post('bill_no'));
    $po = (int) post('po_id');
    if (!$sup || !$date || $date > $today || $amt <= 0 || $no === '') {
        flash('err', 'Enter the supplier, the bill number, its date (not in the future) and the amount.');
        redirect('purchasing.php?tab=bills');
    }
    if ($po && (int) val('SELECT supplier_id FROM pur_orders WHERE id = ?', array($po)) !== (int) $sup['id']) {
        flash('err', 'That purchase order is on another supplier.');
        redirect('purchasing.php?tab=bills');
    }
    if (val('SELECT id FROM pur_bills WHERE supplier_id = ? AND bill_no = ?', array($sup['id'], $no))) {
        flash('err', 'Bill ' . $no . ' of ' . $sup['name'] . ' is already booked.');
        redirect('purchasing.php?tab=bills');
    }
    $due = date_or_null(post('due_date'));
    if (!$due) {
        $due = date('Y-m-d', strtotime($date . ' +' . (int) $sup['credit_days'] . ' days'));
    }
    $row = array('supplier_id' => $sup['id'], 'po_id' => $po ? $po : null, 'bill_no' => mb_substr($no, 0, 60), 'bill_date' => $date, 'due_date' => $due, 'amount' => $amt, 'note' => mb_substr(post('note'), 0, 200), 'by_name' => mb_substr($USER['name'], 0, 80));
    // the GST inside the bill, when it is given: taxable value = the amount less the GST
    $gst = trim(post('gst_amount')) === '' ? 0 : round(num(post('gst_amount')), 2);
    if (pur_gst_ready()) {
        if ($gst < 0 || $gst >= $amt) {
            flash('err', 'The GST in the bill is less than the bill amount. Leave it empty if the bill shows no GST.');
            redirect('purchasing.php?tab=bills');
        }
        if ($gst > 0) {
            $row['taxable'] = round($amt - $gst, 2);
            $row['gst_amount'] = $gst;
            $row['igst'] = pur_is_igst($sup['gstin']) ? 1 : 0;
        }
    }
    insert('pur_bills', $row);
    log_activity('Supplier bill booked', $no, $sup['name'] . ' · ' . money($amt) . ($gst > 0 && pur_gst_ready() ? ' · GST ' . money($gst) : ''));
    flash('ok', 'Bill ' . $no . ' of ' . $sup['name'] . ' booked: ' . money($amt) . ', due on ' . d($due) . '.');
    redirect('purchasing.php?tab=bills');
}
if ($do === 'pay') {
    $amt = round(num(post('amount')), 2);
    $date = date_or_null(post('pay_date'));
    $mode = in_array(post('mode'), pur_modes(), true) ? post('mode') : 'Bank transfer';
    $pdo->beginTransaction();
    try {
        $b = row('SELECT b.*, s.name AS sup_name FROM pur_bills b JOIN pur_suppliers s ON s.id = b.supplier_id WHERE b.id = ? FOR UPDATE', array((int) post('bill_id')));
        if (!$b) {
            throw new RuntimeException('That bill was not found.');
        }
        $paid = (float) val('SELECT COALESCE(SUM(amount), 0) FROM pur_payments WHERE bill_id = ?', array($b['id']));
        if (pur_ret_ready()) {
            $paid += (float) val("SELECT COALESCE(SUM(total), 0) FROM pur_returns WHERE bill_id = ? AND status = 'adjusted'", array($b['id'])); // debit notes set against this bill
        }
        if (!$date || $date > $today || $amt <= 0) {
            throw new RuntimeException('Enter the amount and the date it was paid (not in the future).');
        }
        if ($amt > $b['amount'] - $paid + 0.004) {
            throw new RuntimeException('Only ' . money($b['amount'] - $paid) . ' is due on bill ' . $b['bill_no'] . '.');
        }
        insert('pur_payments', array('bill_id' => $b['id'], 'pay_date' => $date, 'amount' => $amt, 'mode' => $mode, 'ref_no' => mb_substr(post('ref_no'), 0, 60), 'by_name' => mb_substr($USER['name'], 0, 80)));
        $pdo->commit();
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        flash('err', $ex->getMessage());
        redirect('purchasing.php?tab=bills');
    }
    log_activity('Supplier paid', $b['bill_no'], $b['sup_name'] . ' · ' . money($amt) . ' · ' . $mode);
    flash('ok', money($amt) . ' paid to ' . $b['sup_name'] . ' on bill ' . $b['bill_no'] . ' by ' . $mode . '.');
    redirect('purchasing.php?tab=bills');
}

// ---------- purchase return: material goes back to the supplier, with a debit note ----------
if ($do === 'ret_save') {
    $back = 'pur_return.php?po=' . $id;
    if (!pur_ret_ready()) {
        flash('err', 'Purchase returns need their tables. Import database/phase80.sql once.');
        redirect('purchasing.php?tab=ret');
    }
    $date = date_or_null(post('ret_date'));
    $qs = isset($_POST['q']) && is_array($_POST['q']) ? $_POST['q'] : array();
    $why = isset($_POST['why']) && is_array($_POST['why']) ? $_POST['why'] : array();
    $reasons = pur_ret_reasons();
    if (!$date || $date > $today) {
        flash('err', 'Enter the date the material left; it cannot be in the future.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        $o = row('SELECT * FROM pur_orders WHERE id = ? FOR UPDATE', array($id)) ? pur_order($id) : null;
        if (!$o) {
            throw new RuntimeException('That purchase order was not found.');
        }
        $take = array();
        $sub = 0;
        $gst = 0;
        foreach (pur_ret_lines($id) as $l) {
            $q = isset($qs[$l['id']]) ? round(num($qs[$l['id']]), 2) : 0;
            if ($q <= 0) {
                continue;
            }
            if ($q > $l['can'] + 0.0001) {
                throw new RuntimeException($l['text'] . ': at most ' . qty($l['can']) . ' ' . $l['unit'] . ' can go back (received ' . qty($l['received']) . ', already returned ' . qty($l['returned']) . ', in stock ' . qty($l['stock']) . ').');
            }
            $r = isset($why[$l['id']]) ? (string) $why[$l['id']] : '';
            if (!in_array($r, $reasons, true)) {
                throw new RuntimeException($l['text'] . ': choose the reason.');
            }
            $take[] = array($l, $q, $r);
            $a = round($q * $l['rate'], 2);
            $sub += $a;
            $gst += round($a * $l['gst_pct'] / 100, 2);
        }
        if (!$take) {
            throw new RuntimeException('Enter the quantity going back on at least one line.');
        }
        $no = next_no('pur_ret');
        $rid = insert('pur_returns', array('ret_no' => $no, 'ret_date' => $date, 'po_id' => $id, 'supplier_id' => $o['supplier_id'], 'challan' => mb_substr(trim(post('challan')), 0, 60), 'vehicle' => mb_substr(trim(post('vehicle')), 0, 40),
            'note' => mb_substr(trim(post('note')), 0, 200), 'sub' => round($sub, 2), 'gst' => round($gst, 2), 'total' => round($sub + $gst, 2), 'by_name' => mb_substr($USER['name'], 0, 80)));
        foreach ($take as $t) {
            list($l, $q, $r) = $t;
            insert('pur_return_lines', array('return_id' => $rid, 'po_line_id' => $l['id'], 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => $q, 'rate' => $l['rate'], 'gst_pct' => $l['gst_pct'], 'reason' => $r));
            lib_stock_move(array('item_id' => (int) val('SELECT item_id FROM lib_item_options WHERE id = ?', array($l['option_id'])), 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => -$q, 'kind' => 'pret',
                'rate' => $l['rate'] > 0 ? $l['rate'] : null, 'party' => mb_substr($o['sup_name'], 0, 60), 'ref_no' => mb_substr($no . ' ' . $o['po_no'], 0, 40), 'note' => mb_substr($r, 0, 120), 'move_date' => $date));
        }
        $pdo->commit();
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        flash('err', $ex->getMessage());
        redirect($back);
    }
    log_activity('Material returned to a supplier', $no, $o['sup_name'] . ' · ' . $o['po_no'] . ' · debit note ' . money($sub + $gst));
    flash('ok', $no . ' posted: ' . count($take) . ' line' . (count($take) === 1 ? '' : 's') . ' out of stock, debit note ' . money($sub + $gst) . ' on ' . $o['sup_name'] . '.');
    redirect('pur_return.php?id=' . $rid);
}

// ---------- purchase return: how the supplier settled the debit note ----------
if ($do === 'ret_settle') {
    $back = 'pur_return.php?id=' . $id;
    if (!pur_ret_ready() || !is_office()) {
        flash('err', 'Only the office can close a debit note.');
        redirect($back);
    }
    $how = post('how');
    $ref = mb_substr(trim(post('ref')), 0, 80);
    $pdo->beginTransaction();
    try {
        $r = row('SELECT * FROM pur_returns WHERE id = ? FOR UPDATE', array($id)) ? pur_return($id) : null;
        if (!$r || $r['status'] !== 'open') {
            throw new RuntimeException('That debit note is not open.');
        }
        $set = array('status' => '', 'settle_ref' => $ref, 'settled_at' => date('Y-m-d H:i:s'), 'settled_by' => mb_substr($USER['name'], 0, 80));
        if ($how === 'adjusted') {
            $bills = pur_bills('b.id = ? AND b.supplier_id = ?', array((int) post('bill_id'), $r['supplier_id']));
            if (!$bills) {
                throw new RuntimeException('Choose a bill of ' . $r['sup_name'] . '.');
            }
            if ($r['total'] > $bills[0]['due'] + 0.004) {
                throw new RuntimeException('Only ' . money($bills[0]['due']) . ' is due on bill ' . $bills[0]['bill_no'] . '; the debit note is ' . money($r['total']) . '. Choose another bill, or record a refund.');
            }
            $set['status'] = 'adjusted';
            $set['bill_id'] = $bills[0]['id'];
            $say = 'set against bill ' . $bills[0]['bill_no'];
        } elseif ($how === 'refunded') {
            if ($ref === '') {
                throw new RuntimeException('Enter the reference of the refund (UTR, cheque or receipt number).');
            }
            $set['status'] = 'refunded';
            $say = 'refund received · ' . $ref;
        } elseif ($how === 'replaced') {
            $d = date_or_null(post('rep_date'));
            if (!$d || $d > $today || $d < $r['ret_date']) {
                throw new RuntimeException('Enter the date the replacement came in: on or after the return, not in the future.');
            }
            foreach ($r['lines'] as $l) {
                lib_stock_move(array('item_id' => (int) val('SELECT item_id FROM lib_item_options WHERE id = ?', array($l['option_id'])), 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => (float) $l['qty'], 'kind' => 'prep',
                    'rate' => $l['rate'] > 0 ? $l['rate'] : null, 'party' => mb_substr($r['sup_name'], 0, 60), 'ref_no' => mb_substr($r['ret_no'] . ($ref !== '' ? ' ' . $ref : ''), 0, 40), 'note' => 'Replacement received', 'move_date' => $d));
            }
            $set['status'] = 'replaced';
            $say = 'material replaced, back in stock';
        } else {
            throw new RuntimeException('Choose how the supplier settled it.');
        }
        update('pur_returns', $set, 'id = ?', array($id));
        $pdo->commit();
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        flash('err', $ex->getMessage());
        redirect($back);
    }
    log_activity('Debit note closed', $r['ret_no'], $r['sup_name'] . ' · ' . $say);
    flash('ok', $r['ret_no'] . ': ' . $say . '.');
    redirect($back);
}


// ---------- supplier quotes for the price comparison ----------
if ($do === 'quote_add') {
    $opt = (int) post('option_id');
    $back = 'purchasing.php?tab=cmp' . ($opt ? '&opt=' . $opt : '');
    if (!pur_cmp_ready()) {
        flash('err', 'The price comparison needs its table. Import database/phase81.sql once.');
        redirect('purchasing.php?tab=cmp');
    }
    $sup = row('SELECT * FROM pur_suppliers WHERE id = ? AND is_active = 1', array((int) post('supplier_id')));
    $o = row('SELECT o.id FROM lib_item_options o WHERE o.id = ?', array($opt));
    $rate = round(num(post('rate')), 2);
    $gst = round(num(post('gst_pct')), 2);
    $moq = round(max(0, num(post('moq'))), 2);
    $lead = (int) post('lead_days');
    $date = date_or_null(post('quote_date'));
    $till = date_or_null(post('valid_till'));
    $err = '';
    if (!$sup || !$o) {
        $err = 'Choose the supplier and the material.';
    } elseif ($rate <= 0 || $rate > 10000000) {
        $err = 'Enter the rate the supplier quoted.';
    } elseif ($gst < 0 || $gst > 28) {
        $err = 'GST is from 0 to 28%.';
    } elseif ($lead < 0 || $lead > 365) {
        $err = 'Delivery is from 0 to 365 days.';
    } elseif (!$date || $date > $today) {
        $err = 'Enter the date of the quote; it cannot be in the future.';
    } elseif ($till && $till < $date) {
        $err = 'Valid till cannot be before the date of the quote.';
    }
    if ($err !== '') {
        flash('err', $err);
        redirect($back);
    }
    insert('pur_quotes', array('supplier_id' => $sup['id'], 'option_id' => $opt, 'rate' => $rate, 'gst_pct' => $gst, 'moq' => $moq, 'lead_days' => $lead, 'quote_date' => $date, 'valid_till' => $till, 'note' => mb_substr(trim(post('note')), 0, 160), 'by_name' => mb_substr($USER['name'], 0, 80)));
    log_activity('Supplier quote entered', $sup['name'], money($rate) . ' · option ' . $opt);
    flash('ok', 'Quote of ' . $sup['name'] . ' saved: ' . money($rate) . '.');
    redirect($back);
}
if ($do === 'quote_del') {
    $qt = pur_cmp_ready() ? row('SELECT q.*, s.name AS sup_name FROM pur_quotes q JOIN pur_suppliers s ON s.id = q.supplier_id WHERE q.id = ?', array($id)) : null;
    if (!$qt || !is_office()) {
        flash('err', 'Only the office can remove a quote.');
        redirect('purchasing.php?tab=cmp');
    }
    q('DELETE FROM pur_quotes WHERE id = ?', array($id));
    log_activity('Supplier quote removed', $qt['sup_name'], money($qt['rate']) . ' of ' . d($qt['quote_date']));
    flash('ok', 'Quote removed.');
    redirect('purchasing.php?tab=cmp&opt=' . (int) $qt['option_id']);
}
// a purchase order from a quote: the supplier, the material and the quoted rate
if ($do === 'po_from_quote') {
    $qt = pur_cmp_ready() ? row('SELECT q.*, s.name AS sup_name, s.is_active, i.unit FROM pur_quotes q JOIN pur_suppliers s ON s.id = q.supplier_id JOIN lib_item_options o ON o.id = q.option_id JOIN lib_items i ON i.id = o.item_id WHERE q.id = ?', array($id)) : null;
    $back = 'purchasing.php?tab=cmp' . ($qt ? '&opt=' . (int) $qt['option_id'] : '');
    $qn = round(num(post('qty')), 2);
    if (!$qt || !$qt['is_active'] || ($qt['valid_till'] !== null && $qt['valid_till'] < $today)) {
        flash('err', 'That quote cannot be ordered from: it has expired or the supplier is not in use.');
        redirect($back);
    }
    // only the supplier's latest quote for the material can be ordered from
    if ((int) val('SELECT id FROM pur_quotes WHERE supplier_id = ? AND option_id = ? ORDER BY quote_date DESC, id DESC LIMIT 1', array($qt['supplier_id'], $qt['option_id'])) !== (int) $qt['id']) {
        flash('err', $qt['sup_name'] . ' has a newer quote for this material. Order from that one.');
        redirect($back);
    }
    if ($qn <= 0 || $qn > 100000) {
        flash('err', 'Enter the quantity to order.');
        redirect($back);
    }
    if ($qt['moq'] > 0 && $qn < $qt['moq'] - 0.0001) {
        flash('err', $qt['sup_name'] . ' quoted this rate for ' . qty($qt['moq']) . ' ' . $qt['unit'] . ' or more.');
        redirect($back);
    }
    $pdo->beginTransaction();
    $no = next_no('pur_po');
    $pid = insert('pur_orders', array('po_no' => $no, 'po_date' => $today, 'supplier_id' => $qt['supplier_id'], 'status' => 'draft', 'expected_date' => $qt['lead_days'] > 0 ? date('Y-m-d', strtotime('+' . (int) $qt['lead_days'] . ' days')) : null, 'by_name' => mb_substr($USER['name'], 0, 80)));
    insert('pur_order_lines', array('po_id' => $pid, 'option_id' => $qt['option_id'], 'unit' => $qt['unit'], 'qty' => $qn, 'rate' => $qt['rate'], 'gst_pct' => $qt['gst_pct']));
    $pdo->commit();
    log_activity('Purchase order drafted', $no, $qt['sup_name'] . ' · from the quote of ' . d($qt['quote_date']) . ' at ' . money($qt['rate']));
    flash('ok', $no . ' is drafted for ' . $qt['sup_name'] . ' at the quoted rate. Check it, then mark it as sent.');
    redirect('pur_po.php?id=' . $pid);
}

redirect('purchasing.php');
