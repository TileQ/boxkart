<?php
/** Boxkart · Job Work · Clients · save a client (create or edit) */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('clients.php');
}
$id = (int) post('id');
$back = $id ? 'client_form.php?id=' . $id : 'client_form.php';
$name = post('name');
$company = post('company');
$gstin = mb_strtoupper(preg_replace('/\s+/', '', post('gstin')));
if ($name === '' || $company === '') {
    flash('err', 'A client needs a contact name and a company.');
    redirect($back);
}
if ($gstin !== '' && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][A-Z0-9]Z[A-Z0-9]$/', $gstin)) {
    flash('err', 'That GSTIN is not in the right format (15 characters, for example 33ABCDE1234F1Z5). Leave it empty if the client has none.');
    redirect($back);
}
$terms = post('terms');
$data = array(
    'name'         => mb_substr($name, 0, 100),
    'phone'        => mb_substr(preg_replace('/\s+/', '', post('phone')), 0, 20),
    'company'      => mb_substr($company, 0, 150),
    'gstin'        => $gstin,
    'address'      => mb_substr(post('address'), 0, 250),
    'credit_limit' => max(0, num(post('credit_limit'))),
    'terms'        => in_array($terms, lookup('payment_terms'), true) ? $terms : 'Advance',
);
$dup = row('SELECT client_no FROM jw_clients WHERE company = ? AND id <> ?', array($data['company'], $id));
if ($dup) {
    flash('err', 'A client named "' . $data['company'] . '" already exists (' . $dup['client_no'] . ').');
    redirect($back);
}
if ($id) {
    $old = row('SELECT client_no FROM jw_clients WHERE id = ?', array($id));
    if (!$old) {
        redirect('clients.php');
    }
    update('jw_clients', $data, 'id = ?', array($id));
    log_activity('Client edited', $old['client_no']);
    flash('ok', $old['client_no'] . ' updated.');
} else {
    $data['client_no'] = next_no('client');
    $data['created_by'] = $USER['id'];
    $id = insert('jw_clients', $data);
    log_activity('Client created', $data['client_no'], $data['company']);
    flash('ok', 'Client ' . $data['client_no'] . ' saved.');
}
redirect('client_view.php?id=' . $id);
