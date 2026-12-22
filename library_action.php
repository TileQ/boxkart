<?php
/**
 * Boxkart · Products and prices · every save for the material library, stock and trade tiers
 *   markups   the three markups, the group markups and the overheads
 *   item      add or edit a material with its options      mart   show / hide in Material Mart      delete   remove a material
 *   rates     every buy and sell rate from the Material rates table
 *   buy       record a purchase (stock in)                 issue  take stock out, or return it
 *   tier_add  add a tier                                   tiers  save tier names, discounts and each client's tier
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('library.php');
}
$do = post('do');
$pdo = db();
$cats = lib_categories();

// ---------- markups ----------
if ($do === 'markups') {
    foreach (array('markup_units', 'markup_panels', 'markup_mart') as $k) {
        $v = lib_markup_or_null(post($k));
        save_setting($k, (string) ($v === null ? 0 : $v));
    }
    save_setting('cost_overhead', (string) max(0, min(100, num(post('cost_overhead')))));
    $cm = isset($_POST['cat_markup']) && is_array($_POST['cat_markup']) ? $_POST['cat_markup'] : array();
    foreach ($cats as $k => $c) {
        q('UPDATE lib_categories SET mart_markup = ? WHERE code = ?', array(lib_markup_or_null(isset($cm[$k]) ? $cm[$k] : ''), $k));
    }
    log_activity('Changed markups', 'Material library');
    flash('ok', 'Markups saved. Prices use them now.');
    redirect('library.php');
}

// ---------- add / edit a material ----------
if ($do === 'item') {
    $id = (int) post('id');
    $back = 'library_item.php' . ($id ? '?id=' . $id : '');
    $cat = isset($cats[post('cat')]) ? post('cat') : '';
    $brand = mb_substr(post('brand'), 0, 60);
    $name = mb_substr(post('name'), 0, 120);
    if ($cat === '' || $brand === '' || $name === '') {
        flash('err', 'Choose the group and enter the brand and the material name.');
        redirect($back);
    }
    $labels = isset($_POST['opt_label']) && is_array($_POST['opt_label']) ? $_POST['opt_label'] : array();
    $opts = array();
    $seen = array();
    foreach ($labels as $i => $l) {
        $l = mb_substr(trim((string) $l), 0, 40);
        if ($l === '') {
            continue;
        }
        if (isset($seen[mb_strtolower($l)])) {
            flash('err', 'The option "' . $l . '" is listed twice.');
            redirect($back);
        }
        $seen[mb_strtolower($l)] = 1;
        $opts[] = array('id' => isset($_POST['opt_id'][$i]) ? (int) $_POST['opt_id'][$i] : 0, 'label' => $l,
            'buy_rate' => isset($_POST['opt_buy'][$i]) ? max(0, num($_POST['opt_buy'][$i])) : 0, 'sell_rate' => isset($_POST['opt_sell'][$i]) ? max(0, num($_POST['opt_sell'][$i])) : 0, 'sort_order' => count($opts));
    }
    if (!$opts) {
        flash('err', 'Add at least one thickness or option.');
        redirect($back);
    }
    $sw = post('swatch');
    $data = array('cat' => $cat, 'brand' => $brand, 'name' => $name, 'unit' => in_array(post('unit'), array('sheet', 'piece', 'pair', 'set', 'roll', 'kg', 'metre'), true) ? post('unit') : 'piece',
        'spec' => mb_substr(isset($_POST['spec']) ? trim((string) $_POST['spec']) : '', 0, 1500), 'colours' => mb_substr(post('colours'), 0, 250), 'swatch' => preg_match('/^#[0-9A-Fa-f]{6}$/', $sw) ? $sw : null,
        'use_units' => post('use_units') === '1' ? 1 : 0, 'use_panels' => post('use_panels') === '1' ? 1 : 0, 'show_mart' => post('show_mart') === '1' ? 1 : 0,
        'reorder_level' => max(0, num(post('reorder_level'))), 'mart_markup' => lib_markup_or_null(post('mart_markup')));
    $pdo->beginTransaction();
    try {
        if ($id) {
            if (!val('SELECT COUNT(*) FROM lib_items WHERE id = ?', array($id))) {
                $pdo->rollBack();
                redirect('library.php');
            }
            update('lib_items', $data, 'id = ?', array($id));
        } else {
            $data['sort_order'] = (int) val('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM lib_items');
            $id = insert('lib_items', $data);
        }
        $keep = array();
        foreach ($opts as $o) {
            $oid = $o['id'];
            unset($o['id']);
            if ($oid && val('SELECT COUNT(*) FROM lib_item_options WHERE id = ? AND item_id = ?', array($oid, $id))) {
                // two-step rename so swapping two labels never trips the unique key
                update('lib_item_options', array('label' => '~' . $oid), 'id = ?', array($oid));
                $keep[$oid] = $o;
            } else {
                $o['item_id'] = $id;
                $o['label_final'] = $o['label'];
                $o['label'] = '~new' . count($keep) . mt_rand(1000, 9999);
                $final = $o['label_final'];
                unset($o['label_final']);
                $nid = insert('lib_item_options', $o);
                $o['label'] = $final;
                unset($o['item_id']);
                $keep[$nid] = $o;
            }
        }
        // options taken off the form: removed only when nothing was ever bought or issued against them
        foreach (rows('SELECT id, label FROM lib_item_options WHERE item_id = ?', array($id)) as $ex) {
            if (isset($keep[$ex['id']])) {
                continue;
            }
            if (val('SELECT COUNT(*) FROM lib_stock_moves WHERE option_id = ?', array($ex['id']))) {
                $pdo->rollBack();
                flash('err', 'The option "' . $ex['label'] . '" has purchases or issues recorded and cannot be removed.');
                redirect('library_item.php?id=' . $id);
            }
            q('DELETE FROM lib_item_options WHERE id = ?', array($ex['id']));
        }
        foreach ($keep as $oid => $o) {
            update('lib_item_options', $o, 'id = ?', array($oid));
        }
        $pdo->commit();
        mat_after_save('lib');
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    log_activity('Saved a material', $brand . ' ' . $name, count($opts) . ' options');
    flash('ok', $brand . ' ' . $name . ' saved.');
    redirect('library.php?cat=' . $cat);
}

if ($do === 'mart' || $do === 'delete') {
    $it = row('SELECT * FROM lib_items WHERE id = ?', array((int) post('id')));
    $back = 'library.php' . (isset($cats[post('cat')]) ? '?cat=' . post('cat') : '');
    if ($it && $do === 'mart') {
        q('UPDATE lib_items SET show_mart = 1 - show_mart WHERE id = ?', array($it['id']));
        flash('ok', $it['show_mart'] ? 'Hidden from Material Mart.' : 'Shown in Material Mart.');
    } elseif ($it) {
        q('DELETE FROM lib_items WHERE id = ?', array($it['id']));
        log_activity('Removed a material', $it['brand'] . ' ' . $it['name']);
        flash('ok', 'Material removed.');
    }
    redirect($back);
}

// ---------- every rate in one table ----------
if ($do === 'rates') {
    $buy = isset($_POST['buy']) && is_array($_POST['buy']) ? $_POST['buy'] : array();
    $sell = isset($_POST['sell']) && is_array($_POST['sell']) ? $_POST['sell'] : array();
    $n = 0;
    $pdo->beginTransaction();
    foreach ($buy as $oid => $b) {
        $n += q('UPDATE lib_item_options SET buy_rate = ?, sell_rate = ? WHERE id = ?', array(max(0, num($b)), isset($sell[$oid]) ? max(0, num($sell[$oid])) : 0, (int) $oid))->rowCount();
    }
    $pdo->commit();
    mat_after_save('lib');
    log_activity('Changed material rates', '', $n . ' options');
    flash('ok', $n ? $n . ' rate' . ($n === 1 ? '' : 's') . ' changed.' : 'Nothing was changed.');
    redirect('library_rates.php' . (post('only') === '1' ? '?only=1' : ''));
}

// ---------- stock in and out ----------
if ($do === 'buy' || $do === 'issue') {
    $it = lib_item((int) post('item_id'));
    if (!$it) {
        redirect('stock.php');
    }
    $back = 'stock.php?item=' . $it['id'];
    $opt = null;
    foreach ($it['opts'] as $o) {
        if ((int) $o['id'] === (int) post('option_id')) {
            $opt = $o;
        }
    }
    $qty = round(num(post('qty')) * 2) / 2;
    $date = date_or_null(post('move_date'));
    $col = in_array(post('colour'), lib_colours($it), true) ? post('colour') : '';
    $unit = $it['unit'];
    $pl = function ($n) use ($unit) {
        return qty($n) . ' ' . $unit . ($n == 1 ? '' : 's');
    };
    if (!$opt || $qty <= 0 || !$date || $date > today()) {
        flash('err', $do === 'buy' ? 'Enter how many were bought, and the date.' : 'Enter the quantity to take out, and the date.');
        redirect($back);
    }
    $uses = lib_use_names();
    $pdo->beginTransaction();
    try {
        if ($do === 'buy') {
            $rate = max(0, num(post('rate')));
            $on = lib_stock_move(array('item_id' => $it['id'], 'option_id' => $opt['id'], 'colour' => $col, 'qty' => $qty, 'kind' => 'buy', 'rate' => $rate > 0 ? $rate : null,
                'party' => mb_substr(post('party'), 0, 60), 'ref_no' => mb_substr(post('ref_no'), 0, 40), 'move_date' => $date));
            // the latest purchase rate becomes the buy rate of that option
            // a material in the Material master keeps its one rate: a purchase at another rate asks the super admin first
            if (mat_ready()) {
                mat_seed();
            }
            $__ask = 0;
            if ($rate > 0 && !(mat_ready() && val('SELECT material_id FROM lib_item_options WHERE id = ?', array($opt['id'])))) {
                update('lib_item_options', array('buy_rate' => $rate), 'id = ?', array($opt['id']));
            } elseif ($rate > 0) {
                $__ask = mat_ask_from_purchase($opt['id'], $rate, $qty, post('party'), post('ref_no'), $date);
            }
            $msg = 'Added ' . $pl($qty) . ' of ' . $it['brand'] . ' ' . $it['name'] . ', ' . $opt['label'] . '. On hand: ' . qty($on) . '.';
            if ($__ask) {
                $msg .= ' The rate differs from the Material master: the super admin has been asked to approve the new rate.';
            }
            log_activity('Recorded a purchase', 'stock', $it['brand'] . ' ' . $it['name'] . ' ' . $opt['label'] . ' +' . qty($qty));
        } else {
            $kind = isset($uses[post('kind')]) && post('kind') !== 'buy' ? post('kind') : 'units';
            $sign = $kind === 'ret' ? 1 : -1;
            $have_col = (float) val('SELECT COALESCE(SUM(qty), 0) FROM lib_stock WHERE option_id = ? AND colour = ?', array($opt['id'], $col));
            $have = (float) val('SELECT COALESCE(SUM(qty), 0) FROM lib_stock WHERE option_id = ?', array($opt['id']));
            if ($sign < 0 && $have_col < $qty) {
                $pdo->rollBack();
                flash('err', 'Only ' . $pl($have_col) . ' of ' . $opt['label'] . ($col !== '' ? ' in ' . $col : ' with no colour') . ' in stock (' . qty($have) . ' in all colours). Record the purchase first, issue less, or choose the colour it is kept under.');
                redirect($back);
            }
            $on = lib_stock_move(array('item_id' => $it['id'], 'option_id' => $opt['id'], 'colour' => $col, 'qty' => $sign * $qty, 'kind' => $kind, 'ref_no' => mb_substr(post('ref_no'), 0, 40),
                'note' => mb_substr(post('note'), 0, 120), 'move_date' => $date));
            $msg = ($sign < 0 ? 'Took out ' : 'Returned ') . $pl($qty) . ': ' . $uses[$kind] . '. On hand: ' . qty($on) . '.';
            if ($sign < 0 && $it['reorder_level'] > 0 && $on <= $it['reorder_level']) {
                flash('warn', 'Low stock: ' . $it['brand'] . ' ' . $it['name'] . ' ' . $opt['label'] . ' is at ' . qty($on) . ' (reorder at ' . qty($it['reorder_level']) . ').');
            }
            log_activity($sign < 0 ? 'Issued stock' : 'Returned stock', 'stock', $it['brand'] . ' ' . $it['name'] . ' ' . $opt['label'] . ' ' . ($sign < 0 ? '-' : '+') . qty($qty) . ' · ' . $uses[$kind]);
        }
        $pdo->commit();
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    flash('ok', $msg);
    redirect($back);
}

// ---------- trade tiers ----------
if ($do === 'tier_add') {
    insert('trade_tiers', array('name' => 'New tier', 'pct' => 0));
    flash('ok', 'Tier added. Give it a name and a discount, then save.');
    redirect('trade_tiers.php');
}
if ($do === 'tiers') {
    $del = (int) post('delete_tier');
    if ($del) {
        if (val('SELECT COUNT(*) FROM jw_clients WHERE tier_id = ?', array($del))) {
            flash('err', 'Clients are on that tier. Move them to another tier first.');
        } elseif (val('SELECT COUNT(*) FROM trade_tiers') <= 1) {
            flash('err', 'Keep at least one tier.');
        } else {
            q('DELETE FROM trade_tiers WHERE id = ?', array($del));
            flash('ok', 'Tier deleted.');
        }
        redirect('trade_tiers.php');
    }
    $names = isset($_POST['name']) && is_array($_POST['name']) ? $_POST['name'] : array();
    $valid = array();
    $pdo->beginTransaction();
    foreach ($names as $tid => $nm) {
        $nm = mb_substr(trim((string) $nm), 0, 30);
        $pct = isset($_POST['pct'][$tid]) ? round(max(0, min(50, num($_POST['pct'][$tid]))) * 2) / 2 : 0;
        if ($nm !== '') {
            q('UPDATE trade_tiers SET name = ?, pct = ? WHERE id = ?', array($nm, $pct, (int) $tid));
        }
        $valid[(int) $tid] = 1;
    }
    $tiers = isset($_POST['tier']) && is_array($_POST['tier']) ? $_POST['tier'] : array();
    foreach ($tiers as $cid => $tid) {
        $tid = (int) $tid;
        q('UPDATE jw_clients SET tier_id = ? WHERE id = ?', array(isset($valid[$tid]) ? $tid : null, (int) $cid));
    }
    $pdo->commit();
    log_activity('Trade tiers saved');
    flash('ok', 'Saved. Prices use it from the next quotation.');
    redirect('trade_tiers.php');
}
redirect('library.php');
