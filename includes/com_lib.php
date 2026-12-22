<?php
/**
 * Boxkart · Quotes and invoices: the rules in one place.
 * Line totals, discount, GST (CGST + SGST, or IGST for another state), status, numbering and the history
 * of a document are all worked out here, so the form, the list, the print and the reports always agree.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function com_line_types()
{
    return array('box' => 'Box / product', 'material' => 'Material', 'service' => 'Service', 'labour' => 'Labour', 'production' => 'Production charge', 'admin' => 'Administrative charge', 'other' => 'Other charge');
}

/** status key => array(label, pill colour) */
function com_statuses($kind)
{
    if ($kind === 'q') {
        return array('draft' => array('Draft', 'grey'), 'submitted' => array('Submitted', 'blue'), 'review' => array('Under review', 'blue'), 'revise' => array('Revision requested', 'amber'),
            'accepted' => array('Accepted', 'green'), 'rejected' => array('Rejected', 'grey'), 'expired' => array('Expired', 'grey'));
    }
    return array('draft' => array('Draft', 'grey'), 'generated' => array('Generated', 'blue'), 'sent' => array('Sent', 'blue'), 'partial' => array('Partially paid', 'amber'),
        'paid' => array('Paid', 'green'), 'overdue' => array('Overdue', 'red'), 'cancelled' => array('Cancelled', 'grey'));
}

function com_pill($kind, $st)
{
    $all = com_statuses($kind);
    $s = isset($all[$st]) ? $all[$st] : array($st, 'grey');
    return pill($s[0], $s[1]);
}

function com_gst_rates()
{
    return array(0, 5, 12, 18, 28);
}

function com_hsn($type)
{
    return setting('com_hsn_' . $type, '');
}

/** ₹1,23,456.00 — documents always show two decimals */
function com_money($n)
{
    return ((float) $n < 0 ? '− ' : '') . '₹' . inr_group(abs(round((float) $n, 2)), 2);
}

/** Financial year of a date: 2026-11-23 -> 26-27 */
function com_fy($ymd = null)
{
    $t = strtotime($ymd ? $ymd : today());
    $y = (int) date('n', $t) >= 4 ? (int) date('Y', $t) : (int) date('Y', $t) - 1;
    return substr((string) $y, 2) . '-' . substr((string) ($y + 1), 2);
}

/** What the next number of a series would look like (nothing is used up). */
function com_number_preview($kind)
{
    $n = (int) setting($kind === 'q' ? 'com_q_next' : 'com_i_next', 1);
    return setting($kind === 'q' ? 'com_q_prefix' : 'com_i_prefix') . (setting('com_fy', '1') === '1' ? com_fy() . '/' : '') . str_pad((string) $n, max(1, (int) setting('com_pad', 4)), '0', STR_PAD_LEFT);
}

/** Take the next number of a series. Call it inside a transaction: the counter row is locked while it is read. */
function com_take_number($kind, $ymd)
{
    $key = $kind === 'q' ? 'com_q_next' : 'com_i_next';
    $n = (int) val('SELECT svalue FROM settings WHERE skey = ? FOR UPDATE', array($key));
    if ($n < 1) {
        $n = 1;
    }
    q('UPDATE settings SET svalue = ? WHERE skey = ?', array((string) ($n + 1), $key));
    $fy = val("SELECT svalue FROM settings WHERE skey = 'com_fy'") === '1';
    $pad = max(1, (int) val("SELECT svalue FROM settings WHERE skey = 'com_pad'"));
    return val('SELECT svalue FROM settings WHERE skey = ?', array($kind === 'q' ? 'com_q_prefix' : 'com_i_prefix')) . ($fy ? com_fy($ymd) . '/' : '') . str_pad((string) $n, $pad, '0', STR_PAD_LEFT);
}

/**
 * The money of a document.
 *   $lines  rows with qty, rate, disc_pct, gst_pct
 *   $disc   array(type pct|flat, value)
 *   $gstin  the client's GSTIN: when its first two digits differ from our state code the tax is IGST
 * The overall discount is spread over the lines in proportion, so each GST slab is taxed on its own share.
 */
function com_calc($lines, $disc_type, $disc_value, $gstin)
{
    $code = (string) setting('com_state_code', '33');
    $gstin = trim((string) $gstin);
    $inter = preg_match('/^\d{2}/', $gstin) && substr($gstin, 0, 2) !== $code;
    $rows = array();
    $sub = 0;
    foreach ($lines as $l) {
        $gross = (float) $l['qty'] * (float) $l['rate'];
        $net = $gross * (1 - min(100, max(0, (float) $l['disc_pct'])) / 100);
        $rows[] = array('l' => $l, 'gross' => $gross, 'net' => $net);
        $sub += $net;
    }
    $dAmt = min($sub, $disc_type === 'flat' ? max(0, (float) $disc_value) : $sub * max(0, (float) $disc_value) / 100);
    $k = $sub > 0 ? 1 - $dAmt / $sub : 1;
    $taxable = 0;
    $gst = 0;
    foreach ($rows as &$x) {
        $x['tax'] = $x['net'] * $k;
        $x['g'] = $x['tax'] * (float) $x['l']['gst_pct'] / 100;
        $taxable += $x['tax'];
        $gst += $x['g'];
    }
    unset($x);
    $raw = $taxable + $gst;
    $total = round($raw);
    return array('rows' => $rows, 'sub' => round($sub, 2), 'dAmt' => round($dAmt, 2), 'taxable' => round($taxable, 2), 'gst' => round($gst, 2),
        'cgst' => $inter ? 0 : round($gst / 2, 2), 'sgst' => $inter ? 0 : round($gst / 2, 2), 'igst' => $inter ? round($gst, 2) : 0, 'inter' => $inter,
        'round' => round($total - $raw, 2), 'total' => $total, 'disc_pct_of_sub' => $sub > 0 ? $dAmt / $sub * 100 : 0);
}

