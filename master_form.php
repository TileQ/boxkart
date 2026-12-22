<?php
/**
 * Boxkart · Job Work · Master · the small master forms
 *   ?type=stage     production stage (edit)          ?type=lstage    lead stage rule (edit)
 *   ?type=source    lead source (new / edit)         ?type=person    owner or staff (new / edit)
 *   ?type=box       box catalogue (new / edit)       ?type=material  material (new / edit)
 *   ?type=lookup    pick-list entry (new / edit)
 */
require __DIR__ . '/includes/init.php';

$type = get('type');
$id = (int) get('id');
$tables = array('stage' => 'jw_stages', 'lstage' => 'jw_lead_stages', 'source' => 'jw_lead_sources', 'person' => 'jw_people', 'box' => 'jw_boxes', 'material' => 'jw_materials', 'lookup' => 'jw_lookups');
$tabs = array('stage' => 'stages', 'lstage' => 'lstages', 'source' => 'sources', 'person' => 'staff', 'box' => 'boxes', 'material' => 'materials', 'lookup' => 'lists');
if (!isset($tables[$type])) {
    redirect('master.php');
}
$r = $id ? row('SELECT * FROM `' . $tables[$type] . '` WHERE id = ?', array($id)) : null;
if (($id && !$r) || (!$id && in_array($type, array('stage', 'lstage'), true))) {
    flash('err', 'That record was not found.');
    redirect('master.php?tab=' . $tabs[$type]);
}
$v = function ($k, $def = '') use ($r) {
    return $r ? $r[$k] : $def;
};
$back = 'master.php?tab=' . $tabs[$type];
if ($type === 'person' && ($v('role', get('role')) === 'owner')) {
    $back = 'master.php?tab=owners';
}
$title = '';
$note = '';
$fields = '';

if ($type === 'stage') {
    $title = 'Edit stage · ' . $r['name'];
    $note = 'The stage name and its place in the sequence are fixed by the flow. The resource, the unit and the description can change.';
    $fields = f_input('default_resource', 'Default resource', $r['default_resource'], array('maxlength' => 100, 'help' => 'Machine or team. Write "Team · Person" to put the person as the first operator.'))
        . f_select('uom', 'Measured in', lookup('uom'), $r['uom'])
        . f_area('note', 'What happens here', $r['note'], array('full' => 1, 'maxlength' => 250));
} elseif ($type === 'lstage') {
    $title = 'Edit lead stage · ' . $r['name'];
    $note = 'Stage names are fixed by the flow. What you control is the entry rule, the SLA and who owns it.';
    $fields = f_input('entry_rule', 'Entry criteria', $r['entry_rule'], array('full' => 1, 'maxlength' => 250))
        . f_input('exit_action', 'Exit action', $r['exit_action'], array('full' => 1, 'maxlength' => 250))
        . f_input('sla_text', 'SLA (the words shown)', $r['sla_text'], array('maxlength' => 80))
        . f_input('sla_days', 'SLA in days (a lead is in breach after this)', $r['sla_days'], array('type' => 'number', 'min' => 0, 'help' => 'Leave empty for no SLA.'))
        . f_input('win_pct', 'Chance of winning % (for the Lead desk forecast and score)', isset($r['win_pct']) ? (int) $r['win_pct'] : 0, array('type' => 'number', 'min' => 0))
        . f_input('owner_role', 'Owner', $r['owner_role'], array('maxlength' => 60))
        . f_input('need_label', 'Asked when a lead enters this stage', $r['need_label'], array('maxlength' => 120))
        . f_area('meaning', 'What it means', $r['meaning'], array('full' => 1, 'maxlength' => 250));
} elseif ($type === 'source') {
    $title = $r ? 'Edit lead source' : 'New lead source';
    $note = 'Sources are a master so the funnel and conversion report stay comparable — free text would fragment them.';
    $fields = f_input('name', 'Source name', $v('name'), array('full' => 1, 'required' => 1, 'placeholder' => 'Trade show', 'maxlength' => 80));
} elseif ($type === 'person') {
    $roles = array('owner' => 'Follow-up owner (leads)', 'estimator' => 'Estimator (design upload)', 'operator' => 'Operator / team (stage update)', 'store' => 'Store (receives material)', 'dispatch' => 'Dispatch (challan)');
    $title = $r ? 'Edit ' . $r['name'] : 'New person';
    $note = 'The same person can be added once for each job they do.';
    $fields = f_input('name', 'Name', $v('name'), array('required' => 1, 'maxlength' => 80))
        . f_select('role', 'Used as', $roles, $v('role', get('role', 'operator')), array('assoc' => 1));
} elseif ($type === 'box') {
    $title = $r ? 'Edit ' . $r['code'] : 'New box';
    $note = 'The base rate is for the finish with multiplier 1. The other finishes multiply it.';
    $fields = f_input('name', 'Box name', $v('name'), array('required' => 1, 'maxlength' => 120, 'placeholder' => 'Base unit 600'))
        . f_input('dim', 'Size (mm)', $v('dim'), array('maxlength' => 60, 'placeholder' => '600 × 720 × 580'))
        . f_select('work_type_id', 'Priced as work type', pairs("SELECT id, name FROM jw_work_types WHERE uom = 'Nos' ORDER BY code"), $v('work_type_id'), array('assoc' => 1, 'required' => 1))
        . f_input('base_rate', 'Base rate (₹)', $r ? qty($r['base_rate']) : '', array('type' => 'number', 'step' => 'any', 'min' => 0, 'required' => 1));
} elseif ($type === 'material') {
    $title = $r ? 'Edit material' : 'New material';
    $note = 'Materials are offered while typing on quotations, GRNs, challans and material norms.';
    $fields = f_input('name', 'Material', $v('name'), array('full' => 1, 'required' => 1, 'maxlength' => 120))
        . f_select('mtype', 'Type', array('Board', 'Laminate', 'Veneer', 'Hardware', 'Consumable', 'Other'), $v('mtype'))
        . f_select('uom', 'UOM', lookup('uom'), $v('uom', 'Sheet'))
        . f_input('std_cost', 'Standard cost (₹)', $r ? qty($r['std_cost']) : '', array('type' => 'number', 'step' => 'any', 'min' => 0));
} else {
    $lists = array('loss_reason' => 'Lead loss reason', 'hold_reason' => 'Job card hold reason', 'payment_terms' => 'Payment terms', 'payment_mode' => 'Payment mode', 'store_location' => 'Store location',
        'uom' => 'Unit of measure', 'wt_category' => 'Work type category', 'finish' => 'Box finish', 'cut_material' => 'Cutlist material', 'edge_band' => 'Edge band');
    $title = $r ? 'Edit list entry' : 'New list entry';
    $note = 'For a box finish, the value is the rate multiplier (for example 1.35).';
    $fields = f_select('ltype', 'List', $lists, $v('ltype'), array('assoc' => 1))
        . f_input('name', 'Entry', $v('name'), array('required' => 1, 'maxlength' => 80))
        . f_input('value', 'Value (only for box finish)', $v('value'), array('maxlength' => 40))
        . f_input('sort_order', 'Order in the list', $v('sort_order', 50), array('type' => 'number', 'min' => 0));
}
$page = array('title' => $title, 'crumb' => 'Job Work Management · Master', 'active' => 'master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head($title, $note) ?>
  <form method="post" action="master_action.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="save"><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="form"><?= $fields ?></div>
    <?= form_foot('Save', $back) ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
