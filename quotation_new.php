<?php
/** Boxkart · Job Work · Quotation · choose one of the four ways to build a quotation */
require __DIR__ . '/includes/init.php';

$client_id = (int) get('client_id');
$keys = array('Current pattern' => 'current', 'Cutlist Pro' => 'cutlist', 'Box order' => 'box', 'Design upload' => 'design');
$page = array('title' => 'Create quotation', 'crumb' => 'Job Work Management · Quotation', 'active' => 'quote');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Create quotation', 'Four ways in. All four end as the same quotation with the same approval and job card handoff — only the way the numbers are captured differs.',
      '<a class="btn ghost" href="quotations.php">← Quotations</a>') ?>
<?php if (!val('SELECT COUNT(*) FROM jw_clients')): ?>
  <div class="flash warn" style="margin-top:16px">There is no client yet. <a href="client_form.php" style="font-weight:700;text-decoration:underline">Add a client</a> first, or win a lead: that creates the client account.</div>
<?php endif; ?>
  <div class="qpick" style="margin-top:16px">
<?php foreach (jw_quote_sources() as $k => $t): ?>
    <a class="qcard" href="quotation_form.php?src=<?= $keys[$k] ?><?= $client_id ? '&client_id=' . $client_id : '' ?>">
      <span class="qi" style="background:<?= $t['col'] ?>"><?= $t['ico'] ?></span><b><?= e($k) ?></b>
      <small><b style="color:#41493f">How:</b> <?= e($t['how']) ?></small>
      <small style="margin-top:6px"><b style="color:#41493f">Use when:</b> <?= e($t['use']) ?></small>
      <small style="margin-top:6px;color:<?= $t['col'] ?>"><?= e($t['who']) ?></small>
    </a>
<?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php';
