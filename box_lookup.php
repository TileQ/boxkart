<?php
/** Boxkart · price of one box at a size and specification, as JSON (used by the quotation and invoice editor) */
require __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
$b = row("SELECT * FROM boxes WHERE id = ? AND status = 'Live'", array((int) get('id')));
$tiers = box_tiers();
$tier = isset($tiers[get('tier')]) ? get('tier') : box_default_tier();
if (!$b) {
    echo json_encode(array('ok' => false, 'msg' => 'Choose a box.'));
    exit;
}
$w = (int) get('w') ? (int) get('w') : (int) $b['def_w'];
$h = (int) get('h') ? (int) get('h') : (int) $b['def_h'];
$d = (int) get('d') ? (int) get('d') : (int) $b['def_d'];
foreach (array(array('Width', $w, 'min_w', 'max_w'), array('Height', $h, 'min_h', 'max_h'), array('Depth', $d, 'min_d', 'max_d')) as $c) {
    if ($b[$c[3]] > 0 && ($c[1] < $b[$c[2]] || $c[1] > $b[$c[3]])) {
        echo json_encode(array('ok' => false, 'msg' => $c[0] . ' of ' . $b['code'] . ' must be ' . $b[$c[2]] . ' to ' . $b[$c[3]] . ' mm.'));
        exit;
    }
}
$__bk = box_build_keys(get('con'), get('top'));
$__info = box_inside($b, $tier, $w, $h, $d);
$__in = box_inside_clean($__info, get('sh', ''), get('dr', 0), get('rod', ''));
$__it = box_inside_text($__in);
$p = box_price($b, $tier, $w, $h, $d, $__bk[0], $__bk[1], $__in);
if (!$p || $p['sell'] <= 0) {
    echo json_encode(array('ok' => false, 'msg' => $b['code'] . ' has no price for ' . $tiers[$tier]['name'] . '. Add it in the Box list.'));
    exit;
}
// the client's trade tier gives the discount on the line
$disc = (float) val('SELECT COALESCE(t.pct, 0) FROM jw_clients c LEFT JOIN trade_tiers t ON t.id = c.tier_id WHERE c.id = ?', array((int) get('client_id')));
$__bb = box_build_clean(get('con'), get('top'), get('open'));
echo json_encode(array('ok' => true, 'con' => $__bb[0], 'open' => $__bb[1], 'inside' => $__it, 'info' => $__info, 'rate' => (float) $p['sell'], 'disc' => $disc, 'how' => $p['how'],
    'desc' => $b['code'] . ' ' . $b['name'] . ' · ' . $w . ' × ' . $h . ' × ' . $d . ' mm · ' . $tiers[$tier]['name'] . ($__bb[0] !== '' ? ' · ' . $__bb[0] : '') . ($__bb[1] !== '' ? ' · ' . $__bb[1] : '') . ($__it !== '' ? ' · ' . $__it : ''),
    'def' => array((int) $b['def_w'], (int) $b['def_h'], (int) $b['def_d'])));
