<?php
/** Boxkart · Orders · re-check the prices of boxes the client set in the box studio. The office's browser works each price out again with the pricing engine and the real rates; the server saves that price. */
require __DIR__ . '/includes/init.php';

$o = order_get((int) (is_post() ? post('id') : get('id')));
if (!$o || !order_can('office')) {
    http_response_code(403);
    exit;
}
header('Content-Type: application/json');
if (!is_post()) {
    $lines = array();
    foreach (rows("SELECT l.id, b.code, l.cfg_json, l.spec_json, l.client_rate, l.rate FROM order_lines l JOIN boxes b ON b.id = l.box_id WHERE l.order_id = ? AND l.price_src = 'studio'", array($o['id'])) as $l) {
        $lines[] = array('id' => (int) $l['id'], 'code' => $l['code'], 'cfg' => json_decode((string) $l['cfg_json'], true), 'spec' => json_decode((string) $l['spec_json'], true), 'client' => (float) $l['client_rate']);
    }
    $c = engine_costing(false);
    echo json_encode(array('cost' => $c['cost'], 'cat' => engine_catalog(), 'lines' => $lines));
    exit;
}
if ($o['stage'] !== 'confirm') {
    echo json_encode(array('ok' => false, 'msg' => 'Prices can be checked only before the order is approved.'));
    exit;
}
$in = json_decode((string) post('rows'), true);
$n = 0;
$fixed = array();
$pdo = db();
$pdo->beginTransaction();
foreach (is_array($in) ? $in : array() as $r) {
    $l = is_array($r) && isset($r['id']) ? row("SELECT * FROM order_lines WHERE id = ? AND order_id = ? AND price_src = 'studio'", array((int) $r['id'], $o['id'])) : null;
    $unit = $l && isset($r['unit']) && is_numeric($r['unit']) ? round((float) $r['unit'], 2) : 0;
    if (!$l || $unit < 10 || $unit > 20000000) {
        continue;
    }
    q('UPDATE order_lines SET rate = ?, amount = ROUND(qty * ? * (1 - disc_pct / 100), 2), price_checked = 1 WHERE id = ?', array($unit, $unit, $l['id']));
    if (abs($unit - (float) $l['client_rate']) >= 1) {
        $fixed[] = $l['sku'] . ' ' . money($l['client_rate']) . ' → ' . money($unit);
    }
    $n++;
}
order_recalc($o['id']);
order_log($o['id'], 'Box studio prices checked: ' . $n . ' line' . ($n === 1 ? '' : 's') . ($fixed ? '. Corrected: ' . implode('; ', $fixed) : ', all as the client saw them'));
$pdo->commit();
echo json_encode(array('ok' => true, 'n' => $n, 'fixed' => $fixed));
