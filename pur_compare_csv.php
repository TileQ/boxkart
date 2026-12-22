<?php
/** Boxkart · Purchasing · Price comparison (CSV): every supplier's latest quote for each material, or for one material */
require __DIR__ . '/includes/init.php';
if (!pur_ready() || !pur_cmp_ready()) {
    redirect('purchasing.php?tab=cmp');
}
$only = (int) get('opt');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Boxkart-price-comparison-' . date('Ymd') . '.csv"');
$f = fopen('php://output', 'w');
fwrite($f, "\xEF\xBB\xBF");
fputcsv($f, array('Material', 'Unit', 'Master rate', 'Supplier', 'Quoted rate', 'GST %', 'Against the master rate %', 'Minimum order', 'Delivery days', 'Quoted on', 'Valid till', 'Quote before', 'Last bought at', 'Last bought on', 'Lowest', 'The pick', 'Note'));
foreach (pur_cmp_list() as $m) {
    if ($only && (int) $m['option_id'] !== $only) {
        continue;
    }
    list($R, $pick) = pur_cmp($m['option_id']);
    $lo = null;
    foreach ($R as $r) {
        if (!$r['old']) {
            $lo = $lo === null ? (float) $r['rate'] : min($lo, (float) $r['rate']);
        }
    }
    foreach ($R as $r) {
        fputcsv($f, array($m['text'], $m['unit'], $m['buy_rate'] > 0 ? (float) $m['buy_rate'] : '', $r['sup_name'], (float) $r['rate'], (float) $r['gst_pct'], $m['buy_rate'] > 0 ? round(($r['rate'] - $m['buy_rate']) / $m['buy_rate'] * 100, 1) : '', $r['moq'] > 0 ? (float) $r['moq'] : '',
            $r['lead_days'] > 0 ? (int) $r['lead_days'] : '', $r['quote_date'], $r['old'] ? $r['valid_till'] . ' (expired)' : (string) $r['valid_till'], $r['prev'] !== null ? $r['prev'] : '', $r['bought'] ? (float) $r['bought']['rate'] : '', $r['bought'] ? $r['bought']['grn_date'] : '',
            $lo !== null && !$r['old'] && abs($r['rate'] - $lo) < 0.005 ? 'yes' : '', $pick && (int) $pick['supplier_id'] === (int) $r['supplier_id'] ? 'yes' : '', $r['note']));
    }
}
