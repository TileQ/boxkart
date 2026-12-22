<?php
/**
 * Boxkart · Quotes and invoices · Create quotation / Create invoice (the form)
 *   ?kind=q | i          a new document
 *   ?id=NN               edit a saved one
 *   ?kind=i&from=NN      an invoice drafted from accepted quotation NN
 *   ?copy=NN             a copy of document NN to edit
 */
require __DIR__ . '/includes/init.php';

$id = (int) get('id');
$doc = $id ? com_doc($id) : null;
if ($id && !$doc) {
    flash('err', 'That document was not found.');
    redirect('com_quotations.php');
}
$kind = $doc ? $doc['kind'] : (get('kind') === 'i' ? 'i' : 'q');
$q = $kind === 'q';
if ($doc && !($doc['status'] === 'draft' || ($q && in_array($doc['st'], array('submitted', 'review', 'revise', 'expired'), true)))) {
    flash('warn', ($doc['doc_no'] ? $doc['doc_no'] : 'This document') . ' can no longer be edited. Duplicate it to make a new one.');
    redirect('com_view.php?id=' . $id);
}
$clients = rows('SELECT id, company, client_no, gstin FROM jw_clients ORDER BY company');
if (!$clients) {
    flash('warn', 'Add a client first. A quotation or invoice is always made for a client.');
    redirect('client_form.php');
}
$tpls = rows('SELECT * FROM com_templates WHERE kind = ? ORDER BY is_default DESC, name', array($kind));
$terms = rows('SELECT * FROM com_terms ORDER BY id');
$discs = rows('SELECT * FROM com_discounts ORDER BY id');
$gst_def = (float) setting('com_gst', 18);
$max_disc = (float) setting('com_max_disc', 15);
$types = com_line_types();
$hsn = array();
foreach ($types as $k => $_) {
    $hsn[$k] = com_hsn($k);
}

// what the form starts with
$msg = '';
$src = null;
if (!$doc && (int) get('from') && !$q) {
    $src = com_doc((int) get('from'));
    if (!$src || $src['kind'] !== 'q' || $src['st'] !== 'accepted' || $src['invoice_doc_id']) {
        flash('err', 'Only an accepted quotation that has not been invoiced can become an invoice.');
        redirect('com_quotations.php');
    }
    $msg = 'Invoice drafted from ' . $src['doc_no'] . '. Check it and generate.';
} elseif (!$doc && (int) get('copy')) {
    $src = com_doc((int) get('copy'));
    if ($src && $src['kind'] !== $kind) {
        $src = null;
    }
    if ($src) {
        $msg = 'A copy to edit. Save it to keep it.';
    }
}
$base = $doc ? $doc : $src;
$t0 = $tpls ? $tpls[0] : array('id' => 0, 'intro' => '', 'terms' => '', 'notes' => '');
$tm0 = $terms ? $terms[0] : array('name' => '', 'adv_pct' => null, 'wording' => '');
$fresh = !$doc; // dates and wording restart for a new document, even when it is drafted from another one
$v = array(
    'client_id'   => $base ? $base['client_id'] : (int) get('client_id'),
    'title'       => $base ? $base['title'] : '',
    'project_ref' => $base ? $base['project_ref'] : '',
    'template_id' => ($doc || ($src && $src['kind'] === $kind)) ? $base['template_id'] : $t0['id'],
    'intro'       => ($doc || ($src && $src['kind'] === $kind)) ? $base['intro'] : $t0['intro'],
    'terms'       => ($doc || ($src && $src['kind'] === $kind)) ? $base['terms'] : $t0['terms'],
    'notes'       => ($doc || ($src && $src['kind'] === $kind)) ? $base['notes'] : $t0['notes'],
    'terms_name'  => $base ? $base['terms_name'] : $tm0['name'],
    'adv_pct'     => $base ? $base['adv_pct'] : $tm0['adv_pct'],
    'disc_type'   => $base ? $base['disc_type'] : 'pct',
    'disc_value'  => $base ? $base['disc_value'] : 0,
    'disc_name'   => $base ? $base['disc_name'] : '',
    'doc_date'    => $fresh ? today() : $doc['doc_date'],
    'valid_until' => $fresh || !$doc['valid_until'] ? date('Y-m-d', strtotime('+' . max(1, (int) setting('com_valid_days', 15)) . ' days')) : $doc['valid_until'],
    'due_date'    => $fresh || !$doc['due_date'] ? date('Y-m-d', strtotime('+' . max(0, (int) setting('com_due_days', 7)) . ' days')) : $doc['due_date'],
    'lines'       => $base ? $base['lines'] : array(),
);
// an invoice drafted from an order
if (!$base && !$q && (int) get('order') && can_open('orders.php')) {
    $__o = order_get((int) get('order'));
    if ($__o) {
        $v['client_id'] = (int) $__o['client_id'];
        $v['title'] = $__o['title'];
        $v['project_ref'] = $__o['order_no'];
        foreach (rows('SELECT * FROM order_lines WHERE order_id = ? ORDER BY sort_order, id', array($__o['id'])) as $__l) {
            $__t = $__l['box_id'] ? 'box' : 'service';
            $v['lines'][] = array('ltype' => $__t, 'description' => mb_substr($__l['description'], 0, 160), 'hsn' => com_hsn($__t), 'qty' => $__l['qty'], 'unit' => $__l['unit'], 'rate' => $__l['rate'], 'disc_pct' => $__l['disc_pct'], 'gst_pct' => $__o['gst_pct']);
        }
        $msg = 'Invoice drafted from order ' . $__o['order_no'] . '. Check it and generate.';
    }
}
if (!$base && $terms && strpos((string) $v['terms'], (string) $tm0['wording']) === false && $tm0['wording'] !== '') {
    $v['terms'] = trim($tm0['wording'] . "\n" . $v['terms']);
}

