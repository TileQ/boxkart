<?php
/** Boxkart · Client material · receive, issue to its order, return, note the leftover */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !cmat_ready()) {
    redirect('client_material.php');
}
$T = cmat_targets();
$ref = post('ref');
$back = 'client_material.php' . (isset($T[$ref]) ? '?ref=' . urlencode($ref) : '');
if (!isset($T[$ref])) {
    flash('err', 'Choose the order or job card this material is for.');
    redirect('client_material.php');
}
$t = $T[$ref];
$do = post('do');
$qty = round(num(post('qty')), 2);
$item = trim(preg_replace('/\s+/', ' ', post('item')));
$unit = in_array(post('unit'), cmat_units(), true) ? post('unit') : mb_substr(post('unit'), 0, 20);
if ($qty <= 0) {
    flash('err', 'Enter the quantity.');
    redirect($back);
}
$base = array('ref_type' => $t['type'], 'ref_id' => $t['id'], 'ref_no' => $t['no'], 'client_id' => $t['client_id'], 'client_name' => mb_substr($t['client'], 0, 160), 'qty' => $qty, 'note' => mb_substr(post('note'), 0, 200), 'by_name' => mb_substr($USER['name'], 0, 80));

if ($do === 'in') {
    $date = date_or_null(post('move_date'));
    if (mb_strlen($item) < 2) {
        flash('err', 'Say what the material is.');
        redirect($back);
    }
    if (!$date || $date > date('Y-m-d')) {
        flash('err', 'Enter the date it was received; it cannot be in the future.');
        redirect($back);
    }
    // the same material for the same order keeps one name, so it stays on one line
    foreach (cmat_balances($t['type'], $t['id']) as $b) {
        if (mb_strtolower($b['item']) === mb_strtolower($item) && $b['unit'] === $unit) {
            $item = $b['item'];
        }
    }
    insert('client_mat_moves', $base + array('kind' => 'in', 'item' => mb_substr($item, 0, 120), 'unit' => $unit, 'move_date' => $date, 'doc_no' => mb_substr(post('doc_no'), 0, 60)));
    log_activity('Received client material', $t['no'], qty($qty) . ' ' . $unit . ' ' . $item . ' · ' . $t['client']);
    flash('ok', qty($qty) . ' ' . $unit . ' of ' . $item . ' received for ' . $t['no'] . ' (' . $t['client'] . '). It is kept apart and can only go to this ' . ($t['type'] === 'job' ? 'job card' : 'order') . '.');
    redirect($back);
}
if ($do === 'out') {
    $K = cmat_kinds();
    $kind = post('kind');
    if (!isset($K[$kind]) || $kind === 'in') {
        flash('err', 'Choose what happened to the material.');
        redirect($back);
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // the line is locked while its balance is read, so two people cannot issue the same sheets
        q('SELECT id FROM client_mat_moves WHERE ref_type = ? AND ref_id = ? FOR UPDATE', array($t['type'], $t['id']));
        $line = null;
        foreach (cmat_balances($t['type'], $t['id']) as $b) {
            if ($b['item'] === $item && $b['unit'] === $unit) {
                $line = $b;
            }
        }
        if (!$line || $line['bal'] <= 0) {
            throw new RuntimeException('That material is no longer in the store for ' . $t['no'] . '.');
        }
        if ($qty > $line['bal'] + 0.0001) {
            throw new RuntimeException('Only ' . qty($line['bal']) . ' ' . $unit . ' of it are in the store for ' . $t['no'] . '.');
        }
        if ($kind === 'left' && trim(post('note')) === '') {
            throw new RuntimeException('Say what happens to the leftover (kept for the client, scrapped with their consent…).');
        }
        insert('client_mat_moves', $base + array('kind' => $kind, 'item' => $line['item'], 'unit' => $unit, 'move_date' => date('Y-m-d')));
        $pdo->commit();
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        flash('err', $ex->getMessage());
        redirect($back);
    }
    log_activity($K[$kind][0] . ' (client material)', $t['no'], qty($qty) . ' ' . $unit . ' ' . $item);
    flash('ok', $K[$kind][0] . ': ' . qty($qty) . ' ' . $unit . ' of ' . $item . ', ' . $t['no'] . '.');
    redirect($back);
}
redirect($back);
