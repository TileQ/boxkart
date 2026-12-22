<?php
/** Boxkart · Partners · every save of the Registration desk and Partner assignments screens (JSON): fl_partner, fl_job, fl_bridge, fl_read */
require __DIR__ . '/includes/init.php';

function pa_out($a)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a);
    exit;
}
if (!is_post()) {
    redirect('partner_desk.php');
}
$do = post('do');

/* ---------- Registration desk: checks, approve, ask for information, reject, suspend, reactivate ---------- */
if ($do === 'fl_partner') {
    $p = row('SELECT * FROM partners WHERE partner_no = ?', array(post('ref')));
    if (!$p) {
        pa_out(array('ok' => false, 'msg' => 'That registration is not in the database.'));
    }
    $to = post('st');
    $msg = mb_substr(trim(isset($_POST['msg']) ? (string) $_POST['msg'] : ''), 0, 1000);
    $set = array('updated_at' => date('Y-m-d H:i:s'));
    $out = array('ok' => true);
    if (in_array($p['status'], array('pending', 'info'), true)) {
        $set['chk_id'] = post('c_id') === '1' ? 1 : 0;
        $set['chk_port'] = post('c_port') === '1' ? 1 : 0;
        $set['chk_cred'] = post('c_cred') === '1' ? 1 : 0;
        $set['desk_notes'] = mb_substr(trim(isset($_POST['notes']) ? (string) $_POST['notes'] : ''), 0, 1000);
        $set['desk_by'] = $USER['name'];
    }
    if ($to === $p['status']) {
        if (!in_array($p['status'], array('pending', 'info'), true)) {
            pa_out(array('ok' => true, 'say' => 'Nothing to save'));
        }
        if ($to === 'info' && $msg !== '' && $msg !== $p['desk_msg']) {
            $set['desk_msg'] = $msg;
            partner_log_add($p['id'], 'More information asked', $msg);
        } else {
            partner_log_add($p['id'], 'Checks saved');
        }
        $out['say'] = 'Checks saved';
    } elseif (in_array($p['status'], array('pending', 'info'), true) && $to === 'approved') {
        if (!$set['chk_id'] || !$set['chk_port'] || !$set['chk_cred']) {
            pa_out(array('ok' => false, 'msg' => 'Tick all three checks before approving.'));
        }
        $code = (string) random_int(100000, 999999);
        $set += array('status' => 'approved', 'act_code' => $code, 'approved_at' => date('Y-m-d H:i:s'), 'desk_msg' => '', 'decided_by' => $USER['name'], 'decided_at' => date('Y-m-d H:i:s'));
        partner_log_add($p['id'], 'Approved by the Registration Desk', 'ID ' . $p['partner_no']);
        log_activity('Partner approved', $p['partner_no'], $p['name']);
        $out += array('code' => $code, 'say' => $p['name'] . ' approved as ' . $p['partner_no']);
    } elseif (in_array($p['status'], array('pending', 'info'), true) && in_array($to, array('info', 'rejected'), true)) {
        if (mb_strlen($msg) < 5) {
            pa_out(array('ok' => false, 'msg' => 'Write the message to the partner.'));
        }
        $set += array('status' => $to, 'desk_msg' => $msg, 'decided_by' => $USER['name'], 'decided_at' => date('Y-m-d H:i:s'));
        partner_log_add($p['id'], $to === 'info' ? 'More information asked' : 'Rejected', $msg);
        log_activity($to === 'info' ? 'Partner asked for information' : 'Partner rejected', $p['partner_no'], $p['name']);
        $out['say'] = $p['name'] . ($to === 'info' ? ': more information asked' : ': rejected');
    } elseif ($p['status'] === 'approved' && $to === 'active') {
        // until the partner login is in place the office activates the partner itself
        $set += array('status' => 'active', 'decided_by' => $USER['name'], 'decided_at' => date('Y-m-d H:i:s'));
        partner_log_add($p['id'], 'Activated by the office');
        log_activity('Partner activated', $p['partner_no'], $p['name']);
        $out['say'] = $p['name'] . ' is active';
    } elseif (($p['status'] === 'active' && $to === 'off') || ($p['status'] === 'off' && $to === 'active')) {
        $set += array('status' => $to, 'decided_by' => $USER['name'], 'decided_at' => date('Y-m-d H:i:s'));
        partner_log_add($p['id'], $to === 'off' ? 'Suspended' : 'Reactivated');
        log_activity($to === 'off' ? 'Partner suspended' : 'Partner reactivated', $p['partner_no'], $p['name']);
        $out['say'] = $p['name'] . ($to === 'off' ? ' suspended' : ' active again');
    } else {
        pa_out(array('ok' => false, 'msg' => 'That change is not allowed from "' . $p['status'] . '".'));
    }
    update('partners', $set, 'id = ?', array($p['id']));
    pa_out($out);
}

