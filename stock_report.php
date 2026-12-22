<?php
/** Boxkart · Purchasing & stock › Store › Stock reports: stock value, the movement ledger, material used by order, material used by month */
require __DIR__ . '/includes/init.php';
$tab = in_array(get('tab'), array('value', 'ledger', 'orders', 'use'), true) ? get('tab') : 'value';
$page = array('title' => 'Stock reports', 'active' => 'mmrep');
include __DIR__ . '/includes/header.php';
if (!mm_ready()) {
    echo '<div class="flash warn"><b>Stock reports need the store tables.</b> Import database/phase76.sql once, then open this page again.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$TABS = array('value' => 'Stock value', 'ledger' => 'Movements', 'orders' => 'Material and labour by order', 'use' => 'Material used');
$names = mm_move_names();
$from = date_or_null(get('from')) ? get('from') : date('Y-m-01');
$to = date_or_null(get('to')) ? get('to') : today();
echo '<div class="panel">';
echo panel_head('Stock reports · ' . $TABS[$tab], 'Values are at purchase rates (the Material master\'s rate; a slip keeps the rate of its day).', '<button class="btn ghost noprint" type="button" onclick="window.print()">Print</button>');
echo '<div class="noprint" style="display:flex;gap:6px;flex-wrap:wrap;margin:0 0 14px">';
foreach ($TABS as $k => $t) {
    echo '<a class="btn ' . ($k === $tab ? '' : 'ghost ') . 'sm" href="stock_report.php?tab=' . $k . '">' . e($t) . '</a>';
}
echo '</div>';
$range = '<form method="get" action="stock_report.php" class="noprint" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin:0 0 12px"><input type="hidden" name="tab" value="' . e($tab) . '">'
    . '<label style="font-size:13px">From<br><input type="date" name="from" value="' . e($from) . '"></label><label style="font-size:13px">To<br><input type="date" name="to" value="' . e($to) . '"></label>%s<button class="btn ghost" type="submit">Show</button></form>';

if ($tab === 'value') {
    $LN = mm_lines();
    $by = array();
    $tot = 0;
    $r = array();
    foreach ($LN as $l) {
        if ($l['qty'] == 0) {
            continue;
        }
        $v = $l['qty'] * $l['rate'];
        $tot += $v;
        if (!isset($by[$l['cat_name']])) {
            $by[$l['cat_name']] = array(0, 0);
        }
        $by[$l['cat_name']][0]++;
        $by[$l['cat_name']][1] += $v;
        $r[] = array(e($l['cat_name']), e($l['name']), e(qty($l['qty']) . ' ' . $l['unit']), $l['rate'] > 0 ? money($l['rate']) : '<span class="sub" style="display:inline">no rate</span>', '<b>' . money($v) . '</b>');
    }
    $st = array(array('Stock value', money($tot)), array('Lines in stock', count($r)));
    arsort($by);
    foreach (array_slice($by, 0, 2, true) as $k => $v) {
        $st[] = array($k, money($v[1]) . ' · ' . $v[0] . ' line' . ($v[0] === 1 ? '' : 's'));
    }
    echo stats($st);
    echo tbl(array(array('t' => 'Category'), array('t' => 'Material', 'w' => 1), array('t' => 'In stock', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Value', 'n' => 1)), $r, null, 'The store is empty.');
} elseif ($tab === 'ledger') {
    $k = isset($names[get('kind')]) ? get('kind') : '';
    $sel = '<label style="font-size:13px">Kind<br><select name="kind"><option value="">All</option>';
    foreach ($names as $kk => $n) {
        $sel .= '<option value="' . e($kk) . '"' . ($kk === $k ? ' selected' : '') . '>' . e($n) . '</option>';
    }
    printf($range, $sel . '</select></label>');
    $w = $k !== '' ? ' AND m.kind = ?' : '';
    $p = array($from, $to);
    if ($k !== '') {
        $p[] = $k;
    }
    $M = rows("SELECT m.*, i.brand, i.name, i.unit, o.label, o.buy_rate FROM lib_stock_moves m JOIN lib_items i ON i.id = m.item_id JOIN lib_item_options o ON o.id = m.option_id WHERE m.move_date BETWEEN ? AND ? $w ORDER BY m.move_date DESC, m.id DESC LIMIT 1000", $p);
    $in = 0;
    $out = 0;
    $r = array();
    foreach ($M as $m) {
        $rate = $m['rate'] !== null ? (float) $m['rate'] : (float) $m['buy_rate'];
        $v = $m['qty'] * $rate;
        $in += $v > 0 ? $v : 0;
        $out += $v < 0 ? -$v : 0;
        $r[] = array(e(d($m['move_date'])), e(trim($m['brand'] . ' ' . $m['name']) . ' · ' . $m['label'] . ($m['colour'] !== '' ? ' · ' . $m['colour'] : '')), e(isset($names[$m['kind']]) ? $names[$m['kind']] : $m['kind']),
            e(trim($m['ref_no'] . ($m['party'] !== '' ? ' · ' . $m['party'] : '') . ($m['note'] !== '' ? ' · ' . $m['note'] : ''), ' ·')) . '<span class="sub">' . e($m['by_name']) . '</span>',
            '<b style="color:' . ($m['qty'] > 0 ? '#2f7d1e' : '#a83a36') . '">' . ($m['qty'] > 0 ? '+' : '−') . e(qty(abs($m['qty'])) . ' ' . $m['unit']) . '</b>', ($v < 0 ? '−' : '') . money(abs($v)));
    }
    echo stats(array(array('Movements', count($M) . (count($M) === 1000 ? ' (the newest 1,000)' : '')), array('Came in', money($in)), array('Went out', money($out))));
    echo tbl(array(array('t' => 'Date'), array('t' => 'Material', 'w' => 1), array('t' => 'Kind'), array('t' => 'Reference'), array('t' => 'Quantity', 'n' => 1), array('t' => 'Value', 'n' => 1)), $r, null, 'No movements in these dates.');
} elseif ($tab === 'orders') {
    $MC = mm_order_cost();
    $LC = lab_orders_cost();
    $seeLab = can_open('labour.php'); // hourly rates are wages: other logins see the hours, not the cost
    if (!$seeLab) {
        foreach ($LC as $k => $v) {
            $LC[$k]['cost'] = 0;
            $LC[$k]['unrated'] = false;
        }
    }
    $ids = array_unique(array_merge(array_keys($MC), array_keys($LC)));
    $r = array();
    $hr = array();
    $ti = 0;
    $tl = 0;
    $tv = 0;
    $noRate = false;
    if ($ids) {
        foreach (orders_list('AND o.id IN (' . implode(',', array_map('intval', $ids)) . ')') as $o) {
            $c = isset($MC[$o['id']]) ? $MC[$o['id']] : array('issued' => 0, 'returned' => 0, 'net' => 0, 'slips' => 0);
            $l = isset($LC[$o['id']]) ? $LC[$o['id']] : array('h' => 0, 'cost' => 0, 'unrated' => false, 'n' => 0);
            $both = $c['net'] + $l['cost'];
            $ti += $c['net'];
            $tl += $l['cost'];
            $tv += $o['sub_total'];
            $noRate = $noRate || $l['unrated'];
            $r[] = array('<b>' . e($o['order_no']) . '</b><span class="sub">' . e($o['company']) . '</span>', order_pill($o['stage']),
                $c['slips'] ? money($c['net']) . '<span class="sub">' . (int) $c['slips'] . ' slip' . ($c['slips'] === 1 ? '' : 's') . ($c['returned'] > 0 ? ' · issued ' . money($c['issued']) . ', returned ' . money($c['returned']) : '') . '</span>' : '—',
                $l['n'] ? (!$seeLab ? '' : ($l['cost'] > 0 ? money($l['cost']) : '<span class="sub">set a rate</span>')) . '<span class="sub">' . e(att_hm($l['h'])) . ' on site' . ($l['unrated'] && $l['cost'] > 0 ? ' · part without a rate' : '') . '</span>' : '—',
                '<b>' . money($both) . '</b>', money($o['sub_total']), $o['sub_total'] > 0 ? round($both / $o['sub_total'] * 100) . '%' : '—');
            $hr[] = can_open('order_view.php') ? 'order_view.php?id=' . $o['id'] : null;
        }
    }
    $fac = (float) val("SELECT COALESCE(SUM(CASE WHEN kind = 'issue' THEN amount ELSE -amount END), 0) FROM mi_slips WHERE order_id IS NULL AND job_id IS NULL");
    $job = (float) val("SELECT COALESCE(SUM(CASE WHEN kind = 'issue' THEN amount ELSE -amount END), 0) FROM mi_slips WHERE job_id IS NOT NULL");
    echo stats(array(array('Material on orders', money($ti)), array('Site labour on orders', $tl > 0 ? money($tl) : '—'), array('Value of those orders, before GST', money($tv) . ($tv > 0 ? ' · material and labour ' . round(($ti + $tl) / $tv * 100) . '%' : '')), array('On job cards', money($job)), array('Factory use, no order', money($fac))));
    echo tbl(array(array('t' => 'Order', 'w' => 1), array('t' => 'Stage'), array('t' => 'Material cost', 'n' => 1), array('t' => 'Site labour', 'n' => 1), array('t' => 'Material and labour', 'n' => 1), array('t' => 'Order value', 'n' => 1), array('t' => 'Share', 'n' => 1)), $r, $hr, 'No material has been issued to an order and nobody has checked in at an order\'s site yet.');
    echo '<p class="sub" style="margin:8px 2px 0">Material cost is what the store issued on slips, less what came back, at purchase rates. Site labour is the hours checked in at the order\'s site × each person\'s hourly rate (People › Site labour)' . ($noRate ? '; some hours have no rate yet and are not costed' : '') . '. Material a client supplied is not a cost: it is in Client material. Factory wages, machines and overheads are not here: they are in Cost management. Order value is the boxes before delivery and GST.</p>';
} else {
    printf($range, '');
    $R = rows("SELECT i.cat, c.name AS cat_name, i.brand, i.name, i.unit, o.label, l.colour, SUM(CASE WHEN s.kind = 'issue' THEN l.qty ELSE -l.qty END) AS qty, SUM(CASE WHEN s.kind = 'issue' THEN l.amount ELSE -l.amount END) AS amt
                 FROM mi_lines l JOIN mi_slips s ON s.id = l.slip_id JOIN lib_items i ON i.id = l.item_id JOIN lib_item_options o ON o.id = l.option_id JOIN lib_categories c ON c.code = i.cat
                WHERE s.slip_date BETWEEN ? AND ? GROUP BY l.option_id, l.colour ORDER BY amt DESC", array($from, $to));
    $r = array();
    $tot = 0;
    foreach ($R as $x) {
        $tot += $x['amt'];
        $r[] = array(e($x['cat_name']), e(trim($x['brand'] . ' ' . $x['name']) . ' · ' . $x['label'] . ($x['colour'] !== '' ? ' · ' . $x['colour'] : '')), e(qty($x['qty']) . ' ' . $x['unit']), '<b>' . money($x['amt']) . '</b>');
    }
    echo stats(array(array('Used, ' . d($from) . ' to ' . d($to), money($tot)), array('Materials', count($r))));
    echo tbl(array(array('t' => 'Category'), array('t' => 'Material', 'w' => 1), array('t' => 'Used, net of returns', 'n' => 1), array('t' => 'Value', 'n' => 1)), $r, null, 'Nothing was issued in these dates.');
}
echo '</div>';
include __DIR__ . '/includes/footer.php';
