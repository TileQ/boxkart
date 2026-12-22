<?php
/**
 * Boxkart · Job Work · Quotation · every save for a quotation
 *   do = save      create (current pattern / cutlist / box order / design upload)
 *   do = estimate  price a quotation that was awaiting an estimate
 *   do = approve   approve: the quotation moves to Billing and can open a job card
 *   do = delete    remove a quotation that is still pending and has nothing against it
 * Every amount is worked out here from the rows sent; the totals on the form are not trusted.
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('quotations.php');
}
$do = post('do');
$id = (int) post('id');
$pdo = db();

/** Read the work-item rows of the form: array of (work_type_id, work_name, material, size, qty, rate, amount). */
function read_line_items()
{
    $works = array();
    foreach (rows('SELECT id, name FROM jw_work_types') as $w) {
        $works[$w['id']] = $w['name'];
    }
    $out = array();
    $ids = isset($_POST['work_type_id']) && is_array($_POST['work_type_id']) ? $_POST['work_type_id'] : array();
    foreach ($ids as $i => $wid) {
        $wid = (int) $wid;
        $qty = isset($_POST['qty'][$i]) ? num($_POST['qty'][$i]) : 0;
        $rate = isset($_POST['rate'][$i]) ? num($_POST['rate'][$i]) : 0;
        if (!isset($works[$wid]) || $qty <= 0 || $rate < 0) {
            continue;
        }
        $mat = isset($_POST['material'][$i]) ? trim((string) $_POST['material'][$i]) : '';
        $size = isset($_POST['size'][$i]) ? trim((string) $_POST['size'][$i]) : '';
        $out[] = array('work_type_id' => $wid, 'work_name' => $works[$wid], 'material' => mb_substr($mat, 0, 120), 'size_text' => mb_substr($size, 0, 80),
            'qty' => $qty, 'rate' => $rate, 'amount' => round($qty * $rate, 2));
    }
    return $out;
}
function save_items($qid, $items)
{
    foreach ($items as $n => $it) {
        $it['quotation_id'] = $qid;
        $it['sort_order'] = $n;
        insert('jw_quotation_items', $it);
    }
}

// ---------- approve ----------
if ($do === 'approve') {
    $q = row('SELECT * FROM jw_quotations WHERE id = ?', array($id));
    if (!$q) {
        redirect('quotations.php');
    }
    if ($q['awaiting_estimate'] || $q['amount'] <= 0) {
        flash('err', $q['quote_no'] . ' has no value yet. Enter the estimate first.');
    } elseif ($q['approval'] === 'Approved') {
        flash('warn', $q['quote_no'] . ' is already approved.');
    } else {
        update('jw_quotations', array('approval' => 'Approved', 'stage' => 'Billing', 'approved_at' => date('Y-m-d H:i:s')), 'id = ?', array($id));
        log_activity('Quotation approved', $q['quote_no'], money($q['amount']));
        flash('ok', $q['quote_no'] . ' approved.');
    }
    redirect('quotation_view.php?id=' . $id);
}

// ---------- delete (pending only) ----------
if ($do === 'delete') {
    $q = row('SELECT * FROM jw_quotations WHERE id = ?', array($id));
    if (!$q) {
        redirect('quotations.php');
    }
    $used = val('SELECT (SELECT COUNT(*) FROM jw_jobs WHERE quotation_id = ?) + (SELECT COUNT(*) FROM jw_receipts WHERE quotation_id = ?) + (SELECT COUNT(*) FROM jw_invoices WHERE quotation_id = ?)', array($id, $id, $id));
    if ($q['approval'] !== 'Pending' || $used) {
        flash('err', $q['quote_no'] . ' cannot be deleted: it is approved, or a job card, receipt or invoice refers to it.');
        redirect('quotation_view.php?id=' . $id);
    }
    if ($q['design_file'] && is_file(__DIR__ . '/uploads/designs/' . basename($q['design_file']))) {
        @unlink(__DIR__ . '/uploads/designs/' . basename($q['design_file']));
    }
    q('DELETE FROM jw_quotations WHERE id = ?', array($id));
    log_activity('Quotation deleted', $q['quote_no']);
    flash('ok', $q['quote_no'] . ' deleted.');
    redirect('quotations.php');
}

