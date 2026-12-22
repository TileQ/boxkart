<?php
/** Boxkart · Cutlist Pro · Panel lists: every saved panel list */
require __DIR__ . '/includes/init.php';

$list = rows('SELECT c.*, u.name AS user FROM cutlists c LEFT JOIN users u ON u.id = c.created_by ORDER BY COALESCE(c.updated_at, c.created_at) DESC');
$out = array();
$hr = array();
foreach ($list as $c) {
    $out[] = array(e($c['cut_no']), e($c['title']), e($c['client_project'] ? $c['client_project'] : '—'), e($c['work_order'] ? $c['work_order'] : '—'), e($c['room_area'] ? $c['room_area'] : '—'), d($c['cut_date']),
        (int) $c['panel_count'], e($c['prepared_by'] ? $c['prepared_by'] : '—'), e(date('d-m-Y H:i', strtotime($c['updated_at'] ? $c['updated_at'] : $c['created_at']))),
        '<a class="mini go" href="cutlist_edit.php?id=' . (int) $c['id'] . '">Open</a> ' . post_button('cutlist_action.php', array('do' => 'copy', 'id' => $c['id']), 'Copy', 'mini') . ' '
        . post_button('cutlist_action.php', array('do' => 'delete', 'id' => $c['id']), 'Delete', 'mini danger', 'Delete ' . $c['cut_no'] . ' with all its panels? This cannot be undone.'));
    $hr[] = 'cutlist_edit.php?id=' . (int) $c['id'];
}
$page = array('title' => 'Panel lists', 'crumb' => 'Cutlist Pro', 'active' => 'cutlists');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Cutlist Pro Panel List', 'Panel list with edge tapes, optimised layouts, pressing list, costing and panel labels. Each list is saved with its materials, tapes, boxes and panels.',
      search_box() . '<a class="btn" href="cutlist_edit.php">+ New panel list</a>') ?>
  <?= stats(array(array('Panel lists', count($list)), array('Panels on file', (int) val('SELECT COALESCE(SUM(qty), 0) FROM cutlist_panels')), array('Updated today', (int) val('SELECT COUNT(*) FROM cutlists WHERE DATE(COALESCE(updated_at, created_at)) = CURDATE()')))) ?>
  <?= tbl(array(array('t' => 'No.'), array('t' => 'Cutlist title'), array('t' => 'Client / Project'), array('t' => 'Work order'), array('t' => 'Room / Area'), array('t' => 'Date'), array('t' => 'Panels', 'n' => 1), array('t' => 'Prepared by'),
      array('t' => 'Last saved'), array('t' => 'Action')), $out, $hr, 'No panel list yet. Start the first one.') ?>
  <div class="callout">The panel list opens on a full-width work screen, because the cutting plans and labels need the whole page. <b>Back to Boxkart</b> at its top brings you here again.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
