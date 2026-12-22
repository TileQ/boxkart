<?php
/**
 * Boxkart · Job Work · Order Plan · every save for a job card
 *   do = create   release a job card from an approved quotation; its stages come from the work type's route
 *   do = stage    enter the quantity completed at a stage
 *   do = hold     put on hold with a reason        do = release   take the hold off
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('order_plan.php');
}
$do = post('do');
$pdo = db();

// ---------- create ----------
if ($do === 'create') {
    $qid = (int) post('quotation_id');
    $back = 'job_form.php?quotation_id=' . $qid;
    $q = row('SELECT * FROM jw_quotations WHERE id = ?', array($qid));
    if (!$q || $q['approval'] !== 'Approved') {
        flash('err', 'Only an approved quotation can open a job card.');
        redirect('quotations.php');
    }
    $it = row('SELECT i.*, wt.uom, wt.name AS wt_name FROM jw_quotation_items i JOIN jw_work_types wt ON wt.id = i.work_type_id WHERE i.id = ? AND i.quotation_id = ?', array((int) post('item_id'), $qid));
    $qty = num(post('qty'));
    $start = date_or_null(post('start_date'));
    $target = date_or_null(post('target_date'));
    if (!$it || $qty <= 0 || !$start || !$target) {
        flash('err', 'Choose the work type, and enter the planned quantity, start date and target date.');
        redirect($back);
    }
    if ($target < $start) {
        flash('err', 'The target date cannot be before the start date.');
        redirect($back);
    }
    $route = rows('SELECT s.id, s.name, s.default_resource FROM jw_work_type_routes r JOIN jw_stages s ON s.id = r.stage_id WHERE r.work_type_id = ? ORDER BY r.sort_order', array($it['work_type_id']));
    if (!$route) {
        flash('err', 'The work type "' . $it['wt_name'] . '" has no production route. Set it in Master → Work type master.');
        redirect($back);
    }
    $client = jw_client($q['client_id']);
    $override = mb_substr(post('credit_override'), 0, 250);
    if ($client['over_limit'] && $override === '') {
        flash('err', $client['company'] . ' is over the credit limit. Enter the override reason to release this job card.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        $job_no = next_no('job');
        $jid = insert('jw_jobs', array(
            'job_no' => $job_no, 'quotation_id' => $qid, 'client_id' => $q['client_id'], 'work_type_id' => $it['work_type_id'], 'work_name' => $it['wt_name'],
            'qty' => $qty, 'uom' => $it['uom'], 'start_date' => $start, 'target_date' => $target, 'notes' => mb_substr(post('notes'), 0, 480),
            'credit_override' => $client['over_limit'] ? $override : null, 'created_by' => $USER['id'],
        ));
        foreach ($route as $n => $s) {
            // the operator starts as the person named in the stage's default resource ("Assembly 2 · Vinoth" -> Vinoth)
            $parts = explode(' · ', (string) $s['default_resource']);
            insert('jw_job_stages', array('job_id' => $jid, 'stage_id' => $s['id'], 'stage_name' => $s['name'], 'sort_order' => $n + 1, 'planned_qty' => $qty, 'operator' => trim(end($parts))));
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Job card released', $job_no, $q['quote_no'] . ' · ' . $it['wt_name'] . ($client['over_limit'] ? ' · credit override' : ''));
    flash('ok', 'Job card ' . $job_no . ' released with ' . count($route) . ' stages.');
    redirect('job_view.php?id=' . $jid);
}

$id = (int) post('id');
$j = jw_job($id);
if (!$j) {
    flash('err', 'That job card was not found.');
    redirect('order_plan.php');
}

// ---------- stage update ----------
if ($do === 'stage') {
    $cur = null;
    $prev = null;
    foreach ($j['stages'] as $s) {
        if ((int) $s['id'] === (int) post('stage_id')) {
            $cur = $s;
            break;
        }
        $prev = $s;
    }
    $date = date_or_null(post('log_date'));
    if (!$cur || !$date) {
        flash('err', 'Choose the stage and the date.');
        redirect('job_stage.php?id=' . $id);
    }
    $done = max(0, min(num(post('done')), (float) $cur['planned_qty']));
    $capped = '';
    // a stage cannot be further along than the one before it
    if ($prev && $done > $prev['done_qty']) {
        $done = (float) $prev['done_qty'];
        $capped = ' Capped at ' . qty($done) . ' — ' . $prev['stage_name'] . ' has not gone further.';
    }
    $rej = max(0, num(post('rejected')));
    $ops = people('operator');
    $op = in_array(post('operator'), $ops, true) ? post('operator') : $cur['operator'];
    $remarks = mb_substr(post('remarks'), 0, 250);
    $pdo->beginTransaction();
    try {
        update('jw_job_stages', array('done_qty' => $done, 'rejected_qty' => $rej, 'operator' => $op, 'completed_on' => $done >= $cur['planned_qty'] ? $date : null), 'id = ?', array($cur['id']));
        insert('jw_job_stage_logs', array('job_stage_id' => $cur['id'], 'log_date' => $date, 'done_qty' => $done, 'rejected_qty' => $rej, 'operator' => $op, 'remarks' => $remarks, 'user_id' => $USER['id']));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Stage updated', $j['job_no'], $cur['stage_name'] . ' ' . qty($done) . ' / ' . qty($cur['planned_qty']));
    flash($capped ? 'warn' : 'ok', $j['job_no'] . ' · ' . $cur['stage_name'] . ' updated to ' . qty($done) . ' ' . $j['uom'] . '.' . $capped);
    redirect('job_view.php?id=' . $id);
}

// ---------- hold / release ----------
if ($do === 'hold') {
    $reason = post('reason');
    if (!in_array($reason, lookup('hold_reason'), true)) {
        flash('err', 'Choose a reason.');
        redirect('job_hold.php?id=' . $id);
    }
    $detail = post('detail');
    update('jw_jobs', array('hold_reason' => mb_substr($reason . ($detail !== '' ? ' — ' . $detail : ''), 0, 250)), 'id = ?', array($id));
    log_activity('Job card on hold', $j['job_no'], $reason);
    flash('ok', $j['job_no'] . ' on hold.');
    redirect('job_view.php?id=' . $id);
}
if ($do === 'release') {
    update('jw_jobs', array('hold_reason' => null), 'id = ?', array($id));
    log_activity('Job card released from hold', $j['job_no']);
    flash('ok', $j['job_no'] . ' released.');
    redirect('job_view.php?id=' . $id);
}
redirect('order_plan.php');
