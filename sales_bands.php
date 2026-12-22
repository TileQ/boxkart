<?php
/** Boxkart · Sales Management · Category bands: the two thresholds that decide big, medium and small */
require __DIR__ . '/includes/init.php';

$bands = sales_bands();
$recs = sales_all_records();
$n = array('big' => array(0, 0, 0), 'medium' => array(0, 0, 0), 'small' => array(0, 0, 0));
$closed = array();
foreach ($recs as $r) {
    $k = sales_band_of((float) $r['value'], $bands);
    $n[$k][0]++;
    if ($r['close_date']) {
        $n[$k][1]++;
        $n[$k][2] += $r['value'];
        $closed[] = (float) $r['value'];
    }
}
sort($closed);
$median = $closed ? $closed[(int) floor((count($closed) - 1) / 2)] : 0;
$page = array('title' => 'Category bands', 'crumb' => 'Sales Management', 'active' => 's_bands');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head('Category bands', 'Two numbers decide every category count in the module. A project is big at or above the first threshold, small below the second, and medium in between — no value can fall outside all three.') ?>
  <form method="post" action="sales_action.php" style="margin-top:16px" id="bandform">
    <?= csrf_field() ?><input type="hidden" name="do" value="bands">
    <?= sec('THRESHOLDS') ?>
    <div class="form">
      <?= f_input('big', 'Big projects start at (₹)', qty($bands['big']['min']), array('type' => 'number', 'min' => 1, 'step' => 'any', 'required' => 1, 'id' => 'bBig')) ?>
      <?= f_input('small', 'Small projects end below (₹)', qty($bands['medium']['min']), array('type' => 'number', 'min' => 1, 'step' => 'any', 'required' => 1, 'id' => 'bSmall')) ?>
    </div>
    <div class="tools" style="margin-top:12px"><span class="note">Presets</span>
      <button class="mini" type="button" data-b="2000000" data-s="700000">Interiors standard · ₹20.00 L / ₹7.00 L</button>
      <button class="mini" type="button" data-b="4000000" data-s="1500000">Premium residential · ₹40.00 L / ₹15.00 L</button>
      <button class="mini" type="button" data-b="1000000" data-s="350000">Loose furniture led · ₹10.00 L / ₹3.50 L</button></div>
    <?= form_foot('Save bands', 'sales_category.php') ?>
  </form>
  <?= sec('HOW EVERY RECORD ON FILE LANDS WITH THE SAVED BANDS') ?>
<?php
$out = array();
foreach ($bands as $k => $b) {
    $out[] = array(pill($b['label'], $b['col']), e($b['range']), $n[$k][0], sales_meter(sales_pct($n[$k][0], count($recs))), $n[$k][1], $n[$k][2] > 0 ? money_short($n[$k][2]) : '—');
}
echo tbl(array(array('t' => 'Category'), array('t' => 'Value range'), array('t' => 'Records', 'n' => 1), array('t' => 'Share'), array('t' => 'Closed', 'n' => 1), array('t' => 'Closure value', 'n' => 1)), $out);
if ($closed): ?>
  <p class="note" style="margin-top:12px;max-width:none"><b>Sense check against what you have actually closed.</b> Median closed value is <?= money($median) ?>. With big set at <?= money($bands['big']['min']) ?>,
    <?= sales_pct($n['big'][1], count($closed)) ?>% of everything closed counts as a big project.</p>
<?php endif; ?>
</div>
<script>
document.getElementById('bandform').addEventListener('click', function (ev) {
  var b = ev.target.closest('[data-b]'); if (!b) return;
  document.getElementById('bBig').value = b.dataset.b; document.getElementById('bSmall').value = b.dataset.s;
});
</script>
<?php include __DIR__ . '/includes/footer.php';