/* ---------- Partner assignments: new, review (approve / ask for changes), fee paid, cancel, message to the partner ---------- */
if ($do === 'fl_job') {
    $a = json_decode(isset($_POST['data']) ? (string) $_POST['data'] : '', true);
    if (!is_array($a)) {
        pa_out(array('ok' => false, 'msg' => 'The assignment did not arrive.'));
    }
    $str = function ($k, $n) use ($a) {
        return mb_substr(trim(isset($a[$k]) && is_scalar($a[$k]) ? (string) $a[$k] : ''), 0, $n);
    };
    $types = partner_types();
    $id = isset($a['phpId']) ? (int) $a['phpId'] : 0;
    if (!$id) {
        // a new assignment
        $fl = $str('fl', 20);
        $p = null;
        $du = null;
        if (strpos($fl, 'D-U') === 0) {
            $du = row("SELECT id, name FROM users WHERE id = ? AND role = 'designer' AND is_active = 1", array((int) substr($fl, 3)));
        } else {
            $p = row("SELECT id, name FROM partners WHERE partner_no = ? AND status = 'active'", array($fl));
        }
        if (!$p && !$du) {
            pa_out(array('ok' => false, 'msg' => 'Choose an active partner.'));
        }
        if (!isset($types[$str('type', 10)]) || mb_strlen($str('title', 200)) < 4 || mb_strlen($str('instr', 2000)) < 10) {
            pa_out(array('ok' => false, 'msg' => 'Give the kind of work, a title and the work instructions.'));
        }
        $cid = strpos($str('cid', 20), 'PHP-') === 0 ? (int) substr($str('cid', 20), 4) : 0;
        $client = $cid ? row('SELECT id FROM jw_clients WHERE id = ?', array($cid)) : null;
        $ord = $client && $str('ref', 60) !== '' ? row('SELECT id, order_no FROM orders WHERE order_no = ? AND client_id = ?', array($str('ref', 60), $client['id'])) : null;
        $due = isset($a['due']) && (float) $a['due'] > 0 ? date('Y-m-d', (int) ((float) $a['due'] / 1000)) : null;
        $who = $p ? $p['name'] : $du['name'];
        $no = next_no('pjob');
        $id = insert('partner_jobs', array('job_no' => $no, 'partner_id' => $p ? $p['id'] : null, 'user_id' => $du ? $du['id'] : null, 'order_id' => $ord ? $ord['id'] : null, 'client_id' => $client ? $client['id'] : null, 'jtype' => $str('type', 10),
            'title' => $str('title', 200), 'ref' => $ord ? $ord['order_no'] : ($client ? '' : $str('ref', 60)), 'site' => $str('site', 255), 'due_date' => $due, 'fee' => max(0, isset($a['fee']) ? (float) $a['fee'] : 0), 'brief' => $str('instr', 2000), 'created_by' => $USER['name']));
        pjob_log_add($id, 'Assigned to ' . $who . ' by ' . $USER['name']);
        log_activity('Partner assignment made', $no, $who);
        pa_out(array('ok' => true, 'id' => $id, 'no' => $no, 'say' => $no . ' assigned to ' . $who));
    }
    $j = row('SELECT j.*, COALESCE(p.name, u.name) AS who FROM partner_jobs j LEFT JOIN partners p ON p.id = j.partner_id LEFT JOIN users u ON u.id = j.user_id WHERE j.id = ?', array($id));
    if (!$j) {
        pa_out(array('ok' => false, 'msg' => 'That assignment is not in the database.'));
    }
    $map = pjob_engine_map();
    $now = isset($map[$j['status']]) ? $map[$j['status']] : 'assigned';
    $to = $str('st', 12);
    $said = array();
    $set = array();
    if ($to !== $now) {
        if ($now === 'submitted' && $to === 'approved') {
            $set = array('status' => 'done', 'closed_at' => date('Y-m-d H:i:s'), 'review_by' => $USER['name'], 'review_at' => date('Y-m-d H:i:s'));
            pjob_log_add($id, 'Approved by ' . $USER['name'] . ': assignment completed');
            q("UPDATE site_surveys SET status = 'approved' WHERE job_id = ?", array($id));
            log_activity('Partner assignment approved', $j['job_no'], (string) $j['who']);
            $said[] = $j['job_no'] . ' completed';
            $nr = pjob_rooms_to_client($j);
            if ($nr) {
                $said[] = $nr . ' ' . ($nr === 1 ? 'room was' : 'rooms were') . " added to the client's Room Planner";
            }
        } elseif ($now === 'submitted' && $to === 'changes') {
            $m = isset($a['rev']['msg']) ? mb_substr(trim((string) $a['rev']['msg']), 0, 300) : '';
            if (mb_strlen($m) < 5) {
                pa_out(array('ok' => false, 'msg' => 'Say what should change.'));
            }
            $set = array('status' => 'changes', 'review' => $m, 'review_by' => $USER['name'], 'review_at' => date('Y-m-d H:i:s'));
            pjob_log_add($id, 'Changes asked by Boxkart', $m);
            q("UPDATE site_surveys SET status = 'draft' WHERE job_id = ?", array($id));
            $said[] = $j['job_no'] . ' sent back to ' . $j['who'];
        } elseif ($to === 'cancelled' && !in_array($now, array('approved', 'cancelled'), true)) {
            $set = array('status' => 'cancelled');
            pjob_log_add($id, 'Cancelled by Boxkart');
            log_activity('Partner assignment cancelled', $j['job_no'], (string) $j['who']);
            $said[] = $j['job_no'] . ' cancelled';
        } else {
            pa_out(array('ok' => false, 'msg' => $j['job_no'] . ' cannot go from "' . $now . '" to "' . $to . '".'));
        }
    }
    if ($str('feeSt', 10) === 'paid' && !$j['paid'] && ($j['status'] === 'done' || (isset($set['status']) && $set['status'] === 'done'))) {
        $set += array('paid' => 1, 'paid_at' => date('Y-m-d H:i:s'));
        pjob_log_add($id, 'Fee of ₹' . number_format((float) $j['fee']) . ' paid');
        $said[] = 'Fee marked paid';
    }
    // messages written by the office since the last save
    $have = (int) val('SELECT COUNT(*) FROM partner_job_msgs WHERE job_id = ?', array($id));
    $msgs = isset($a['msgs']) && is_array($a['msgs']) ? array_values($a['msgs']) : array();
    for ($i = $have; $i < count($msgs) && $i < $have + 20; $i++) {
        $t = isset($msgs[$i]['text']) ? mb_substr(trim((string) $msgs[$i]['text']), 0, 2000) : '';
        if ($t !== '' && isset($msgs[$i]['from']) && $msgs[$i]['from'] === 'b360') {
            insert('partner_job_msgs', array('job_id' => $id, 'sender' => 'b360', 'name' => $USER['name'], 'body' => $t));
            $said[] = 'Message saved for ' . $j['who'];
        }
    }
    if ($j['unread_office'] && isset($a['unreadB']) && !(int) $a['unreadB']) {
        $set['unread_office'] = 0;
    }
    if ($set) {
        update('partner_jobs', $set, 'id = ?', array($id));
    }
    pa_out(array('ok' => true, 'id' => $id, 'no' => $j['job_no'], 'say' => $said ? implode(' · ', $said) : 'Saved in the database'));
}

