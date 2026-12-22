<?php
/**
 * Boxkart · Job Work · Quotation · the form
 *   ?src=current   work type × quantity × rate
 *   ?src=cutlist   panel sizes in mm, priced per sft
 *   ?src=box       boxes from the catalogue with a finish
 *   ?src=design    drawing upload, saved as awaiting estimate
 *   ?id=NN         enter the estimate of a quotation that is awaiting one
 */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$quote = null;
if ($id) {
    $quote = row('SELECT q.*, c.company FROM jw_quotations q JOIN jw_clients c ON c.id = q.client_id WHERE q.id = ?', array($id));
    if (!$quote || !$quote['awaiting_estimate']) {
        flash('err', 'That quotation is not waiting for an estimate.');
        redirect('quotations.php');
    }
    $src = 'estimate';
} else {
    $src = get('src', 'current');
    if (!in_array($src, array('current', 'cutlist', 'box', 'design'), true)) {
        $src = 'current';
    }
}
$clients = pairs('SELECT id, company FROM jw_clients ORDER BY company');
if (!$clients) {
    flash('warn', 'Add a client first. A quotation is always made for a client.');
    redirect('client_form.php');
}
$works   = rows('SELECT id, name, uom, jw_rate FROM jw_work_types WHERE is_active = 1 ORDER BY code');
$gst_pct = (float) setting('gst_pct', 18);
$titles = array('current' => 'Quotation · Current pattern', 'cutlist' => 'Quotation · Cutlist Pro', 'box' => 'Quotation · Box order', 'design' => 'Quotation · Design upload',
    'estimate' => 'Enter estimate · ' . ($quote ? $quote['quote_no'] : ''));
$notes = array(
    'current'  => 'Work type × quantity × rate. Rates default from the Master rate card and can be overridden per line.',
    'cutlist'  => 'Enter panel sizes in mm. Area, sheet count and wastage are calculated — the same cutlist goes to the saw once the job card opens.',
    'box'      => 'Standard boxes from the catalogue. Finish multiplies the catalogue rate — no drawings and no measurement visit needed.',
    'design'   => 'Client sends a drawing. The quotation is created immediately as awaiting estimate, so it is on the board and on someone’s name from day one.',
    'estimate' => ($quote && $quote['design_file_name'] ? 'Design: ' . $quote['design_file_name'] . ' — ' . $quote['design_scope'] . ' ' : '') . 'Price it as line items; the quotation then behaves like any other.',
);

/** One line of the work-item table. */
function line_item_row($works)
{
    $h = '<div class="li7" data-row><select name="work_type_id[]" data-li-work>';
    foreach ($works as $w) {
        $h .= '<option value="' . (int) $w['id'] . '" data-rate="' . e(qty($w['jw_rate'])) . '">' . e($w['name']) . '</option>';
    }
    $first = $works ? qty($works[0]['jw_rate']) : '0';
    return $h . '</select>'
        . '<input name="material[]" list="matlist" placeholder="Item / material" maxlength="120">'
        . '<input name="size[]" placeholder="Area / size" maxlength="80">'
        . '<input name="rate[]" type="number" step="any" min="0" value="' . e($first) . '" data-li-rate>'
        . '<input name="qty[]" type="number" step="any" min="0" value="1" data-li-qty>'
        . '<input value="' . e($first) . '" readonly data-li-amt tabindex="-1">'
        . '<span class="act" data-remove title="Remove this line">×</span></div>';
}
$li_head = '<div class="li7" style="font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Work details</span><span>Item / material</span><span>Area / size</span><span>Rate (₹)</span><span>Qty</span><span>Amount (₹)</span><span></span></div>';

$page = array('title' => $titles[$src], 'crumb' => 'Job Work Management · Quotation', 'active' => 'quote', 'js' => 'assets/js/quotation_form.js?v=1');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel wide">
  <?= panel_head($titles[$src], $notes[$src]) ?>
  <form method="post" action="quotation_action.php" enctype="multipart/form-data" style="margin-top:16px" id="qform"
        data-gst="<?= e($gst_pct) ?>" data-sheet="<?= e(setting('sheet_sft', 32)) ?>" data-wastage="<?= e(setting('cut_wastage_pct', 15)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="<?= $src === 'estimate' ? 'estimate' : 'save' ?>">
    <input type="hidden" name="src" value="<?= e($src) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="form">
<?php if ($src === 'estimate'): ?>
      <?= f_input('client_name', 'Client', $quote['company'], array('readonly' => 1)) ?>
      <?= f_input('delivery_date', 'Delivery date', $quote['delivery_date'], array('type' => 'date')) ?>
<?php else: ?>
      <?= f_select('client_id', 'Client', $clients, (int) get('client_id'), array('assoc' => 1, 'required' => 1)) ?>
      <?= f_input('site', 'Site name', '', array('maxlength' => 150)) ?>
      <?= f_input('quote_date', 'Quotation date', today(), array('type' => 'date', 'required' => 1)) ?>
      <?= f_input('delivery_date', 'Delivery date', '', array('type' => 'date')) ?>
<?php endif; ?>
<?php if ($src === 'cutlist'):
    $sft_works = array();
    foreach ($works as $w) {
        if ($w['uom'] === 'Sft') {
            $sft_works[$w['id']] = $w['name'];
        }
    }
    echo f_select('priced_wt', 'Priced as work type', $sft_works, '', array('assoc' => 1, 'required' => 1));
