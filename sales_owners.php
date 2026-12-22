<?php
/** Boxkart · Sales Management · Sales owners: the people who carry a share of the monthly target */
require __DIR__ . '/includes/init.php';

$out = array();
foreach (rows('SELECT o.*, (SELECT COUNT(*) FROM sales_records r WHERE r.owner_id = o.id) AS recs FROM sales_owners o ORDER BY o.name') as $o) {
    $out[] = array(e($o['name']), (int) $o['recs'], pill($o['is_active'] ? 'Active' : 'Inactive'),
        post_button('sales_action.php', array('do' => 'owner_toggle', 'id' => $o['id']), $o['is_active'] ? 'Disable' : 'Enable', 'mini' . ($o['is_active'] ? ' danger' : ' go')));
}
$page = array('title' => 'Sales owners', 'crumb' => 'Sales Management · Sales master', 'active' => 's_master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Sales owners', 'Each owner carries a share of the monthly target and owns sales records. A disabled owner keeps their old records but is not offered on new ones.', '<a class="btn ghost" href="sales_master.php">← Sales master</a>') ?>
  <form method="post" action="sales_action.php" class="tools" style="margin-top:16px">
    <?= csrf_field() ?><input type="hidden" name="do" value="owner_add">
    <input class="search" name="name" placeholder="New owner name" required maxlength="80" style="width:240px"><button class="btn" type="submit">+ Add owner</button>
  </form>
  <?= tbl(array(array('t' => 'Owner'), array('t' => 'Sales records', 'n' => 1), array('t' => 'Status'), array('t' => 'Action')), $out) ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
