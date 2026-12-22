<?php
/**
 * Boxkart · Job Work · Leads · every save for a lead
 *   do = save      create or edit a lead
 *   do = advance   move one stage forward (to Won: also creates the client account)
 *   do = convert   make the lead a client now, at any stage (the lead stays open)
 *   do = lost      close as lost with a reason
 *   do = followup  log a follow-up note and the next date
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('leads.php');
}
$do = post('do');
$id = (int) post('id');
$pdo = db();

// ---------- create / edit ----------
if ($do === 'save') {
    $name = post('name');
    $phone = preg_replace('/\s+/', '', post('phone'));
    if ($name === '' || $phone === '') {
        flash('err', 'A lead needs both a contact name and a phone number.');
        redirect($id ? 'lead_form.php?id=' . $id : 'lead_form.php');
    }
    $link = post('location_link');
    if ($link !== '' && !preg_match('#^https?://#i', $link)) {
        $link = '';
    }
    $data = array(
        'name'          => mb_substr($name, 0, 100),
        'phone'         => mb_substr($phone, 0, 20),
        'company'       => mb_substr(post('company'), 0, 150),
        'source_id'     => (int) post('source_id') ?: null,
        'work_type_id'  => (int) post('work_type_id') ?: null,
        'owner_id'      => (int) post('owner_id') ?: null,
        'location_link' => $link !== '' ? mb_substr($link, 0, 250) : null,
        'address'       => mb_substr(post('address'), 0, 250),
    );
    $next = date_or_null(post('next_followup'));
    $note = post('notes');

    if ($id) {
        $old = row('SELECT * FROM jw_leads WHERE id = ?', array($id));
        if (!$old) {
            flash('err', 'That lead was not found.');
            redirect('leads.php');
        }
        if ($next) {
            $data['next_followup'] = $next;
        }
        update('jw_leads', $data, 'id = ?', array($id));
        jw_lead_log($id, 'Lead details edited' . ($note !== '' ? ' — ' . $note : ''));
        log_activity('Lead edited', $old['lead_no']);
        flash('ok', $old['lead_no'] . ' updated.');
        redirect('lead_view.php?id=' . $id);
    }

    $dup = row('SELECT lead_no FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE l.phone = ? AND s.name NOT IN (\'Won\', \'Lost\') LIMIT 1', array($data['phone']));
    $pdo->beginTransaction();
    try {
        $first = jw_lead_stage_by_name('New');
        $data['lead_no'] = next_no('lead');
        $data['stage_id'] = $first['id'];
        $data['stage_since'] = today();
        $data['next_followup'] = $next;
        $data['created_by'] = $USER['id'];
        $id = insert('jw_leads', $data);
        jw_lead_log($id, 'Lead created — ' . ($note !== '' ? $note : 'no note'));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Lead created', $data['lead_no'], $data['name']);
    flash('ok', $data['lead_no'] . ' saved at stage New.');
    if ($dup) {
        flash('warn', 'Note: ' . $dup['lead_no'] . ' is an open lead with the same phone number.');
    }
    redirect('lead_view.php?id=' . $id);
}

// the remaining actions work on an existing, open lead
$r = jw_leads('AND l.id = ?', array($id));
if (!$r) {
    flash('err', 'That lead was not found.');
    redirect('leads.php');
}
$l = $r[0];
if ($l['closed']) {
    flash('warn', $l['lead_no'] . ' is closed.');
    redirect('lead_view.php?id=' . $id);
}

// ---------- convert to client at any stage ----------
if ($do === 'convert') {
    if ($l['client_id']) {
        redirect('client_view.php?id=' . (int) $l['client_id']);
    }
    $company = mb_substr(post('company'), 0, 150);
    if ($company === '') {
        $company = $l['company'] !== '' && $l['company'] !== null ? $l['company'] : $l['name'];
    }
    $pdo->beginTransaction();
    try {
        $client = row('SELECT id, client_no FROM jw_clients WHERE company = ? OR (phone <> \'\' AND phone = ?) LIMIT 1', array($company, $l['phone']));
        if ($client) {
            $client_id = (int) $client['id'];
            $msg = 'linked to client ' . $client['client_no'];
        } else {
            $client_no = next_no('client');
            $client_id = insert('jw_clients', array(
                'client_no'    => $client_no,
                'name'         => $l['name'],
                'phone'        => $l['phone'],
                'company'      => $company,
                'gstin'        => mb_strtoupper(mb_substr(post('gstin'), 0, 20)),
                'address'      => $l['address'],
                'credit_limit' => max(0, num(post('limit'))),
                'terms'        => in_array(post('terms'), lookup('payment_terms'), true) ? post('terms') : 'Advance',
                'lead_id'      => $id,
                'created_by'   => $USER['id'],
            ));
            $msg = 'client ' . $client_no . ' created';
        }
        update('jw_leads', array('client_id' => $client_id), 'id = ?', array($id));
        jw_lead_log($id, 'Converted to client at stage ' . $l['stage'] . ' (' . $msg . ')');
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Lead converted to client', $l['lead_no'], $msg);
    flash('ok', $l['lead_no'] . ': ' . $msg . '. The lead stays at stage ' . $l['stage'] . '.');
    redirect('client_view.php?id=' . $client_id);
}

// ---------- advance one stage ----------
if ($do === 'advance') {
    $next = jw_next_lead_stage($l['stage']);
    $ref = post('ref');
    // the form names the stage it was opened for, so a second click cannot move the lead twice
    if (!$next || post('to') !== $next['name']) {
        flash('warn', $l['lead_no'] . ' has already moved. Check its stage.');
        redirect('lead_view.php?id=' . $id);
    }
    if ($ref === '') {
        flash('err', 'Entry criteria not met — stage unchanged.');
        redirect('lead_advance.php?id=' . $id);
    }
    $pdo->beginTransaction();
    try {
        $set = array('stage_id' => $next['id'], 'stage_since' => today());
        if ($next['name'] === 'Won') {
            $company = $l['company'] !== '' && $l['company'] !== null ? $l['company'] : $l['name'];
            $client = $l['client_id'] ? row('SELECT id, client_no FROM jw_clients WHERE id = ?', array($l['client_id'])) : null;
            if (!$client) {
                $client = row('SELECT id, client_no FROM jw_clients WHERE company = ? OR (phone <> \'\' AND phone = ?) LIMIT 1', array($company, $l['phone']));
            }
            if ($client) {
                $client_id = (int) $client['id'];
                $msg = 'linked to client ' . $client['client_no'];
            } else {
                $client_no = next_no('client');
                $client_id = insert('jw_clients', array(
                    'client_no'    => $client_no,
                    'name'         => $l['name'],
                    'phone'        => $l['phone'],
                    'company'      => $company,
                    'gstin'        => mb_strtoupper(mb_substr(post('gstin'), 0, 20)),
                    'address'      => $l['address'],
                    'credit_limit' => max(0, num(post('limit'))),
                    'terms'        => in_array(post('terms'), lookup('payment_terms'), true) ? post('terms') : 'Advance',
                    'lead_id'      => $id,
                    'created_by'   => $USER['id'],
                ));
                $msg = 'client ' . $client_no . ' created';
            }
            $set['client_id'] = $client_id;
            $set['next_followup'] = null;
            update('jw_leads', $set, 'id = ?', array($id));
            jw_lead_log($id, 'Won — ' . $ref . ' (' . $msg . ')');
            $pdo->commit();
            log_activity('Lead won', $l['lead_no'], $msg);
            flash('ok', ($l['company'] ? $l['company'] : $l['name']) . ' converted: ' . $msg . '.');
            redirect('client_view.php?id=' . $client_id);
        }
        $nf = date_or_null(post('next_followup'));
        if ($nf) {
            $set['next_followup'] = $nf;
        }
        update('jw_leads', $set, 'id = ?', array($id));
        jw_lead_log($id, $next['name'] . ' — ' . $ref);
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Lead advanced', $l['lead_no'], $l['stage'] . ' → ' . $next['name']);
    flash('ok', $l['lead_no'] . ' moved to ' . $next['name'] . '.');
    redirect('lead_view.php?id=' . $id);
}

// ---------- lost ----------
if ($do === 'lost') {
    $reason = post('reason');
    if (!in_array($reason, lookup('loss_reason'), true)) {
        flash('err', 'Choose a loss reason.');
        redirect('lead_lost.php?id=' . $id);
    }
    $lost = jw_lead_stage_by_name('Lost');
    $note = post('note');
    update('jw_leads', array('stage_id' => $lost['id'], 'stage_since' => today(), 'loss_reason' => $reason, 'next_followup' => null), 'id = ?', array($id));
    jw_lead_log($id, 'Lost — ' . $reason . ($note !== '' ? ' · ' . $note : ''));
    log_activity('Lead lost', $l['lead_no'], $reason);
    flash('ok', $l['lead_no'] . ' marked lost.');
    redirect('lead_view.php?id=' . $id);
}

// ---------- follow-up ----------
if ($do === 'followup') {
    $note = post('note');
    if ($note === '') {
        flash('err', 'Write what was discussed.');
        redirect('lead_view.php?id=' . $id);
    }
    $nf = date_or_null(post('next_followup'));
    if ($nf) {
        update('jw_leads', array('next_followup' => $nf), 'id = ?', array($id));
    }
    jw_lead_log($id, 'Follow-up — ' . $note . ($nf ? ' · next on ' . d($nf) : ''));
    flash('ok', 'Follow-up logged.');
    redirect('lead_view.php?id=' . $id);
}

redirect('leads.php');
