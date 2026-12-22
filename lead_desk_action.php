<?php
/** Boxkart · Lead desk · inbox (make a lead, dismiss), book next step, round-robin, hold */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('lead_desk.php');
}
$do = post('do');
$back = 'lead_desk.php?tab=' . preg_replace('/[^a-z]/', '', post('tab', 'work'));
$pdo = db();

if ($do === 'inbox_take' || $do === 'inbox_skip') {
    $r = row('SELECT * FROM login_requests WHERE id = ? AND lead_id IS NULL AND lead_skip = 0', array((int) post('rid')));
    if (!$r) {
        redirect($back);
    }
    if ($do === 'inbox_skip') {
        q('UPDATE login_requests SET lead_skip = 1 WHERE id = ?', array($r['id']));
        flash('ok', $r['firm'] . ' dismissed from the inbox.');
        redirect($back);
    }
    $phone = preg_replace('/\s+/', '', $r['phone']);
    $dup = row("SELECT l.id, l.lead_no FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE l.phone = ? AND s.name NOT IN ('Won', 'Lost') LIMIT 1", array($phone));
    if ($dup) {
        q('UPDATE login_requests SET lead_id = ? WHERE id = ?', array($dup['id'], $r['id']));
        flash('warn', $dup['lead_no'] . ' is already an open lead with this phone number. The request is linked to it.');
        redirect('lead_view.php?id=' . $dup['id']);
    }
    $pdo->beginTransaction();
    try {
        $first = jw_lead_stage_by_name('New');
        $src = val("SELECT id FROM jw_lead_sources WHERE name = 'Website'");
        $owner = lead_next_owner();
        $no = next_no('lead');
        $id = insert('jw_leads', array('lead_no' => $no, 'name' => mb_substr($r['contact'] !== '' ? $r['contact'] : $r['firm'], 0, 100), 'phone' => mb_substr($phone, 0, 20), 'company' => $r['firm'], 'source_id' => $src ? $src : null,
            'owner_id' => $owner, 'address' => $r['city'], 'stage_id' => $first['id'], 'stage_since' => today(), 'next_followup' => today(), 'created_by' => $USER['id']));
        jw_lead_log($id, 'Lead created from the website login request' . ($r['note'] !== '' ? ' — ' . $r['note'] : '') . ($r['trade'] !== '' ? ' · ' . $r['trade'] : ''));
        q('UPDATE login_requests SET lead_id = ? WHERE id = ?', array($id, $r['id']));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Lead created', $no, 'from the capture inbox');
    flash('ok', $no . ' created for ' . $r['firm'] . ($owner ? ' and given to ' . val('SELECT name FROM jw_people WHERE id = ?', array($owner)) : '') . '. First call is due today.');
    redirect($back);
}

// the rest work on ticked, open leads
$ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_slice(array_unique(array_map('intval', $_POST['ids'])), 0, 300) : array();
if ($do === 'share_open') {
    $ids = array_column(rows("SELECT l.id FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE l.owner_id IS NULL AND l.on_hold = 0 AND s.name NOT IN ('Won', 'Lost') ORDER BY l.id"), 'id');
    $do = 'share';
}
$leads = $ids ? rows("SELECT l.id, l.lead_no, l.owner_id FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE s.name NOT IN ('Won', 'Lost') AND l.id IN (" . implode(',', array_map('intval', $ids)) . ') ORDER BY l.id') : array();
if (!$leads) {
    flash('warn', 'Tick at least one open lead first.');
    redirect($back);
}
$n = count($leads);
if ($do === 'next') {
    $date = date_or_null(post('next_date'));
    $note = mb_substr(post('next_note'), 0, 200);
    if (!$date || $date < today()) {
        flash('err', 'Choose the date of the next step, today or later.');
        redirect($back);
    }
    foreach ($leads as $l) {
        q('UPDATE jw_leads SET next_followup = ? WHERE id = ?', array($date, $l['id']));
        jw_lead_log($l['id'], 'Next step booked for ' . d($date) . ($note !== '' ? ' — ' . $note : ''));
    }
    flash('ok', 'Next step booked on ' . d($date) . ' for ' . $n . ' lead' . ($n === 1 ? '' : 's') . '.');
} elseif ($do === 'share') {
    $names = pairs("SELECT id, name FROM jw_people WHERE role = 'owner' AND is_active = 1");
    if (!$names) {
        flash('err', 'There is no active sales owner. Add one in Master > Staff.');
        redirect($back);
    }
    $given = array();
    foreach ($leads as $l) {
        $o = lead_next_owner((int) $l['owner_id']);
        q('UPDATE jw_leads SET owner_id = ? WHERE id = ?', array($o, $l['id']));
        jw_lead_log($l['id'], 'Given to ' . $names[$o] . ' (round-robin)');
        $given[$names[$o]] = isset($given[$names[$o]]) ? $given[$names[$o]] + 1 : 1;
    }
    $t = array();
    foreach ($given as $nm => $c) {
        $t[] = $nm . ' ' . $c;
    }
    log_activity('Leads shared round-robin', $n . ' leads');
    flash('ok', $n . ' lead' . ($n === 1 ? '' : 's') . ' shared out: ' . implode(', ', $t) . '.');
} elseif ($do === 'hold' || $do === 'unhold') {
    foreach ($leads as $l) {
        q('UPDATE jw_leads SET on_hold = ? WHERE id = ?', array($do === 'hold' ? 1 : 0, $l['id']));
        jw_lead_log($l['id'], $do === 'hold' ? 'Put on hold' : 'Taken off hold');
    }
    flash('ok', $n . ' lead' . ($n === 1 ? '' : 's') . ($do === 'hold' ? ' put on hold.' : ' back in the workable list.'));
}
redirect($back);
