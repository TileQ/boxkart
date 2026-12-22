<?php
/**
 * Boxkart · Cutlist Pro · every save for a panel list
 *   JSON body            save the whole list (header, settings, labour rates, materials, tapes, boxes, panels); answers in JSON
 *   do = delete (form)   remove a list with everything in it
 *   do = copy (form)     make a copy of a list
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('cutlists.php');
}
$pdo = db();
$tables = array('cutlist_materials', 'cutlist_tapes', 'cutlist_boxes', 'cutlist_panels');

// ---------- form actions from the list page ----------
if (isset($_POST['do'])) {
    $id = (int) post('id');
    $c = row('SELECT * FROM cutlists WHERE id = ?', array($id));
    if ($c && post('do') === 'delete') {
        q('DELETE FROM cutlists WHERE id = ?', array($id));
        log_activity('Panel list deleted', $c['cut_no'], $c['title']);
        flash('ok', $c['cut_no'] . ' deleted.');
    } elseif ($c && post('do') === 'copy') {
        $pdo->beginTransaction();
        try {
            $new = $c;
            unset($new['id'], $new['updated_at']);
            $new['cut_no'] = next_no('cutlist');
            $new['title'] = mb_substr('Copy of ' . $c['title'], 0, 150);
            $new['created_by'] = $USER['id'];
            $new['created_at'] = date('Y-m-d H:i:s');
            $nid = insert('cutlists', $new);
            foreach ($tables as $t) {
                foreach (rows('SELECT * FROM `' . $t . '` WHERE cutlist_id = ? ORDER BY id', array($id)) as $r) {
                    unset($r['id']);
                    $r['cutlist_id'] = $nid;
                    insert($t, $r);
                }
            }
            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        log_activity('Panel list copied', $new['cut_no'], 'from ' . $c['cut_no']);
        flash('ok', $c['cut_no'] . ' copied as ' . $new['cut_no'] . '.');
    }
    redirect('cutlists.php');
}

// ---------- save from the work screen (JSON in, JSON out) ----------
header('Content-Type: application/json; charset=utf-8');
function fail($msg)
{
    echo json_encode(array('ok' => false, 'error' => $msg));
    exit;
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    fail('Nothing was sent to save.');
}
$s = function ($v, $max) {
    return mb_substr(trim((string) (is_scalar($v) ? $v : '')), 0, $max);
};
$code = function ($v) {
    $v = strtoupper(trim((string) (is_scalar($v) ? $v : '')));
    return preg_match('/^[A-Z0-9_-]{1,20}$/', $v) ? $v : '';
};
$f = function ($v) {
    return is_numeric($v) ? (float) $v : 0.0;
};
$h = isset($in['head']) && is_array($in['head']) ? $in['head'] : array();
$title = $s(isset($h['title']) ? $h['title'] : '', 150);
if ($title === '') {
    fail('Enter the cutlist title first.');
}
$st = isset($in['settings']) && is_array($in['settings']) ? $in['settings'] : array();
$lb = isset($in['labour']) && is_array($in['labour']) ? $in['labour'] : array();
$g = function ($a, $k, $d = null) {
    return isset($a[$k]) ? $a[$k] : $d;
};
$head = array(
    'title' => $title, 'client_project' => $s($g($h, 'client'), 150), 'cut_date' => date_or_null($g($h, 'date')), 'prepared_by' => $s($g($h, 'by'), 80), 'work_order' => $s($g($h, 'wo'), 60),
    'room_area' => $s($g($h, 'room'), 80), 'incharge' => $s($g($h, 'incharge'), 80),
    'kerf_mm' => max(0, min(50, $f($g($st, 'kerf', 4)))), 'trim_mm' => max(0, min(200, $f($g($st, 'trim', 0)))), 'respect_grain' => $g($st, 'grain') ? 1 : 0,
    'gaddi_mode' => $g($st, 'gmode') === 'none' ? 'none' : 'ded', 'gaddi_mm' => max(0, min(100, $f($g($st, 'gmm', 0)))),
    'lab_cut_sheet' => max(0, $f($g($lb, 'cutSheet', 150))), 'lab_band_m' => max(0, $f($g($lb, 'bandM', 8))), 'lab_cnc_box' => max(0, $f($g($lb, 'cncBox', 250))), 'lab_asm_box' => max(0, $f($g($lb, 'asmBox', 450))),
    'updated_at' => date('Y-m-d H:i:s'),
);

// materials, tapes and boxes; a code may appear only once in each
$mats = array();
foreach ((array) $g($in, 'mats', array()) as $m) {
    $k = $code($g($m, 'id'));
    $sh = (array) $g($m, 'sheet', array());
    if ($k === '' || isset($mats[$k]) || $s($g($m, 'name'), 200) === '') {
        continue;
    }
    $mats[$k] = array('code' => $k, 'name' => $s($g($m, 'name'), 200), 'color' => preg_match('/^#[0-9A-Fa-f]{3,8}$/', (string) $g($m, 'color')) ? $g($m, 'color') : '#4C7FD6',
        'thick' => max(0.1, $f($g($m, 'thick', 18))), 'sheet_l' => max(100, (int) $f($g($sh, 0, 2440))), 'sheet_w' => max(100, (int) $f($g($sh, 1, 1220))), 'rate' => max(0, $f($g($m, 'rate'))));
}
$thicks = array('0.5', '0.8', '1.3', '2');
$tapes = array();
foreach ((array) $g($in, 'tapes', array()) as $t) {
    $k = $code($g($t, 'id'));
    $r = (array) $g($t, 'r', array());
    if ($k === '' || isset($tapes[$k]) || $s($g($t, 'name'), 120) === '') {
        continue;
    }
    $tapes[$k] = array('code' => $k, 'name' => $s($g($t, 'name'), 120), 'color' => preg_match('/^#[0-9A-Fa-f]{3,8}$/', (string) $g($t, 'color')) ? $g($t, 'color') : '#9AA5AE',
        'rate_05' => max(0, $f($g($r, '0.5'))), 'rate_08' => max(0, $f($g($r, '0.8'))), 'rate_13' => max(0, $f($g($r, '1.3'))), 'rate_2' => max(0, $f($g($r, '2'))),
        'roll_m' => max(1, $f($g($t, 'rollM', 50))), 'roll_label' => $s($g($t, 'rollLbl'), 20));
}
$boxes = array();
foreach ((array) $g($in, 'boxes', array()) as $b) {
    $k = $code($g($b, 'id'));
    if ($k === '' || isset($boxes[$k])) {
        continue;
    }
    $boxes[$k] = array('code' => $k, 'name' => $s($g($b, 'name'), 120) !== '' ? $s($g($b, 'name'), 120) : $k, 'room' => $s($g($b, 'room'), 80), 'work' => $s($g($b, 'work'), 80));
}
$raw = (array) $g($in, 'panels', array());
if (count($raw) > 3000) {
    fail('This list has more than 3,000 panel rows. Split it into two lists.');
}
$edge = function ($e) use ($thicks, $tapes, $code) {
    if (!is_array($e) || !isset($e['t'], $e['k'])) {
        return null;
    }
    $k = $code($e['k']);
    return (in_array((string) $e['t'], $thicks, true) && isset($tapes[$k])) ? $e['t'] . '|' . $k : null;
};
$panels = array();
$pieces = 0;
foreach ($raw as $n => $p) {
    $bx = $code($g($p, 'box'));
    $mt = $code($g($p, 'mat'));
    $hh = $f($g($p, 'h'));
    $ww = $f($g($p, 'w'));
    $qty = (int) $f($g($p, 'qty', 1));
    if (!isset($boxes[$bx]) || !isset($mats[$mt])) {
        fail('Panel "' . $s($g($p, 'name'), 60) . '" refers to a box or a material that is not in this list.');
    }
    if ($hh <= 0 || $ww <= 0 || $qty <= 0 || $hh > 20000 || $ww > 20000) {
        fail('Panel "' . $s($g($p, 'name'), 60) . '" needs a height, a width and a quantity above zero.');
    }
    $ed = (array) $g($p, 'edges', array());
    $front = strtoupper((string) $g($p, 'front'));
    $panels[] = array('box_code' => $bx, 'code' => $s($g($p, 'code'), 30) !== '' ? $s($g($p, 'code'), 30) : $bx . '-P' . ($n + 1), 'name' => $s($g($p, 'name'), 120) !== '' ? $s($g($p, 'name'), 120) : 'Panel',
        'h_mm' => $hh, 'w_mm' => $ww, 'qty' => $qty, 'mat_code' => $mt, 'thk' => max(0.1, $f($g($p, 'thk', $mats[$mt]['thick']))), 'grain' => $g($p, 'grain') ? 1 : 0,
        'edge_t' => $edge($g($ed, 'T')), 'edge_b' => $edge($g($ed, 'B')), 'edge_l' => $edge($g($ed, 'L')), 'edge_r' => $edge($g($ed, 'R')),
        'front' => in_array($front, array('T', 'B', 'L', 'R'), true) ? $front : null, 'gaddi' => $s($g($p, 'gaddi'), 20), 'groove' => $s($g($p, 'groove'), 10), 'remark' => $s($g($p, 'rem'), 250),
        'special' => $g($p, 'special') ? 1 : 0, 'sort_order' => $n);
    $pieces += $qty;
}
$head['panel_count'] = $pieces;

$id = (int) $g($in, 'id', 0);
$pdo->beginTransaction();
try {
    if ($id) {
        $old = row('SELECT cut_no FROM cutlists WHERE id = ? FOR UPDATE', array($id));
        if (!$old) {
            $pdo->rollBack();
            fail('This panel list no longer exists. It may have been deleted.');
        }
        $no = $old['cut_no'];
        update('cutlists', $head, 'id = ?', array($id));
        foreach ($tables as $t) {
            q('DELETE FROM `' . $t . '` WHERE cutlist_id = ?', array($id));
        }
    } else {
        $no = next_no('cutlist');
        $head['cut_no'] = $no;
        $head['created_by'] = $USER['id'];
        $id = insert('cutlists', $head);
    }
    foreach (array('cutlist_materials' => $mats, 'cutlist_tapes' => $tapes, 'cutlist_boxes' => $boxes, 'cutlist_panels' => $panels) as $t => $list) {
        foreach ($list as $r) {
            $r['cutlist_id'] = $id;
            insert($t, $r);
        }
    }
    $pdo->commit();
} catch (Exception $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fail(APP_DEBUG ? $ex->getMessage() : 'The list could not be saved. Try again.');
}
log_activity('Panel list saved', $no, $title . ' · ' . $pieces . ' panels');
echo json_encode(array('ok' => true, 'id' => $id, 'no' => $no, 'panels' => $pieces, 'at' => date('d-m-Y H:i')));
