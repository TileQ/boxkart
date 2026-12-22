<?php
/**
 * Boxkart · the Material master: one purchase rate for each material.
 * The costing sheet (cost_rates), the Material library (lib_item_options) and Job work materials (jw_materials)
 * each point at a master row (material_id, mat_factor). A rate changed in the master goes to all of them;
 * a rate changed in any of them goes to the master, and from there to the others.
 * linked rate = master rate × mat_factor.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function mat_cats()
{
    return array('board' => 'Boards', 'back' => 'Back sheets', 'lam' => 'Laminates and finishes', 'edge' => 'Edge bands',
        'hw' => 'Hardware', 'glass' => 'Glass', 'consum' => 'Consumables', 'other' => 'Other');
}

/** The three places that keep a rate: table, rate column, how to name a row. */
function mat_kinds()
{
    return array(
        'cost' => array('t' => 'cost_rates', 'col' => 'rate', 'name' => 'Costing sheet', 'page' => 'box_rates.php'),
        'lib'  => array('t' => 'lib_item_options', 'col' => 'buy_rate', 'name' => 'Material library', 'page' => 'library_rates.php'),
        'jw'   => array('t' => 'jw_materials', 'col' => 'std_cost', 'name' => 'Job work materials', 'page' => 'master.php'),
    );
}

function mat_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT material_id FROM jw_materials LIMIT 1');
            q('SELECT id FROM mat_master LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

function mat_unit_norm($u)
{
    $u = mb_strtolower(trim(preg_replace('/^per\s+/i', '', (string) $u)));
    $map = array('nos' => 'each', 'no' => 'each', 'piece' => 'each', 'pieces' => 'each', 'pc' => 'each', 'sheets' => 'sheet', 'metre' => 'm', 'meter' => 'm', 'sq.ft' => 'sq.ft', 'sqft' => 'sq.ft', 'pairs' => 'pair', 'sets' => 'set', 'rolls' => 'roll');
    return isset($map[$u]) ? $map[$u] : ($u === '' ? 'each' : $u);
}

function mat_next_code()
{
    $n = (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING(code, 4) AS UNSIGNED)), 0) FROM mat_master WHERE code LIKE 'MT-%'");
    return 'MT-' . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
}

function mat_add($name, $cat, $unit, $rate, $note = '')
{
    $cats = mat_cats();
    return insert('mat_master', array('code' => mat_next_code(), 'name' => mb_substr(trim($name), 0, 160), 'cat' => isset($cats[$cat]) ? $cat : 'other',
        'unit' => mb_substr(mat_unit_norm($unit), 0, 20), 'buy_rate' => round(max(0, (float) $rate), 2), 'note' => mb_substr($note, 0, 200)));
}

/** Every row that keeps a material rate and has no master row yet gets one. Returns how many were added. */
function mat_seed()
{
    if (!mat_ready()) {
        return 0;
    }
    $n = 0;
    $cc = array('board' => 'board', 'back' => 'back', 'lam' => 'lam', 'edge' => 'edge', 'hw' => 'hw', 'glass' => 'glass');
    foreach (rows("SELECT id, rpath, grp, label, unit, rate FROM cost_rates WHERE src = 'cost' AND material_id IS NULL ORDER BY seq, id") as $r) {
        $p = explode('.', $r['rpath']);
        if (!isset($cc[$p[0]])) {
            continue; // factory work, packing, overheads and margin are not materials
        }
        $nm = $r['label'];
        if ($p[0] === 'back' && stripos($nm, 'back') === false) {
            $nm .= ' (back sheet)';
        }
        $id = mat_add($nm, $cc[$p[0]], $r['unit'], $r['rate'], 'From the costing sheet');
        q('UPDATE cost_rates SET material_id = ?, mat_factor = 1 WHERE id = ?', array($id, $r['id']));
        $n++;
    }
    $lc = array('plywood' => 'board', 'mdf' => 'board', 'hdhmr' => 'board', 'mfc' => 'board', 'boilo' => 'board', 'laminate' => 'lam', 'innerlam' => 'lam', 'acrylic' => 'lam',
        'hinges' => 'hw', 'channels' => 'hw', 'acc' => 'hw');
    foreach (rows('SELECT o.id, o.label, o.buy_rate, i.cat, i.brand, i.name, i.unit FROM lib_item_options o JOIN lib_items i ON i.id = o.item_id WHERE o.material_id IS NULL ORDER BY i.sort_order, i.id, o.sort_order, o.id') as $r) {
        $id = mat_add(trim($r['brand'] . ' ' . $r['name'] . ', ' . $r['label'], ' ,'), isset($lc[$r['cat']]) ? $lc[$r['cat']] : 'other', $r['unit'], $r['buy_rate'], 'From the Material library');
        q('UPDATE lib_item_options SET material_id = ?, mat_factor = 1 WHERE id = ?', array($id, $r['id']));
        $n++;
    }
    $jc = array('board' => 'board', 'laminate' => 'lam', 'veneer' => 'lam', 'hardware' => 'hw', 'consumable' => 'consum', 'edge band' => 'edge', 'glass' => 'glass');
    foreach (rows('SELECT id, name, mtype, uom, std_cost FROM jw_materials WHERE material_id IS NULL ORDER BY id') as $r) {
        $k = mb_strtolower($r['mtype']);
        $id = mat_add($r['name'], isset($jc[$k]) ? $jc[$k] : 'other', $r['uom'], $r['std_cost'], 'From Job work materials');
        q('UPDATE jw_materials SET material_id = ?, mat_factor = 1 WHERE id = ?', array($id, $r['id']));
        $n++;
    }
    return $n;
}

