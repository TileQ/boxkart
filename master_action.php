<?php
/**
 * Boxkart · Job Work · Master · every save for the masters
 *   do = worktype   create or edit a work type with its route and material norm
 *   do = save       the small masters (stage, lead stage, source, person, box, material, pick list)
 *   do = toggle     enable / disable a source, person, box or material
 *   do = delete     remove a pick-list entry
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('master.php');
}
$do = post('do');
$id = (int) post('id');
$type = post('type');
$pdo = db();
$tabs = array('stage' => 'stages', 'lstage' => 'lstages', 'source' => 'sources', 'person' => 'staff', 'box' => 'boxes', 'material' => 'materials', 'lookup' => 'lists');

// ---------- work type ----------
if ($do === 'worktype') {
    $back = 'work_type_form.php' . ($id ? '?id=' . $id : '');
    $name = mb_substr(post('name'), 0, 120);
    if ($name === '') {
        flash('err', 'Enter the work type name.');
        redirect($back);
    }
    if (val('SELECT COUNT(*) FROM jw_work_types WHERE name = ? AND id <> ?', array($name, $id))) {
        flash('err', 'A work type named "' . $name . '" already exists.');
        redirect($back);
    }
    $uom = in_array(post('uom'), array('Sft', 'Nos', 'Rft', 'Sheet', 'Kg'), true) ? post('uom') : 'Nos';
    $cat = in_array(post('category'), lookup('wt_category'), true) ? post('category') : 'Misc';
    $data = array('name' => $name, 'category' => $cat, 'uom' => $uom, 'std_rate' => max(0, num(post('std_rate'))), 'jw_rate' => max(0, num(post('jw_rate'))),
        'tat_days' => max(1, (int) post('tat_days')), 'is_active' => post('is_active') === '0' ? 0 : 1);
    // the route: the chosen stages in master sequence; every QC gate is always in
    $chosen = isset($_POST['stages']) && is_array($_POST['stages']) ? array_map('intval', $_POST['stages']) : array();
    $route = array();
    foreach (rows('SELECT id, qc_gate FROM jw_stages ORDER BY sort_order') as $s) {
        if ($s['qc_gate'] || in_array((int) $s['id'], $chosen, true)) {
            $route[] = (int) $s['id'];
        }
    }
    $uoms = lookup('uom');
    $norms = array();
    $mats = isset($_POST['mat']) && is_array($_POST['mat']) ? $_POST['mat'] : array();
    foreach ($mats as $i => $m) {
        $m = trim((string) $m);
        $n = isset($_POST['norm'][$i]) ? num($_POST['norm'][$i]) : 0;
        if ($m === '' || $n <= 0) {
            continue;
        }
        $norms[] = array('material' => mb_substr($m, 0, 120), 'uom' => isset($_POST['muom'][$i]) && in_array($_POST['muom'][$i], $uoms, true) ? $_POST['muom'][$i] : 'Nos', 'norm' => $n);
    }
    $pdo->beginTransaction();
    try {
        if ($id) {
            update('jw_work_types', $data, 'id = ?', array($id));
        } else {
            $data['code'] = next_no('worktype');
            $id = insert('jw_work_types', $data);
        }
        q('DELETE FROM jw_work_type_routes WHERE work_type_id = ?', array($id));
        foreach ($route as $n => $sid) {
            insert('jw_work_type_routes', array('work_type_id' => $id, 'stage_id' => $sid, 'sort_order' => $n + 1));
        }
        q('DELETE FROM jw_work_type_materials WHERE work_type_id = ?', array($id));
        foreach ($norms as $nm) {
            $nm['work_type_id'] = $id;
            insert('jw_work_type_materials', $nm);
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Work type saved', $name, count($route) . ' stages');
    flash('ok', 'Work type "' . $name . '" saved with ' . count($route) . ' stages.');
    redirect('work_type_view.php?id=' . $id);
}

if (!isset($tabs[$type])) {
    redirect('master.php');
}
$back_list = 'master.php?tab=' . $tabs[$type];
$tables = array('source' => 'jw_lead_sources', 'person' => 'jw_people', 'box' => 'jw_boxes', 'material' => 'jw_materials', 'lookup' => 'jw_lookups');

// ---------- enable / disable ----------
if ($do === 'toggle' && isset($tables[$type]) && $type !== 'lookup') {
    q('UPDATE `' . $tables[$type] . '` SET is_active = 1 - is_active WHERE id = ?', array($id));
    if ($type === 'person' && val("SELECT role FROM jw_people WHERE id = ?", array($id)) === 'owner') {
        $back_list = 'master.php?tab=owners';
    }
    flash('ok', 'Saved.');
    redirect($back_list);
}
// ---------- remove a pick-list entry ----------
if ($do === 'delete' && $type === 'lookup') {
    $l = row('SELECT * FROM jw_lookups WHERE id = ?', array($id));
    if ($l && val('SELECT COUNT(*) FROM jw_lookups WHERE ltype = ?', array($l['ltype'])) <= 1) {
        flash('err', 'A list needs at least one entry.');
    } elseif ($l) {
        q('DELETE FROM jw_lookups WHERE id = ?', array($id));
        flash('ok', '"' . $l['name'] . '" removed from the list.');
    }
    redirect($back_list);
}
if ($do !== 'save') {
    redirect($back_list);
}

// ---------- the small masters ----------
$form = 'master_form.php?type=' . $type . ($id ? '&id=' . $id : '');
$name = post('name');
try {
    if ($type === 'stage') {
        update('jw_stages', array('default_resource' => mb_substr(post('default_resource'), 0, 100), 'uom' => in_array(post('uom'), lookup('uom'), true) ? post('uom') : 'Nos', 'note' => mb_substr(post('note'), 0, 250)), 'id = ?', array($id));
    } elseif ($type === 'lstage') {
        $sla = post('sla_days');
        update('jw_lead_stages', array('entry_rule' => mb_substr(post('entry_rule'), 0, 250), 'exit_action' => mb_substr(post('exit_action'), 0, 250), 'sla_text' => mb_substr(post('sla_text'), 0, 80),
            'sla_days' => $sla === '' ? null : max(0, (int) $sla), 'win_pct' => max(0, min(100, (int) post('win_pct'))), 'owner_role' => mb_substr(post('owner_role'), 0, 60), 'need_label' => mb_substr(post('need_label'), 0, 120), 'meaning' => mb_substr(post('meaning'), 0, 250)), 'id = ?', array($id));
    } else {
        if ($name === '') {
            flash('err', 'Enter the name.');
            redirect($form);
        }
        if ($type === 'source') {
            $data = array('name' => mb_substr($name, 0, 80));
        } elseif ($type === 'person') {
            $role = in_array(post('role'), array('owner', 'estimator', 'operator', 'store', 'dispatch'), true) ? post('role') : 'operator';
            $data = array('name' => mb_substr($name, 0, 80), 'role' => $role);
            if ($role === 'owner') {
                $back_list = 'master.php?tab=owners';
            }
        } elseif ($type === 'box') {
            $data = array('name' => mb_substr($name, 0, 120), 'dim' => mb_substr(post('dim'), 0, 60), 'work_type_id' => (int) post('work_type_id') ?: null, 'base_rate' => max(0, num(post('base_rate'))));
            if (!$id) {
                $data['code'] = next_no('box');
            }
        } elseif ($type === 'material') {
            $data = array('name' => mb_substr($name, 0, 120), 'mtype' => mb_substr(post('mtype'), 0, 40), 'uom' => in_array(post('uom'), lookup('uom'), true) ? post('uom') : 'Nos', 'std_cost' => max(0, num(post('std_cost'))));
        } else {
            $data = array('ltype' => preg_replace('/[^a-z_]/', '', post('ltype')), 'name' => mb_substr($name, 0, 80), 'value' => post('value') === '' ? null : mb_substr(post('value'), 0, 40), 'sort_order' => max(0, (int) post('sort_order')));
            if ($data['ltype'] === 'finish' && (!is_numeric($data['value']) || $data['value'] <= 0)) {
                flash('err', 'A box finish needs a rate multiplier, for example 1.35.');
                redirect($form);
            }
        }
        if ($id) {
            update($tables[$type], $data, 'id = ?', array($id));
        } else {
            insert($tables[$type], $data);
        }
        if ($type === 'material') {
            mat_after_save('jw');
        }
    }
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {
        flash('err', '"' . $name . '" is already in the list.');
        redirect($form);
    }
    throw $ex;
}
log_activity('Master saved', $type, $name);
flash('ok', 'Saved.');
redirect($back_list);
