<?php
/** Boxkart · Orders · Assisted submission: start or end an assisted session on a client's account. Only the super admin and admins. */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('assist.php');
}
$do = post('do');
if ($do === 'end') {
    $a = assist_on();
    $cl = $a ? (int) $a['client_id'] : 0;
    if ($a) {
        assist_note('Ended assisted session');
        log_activity('Ended assisted session', $a['firm']);
    }
    unset($_SESSION['assist'], $_SESSION['cid'], $_SESSION['cmid'], $_SESSION['cseen'], $_SESSION['cart']);
    redirect('assist.php' . ($cl ? '?client=' . $cl : ''));
}
if (!order_can('office')) {
    flash('err', 'Assisted submission is for the super admin and admins.');
    redirect('dashboard.php');
}
if ($do === 'start') {
    $go = array('dash' => array('portal.php', 'Client dashboard'), 'box' => array('portal_units.php', 'Box order'), 'room' => array('portal_units.php?pg=rooms', 'Room Planner design'), 'cutlist' => array('portal_units.php?pg=cutlist', 'Cutlist'),
        'drawing' => array('portal_units.php?pg=drawing', 'Drawing upload'), 'm2d' => array('portal_units.php?pg=m2d', 'M2D measurements'), 'myquotes' => array('portal_units.php?pg=quotes', 'Edit a submission'), 'track' => array('portal_units.php?pg=track', 'Track approval'));
    $k = isset($go[post('k')]) ? post('k') : 'dash';
    $acc = row("SELECT a.id, a.status, c.id AS client_id, c.company FROM client_accounts a JOIN jw_clients c ON c.id = a.client_id WHERE c.id = ?", array((int) post('client')));
    if (!$acc) {
        flash('err', 'Choose the client first. A client needs a login (Clients → Client logins) before Boxkart can work on their account.');
        redirect('assist.php');
    }
    if ($acc['status'] !== 'Active') {
        flash('err', 'That account is switched off.');
        redirect('assist.php?client=' . (int) $acc['client_id']);
    }
    unset($_SESSION['cmid'], $_SESSION['cart']);
    $_SESSION['cid'] = (int) $acc['id'];
    $_SESSION['cseen'] = time();
    $_SESSION['assist'] = array('client_id' => (int) $acc['client_id'], 'account_id' => (int) $acc['id'], 'by' => (int) $USER['id'], 'name' => $USER['name'], 'at' => time(), 'firm' => $acc['company']);
    insert('assist_log', array('user_id' => $USER['id'], 'user_name' => $USER['name'], 'client_id' => $acc['client_id'], 'what' => 'Started assisted session: ' . $go[$k][1], 'ref' => ''));
    log_activity('Started assisted session', $acc['company'], $go[$k][1]);
    redirect($go[$k][0]);
}
redirect('assist.php');
