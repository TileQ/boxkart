<?php
/** Boxkart · Orders · Messages: chats and support tickets from clients (Box Units portal). Read a thread, reply, and close or reopen a ticket. */
require __DIR__ . '/includes/init.php';

if (!order_can('office')) {
    flash('err', 'Messages are answered by the office.');
    redirect('dashboard.php');
}
if (is_post()) {
    $t = row('SELECT * FROM portal_threads WHERE id = ?', array((int) post('id')));
    if (!$t) {
        redirect('messages.php');
    }
    $body = mb_substr(trim(post('body')), 0, 2000);
    if (post('do') === 'reply' && $body !== '') {
        $mid = insert('portal_messages', array('thread_id' => $t['id'], 'uid' => 'tmp' . uniqid(), 'from_who' => 'b360', 'body' => $body, 'by_name' => $USER['name'], 'created_at' => date('Y-m-d H:i:s')));
        q('UPDATE portal_messages SET uid = ? WHERE id = ?', array('S' . $mid, $mid));
        q('UPDATE portal_threads SET last_at = NOW(), office_read_at = NOW()' . ($t['kind'] === 'ticket' && $t['status'] === 'open' ? ", status = 'progress'" : '') . ' WHERE id = ?', array($t['id']));
        log_activity('Replied to ' . ($t['kind'] === 'ticket' ? 'ticket ' . $t['ticket_no'] : 'chat') . ' · ' . $t['title'], 'Messages');
        flash('ok', 'Sent. The client sees it on the ' . ($t['kind'] === 'ticket' ? 'Support' : 'Chat') . ' page.');
    } elseif (post('do') === 'status' && $t['kind'] === 'ticket' && in_array(post('status'), array('open', 'progress', 'waiting', 'resolved'), true)) {
        q('UPDATE portal_threads SET status = ?, last_at = NOW() WHERE id = ?', array(post('status'), $t['id']));
        flash('ok', 'Ticket ' . $t['ticket_no'] . ' is now ' . post('status') . '.');
    } elseif (post('do') === 'reply') {
        flash('err', 'Write the reply first.');
    }
    redirect('messages.php?id=' . $t['id']);
}

