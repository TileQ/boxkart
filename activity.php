<?php
/** Boxkart · activity: every saved action, newest first */
require __DIR__ . '/includes/init.php';

$list = rows('SELECT a.*, u.name AS user FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 500');
$out = array();
foreach ($list as $a) {
    $out[] = array(e(date('d-m-Y H:i', strtotime($a['created_at']))), e($a['user'] ? $a['user'] : '—'), e($a['action']), e($a['ref']), e($a['detail']));
}
$page = array('title' => 'Activity', 'crumb' => 'Settings', 'active' => 'activity');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Activity', 'Every saved action, newest first. The last 500 are shown.', search_box()) ?>
  <?= tbl(array(array('t' => 'When'), array('t' => 'Who'), array('t' => 'Action'), array('t' => 'Reference'), array('t' => 'Detail', 'w' => 1)), $out) ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
