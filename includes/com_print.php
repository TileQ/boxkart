<?php
/**
 * Boxkart · Quotes and invoices: the printed quotation or tax invoice.
 * com_doc_html() draws one document from the array com_doc() gives (or from an unsaved form, for the preview).
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function com_doc_html($d)
{
    $q = $d['kind'] === 'q';
    $T = $d['T'];
    $types = com_line_types();
    $sts = com_statuses($d['kind']);
    $meta = array(array($q ? 'Quotation no.' : 'Invoice no.', $d['doc_no'] ? $d['doc_no'] : 'Draft'), array('Date', d($d['doc_date'])), array($q ? 'Valid until' : 'Due date', d($q ? $d['valid_until'] : $d['due_date'])),
        array('Place of supply', $T['inter'] ? 'Other state (' . substr((string) $d['gstin'], 0, 2) . ')' : setting('com_state', 'Tamil Nadu')), array('Status', $sts[$d['st']][0]));
    if ($d['project_ref']) {
        $meta[] = array('Project', $d['project_ref']);
    }
    $h = '<div class="doc">' . doc_head($q ? 'QUOTATION' : 'TAX INVOICE', $meta);
    if ($d['title']) {
        $h .= '<h2 style="font-size:15px;margin-bottom:8px">' . e($d['title']) . '</h2>';
    }
    if ($d['intro']) {
        $h .= '<p style="margin-bottom:12px;font-size:13px">' . e($d['intro']) . '</p>';
    }
    $h .= doc_party($q ? 'QUOTATION FOR' : 'BILL TO', array('company' => $d['company'], 'name' => $d['contact'], 'phone' => $d['phone'], 'address' => $d['address'], 'gstin' => $d['gstin']));
    $out = array();
    foreach ($T['rows'] as $i => $x) {
        $l = $x['l'];
        $out[] = array($i + 1, '<b>' . e($l['description']) . '</b><span class="sub">' . e(isset($types[$l['ltype']]) ? $types[$l['ltype']] : '') . '</span>', e($l['hsn']), e(qty($l['qty']) . ' ' . $l['unit']), com_money($l['rate']),
            $l['disc_pct'] > 0 ? e(qty($l['disc_pct'])) . '%' : '—', com_money($x['tax']), e(qty($l['gst_pct'])) . '%', com_money($x['tax'] + $x['g']));
    }
    $h .= tbl(array(array('t' => '#'), array('t' => 'Description', 'w' => 1), array('t' => 'HSN/SAC'), array('t' => 'Qty', 'n' => 1), array('t' => 'Rate', 'n' => 1), array('t' => 'Disc.', 'n' => 1), array('t' => 'Taxable', 'n' => 1),
        array('t' => 'GST', 'n' => 1), array('t' => 'Amount', 'n' => 1)), $out, null, 'No lines.');
    $sum = array(array('Sub-total', $T['sub']));
    if ($T['dAmt'] > 0) {
        $sum[] = array('Discount' . ($d['disc_name'] ? ' · ' . $d['disc_name'] : '') . ($d['disc_type'] === 'pct' ? ' (' . qty($d['disc_value']) . '%)' : ''), -$T['dAmt']);
    }
    $sum[] = array('Taxable value', $T['taxable']);
    if ($T['inter']) {
        $sum[] = array('IGST', $T['igst']);
    } else {
        $sum[] = array('CGST', $T['cgst']);
        $sum[] = array('SGST', $T['sgst']);
    }
    if ($T['round'] != 0) {
        $sum[] = array('Round off', $T['round']);
    }
    $h .= '<div class="grid2" style="margin-top:16px;align-items:start"><div><div class="sec" style="margin-top:0">AMOUNT IN WORDS</div><p style="font-size:13px">' . e(rupees_in_words($T['total'])) . '</p>';
    if ($d['terms_name']) {
        $h .= '<div class="sec">PAYMENT TERMS</div><p style="font-size:13px">' . e($d['terms_name']) . ($d['adv_pct'] > 0 ? ' · ' . e(qty($d['adv_pct'])) . '% advance (' . com_money($T['total'] * $d['adv_pct'] / 100) . ')' : '') . '</p>';
    }
    $h .= '</div><div class="tot" style="margin-top:0;width:auto">';
    foreach ($sum as $s) {
        $h .= '<div><span>' . e($s[0]) . '</span><span>' . com_money($s[1]) . '</span></div>';
    }
    $h .= '<div class="g"><span>' . ($q ? 'Quotation total' : 'Invoice total') . '</span><span>' . com_money($T['total']) . '</span></div>';
    if (!$q && $d['paid'] > 0) {
        $h .= '<div><span>Paid</span><span>' . com_money(-$d['paid']) . '</span></div><div class="g"><span>Balance due</span><span>' . com_money(max(0, $T['total'] - $d['paid'])) . '</span></div>';
    }
    $h .= '</div></div>';
    if (!$q && $d['pays']) {
        $out = array();
        foreach ($d['pays'] as $p) {
            $out[] = array(d($p['pay_date']), e($p['mode'] . ($p['reference'] ? ' · ' . $p['reference'] : '')), com_money($p['amount']));
        }
        $h .= '<div class="sec">PAYMENTS RECEIVED</div>' . tbl(array(array('t' => 'Date'), array('t' => 'Mode'), array('t' => 'Amount', 'n' => 1)), $out);
    }
    if (!$q) {
        $bank = array_filter(array(setting('company_bank'), setting('company_ifsc') ? 'IFSC ' . setting('company_ifsc') : '', setting('company_upi') ? 'UPI ' . setting('company_upi') : ''));
        if ($bank) {
            $h .= '<p style="margin-top:14px;font-size:13px"><b>Pay to ' . e(setting('company_legal', setting('company_name'))) . ':</b> ' . e(implode(' · ', $bank)) . '</p>';
        }
    }
    $terms = array_filter(array_map('trim', preg_split('/\n+/', (string) $d['terms'])));
    if ($terms) {
        $h .= '<div class="sec">TERMS</div><ol style="padding-left:18px;font-size:12.5px;line-height:1.6">';
        foreach ($terms as $t) {
            $h .= '<li>' . e($t) . '</li>';
        }
        $h .= '</ol>';
    }
    if ($d['notes']) {
        $h .= '<p style="margin-top:12px;font-size:12.5px"><b>Notes.</b> ' . e($d['notes']) . '</p>';
    }
    $accepted = $q && $d['decided_status'] === 'accepted' ? 'Accepted: ' . $d['decided_by'] . ' · ' . d($d['decided_at']) : ($q ? 'Accepted by the client' : 'Received by');
    return $h . doc_sign($accepted) . '</div>';
}