// ---------- estimate ----------
if ($do === 'estimate') {
    $q = row('SELECT * FROM jw_quotations WHERE id = ?', array($id));
    if (!$q || !$q['awaiting_estimate']) {
        flash('err', 'That quotation is not waiting for an estimate.');
        redirect('quotations.php');
    }
    $items = read_line_items();
    if (!$items) {
        flash('err', 'Add at least one work item with a quantity.');
        redirect('quotation_form.php?id=' . $id);
    }
    $amt = 0;
    foreach ($items as $it) {
        $amt += $it['amount'];
    }
    $pdo->beginTransaction();
    try {
        q('DELETE FROM jw_quotation_items WHERE quotation_id = ?', array($id));
        save_items($id, $items);
        $set = array('amount' => $amt, 'awaiting_estimate' => 0);
        $dd = date_or_null(post('delivery_date'));
        if ($dd) {
            $set['delivery_date'] = $dd;
        }
        update('jw_quotations', $set, 'id = ?', array($id));
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Quotation estimated', $q['quote_no'], money($amt));
    flash('ok', $q['quote_no'] . ' priced at ' . money($amt) . '.');
    redirect('quotation_view.php?id=' . $id);
}

// ---------- create ----------
if ($do !== 'save') {
    redirect('quotations.php');
}
$src = post('src');
$names = array('current' => 'Current pattern', 'cutlist' => 'Cutlist Pro', 'box' => 'Box order', 'design' => 'Design upload');
if (!isset($names[$src])) {
    redirect('quotation_new.php');
}
$back = 'quotation_form.php?src=' . $src;
$client = row('SELECT * FROM jw_clients WHERE id = ?', array((int) post('client_id')));
$qdate = date_or_null(post('quote_date'));
if (!$client || !$qdate) {
    flash('err', 'Choose the client and the quotation date.');
    redirect($back);
}
$head = array(
    'client_id'     => $client['id'],
    'site'          => mb_substr(post('site'), 0, 150),
    'quote_date'    => $qdate,
    'delivery_date' => date_or_null(post('delivery_date')),
    'source'        => $names[$src],
    'gst_pct'       => (float) setting('gst_pct', 18),
    'created_by'    => $USER['id'],
);
$items = array();
$panels = array();
$boxes = array();

if ($src === 'current') {
    $items = read_line_items();
    if (!$items) {
        flash('err', 'Add at least one work item with a quantity.');
        redirect($back);
    }
} elseif ($src === 'cutlist') {
    $wt = row("SELECT id, name FROM jw_work_types WHERE id = ? AND uom = 'Sft'", array((int) post('priced_wt')));
    $rate = num(post('cut_rate'));
    $cmats = lookup('cut_material');
    $edges = lookup('edge_band');
    $parts = isset($_POST['part']) && is_array($_POST['part']) ? $_POST['part'] : array();
    $sft = 0;
    foreach ($parts as $i => $p) {
        $l = isset($_POST['l'][$i]) ? num($_POST['l'][$i]) : 0;
        $w = isset($_POST['w'][$i]) ? num($_POST['w'][$i]) : 0;
        $n = isset($_POST['q'][$i]) ? (int) num($_POST['q'][$i]) : 0;
        if ($l <= 0 || $w <= 0 || $n <= 0) {
            continue;
        }
        $m = isset($_POST['mat'][$i]) && in_array($_POST['mat'][$i], $cmats, true) ? $_POST['mat'][$i] : (isset($cmats[0]) ? $cmats[0] : '');
        $eb = isset($_POST['edge'][$i]) && in_array($_POST['edge'][$i], $edges, true) ? $_POST['edge'][$i] : '—';
        $panels[] = array('part' => mb_substr(trim((string) $p) !== '' ? trim((string) $p) : 'Panel', 0, 100), 'length_mm' => $l, 'width_mm' => $w, 'qty' => $n, 'material' => $m, 'edge_band' => $eb);
        $sft += jw_mm2sft($l, $w, $n);
    }
    if (!$panels || !$wt || $rate <= 0) {
        flash('err', 'Add at least one panel with size and quantity, choose the work type and enter the rate per sft.');
        redirect($back);
    }
    $sft = round($sft, 2);
    $head['cut_rate'] = $rate;
    $items[] = array('work_type_id' => $wt['id'], 'work_name' => $wt['name'], 'material' => $panels[0]['material'], 'size_text' => qty($sft) . ' sft', 'qty' => $sft, 'rate' => $rate, 'amount' => round($sft * $rate));
} elseif ($src === 'box') {
    $fin = pairs("SELECT name, value FROM jw_lookups WHERE ltype = 'finish'");
    $ids = isset($_POST['box_id']) && is_array($_POST['box_id']) ? $_POST['box_id'] : array();
    $group = array();
    foreach ($ids as $i => $bid) {
        $b = row('SELECT b.*, wt.name AS work FROM jw_boxes b LEFT JOIN jw_work_types wt ON wt.id = b.work_type_id WHERE b.id = ?', array((int) $bid));
        $f = isset($_POST['finish'][$i]) ? (string) $_POST['finish'][$i] : '';
        $n = isset($_POST['bqty'][$i]) ? (int) num($_POST['bqty'][$i]) : 0;
        if (!$b || !isset($fin[$f]) || $n <= 0) {
            continue;
        }
        $rate = round($b['base_rate'] * (float) $fin[$f]);
        $boxes[] = array('box_id' => $b['id'], 'box_code' => $b['code'], 'box_name' => $b['name'], 'finish' => $f, 'qty' => $n, 'rate' => $rate, 'amount' => $rate * $n);
        // the boxes are folded into one line per work type, so approval, job cards and billing stay one flow
        $k = $b['work_type_id'] ? (int) $b['work_type_id'] : 0;
        if (!isset($group[$k])) {
            $group[$k] = array('work_type_id' => $k ? $k : null, 'work_name' => $b['work'] ? $b['work'] : 'Open Box', 'material' => 'Box catalogue', 'size_text' => '—', 'qty' => 0, 'rate' => 0, 'amount' => 0);
        }
        $group[$k]['qty'] += $n;
        $group[$k]['amount'] += $rate * $n;
    }
    if (!$boxes) {
        flash('err', 'Add at least one box with a quantity.');
        redirect($back);
    }
    foreach ($group as $g) {
        $g['rate'] = round($g['amount'] / $g['qty']);
        $items[] = $g;
    }
} else { // design upload
    $est = row("SELECT id FROM jw_people WHERE id = ? AND role = 'estimator'", array((int) post('estimator_id')));
    $head['awaiting_estimate'] = 1;
    $head['estimator_id'] = $est ? $est['id'] : null;
    $head['estimate_due'] = date_or_null(post('estimate_due'));
    $head['design_scope'] = mb_substr(post('scope'), 0, 480);
    if (!empty($_FILES['design']['name'])) {
        $f = $_FILES['design'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            flash('err', 'The design file did not upload. Try again, or use a smaller file.');
            redirect($back);
        }
        if (!in_array($ext, array('pdf', 'dwg', 'jpg', 'jpeg', 'png', 'skp'), true) || $f['size'] > UPLOAD_MAX_MB * 1024 * 1024) {
            flash('err', 'The design file must be a PDF, DWG, JPG, PNG or SKP of up to ' . UPLOAD_MAX_MB . ' MB.');
            redirect($back);
        }
        $dir = __DIR__ . '/uploads/designs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        // the saved name is random; the name the user sees is kept apart
        $stored = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) {
            flash('err', 'The design file could not be saved. Check that the uploads folder is writable.');
            redirect($back);
        }
        $head['design_file'] = $stored;
        $head['design_file_name'] = mb_substr(basename($f['name']), 0, 250);
    }
}

$amt = 0;
foreach ($items as $it) {
    $amt += $it['amount'];
}
$head['amount'] = $amt;

$pdo->beginTransaction();
try {
    $head['quote_no'] = next_no('quotation');
    $qid = insert('jw_quotations', $head);
    save_items($qid, $items);
    foreach ($panels as $p) {
        $p['quotation_id'] = $qid;
        insert('jw_quotation_panels', $p);
    }
    foreach ($boxes as $b) {
        $b['quotation_id'] = $qid;
        insert('jw_quotation_boxes', $b);
    }
    $pdo->commit();
} catch (Exception $ex) {
    $pdo->rollBack();
    if (!empty($head['design_file'])) {
        @unlink(__DIR__ . '/uploads/designs/' . $head['design_file']);
    }
    throw $ex;
}
log_activity('Quotation created', $head['quote_no'], $names[$src] . ($amt ? ' · ' . money($amt) : ''));
flash('ok', $names[$src] . ' quotation ' . $head['quote_no'] . ' saved' . ($amt ? ' · ' . money($amt) : '') . '.');
redirect('quotation_view.php?id=' . $qid);
