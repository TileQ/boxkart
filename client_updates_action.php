<?php
/** Boxkart · Client daily updates · post to the portals, open WhatsApp with the text, settings */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !cu_ready()) {
    redirect('client_updates.php');
}
$do = post('do');
if ($do === 'cfg') {
    if (!preg_match('/^\d{2}:\d{2}$/', post('time'))) {
        flash('err', 'Enter the time.');
        redirect('client_updates.php');
    }
    save_setting('cu_auto', post('auto') === '1' ? '1' : '0');
    save_setting('cu_time', post('time'));
    save_setting('cu_all', post('all') === '1' ? '1' : '0');
    log_activity('Client daily update settings changed', 'Client daily updates', post('auto') === '1' ? 'post by themselves after ' . post('time') : 'post by hand');
    flash('ok', post('auto') === '1' ? 'Saved. Updates post by themselves after ' . post('time') . ', when someone from the office opens Boxkart.' : 'Saved. Updates are posted by hand.');
    redirect('client_updates.php');
}
$day = date_or_null(post('d')) && post('d') <= today() ? post('d') : today();
$back = 'client_updates.php?d=' . $day . '&all=' . (post('all') === '1' ? 1 : 0);
$txt = isset($_POST['txt']) && is_array($_POST['txt']) ? $_POST['txt'] : array();
$one = (int) post('one');
$wa = (int) post('wa');
$ids = $one ? array($one) : ($wa ? array($wa) : (isset($_POST['pick']) && is_array($_POST['pick']) ? array_map('intval', $_POST['pick']) : array()));
if (!$ids) {
    flash('err', 'Tick at least one client.');
    redirect($back);
}
$n = 0;
$names = array();
$last = null;
foreach (array_unique($ids) as $id) {
    $c = row("SELECT c.* FROM jw_clients c WHERE c.id = ? AND EXISTS (SELECT 1 FROM client_accounts a WHERE a.client_id = c.id AND a.status <> 'Disabled')", array($id));
    $t = isset($txt[$id]) ? trim(str_replace("\r\n", "\n", (string) $txt[$id])) : '';
    if (!$c) {
        continue;
    }
    if (mb_strlen($t) < 10) {
        if ($one || $wa) {
            flash('err', 'The update is empty. Write a few lines.');
            redirect($back);
        }
        continue;
    }
    cu_post($id, $day, $t, $USER['name']);
    $n++;
    $names[] = $c['company'] !== '' ? $c['company'] : $c['name'];
    $last = array($c, $t);
}
if (!$n) {
    flash('err', 'Nothing was posted.');
    redirect($back);
}
log_activity($n === 1 ? 'Posted a daily update' : 'Posted daily updates', $n === 1 ? $names[0] : $n . ' clients', d($day) . ' · portal');
if ($wa && $last) {
    q('UPDATE client_updates SET wa_at = NOW() WHERE client_id = ? AND upd_date = ?', array($wa, $day));
    header('Location: ' . wa_href($last[0]['phone'], $last[1]));
    exit;
}
flash('ok', $n === 1 ? 'Posted to the portal of ' . $names[0] . '. They see it under Daily updates.' : 'Posted to ' . $n . ' portals.');
redirect($back);
