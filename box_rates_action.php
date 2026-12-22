<?php
/** Boxkart · Costing and rates · save the rates; give the engine its data; take the recalculated prices */
require __DIR__ . '/includes/init.php';

if ($USER['role'] !== 'super_admin') {
    if (is_post() || get('do')) {
        http_response_code(403);
    }
    flash('err', 'Only the super admin can change rates and prices.');
    redirect('box_rates.php');
}
$do = is_post() ? post('do') : get('do');

/** Put a value at a dotted path inside a nested array (keys such as bwr|18 stay whole). */
function rate_set(&$a, $path, $v)
{
    engine_path_set($a, $path, $v);
}

if ($do === 'data') {
    // what the engine needs: the costing sheet, the rate card, and the list of prices to work out
    $cost = array('mode' => setting('price_mode', 'cost') === 'rate' ? 'rate' : 'cost', 'legs' => setting('cost_legs', 'box') === 'hw' ? 'hw' : 'box');
    $rate = array();
    foreach (rows('SELECT src, rpath, rate FROM cost_rates') as $r) {
        if ($r['src'] === 'cost') {
            rate_set($cost, $r['rpath'], (float) $r['rate']);
        } else {
            rate_set($rate, $r['rpath'], (float) $r['rate']);
        }
    }
    $list = array();
    $only = array_filter(array_map('intval', explode(',', (string) get('box'))));
    foreach (rows('SELECT b.code, p.tier, p.w, p.h, p.d FROM box_prices p JOIN boxes b ON b.id = p.box_id WHERE p.raw IS NOT NULL' . ($only ? ' AND b.id IN (' . implode(',', $only) . ')' : '') . ' ORDER BY b.code, p.tier, p.w, p.h, p.d') as $r) {
        $list[$r['code']][$r['tier']][] = array((int) $r['w'], (int) $r['h'], (int) $r['d']);
    }
    header('Content-Type: application/json');
    $out = array('cost' => $cost, 'rate' => $rate, 'boxes' => $list, 'cat' => engine_catalog());
    if (get('store') !== '') {
        $out['store'] = pairs('SELECT k, data FROM engine_store');
    }
    echo json_encode($out);
    exit;
}
if (!is_post()) {
    redirect('box_rates.php');
}
if ($do === 'cost_sync') {
    // Cost management in the Box builder saved the costing sheet: every figure that has a row in the rates table is stored there
    header('Content-Type: application/json');
    $j = json_decode((string) post('data'), true);
    if (!is_array($j) || !isset($j['board']) || !isset($j['prod'])) {
        echo json_encode(array('ok' => false, 'msg' => 'The costing was not readable.'));
        exit;
    }
    $n = 0;
    foreach (rows("SELECT id, rpath, rate, label FROM cost_rates WHERE src = 'cost'") as $r) {
        $bar = strpos($r['rpath'], '|');
        if ($bar !== false) {
            $cut = strrpos(substr($r['rpath'], 0, $bar), '.');
            $p = $cut === false ? array($r['rpath']) : array_merge(explode('.', substr($r['rpath'], 0, $cut)), array(substr($r['rpath'], $cut + 1)));
        } else {
            $p = explode('.', $r['rpath']);
        }
        $v = $j;
        foreach ($p as $k) {
            if (!is_array($v) || !array_key_exists($k, $v)) {
                $v = null;
                break;
            }
            $v = $v[$k];
        }
        if (!is_numeric($v)) {
            continue;
        }
        $v = max(0, min(10000000, round((float) $v, 2)));
        if (abs($v - $r['rate']) > 0.004) {
            q('UPDATE cost_rates SET rate = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($v, $USER['name'], $r['id']));
            log_activity('Rate changed', $r['label'], qty($r['rate']) . ' to ' . qty($v) . ' (Box builder)');
            $n++;
        }
    }
    $added = engine_mats_cost_rows($j, $USER['name']);
    if ($added) {
        log_activity('Material cost lines added', 'Materials & brands', $added . ' line' . ($added === 1 ? '' : 's'));
        $n += $added;
    }
    mat_after_save('cost');
    $legs = isset($j['legs']) && $j['legs'] === 'hw' ? 'hw' : 'box';
    if ($legs !== setting('cost_legs', 'box')) {
        save_setting('cost_legs', $legs);
        log_activity('Legs rule changed', $legs === 'hw' ? 'Legs only when Boxkart supplies the hardware' : 'A leg set comes with every box');
        $n++;
    }
    $mode = isset($j['mode']) && $j['mode'] === 'rate' ? 'rate' : 'cost';
    if ($mode !== setting('price_mode', 'cost')) {
        save_setting('price_mode', $mode);
        log_activity('Price mode changed', $mode === 'rate' ? 'Rate card' : 'Cost sheet');
        $n++;
    }
    if ($n) {
        save_setting('rates_changed_at', date('Y-m-d H:i:s'));
    }
    echo json_encode(array('ok' => true, 'n' => $n));
    exit;
}
if ($do === 'save') {
    $in = isset($_POST['rate']) && is_array($_POST['rate']) ? $_POST['rate'] : array();
    $n = 0;
    foreach (rows('SELECT id, rate, label FROM cost_rates') as $r) {
        if (!isset($in[$r['id']]) || !is_numeric($in[$r['id']])) {
            continue;
        }
        $v = max(0, min(10000000, round((float) $in[$r['id']], 2)));
        if (abs($v - $r['rate']) > 0.004) {
            q('UPDATE cost_rates SET rate = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($v, $USER['name'], $r['id']));
            log_activity('Rate changed', $r['label'], qty($r['rate']) . ' to ' . qty($v));
            $n++;
        }
    }
    mat_after_save('cost');
    $mode = post('price_mode') === 'rate' ? 'rate' : 'cost';
    if ($mode !== setting('price_mode', 'cost')) {
        save_setting('price_mode', $mode);
        log_activity('Price mode changed', $mode === 'rate' ? 'Rate card' : 'Cost sheet');
        $n++;
    }
    if ($n) {
        save_setting('rates_changed_at', date('Y-m-d H:i:s'));
        flash('ok', $n . ' change' . ($n === 1 ? '' : 's') . ' saved. Now press Recalculate box prices so the box prices follow.');
        redirect('box_rates.php#recalc');
    }
    flash('warn', 'Nothing was changed.');
    redirect('box_rates.php');
}
if ($do === 'prices') {
    // one chunk of recalculated prices: [code, tier, w, h, d, raw, cost, d_dado, d_screw, d_glue, d_cam, d_rails, shelves, d_shelf, d_dr1, d_drn]
    $rowsIn = json_decode((string) post('rows'), true);
    header('Content-Type: application/json');
    if (!is_array($rowsIn) || count($rowsIn) > 2000) {
        echo json_encode(array('ok' => false, 'msg' => 'Bad data'));
        exit;
    }
    $ids = pairs('SELECT code, id FROM boxes');
    $n = 0;
    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare('UPDATE box_prices SET raw = ?, sell = ?, cost = ?, d_dado = ?, d_screw = ?, d_glue = ?, d_cam = ?, d_rails = ?, shelves = ?, d_shelf = ?, d_dr1 = ?, d_drn = ? WHERE box_id = ? AND tier = ? AND w = ? AND h = ? AND d = ? AND raw IS NOT NULL');
    foreach ($rowsIn as $r) {
        if (!is_array($r) || count($r) < 16 || !isset($ids[$r[0]]) || !is_numeric($r[5]) || $r[5] <= 0 || $r[5] > 100000000) {
            continue;
        }
        $raw = round((float) $r[5], 2);
        $f = function ($i) use ($r) {
            return is_numeric($r[$i]) ? max(-10000000, min(10000000, round((float) $r[$i], 2))) : 0;
        };
        $st->execute(array($raw, max(10, round($raw / 10) * 10), max(0, round($f(6))), $f(7), $f(8), $f(9), $f(10), $f(11), max(0, min(20, (int) $r[12])), $f(13), $f(14), $f(15), $ids[$r[0]], (string) $r[1], (int) $r[2], (int) $r[3], (int) $r[4]));
        $n++;
    }
    $pdo->commit();
    echo json_encode(array('ok' => true, 'n' => $n));
    exit;
}
if ($do === 'done') {
    save_setting('prices_calc_at', date('Y-m-d H:i:s'));
    log_activity('Box prices recalculated', (int) post('n') . ' prices');
    header('Content-Type: application/json');
    echo json_encode(array('ok' => true));
    exit;
}
redirect('box_rates.php');
