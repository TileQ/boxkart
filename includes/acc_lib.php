<?php
/**
 * Boxkart · Accountant export (the HTML's v222): for a period, every sales invoice, receipt, refund, supplier bill,
 * supplier payment and expense as two Tally files (ledgers, then vouchers, in Tally's XML import format) and three
 * registers as CSV. Ledger names are set once to match the accountant's Tally company.
 */
function tl_def()
{
    return array('company' => '', 'bank' => 'Bank Account', 'cash' => 'Cash', 'sBox' => 'Sales - Box units', 'sInv' => 'Sales - Invoices', 'sJw' => 'Sales - Job work', 'purch' => 'Purchases', 'exp' => 'Factory expenses',
        'round' => 'Round off', 'oc' => 'Output CGST', 'os' => 'Output SGST', 'oi' => 'Output IGST', 'ic' => 'Input CGST', 'is' => 'Input SGST', 'ii' => 'Input IGST');
}
function tl_labels()
{
    return array('company' => 'Company name in Tally (empty = the company open in Tally)', 'bank' => 'Bank ledger', 'cash' => 'Cash ledger', 'sBox' => 'Sales: box orders', 'sInv' => 'Sales: invoices made in Boxkart', 'sJw' => 'Sales: job work',
        'purch' => 'Purchases', 'exp' => 'Other expenses (the cost head is added)', 'round' => 'Round off', 'oc' => 'Output CGST', 'os' => 'Output SGST', 'oi' => 'Output IGST', 'ic' => 'Input CGST (supplier bills)', 'is' => 'Input SGST (supplier bills)', 'ii' => 'Input IGST (supplier bills)');
}
function tl_cfg()
{
    $c = json_decode((string) setting('tl_cfg', ''), true);
    $d = tl_def();
    foreach ($d as $k => $v) {
        if (is_array($c) && isset($c[$k]) && ($k === 'company' || trim((string) $c[$k]) !== '')) {
            $d[$k] = trim((string) $c[$k]);
        }
    }
    return $d;
}
function tl_period($p, $from = '', $to = '')
{
    $y = (int) date('Y');
    $m = (int) date('n');
    if ($p === 'custom' && date_or_null($from) && date_or_null($to) && $from <= $to) {
        return array('custom', $from, $to, 'Chosen dates');
    }
    if ($p === 'last') {
        $a = date('Y-m-01', strtotime(date('Y-m-01') . ' -1 month'));
        return array('last', $a, date('Y-m-t', strtotime($a)), date('F Y', strtotime($a)));
    }
    if ($p === 'fy') {
        $fy = $m >= 4 ? $y : $y - 1;
        return array('fy', $fy . '-04-01', today(), 'FY ' . $fy . '-' . sprintf('%02d', ($fy + 1) % 100) . ' to date');
    }
    return array('month', date('Y-m-01'), today(), date('F Y'));
}
/** Every voucher of the period: type, no, date, party, grp, gstin, lines array(array(ledger, +debit or -credit)), narr, reg */
function tl_vouchers($from, $to)
{
    $C = tl_cfg();
    $V = array();
    $to2 = $to . ' 23:59:59';
    $names = array();
    $party = function ($nm, $grp, $id) use (&$names) {
        $n = trim((string) $nm) !== '' ? trim((string) $nm) : 'Customer';
        $k = mb_strtolower($n);
        if (isset($names[$k]) && $names[$k] !== $grp . $id) {
            $n .= ' (' . ($grp === 'Sundry Creditors' ? 'supplier' : $id) . ')';
        } else {
            $names[$k] = $grp . $id;
        }
        return $n;
    };
    $bankOf = function ($mode) use ($C) {
        return stripos((string) $mode, 'cash') !== false ? $C['cash'] : $C['bank'];
    };
    $sale = function ($no, $date, $cid, $firm, $gstin, $tax, $cg, $sg, $ig, $round, $total, $led, $ref) use (&$V, $C, $party) {
        $P = $party($firm, 'Sundry Debtors', 'C' . $cid);
        $round = round($total - $tax - $cg - $sg - $ig, 2); // the balancing figure, so every voucher adds to zero
        $L = array(array($P, $total), array($led, -$tax));
        if ($cg) {
            $L[] = array($C['oc'], -$cg);
        }
        if ($sg) {
            $L[] = array($C['os'], -$sg);
        }
        if ($ig) {
            $L[] = array($C['oi'], -$ig);
        }
        if (abs($round) >= 0.005) {
            $L[] = array($C['round'], -$round);
        }
        $V[] = array('type' => 'Sales', 'no' => $no, 'date' => substr($date, 0, 10), 'party' => $P, 'grp' => 'Sundry Debtors', 'gstin' => (string) $gstin, 'lines' => $L, 'narr' => $ref !== '' ? 'Against ' . $ref : '',
            'reg' => array('kind' => 'sales', 'tax' => $tax, 'cgst' => $cg, 'sgst' => $sg, 'igst' => $ig, 'round' => $round, 'total' => $total, 'ref' => $ref, 'stream' => $led));
    };
    $cname = function ($c) {
        return $c['company'] !== '' ? $c['company'] : $c['name'];
    };
    // 1. box orders: the tax invoice, dated the day of dispatch
    foreach (rows("SELECT o.*, c.company, c.name, c.gstin FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.inv_no IS NOT NULL AND o.inv_no <> '' AND o.stage <> 'cancelled'
                     AND COALESCE(o.dispatched_at, o.delivered_at) BETWEEN ? AND ?", array($from, $to2)) as $o) {
        $cg = (float) $o['cgst'];
        $sg = (float) $o['sgst'];
        $ig = (float) $o['igst'];
        if ($cg + $sg + $ig < 0.005 && $o['gst_amount'] > 0) { // orders kept before the split was stored
            $cg = round($o['gst_amount'] / 2, 2);
            $sg = round($o['gst_amount'] - $cg, 2);
        }
        $taxable = round($o['sub_total'] + $o['delivery_amount'], 2);
        $round = round($o['total'] - $taxable - $cg - $sg - $ig, 2);
        $sale($o['inv_no'], $o['dispatched_at'] ? $o['dispatched_at'] : $o['delivered_at'], $o['client_id'], $cname($o), $o['bill_gstin'] !== '' ? $o['bill_gstin'] : $o['gstin'], $taxable, $cg, $sg, $ig, $round, (float) $o['total'], $C['sBox'], $o['order_no']);
    }
    // 2. receipts and refunds on box orders, confirmed with the bank
    foreach (rows("SELECT p.*, o.order_no, o.client_id, c.company, c.name FROM order_payments p JOIN orders o ON o.id = p.order_id JOIN jw_clients c ON c.id = o.client_id
                    WHERE p.status = 'Confirmed' AND p.pay_date BETWEEN ? AND ? ORDER BY p.id", array($from, $to)) as $p) {
        $P = $party($cname($p), 'Sundry Debtors', 'C' . $p['client_id']);
        $amt = abs((float) $p['amount']);
        $bank = $bankOf($p['mode']);
        if ($p['kind'] === 'refund') {
            $V[] = array('type' => 'Payment', 'no' => 'BK-CN-' . $p['id'], 'date' => $p['pay_date'], 'party' => $P, 'grp' => 'Sundry Debtors', 'gstin' => '', 'lines' => array(array($P, $amt), array($bank, -$amt)),
                'narr' => 'Refund for ' . $p['order_no'] . ($p['note'] !== '' ? ' · ' . $p['note'] : ''), 'reg' => array('kind' => 'out', 'mode' => $p['mode'], 'ref' => $p['order_no'], 'utr' => $p['ref_no'], 'to' => $P));
        } else {
            $V[] = array('type' => 'Receipt', 'no' => 'BK-RC-' . $p['id'], 'date' => $p['pay_date'], 'party' => $P, 'grp' => 'Sundry Debtors', 'gstin' => '', 'lines' => array(array($bank, $amt), array($P, -$amt)),
                'narr' => 'Payment for ' . $p['order_no'] . ($p['ref_no'] !== '' ? ' · ref ' . $p['ref_no'] : ''), 'reg' => array('kind' => 'in', 'mode' => $p['mode'], 'ref' => $p['order_no'], 'utr' => $p['ref_no'], 'to' => $P));
        }
    }
    // 3. invoices made in Boxkart and what was received on them
    foreach (rows("SELECT d.*, c.company, c.name, c.gstin FROM com_docs d JOIN jw_clients c ON c.id = d.client_id WHERE d.kind = 'i' AND d.status NOT IN ('draft', 'cancelled') AND d.doc_no <> ''") as $d) {
        if ($d['doc_date'] >= $from && $d['doc_date'] <= $to) {
            $T = com_calc(rows('SELECT * FROM com_doc_lines WHERE doc_id = ? ORDER BY id', array($d['id'])), $d['disc_type'], $d['disc_value'], $d['gstin']);
            $sale($d['doc_no'], $d['doc_date'], $d['client_id'], $cname($d), $d['gstin'], $T['taxable'], $T['cgst'], $T['sgst'], $T['igst'], $T['round'], $T['total'], $C['sInv'], (string) $d['title']);
        }
        foreach (rows('SELECT * FROM com_doc_payments WHERE doc_id = ? AND pay_date BETWEEN ? AND ? ORDER BY id', array($d['id'], $from, $to)) as $i => $p) {
            $P = $party($cname($d), 'Sundry Debtors', 'C' . $d['client_id']);
            $amt = (float) $p['amount'];
            $V[] = array('type' => 'Receipt', 'no' => $d['doc_no'] . '-R' . $p['id'], 'date' => $p['pay_date'], 'party' => $P, 'grp' => 'Sundry Debtors', 'gstin' => '', 'lines' => array(array($bankOf($p['mode']), $amt), array($P, -$amt)),
                'narr' => 'Payment for ' . $d['doc_no'] . ($p['reference'] !== '' ? ' · ref ' . $p['reference'] : ''), 'reg' => array('kind' => 'in', 'mode' => $p['mode'], 'ref' => $d['doc_no'], 'utr' => $p['reference'], 'to' => $P));
        }
    }
    // 4. job work invoices and receipts
    $code = (string) setting('com_state_code', '33');
    foreach (rows('SELECT i.*, c.company, c.name, c.gstin FROM jw_invoices i JOIN jw_clients c ON c.id = i.client_id WHERE i.invoice_date BETWEEN ? AND ? ORDER BY i.id', array($from, $to)) as $i) {
        $inter = preg_match('/^\d{2}/', trim((string) $i['gstin'])) && substr(trim($i['gstin']), 0, 2) !== $code;
        $g = (float) $i['gst_amount'];
        $cg = $inter ? 0 : round($g / 2, 2);
        $sale($i['invoice_no'], $i['invoice_date'], $i['client_id'], $cname($i), $i['gstin'], (float) $i['taxable'], $cg, $inter ? 0 : round($g - $cg, 2), $inter ? $g : 0, round($i['total'] - $i['taxable'] - $g, 2), (float) $i['total'], $C['sJw'], '');
    }
    foreach (rows("SELECT r.*, c.company, c.name FROM jw_receipts r JOIN jw_clients c ON c.id = r.client_id WHERE r.status = 'Cleared' AND r.receipt_date BETWEEN ? AND ? ORDER BY r.id", array($from, $to)) as $r) {
        $P = $party($cname($r), 'Sundry Debtors', 'C' . $r['client_id']);
        $amt = (float) $r['amount'];
        $V[] = array('type' => 'Receipt', 'no' => $r['receipt_no'], 'date' => $r['receipt_date'], 'party' => $P, 'grp' => 'Sundry Debtors', 'gstin' => '', 'lines' => array(array($bankOf($r['mode']), $amt), array($P, -$amt)),
            'narr' => 'Job work payment' . ($r['reference'] !== '' ? ' · ref ' . $r['reference'] : ''), 'reg' => array('kind' => 'in', 'mode' => $r['mode'], 'ref' => 'Job work', 'utr' => $r['reference'], 'to' => $P));
    }
    // 5. supplier bills and payments
    if (function_exists('pur_ready') && pur_ready()) {
        foreach (rows("SELECT b.*, s.name, s.gstin, s.state, o.po_no FROM pur_bills b JOIN pur_suppliers s ON s.id = b.supplier_id LEFT JOIN pur_orders o ON o.id = b.po_id WHERE b.bill_date BETWEEN ? AND ? ORDER BY b.id", array($from, $to)) as $b) {
            $P = $party($b['name'], 'Sundry Creditors', 'S' . $b['supplier_id']);
            $amt = (float) $b['amount'];
            // a bill booked with its GST: purchases at the taxable value, the GST on the input ledgers
            $gs = isset($b['gst_amount']) && $b['gst_amount'] > 0 ? pur_gst_split($b['gst_amount'], $b['igst']) : array(0, 0, 0);
            $tx = array_sum($gs) > 0 ? round($amt - array_sum($gs), 2) : $amt;
            $ln = array(array($C['purch'], $tx));
            foreach (array('ic', 'is', 'ii') as $gi => $gk) {
                if ($gs[$gi] > 0) {
                    $ln[] = array($C[$gk], $gs[$gi]);
                }
            }
            $ln[] = array($P, -$amt);
            $V[] = array('type' => 'Purchase', 'no' => $b['bill_no'], 'date' => $b['bill_date'], 'party' => $P, 'grp' => 'Sundry Creditors', 'gstin' => (string) $b['gstin'], 'lines' => $ln,
                'narr' => 'Supplier bill ' . $b['bill_no'] . ($b['po_no'] ? ' against ' . $b['po_no'] : ''), 'reg' => array('kind' => 'purchase', 'total' => $amt, 'ref' => (string) $b['po_no'], 'due' => $b['due_date'], 'state' => (string) $b['state'], 'tax' => array_sum($gs) > 0 ? $tx : '', 'cgst' => $gs[0], 'sgst' => $gs[1], 'igst' => $gs[2]));
        }
        foreach (rows("SELECT p.*, b.bill_no, b.supplier_id, s.name FROM pur_payments p JOIN pur_bills b ON b.id = p.bill_id JOIN pur_suppliers s ON s.id = b.supplier_id WHERE p.pay_date BETWEEN ? AND ? ORDER BY p.id", array($from, $to)) as $p) {
            $P = $party($p['name'], 'Sundry Creditors', 'S' . $p['supplier_id']);
            $amt = (float) $p['amount'];
            $V[] = array('type' => 'Payment', 'no' => 'BK-PAY-' . $p['id'], 'date' => $p['pay_date'], 'party' => $P, 'grp' => 'Sundry Creditors', 'gstin' => '', 'lines' => array(array($P, $amt), array($bankOf($p['mode']), -$amt)),
                'narr' => 'Payment to ' . $p['name'] . ' for bill ' . $p['bill_no'] . ($p['ref_no'] !== '' ? ' · ref ' . $p['ref_no'] : ''), 'reg' => array('kind' => 'out', 'mode' => $p['mode'], 'ref' => $p['bill_no'], 'utr' => $p['ref_no'], 'to' => $P));
        }
    }
    // 5b. purchase returns: the debit note on the day the material left; a refund received; a replacement undoes the debit note
    if (function_exists('pur_ret_ready') && pur_ready() && pur_ret_ready()) {
        foreach (rows("SELECT r.*, s.name, s.gstin, s.state, o.po_no FROM pur_returns r JOIN pur_suppliers s ON s.id = r.supplier_id JOIN pur_orders o ON o.id = r.po_id
                       WHERE (r.ret_date BETWEEN ? AND ?) OR (r.status IN ('refunded', 'replaced') AND DATE(r.settled_at) BETWEEN ? AND ?) ORDER BY r.id", array($from, $to, $from, $to)) as $r) {
            $P = $party($r['name'], 'Sundry Creditors', 'S' . $r['supplier_id']);
            $amt = (float) $r['total'];
            if ($r['ret_date'] >= $from && $r['ret_date'] <= $to) {
                // the GST of the returned lines is taken back off the input ledgers only when this supplier's bills are booked with their GST
                $split = pur_gst_ready() && $r['gst'] > 0 && val('SELECT COUNT(*) FROM pur_bills WHERE supplier_id = ? AND gst_amount > 0', array($r['supplier_id'])) > 0;
                $gs = $split ? pur_gst_split($r['gst'], pur_is_igst($r['gstin'])) : array(0, 0, 0);
                $ln = array(array($P, $amt), array($C['purch'], -round($amt - array_sum($gs), 2)));
                foreach (array('ic', 'is', 'ii') as $gi => $gk) {
                    if ($gs[$gi] > 0) {
                        $ln[] = array($C[$gk], -$gs[$gi]);
                    }
                }
                $V[] = array('type' => 'Debit Note', 'no' => $r['ret_no'], 'date' => $r['ret_date'], 'party' => $P, 'grp' => 'Sundry Creditors', 'gstin' => (string) $r['gstin'], 'lines' => $ln,
                    'narr' => 'Material returned against ' . $r['po_no'] . ($r['challan'] !== '' ? ' · challan ' . $r['challan'] : ''), 'reg' => array('kind' => 'dnote', 'total' => -$amt, 'ref' => (string) $r['po_no'], 'due' => '', 'state' => (string) $r['state'],
                        'tax' => $split ? -round($amt - array_sum($gs), 2) : '', 'cgst' => -$gs[0], 'sgst' => -$gs[1], 'igst' => -$gs[2]));
            }
            $sd = $r['settled_at'] ? substr($r['settled_at'], 0, 10) : '';
            if ($sd >= $from && $sd <= $to && $r['status'] === 'refunded') {
                $V[] = array('type' => 'Receipt', 'no' => 'BK-DNR-' . $r['id'], 'date' => $sd, 'party' => $P, 'grp' => 'Sundry Creditors', 'gstin' => '', 'lines' => array(array($C['bank'], $amt), array($P, -$amt)),
                    'narr' => 'Refund from ' . $r['name'] . ' for debit note ' . $r['ret_no'] . ($r['settle_ref'] !== '' ? ' · ref ' . $r['settle_ref'] : ''), 'reg' => array('kind' => 'in', 'mode' => '', 'ref' => $r['ret_no'], 'utr' => $r['settle_ref'], 'to' => $P));
            } elseif ($sd >= $from && $sd <= $to && $r['status'] === 'replaced') {
                $V[] = array('type' => 'Purchase', 'no' => $r['ret_no'] . '-R', 'date' => $sd, 'party' => $P, 'grp' => 'Sundry Creditors', 'gstin' => (string) $r['gstin'], 'lines' => array(array($C['purch'], $amt), array($P, -$amt)),
                    'narr' => 'Replacement received for debit note ' . $r['ret_no'] . ($r['settle_ref'] !== '' ? ' · ' . $r['settle_ref'] : ''), 'reg' => array('kind' => 'purchase', 'total' => $amt, 'ref' => $r['ret_no'], 'due' => '', 'state' => (string) $r['state'], 'tax' => '', 'cgst' => 0, 'sgst' => 0, 'igst' => 0));
            }
        }
    }
    // 6. other expenses entered under Budget
    if (function_exists('fin_ready') && fin_ready()) {
        $H = fin_heads();
        foreach (rows('SELECT * FROM fin_expenses WHERE exp_date BETWEEN ? AND ? ORDER BY id', array($from, $to)) as $x) {
            $led = $C['exp'] . ' - ' . (isset($H[$x['head']]) ? $H[$x['head']] : $x['head']);
            $amt = (float) $x['amount'];
            $V[] = array('type' => 'Payment', 'no' => 'BK-EXP-' . $x['id'], 'date' => $x['exp_date'], 'party' => $led, 'grp' => 'Indirect Expenses', 'gstin' => '', 'lines' => array(array($led, $amt), array($C['bank'], -$amt)),
                'narr' => $x['note'], 'reg' => array('kind' => 'out', 'mode' => '', 'ref' => 'Expense', 'utr' => '', 'to' => $led));
        }
    }
    usort($V, function ($a, $b) {
        return strcmp($a['date'], $b['date']) ?: strcmp((string) $a['no'], (string) $b['no']);
    });
    return $V;
}
function tl_ledgers($V)
{
    $C = tl_cfg();
    $L = array();
    $add = function ($n, $g, $party = false) use (&$L, $C) {
        if ($n !== '' && !isset($L[$n]) && $n !== $C['cash']) {
            $L[$n] = array($g, $party);
        }
    };
    foreach ($V as $v) {
        if ($v['grp'] === 'Sundry Debtors' || $v['grp'] === 'Sundry Creditors') {
            $add($v['party'], $v['grp'], true);
        }
    }
    $fix = array($C['sBox'] => 'Sales Accounts', $C['sInv'] => 'Sales Accounts', $C['sJw'] => 'Sales Accounts', $C['purch'] => 'Purchase Accounts', $C['round'] => 'Indirect Expenses', $C['oc'] => 'Duties & Taxes', $C['os'] => 'Duties & Taxes',
        $C['oi'] => 'Duties & Taxes', $C['ic'] => 'Duties & Taxes', $C['is'] => 'Duties & Taxes', $C['ii'] => 'Duties & Taxes', $C['bank'] => 'Bank Accounts');
    foreach ($V as $v) {
        foreach ($v['lines'] as $l) {
            if (isset($fix[$l[0]])) {
                $add($l[0], $fix[$l[0]]);
            } elseif (!isset($L[$l[0]])) {
                $add($l[0], 'Indirect Expenses');
            }
        }
    }
    return $L;
}
function tl_x($s)
{
    return str_replace(array('&', '<', '>', '"', "'"), array('&amp;', '&lt;', '&gt;', '&quot;', '&apos;'), (string) $s);
}
function tl_env($report, $company, $body)
{
    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<ENVELOPE>\n <HEADER>\n  <TALLYREQUEST>Import Data</TALLYREQUEST>\n </HEADER>\n <BODY>\n  <IMPORTDATA>\n   <REQUESTDESC>\n    <REPORTNAME>" . $report . '</REPORTNAME>'
        . ($company !== '' ? "\n    <STATICVARIABLES>\n     <SVCURRENTCOMPANY>" . tl_x($company) . "</SVCURRENTCOMPANY>\n    </STATICVARIABLES>" : '') . "\n   </REQUESTDESC>\n   <REQUESTDATA>\n" . $body . "   </REQUESTDATA>\n  </IMPORTDATA>\n </BODY>\n</ENVELOPE>\n";
}
function tl_masters_xml($V)
{
    $C = tl_cfg();
    $b = '';
    foreach (tl_ledgers($V) as $n => $x) {
        $b .= "    <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">\n     <LEDGER NAME=\"" . tl_x($n) . "\" ACTION=\"Create\">\n      <NAME.LIST>\n       <NAME>" . tl_x($n) . "</NAME>\n      </NAME.LIST>\n      <PARENT>" . tl_x($x[0]) . '</PARENT>'
            . ($x[1] ? "\n      <ISBILLWISEON>Yes</ISBILLWISEON>" : '') . "\n     </LEDGER>\n    </TALLYMESSAGE>\n";
    }
    return tl_env('All Masters', $C['company'], $b);
}
function tl_vouchers_xml($V)
{
    $C = tl_cfg();
    $b = '';
    foreach ($V as $v) {
        $ent = '';
        foreach ($v['lines'] as $l) {
            if (abs($l[1]) < 0.005) {
                continue;
            }
            // Tally: a debit is ISDEEMEDPOSITIVE Yes with a negative amount, a credit No with a positive amount
            $ent .= "      <ALLLEDGERENTRIES.LIST>\n       <LEDGERNAME>" . tl_x($l[0]) . "</LEDGERNAME>\n       <ISDEEMEDPOSITIVE>" . ($l[1] > 0 ? 'Yes' : 'No') . '</ISDEEMEDPOSITIVE>'
                . ($l[0] === $v['party'] ? "\n       <ISPARTYLEDGER>Yes</ISPARTYLEDGER>" : '') . "\n       <AMOUNT>" . number_format(-$l[1], 2, '.', '') . "</AMOUNT>\n      </ALLLEDGERENTRIES.LIST>\n";
        }
        $d = str_replace('-', '', $v['date']);
        $b .= "    <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">\n     <VOUCHER VCHTYPE=\"" . tl_x($v['type']) . "\" ACTION=\"Create\" OBJVIEW=\"Accounting Voucher View\">\n      <DATE>" . $d . "</DATE>\n      <EFFECTIVEDATE>" . $d . "</EFFECTIVEDATE>\n      <VOUCHERTYPENAME>" . tl_x($v['type'])
            . "</VOUCHERTYPENAME>\n      <VOUCHERNUMBER>" . tl_x($v['no']) . "</VOUCHERNUMBER>\n      <PARTYLEDGERNAME>" . tl_x($v['party']) . "</PARTYLEDGERNAME>\n      <PERSISTEDVIEW>Accounting Voucher View</PERSISTEDVIEW>\n      <ISINVOICE>No</ISINVOICE>\n      <NARRATION>"
            . tl_x($v['narr']) . "</NARRATION>\n" . $ent . "     </VOUCHER>\n    </TALLYMESSAGE>\n";
    }
    return tl_env('Vouchers', $C['company'], $b);
}
/** A register as rows for CSV: 'sales', 'cash' (receipts and payments) or 'purchase' */
function tl_register($V, $which)
{
    $R = array();
    if ($which === 'sales') {
        $R[] = array('Invoice No.', 'Date', 'Customer', 'GSTIN', 'Sales ledger', 'Against', 'Taxable value', 'CGST', 'SGST', 'IGST', 'Round off', 'Invoice total');
        foreach ($V as $v) {
            if ($v['reg']['kind'] === 'sales') {
                $g = $v['reg'];
                $R[] = array($v['no'], $v['date'], $v['party'], $v['gstin'], $g['stream'], $g['ref'], $g['tax'], $g['cgst'], $g['sgst'], $g['igst'], $g['round'], $g['total']);
            }
        }
    } elseif ($which === 'cash') {
        $R[] = array('Voucher No.', 'Date', 'Received or paid', 'Party', 'Mode', 'Bank or cash ledger', 'For', 'Reference', 'Amount', 'Narration');
        foreach ($V as $v) {
            if ($v['reg']['kind'] === 'in' || $v['reg']['kind'] === 'out') {
                $amt = 0;
                $bank = '';
                foreach ($v['lines'] as $l) {
                    if ($l[0] !== $v['party']) {
                        $bank = $l[0];
                        $amt = abs($l[1]);
                    }
                }
                $R[] = array($v['no'], $v['date'], $v['reg']['kind'] === 'in' ? 'Received' : 'Paid', $v['party'], $v['reg']['mode'], $bank, $v['reg']['ref'], $v['reg']['utr'], $amt, $v['narr']);
            }
        }
    } else {
        $R[] = array('Bill or debit note No.', 'Date', 'Supplier', 'GSTIN', 'State', 'Against', 'Due date', 'Taxable value', 'CGST', 'SGST', 'IGST', 'Total (with GST)');
        foreach ($V as $v) {
            if ($v['reg']['kind'] === 'purchase' || $v['reg']['kind'] === 'dnote') { // a debit note is a line with a minus total
                $R[] = array($v['no'], $v['date'], $v['party'], $v['gstin'], $v['reg']['state'], $v['reg']['ref'], $v['reg']['due'], $v['reg']['tax'], $v['reg']['cgst'] ?: '', $v['reg']['sgst'] ?: '', $v['reg']['igst'] ?: '', $v['reg']['total']);
            }
        }
    }
    return $R;
}
