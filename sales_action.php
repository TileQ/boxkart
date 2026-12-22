<?php
/**
 * Boxkart · Sales Management · every save
 *   do = master          create or edit the sales master of a month (targets, owner split, holidays)
 *   do = bands           save the two category thresholds
 *   do = record          create or update a sales record        do = record_delete   remove one
 *   do = owner_add       add a sales owner                      do = owner_toggle    enable / disable one
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('sales_dashboard.php');
}
$do = post('do');
$id = (int) post('id');
$pdo = db();

// ---------- sales master ----------
if ($do === 'master') {
    $back = 'sales_master_form.php' . ($id ? '?id=' . $id : '');
    $y = (int) post('year');
    $m = (int) post('month');
    $target = num(post('target'));
    if ($y < 2020 || $y > 2100 || $m < 1 || $m > 12 || $target <= 0) {
        flash('err', 'Choose the year and the month, and enter the monthly target.');
        redirect($back);
    }
    $ym = sprintf('%04d-%02d', $y, $m);
    if (val('SELECT COUNT(*) FROM sales_masters WHERE ym = ? AND id <> ?', array($ym, $id))) {
        flash('err', 'A sales master for that month already exists. Edit it instead.');
        redirect($back);
    }
    $split = isset($_POST['split']) && is_array($_POST['split']) ? $_POST['split'] : array();
    $valid = pairs('SELECT id, name FROM sales_owners');
    $sum = 0;
    $shares = array();
    foreach ($split as $oid => $pct) {
        $pct = max(0, num($pct));
        if (isset($valid[(int) $oid]) && $pct > 0) {
            $shares[(int) $oid] = $pct;
            $sum += $pct;
        }
    }
    if (abs($sum - 100) > 0.01) {
        flash('err', 'The owner shares must add up to 100%. They add up to ' . qty($sum) . '%.');
        redirect($back);
    }
    $hols = array();
    $hd = isset($_POST['hol_date']) && is_array($_POST['hol_date']) ? $_POST['hol_date'] : array();
    foreach ($hd as $i => $dt) {
        $dt = date_or_null($dt);
        $nm = isset($_POST['hol_name'][$i]) ? trim((string) $_POST['hol_name'][$i]) : '';
        if (!$dt) {
            continue;
        }
        if (substr($dt, 0, 7) !== $ym) {
            flash('err', 'The holiday ' . d($dt) . ' is not in the month of this sales master.');
            redirect($back);
        }
        $hols[$dt] = mb_substr($nm !== '' ? $nm : 'Holiday', 0, 80);
    }
    $data = array('ym' => $ym, 'target' => $target);
    foreach (array('leads', 'measures', 'designs', 'quotes', 'meetings', 'visits') as $k) {
        $data[$k] = max(0, (int) post($k));
    }
    $pdo->beginTransaction();
    try {
        if ($id) {
            update('sales_masters', $data, 'id = ?', array($id));
        } else {
            $data['created_by'] = $USER['id'];
            $id = insert('sales_masters', $data);
        }
        q('DELETE FROM sales_master_splits WHERE master_id = ?', array($id));
        foreach ($shares as $oid => $pct) {
            insert('sales_master_splits', array('master_id' => $id, 'owner_id' => $oid, 'pct' => $pct));
        }
        q('DELETE FROM sales_master_holidays WHERE master_id = ?', array($id));
        foreach ($hols as $dt => $nm) {
            insert('sales_master_holidays', array('master_id' => $id, 'holiday_date' => $dt, 'name' => $nm));
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Sales master saved', $ym, money($target));
    flash('ok', 'Sales master for ' . date('F Y', strtotime($ym . '-01')) . ' saved.');
    redirect('sales_master.php');
}

// ---------- category bands ----------
if ($do === 'bands') {
    $big = num(post('big'));
    $small = num(post('small'));
    if ($small <= 0 || $big <= $small) {
        flash('err', 'The big threshold must be higher than the small threshold, and both above zero.');
        redirect('sales_bands.php');
    }
    save_setting('sales_big_min', (string) $big);
    save_setting('sales_small_max', (string) $small);
    log_activity('Category bands saved', '', money($big) . ' / ' . money($small));
    flash('ok', 'Bands saved. Every category count now follows them.');
    redirect('sales_bands.php');
}

// ---------- sales record ----------
if ($do === 'record') {
    $back = 'sales_record_form.php' . ($id ? '?id=' . $id : '');
    $client = post('client');
    $lead = date_or_null(post('lead_date'));
    $owner = row('SELECT id FROM sales_owners WHERE id = ?', array((int) post('owner_id')));
    if ($client === '' || !$lead || !$owner) {
        flash('err', 'Enter the client, the owner and the lead date.');
        redirect($back);
    }
    $data = array('client' => mb_substr($client, 0, 150), 'owner_id' => $owner['id'], 'value' => max(0, num(post('value'))), 'lead_date' => $lead, 'note' => mb_substr(post('note'), 0, 250));
    $labels = array('measure_date' => 'Site measured', 'design_date' => 'Design presented', 'quote_date' => 'Quotation sent', 'meet_date' => 'Meeting held', 'visit_date' => 'Factory visit', 'close_date' => 'Closed', 'lost_date' => 'Lapsed');
    foreach ($labels as $f => $label) {
        $data[$f] = date_or_null(post($f));
        if ($data[$f] && $data[$f] < $lead) {
            flash('err', $label . ' (' . d($data[$f]) . ') cannot be before the lead date (' . d($lead) . ').');
            redirect($back);
        }
        if ($data[$f] && $data[$f] > today()) {
            flash('err', $label . ' cannot be a future date. Fill it when the step has happened.');
            redirect($back);
        }
    }
    if ($data['close_date'] && $data['lost_date']) {
        flash('err', 'A record is either closed or lapsed, not both.');
        redirect($back);
    }
    if (($data['close_date'] || $data['quote_date']) && $data['value'] <= 0) {
        flash('err', 'Enter the value: a quoted or closed record needs one.');
        redirect($back);
    }
    if ($id) {
        update('sales_records', $data, 'id = ?', array($id));
        flash('ok', 'Sales record updated.');
    } else {
        $data['record_no'] = next_no('salesrec');
        $data['created_by'] = $USER['id'];
        insert('sales_records', $data);
        log_activity('Sales record created', $data['record_no'], $data['client']);
        flash('ok', 'Sales record ' . $data['record_no'] . ' saved.');
    }
    redirect('sales_records.php');
}
if ($do === 'record_delete') {
    $r = row('SELECT record_no FROM sales_records WHERE id = ?', array($id));
    if ($r) {
        q('DELETE FROM sales_records WHERE id = ?', array($id));
        log_activity('Sales record deleted', $r['record_no']);
        flash('ok', $r['record_no'] . ' deleted.');
    }
    redirect('sales_records.php');
}

// ---------- owners ----------
if ($do === 'owner_add') {
    $name = mb_substr(post('name'), 0, 80);
    if ($name !== '' && !val('SELECT COUNT(*) FROM sales_owners WHERE name = ?', array($name))) {
        insert('sales_owners', array('name' => $name));
        flash('ok', $name . ' added. Give them a share on the next sales master.');
    } else {
        flash('err', $name === '' ? 'Enter a name.' : $name . ' is already an owner.');
    }
    redirect('sales_owners.php');
}
if ($do === 'owner_toggle') {
    q('UPDATE sales_owners SET is_active = 1 - is_active WHERE id = ?', array($id));
    flash('ok', 'Saved.');
    redirect('sales_owners.php');
}
redirect('sales_dashboard.php');
