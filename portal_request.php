<?php
/** Boxkart · client portal · send a requirement: a panel list, a drawing, a room to plan, or a site measurement */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
$ways = array('cutlist' => array('Cutlist Pro', 'Attach your panel list (Excel, PDF or photo). We cut, edge-band and quote by the panel.'), 'drawing' => array('Drawing Upload', 'Attach the drawing. We work out the boxes and send a quotation.'),
    'room' => array('Room Planner', 'Give the room sizes and what you want in it. We plan the boxes and quote.'), 'm2d' => array('M2D Project', 'We visit the site to measure, then design, make and deliver. Say when we can visit.'));
foreach ($ways as $k => $w) {
    if (!see('ch_' . $k)) {
        unset($ways[$k]);
    }
}
$ch = isset($ways[get('ch')]) ? get('ch') : key($ways);
portal_head('Send a requirement', 'portal_request.php');
?>
<h2>Send a requirement</h2><p class="lead">For work that is not a standard box. Boxkart studies it, prices it and sends it back to you as an order to approve.</p>
<?php if (!$ways): ?><div class="empty" style="margin-top:18px">This is not open at the moment. Please call Boxkart.</div><?php else: ?>
<div class="chips" style="margin-top:16px"><?php foreach ($ways as $k => $w): ?><a class="chip <?= $k === $ch ? 'on' : '' ?>" href="portal_request.php?ch=<?= $k ?>"><?= e($w[0]) ?></a><?php endforeach; ?></div>
<form method="post" action="portal_action.php" enctype="multipart/form-data" class="box" style="margin-top:16px;max-width:820px"><?= csrf_field() ?><input type="hidden" name="do" value="request"><input type="hidden" name="channel" value="<?= e($ch) ?>">
  <h3><?= e($ways[$ch][0]) ?></h3><p class="note" style="margin:0 0 14px"><?= e($ways[$ch][1]) ?></p>
  <div class="form"><?= f_input('title', 'Project name', '', array('required' => 1, 'maxlength' => 150, 'placeholder' => 'Wardrobes · Green Park villa')) ?><?= f_input('need_by', $ch === 'm2d' ? 'Visit us on or after' : 'Needed by', '', array('type' => 'date', 'min' => today())) ?>
    <?= f_input('site_address', 'Site address', $C['address'], array('required' => 1, 'maxlength' => 255, 'full' => 1)) ?>
    <?= f_area('note', 'What you need', '', array('required' => 1, 'maxlength' => 500, 'full' => 1, 'rows' => 4, 'placeholder' => $ch === 'room' ? 'Room 3.2 m × 2.8 m, L-shaped kitchen, hob on the long wall…' : 'Material, finish, quantity, anything special')) ?>
  </div>
  <?= sec('MATERIAL SPECIFICATION') ?>
  <div class="form"><div class="f"><label>Specification</label><select name="spec_mode" id="specMode"><option value="">Decide later with Boxkart</option><option value="preset">Use a Boxkart specification</option><option value="own">My own material specification</option></select></div>
    <div class="f" data-spec="preset" hidden><label>Boxkart specification</label><select name="spec_tier"><?php foreach (box_tiers() as $__k => $__t): ?><option value="<?= e($__k) ?>"<?= $__k === box_default_tier() ? ' selected' : '' ?>><?= e($__t['name'] . ' · ' . $__t['box_mat']) ?></option><?php endforeach; ?></select></div>
<?php foreach (spec_fields() as $__k => $__l): ?><div class="f" data-spec="own" hidden><label><?= e($__l) ?></label><input name="spec_<?= $__k ?>" maxlength="160"></div><?php endforeach; ?>
  </div>
  <div class="form" style="margin-top:16px">
    <div class="f full"><label>Files (up to 5; PDF, JPG, PNG, XLSX, CSV, DWG, DXF; <?= (int) UPLOAD_MAX_MB ?> MB each)</label><input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.csv,.dwg,.dxf"></div></div>
  <div class="mfoot"><a class="btn ghost" href="portal.php">Cancel</a><button class="btn" type="submit">Send to Boxkart</button></div></form>
<script>var sm = document.getElementById('specMode'); if (sm) sm.addEventListener('change', function () { document.querySelectorAll('[data-spec]').forEach(function (e) { e.hidden = e.dataset.spec !== sm.value; }); });</script>
<?php endif;
portal_foot();