endif; ?>
<?php if ($src === 'design'): ?>
      <?= f_select('estimator_id', 'Estimator', pairs("SELECT id, name FROM jw_people WHERE role = 'estimator' AND is_active = 1 ORDER BY name"), '', array('assoc' => 1, 'required' => 1)) ?>
      <?= f_input('estimate_due', 'Estimate due by', '', array('type' => 'date')) ?>
      <?= f_area('scope', 'Scope note', '', array('full' => 1, 'maxlength' => 480, 'placeholder' => 'Three wardrobes, 8ft height, laminate finish. Shutter and carcass rates separately.')) ?>
<?php endif; ?>
    </div>

<?php if ($src === 'current' || $src === 'estimate'): ?>
    <?= sec('WORK ITEMS') ?>
    <?= $li_head ?>
    <div id="liBox"><?= line_item_row($works) ?></div>
    <template id="liTpl"><?= line_item_row($works) ?></template>
    <button class="mini" type="button" data-add="li">+ Add Row</button>
    <datalist id="matlist">
<?php foreach (rows('SELECT name FROM jw_materials WHERE is_active = 1 ORDER BY name') as $m): ?>
      <option value="<?= e($m['name']) ?>">
<?php endforeach; ?>
    </datalist>
    <div class="callout" id="liTot" style="margin-top:12px"></div>

<?php elseif ($src === 'cutlist'):
    $cmats = lookup('cut_material');
    $edges = lookup('edge_band');
    $row = '<div class="li7" data-row><input name="part[]" placeholder="Part name" maxlength="100">'
        . '<input name="l[]" type="number" step="any" min="0" placeholder="L mm" data-ct>'
        . '<input name="w[]" type="number" step="any" min="0" placeholder="W mm" data-ct>'
        . '<input name="q[]" type="number" min="0" value="1" data-ct>'
        . '<select name="mat[]">';
    foreach ($cmats as $m) {
        $row .= '<option>' . e($m) . '</option>';
    }
    $row .= '</select><select name="edge[]">';
    foreach ($edges as $x) {
        $row .= '<option>' . e($x) . '</option>';
    }
    $row .= '</select><span class="act" data-remove title="Remove this panel">×</span></div>'; ?>
    <?= sec('PANELS') ?>
    <div class="li7" style="font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Part</span><span>L mm</span><span>W mm</span><span>Qty</span><span>Material</span><span>Edge band</span><span></span></div>
    <div id="ctBox"><?= $row . $row ?></div>
    <template id="ctTpl"><?= $row ?></template>
    <button class="mini" type="button" data-add="ct">+ Add panel</button>
    <div class="f" style="margin-top:12px;max-width:200px"><label>Rate per sft (₹)</label><input name="cut_rate" id="ctRate" type="number" step="any" min="0" value="128" data-ct></div>
    <div class="callout" id="ctTot" style="margin-top:12px"></div>

<?php elseif ($src === 'box'):
    $boxes = rows('SELECT id, code, name, dim, base_rate FROM jw_boxes WHERE is_active = 1 ORDER BY code');
    $fin = rows("SELECT name, value FROM jw_lookups WHERE ltype = 'finish' ORDER BY sort_order");
    $row = '<div class="li6" data-row><select name="box_id[]" data-bx>';
    foreach ($boxes as $b) {
        $row .= '<option value="' . (int) $b['id'] . '" data-rate="' . e(qty($b['base_rate'])) . '">' . e($b['name'] . ' · ' . $b['dim']) . '</option>';
    }
    $row .= '</select><select name="finish[]" data-bx>';
    foreach ($fin as $f) {
        $row .= '<option value="' . e($f['name']) . '" data-mult="' . e($f['value']) . '">' . e($f['name']) . '</option>';
    }
    $row .= '</select><input name="bqty[]" type="number" min="0" value="1" data-bx><input readonly data-bx-rate tabindex="-1"><input readonly data-bx-amt tabindex="-1">'
        . '<span class="act" data-remove title="Remove this box">×</span></div>'; ?>
    <?= sec('BOXES') ?>
<?php if (!$boxes): ?>
    <div class="flash warn">The box catalogue is empty. Add boxes in <a href="master.php?tab=boxes" style="font-weight:700;text-decoration:underline">Master → Box catalogue</a>.</div>
<?php else: ?>
    <div class="li6" style="font-size:11px;font-weight:700;color:#5c655c;margin-bottom:4px"><span>Box</span><span>Finish</span><span>Qty</span><span>Rate</span><span>Amount</span><span></span></div>
    <div id="bxBox"><?= $row ?></div>
    <template id="bxTpl"><?= $row ?></template>
    <button class="mini" type="button" data-add="bx">+ Add box</button>
    <div class="callout" id="bxTot" style="margin-top:12px"></div>
<?php endif; ?>

<?php else: /* design */ ?>
    <?= sec('DESIGN FILE') ?>
    <input type="file" name="design" accept=".pdf,.dwg,.jpg,.jpeg,.png,.skp">
    <span class="note" style="margin-left:10px">PDF, DWG, image or SketchUp · up to <?= (int) UPLOAD_MAX_MB ?> MB.</span>
    <div class="callout" style="margin-top:12px">Saved without a value. It shows as <b>Awaiting estimate</b> until the estimator enters line items, so an unpriced enquiry can never quietly sit in someone’s inbox.</div>
<?php endif; ?>

    <?= form_foot($src === 'design' ? 'Save for estimation' : ($src === 'estimate' ? 'Save estimate' : 'Save quotation'), $id ? 'quotation_view.php?id=' . $id : 'quotation_new.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