/** Where a master row is used. */
function mat_links($id)
{
    $out = array();
    foreach (rows("SELECT id, label, grp, unit, rate, mat_factor FROM cost_rates WHERE material_id = ?", array($id)) as $r) {
        $out[] = array('kind' => 'cost', 'id' => (int) $r['id'], 'label' => $r['label'], 'unit' => $r['unit'], 'rate' => (float) $r['rate'], 'factor' => (float) $r['mat_factor']);
    }
    foreach (rows('SELECT o.id, o.label, o.buy_rate, o.mat_factor, i.brand, i.name, i.unit FROM lib_item_options o JOIN lib_items i ON i.id = o.item_id WHERE o.material_id = ?', array($id)) as $r) {
        $out[] = array('kind' => 'lib', 'id' => (int) $r['id'], 'label' => trim($r['brand'] . ' ' . $r['name'] . ', ' . $r['label'], ' ,'), 'unit' => $r['unit'], 'rate' => (float) $r['buy_rate'], 'factor' => (float) $r['mat_factor']);
    }
    foreach (rows('SELECT id, name, uom, std_cost, mat_factor FROM jw_materials WHERE material_id = ?', array($id)) as $r) {
        $out[] = array('kind' => 'jw', 'id' => (int) $r['id'], 'label' => $r['name'], 'unit' => $r['uom'], 'rate' => (float) $r['std_cost'], 'factor' => (float) $r['mat_factor']);
    }
    return $out;
}

/** Writes the master's rate into every place linked to it. Returns array(kind => rows changed). */
function mat_push($id)
{
    $rate = (float) val('SELECT buy_rate FROM mat_master WHERE id = ?', array($id));
    $who = current_user();
    $who = $who ? $who['name'] : 'Boxkart';
    $n = array('cost' => 0, 'lib' => 0, 'jw' => 0);
    $n['cost'] = q('UPDATE cost_rates SET rate = ROUND(? * mat_factor, 2), updated_at = NOW(), updated_by = ? WHERE material_id = ? AND ABS(rate - ROUND(? * mat_factor, 2)) > 0.004', array($rate, $who, $id, $rate))->rowCount();
    $n['lib'] = q('UPDATE lib_item_options SET buy_rate = ROUND(? * mat_factor, 2) WHERE material_id = ? AND ABS(buy_rate - ROUND(? * mat_factor, 2)) > 0.004', array($rate, $id, $rate))->rowCount();
    $n['jw'] = q('UPDATE jw_materials SET std_cost = ROUND(? * mat_factor, 2) WHERE material_id = ? AND ABS(std_cost - ROUND(? * mat_factor, 2)) > 0.004', array($rate, $id, $rate))->rowCount();
    if ($n['cost']) {
        save_setting('rates_changed_at', date('Y-m-d H:i:s')); // the box prices must be recalculated
    }
    return $n;
}

