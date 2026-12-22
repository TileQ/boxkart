<?php
/** Boxkart · Orders · Quotation workflow: every order that is between "submitted" and "confirmed", by step, with who has to act. */
require __DIR__ . '/includes/init.php';

$S = qf_states();
$who = array('review' => 'Boxkart', 'estimate' => 'Client', 'revise' => 'Boxkart', 'accepted' => 'Boxkart', 'quoted' => 'Client');
$all = rows("SELECT o.id, o.order_no, o.title, o.channel, o.qf_state, o.total, o.order_date, o.est_no, o.est_at, o.est_valid, o.qt_no, o.qt_at, o.qt_valid, o.accepted_at, c.company,
    (SELECT COUNT(*) FROM order_lines l WHERE l.order_id = o.id AND l.price_src = 'studio' AND l.price_checked = 0) AS unchecked,
    (SELECT MAX(created_at) FROM order_revisions r WHERE r.order_id = o.id) AS rev_at
    FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.stage = 'confirm' AND o.qf_state <> '' ORDER BY o.id");
$by = array('review' => array(), 'revise' => array(), 'accepted' => array(), 'estimate' => array(), 'quoted' => array());
foreach ($all as $r) {
    if (isset($by[$r['qf_state']])) {
        $by[$r['qf_state']][] = $r;
    }
}
$ours = count($by['review']) + count($by['revise']) + count($by['accepted']);
$ch = array('box' => 'Box Units', 'drawing' => 'Drawing', 'm2d' => 'M2D', 'cutlist' => 'Cutlist', 'room' => 'Room');

$page = array('title' => 'Quotation workflow', 'crumb' => 'Orders', 'active' => 'qflow');
include __DIR__ . '/includes/header.php';
echo panel_head('Quotation workflow', 'Orders and requests between submission and confirmation. Boxkart reviews and sends the estimation; the client accepts or asks for a revision; Boxkart sends the quotation; the client approves it.');
echo stats(array(array('Waiting for Boxkart', $ours, $ours ? 'warn' : ''), array('Waiting for the client', count($by['estimate']) + count($by['quoted'])), array('Confirmed this month', (int) val("SELECT COUNT(*) FROM orders WHERE qf_state = 'approved' AND client_ok_at >= DATE_FORMAT(NOW(), '%Y-%m-01')"))));
foreach ($by as $k => $list) {
    echo sec(mb_strtoupper($S[$k][0]) . ' · ' . count($list) . ' · NEXT: ' . mb_strtoupper($who[$k]));
    $out = array();
    $hrefs = array();
    foreach ($list as $r) {
        $since = $k === 'estimate' ? $r['est_at'] : ($k === 'quoted' ? $r['qt_at'] : ($k === 'accepted' ? $r['accepted_at'] : ($k === 'revise' ? $r['rev_at'] : $r['order_date'])));
        $days = $since ? max(0, (int) floor((time() - strtotime($since)) / 86400)) : 0;
        $valid = $k === 'estimate' ? $r['est_valid'] : ($k === 'quoted' ? $r['qt_valid'] : null);
        $out[] = array('<span class="mono">' . e($r['order_no']) . '</span>', '<b>' . e($r['company']) . '</b><span class="sub">' . e($r['title']) . '</span>', e(isset($ch[$r['channel']]) ? $ch[$r['channel']] : $r['channel']),
            $r['total'] > 0 ? money($r['total']) : '<span class="sub">not priced</span>', e($k === 'estimate' ? $r['est_no'] : ($k === 'quoted' ? $r['qt_no'] : '')),
            $days . ' day' . ($days === 1 ? '' : 's') . ($valid ? '<span class="sub">valid until ' . d($valid) . (strtotime($valid) < strtotime(today()) ? ' · ' . pill('expired', 'red') : '') . '</span>' : ''),
            $k === 'review' || $k === 'revise' ? ($r['total'] <= 0 ? pill('Price it', 'red') : ($r['unchecked'] ? pill('Check the prices', 'amber') : pill('Send the estimation', 'green'))) : ($k === 'accepted' ? pill('Send the quotation', 'green') : pill($S[$k][2], 'grey')));
        $hrefs[] = 'order_view.php?id=' . (int) $r['id'];
    }
    echo tbl(array(array('t' => 'Order'), array('t' => 'Client', 'w' => 1), array('t' => 'From'), array('t' => 'Total', 'n' => 1), array('t' => 'Document'), array('t' => 'In this step'), array('t' => 'Next')), $out, $hrefs, 'Nothing in this step.');
}
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
