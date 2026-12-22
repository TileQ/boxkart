<?php
/**
 * Boxkart · Job Work · Master
 * Tabs: Work type master, Material norms, Production routes, Stage master, Lead stage master, Lead source master,
 *       Follow-up owners, Quotation sources, Box catalogue, UOM & materials, Staff, Pick lists
 */
require __DIR__ . '/includes/init.php';

$tab = get('tab', 'wt');
$works = rows("SELECT w.*, (SELECT COUNT(*) FROM jw_work_type_materials m WHERE m.work_type_id = w.id) AS mats,
                      (SELECT COUNT(*) FROM jw_work_type_routes r WHERE r.work_type_id = w.id) AS stages,
                      (SELECT GROUP_CONCAT(s.name ORDER BY r.sort_order SEPARATOR ' → ') FROM jw_work_type_routes r JOIN jw_stages s ON s.id = r.stage_id WHERE r.work_type_id = w.id) AS route
                 FROM jw_work_types w ORDER BY w.code");
$stages = rows('SELECT * FROM jw_stages ORDER BY sort_order');
$active = 0;
$cats = array();
foreach ($works as $w) {
    if ($w['is_active']) {
        $active++;
    }
    $cats[$w['category']] = 1;
}
$edit = function ($type, $id, $label = 'Edit') {
    return '<a class="mini" href="master_form.php?type=' . $type . '&id=' . (int) $id . '">' . $label . '</a>';
};
$toggle = function ($type, $id, $on) {
    return post_button('master_action.php', array('do' => 'toggle', 'type' => $type, 'id' => $id), $on ? 'Disable' : 'Enable', 'mini' . ($on ? ' danger' : ' go'));
};
$add = array('wt' => array('work_type_form.php', '+ New Work Type'), 'norms' => array('work_type_form.php', '+ New Work Type'), 'routes' => array('work_type_form.php', '+ New Work Type'),
    'sources' => array('master_form.php?type=source', '+ New Lead Source'), 'owners' => array('master_form.php?type=person&role=owner', '+ New Owner'),
    'boxes' => array('master_form.php?type=box', '+ New Box'), 'materials' => array('master_form.php?type=material', '+ New Material'),
    'staff' => array('master_form.php?type=person', '+ New Staff'), 'lists' => array('master_form.php?type=lookup', '+ New List Entry'));
$btn = isset($add[$tab]) ? '<a class="btn" href="' . $add[$tab][0] . '">' . $add[$tab][1] . '</a>' : '';

$page = array('title' => 'Master', 'crumb' => 'Job Work Management', 'active' => 'master');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Master', 'The work type master is the spine: rate, UOM, material norm and production route all hang off it. Change it here and quotations, job cards and material requirements all follow.',
      search_box() . $btn) ?>
  <?= stats(array(array('Work types', count($works)), array('Active', $active), array('Production stages', count($stages)), array('Box models', (int) val('SELECT COUNT(*) FROM jw_boxes WHERE is_active = 1')), array('Categories', count($cats)))) ?>
  <?= tabs('master.php', array('wt' => 'Work type master', 'norms' => 'Material norms', 'routes' => 'Production routes', 'stages' => 'Stage master', 'lstages' => 'Lead stage master',
      'sources' => 'Lead source master', 'owners' => 'Follow-up owners', 'qsources' => 'Quotation sources', 'boxes' => 'Box catalogue', 'materials' => 'UOM & materials', 'staff' => 'Staff', 'lists' => 'Pick lists'), $tab) ?>
