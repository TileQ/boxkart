<?php
/** Boxkart · Store · save issue and return slips, stock counts */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !mm_ready()) {
    redirect('stock_issue.php');
}
$pdo = db();
$do = post('do');

// ---------- issue slip, return slip ----------
if ($do === 'slip_save') {
    $kind = post('kind') === 'return' ? 'return' : 'issue';
    $back = 'stock_issue.php?new=' . $kind;
    $date = date_or_null(post('slip_date'));
    $taken = trim(post('taken_by'));
    $tg = explode(':', post('target') . ':');
    $T = mm_targets();
    $rk = $tg[0];
    $rid = (int) $tg[1];
    if (!$date || $date > today() || $taken === '' || !in_array($rk, array('order', 'job', 'other'), true) || ($rk !== 'other' && !isset($T[$rk][$rid]))) {
        flash('err', 'Enter the date, what the material is for and who ' . ($kind === 'issue' ? 'took it' : 'brought it back') . '.');
        redirect($back);
    }
    $ref = $rk === 'order' ? (string) val('SELECT order_no FROM orders WHERE id = ?', array($rid)) : ($rk === 'job' ? (string) val('SELECT job_no FROM jw_jobs WHERE id = ?', array($rid)) : '');
    $LN = mm_lines();
    $ln = isset($_POST['line']) && is_array($_POST['line']) ? $_POST['line'] : array();
    $qt = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
    $want = array();
    foreach ($ln as $i => $k) {
        $qv = isset($qt[$i]) ? round(num($qt[$i]) * 2) / 2 : 0;
        if ($k === '' || $qv <= 0) {
            continue;
        }
        if (!isset($LN[$k])) {
            flash('err', 'One of the materials is not in the library any more.');
            redirect($back);
        }
        $want[$k] = (isset($want[$k]) ? $want[$k] : 0) + $qv;
    }
    if (!$want) {
        flash('err', 'Add at least one material with its quantity.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        // check the stock inside the transaction, with the rows locked
        foreach ($want as $k => $qv) {
            $l = $LN[$k];
            $have = (float) val('SELECT COALESCE(SUM(qty), 0) FROM lib_stock WHERE option_id = ? AND colour = ? FOR UPDATE', array($l['option_id'], $l['colour']));
            if ($kind === 'issue' && $have < $qv) {
                $pdo->rollBack();
                flash('err', 'Only ' . qty($have) . ' ' . $l['unit'] . ' of ' . $l['name'] . ' in stock: ' . qty($qv) . ' cannot be issued. Nothing was saved.');
                redirect($back);
            }
        }
        $no = next_no('mi_slip');
        $sid = insert('mi_slips', array('slip_no' => $no, 'slip_date' => $date, 'kind' => $kind, 'ref_kind' => $rk, 'ref_no' => mb_substr($ref, 0, 40), 'order_id' => $rk === 'order' ? $rid : null, 'job_id' => $rk === 'job' ? $rid : null,
            'taken_by' => mb_substr($taken, 0, 80), 'note' => mb_substr(post('note'), 0, 160), 'by_name' => mb_substr($USER['name'], 0, 80)));
        $tot = 0;
        $low = array();
        foreach ($want as $k => $qv) {
            $l = $LN[$k];
            $amt = round($qv * $l['rate'], 2);
            $tot += $amt;
            insert('mi_lines', array('slip_id' => $sid, 'item_id' => $l['item_id'], 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => $qv, 'rate' => $l['rate'], 'amount' => $amt));
            $on = lib_stock_move(array('item_id' => $l['item_id'], 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => ($kind === 'issue' ? -1 : 1) * $qv, 'kind' => $kind === 'issue' ? 'issue' : 'floor',
                'rate' => $l['rate'] > 0 ? $l['rate'] : null, 'party' => mb_substr($taken, 0, 60), 'ref_no' => $no, 'note' => mb_substr($ref !== '' ? $ref : 'Factory use', 0, 120), 'move_date' => $date));
            $ro = (float) val('SELECT reorder_level FROM lib_items WHERE id = ?', array($l['item_id']));
            if ($kind === 'issue' && $ro > 0 && $on <= $ro) {
                $low[] = $l['name'] . ' (' . qty($on) . ')';
            }
        }
        update('mi_slips', array('amount' => round($tot, 2)), 'id = ?', array($sid));
        if ($rk === 'order') {
            order_log($rid, 'Store slip ' . $no . ': material ' . ($kind === 'issue' ? 'issued from' : 'returned to') . ' the store');
        }
        $pdo->commit();
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    log_activity($kind === 'issue' ? 'Material issued' : 'Material returned from the floor', $no, ($ref !== '' ? $ref : 'Factory use') . ' · ' . money($tot));
    if ($low) {
        flash('warn', 'Low stock: ' . implode(', ', $low) . '.');
    }
    flash('ok', $no . ' saved: ' . count($want) . ' material' . (count($want) === 1 ? '' : 's') . ', ' . money($tot) . ' at purchase rates.');
    redirect('stock_issue.php?id=' . $sid);
}

// ---------- stock count ----------
if ($do === 'count_new') {
    $date = date_or_null(post('count_date'));
    $cat = post('cat');
    if (!$date || $date > today()) {
        flash('err', 'Enter the date of the count.');
        redirect('stock_count.php');
    }
    if (val("SELECT id FROM sc_counts WHERE status = 'draft' AND cat = ?", array($cat))) {
        flash('err', 'A count of this part of the store is still open. Post or delete it first.');
        redirect('stock_count.php');
    }
    $LN = mm_lines($cat !== '' && isset(lib_categories()[$cat]) ? $cat : '');
    if (!$LN) {
        flash('err', 'There is no material to count.');
        redirect('stock_count.php');
    }
    $pdo->beginTransaction();
    $cid = insert('sc_counts', array('count_no' => next_no('sc_count'), 'count_date' => $date, 'cat' => mb_substr($cat, 0, 40), 'note' => mb_substr(post('note'), 0, 160), 'by_name' => mb_substr($USER['name'], 0, 80)));
    foreach ($LN as $l) {
        insert('sc_lines', array('count_id' => $cid, 'item_id' => $l['item_id'], 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'sys_qty' => $l['qty'], 'rate' => $l['rate']));
    }
    $pdo->commit();
    flash('ok', 'Count sheet made with ' . count($LN) . ' lines. Print it, count, then enter what was found.');
    redirect('stock_count.php?id=' . $cid);
}
$C = row('SELECT * FROM sc_counts WHERE id = ?', array((int) post('id')));
if (!$C || $C['status'] !== 'draft') {
    flash('err', 'That count is closed.');
    redirect('stock_count.php');
}
$back = 'stock_count.php?id=' . $C['id'];
if ($do === 'count_del') {
    q('DELETE FROM sc_lines WHERE count_id = ?', array($C['id']));
    q('DELETE FROM sc_counts WHERE id = ?', array($C['id']));
    log_activity('Stock count deleted', $C['count_no']);
    flash('ok', $C['count_no'] . ' deleted. Stock was not changed.');
    redirect('stock_count.php');
}
if ($do === 'count_save' || $do === 'count_post') {
    $in = isset($_POST['c']) && is_array($_POST['c']) ? $_POST['c'] : array();
    foreach (rows('SELECT id FROM sc_lines WHERE count_id = ?', array($C['id'])) as $l) {
        if (isset($in[$l['id']])) {
            $v = trim((string) $in[$l['id']]);
            q('UPDATE sc_lines SET counted = ? WHERE id = ?', array($v === '' || !is_numeric($v) || $v < 0 ? null : round((float) $v, 2), $l['id']));
        }
    }
    if ($do === 'count_save') {
        flash('ok', 'Saved. Stock changes when the count is posted.');
        redirect($back);
    }
    if ($USER['role'] !== 'super_admin' && $USER['role'] !== 'admin') {
        flash('err', 'Saved. Only the super admin or the admin posts a count, because it changes the stock.');
        redirect($back);
    }
    $L = rows('SELECT l.*, i.brand, i.name, o.label FROM sc_lines l JOIN lib_items i ON i.id = l.item_id JOIN lib_item_options o ON o.id = l.option_id WHERE l.count_id = ? AND l.counted IS NOT NULL', array($C['id']));
    if (!$L) {
        flash('err', 'Enter what was counted on at least one line.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        $n = 0;
        $val = 0;
        foreach ($L as $l) {
            // the difference is taken against the stock of this moment, so movements made since the sheet was printed are kept
            $now = (float) val('SELECT COALESCE(SUM(qty), 0) FROM lib_stock WHERE option_id = ? AND colour = ? FOR UPDATE', array($l['option_id'], $l['colour']));
            $diff = round((float) $l['counted'] - $now, 2);
            q('UPDATE sc_lines SET sys_qty = ? WHERE id = ?', array($now, $l['id']));
            if (abs($diff) < 0.005) {
                continue;
            }
            lib_stock_move(array('item_id' => $l['item_id'], 'option_id' => $l['option_id'], 'colour' => $l['colour'], 'qty' => $diff, 'kind' => 'count', 'rate' => $l['rate'] > 0 ? $l['rate'] : null,
                'ref_no' => $C['count_no'], 'note' => 'Counted ' . qty($l['counted']) . ', the books said ' . qty($now), 'move_date' => $C['count_date']));
            $n++;
            $val += $diff * (float) $l['rate'];
        }
        update('sc_counts', array('status' => 'posted', 'diff_value' => round($val, 2), 'posted_by' => mb_substr($USER['name'], 0, 80), 'posted_at' => date('Y-m-d H:i:s')), 'id = ?', array($C['id']));
        $pdo->commit();
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    log_activity('Stock count posted', $C['count_no'], $n . ' line' . ($n === 1 ? '' : 's') . ' corrected · ' . ($val < 0 ? '-' : '+') . money(abs($val)));
    flash('ok', $C['count_no'] . ' posted: ' . $n . ' line' . ($n === 1 ? '' : 's') . ' corrected, ' . ($val < 0 ? 'short by ' : 'over by ') . money(abs($val)) . ' at purchase rates.');
    redirect($back);
}
redirect('stock_count.php');
