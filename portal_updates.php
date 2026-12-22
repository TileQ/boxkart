<?php
/** Boxkart · client portal · Daily updates: Boxkart's note on the client's open orders, newest first */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
$c = require_client();
portal_head('Daily updates', 'portal_updates.php');
echo '<div class="wrap"><h2>Daily updates</h2><p class="lead">Boxkart\'s note on your open orders: the step each is at, what was done that day and what comes next.</p>';
if (!cu_ready()) {
    echo '<div class="empty">No updates yet.</div></div>';
    portal_foot();
    exit;
}
$L = rows('SELECT * FROM client_updates WHERE client_id = ? ORDER BY upd_date DESC LIMIT 60', array($c['id']));
if (!$L) {
    echo '<div class="empty">No updates yet. When Boxkart works on one of your orders, the day\'s note appears here.</div>';
}
foreach ($L as $u) {
    echo '<article style="background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px 18px;margin:0 0 12px"><div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:8px"><b>' . e(date('l, j F Y', strtotime($u['upd_date']))) . '</b>'
        . ($u['seen_at'] ? '' : '<span class="pill green">New</span>') . '<span class="sub" style="display:inline">' . e('posted ' . date('H:i', strtotime($u['posted_at']))) . '</span></div>'
        . '<div style="white-space:pre-wrap;font-size:15px;line-height:1.55">' . e($u['body']) . '</div></article>';
}
echo '<p style="margin-top:14px"><a class="btn ghost" href="portal_orders.php">My orders</a></p></div>';
q('UPDATE client_updates SET seen_at = NOW() WHERE client_id = ? AND seen_at IS NULL', array($c['id']));
portal_foot();