<?php
if ($tab === 'norms') {
    $out = array();
    foreach (rows('SELECT w.code, w.name, w.uom AS wuom, m.material, m.uom, m.norm FROM jw_work_type_materials m JOIN jw_work_types w ON w.id = m.work_type_id ORDER BY w.code, m.id') as $m) {
        $out[] = array(e($m['code']), e($m['name']), e($m['material']), e($m['uom']), qty($m['norm']), 'per 1 ' . e($m['wuom']));
    }
    echo tbl(array(array('t' => 'Code'), array('t' => 'Work Type'), array('t' => 'Material'), array('t' => 'UOM'), array('t' => 'Norm', 'n' => 1), array('t' => 'Basis')), $out);
    echo '<p class="note" style="margin-top:10px">Norms are edited on the work type: open it from the Work type master tab.</p>';
} elseif ($tab === 'routes') {
    $out = array();
    $hr = array();
    foreach ($works as $w) {
        $out[] = array(e($w['code']), e($w['name']), e($w['route']), (int) $w['stages'], (int) $w['tat_days'] . ' days');
        $hr[] = 'work_type_view.php?id=' . (int) $w['id'];
    }
    echo tbl(array(array('t' => 'Code'), array('t' => 'Work Type'), array('t' => 'Route', 'w' => 1), array('t' => 'Stages', 'n' => 1), array('t' => 'Std TAT')), $out, $hr);
} elseif ($tab === 'stages') {
    $out = array();
    foreach ($stages as $i => $s) {
        $out[] = array($i + 1, e($s['name']), e($s['default_resource']), e($s['uom']), $s['qc_gate'] ? pill('Mandatory') : '—', e($s['note']), $edit('stage', $s['id']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Stage'), array('t' => 'Default resource'), array('t' => 'Measured in'), array('t' => 'QC gate'), array('t' => 'Description', 'w' => 1), array('t' => 'Action')), $out);
} elseif ($tab === 'lstages') {
    $out = array();
    foreach (jw_lead_stages() as $x) {
        $out[] = array((int) $x['seq'], pill($x['name']), e($x['meaning']), e($x['entry_rule']), e($x['sla_text']) . ($x['sla_days'] !== null ? '<span class="sub">breach after ' . (int) $x['sla_days'] . ' day' . ($x['sla_days'] == 1 ? '' : 's') . '</span>' : ''),
            e($x['owner_role']), $edit('lstage', $x['id']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Stage'), array('t' => 'What it means', 'w' => 1), array('t' => 'Entry criteria', 'w' => 1), array('t' => 'SLA'), array('t' => 'Owner'), array('t' => 'Action')), $out);
} elseif ($tab === 'sources') {
    $out = array();
    $n = 0;
    foreach (rows("SELECT s.*, (SELECT COUNT(*) FROM jw_leads l WHERE l.source_id = s.id) AS leads,
                          (SELECT COUNT(*) FROM jw_leads l JOIN jw_lead_stages st ON st.id = l.stage_id WHERE l.source_id = s.id AND st.name = 'Won') AS won
                     FROM jw_lead_sources s ORDER BY s.name") as $s) {
        $out[] = array(++$n, e($s['name']), (int) $s['leads'], (int) $s['won'], $s['leads'] ? round($s['won'] / $s['leads'] * 100) . '%' : '—', pill($s['is_active'] ? 'Active' : 'Inactive'),
            $edit('source', $s['id']) . ' ' . $toggle('source', $s['id'], $s['is_active']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Source'), array('t' => 'Leads', 'n' => 1), array('t' => 'Won', 'n' => 1), array('t' => 'Conversion'), array('t' => 'Status'), array('t' => 'Action')), $out);
} elseif ($tab === 'owners') {
    $leads = jw_leads();
    $out = array();
    $n = 0;
    foreach (rows("SELECT * FROM jw_people WHERE role = 'owner' ORDER BY name") as $o) {
        $open = 0;
        $br = 0;
        foreach ($leads as $l) {
            if ((int) $l['owner_id'] === (int) $o['id']) {
                if (!$l['closed']) {
                    $open++;
                }
                if ($l['breach']) {
                    $br++;
                }
            }
        }
        $out[] = array(++$n, e($o['name']), $open, $br, pill($o['is_active'] ? 'Active' : 'Inactive'), $edit('person', $o['id']) . ' ' . $toggle('person', $o['id'], $o['is_active']));
    }
    echo tbl(array(array('t' => '#'), array('t' => 'Owner'), array('t' => 'Open leads', 'n' => 1), array('t' => 'SLA breaches', 'n' => 1), array('t' => 'Status'), array('t' => 'Action')), $out);
} elseif ($tab === 'qsources') {
    $out = array();
    foreach (jw_quote_sources() as $k => $t) {
        $out[] = array(jw_src_pill($k), e($t['who']), e($t['how']), e($t['use']), e($t['out']));
    }
    echo tbl(array(array('t' => 'Source'), array('t' => 'Who uses it'), array('t' => 'How it is priced', 'w' => 1), array('t' => 'Use when', 'w' => 1), array('t' => 'Produces', 'w' => 1)), $out);
} elseif ($tab === 'boxes') {
    $fin = rows("SELECT name, value FROM jw_lookups WHERE ltype = 'finish' ORDER BY sort_order");
    $cols = array(array('t' => 'Code'), array('t' => 'Box'), array('t' => 'Size (mm)'), array('t' => 'Priced as work type'));
    foreach ($fin as $f) {
        $cols[] = array('t' => (float) $f['value'] == 1.0 ? 'Base rate (' . $f['name'] . ')' : $f['name'], 'n' => 1);
    }
    $cols[] = array('t' => 'Status');
    $cols[] = array('t' => 'Action');
    $out = array();
    foreach (rows('SELECT b.*, w.name AS work FROM jw_boxes b LEFT JOIN jw_work_types w ON w.id = b.work_type_id ORDER BY b.code') as $b) {
        $r = array(e($b['code']), e($b['name']), e($b['dim']), e($b['work'] ? $b['work'] : '—'));
        foreach ($fin as $f) {
            $r[] = money(round($b['base_rate'] * (float) $f['value']));
        }
        $r[] = pill($b['is_active'] ? 'Active' : 'Inactive');
        $r[] = $edit('box', $b['id']) . ' ' . $toggle('box', $b['id'], $b['is_active']);
        $out[] = $r;
    }
    echo tbl($cols, $out);
    echo '<p class="note" style="margin-top:10px">The finish multipliers are in Pick lists → finish.</p>';
} elseif ($tab === 'materials') {
    $out = array();
    foreach (rows('SELECT * FROM jw_materials ORDER BY name') as $m) {
        $out[] = array(e($m['name']), e($m['mtype']), e($m['uom']), money($m['std_cost']), pill($m['is_active'] ? 'Active' : 'Inactive'), $edit('material', $m['id']) . ' ' . $toggle('material', $m['id'], $m['is_active']));
    }
    echo tbl(array(array('t' => 'Item'), array('t' => 'Type'), array('t' => 'UOM'), array('t' => 'Standard cost', 'n' => 1), array('t' => 'Status'), array('t' => 'Action')), $out);
} elseif ($tab === 'staff') {
    $labels = array('estimator' => 'Estimator', 'operator' => 'Operator / team', 'store' => 'Store (receives material)', 'dispatch' => 'Dispatch');
    $out = array();
    foreach (rows("SELECT * FROM jw_people WHERE role <> 'owner' ORDER BY role, name") as $p) {
        $out[] = array(e($p['name']), e(isset($labels[$p['role']]) ? $labels[$p['role']] : $p['role']), pill($p['is_active'] ? 'Active' : 'Inactive'), $edit('person', $p['id']) . ' ' . $toggle('person', $p['id'], $p['is_active']));
    }
    echo tbl(array(array('t' => 'Name'), array('t' => 'Used as'), array('t' => 'Status'), array('t' => 'Action')), $out);
    echo '<p class="note" style="margin-top:10px">These are the names the forms offer: estimators on a design upload, operators on a stage update, store keepers on a GRN and dispatchers on a challan.</p>';
} elseif ($tab === 'lists') {
    $labels = array('loss_reason' => 'Lead loss reason', 'hold_reason' => 'Job card hold reason', 'payment_terms' => 'Payment terms', 'payment_mode' => 'Payment mode', 'store_location' => 'Store location',
        'uom' => 'Unit of measure', 'wt_category' => 'Work type category', 'finish' => 'Box finish (value = rate multiplier)', 'cut_material' => 'Cutlist material', 'edge_band' => 'Edge band');
    $out = array();
    foreach (rows('SELECT * FROM jw_lookups ORDER BY ltype, sort_order, name') as $l) {
        $out[] = array(e(isset($labels[$l['ltype']]) ? $labels[$l['ltype']] : $l['ltype']), e($l['name']), e($l['value'] !== null && $l['value'] !== '' ? $l['value'] : '—'), $edit('lookup', $l['id']) . ' '
            . post_button('master_action.php', array('do' => 'delete', 'type' => 'lookup', 'id' => $l['id']), 'Remove', 'mini danger', 'Remove "' . $l['name'] . '" from the list? Records that already use it keep it.'));
    }
    echo tbl(array(array('t' => 'List'), array('t' => 'Entry'), array('t' => 'Value'), array('t' => 'Action')), $out);
} else {
    $out = array();
    $hr = array();
    foreach ($works as $w) {
        $out[] = array(e($w['code']), e($w['name']), e($w['category']), e($w['uom']), $w['std_rate'] > 0 ? money($w['std_rate']) : '—', $w['jw_rate'] > 0 ? money($w['jw_rate']) : '—', (int) $w['mats'],
            (int) $w['stages'] . ' stages', (int) $w['tat_days'] . ' d', pill($w['is_active'] ? 'Active' : 'Inactive'), '<a class="mini" href="work_type_form.php?id=' . (int) $w['id'] . '">Edit</a>');
        $hr[] = 'work_type_view.php?id=' . (int) $w['id'];
    }
    echo tbl(array(array('t' => 'Code'), array('t' => 'Work Type'), array('t' => 'Category'), array('t' => 'UOM'), array('t' => 'Standard rate', 'n' => 1), array('t' => 'Job-work rate', 'n' => 1), array('t' => 'Materials', 'n' => 1),
        array('t' => 'Route'), array('t' => 'TAT'), array('t' => 'Status'), array('t' => 'Action')), $out, $hr);
}
?>
  <div class="callout"><b>Old quotations keep their rate.</b> Each quotation line saves the rate it was priced at, so changing a job-work rate here never changes a quotation the client has already seen.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
