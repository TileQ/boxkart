<?php
/**
 * Boxkart · Job Work · Material · every save for inward and outward
 *   do = grn        save a goods receipt note with its items
 *   do = dc         save a delivery challan with its items
 *   do = delivered  mark a challan as delivered
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('material.php');
}
$do = post('do');
$pdo = db();

if ($do === 'delivered') {
    $d = row('SELECT * FROM jw_dc WHERE id = ?', array((int) post('id')));
    if ($d) {
        update('jw_dc', array('status' => 'Delivered'), 'id = ?', array($d['id']));
        log_activity('Challan delivered', $d['dc_no']);
        flash('ok', $d['dc_no'] . ' marked as delivered.');
        redirect('dc_view.php?id=' . $d['id']);
    }
    redirect('material.php?tab=dc');
}

$job = jw_job((int) post('job_id'));
if (!$job) {
    flash('err', 'Choose the job card.');
    redirect($do === 'dc' ? 'dc_form.php' : 'grn_form.php');
}
$uoms = lookup('uom');

// ---------- GRN ----------
if ($do === 'grn') {
    $back = 'grn_form.php?job_id=' . $job['id'];
    $date = date_or_null(post('grn_date'));
    $items = array();
    $mats = isset($_POST['material']) && is_array($_POST['material']) ? $_POST['material'] : array();
    foreach ($mats as $i => $m) {
        $m = trim((string) $m);
        $qty = isset($_POST['qty'][$i]) ? num($_POST['qty'][$i]) : 0;
        if ($m === '' || $qty <= 0) {
            continue;
        }
        $u = isset($_POST['uom'][$i]) && in_array($_POST['uom'][$i], $uoms, true) ? $_POST['uom'][$i] : 'Nos';
        $own = isset($_POST['ownership'][$i]) && $_POST['ownership'][$i] === 'Factory purchase' ? 'Factory purchase' : 'Client-supplied';
        $items[] = array('material' => mb_substr($m, 0, 120), 'uom' => $u, 'qty' => $qty, 'ownership' => $own);
    }
    if (!$date || !$items) {
        flash('err', 'Enter the received date and at least one item with a quantity.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        $no = next_no('grn');
        $gid = insert('jw_grn', array('grn_no' => $no, 'grn_date' => $date, 'job_id' => $job['id'], 'client_id' => $job['client_id'],
            'location' => in_array(post('location'), lookup('store_location'), true) ? post('location') : '', 'received_by' => in_array(post('received_by'), people('store'), true) ? post('received_by') : '',
            'ref_no' => mb_substr(post('ref_no'), 0, 80), 'created_by' => $USER['id']));
        foreach ($items as $it) {
            $it['grn_id'] = $gid;
            insert('jw_grn_items', $it);
        }
        $pdo->commit();
        cmat_pull_grn(); // client-supplied lines go into the client material store, against the job card
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('GRN saved', $no, $job['job_no'] . ' · ' . count($items) . ' items');
    flash('ok', $no . ' saved with ' . count($items) . ' item' . (count($items) === 1 ? '' : 's') . '.');
    redirect('grn_view.php?id=' . $gid);
}

// ---------- delivery challan ----------
if ($do === 'dc') {
    $back = 'dc_form.php?job_id=' . $job['id'];
    $date = date_or_null(post('dc_date'));
    $types = array('Finished goods', 'Part dispatch', 'Return', 'Scrap');
    $type = in_array(post('dc_type'), $types, true) ? post('dc_type') : 'Finished goods';
    $stock = array();
    foreach (jw_job_stock($job['id']) as $s) {
        $stock[$s['mat']] = $s['bal'];
    }
    $items = array();
    $names = isset($_POST['item']) && is_array($_POST['item']) ? $_POST['item'] : array();
    foreach ($names as $i => $m) {
        $m = trim((string) $m);
        $qty = isset($_POST['qty'][$i]) ? num($_POST['qty'][$i]) : 0;
        if ($m === '' || $qty <= 0) {
            continue;
        }
        // material that came in against this job card cannot go out in a larger quantity than is on hand
        if (isset($stock[$m])) {
            if ($qty > $stock[$m] + 0.0001) {
                flash('err', $m . ': ' . qty($qty) . ' is more than the ' . qty($stock[$m]) . ' on hand for ' . $job['job_no'] . '.');
                redirect($back);
            }
            $stock[$m] -= $qty;
        }
        $u = isset($_POST['uom'][$i]) ? mb_substr(trim((string) $_POST['uom'][$i]), 0, 20) : 'Nos';
        $k = isset($_POST['item_type'][$i]) && in_array($_POST['item_type'][$i], $types, true) ? $_POST['item_type'][$i] : 'Finished goods';
        $items[] = array('item' => mb_substr($m, 0, 150), 'uom' => $u !== '' ? $u : 'Nos', 'qty' => $qty, 'item_type' => $k);
    }
    if (!$date || !$items) {
        flash('err', 'Enter the dispatch date and at least one item with a quantity going out.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        $no = next_no('dc');
        $did = insert('jw_dc', array('dc_no' => $no, 'dc_date' => $date, 'job_id' => $job['id'], 'client_id' => $job['client_id'], 'dc_type' => $type,
            'vehicle' => mb_substr(post('vehicle'), 0, 60), 'dispatched_by' => in_array(post('dispatched_by'), people('dispatch'), true) ? post('dispatched_by') : '',
            'status' => 'In transit', 'created_by' => $USER['id']));
        foreach ($items as $it) {
            $it['dc_id'] = $did;
            insert('jw_dc_items', $it);
        }
        // a finished-goods challan closes the Dispatch stage of the job card
        if ($type === 'Finished goods') {
            q("UPDATE jw_job_stages SET done_qty = planned_qty, completed_on = ? WHERE job_id = ? AND stage_name = 'Dispatch'", array($date, $job['id']));
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('DC saved', $no, $job['job_no'] . ' · ' . $type . ' · ' . count($items) . ' items');
    flash('ok', $no . ' saved with ' . count($items) . ' item' . (count($items) === 1 ? '' : 's') . '.');
    redirect('dc_view.php?id=' . $did);
}
redirect('material.php');
