<?php
/**
 * B360 · Cutlist Pro · the panel list work screen (new list, or ?id=NN to open a saved one)
 * A full-width page with its own approved design: panel entry, cutting plans, pressing list, costing and labels.
 * The list is read from the database here and saved back by cutlist_action.php.
 */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$c = $id ? row('SELECT * FROM cutlists WHERE id = ?', array($id)) : null;
if ($id && !$c) {
    flash('err', 'That panel list was not found.');
    redirect('cutlists.php');
}
// a new list starts with the materials and tapes of the list saved last, so they are not typed again
$src = $c ? $id : (int) val('SELECT id FROM cutlists ORDER BY COALESCE(updated_at, created_at) DESC LIMIT 1');

$mats = array();
foreach (rows('SELECT * FROM cutlist_materials WHERE cutlist_id = ? ORDER BY id', array($src)) as $m) {
    $mats[] = array('id' => $m['code'], 'name' => $m['name'], 'color' => $m['color'] ? $m['color'] : '#4C7FD6', 'thick' => (float) $m['thick'], 'rate' => (float) $m['rate'], 'sheet' => array((int) $m['sheet_l'], (int) $m['sheet_w']));
}
$tapes = array();
foreach (rows('SELECT * FROM cutlist_tapes WHERE cutlist_id = ? ORDER BY id', array($src)) as $t) {
    $tapes[] = array('id' => $t['code'], 'name' => $t['name'], 'color' => $t['color'] ? $t['color'] : '#9AA5AE',
        'r' => array('0.5' => (float) $t['rate_05'], '0.8' => (float) $t['rate_08'], '1.3' => (float) $t['rate_13'], '2' => (float) $t['rate_2']), 'rollM' => (float) $t['roll_m'], 'rollLbl' => $t['roll_label']);
}
$boxes = array();
$panels = array();
if ($c) {
    foreach (rows('SELECT * FROM cutlist_boxes WHERE cutlist_id = ? ORDER BY id', array($id)) as $b) {
        $boxes[] = array('id' => $b['code'], 'name' => $b['name'], 'room' => (string) $b['room'], 'work' => (string) $b['work']);
    }
    $edge = function ($v) {
        if (!$v) {
            return null;
        }
        $p = explode('|', $v, 2);
        return count($p) === 2 ? array('t' => $p[0], 'k' => $p[1]) : null;
    };
    foreach (rows('SELECT * FROM cutlist_panels WHERE cutlist_id = ? ORDER BY sort_order, id', array($id)) as $p) {
        $panels[] = array('box' => $p['box_code'], 'code' => $p['code'], 'name' => $p['name'], 'h' => (float) $p['h_mm'], 'w' => (float) $p['w_mm'], 'qty' => (int) $p['qty'], 'mat' => $p['mat_code'], 'thk' => (float) $p['thk'],
            'grain' => (bool) $p['grain'], 'edges' => array('T' => $edge($p['edge_t']), 'B' => $edge($p['edge_b']), 'L' => $edge($p['edge_l']), 'R' => $edge($p['edge_r'])), 'front' => $p['front'] ? $p['front'] : null,
            'gaddi' => (string) $p['gaddi'], 'groove' => (string) $p['groove'], 'rem' => (string) $p['remark'], 'special' => (bool) $p['special']);
    }
}
if (!$boxes) {
    $boxes[] = array('id' => 'B1', 'name' => 'Box 1', 'room' => '', 'work' => '');
}
$init = array(
    'id' => $id,
    'csrf' => csrf_token(),
    'head' => $c ? array('no' => $c['cut_no'], 'title' => $c['title'], 'client' => (string) $c['client_project'], 'date' => (string) $c['cut_date'], 'by' => (string) $c['prepared_by'], 'wo' => (string) $c['work_order'],
        'room' => (string) $c['room_area'], 'incharge' => (string) $c['incharge']) : array('no' => '', 'title' => '', 'client' => '', 'date' => today(), 'by' => $USER['name'], 'wo' => '', 'room' => '', 'incharge' => $USER['name']),
    'settings' => $c ? array('kerf' => (float) $c['kerf_mm'], 'trim' => (float) $c['trim_mm'], 'grain' => (int) $c['respect_grain'], 'gmode' => $c['gaddi_mode'], 'gmm' => (float) $c['gaddi_mm']) : array('kerf' => 4, 'trim' => 0, 'grain' => 1, 'gmode' => 'ded', 'gmm' => 0),
    'labour' => $c ? array('cutSheet' => (float) $c['lab_cut_sheet'], 'bandM' => (float) $c['lab_band_m'], 'cncBox' => (float) $c['lab_cnc_box'], 'asmBox' => (float) $c['lab_asm_box']) : (object) array(),
    'mats' => $mats, 'tapes' => $tapes, 'boxes' => $boxes, 'panels' => $panels,
);
$json = json_encode($init, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($c ? $c['cut_no'] . ' · ' . $c['title'] : 'New panel list') ?> · Cutlist Pro · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 rx=%277%27 fill=%27%235CA92F%27/%3E%3Ctext x=%2716%27 y=%2722%27 font-family=%27Arial%27 font-size=%2715%27 font-weight=%27700%27 text-anchor=%27middle%27 fill=%27white%27%3E360%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="assets/css/cutlist_pro.css?v=1">
</head>
<body>
<div class="b360bar">
  <span class="lg">B<span>360</span></span>
  <a href="cutlists.php">← Back to B360 · Panel lists</a>
  <span class="st" id="b360State"><?= $c ? 'Saved ' . e(date('d-m-Y H:i', strtotime($c['updated_at'] ? $c['updated_at'] : $c['created_at']))) : 'New list — not saved yet' ?></span>
  <span class="sp"></span>
  <span class="st"><?= e($USER['name']) ?></span>
</div>
<?php readfile(__DIR__ . '/includes/cutlist_body.html'); ?>
<div class="toast" id="toastEl"></div>
<script>window.CUT_INIT = <?= $json ?>;</script>
<script src="assets/vendor/qrcode.min.js"></script>
<script src="assets/js/cutlist_pro.js?v=1"></script>
</body>
</html>
