<?php
/** Boxkart · Job Work · Payments · record a receipt against a quotation (the form) */
require __DIR__ . '/includes/init.php';

$qs = rows("SELECT q.id, q.quote_no, q.client_id, q.amount, q.site,
                   q.amount - (SELECT COALESCE(SUM(r.amount), 0) FROM jw_receipts r WHERE r.quotation_id = q.id AND r.status = 'Cleared') AS bal
              FROM jw_quotations q WHERE q.amount > 0 ORDER BY q.id DESC");
if (!$qs) {
    flash('warn', 'A receipt is recorded against a quotation. There is no priced quotation yet.');
    redirect('quotations.php');
}
$sel_q = (int) get('quotation_id');
$sel_c = (int) get('client_id');
foreach ($qs as $x) {
    if ((int) $x['id'] === $sel_q) {
        $sel_c = (int) $x['client_id'];
    }
}
$clients = pairs('SELECT id, company FROM jw_clients WHERE id IN (SELECT client_id FROM jw_quotations WHERE amount > 0) ORDER BY company');
if (!$sel_c) {
    $keys = array_keys($clients);
    $sel_c = (int) $keys[0];
}
$page = array('title' => 'Record receipt', 'crumb' => 'Job Work Management · Payments', 'active' => 'payment');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Record receipt', 'A receipt posts against a quotation, so the balance and the ageing stay accurate per job.') ?>
  <form method="post" action="receipt_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="save">
    <div class="form">
      <?= f_select('client_id', 'Client', $clients, $sel_c, array('assoc' => 1, 'required' => 1, 'id' => 'rcClient')) ?>
      <div class="f"><label class="req">Against quotation</label>
        <select name="quotation_id" id="rcQuote" required>
<?php foreach ($qs as $x): ?>
          <option value="<?= (int) $x['id'] ?>" data-client="<?= (int) $x['client_id'] ?>" data-bal="<?= e(qty($x['bal'])) ?>"<?= (int) $x['id'] === $sel_q ? ' selected' : '' ?>><?= e($x['quote_no'] . ($x['site'] ? ' · ' . $x['site'] : '') . ' · balance ' . money($x['bal'])) ?></option>
<?php endforeach; ?>
        </select></div>
      <?= f_input('receipt_date', 'Date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_select('mode', 'Mode', lookup('payment_mode'), '') ?>
      <?= f_input('reference', 'Reference', '', array('placeholder' => 'UTR / cheque number', 'maxlength' => 80)) ?>
      <?= f_input('amount', 'Amount (₹)', '', array('type' => 'number', 'step' => 'any', 'min' => 0.01, 'required' => 1, 'id' => 'rcAmt')) ?>
    </div>
    <?= form_foot('Save receipt', 'payments.php') ?>
  </form>
</div>
<script>
(function () {
  var c = document.getElementById('rcClient'), q = document.getElementById('rcQuote'), a = document.getElementById('rcAmt');
  function show() {
    var first = null, keep = false;
    Array.prototype.forEach.call(q.options, function (o) {
      var ok = o.dataset.client === c.value;
      o.hidden = !ok; o.disabled = !ok;
      if (ok && !first) first = o;
      if (ok && o.selected) keep = true;
    });
    if (!keep && first) first.selected = true;
    fill();
  }
  function fill() { var o = q.selectedOptions[0]; if (o && !a.dataset.typed) a.value = Math.max(0, parseFloat(o.dataset.bal) || 0) || ''; }
  c.addEventListener('change', show); q.addEventListener('change', fill);
  a.addEventListener('input', function () { a.dataset.typed = '1'; });
  show();
})();
</script>
<?php include __DIR__ . '/includes/footer.php';
