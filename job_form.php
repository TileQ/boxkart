<?php
/** Boxkart · Job Work · Order Plan · open a job card from an approved quotation (the form) */
require __DIR__ . '/includes/init.php';

$qid = (int) get('quotation_id');
if (!$qid) {
    // step 1: choose the approved quotation
    $list = rows("SELECT q.id, q.quote_no, q.site, q.amount, q.quote_date, c.company, (SELECT COUNT(*) FROM jw_jobs j WHERE j.quotation_id = q.id) AS jobs
                    FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id WHERE q.approval = 'Approved' AND q.stage <> 'Completed' ORDER BY q.id DESC");
    $out = array();
    $hr = array();
    foreach ($list as $x) {
        $out[] = array(e($x['quote_no']), e($x['company']), e($x['site'] ? $x['site'] : '—'), d($x['quote_date']), money($x['amount']), (int) $x['jobs'],
            '<a class="mini go" href="job_form.php?quotation_id=' . (int) $x['id'] . '">Open job card</a>');
        $hr[] = 'job_form.php?quotation_id=' . (int) $x['id'];
    }
    $page = array('title' => 'New job card', 'crumb' => 'Job Work Management · Order Plan', 'active' => 'order');
    include __DIR__ . '/includes/header.php';
    echo '<div class="panel">' . panel_head('New job card', 'An approved quotation is the only document that can open a job card. Choose the quotation.', '<a class="btn ghost" href="order_plan.php">← Order Plan</a>')
        . tbl(array(array('t' => 'Quotation'), array('t' => 'Client'), array('t' => 'Site'), array('t' => 'Date'), array('t' => 'Amount', 'n' => 1), array('t' => 'Job cards', 'n' => 1), array('t' => 'Action')),
            $out, $hr, 'No approved quotation is waiting. Approve a quotation first.') . '</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$q = row('SELECT q.*, c.company FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id WHERE q.id = ?', array($qid));
if (!$q || $q['approval'] !== 'Approved') {
    flash('err', 'Only an approved quotation can open a job card.');
    redirect('quotations.php');
}
$items = rows("SELECT i.*, wt.uom, wt.tat_days, (SELECT GROUP_CONCAT(s.name ORDER BY r.sort_order SEPARATOR ' → ') FROM jw_work_type_routes r JOIN jw_stages s ON s.id = r.stage_id WHERE r.work_type_id = i.work_type_id) AS route
                 FROM jw_quotation_items i LEFT JOIN jw_work_types wt ON wt.id = i.work_type_id WHERE i.quotation_id = ? AND i.work_type_id IS NOT NULL ORDER BY i.sort_order, i.id", array($qid));
if (!$items) {
    flash('err', $q['quote_no'] . ' has no work item with a work type.');
    redirect('quotation_view.php?id=' . $qid);
}
$client = jw_client($q['client_id']);
$first = $items[0];
$target = date('Y-m-d', strtotime('+' . max(1, (int) $first['tat_days']) . ' days'));

$page = array('title' => 'Open job card from ' . $q['quote_no'], 'crumb' => 'Job Work Management · Order Plan', 'active' => 'order');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Open job card from ' . $q['quote_no'], 'The production route is inherited from the work type in Master — stages are created automatically with planned quantity.') ?>
<?php if ($client['over_limit']): ?>
  <div class="flash warn" style="margin-top:14px"><b>Credit gate:</b> <?= e($client['company']) ?> has a balance of <?= money($client['balance']) ?> against a credit limit of <?= money($client['credit_limit']) ?>. Releasing this job card needs an override reason; it is saved on the job card.</div>
<?php endif; ?>
  <form method="post" action="job_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="create"><input type="hidden" name="quotation_id" value="<?= $qid ?>">
    <div class="form">
      <div class="f"><label class="req">Work type (line item)</label>
        <select name="item_id" id="jobItem" required>
<?php foreach ($items as $it): ?>
          <option value="<?= (int) $it['id'] ?>" data-qty="<?= e(qty($it['qty'])) ?>" data-uom="<?= e($it['uom']) ?>" data-route="<?= e($it['route']) ?>" data-tat="<?= (int) $it['tat_days'] ?>"><?= e($it['work_name'] . ' · ' . qty($it['qty']) . ' ' . $it['uom']) ?></option>
<?php endforeach; ?>
        </select></div>
      <div class="f"><label class="req">Planned quantity (<span id="jobUom"><?= e($first['uom']) ?></span>)</label><input type="number" name="qty" id="jobQty" step="any" min="0.01" value="<?= e(qty($first['qty'])) ?>" required></div>
      <?= f_input('start_date', 'Start date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('target_date', 'Target date', $target, array('type' => 'date', 'required' => 1, 'id' => 'jobTarget')) ?>
      <?= f_area('notes', 'Shop floor instructions', '', array('full' => 1, 'placeholder' => 'Grain direction, edge band colour, packing notes', 'maxlength' => 480)) ?>
<?php if ($client['over_limit']): ?>
      <?= f_input('credit_override', 'Override reason (client is over the credit limit)', '', array('full' => 1, 'required' => 1, 'maxlength' => 250)) ?>
<?php endif; ?>
    </div>
    <div class="callout" style="margin-top:14px">Route: <b id="jobRoute"><?= e($first['route']) ?></b></div>
    <?= form_foot('Release job card', 'quotation_view.php?id=' . $qid) ?>
  </form>
</div>
<script>
(function () {
  var s = document.getElementById('jobItem');
  s.addEventListener('change', function () {
    var o = s.selectedOptions[0];
    document.getElementById('jobQty').value = o.dataset.qty;
    document.getElementById('jobUom').textContent = o.dataset.uom;
    document.getElementById('jobRoute').textContent = o.dataset.route;
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php';
