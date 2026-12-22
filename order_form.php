<?php
/** Boxkart · Orders · New order (admin-assisted submission) and editing an order that is not approved yet */
require __DIR__ . '/includes/init.php';

if (!is_office()) {
    redirect('orders.php');
}
$id = (int) get('id');
$o = $id ? order_get($id) : null;
if ($id && (!$o || $o['stage'] !== 'confirm')) {
    flash('warn', 'Only an order that is still To approve can be edited.');
    redirect($o ? 'order_view.php?id=' . $id : 'orders.php');
}
$clients = rows('SELECT id, client_no, company, address FROM jw_clients ORDER BY company');
if (!$clients) {
    flash('warn', 'Add a client first, then enter the order.');
    redirect('client_form.php');
}
$lines = $o ? rows('SELECT * FROM order_lines WHERE order_id = ? ORDER BY sort_order, id', array($id)) : array();
$v = function ($k, $def = '') use ($o) {
    return $o ? $o[$k] : $def;
};
function order_line_row($l)
{
    $g = function ($k, $def = '') use ($l) {
        return $l ? $l[$k] : $def;
    };
    return '<tr data-row><td><input type="hidden" name="box_id[]" value="' . (int) $g('box_id', 0) . '"><input type="hidden" name="tier[]" value="' . e($g('tier')) . '"><input type="hidden" name="dims[]" value="' . e($l ? $l['w'] . 'x' . $l['h'] . 'x' . $l['d'] : '') . '"><input type="hidden" name="con[]" value="' . e($g('construction')) . '"><input type="hidden" name="open[]" value="' . e($g('opening')) . '"><input type="hidden" name="inside[]" value="' . e($g('inside')) . '">'
        . '<input name="description[]" value="' . e($g('description')) . '" maxlength="300" required style="width:100%;min-width:260px"></td>'
        . '<td><input type="number" name="qty[]" value="' . e($l ? qty($l['qty']) : '1') . '" min="0.01" step="any" required style="width:80px"></td>'
        . '<td><input name="unit[]" value="' . e($g('unit', 'nos')) . '" maxlength="12" style="width:70px"></td>'
        . '<td><input type="number" name="rate[]" value="' . e($l ? (float) $l['rate'] : '') . '" min="0" step="any" required style="width:110px"></td>'
        . '<td><input type="number" name="disc_pct[]" value="' . e($l ? qty($l['disc_pct']) : '0') . '" min="0" max="100" step="0.5" style="width:80px"></td>'
        . '<td class="num" data-amt>—</td><td><span class="act" data-remove title="Remove" style="cursor:pointer">×</span></td></tr>';
}
$page = array('title' => $o ? 'Edit ' . $o['order_no'] : 'New order', 'crumb' => 'Orders', 'active' => $o ? 'orders' : 'assist');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head($o ? 'Edit ' . $o['order_no'] : 'New order', 'Enter an order for a client who phoned, sent a drawing or came to the office. It starts at To approve, like an order the client sends.') ?>
  <form method="post" action="order_action.php" id="orderForm">
    <?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form" style="grid-template-columns:repeat(3,1fr)">
      <div class="f"><label class="req">Client</label><select name="client_id" id="comClient" required><option value="">Choose a client…</option>
