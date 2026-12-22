<?php
/** Boxkart · client portal · data for the Box Units page: the price and choices of one box (JSON), and the quote panel (HTML). Prices come from the server price table. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
if (get('do') === 'costing') {
    header('Content-Type: application/json');
    // selling rates only: the overhead and margin, alone or multiplied together, are not sent
    $__c = engine_costing(true);
    $__F = (float) $__c['F'];
    unset($__c['F']);
    $__c['cat'] = engine_catalog();
    $__c['cat']['cmx'] = null; // the Cost management masters are for the office only
    if (is_array($__c['cat']['uxr'])) {
        array_walk_recursive($__c['cat']['uxr'], function (&$v) use ($__F) {
            if (is_int($v) || is_float($v)) {
                $v = round($v * $__F, 4);
            }
        });
    }
    echo json_encode($__c);
    exit;
}
if (get('do') === 'comms') {
    header('Content-Type: application/json');
    echo json_encode(portal_engine_comms($C['id']));
    exit;
}
if (get('do') === 'quote') {
    echo portal_quote_html($C);
    exit;
}
header('Content-Type: application/json');
$tiers = box_tiers();
$b = row("SELECT b.*, c.name AS cat_name FROM boxes b JOIN box_categories c ON c.code = b.cat WHERE b.id = ? AND b.status = 'Live'", array((int) get('id')));
$tier = isset($tiers[get('tier')]) ? get('tier') : box_default_tier();
if (!$b || !see('ch_box')) {
    echo json_encode(array('ok' => false, 'msg' => 'That box is not available.'));
    exit;
}
$w = (int) get('w', $b['def_w']);
$h = (int) get('h', $b['def_h']);
$d = (int) get('d', $b['def_d']);
$err = '';
foreach (array(array($w, 'min_w', 'max_w', 'Width'), array($h, 'min_h', 'max_h', 'Height'), array($d, 'min_d', 'max_d', 'Depth')) as $c) {
    if ($c[0] < 1 || ($b[$c[2]] > 0 && ($c[0] < $b[$c[1]] || $c[0] > $b[$c[2]]))) {
        $err = $c[3] . ': ' . $c[0] . ' mm is outside the ' . (int) $b[$c[1]] . '–' . (int) $b[$c[2]] . ' mm range for this box.';
        break;
    }
}
$sz = box_sizes($b['id']);
$bk = box_build_keys(get('con'), get('top'));
$bb = box_build_clean(get('con'), get('top'), get('open'));
$info = box_inside($b, $tier, $w, $h, $d);
$in = box_inside_clean($info, get('sh', ''), get('dr', 0), get('rod', ''));
$out = array('ok' => $err === '', 'msg' => $err, 'id' => (int) $b['id'], 'code' => $b['code'], 'name' => $b['name'], 'blurb' => (string) $b['blurb'], 'cat' => $b['cat_name'], 'tier' => $tier, 'w' => $w, 'h' => $h, 'd' => $d,
    'std' => $sz, 'lim' => array('w' => array((int) $b['min_w'], (int) $b['max_w']), 'h' => array((int) $b['min_h'], (int) $b['max_h']), 'd' => array((int) $b['min_d'], (int) $b['max_d'])),
    'pic' => box_pic_key($b['code']), 'kind' => $b['kind'], 'con' => $bk[0], 'top' => $bk[1], 'open' => $bb[1], 'info' => $info, 'in' => $in, 'inside' => box_inside_text($in), 'tiers' => array(), 'tierpct' => (float) $C['tier_pct']);
if ($err === '') {
    foreach ($tiers as $k => $t) {
        $p = box_price($b, $k, $w, $h, $d, $bk[0], $bk[1], $in);
        $out['tiers'][] = array('k' => $k, 'name' => $t['name'], 'mat' => $t['box_mat'], 'shutter' => $t['shutter_mat'], 'back' => $t['back_mat'], 'price' => $p && $p['sell'] > 0 ? portal_price($p['sell'], $C) : null, 'list' => $p ? (float) $p['sell'] : null, 'how' => $p ? $p['how'] : '');
        if ($k === $tier) {
            $out['price'] = $p && $p['sell'] > 0 ? portal_price($p['sell'], $C) : null;
            $out['custom'] = $p && $p['how'] === 'custom';
        }
    }
    $out['sku'] = box_sku($b['code'], $tier, $w, $h, $d, !empty($out['custom']));
    $out['sqft'] = !empty($out['price']) && $w * $h > 0 ? round($out['price'] / ($w * $h / 92903.04)) : null;
    if ($info['edit']) {
        $out['svg'] = box_inside_svg($w, $h, $in['sh'] === null ? $info['shelves'] : $in['sh'], $in['dr'], $in['rod'] === '' ? $info['rod'] : $in['rod'] === 'yes');
    }
    if (empty($out['price'])) {
        $out['ok'] = false;
        $out['msg'] = 'This box has no price in that size yet. Ask Boxkart.';
    }
}
echo json_encode($out);