$kind = get('kind') === 'ticket' ? 'ticket' : (get('kind') === 'chat' ? 'chat' : '');
$sel = row('SELECT t.*, c.company, c.name AS cname, c.phone FROM portal_threads t JOIN jw_clients c ON c.id = t.client_id WHERE t.id = ?', array((int) get('id')));
if ($sel) {
    q('UPDATE portal_threads SET office_read_at = NOW() WHERE id = ?', array($sel['id']));
}
$list = rows("SELECT t.*, c.company, (SELECT COUNT(*) FROM portal_messages m WHERE m.thread_id = t.id AND m.from_who = 'me' AND (t.office_read_at IS NULL OR m.created_at > t.office_read_at)) AS unread,
    (SELECT body FROM portal_messages m WHERE m.thread_id = t.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_body
    FROM portal_threads t JOIN jw_clients c ON c.id = t.client_id " . ($kind ? 'WHERE t.kind = ' . db()->quote($kind) : '') . ' ORDER BY t.last_at DESC LIMIT 200');
$unread = 0;
foreach ($list as $r) {
    $unread += $r['unread'] > 0 ? 1 : 0;
}
$stat = array('open' => array('Open', 'red'), 'progress' => array('In progress', 'amber'), 'waiting' => array('Waiting for the client', 'blue'), 'resolved' => array('Resolved', 'green'));

$page = array('title' => 'Messages', 'crumb' => 'Orders', 'active' => 'msgs');
include __DIR__ . '/includes/header.php';
echo panel_head('Messages from clients', 'Chats and support tickets from the client portal. A reply shows on the client\'s Chat or Support page within a minute.');
echo stats(array(array('Threads', count($list)), array('With unread messages', $unread, $unread ? 'warn' : ''), array('Open tickets', count(array_filter($list, function ($r) { return $r['kind'] === 'ticket' && $r['status'] !== 'resolved'; })))));
echo tabs('messages.php', array('' => 'All', 'chat' => 'Chats', 'ticket' => 'Support tickets'), $kind, '', 'kind');

if ($sel) {
    echo sec(($sel['kind'] === 'ticket' ? 'TICKET ' . $sel['ticket_no'] : 'CHAT') . ' · ' . mb_strtoupper($sel['company']));
    echo '<div class="callout" style="border-style:solid"><b>' . e($sel['title']) . '</b> · ' . e($sel['company']) . ' · ' . e($sel['cname']) . ' ' . e($sel['phone']);
    if ($sel['kind'] === 'ticket') {
        echo ' · ' . pill($stat[$sel['status']][0], $stat[$sel['status']][1]) . ($sel['prio'] === 'urgent' ? ' ' . pill('Urgent', 'red') : '') . ($sel['cat'] !== '' ? ' · ' . e(ucfirst($sel['cat'])) : '');
    }
    if ($sel['ref_type'] === 'order' && ($oid = val('SELECT id FROM orders WHERE order_no = ? AND client_id = ?', array($sel['ref_id'], $sel['client_id'])))) {
        echo ' · <a href="order_view.php?id=' . (int) $oid . '">Open order ' . e($sel['ref_id']) . '</a>';
    }
    echo '<div style="margin-top:12px;display:flex;flex-direction:column;gap:8px;max-height:460px;overflow:auto">';
    foreach (rows('SELECT * FROM portal_messages WHERE thread_id = ? ORDER BY created_at, id', array($sel['id'])) as $m) {
        $me = $m['from_who'] !== 'me';
        $att = '';
        foreach (rows('SELECT id, name, size_kb FROM portal_message_files WHERE message_id = ? ORDER BY id', array($m['id'])) as $f) {
            $att .= '<a class="mini" style="display:inline-block;margin:6px 6px 0 0" href="order_file.php?m=' . (int) $f['id'] . '">' . e($f['name']) . ' · ' . (int) $f['size_kb'] . ' KB</a>';
        }
        echo '<div style="align-self:' . ($me ? 'flex-end' : 'flex-start') . ';max-width:72%;background:' . ($me ? '#e6f3e1' : '#fff') . ';border:1px solid #d8ddd2;border-radius:10px;padding:8px 12px"><div style="white-space:pre-wrap">' . e($m['body']) . '</div>' . $att . '<div class="sub" style="margin-top:4px">' . e($m['by_name']) . ' · ' . e(date('d-m-Y H:i', strtotime($m['created_at']))) . '</div></div>';
    }
    echo '</div>';
    echo '<form method="post" action="messages.php" style="margin-top:12px">' . csrf_field() . '<input type="hidden" name="do" value="reply"><input type="hidden" name="id" value="' . (int) $sel['id'] . '">'
        . '<label class="fld" style="display:block"><span>Reply to the client</span><textarea name="body" rows="3" maxlength="2000" required style="width:100%"></textarea></label><button class="btn" type="submit" style="margin-top:8px">Send the reply</button></form>';
    if ($sel['kind'] === 'ticket') {
        echo '<form method="post" action="messages.php" class="tools" style="margin-top:10px">' . csrf_field() . '<input type="hidden" name="do" value="status"><input type="hidden" name="id" value="' . (int) $sel['id'] . '">';
        foreach ($stat as $k => $v) {
            if ($k !== $sel['status']) {
                echo '<button class="mini" type="submit" name="status" value="' . $k . '">Mark ' . e(mb_strtolower($v[0])) . '</button>';
            }
        }
        echo '</form>';
    }
    echo '</div>';
}

$out = array();
$hrefs = array();
foreach ($list as $r) {
    $out[] = array(d($r['last_at']), $r['kind'] === 'ticket' ? pill('Ticket', 'blue') . ' <span class="mono">' . e($r['ticket_no']) . '</span>' : pill('Chat', 'grey'), '<b>' . e($r['company']) . '</b>',
        e($r['title']) . '<span class="sub">' . e(mb_strimwidth((string) $r['last_body'], 0, 90, '…')) . '</span>', $r['kind'] === 'ticket' ? pill($stat[$r['status']][0], $stat[$r['status']][1]) : '', $r['unread'] > 0 ? pill($r['unread'] . ' new', 'red') : '');
    $hrefs[] = 'messages.php?id=' . (int) $r['id'] . ($kind ? '&kind=' . $kind : '');
}
echo sec('ALL THREADS');
echo tbl(array(array('t' => 'Last message'), array('t' => 'Type'), array('t' => 'Client'), array('t' => 'Subject', 'w' => 1), array('t' => 'Status'), array('t' => '')), $out, $hrefs, 'No messages from clients yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
