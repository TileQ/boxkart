<?php
/** Boxkart · Job Work · Master · one work type: rates, production route, material norm and open job cards */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$w = row('SELECT * FROM jw_work_types WHERE id = ?', array($id));
if (!$w) {
    flash('err', 'That work type was not found.');
    redirect('master.php');
}
$route = rows('SELECT s.name FROM jw_work_type_routes r JOIN jw_stages s ON s.id = r.stage_id WHERE r.work_type_id = ? ORDER BY r.sort_order', array($id));
$mats = rows('SELECT * FROM jw_work_type_materials WHERE work_type_id = ? ORDER BY id', array($id));
$jobs = jw_jobs('AND j.work_type_id = ?', array($id));

$page = array('title' => $w['name'], 'crumb' => 'Job Work Management · Master', 'active' => 'master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="pagehead">
    <div><h2><?= e($w['name']) ?></h2><p class="note"><?= e($w['code'] . ' · ' . $w['category'] . ' · measured in ' . $w['uom']) ?></p></div>
    <div class="tools"><a class="btn ghost" href="master.php">← Master</a><a class="btn" href="work_type_form.php?id=<?= $id ?>">Edit</a></div>
  </div>
  <div style="margin-top:14px">
  <?= kv(array(array('Standard rate', $w['std_rate'] > 0 ? money($w['std_rate']) . ' / ' . e($w['uom']) : '—'), array('Job-work rate', $w['jw_rate'] > 0 ? money($w['jw_rate']) . ' / ' . e($w['uom']) : '—'),
      array('Standard TAT', (int) $w['tat_days'] . ' days'), array('Status', pill($w['is_active'] ? 'Active' : 'Inactive')))) ?>
  </div>
  <?= sec('PRODUCTION ROUTE') ?>
  <div class="steps"><?php foreach ($route as $r): ?><span class="stp done"><?= e($r['name']) ?></span><?php endforeach; ?></div>
  <p class="note" style="margin-top:10px">A job card for this work type is created with exactly these stages, in this order, with planned quantity on each.</p>
  <?= sec('MATERIAL NORM') ?>
<?php
$out = array();
foreach ($mats as $m) {
    $out[] = array(e($m['material']), e($m['uom']), qty($m['norm']));
}
echo tbl(array(array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Per 1 ' . $w['uom'], 'n' => 1)), $out, null, 'No material norm set.');
echo sec('JOB CARDS');
$out = array();
$hr = array();
foreach ($jobs as $j) {
    $out[] = array(e($j['job_no']), e($j['client']), qty($j['qty']), pill($j['cur_stage']), bar($j['progress']), pill($j['status']));
    $hr[] = 'job_view.php?id=' . (int) $j['id'];
}
echo tbl(array(array('t' => 'Job Card'), array('t' => 'Client'), array('t' => 'Qty', 'n' => 1), array('t' => 'Stage'), array('t' => 'Progress'), array('t' => 'Status')), $out, $hr, 'None running.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