/** One document with its client, lines, payments and worked-out totals and status. */
function com_doc($id)
{
    $d = row('SELECT d.*, c.company, c.name AS contact, c.phone, c.gstin, c.address, c.client_no FROM com_docs d JOIN jw_clients c ON c.id = d.client_id WHERE d.id = ?', array((int) $id));
    if (!$d) {
        return null;
    }
    $d['lines'] = rows('SELECT * FROM com_doc_lines WHERE doc_id = ? ORDER BY sort_order, id', array($d['id']));
    $d['pays'] = rows('SELECT * FROM com_doc_payments WHERE doc_id = ? ORDER BY pay_date, id', array($d['id']));
    $d['T'] = com_calc($d['lines'], $d['disc_type'], $d['disc_value'], $d['gstin']);
    $d['paid'] = 0;
    foreach ($d['pays'] as $p) {
        $d['paid'] += $p['amount'];
    }
    $d['st'] = com_status($d['kind'], $d['status'], $d['valid_until'], $d['due_date'], $d['T']['total'], $d['paid']);
    return $d;
}

/**
 * The status shown. Two of them are never stored, they follow the date and the payments:
 *   a quotation still waiting after its validity date is Expired
 *   an invoice is Paid, Partially paid or Overdue from what has been received
 */
function com_status($kind, $status, $valid, $due, $total, $paid)
{
    if ($kind === 'q') {
        return (in_array($status, array('submitted', 'review', 'revise'), true) && $valid && $valid < today()) ? 'expired' : $status;
    }
    if ($status === 'cancelled' || $status === 'draft') {
        return $status;
    }
    if ($total > 0 && $paid >= $total - 0.5) {
        return 'paid';
    }
    if ($due && $due < today()) {
        return 'overdue';
    }
    return $paid > 0 ? 'partial' : $status;
}

/** Every quotation or every invoice, with the shown status, for the lists and the reports. */
function com_docs($kind)
{
    $list = rows("SELECT d.*, c.company, (SELECT COALESCE(SUM(p.amount), 0) FROM com_doc_payments p WHERE p.doc_id = d.id) AS paid,
                         (SELECT COUNT(*) FROM com_doc_lines l WHERE l.doc_id = d.id) AS line_count
                    FROM com_docs d JOIN jw_clients c ON c.id = d.client_id WHERE d.kind = ? ORDER BY d.id DESC", array($kind));
    foreach ($list as &$d) {
        $d['st'] = com_status($kind, $d['status'], $d['valid_until'], $d['due_date'], (float) $d['total'], (float) $d['paid']);
    }
    unset($d);
    return $list;
}

function com_log($doc_id, $note)
{
    $u = current_user();
    insert('com_doc_logs', array('doc_id' => $doc_id, 'who' => $u ? $u['name'] : 'Boxkart', 'note' => mb_substr($note, 0, 250)));
}

/** 1234567 -> Rupees Twelve Lakh Thirty Four Thousand Five Hundred Sixty Seven Only */
function rupees_in_words($n)
{
    $n = (int) round($n);
    if ($n === 0) {
        return 'Rupees Zero Only';
    }
    $ones = array('', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
    $tens = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
    $two = function ($x) use ($ones, $tens) {
        return $x < 20 ? $ones[$x] : trim($tens[(int) ($x / 10)] . ' ' . $ones[$x % 10]);
    };
    $three = function ($x) use ($ones, $two) {
        $h = (int) ($x / 100);
        $r = $x % 100;
        return trim(($h ? $ones[$h] . ' Hundred' : '') . ($r ? ' ' . $two($r) : ''));
    };
    $out = array();
    $crore = (int) ($n / 10000000);
    $n %= 10000000;
    $lakh = (int) ($n / 100000);
    $n %= 100000;
    $thou = (int) ($n / 1000);
    $n %= 1000;
    if ($crore) {
        $out[] = ($crore > 999 ? rtrim(str_replace(array('Rupees ', ' Only'), '', rupees_in_words($crore))) : $three($crore)) . ' Crore';
    }
    if ($lakh) {
        $out[] = $two($lakh) . ' Lakh';
    }
    if ($thou) {
        $out[] = $two($thou) . ' Thousand';
    }
    if ($n) {
        $out[] = $three($n);
    }
    return 'Rupees ' . implode(' ', $out) . ' Only';
}

/** The filter strip above the two lists. */
function com_filter_strip($page, $kind, $list, $current)
{
    $counts = array();
    foreach ($list as $d) {
        $counts[$d['st']] = isset($counts[$d['st']]) ? $counts[$d['st']] + 1 : 1;
    }
    $tabs = array('all' => array('All', count($list)));
    foreach (com_statuses($kind) as $k => $s) {
        $tabs[$k] = array($s[0], isset($counts[$k]) ? $counts[$k] : 0);
    }
    return tabs($page, $tabs, $current, '', 'st');
}