/** Sets the one rate of a material and sends it everywhere. Returns null when nothing changed. */
function mat_set_rate($id, $rate, $source = 'manual', $ref = '')
{
    $m = row('SELECT * FROM mat_master WHERE id = ?', array($id));
    if (!$m) {
        return null;
    }
    $rate = round(max(0, min(10000000, (float) $rate)), 2);
    $changed = abs($rate - (float) $m['buy_rate']) > 0.004;
    if ($changed) {
        $who = current_user();
        $who = $who ? $who['name'] : 'Boxkart';
        q('UPDATE mat_master SET buy_rate = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($rate, $who, $id));
        insert('mat_rate_log', array('material_id' => $id, 'old_rate' => $m['buy_rate'], 'new_rate' => $rate, 'source' => mb_substr($source, 0, 20), 'ref' => mb_substr($ref, 0, 160), 'by_name' => mb_substr($who, 0, 80)));
        log_activity('Material rate changed', $m['code'], $m['name'] . ': ' . qty($m['buy_rate']) . ' to ' . qty($rate));
    }
    $n = mat_push($id);
    return $changed || array_sum($n) ? $n : null;
}

/** A rate was saved in one of the three places: the master follows, and through it the other places. */
function mat_from_link($kind, $linkId, $newRate)
{
    $K = mat_kinds();
    if (!isset($K[$kind]) || !mat_ready()) {
        return;
    }
    $l = row('SELECT material_id, mat_factor FROM ' . $K[$kind]['t'] . ' WHERE id = ?', array($linkId));
    if (!$l || !$l['material_id'] || (float) $l['mat_factor'] <= 0) {
        return;
    }
    mat_set_rate((int) $l['material_id'], (float) $newRate / (float) $l['mat_factor'], $kind, $K[$kind]['name']);
}

/** Row $from is the same material as row $into: its uses move to $into and take its rate. */
function mat_merge($from, $into)
{
    $a = row('SELECT * FROM mat_master WHERE id = ?', array($from));
    $b = row('SELECT * FROM mat_master WHERE id = ?', array($into));
    if (!$a || !$b || $a['id'] === $b['id']) {
        return 'Choose two different materials.';
    }
    if (mat_unit_norm($a['unit']) !== mat_unit_norm($b['unit'])) {
        return 'These two are counted in different units (' . $a['unit'] . ' and ' . $b['unit'] . '), so they cannot share one rate.';
    }
    foreach (mat_kinds() as $k) {
        q('UPDATE ' . $k['t'] . ' SET material_id = ? WHERE material_id = ?', array($b['id'], $a['id']));
    }
    q('UPDATE mat_rate_log SET material_id = ? WHERE material_id = ?', array($b['id'], $a['id']));
    insert('mat_rate_log', array('material_id' => $b['id'], 'old_rate' => $a['buy_rate'], 'new_rate' => $b['buy_rate'], 'source' => 'merge', 'ref' => mb_substr($a['code'] . ' ' . $a['name'], 0, 160), 'by_name' => mb_substr(($u = current_user()) ? $u['name'] : 'Boxkart', 0, 80)));
    q('DELETE FROM mat_master WHERE id = ?', array($a['id']));
    mat_push((int) $b['id']);
    log_activity('Materials merged', $b['code'], $a['name'] . ' into ' . $b['name']);
    return '';
}

/** The last purchase of a material recorded in Stock and purchases: array(rate, date, party) or null. */
function mat_last_buy($id)
{
    $r = row("SELECT m.rate, m.move_date, m.party, o.mat_factor FROM lib_stock_moves m JOIN lib_item_options o ON o.id = m.option_id
              WHERE o.material_id = ? AND m.kind = 'buy' AND m.rate > 0 ORDER BY m.move_date DESC, m.id DESC LIMIT 1", array($id));
    if (!$r || (float) $r['mat_factor'] <= 0) {
        return null;
    }
    return array('rate' => round($r['rate'] / $r['mat_factor'], 2), 'date' => $r['move_date'], 'party' => (string) $r['party']);
}

/**
 * Call after rates were saved in one of the three places ('cost', 'lib', 'jw'):
 * new rows get a master row, and a row whose rate was changed there sets the master's rate (and so the other places).
 */
function mat_after_save($kind)
{
    $K = mat_kinds();
    if (!isset($K[$kind]) || !mat_ready()) {
        return;
    }
    try {
        mat_seed();
        $t = $K[$kind]['t'];
        $c = $K[$kind]['col'];
        foreach (rows("SELECT x.id, x.$c AS r, x.material_id, x.mat_factor FROM $t x JOIN mat_master m ON m.id = x.material_id
                       WHERE x.mat_factor > 0 AND ABS(x.$c - ROUND(m.buy_rate * x.mat_factor, 2)) > 0.004 ORDER BY x.id") as $r) {
            mat_set_rate((int) $r['material_id'], (float) $r['r'] / (float) $r['mat_factor'], $kind, $K[$kind]['name']);
        }
    } catch (Exception $e) {
        // the save itself stands; the master is brought in line the next time it is opened
    }
}

/* ---------- a purchase at a new rate: it asks the super admin before the master changes ---------- */

function mat_asks_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM mat_rate_asks LIMIT 1');
            $ok = mat_ready();
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

function mat_asks_count()
{
    return mat_asks_ready() ? (int) val("SELECT COUNT(*) FROM mat_rate_asks WHERE status = 'pending'") : 0;
}

/**
 * A purchase of a Material library option was recorded at $rate (in that option's unit).
 * When the material's master rate is different, the change waits for the super admin and an alert goes out.
 * Returns the id of the request, or 0 when there is nothing to ask.
 */
function mat_ask_from_purchase($optionId, $rate, $qty, $party, $refNo, $date)
{
    if (!mat_asks_ready() || $rate <= 0) {
        return 0;
    }
    $o = row('SELECT material_id, mat_factor FROM lib_item_options WHERE id = ?', array($optionId));
    if (!$o || !$o['material_id'] || (float) $o['mat_factor'] <= 0) {
        return 0;
    }
    $m = row('SELECT * FROM mat_master WHERE id = ?', array($o['material_id']));
    if (!$m) {
        return 0;
    }
    $new = round($rate / (float) $o['mat_factor'], 2);
    // an older request for the same material is replaced by this newer purchase
    q("UPDATE mat_rate_asks SET status = 'replaced', decided_at = NOW() WHERE material_id = ? AND status = 'pending'", array($m['id']));
    if (abs($new - (float) $m['buy_rate']) <= 0.004) {
        return 0;
    }
    $u = current_user();
    $id = insert('mat_rate_asks', array('material_id' => $m['id'], 'old_rate' => $m['buy_rate'], 'new_rate' => $new, 'qty' => round((float) $qty, 2), 'party' => mb_substr((string) $party, 0, 60),
        'ref_no' => mb_substr((string) $refNo, 0, 40), 'buy_date' => $date, 'asked_by' => mb_substr($u ? $u['name'] : 'Boxkart', 0, 80)));
    $pct = (float) $m['buy_rate'] > 0 ? round(($new - $m['buy_rate']) / $m['buy_rate'] * 100, 1) : null;
    $box = (int) val('SELECT COUNT(*) FROM cost_rates WHERE material_id = ?', array($m['id']));
    $txt = $m['name'] . ': bought at ' . money($new) . ' per ' . $m['unit'] . ($party !== '' ? ' from ' . $party : '') . '; the master says ' . money($m['buy_rate']) . ($pct !== null ? ' (' . ($pct > 0 ? '+' : '') . $pct . '%)' : '') . '.'
        . ($box ? ' Box prices follow this material.' : '');
    alert_add(array('super_admin'), 'Material rate changed at purchase · ' . $m['code'], $txt, 'mat_master.php?asks=1', 'Boxkart · ' . $txt . ' Approve or reject it in the Material master.');
    return $id;
}

/** Pending requests with their material. */
function mat_asks_pending()
{
    if (!mat_asks_ready()) {
        return array();
    }
    return rows("SELECT a.*, m.code, m.name, m.unit, m.buy_rate,
            (SELECT COUNT(*) FROM cost_rates c WHERE c.material_id = m.id) AS n_cost
        FROM mat_rate_asks a JOIN mat_master m ON m.id = a.material_id WHERE a.status = 'pending' ORDER BY a.id");
}

/** Approve (the master takes the purchase rate) or reject. Returns array(ok, changed costing lines). */
function mat_ask_decide($askId, $approve)
{
    $a = row("SELECT * FROM mat_rate_asks WHERE id = ? AND status = 'pending'", array($askId));
    if (!$a) {
        return array(false, 0);
    }
    $u = current_user();
    $cost = 0;
    if ($approve) {
        $r = mat_set_rate((int) $a['material_id'], (float) $a['new_rate'], 'purchase', 'Purchase' . ($a['buy_date'] ? ' of ' . $a['buy_date'] : '') . ($a['party'] !== '' ? ' from ' . $a['party'] : '') . ($a['ref_no'] !== '' ? ' · ' . $a['ref_no'] : ''));
        $cost = $r ? (int) $r['cost'] : 0;
    }
    q('UPDATE mat_rate_asks SET status = ?, decided_by = ?, decided_at = NOW() WHERE id = ?', array($approve ? 'approved' : 'rejected', mb_substr($u ? $u['name'] : 'Boxkart', 0, 80), $askId));
    if (!$approve) {
        log_activity('Purchase rate not taken', (string) val('SELECT code FROM mat_master WHERE id = ?', array($a['material_id'])), money($a['new_rate']) . ' against ' . money($a['old_rate']));
    }
    return array(true, $cost);
}
