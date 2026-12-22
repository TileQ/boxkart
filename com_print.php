<?php
/** Boxkart · Quotes and invoices · the printed quotation or tax invoice (print it, or save it as a PDF from the print window) */
require __DIR__ . '/includes/init.php';

$d = com_doc((int) get('id'));
if (!$d) {
    flash('err', 'That document was not found.');
    redirect('com_quotations.php');
}
$page = array('title' => ($d['kind'] === 'q' ? 'Quotation ' : 'Invoice ') . ($d['doc_no'] ? $d['doc_no'] : 'draft'), 'crumb' => 'Quotes and invoices', 'active' => $d['kind'] === 'q' ? 'cqm' : 'cim');
include __DIR__ . '/includes/header.php';
echo doc_bar('com_view.php?id=' . (int) $d['id'], '← ' . ($d['doc_no'] ? $d['doc_no'] : 'Draft'));
echo com_doc_html($d);
include __DIR__ . '/includes/footer.php';
