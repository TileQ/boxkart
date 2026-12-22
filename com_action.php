<?php
/**
 * Boxkart · Quotes and invoices · every save for a quotation or an invoice
 *   do = save       the form: go = save (draft) | preview (nothing saved) | share | gen
 *   do = mark       quotation: accepted | rejected | revise
 *   do = send       invoice: send to the client          do = cancel   cancel an invoice
 *   do = pay        record a payment on an invoice        do = delete   delete a draft
 * Every amount is worked out here from the lines sent; the totals on the form are not trusted.
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('com_quotations.php');
}
$do = post('do');
$id = (int) post('id');
$pdo = db();

if ($do === 'save') {
    $kind = post('kind') === 'i' ? 'i' : 'q';
    $q = $kind === 'q';
    $go = in_array(post('go'), array('save', 'preview', 'share', 'gen'), true) ? post('go') : 'save';
    if ($q && $go === 'gen') {
        $go = 'share';
    }
    $back = 'com_edit.php?' . ($id ? 'id=' . $id : 'kind=' . $kind);
    $old = $id ? com_doc($id) : null;
    if ($id && (!$old || $old['kind'] !== $kind || !($old['status'] === 'draft' || ($q && in_array($old['st'], array('submitted', 'review', 'revise', 'expired'), true))))) {
        flash('err', 'That document can no longer be edited.');
        redirect($q ? 'com_quotations.php' : 'com_invoices.php');
    }
    $client = row('SELECT * FROM jw_clients WHERE id = ?', array((int) post('client_id')));
    if (!$client) {
        flash('err', 'Choose the client.');
        redirect($back);
    }
    // lines
    $types = com_line_types();
    $lines = array();
    $bad = 0;
    $desc = isset($_POST['description']) && is_array($_POST['description']) ? $_POST['description'] : array();
    foreach ($desc as $i => $dsc) {
        $g = isset($_POST['gst_pct'][$i]) ? (float) $_POST['gst_pct'][$i] : 18;
        $t = isset($_POST['ltype'][$i]) && isset($types[$_POST['ltype'][$i]]) ? $_POST['ltype'][$i] : 'other';
        $l = array('ltype' => $t, 'description' => mb_substr(trim((string) $dsc), 0, 160), 'hsn' => mb_substr(trim((string) (isset($_POST['hsn'][$i]) ? $_POST['hsn'][$i] : '')), 0, 12),
            'qty' => isset($_POST['qty'][$i]) ? max(0, num($_POST['qty'][$i])) : 0, 'unit' => mb_substr(trim((string) (isset($_POST['unit'][$i]) ? $_POST['unit'][$i] : '')), 0, 12),
            'rate' => isset($_POST['rate'][$i]) ? max(0, num($_POST['rate'][$i])) : 0, 'disc_pct' => isset($_POST['disc_pct'][$i]) ? min(100, max(0, num($_POST['disc_pct'][$i]))) : 0,
            'gst_pct' => in_array($g, array(0.0, 5.0, 12.0, 18.0, 28.0), true) ? $g : 18, 'sort_order' => count($lines));
        if ($l['description'] === '' || $l['qty'] <= 0) {
            $bad = $bad ? $bad : count($lines) + 1;
        }
        $lines[] = $l;
    }
    $date = date_or_null(post('doc_date'));
    $valid = date_or_null(post('valid_until'));
    $due = date_or_null(post('due_date'));
    $term = row('SELECT * FROM com_terms WHERE name = ?', array(post('terms_name')));
    $disc = row('SELECT * FROM com_discounts WHERE name = ?', array(post('disc_name')));
    $head = array(
        'kind' => $kind, 'client_id' => $client['id'], 'title' => mb_substr(post('title'), 0, 120), 'project_ref' => mb_substr(post('project_ref'), 0, 60),
        'template_id' => (int) post('template_id') ?: null, 'intro' => mb_substr(post('intro'), 0, 300), 'terms' => mb_substr(isset($_POST['terms']) ? trim((string) $_POST['terms']) : '', 0, 2000),
        'notes' => mb_substr(post('notes'), 0, 600), 'terms_name' => $term ? $term['name'] : null, 'adv_pct' => $term ? $term['adv_pct'] : null,
        'disc_type' => post('disc_type') === 'flat' ? 'flat' : 'pct', 'disc_value' => max(0, num(post('disc_value'))), 'disc_name' => $disc ? $disc['name'] : null,
        'doc_date' => $date ? $date : today(), 'valid_until' => $q ? $valid : null, 'due_date' => $q ? null : $due, 'updated_at' => date('Y-m-d H:i:s'),
    );
    $T = com_calc($lines, $head['disc_type'], $head['disc_value'], $client['gstin']);
    $head['total'] = $T['total'];

    // preview: draw the document from what was typed, save nothing
    if ($go === 'preview') {
        $d = array_merge($head, array('doc_no' => $old ? $old['doc_no'] : '', 'company' => $client['company'], 'contact' => $client['name'], 'phone' => $client['phone'], 'gstin' => $client['gstin'], 'address' => $client['address'],
            'lines' => $lines, 'T' => $T, 'pays' => array(), 'paid' => 0, 'st' => $old ? $old['st'] : 'draft', 'decided_status' => null, 'decided_by' => null, 'decided_at' => null));
        $page = array('title' => 'Preview', 'crumb' => 'Quotes and invoices', 'active' => $q ? 'cqn' : 'cin');
        include __DIR__ . '/includes/header.php';
        echo '<div class="tools noprint" style="max-width:860px;margin:0 auto 12px;justify-content:space-between"><span class="pill p-amber">Preview — not saved. Close this tab to go back to the form.</span><button class="btn" type="button" onclick="window.print()">Print or save as PDF</button></div>';
        echo com_doc_html($d);
        include __DIR__ . '/includes/footer.php';
        exit;
    }
    if ($go !== 'save') {
        $err = '';
        if (!$lines) {
            $err = 'Add at least one line.';
        } elseif ($bad) {
            $err = 'Line ' . $bad . ' needs a description and a quantity.';
        } elseif ($T['total'] <= 0) {
            $err = 'The total is zero.';
        } elseif ($T['disc_pct_of_sub'] > (float) setting('com_max_disc', 15) + 1e-9) {
            $err = 'The discount is above the ' . qty(setting('com_max_disc', 15)) . '% limit set in Discounts.';
        } elseif ($q && (!$valid || $valid < $head['doc_date'])) {
            $err = 'The valid-until date must be on or after the quotation date.';
        } elseif (!$q && (!$due || $due < $head['doc_date'])) {
            $err = 'The due date must be on or after the invoice date.';
        }
        if ($err) {
            // keep what was typed: save it as a draft first, then show the reason
            $go = 'save';
            flash('err', $err . ' Saved as a draft instead.');
        }
    }
    $from = (int) post('from_doc_id');
    $pdo->beginTransaction();
    try {
        if ($id) {
            update('com_docs', $head, 'id = ?', array($id));
            q('DELETE FROM com_doc_lines WHERE doc_id = ?', array($id));
        } else {
            $head['status'] = 'draft';
            $head['made_by'] = $USER['name'];
            $head['created_by'] = $USER['id'];
            if (!$q && $from) {
                $src = com_doc($from);
                if ($src && $src['kind'] === 'q' && $src['st'] === 'accepted' && !$src['invoice_doc_id'] && (int) $src['client_id'] === (int) $client['id']) {
                    $head['from_doc_id'] = $from;
                }
            }
            $id = insert('com_docs', $head);
        }
        foreach ($lines as $l) {
            $l['doc_id'] = $id;
            insert('com_doc_lines', $l);
        }
        $cur = row('SELECT * FROM com_docs WHERE id = ?', array($id));
        $no = $cur['doc_no'];
        $msg = 'Draft saved.';
        if ($go !== 'save') {
            if (!$no) {
                $no = com_take_number($kind, $head['doc_date']);
                update('com_docs', array('doc_no' => $no), 'id = ?', array($id));
            }
            if ($q) {
                $re = $old && $old['st'] === 'revise';
                update('com_docs', array('status' => 'submitted', 'shared_at' => date('Y-m-d H:i:s'), 'decided_status' => null, 'decided_at' => null, 'decided_by' => null), 'id = ?', array($id));
                com_log($id, $re ? 'Revised and submitted again to the client' : 'Submitted to the client');
                $msg = $no . ' is submitted for ' . $client['company'] . ': ' . com_money($T['total']) . ', valid until ' . d($valid) . '.';
            } elseif ($go === 'gen') {
                update('com_docs', array('status' => 'generated'), 'id = ?', array($id));
                com_log($id, 'Generated');
                $msg = 'Invoice ' . $no . ' generated.';
            } else {
                update('com_docs', array('status' => 'sent', 'shared_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
                com_log($id, 'Generated and sent to the client');
                $msg = 'Invoice ' . $no . ' sent to ' . $client['company'] . ': ' . com_money($T['total']) . ', due ' . d($due) . '.';
            }
            if (!$q && $cur['from_doc_id']) {
                $src = row('SELECT id, doc_no, invoice_doc_id FROM com_docs WHERE id = ?', array($cur['from_doc_id']));
                if ($src && !$src['invoice_doc_id']) {
                    update('com_docs', array('invoice_doc_id' => $id), 'id = ?', array($src['id']));
                    com_log($src['id'], 'Invoiced as ' . $no);
                }
            }
        } else {
            com_log($id, 'Saved as draft');
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity($q ? 'Saved quotation' : 'Saved invoice', $no ? $no : 'draft', $go);
    flash('ok', $msg);
    redirect($go === 'save' ? 'com_edit.php?id=' . $id : 'com_view.php?id=' . $id);
}

// ---------- the remaining actions work on a saved document ----------
$d = com_doc($id);
if (!$d) {
    flash('err', 'That document was not found.');
    redirect('com_quotations.php');
}
$q = $d['kind'] === 'q';
$view = 'com_view.php?id=' . $id;
$name = $d['doc_no'] ? $d['doc_no'] : 'Draft';

if ($do === 'delete') {
    if ($d['status'] !== 'draft') {
        flash('err', 'Only a draft can be deleted.');
        redirect($view);
    }
    q('DELETE FROM com_docs WHERE id = ?', array($id));
    log_activity('Deleted draft ' . ($q ? 'quotation' : 'invoice'), $name);
    flash('ok', 'Draft deleted.');
    redirect($q ? 'com_quotations.php' : 'com_invoices.php');
}

if ($do === 'mark' && $q) {
    $to = post('to');
    $labels = array('accepted' => 'Marked accepted', 'rejected' => 'Marked rejected', 'revise' => 'Revision requested by the client');
    if (!isset($labels[$to]) || !in_array($d['st'], array('submitted', 'review', 'revise', 'expired'), true)) {
        flash('err', $name . ' cannot be changed from its present status.');
        redirect($view);
    }
    $why = mb_substr(post('why'), 0, 200);
    $set = array('status' => $to);
    if ($to !== 'revise') {
        $set['decided_status'] = $to;
        $set['decided_at'] = date('Y-m-d H:i:s');
        $set['decided_by'] = $USER['name'] . ' (Boxkart)';
    }
    update('com_docs', $set, 'id = ?', array($id));
    com_log($id, $labels[$to] . ($why !== '' ? ': ' . $why : ''));
    log_activity($labels[$to], $name);
    flash('ok', $name . ': ' . mb_strtolower($labels[$to]) . '.');
    redirect($view);
}

if ($do === 'send' && !$q) {
    if ($d['status'] !== 'generated' || $d['st'] === 'paid') {
        flash('err', $name . ' is not waiting to be sent.');
        redirect($view);
    }
    update('com_docs', array('status' => 'sent', 'shared_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
    com_log($id, 'Sent to the client');
    flash('ok', $name . ' sent.');
    redirect($view);
}

if ($do === 'cancel' && !$q) {
    if (in_array($d['st'], array('draft', 'cancelled', 'paid'), true)) {
        flash('err', $name . ' cannot be cancelled.');
        redirect($view);
    }
    if ($d['paid'] > 0) {
        flash('err', $name . ' has ' . com_money($d['paid']) . ' received against it and cannot be cancelled.');
        redirect($view);
    }
    $pdo->beginTransaction();
    update('com_docs', array('status' => 'cancelled'), 'id = ?', array($id));
    // the quotation it came from can be invoiced again
    q('UPDATE com_docs SET invoice_doc_id = NULL WHERE invoice_doc_id = ?', array($id));
    com_log($id, 'Cancelled');
    $pdo->commit();
    log_activity('Cancelled invoice', $name);
    flash('ok', $name . ' cancelled.');
    redirect($view);
}

if ($do === 'pay' && !$q) {
    if (in_array($d['st'], array('draft', 'cancelled', 'paid'), true)) {
        flash('err', 'A payment cannot be recorded on ' . $name . '.');
        redirect($view);
    }
    $amt = round(num(post('amount')), 2);
    $bal = $d['T']['total'] - $d['paid'];
    $date = date_or_null(post('pay_date'));
    $mode = in_array(post('mode'), array('NEFT', 'RTGS', 'IMPS', 'UPI', 'Cheque', 'Cash'), true) ? post('mode') : 'NEFT';
    if ($amt <= 0) {
        flash('err', 'Enter the amount received.');
    } elseif ($amt > $bal + 0.5) {
        flash('err', 'That is more than the balance of ' . com_money($bal) . '.');
    } elseif (!$date || $date > today()) {
        flash('err', 'Enter the date the payment was received. It cannot be in the future.');
    } else {
        $pdo->beginTransaction();
        insert('com_doc_payments', array('doc_id' => $id, 'pay_date' => $date, 'amount' => $amt, 'mode' => $mode, 'reference' => mb_substr(post('reference'), 0, 40), 'by_name' => $USER['name']));
        if ($d['status'] === 'generated') {
            update('com_docs', array('status' => 'sent'), 'id = ?', array($id));
        }
        com_log($id, 'Payment of ' . com_money($amt) . ' recorded');
        $pdo->commit();
        log_activity('Recorded invoice payment', $name, com_money($amt));
        $left = $bal - $amt;
        flash('ok', $left <= 0.5 ? $name . ' is paid in full.' : 'Recorded. Balance ' . com_money($left) . '.');
    }
    redirect($view);
}
redirect($view);