/* ---------- Boxkart is the bridge: an update for the client in the order's own chat; the partner is not shown ---------- */
if ($do === 'fl_bridge') {
    $j = row('SELECT j.id, j.job_no, o.order_no, o.client_id FROM partner_jobs j JOIN orders o ON o.id = j.order_id WHERE j.id = ?', array((int) post('id')));
    $t = mb_substr(trim(preg_replace('/\s+/', ' ', isset($_POST['t']) ? (string) $_POST['t'] : '')), 0, 2000);
    if (!$j) {
        pa_out(array('ok' => false, 'msg' => 'This assignment is not linked to an order, so there is no client chat to write in.'));
    }
    if (mb_strlen($t) < 5) {
        pa_out(array('ok' => false, 'msg' => 'Write the update for the client.'));
    }
    $th = row("SELECT id FROM portal_threads WHERE client_id = ? AND kind = 'chat' AND ref_type = 'order' AND ref_id = ?", array($j['client_id'], $j['order_no']));
    $tid = $th ? (int) $th['id'] : insert('portal_threads', array('client_id' => $j['client_id'], 'kind' => 'chat', 'uid' => 'p' . bin2hex(random_bytes(4)), 'ref_type' => 'order', 'ref_id' => $j['order_no'], 'title' => 'Order ' . $j['order_no'], 'last_at' => date('Y-m-d H:i:s'), 'created_at' => date('Y-m-d H:i:s')));
    $mid = insert('portal_messages', array('thread_id' => $tid, 'uid' => 'tmp' . uniqid(), 'from_who' => 'b360', 'body' => $t, 'by_name' => $USER['name'], 'created_at' => date('Y-m-d H:i:s')));
    q('UPDATE portal_messages SET uid = ? WHERE id = ?', array('S' . $mid, $mid));
    q('UPDATE portal_threads SET last_at = NOW(), office_read_at = NOW() WHERE id = ?', array($tid));
    pjob_log_add($j['id'], 'Update sent to the client by Boxkart', $t);
    pa_out(array('ok' => true, 'say' => 'Sent to the client in the chat of ' . $j['order_no']));
}
pa_out(array('ok' => false, 'msg' => 'Unknown request.'));
