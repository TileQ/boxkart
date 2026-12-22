<?php
/** Boxkart · Job Work · Quotation · download the design file of a quotation (only for signed-in users) */
require __DIR__ . '/includes/init.php';

$q = row('SELECT design_file, design_file_name FROM jw_quotations WHERE id = ?', array((int) get('id')));
$path = $q && $q['design_file'] ? __DIR__ . '/uploads/designs/' . basename($q['design_file']) : '';
if (!$path || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}
$name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $q['design_file_name'] ? $q['design_file_name'] : $q['design_file']);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
