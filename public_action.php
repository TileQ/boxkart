<?php
/** Boxkart · public website · the three forms a visitor can send: a login request, a Fixio service request, a partner registration */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('home.php');
}
$do = post('do');
$pages = array('join' => 'join.php', 'service' => 'service.php', 'enquiry' => 'enquiry.php');
if (!isset($pages[$do])) {
    redirect('home.php');
}
$back = $pages[$do];
$phone = preg_replace('/[^0-9+]/', '', post('phone'));
if (!public_form_ok($do)) {
    flash('err', 'That was sent too many times. Please wait ten minutes, or call us.');
    redirect($back);
}
if (strlen($phone) < 8 || strlen($phone) > 15) {
    flash('err', 'Enter a mobile number we can call.');
    redirect($back);
}
if ($do === 'enquiry') {
    // Talk to us: the same checks as the HTML: name, a 10-digit mobile, city; at most 3 enquiries from one mobile in a day
    $ph = preg_replace('/\D/', '', post('phone'));
    $ph = strlen($ph) > 10 ? substr($ph, -10) : $ph;
    if (post('name') === '' || !preg_match('/^[6-9]\d{9}$/', $ph) || post('city') === '') {
        flash('err', 'Enter your name, a 10-digit mobile number and your city.');
        redirect($back);
    }
    if (post('email') !== '' && !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
        flash('err', 'Enter a valid email address, or leave it empty.');
        redirect($back);
    }
    if (val('SELECT COUNT(*) FROM enquiries WHERE phone = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)', array($ph)) >= 3) {
        flash('ok', 'We already have 3 enquiries from this mobile today. The team will call you back.');
        redirect('home.php');
    }
    $no = 'BK-ENQ-' . str_pad((string) ((int) val('SELECT COALESCE(MAX(id), 0) FROM enquiries') + 1), 4, '0', STR_PAD_LEFT);
    insert('enquiries', array('enq_no' => $no, 'name' => mb_substr(post('name'), 0, 100), 'phone' => $ph, 'email' => mb_substr(post('email'), 0, 120), 'city' => mb_substr(post('city'), 0, 80),
        'topic' => in_array(post('topic'), enquiry_topics(), true) ? post('topic') : enquiry_topics()[0], 'message' => mb_substr(isset($_POST['msg']) ? trim((string) $_POST['msg']) : '', 0, 600)));
    flash('ok', 'Thank you. Your enquiry number is ' . $no . '. The Boxkart team will call you back.');
    redirect('home.php');
}
if ($do === 'join') {
    if (post('firm') === '' || post('contact') === '') {
        flash('err', 'Enter the firm and your name.');
        redirect($back);
    }
    if (val("SELECT COUNT(*) FROM login_requests WHERE phone = ? AND status = 'Received'", array($phone))) {
        flash('ok', 'We already have your request and will call you soon.');
        redirect('home.php');
    }
    insert('login_requests', array('firm' => mb_substr(post('firm'), 0, 150), 'contact' => mb_substr(post('contact'), 0, 100), 'phone' => $phone, 'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ? mb_substr(post('email'), 0, 120) : '',
        'gstin' => mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', post('gstin')), 0, 20)), 'city' => mb_substr(post('city'), 0, 80), 'trade' => in_array(post('trade'), array('Designer', 'Dealer', 'Contractor', 'Architect', 'Homeowner'), true) ? post('trade') : '',
        'note' => mb_substr(post('note'), 0, 300), 'source' => 'site'));
    flash('ok', 'Thank you. We have your request and will send your Client ID after checking the details.');
}
redirect('home.php');