<?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>" data-addr="<?= e($c['address']) ?>"<?= (int) $v('client_id', get('client_id')) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['company'] . ' · ' . $c['client_no']) ?></option><?php endforeach; ?></select></div>
      <?= f_select('channel', 'Way of ordering', order_channels(), $v('channel', 'box'), array('assoc' => 1)) ?>
      <?= f_input('title', 'Title', $v('title'), array('maxlength' => 150, 'placeholder' => 'Kitchen · Lakeview 3B')) ?>
      <?= f_input('order_date', 'Order date', $v('order_date', today()), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('need_by', 'Needed by', $v('need_by'), array('type' => 'date')) ?>
      <?= f_input('site_address', 'Delivery address', $v('site_address'), array('maxlength' => 255)) ?>
    </div>
    <?= sec('WHAT IS ORDERED') ?>
    <div class="tblwrap" style="margin-top:0"><table><thead><tr><th>Description</th><th>Qty</th><th>Unit</th><th>Rate ₹</th><th>Disc %</th><th class="num">Amount</th><th></th></tr></thead>
      <tbody id="oLines"><?php foreach ($lines as $l) {
    echo order_line_row($l);
} ?></tbody></table></div>
    <template id="oTpl"><?= order_line_row(null) ?></template>
    <div class="tools" style="margin-top:10px"><button class="mini" type="button" id="oAdd">+ Add a line</button></div>
    <div class="box" style="margin-top:14px">
      <h3>Add a box from the Box list</h3>
      <div class="form" style="grid-template-columns:2.2fr 1.2fr .8fr .8fr .8fr .7fr auto;align-items:end;gap:12px">
        <div class="f"><label>Box</label><select id="bpBox"><option value="">Choose a box…</option>
<?php $last = '';
foreach (rows("SELECT b.id, b.code, b.name, b.def_w, b.def_h, b.def_d, c.name AS cat_name FROM boxes b JOIN box_categories c ON c.code = b.cat WHERE b.status = 'Live' ORDER BY c.sort_order, b.id") as $b):
    if ($b['cat_name'] !== $last) {
        echo ($last ? '</optgroup>' : '') . '<optgroup label="' . e($b['cat_name']) . '">';
        $last = $b['cat_name'];
    } ?>
          <option value="<?= (int) $b['id'] ?>" data-w="<?= (int) $b['def_w'] ?>" data-h="<?= (int) $b['def_h'] ?>" data-d="<?= (int) $b['def_d'] ?>"><?= e($b['code'] . ' · ' . $b['name']) ?></option>
<?php endforeach; echo $last ? '</optgroup>' : ''; ?></select></div>
        <div class="f"><label>Specification</label><select id="bpTier"><?php foreach (box_tiers() as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === box_default_tier() ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label>Width mm</label><input type="number" id="bpW" min="1"></div>
        <div class="f"><label>Height mm</label><input type="number" id="bpH" min="1"></div>
        <div class="f"><label>Depth mm</label><input type="number" id="bpD" min="1"></div>
        <div class="f"><label>Qty</label><input type="number" id="bpQ" min="1" value="1"></div>
        <div class="f"><button class="btn ghost" type="button" id="bpAdd">Add box</button></div>
      </div>
      <div class="form" style="grid-template-columns:repeat(3,1fr);margin-top:12px"><?= box_build_fields('bp') ?></div>
      <div class="form" style="grid-template-columns:repeat(3,1fr);margin-top:12px">
        <div class="f"><label>Shelves (empty = standard)</label><input type="number" id="bpSh" min="0" max="12" placeholder="Standard"></div>
        <div class="f"><label>Inside drawers</label><input type="number" id="bpDr" min="0" max="4" value="0"></div>
        <div class="f"><label>Hanging rod</label><select id="bpRod"><option value="">Standard</option><option value="yes">With rod</option><option value="no">No rod</option></select></div>
      </div>
      <p class="note" id="bpMsg" style="margin-top:8px">The rate comes from the box price list; the client's trade tier is put in as the line discount.</p>
    </div>
    <?= sec('MONEY') ?>
    <div class="form" style="grid-template-columns:repeat(4,1fr)">
      <?= f_input('gst_pct', 'GST %', qty($v('gst_pct', setting('order_gst_pct', 18))), array('type' => 'number', 'min' => 0, 'max' => 28, 'step' => 'any')) ?>
      <?= f_input('advance_pct', 'Advance before production %', qty($v('advance_pct', setting('order_advance_pct', 80))), array('type' => 'number', 'min' => 0, 'max' => 100, 'step' => '5')) ?>
      <div class="f"><label>Sub-total</label><input id="oSub" readonly></div>
      <div class="f"><label>Total with GST</label><input id="oTot" readonly></div>
      <?= f_input('note', 'Note for the team', $v('note'), array('maxlength' => 500, 'full' => 1)) ?>
    </div>
    <?= form_foot($o ? 'Save changes' : 'Create the order', $o ? 'order_view.php?id=' . $id : 'orders.php') ?>
  </form>
</div>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); }, body = $('oLines'), form = $('orderForm');
  var inr = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };
  function calc() {
    var sub = 0;
    body.querySelectorAll('[data-row]').forEach(function (r) {
      var a = (+r.querySelector('[name="qty[]"]').value || 0) * (+r.querySelector('[name="rate[]"]').value || 0) * (1 - (+r.querySelector('[name="disc_pct[]"]').value || 0) / 100);
      r.querySelector('[data-amt]').textContent = inr(a); sub += a;
    });
    $('oSub').value = inr(sub); $('oTot').value = inr(sub * (1 + (+form.gst_pct.value || 0) / 100));
  }
  function add(fill) { var f = $('oTpl').content.cloneNode(true), r = f.querySelector('[data-row]'); if (fill) fill(r); body.appendChild(f); calc(); return r; }
  $('oAdd').addEventListener('click', function () { var d = add(); body.querySelector('[data-row]:last-child [name="description[]"]').focus(); });
  body.addEventListener('click', function (ev) { var x = ev.target.closest('[data-remove]'); if (x) { x.closest('[data-row]').remove(); calc(); } });
  form.addEventListener('input', calc);
  $('comClient').addEventListener('change', function () { var a = this.options[this.selectedIndex].dataset.addr; if (a && !form.site_address.value) form.site_address.value = a; });
  var bp = $('bpBox');
  bp.addEventListener('change', function () { var o = bp.options[bp.selectedIndex]; $('bpW').value = o.dataset.w || ''; $('bpH').value = o.dataset.h || ''; $('bpD').value = o.dataset.d || ''; });
  $('bpAdd').addEventListener('click', function () {
    var msg = $('bpMsg'); if (!bp.value) { msg.textContent = 'Choose a box first.'; return; }
    var w = +$('bpW').value || 0, h = +$('bpH').value || 0, d = +$('bpD').value || 0, t = $('bpTier').value;
    fetch('box_lookup.php?id=' + bp.value + '&tier=' + t + '&w=' + w + '&h=' + h + '&d=' + d + '&con=' + encodeURIComponent($('bpCon').value) + '&top=' + encodeURIComponent($('bpTop').value) + '&open=' + encodeURIComponent($('bpOpen').value) + '&sh=' + encodeURIComponent($('bpSh').value) + '&dr=' + (+$('bpDr').value || 0) + '&rod=' + $('bpRod').value + '&client_id=' + $('comClient').value, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { msg.textContent = j.msg; msg.style.color = '#ab322d'; return; }
      add(function (r) {
        r.querySelector('[name="box_id[]"]').value = bp.value; r.querySelector('[name="tier[]"]').value = t; r.querySelector('[name="dims[]"]').value = (w || j.def[0]) + 'x' + (h || j.def[1]) + 'x' + (d || j.def[2]);
        r.querySelector('[name="description[]"]').value = j.desc; r.querySelector('[name="con[]"]').value = j.con; r.querySelector('[name="open[]"]').value = j.open; r.querySelector('[name="inside[]"]').value = j.inside || ''; r.querySelector('[name="qty[]"]').value = Math.max(1, +$('bpQ').value || 1);
        r.querySelector('[name="rate[]"]').value = j.rate; r.querySelector('[name="disc_pct[]"]').value = j.disc || 0;
      });
      msg.style.color = ''; msg.textContent = 'Added ' + j.desc + ' at ' + inr(j.rate) + '.';
    }).catch(function () { msg.textContent = 'Could not get the price. Try again.'; });
  });
  calc();
})();
</script>
<?php include __DIR__ . '/includes/footer.php';
