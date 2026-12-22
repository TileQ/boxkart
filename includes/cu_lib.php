<?php
/**
 * Boxkart · client daily updates (the HTML's v247 "Client daily updates"): a note for each client on their open orders,
 * the step each is at, what Boxkart did that day and what comes next. Posted to the client's portal; WhatsApp opens
 * with the text written. Nothing is composed from Boxkart's internal notes or from costs.
 */
function cu_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT 1 FROM client_updates LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}
/** The step of an order in the client's words */
function cu_stage($o)
{
    $qf = qf_states();
    if ($o['stage'] === 'confirm') {
        return isset($qf[$o['qf_state']]) ? $qf[$o['qf_state']][0] : 'With Boxkart for review';
    }
    $m = array('pay' => 'Payment', 'design' => 'Design check', 'prod' => 'In production', 'signoff' => 'Final check', 'dispatch' => 'Ready to dispatch', 'transit' => 'On the way', 'done' => 'Delivered');
    return isset($m[$o['stage']]) ? $m[$o['stage']] : $o['stage'];
}
/** What comes next, in the client's words (the HTML's cdNext247) */
function cu_next($o)
{
    switch ($o['stage']) {
        case 'confirm':
            $m = array('review' => 'Boxkart is reviewing your order.', 'revise' => 'Boxkart is revising the estimation you asked to change.', 'estimate' => 'Waiting for you: accept the estimation or ask for changes.',
                'accepted' => 'Boxkart is preparing your quotation.', 'quoted' => 'Waiting for you: approve the quotation.', 'approved' => 'Boxkart is confirming your order.');
            return isset($m[$o['qf_state']]) ? $m[$o['qf_state']] : 'Boxkart is reviewing your order.';
        case 'pay':
            $pend = (float) $o['checking'];
            return $pend > 0 && $pend >= $o['due'] ? 'Boxkart is checking your payment of ' . money($pend) . ' with the bank.' : ($o['due'] > 0.5 ? 'Waiting for your advance of ' . money($o['due']) . '.' : 'Waiting for the payment.');
        case 'design':
            return 'Payment confirmed: your order goes to the factory next.';
        case 'prod':
            $by = $o['plan_end'] ? $o['plan_end'] : $o['need_by'];
            return 'In production' . ($by ? '; dispatch planned by ' . d($by) : '') . '.';
        case 'signoff':
            return 'Made. The final check comes before packing and dispatch.';
        case 'dispatch':
            return $o['due'] > 0.5 ? 'Packed and ready. The balance of ' . money($o['due']) . ' is due before dispatch.' : 'Packed and ready to dispatch.';
        case 'transit':
            return 'On the road to your site.';
        case 'done':
            return 'Delivered. Thank you.';
    }
    return '';
}
/** One client's update for a day: array(client, orders, fx, news) */
function cu_for($client, $date)
{
    $out = array('c' => $client, 'orders' => array(), 'fx' => array(), 'news' => 0);
    $logs = array();
    foreach (rows("SELECT l.order_id, l.note, l.by_name FROM order_logs l JOIN orders o ON o.id = l.order_id WHERE o.client_id = ? AND l.logged_at >= ? AND l.logged_at < DATE_ADD(?, INTERVAL 1 DAY) ORDER BY l.id", array($client['id'], $date, $date)) as $l) {
        // what Boxkart did: not the client's own steps, not Boxkart's working notes
        if (preg_match('/\(client\)\s*$/', $l['by_name']) || stripos($l['by_name'], "on the client's behalf") !== false || order_log_internal($l['note'])) {
            continue;
        }
        $logs[$l['order_id']][] = trim($l['note']);
    }
    foreach (orders_list('AND o.client_id = ?', array($client['id'])) as $o) {
        if ($o['stage'] === 'cancelled') {
            continue;
        }
        $today = isset($logs[$o['id']]) ? array_values(array_unique($logs[$o['id']])) : array();
        if ($o['stage'] === 'done' && !$today) {
            continue;
        }
        $out['orders'][] = array('no' => $o['order_no'], 'name' => $o['title'], 'stage' => cu_stage($o), 'next' => cu_next($o), 'today' => $today);
        $out['news'] += $today ? 1 : 0;
    }
    $FX = function_exists('fx_flow') ? fx_flow() : array();
    foreach (rows("SELECT * FROM fx_orders WHERE client_id = ? AND (status NOT IN ('completed', 'cancelled') OR DATE(completed_at) = ?) ORDER BY id", array($client['id'], $date)) as $j) {
        $today = array();
        foreach (rows('SELECT note FROM fx_logs WHERE order_id = ? AND internal = 0 AND logged_at >= ? AND logged_at < DATE_ADD(?, INTERVAL 1 DAY) ORDER BY id', array($j['id'], $date, $date)) as $l) {
            $today[] = trim($l['note']);
        }
        $out['fx'][] = array('no' => $j['wo_no'], 'st' => isset($FX[$j['status']]) ? $FX[$j['status']][0] : $j['status'], 'when' => $j['visit_date'] ? d($j['visit_date']) . ($j['slot'] !== '' ? ' ' . $j['slot'] : '') : 'day to be fixed', 'today' => array_values(array_unique($today)));
        $out['news'] += $today ? 1 : 0;
    }
    return $out;
}
/** The text of an update (the HTML's cdText247) */
function cu_text($U, $date)
{
    $L = array('Boxkart daily update · ' . date('D, j M Y', strtotime($date)), 'Hello ' . ($U['c']['name'] !== '' ? $U['c']['name'] : $U['c']['company']) . ',', '');
    foreach ($U['orders'] as $o) {
        $L[] = '• ' . $o['no'] . ($o['name'] !== '' ? ' (' . $o['name'] . ')' : '') . ': ' . $o['stage'];
        foreach ($o['today'] as $t) {
            $L[] = '  Today: ' . $t;
        }
        if ($o['next'] !== '') {
            $L[] = '  Next: ' . $o['next'];
        }
        $L[] = '';
    }
    foreach ($U['fx'] as $j) {
        $L[] = '• Fixio ' . $j['no'] . ': ' . $j['st'] . ' · ' . $j['when'];
        foreach ($j['today'] as $t) {
            $L[] = '  Today: ' . $t;
        }
        $L[] = '';
    }
    if (!$U['orders'] && !$U['fx']) {
        $L[] = 'Nothing open with Boxkart today.';
        $L[] = '';
    }
    $ph = trim((string) setting('company_phone'));
    $L[] = 'Questions? Reply here' . ($ph !== '' ? ' or call ' . $ph : '') . '.';
    $L[] = setting('company_name', 'Boxkart');
    return implode("\n", $L);
}
/** The clients with an update for a day: those with news, or with anything open when $all */
function cu_list($date, $all)
{
    $out = array();
    foreach (rows("SELECT c.* FROM jw_clients c WHERE EXISTS (SELECT 1 FROM client_accounts a WHERE a.client_id = c.id AND a.status <> 'Disabled') ORDER BY c.company, c.name") as $c) {
        $U = cu_for($c, $date);
        if ($U['news'] || ($all && ($U['orders'] || $U['fx']))) {
            $out[] = $U;
        }
    }
    return $out;
}
function cu_post($client_id, $date, $text, $by)
{
    q('INSERT INTO client_updates (client_id, upd_date, body, by_name, posted_at) VALUES (?, ?, ?, ?, NOW())
       ON DUPLICATE KEY UPDATE body = VALUES(body), by_name = VALUES(by_name), posted_at = NOW(), posts = posts + 1, seen_at = NULL', array((int) $client_id, $date, mb_substr($text, 0, 6000), mb_substr($by, 0, 80)));
}
function cu_cfg()
{
    return array('auto' => setting('cu_auto', '0') === '1', 'time' => preg_match('/^\d{2}:\d{2}$/', (string) setting('cu_time', '19:00')) ? setting('cu_time', '19:00') : '19:00', 'all' => setting('cu_all', '0') === '1');
}
/**
 * Post the day's updates by themselves after the time set. PHP has no clock of its own: this runs on the first page an
 * office login opens after that time, once a day. Only clients with news; a client already posted by hand is left alone.
 */
function cu_auto_run()
{
    if (!cu_ready()) {
        return 0;
    }
    $cfg = cu_cfg();
    $today = today();
    if (!$cfg['auto'] || date('H:i') < $cfg['time'] || setting('cu_auto_done', '') === $today) {
        return 0;
    }
    save_setting('cu_auto_done', $today);
    $n = 0;
    foreach (cu_list($today, false) as $U) {
        if (!val('SELECT id FROM client_updates WHERE client_id = ? AND upd_date = ?', array($U['c']['id'], $today))) {
            cu_post($U['c']['id'], $today, cu_text($U, $today), 'Boxkart');
            $n++;
        }
    }
    if ($n) {
        log_activity('Daily updates posted by themselves', $n . ' client' . ($n === 1 ? '' : 's'), $today);
    }
    return $n;
}
function cu_unseen($client_id)
{
    return cu_ready() ? (int) val('SELECT COUNT(*) FROM client_updates WHERE client_id = ? AND seen_at IS NULL', array((int) $client_id)) : 0;
}
