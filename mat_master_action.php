<?php
/** Boxkart · Material master · save rates, one material, a multiplier, a merge */
require __DIR__ . '/includes/init.php';
csrf_check();
if (!is_post() || !mat_ready()) {
    redirect('mat_master.php');
}
if ($USER['role'] !== 'super_admin') {
    flash('err', 'Only the super admin can change material rates.');
    redirect('mat_master.php');
}
$do = post('do');
$id = (int) post('id');
$back = 'mat_master.php' . ($id ? '?id=' . $id : (post('cat') !== '' ? '?cat=' . urlencode(post('cat')) : ''));
$tell = function ($n) {
    $p = array();
    if ($n['cost']) { $p[] = $n['cost'] . ' costing sheet line' . ($n['cost'] === 1 ? '' : 's'); }
    if ($n['lib']) { $p[] = $n['lib'] . ' Material library rate' . ($n['lib'] === 1 ? '' : 's'); }
    if ($n['jw']) { $p[] = $n['jw'] . ' Job work material' . ($n['jw'] === 1 ? '' : 's'); }
    return $p ? ' Also changed: ' . implode(', ', $p) . '.' : '';
};

if ($do === 'ask_ok' || $do === 'ask_no' || $do === 'ask_all') {
    if (!mat_asks_ready()) {
        redirect('mat_master.php');
    }
    $ids = $do === 'ask_all' ? array_map(function ($a) { return (int) $a['id']; }, mat_asks_pending()) : array((int) post('ask'));
    $n = 0;
    $cost = 0;
    foreach ($ids as $aid) {
        list($ok, $c) = mat_ask_decide($aid, $do !== 'ask_no');
        $n += $ok ? 1 : 0;
        $cost += $c;
    }
    if (!$n) {
        flash('err', 'That request was already decided.');
        redirect('mat_master.php');
    }
    if ($do === 'ask_no') {
        flash('ok', 'Rejected. The master keeps its rate.');
        redirect('mat_master.php');
    }
    if ($cost) {
        // the box prices follow: the price list is recalculated straight away
        flash('ok', $n . ' new rate' . ($n === 1 ? '' : 's') . ' approved. ' . $cost . ' costing sheet line' . ($cost === 1 ? '' : 's') . ' changed; the box prices are being recalculated now. Keep this page open until it finishes.');
        redirect('box_rates.php?auto=1#recalc');
    }
    flash('ok', $n . ' new rate' . ($n === 1 ? '' : 's') . ' approved. No box price uses ' . ($n === 1 ? 'this material' : 'these materials') . '.');
    redirect('mat_master.php');
}
if ($do === 'rates') {
    $in = isset($_POST['rate']) && is_array($_POST['rate']) ? $_POST['rate'] : array();
    $n = 0;
    $tot = array('cost' => 0, 'lib' => 0, 'jw' => 0);
    foreach ($in as $mid => $v) {
        if ($v === '' || !is_numeric($v)) {
            $v = 0;
        }
        $cur = val('SELECT buy_rate FROM mat_master WHERE id = ?', array((int) $mid));
        if ($cur === null || $cur === false || abs((float) $v - (float) $cur) <= 0.004) {
            continue;
        }
        $r = mat_set_rate((int) $mid, (float) $v, 'manual', 'Material master');
        if ($r) {
            $n++;
            foreach ($r as $k => $x) {
                $tot[$k] += $x;
            }
        }
    }
    flash('ok', ($n ? $n . ' rate' . ($n === 1 ? '' : 's') . ' changed.' : 'Nothing was changed.') . $tell($tot) . ($tot['cost'] ? ' Recalculate the box prices in Costing and rates.' : ''));
    redirect($back);
}
if ($do === 'add') {
    $name = trim(post('name'));
    if (mb_strlen($name) < 2) {
        flash('err', 'Give the material a name.');
        redirect($back);
    }
    if (val('SELECT id FROM mat_master WHERE name = ?', array($name))) {
        flash('err', '"' . $name . '" is already in the master.');
        redirect($back);
    }
    $nid = mat_add($name, post('cat'), post('unit'), num(post('rate')), 'Added in the Material master');
    log_activity('Material added', $name);
    flash('ok', $name . ' added to the master.');
    redirect('mat_master.php?id=' . $nid);
}
$m = row('SELECT * FROM mat_master WHERE id = ?', array($id));
if (!$m) {
    flash('err', 'That material is no longer in the master.');
    redirect('mat_master.php');
}
if ($do === 'save') {
    $name = trim(post('name'));
    $cats = mat_cats();
    if (mb_strlen($name) < 2) {
        flash('err', 'Give the material a name.');
        redirect($back);
    }
    update('mat_master', array('name' => mb_substr($name, 0, 160), 'cat' => isset($cats[post('cat')]) ? post('cat') : $m['cat'], 'is_active' => post('is_active') === '0' ? 0 : 1, 'note' => mb_substr(post('note'), 0, 200)), 'id = ?', array($id));
    $r = is_numeric(post('rate')) ? mat_set_rate($id, (float) post('rate'), 'manual', 'Material master') : null;
    flash('ok', 'Saved.' . ($r ? $tell($r) . ($r['cost'] ? ' Recalculate the box prices in Costing and rates.' : '') : ''));
    redirect($back);
}
if ($do === 'uselast') {
    $lb = mat_last_buy($id);
    if (!$lb) {
        flash('err', 'No purchase with a rate is recorded for this material.');
        redirect($back);
    }
    $r = mat_set_rate($id, $lb['rate'], 'purchase', 'Purchase of ' . $lb['date'] . ($lb['party'] !== '' ? ' from ' . $lb['party'] : ''));
    flash('ok', 'The rate is now ' . money($lb['rate']) . ', from the last purchase.' . ($r ? $tell($r) . ($r['cost'] ? ' Recalculate the box prices in Costing and rates.' : '') : ''));
    redirect($back);
}
if ($do === 'factor') {
    $K = mat_kinds();
    $kind = post('kind');
    $f = (float) post('factor');
    if (!isset($K[$kind]) || $f <= 0 || $f > 100000) {
        flash('err', 'Enter a multiplier above 0.');
        redirect($back);
    }
    q('UPDATE ' . $K[$kind]['t'] . ' SET mat_factor = ? WHERE id = ? AND material_id = ?', array($f, (int) post('lid'), $id));
    $r = mat_push($id);
    log_activity('Material multiplier changed', $m['code'], $K[$kind]['name'] . ' × ' . $f);
    flash('ok', 'Multiplier saved.' . $tell($r) . ($r['cost'] ? ' Recalculate the box prices in Costing and rates.' : ''));
    redirect($back);
}
if ($do === 'merge') {
    $into = (int) post('into');
    $err = mat_merge($id, $into);
    if ($err !== '') {
        flash('err', $err);
        redirect($back);
    }
    flash('ok', $m['name'] . ' is merged. Its uses now follow this material\'s rate.');
    redirect('mat_master.php?id=' . $into);
}
if ($do === 'del') {
    if (mat_links($id)) {
        flash('err', 'This material is still used. Merge it into another one instead.');
        redirect($back);
    }
    q('DELETE FROM mat_master WHERE id = ?', array($id));
    q('DELETE FROM mat_rate_log WHERE material_id = ?', array($id));
    log_activity('Material removed from the master', $m['code'], $m['name']);
    flash('ok', $m['name'] . ' removed from the master.');
    redirect('mat_master.php');
}
redirect($back);
