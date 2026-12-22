<?php
/**
 * Boxkart · Purchasing › Price comparison: supplier against supplier for one material, from the quotes typed in here,
 * with the last purchase from each and the history. Included by purchasing.php ($sups, $supAct, $supSel).
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
if (!pur_cmp_ready()) {
    echo '<div class="flash warn"><b>The price comparison needs its table.</b> Import database/phase81.sql once, then open this page again.</div>';
    return;
}
$items = lib_items();
$optText = array();
$optUnit = array();
$optRate = array();
foreach ($items as $it) {
    foreach ($it['opts'] as $op) {
        $optText[(int) $op['id']] = trim($it['brand'] . ' ' . $it['name'] . ' · ' . $op['label']);
        $optUnit[(int) $op['id']] = $it['unit'];
        $optRate[(int) $op['id']] = (float) $op['buy_rate'];
    }
}
$opt = isset($optText[(int) get('opt')]) ? (int) get('opt') : 0;
$optSel = function ($name, $cur, $blank) use ($optText) {
    $h = '<select name="' . $name . '"' . ($name === 'option_id' ? ' required' : '') . '><option value="">' . e($blank) . '</option>';
    foreach ($optText as $k => $t) {
        $h .= '<option value="' . $k . '"' . ($cur === $k ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return $h . '</select>';
};
$vs = function ($rate, $base) {
    if ($base <= 0 || $rate <= 0) {
        return '';
    }
    $p = ($rate - $base) / $base * 100;
    return abs($p) < 0.05 ? '<span class="sub">same as the master rate</span>' : '<span class="sub" style="color:' . ($p > 0 ? '#b42318' : '#2c6e1f') . '">' . ($p > 0 ? '+' : '−') . number_format(abs($p), 1) . '% against the master rate</span>';
};
echo panel_head('Price comparison', 'Supplier against supplier for one material: each supplier\'s latest quote, the minimum order, the days to deliver, what was last bought from them, and the history. The pick is the lowest valid quote that arrives within 7 days.',
    '<a class="btn ghost" href="pur_compare_csv.php' . ($opt ? '?opt=' . $opt : '') . '">Download CSV</a>');
?>
  <form method="get" action="purchasing.php" class="tools" style="margin:6px 0 14px"><input type="hidden" name="tab" value="cmp"><?= $optSel('opt', $opt, 'Every material with a quote') ?><button class="btn ghost" type="submit">Show</button></form>
<?php
if ($opt):
    list($R, $pick) = pur_cmp($opt);
    $base = $optRate[$opt];
    $unit = $optUnit[$opt];
    $lo = null;
    $hi = 0;
    foreach ($R as $r) {
        if (!$r['old']) {
            $lo = $lo === null ? (float) $r['rate'] : min($lo, (float) $r['rate']);
            $hi = max($hi, (float) $r['rate']);
        }
    }
    echo stats(array(array('Suppliers quoted', count($R)), array('Lowest valid quote', $lo !== null ? money($lo) : '—'), array('Highest valid quote', $hi > 0 ? money($hi) : '—'), array('Master rate', $base > 0 ? money($base) : 'no rate yet'),
        array('The pick', $pick ? $pick['sup_name'] : '—')));
    echo sec(mb_strtoupper($optText[$opt]) . ' · PER ' . mb_strtoupper($unit));
    $rws = array();
    foreach ($R as $r) {
        $isPick = $pick && (int) $pick['supplier_id'] === (int) $r['supplier_id'];
        $act = '';
        if (!$r['old'] && $r['is_active']) {
            $act = '<form method="post" action="purchasing_action.php" style="display:flex;gap:6px;align-items:center">' . csrf_field() . '<input type="hidden" name="do" value="po_from_quote"><input type="hidden" name="id" value="' . (int) $r['id'] . '">'
                . '<input type="number" name="qty" min="' . e($r['moq'] > 0 ? qty($r['moq']) : '0.01') . '" step="0.01" value="' . e($r['moq'] > 0 ? qty($r['moq']) : '') . '" placeholder="Qty" style="width:70px" aria-label="Quantity to order from ' . e($r['sup_name']) . '" required>'
                . '<button class="btn ' . ($isPick ? '' : 'ghost ') . 'sm" type="submit">Order</button></form>';
        }
        $rws[] = array('<b>' . e($r['sup_name']) . '</b>' . ($isPick ? ' ' . pill('The pick', 'green') : '') . ($r['old'] ? ' ' . pill('Quote expired', 'grey') : '') . (!$r['is_active'] ? ' ' . pill('Not in use', 'grey') : '') . '<span class="sub">' . e($r['sup_code']) . ($r['note'] !== '' ? ' · ' . e($r['note']) : '') . '</span>',
            '<b>' . money($r['rate']) . '</b>' . ($lo !== null && !$r['old'] && abs($r['rate'] - $lo) < 0.005 ? ' ' . pill('Lowest', 'blue') : '') . '<span class="sub">+ ' . e(qty($r['gst_pct'])) . '% GST</span>' . $vs((float) $r['rate'], $base),
            $r['prev'] !== null ? money($r['prev']) . ($r['prev'] > 0 && abs($r['rate'] - $r['prev']) > 0.004 ? '<span class="sub">' . ($r['rate'] > $r['prev'] ? '▲ ' : '▼ ') . number_format(abs($r['rate'] - $r['prev']) / $r['prev'] * 100, 1) . '%</span>' : '') : '—',
            ($r['lead_days'] > 0 ? (int) $r['lead_days'] . ' day' . ($r['lead_days'] == 1 ? '' : 's') : '—') . ($r['moq'] > 0 ? '<span class="sub">min. ' . e(qty($r['moq'])) . ' ' . e($unit) . '</span>' : ''),
            '<span style="white-space:nowrap">' . e(d($r['quote_date'])) . '</span>' . ($r['valid_till'] ? '<span class="sub">valid till ' . e(d($r['valid_till'])) . '</span>' : ''), $r['bought'] ? money($r['bought']['rate']) . '<span class="sub">' . e(d($r['bought']['grn_date'])) . '</span>' : '—', $act);
    }
    echo tbl(array(array('t' => 'Supplier', 'w' => 1), array('t' => 'Quoted rate', 'n' => 1), array('t' => 'Quote before', 'n' => 1), array('t' => 'Delivery', 'n' => 1), array('t' => 'Quoted on'), array('t' => 'Last bought', 'n' => 1), array('t' => '')),
        $rws, null, 'No supplier has quoted for this material yet. Add the first quote below.');
    if ($pick && $lo !== null && $pick['rate'] > $lo + 0.004) {
        echo '<p class="note" style="max-width:none;margin-top:12px">The lowest quote takes more than 7 days to arrive, so the pick is ' . e($pick['sup_name']) . ' at ' . money($pick['rate']) . ', ' . (int) $pick['lead_days'] . ' days.</p>';
    }
    // ask the suppliers who have not quoted, on WhatsApp
    $asked = array();
    foreach ($R as $r) {
        if (!$r['old']) {
            $asked[(int) $r['supplier_id']] = 1;
        }
    }
    $ask = array_filter($supAct, function ($s) use ($asked) {
        return !isset($asked[(int) $s['id']]) && $s['phone'] !== '';
    });
    if ($ask) {
        $msg = 'Please send your best rate for ' . $optText[$opt] . ' (per ' . $unit . '), with GST %, minimum order and delivery days. ' . setting('company_name') . '.';
        echo '<p class="sub" style="margin:12px 0 0">Ask for a quote on WhatsApp: ';
        foreach ($ask as $s) {
            echo '<a target="_blank" rel="noopener" href="' . e(wa_href($s['phone'], $msg)) . '" style="margin-right:12px">' . e($s['name']) . '</a>';
        }
        echo '</p>';
    }
    echo sec('HISTORY OF QUOTES');
    $h = array();
    foreach (rows('SELECT q.*, s.name AS sup_name FROM pur_quotes q JOIN pur_suppliers s ON s.id = q.supplier_id WHERE q.option_id = ? ORDER BY q.quote_date DESC, q.id DESC LIMIT 120', array($opt)) as $q1) {
        $h[] = array(e(d($q1['quote_date'])), e($q1['sup_name']), money($q1['rate']), e(qty($q1['gst_pct'])) . '%', $q1['moq'] > 0 ? e(qty($q1['moq'])) : '—', $q1['lead_days'] > 0 ? (int) $q1['lead_days'] : '—', e($q1['note'] !== '' ? $q1['note'] : '—'), e($q1['by_name']),
            is_office() ? post_button('purchasing_action.php', array('do' => 'quote_del', 'id' => (int) $q1['id']), 'Remove', 'btn ghost sm', 'Remove this quote of ' . $q1['sup_name'] . '?') : '');
    }
    echo tbl(array(array('t' => 'Date'), array('t' => 'Supplier'), array('t' => 'Rate', 'n' => 1), array('t' => 'GST', 'n' => 1), array('t' => 'Min. order', 'n' => 1), array('t' => 'Days', 'n' => 1), array('t' => 'Note', 'w' => 1), array('t' => 'Entered by'), array('t' => '')), $h, null, '—');
else:
    $L = pur_cmp_list();
    $rws = array();
    $hr = array();
    foreach ($L as $m) {
        $p = $m['pick'];
        $rws[] = array('<b>' . e($m['text']) . '</b><span class="sub">per ' . e($m['unit']) . '</span>', (int) $m['n'], $p ? '<b>' . money($p['rate']) . '</b>' . $vs((float) $p['rate'], (float) $m['buy_rate']) : '<span class="sub">every quote has expired</span>', $p ? e($p['sup_name']) . ($p['lead_days'] > 0 ? '<span class="sub">' . (int) $p['lead_days'] . ' days</span>' : '') : '—',
            $m['spread'] > 0.004 ? money($m['spread']) : '—', $m['buy_rate'] > 0 ? money($m['buy_rate']) : '—');
        $hr[] = 'purchasing.php?tab=cmp&opt=' . (int) $m['option_id'];
    }
    echo tbl(array(array('t' => 'Material', 'w' => 1), array('t' => 'Suppliers quoted', 'n' => 1), array('t' => 'The pick', 'n' => 1), array('t' => 'From'), array('t' => 'Lowest to highest', 'n' => 1), array('t' => 'Master rate', 'n' => 1)), $rws, $hr, 'No supplier quote has been entered yet. Add the first one below.');
endif; ?>
  <?= sec('ADD A SUPPLIER\'S QUOTE') ?>
<?php if (!$supAct): ?><div class="flash warn">Add a supplier first, in the Suppliers tab.</div><?php else: ?>
  <form method="post" action="purchasing_action.php" class="form" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="do" value="quote_add">
    <div class="f"><label>Supplier</label><?= $supSel('supplier_id', (int) get('sup')) ?></div>
    <div class="f"><label>Material</label><?= $optSel('option_id', $opt, 'Choose the material…') ?></div>
    <div class="f"><label>Rate ₹ before GST, per unit</label><input type="number" name="rate" min="0.01" step="0.01" inputmode="decimal" required></div>
    <div class="f"><label>GST %</label><input type="number" name="gst_pct" min="0" max="28" step="0.01" value="18" required></div>
    <div class="f"><label>Minimum order</label><input type="number" name="moq" min="0" step="0.01" placeholder="0 = none"></div>
    <div class="f"><label>Delivery in days</label><input type="number" name="lead_days" min="0" max="365" step="1" placeholder="0 = not said"></div>
    <div class="f"><label>Quoted on</label><input type="date" name="quote_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="f"><label>Valid till (optional)</label><input type="date" name="valid_till"></div>
    <div class="f full"><label>Note</label><input name="note" maxlength="160" placeholder="e.g. rate for 50 sheets and above, delivered"></div>
    <div class="f full"><button class="btn" type="submit">Save the quote</button><p class="sub" style="margin:8px 0 0">A quote does not change the master rate or any price. The master rate changes only when goods are received at a new rate and the super admin approves it.</p></div>
  </form>
<?php endif;