function com_line_row($l, $types, $gst_def)
{
    $t = $l ? $l['ltype'] : 'box';
    $h = '<tr data-row><td><select name="ltype[]" data-k="t">';
    foreach ($types as $k => $name) {
        $h .= '<option value="' . $k . '"' . ($k === $t ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    $h .= '</select></td><td><input name="description[]" value="' . e($l ? $l['description'] : '') . '" maxlength="160" aria-label="Description" style="min-width:220px"></td>'
        . '<td><input name="hsn[]" value="' . e($l ? $l['hsn'] : '') . '" maxlength="12" aria-label="HSN or SAC" style="width:84px" data-k="hsn"></td>'
        . '<td><input name="qty[]" value="' . e($l ? qty($l['qty']) : '1') . '" inputmode="decimal" aria-label="Quantity" style="width:70px;text-align:right" data-k="q"></td>'
        . '<td><input name="unit[]" value="' . e($l ? $l['unit'] : 'nos') . '" maxlength="12" aria-label="Unit" style="width:64px" data-k="u"></td>'
        . '<td><input name="rate[]" value="' . e($l ? qty($l['rate']) : '0') . '" inputmode="decimal" aria-label="Rate" style="width:100px;text-align:right" data-k="r"></td>'
        . '<td><input name="disc_pct[]" value="' . e($l ? qty($l['disc_pct']) : '0') . '" inputmode="decimal" aria-label="Line discount" style="width:64px;text-align:right" data-k="dp"></td>'
        . '<td><select name="gst_pct[]" aria-label="GST rate" data-k="g">';
    $g = $l ? (float) $l['gst_pct'] : $gst_def;
    foreach (com_gst_rates() as $r) {
        $h .= '<option value="' . $r . '"' . ((float) $r === $g ? ' selected' : '') . '>' . $r . '%</option>';
    }
    return $h . '</select></td><td class="num" data-amt>₹0.00</td><td><span class="act" data-remove title="Remove line">×</span></td></tr>';
}
$js = array('gstDef' => $gst_def, 'maxDisc' => $max_disc, 'stateCode' => (string) setting('com_state_code', '33'), 'hsn' => $hsn, 'clients' => array(), 'tpls' => array(), 'terms' => array(), 'discs' => array());
foreach ($clients as $c) {
    $js['clients'][$c['id']] = (string) $c['gstin'];
}
foreach ($tpls as $t) {
    $js['tpls'][$t['id']] = array('intro' => (string) $t['intro'], 'terms' => (string) $t['terms'], 'notes' => (string) $t['notes']);
}
foreach ($terms as $t) {
    $js['terms'][$t['name']] = array('adv' => (float) $t['adv_pct'], 'text' => (string) $t['wording']);
}
foreach ($discs as $x) {
    $js['discs'][$x['name']] = array('type' => $x['dtype'], 'v' => (float) $x['value']);
}

$title = $doc ? 'Edit ' . ($doc['doc_no'] ? $doc['doc_no'] : 'draft') : ($q ? 'Create quotation' : 'Create invoice');
$page = array('title' => $title, 'crumb' => 'Quotes and invoices', 'active' => $q ? 'cqn' : 'cin', 'js' => 'assets/js/com_edit.js?v=2');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head($title, $q ? 'Pick the client, add boxes, materials, services and charges, discounts, GST, terms and validity, then submit it.' : 'By hand, or from an accepted quotation. Add GST and terms, then generate and send it.',
      '<a class="btn ghost" href="' . ($doc ? 'com_view.php?id=' . $id : ($q ? 'com_quotations.php' : 'com_invoices.php')) . '">← Back</a>') ?>
<?php if ($msg): ?><div class="flash ok" style="margin-top:14px"><?= e($msg) ?></div><?php endif; ?>
<?php if ($doc && $doc['st'] === 'revise'): ?><div class="flash warn" style="margin-top:14px">The client asked for a revision. Change the quotation and submit it again.</div><?php endif; ?>
  <form method="post" action="com_action.php" id="comform" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="save"><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="from_doc_id" value="<?= $doc ? (int) $doc['from_doc_id'] : ($src && !$q && $src['kind'] === 'q' ? (int) $src['id'] : 0) ?>">
    <div class="grid3">
      <div class="f"><label class="req">Client</label><select name="client_id" id="comClient" required>
        <option value="">Choose a client…</option>
<?php foreach ($clients as $c): ?>
        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $v['client_id'] ? ' selected' : '' ?>><?= e($c['company'] . ' · ' . $c['client_no']) ?></option>
<?php endforeach; ?>
      </select></div>
      <?= f_input('project_ref', 'Project or order (optional)', $v['project_ref'], array('maxlength' => 60, 'attr' => 'list="comOrders" autocomplete="off"', 'placeholder' => 'Pick an order or type a project name')) ?>
      <datalist id="comOrders"><?php foreach (rows("SELECT o.order_no, o.title, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id WHERE o.stage <> 'cancelled' ORDER BY o.id DESC LIMIT 300") as $__r): ?><option value="<?= e($__r['order_no']) ?>"><?= e($__r['company'] . ($__r['title'] !== '' ? ' · ' . $__r['title'] : '')) ?></option><?php endforeach; ?></datalist>
      <?= f_input('title', 'Title', $v['title'], array('maxlength' => 120, 'placeholder' => 'e.g. Kitchen and wardrobes · Lakeview 3B')) ?>
      <div class="f"><label>Template</label><select name="template_id" id="comTpl">
<?php foreach ($tpls as $t): ?>
        <option value="<?= (int) $t['id'] ?>"<?= (int) $t['id'] === (int) $v['template_id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
<?php endforeach; ?>
      </select></div>
      <?= f_input('doc_date', 'Date', $v['doc_date'], array('type' => 'date', 'required' => 1)) ?>
<?php if ($q): ?>
      <?= f_input('valid_until', 'Valid until', $v['valid_until'], array('type' => 'date', 'required' => 1)) ?>
<?php else: ?>
      <?= f_input('due_date', 'Due date', $v['due_date'], array('type' => 'date', 'required' => 1)) ?>
<?php endif; ?>
    </div>

    <?= sec('LINES') ?>
    <div class="tblwrap" style="margin-top:0"><table id="comLines"><thead><tr><th>Type</th><th>Description</th><th>HSN/SAC</th><th class="num">Qty</th><th>Unit</th><th class="num">Rate ₹</th><th class="num">Disc %</th><th class="num">GST %</th><th class="num">Amount</th><th></th></tr></thead>
      <tbody id="comBody"><?php foreach ($v['lines'] as $l) {
          echo com_line_row($l, $types, $gst_def);
      } ?></tbody></table>
      <div class="empty" id="comEmpty" style="padding:22px">No lines yet. Add boxes, materials, services or charges below.</div></div>
    <template id="comTpl-row"><?= com_line_row(null, $types, $gst_def) ?></template>
    <div class="tools" style="margin-top:10px">
<?php foreach ($types as $k => $name): ?>
      <button class="mini" type="button" data-add="<?= $k ?>">+ <?= e($name) ?></button>
<?php endforeach; ?>
    </div>

    <div class="box" id="boxPick" style="margin-top:14px">
      <h3>Add a box from the Box list</h3>
      <div class="form" style="grid-template-columns:2.2fr 1.2fr .8fr .8fr .8fr .7fr auto;align-items:end;gap:12px">
        <div class="f"><label>Box</label><select id="bpBox"><option value="">Choose a box…</option>
<?php $__last = '';
foreach (rows("SELECT b.id, b.code, b.name, b.def_w, b.def_h, b.def_d, c.name AS cat_name FROM boxes b JOIN box_categories c ON c.code = b.cat WHERE b.status = 'Live' ORDER BY c.sort_order, b.id") as $__b):
    if ($__b['cat_name'] !== $__last) {
        echo ($__last ? '</optgroup>' : '') . '<optgroup label="' . e($__b['cat_name']) . '">';
        $__last = $__b['cat_name'];
    } ?>
          <option value="<?= (int) $__b['id'] ?>" data-w="<?= (int) $__b['def_w'] ?>" data-h="<?= (int) $__b['def_h'] ?>" data-d="<?= (int) $__b['def_d'] ?>"><?= e($__b['code'] . ' · ' . $__b['name']) ?></option>
<?php endforeach; echo $__last ? '</optgroup>' : ''; ?>
        </select></div>
        <div class="f"><label>Specification</label><select id="bpTier"><?php foreach (box_tiers() as $__k => $__t): ?><option value="<?= e($__k) ?>"<?= $__k === box_default_tier() ? ' selected' : '' ?>><?= e($__t['name']) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label>Width mm</label><input type="number" id="bpW" min="1"></div>
        <div class="f"><label>Height mm</label><input type="number" id="bpH" min="1"></div>
        <div class="f"><label>Depth mm</label><input type="number" id="bpD" min="1"></div>
        <div class="f"><label>Qty</label><input type="number" id="bpQ" min="1" value="1"></div>
        <div class="f"><button class="btn ghost" type="button" id="bpAdd">Add box</button></div>
      </div>
      <p class="note" id="bpMsg" style="margin-top:8px">The rate comes from the box price list; the client's trade tier is put in as the line discount.</p>
    </div>

    <div class="grid2" style="margin-top:18px">
      <div>
        <div class="grid3">
          <div class="f"><label>Discount</label><select name="disc_name" id="comDpre"><option value="">Manual</option>
<?php foreach ($discs as $x): ?>
            <option value="<?= e($x['name']) ?>"<?= $x['name'] === $v['disc_name'] ? ' selected' : '' ?>><?= e($x['name'] . ' · ' . ($x['dtype'] === 'pct' ? qty($x['value']) . '%' : '₹' . qty($x['value']))) ?></option>
<?php endforeach; ?>
          </select></div>
          <?= f_select('disc_type', 'Type', array('pct' => '% of sub-total', 'flat' => 'Flat ₹'), $v['disc_type'], array('assoc' => 1, 'id' => 'comDtype')) ?>
          <?= f_input('disc_value', 'Value', qty($v['disc_value']), array('id' => 'comDv', 'attr' => 'inputmode="decimal"')) ?>
        </div>
        <div class="form" style="margin-top:12px">
          <div class="f full"><label>Payment terms</label><select name="terms_name" id="comTerms">
<?php foreach ($terms as $t): ?>
            <option value="<?= e($t['name']) ?>"<?= $t['name'] === $v['terms_name'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
<?php endforeach; ?>
          </select></div>
          <?= f_input('intro', 'Opening line', $v['intro'], array('full' => 1, 'maxlength' => 300, 'id' => 'comIntro')) ?>
          <?= f_area('terms', 'Terms (one per line)', $v['terms'], array('full' => 1, 'rows' => 5, 'maxlength' => 2000, 'id' => 'comTt')) ?>
          <?= f_area('notes', 'Notes', $v['notes'], array('full' => 1, 'rows' => 2, 'maxlength' => 600, 'id' => 'comNotes')) ?>
        </div>
      </div>
      <div class="box" id="comTot"></div>
    </div>
    <div class="flash err" id="comOver" style="margin-top:14px" hidden>The discount is above the <?= e(qty($max_disc)) ?>% limit set in Discounts.</div>
    <div class="mfoot" style="flex-wrap:wrap">
      <button class="btn ghost" type="submit" name="go" value="save">Save draft</button>
      <button class="btn ghost" type="submit" name="go" value="preview" formtarget="_blank">Preview / PDF</button>
<?php if ($q): ?>
      <button class="btn" type="submit" name="go" value="share" data-final>Submit to the client</button>
<?php else: ?>
      <button class="btn ghost" type="submit" name="go" value="gen" data-final>Generate</button>
      <button class="btn" type="submit" name="go" value="share" data-final>Generate and send</button>
<?php endif; ?>
    </div>
  </form>
</div>
<script>window.COM = <?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php include __DIR__ . '/includes/footer.php';
