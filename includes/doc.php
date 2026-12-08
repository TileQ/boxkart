<?php
/**
 * B360 · printed documents (quotation, invoice, delivery challan, GRN, receipt)
 * The company block comes from Settings → Company details.
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
/** Top of a document: company on the left, document name and number on the right. */
function doc_head($doc_name, $lines)
{
    $h = '<div class="dh"><div><h1>' . e(setting('company_name', APP_NAME)) . '</h1><div class="co">' . nl2br(e(setting('company_address')))
        . (setting('company_phone') ? '<br>Phone ' . e(setting('company_phone')) : '')
        . (setting('company_email') ? ' · ' . e(setting('company_email')) : '')
        . (setting('company_gstin') ? '<br>GSTIN ' . e(setting('company_gstin')) : '') . '</div></div>'
        . '<div><div class="dt">' . e($doc_name) . '</div><div class="kv" style="grid-template-columns:auto auto;margin-top:8px;justify-content:end;text-align:right">';
    foreach ($lines as $l) {
        $h .= '<i>' . e($l[0]) . '</i><span><b>' . e($l[1]) . '</b></span>';
    }
    return $h . '</div></div></div>';
}

/** The client block of a document. */
function doc_party($title, $c, $extra = array())
{
    $h = '<div class="grid2" style="margin-bottom:14px"><div><div class="sec" style="margin-top:0">' . e($title) . '</div><b>' . e($c['company']) . '</b><br>'
        . '<span class="muted" style="font-size:12.5px">' . e($c['name']) . ($c['phone'] ? ' · ' . e($c['phone']) : '')
        . ($c['address'] ? '<br>' . nl2br(e($c['address'])) : '') . ($c['gstin'] ? '<br>GSTIN ' . e($c['gstin']) : '') . '</span></div><div>';
    if ($extra) {
        $h .= '<div class="sec" style="margin-top:0">DETAILS</div>' . kv($extra);
    }
    return $h . '</div></div>';
}

/** Sub total, GST and total. */
function doc_totals($sub, $pct)
{
    $g = round($sub * $pct / 100);
    return '<div class="tot"><div><span>Sub total</span><span>' . money($sub) . '</span></div><div><span>GST ' . e(qty($pct)) . '%</span><span>' . money($g) . '</span></div>'
        . '<div class="g"><span>Total</span><span>' . money($sub + $g) . '</span></div></div>';
}

function doc_sign($left = 'Received by')
{
    return '<div class="sign"><span>' . e($left) . '</span><span>For ' . e(setting('company_legal', setting('company_name', APP_NAME))) . '<br><br><br>Authorised signatory</span></div>';
}

/** The Print and Back buttons above a document. */
function doc_bar($back_url, $back_label = '← Back')
{
    return '<div class="tools noprint" style="max-width:860px;margin:0 auto 12px;justify-content:space-between"><a class="btn ghost" href="' . e($back_url) . '">' . e($back_label)
        . '</a><button class="btn" type="button" onclick="window.print()">Print or save as PDF</button></div>';
}
