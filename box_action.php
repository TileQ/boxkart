<?php
/**
 * Boxkart · Products and prices · every save for boxes and box prices
 *   save     add or edit a box model        status   Live / Hidden        prices   the price list of one box
 *   master   the price adjustments          revise   rewrite list prices  specs    the specification levels
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('boxes.php');
}
// box models, prices, price adjustments and specifications are changed by the super admin only; every other login can look
if ($USER['role'] !== 'super_admin') {
    flash('err', 'Only the super admin can change boxes and prices.');
    redirect('boxes.php');
}
$do = post('do');
$pdo = db();
$tiers = box_tiers();
$pct = function ($v, $lo, $hi) {
    return max($lo, min($hi, round(num($v) * 2) / 2));
};

if ($do === 'catalog_sync') {
    // the Box builder (the HTML's own builder, in box_builder.php) saved: store every model it holds
    header('Content-Type: application/json');
    $in = json_decode((string) post('data'), true);
    if (!is_array($in) || !isset($in['custom']) || !is_array($in['custom']) || !isset($in['builtin']) || !is_array($in['builtin']) || count($in['builtin']) < 100) {
        echo json_encode(array('ok' => false, 'msg' => 'The builder sent no data. Nothing was changed.'));
        exit;
    }
    $cats = box_cats();
    $tierCodes = array_keys($tiers);
    $now = date('Y-m-d H:i:s');
    $changed = array();
    $ints = function ($a) {
        $o = array();
        foreach (is_array($a) ? $a : array() as $v) {
            if (is_numeric($v) && $v > 0 && $v < 100000) {
                $o[(int) $v] = (int) $v;
            }
        }
        return array_values($o);
    };
    // the standard sizes of a box are the rows of its price list
    $sizes = function ($boxId, $H, $W, $D) use ($tierCodes) {
        if (!$H || !$W || !$D || count($H) * count($W) * count($D) > 400) {
            return 0;
        }
        $have = array();
        foreach (rows('SELECT tier, w, h, d FROM box_prices WHERE box_id = ?', array($boxId)) as $r) {
            $have[$r['tier'] . '|' . $r['w'] . '|' . $r['h'] . '|' . $r['d']] = $r;
        }
        $n = 0;
        foreach ($tierCodes as $t) {
            foreach ($W as $w) {
                foreach ($H as $h) {
                    foreach ($D as $d) {
                        $k = $t . '|' . $w . '|' . $h . '|' . $d;
                        if (isset($have[$k])) {
                            unset($have[$k]);
                        } else {
                            q('INSERT INTO box_prices (box_id, tier, w, h, d, cost, sell, raw) VALUES (?, ?, ?, ?, ?, 0, 0, 0)', array($boxId, $t, $w, $h, $d));
                            $n++;
                        }
                    }
                }
            }
        }
        foreach ($have as $r) {
            q('DELETE FROM box_prices WHERE box_id = ? AND tier = ? AND w = ? AND h = ? AND d = ?', array($boxId, $r['tier'], $r['w'], $r['h'], $r['d']));
            $n++;
        }
        return $n;
    };
    $lim = function ($m, $k, $i) {
        return isset($m['lim'][$k][$i]) && is_numeric($m['lim'][$k][$i]) ? max(0, (int) $m['lim'][$k][$i]) : 0;
    };
    $pdo->beginTransaction();
    try {
        $seen = array();
        foreach (array_slice($in['custom'], 0, 500) as $m) {
            if (!is_array($m) || empty($m['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $m['id'])) {
                continue;
            }
            $code = mb_substr(mb_strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', isset($m['code']) ? (string) $m['code'] : '')), 0, 20);
            $name = mb_substr(trim(isset($m['name']) ? (string) $m['name'] : ''), 0, 120);
            $H = $ints(isset($m['H']) ? $m['H'] : null);
            $W = $ints(isset($m['W']) ? $m['W'] : null);
            $D = $ints(isset($m['D']) ? $m['D'] : null);
            if ($code === '' || $name === '' || !$H || !$W || !$D) {
                continue;
            }
            $b = row('SELECT * FROM boxes WHERE model_id = ?', array($m['id']));
            if (!$b) {
                $b = row('SELECT * FROM boxes WHERE code = ? AND model_json IS NOT NULL AND (model_id IS NULL OR model_id = ?)', array($code, ''));
            }
            if (val('SELECT COUNT(*) FROM boxes WHERE code = ? AND id <> ?', array($code, $b ? $b['id'] : 0))) {
                continue; // that box ID belongs to another box: the builder itself refuses this, so it is skipped here
            }
            $def = isset($m['def']) && is_array($m['def']) && count($m['def']) >= 3 ? array((int) $m['def'][0], (int) $m['def'][1], (int) $m['def'][2]) : array($H[0], $W[0], $D[0]);
            $json = json_encode($m);
            $data = array('code' => $code, 'name' => $name, 'blurb' => mb_substr(isset($m['blurb']) ? (string) $m['blurb'] : '', 0, 300), 'status' => !empty($m['hidden']) ? 'Hidden' : 'Live',
                'def_h' => $def[0], 'def_w' => $def[1], 'def_d' => $def[2], 'min_h' => $lim($m, 'H', 0), 'max_h' => $lim($m, 'H', 1), 'min_w' => $lim($m, 'W', 0), 'max_w' => $lim($m, 'W', 1), 'min_d' => $lim($m, 'D', 0), 'max_d' => $lim($m, 'D', 1),
                'model_id' => $m['id'], 'model_json' => $json, 'updated_at' => $now);
            if (isset($m['cat']) && isset($cats[$m['cat']])) {
                $data['cat'] = $m['cat'];
            }
            if ($b) {
                $same = $b['model_json'] !== null && json_decode($b['model_json'], true) == $m && $b['code'] === $code;
                if (!$same) {
                    $data['version'] = $b['version'] + 1;
                    update('boxes', $data, 'id = ?', array($b['id']));
                    log_activity('Changed box ' . $code . ' in the Box builder', 'Box builder');
                }
                $id = $b['id'];
            } else {
                if (!isset($data['cat'])) {
                    $ck = array_keys($cats);
                    $data['cat'] = $ck[0];
                }
                $data['builtin'] = 0;
                $id = insert('boxes', $data);
                $same = false;
                log_activity('Built box ' . $code . ' in the Box builder', 'Box builder');
            }
            $seen[$id] = 1;
            $n = $sizes($id, $H, $W, $D);
            if (!$same || $n) {
                $changed[$id] = array('id' => (int) $id, 'code' => $code, 'mid' => $m['id'], 'pics' => !$same || box_pic_key($code) === '');
            } elseif (box_pic_key($code) === '') {
                $changed[$id] = array('id' => (int) $id, 'code' => $code, 'mid' => $m['id'], 'pics' => true, 'noprice' => true);
            }
        }
        // a builder-made box that the builder no longer holds was deleted there: it is hidden, never removed, because orders may hold it
        foreach (rows("SELECT id, code FROM boxes WHERE model_id IS NOT NULL AND model_id <> '' AND builtin = 0 AND status = 'Live'") as $b) {
            if (!isset($seen[$b['id']])) {
                q("UPDATE boxes SET status = 'Hidden', updated_at = ? WHERE id = ?", array($now, $b['id']));
                log_activity('Removed box ' . $b['code'] . ' in the Box builder (hidden)', 'Box builder');
            }
        }
        // built-in boxes: name, text, hidden, limits, default size and lists of standard sizes
        foreach (array_slice($in['builtin'], 0, 600) as $m) {
            $b = is_array($m) && isset($m['code']) ? row('SELECT * FROM boxes WHERE code = ? AND model_id IS NULL', array((string) $m['code'])) : null;
            if (!$b) {
                continue;
            }
            $data = array('name' => mb_substr(trim((string) $m['name']), 0, 120), 'blurb' => mb_substr(isset($m['blurb']) ? (string) $m['blurb'] : '', 0, 300), 'status' => !empty($m['hidden']) ? 'Hidden' : 'Live');
            if (isset($m['def']) && is_array($m['def']) && count($m['def']) >= 3) {
                $data['def_h'] = (int) $m['def'][0];
                $data['def_w'] = (int) $m['def'][1];
                $data['def_d'] = (int) $m['def'][2];
            }
            foreach (array('H' => 'h', 'W' => 'w', 'D' => 'd') as $K => $k) {
                if (isset($m['lim'][$K]) && is_array($m['lim'][$K])) {
                    $data['min_' . $k] = $lim($m, $K, 0);
                    $data['max_' . $k] = $lim($m, $K, 1);
                }
            }
            $ov = isset($m['over']) && is_array($m['over']) && $m['over'] ? $m['over'] : null;
            unset($ov['name'], $ov['blurb'], $ov['hidden']);
            $data['model_json'] = $ov ? json_encode($ov) : null;
            if (isset($ov['cat']) && isset($cats[$ov['cat']])) {
                $data['cat'] = $ov['cat'];
            }
            if ($data['name'] === '') {
                unset($data['name']);
            }
            $diff = false;
            foreach ($data as $k => $v) {
                if ($k === 'model_json' ? json_decode((string) $b[$k], true) != json_decode((string) $v, true) : (string) $b[$k] !== (string) $v) {
                    $diff = true;
                }
            }
            $n = 0;
            if ($ov && (isset($ov['H']) || isset($ov['W']) || isset($ov['D']))) {
                $n = $sizes($b['id'], $ints($m['H']), $ints($m['W']), $ints($m['D']));
            }
            if ($diff) {
                $data['version'] = $b['version'] + 1;
                $data['updated_at'] = $now;
                update('boxes', $data, 'id = ?', array($b['id']));
                log_activity('Changed box ' . $b['code'] . ' in the Box builder', 'Box builder');
            }
            if ($n) {
                $changed[$b['id']] = array('id' => (int) $b['id'], 'code' => $b['code'], 'mid' => '', 'pics' => false);
            }
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        echo json_encode(array('ok' => false, 'msg' => 'Not saved: ' . $ex->getMessage()));
        exit;
    }
    echo json_encode(array('ok' => true, 'changed' => array_values($changed)));
    exit;
}
if ($do === 'store_save') {
    // the notes and photos the Box builder keeps beside a box
    header('Content-Type: application/json');
    $k = (string) post('k');
    $d = isset($_POST['data']) ? (string) $_POST['data'] : '';
    if (!preg_match('/^(b360-box-notes-v1|b360-cm-v1|b360-unit-rates-v1|b360-cmx249-v1|b360-cmx-sheets-v1|b360-mats-v1|b360-matm266-v1|b360-box-ph-[A-Za-z0-9_-]{1,40})$/', $k) || strlen($d) > 6000000) {
        echo json_encode(array('ok' => false, 'msg' => strlen($d) > 6000000 ? 'The photos are too large. Use smaller pictures.' : 'Not saved.'));
        exit;
    }
    if ($d === '' || $d === 'null') {
        q('DELETE FROM engine_store WHERE k = ?', array($k));
    } else {
        q('INSERT INTO engine_store (k, data, updated_at, updated_by) VALUES (?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = NOW(), updated_by = VALUES(updated_by)', array($k, $d, $USER['name']));
    }
    if ($k === 'b360-mats-v1' || $k === 'b360-matm266-v1') {
        if ($k === 'b360-mats-v1') {
            engine_mats_labels();
            mat_after_save('cost');
        }
        log_activity($k === 'b360-mats-v1' ? 'Material list changed' : 'Brands and shades changed', 'Materials & brands');
    }
    if ($k === 'b360-unit-rates-v1') {
        save_setting('rates_changed_at', date('Y-m-d H:i:s'));
        log_activity('Rates of builder boxes changed', 'Box builder · Cost management');
    }
    echo json_encode(array('ok' => true));
    exit;
}
if ($do === 'pics') {
    // the pictures of one box, drawn by the builder in the browser: 2D drawing, 3D, open, and the frames of the 360° view
    header('Content-Type: application/json');
    $b = row('SELECT * FROM boxes WHERE id = ?', array((int) post('id')));
    $in = json_decode((string) post('data'), true);
    $key = $b ? preg_replace('/[^A-Za-z0-9_-]/', '_', $b['code']) : '';
    $dir = __DIR__ . '/assets/boxpics/';
    if (!$b || $key === '' || !is_array($in) || !is_dir($dir) || !is_writable($dir)) {
        echo json_encode(array('ok' => false, 'msg' => $b && !is_writable($dir) ? 'The folder assets/boxpics is not writable on the server.' : 'No pictures were sent.'));
        exit;
    }
    $webp = function ($u) {
        if (!is_string($u) || strpos($u, 'data:image/webp;base64,') !== 0) {
            return null;
        }
        $bin = base64_decode(substr($u, 23), true);
        return $bin !== false && strlen($bin) > 100 && strlen($bin) < 600000 && substr($bin, 0, 4) === 'RIFF' && substr($bin, 8, 4) === 'WEBP' ? $bin : null;
    };
    $n = 0;
    if (isset($in['svg']) && is_string($in['svg']) && strlen($in['svg']) < 400000 && stripos($in['svg'], '<svg') === 0 && stripos($in['svg'], '<script') === false && !preg_match('/\son[a-z]+\s*=|javascript:/i', $in['svg'])) {
        file_put_contents($dir . $key . '-2d.svg', $in['svg']);
        $n++;
    }
    foreach (array('d3' => '-3d.webp', 'op' => '-open.webp') as $k => $suffix) {
        $bin = isset($in[$k]) ? $webp($in[$k]) : null;
        if ($bin !== null) {
            file_put_contents($dir . $key . $suffix, $bin);
            $n++;
        }
    }
    foreach (isset($in['fr']) && is_array($in['fr']) ? array_slice($in['fr'], 0, 12) : array() as $i => $u) {
        $bin = $webp($u);
        if ($bin !== null) {
            file_put_contents($dir . $key . '-r' . (int) $i . '.webp', $bin);
            $n++;
        }
    }
    q('UPDATE boxes SET version = version + 1 WHERE id = ?', array($b['id']));
    echo json_encode(array('ok' => $n > 0, 'n' => $n));
    exit;
}
if ($do === 'save') {
    $id = (int) post('id');
    $back = 'box_form.php' . ($id ? '?id=' . $id : '');
    $cats = box_cats();
    $code = mb_strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', post('code')));
    $data = array('code' => mb_substr($code, 0, 20), 'name' => mb_substr(post('name'), 0, 120), 'cat' => post('cat'), 'blurb' => mb_substr(post('blurb'), 0, 300),
        'fronts' => in_array(post('fronts'), array('', 'shutter', 'drawer', 'lift'), true) ? post('fronts') : '', 'front_cols' => max(0, min(8, (int) post('front_cols'))), 'shelves' => max(0, min(12, (int) post('shelves'))),
        'status' => post('status') === 'Hidden' ? 'Hidden' : 'Live', 'price_adj' => $pct(post('price_adj'), -50, 200), 'updated_at' => date('Y-m-d H:i:s'));
    foreach (array('def_w', 'def_h', 'def_d', 'min_w', 'max_w', 'min_h', 'max_h', 'min_d', 'max_d') as $k) {
        $data[$k] = max(0, (int) post($k));
    }
    if ($data['code'] === '' || $data['name'] === '' || !isset($cats[$data['cat']]) || !$data['def_w'] || !$data['def_h'] || !$data['def_d']) {
        flash('err', 'Enter the box ID, name, category and the default size.');
        redirect($back);
    }
    foreach (array('w', 'h', 'd') as $k) {
        if ($data['max_' . $k] > 0 && ($data['def_' . $k] < $data['min_' . $k] || $data['def_' . $k] > $data['max_' . $k])) {
            flash('err', 'The default size must be inside the smallest and largest sizes.');
            redirect($back);
        }
    }
    if (val('SELECT COUNT(*) FROM boxes WHERE code = ? AND id <> ?', array($data['code'], $id))) {
        flash('err', 'Box ID ' . $data['code'] . ' is already used.');
        redirect($back);
    }
    $pdo->beginTransaction();
    try {
        if ($id) {
            q('UPDATE boxes SET version = version + 1 WHERE id = ?', array($id));
            update('boxes', $data, 'id = ?', array($id));
        } else {
            $id = insert('boxes', $data);
            $copy = (int) post('copy');
            if ($copy) {
                q('INSERT INTO box_prices (box_id, tier, w, h, d, cost, sell) SELECT ?, tier, w, h, d, cost, sell FROM box_prices WHERE box_id = ?', array($id, $copy));
                $src = row('SELECT def_w, def_h, def_d FROM boxes WHERE id = ?', array($copy));
                // a new default size gets the prices of the copied box's default size
                if ($src && !val('SELECT COUNT(*) FROM box_prices WHERE box_id = ? AND w = ? AND h = ? AND d = ?', array($id, $data['def_w'], $data['def_h'], $data['def_d']))) {
                    q('INSERT INTO box_prices (box_id, tier, w, h, d, cost, sell) SELECT ?, tier, ?, ?, ?, cost, sell FROM box_prices WHERE box_id = ? AND w = ? AND h = ? AND d = ?',
                        array($id, $data['def_w'], $data['def_h'], $data['def_d'], $copy, $src['def_w'], $src['def_h'], $src['def_d']));
                }
            } else {
                foreach ($tiers as $k => $t) {
                    $c = isset($_POST['cost'][$k]) ? max(0, num($_POST['cost'][$k])) : 0;
                    $s = isset($_POST['sell'][$k]) ? max(0, num($_POST['sell'][$k])) : 0;
                    if ($c > 0 || $s > 0) {
                        insert('box_prices', array('box_id' => $id, 'tier' => $k, 'w' => $data['def_w'], 'h' => $data['def_h'], 'd' => $data['def_d'], 'cost' => $c, 'sell' => $s));
                    }
                }
            }
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    log_activity('Saved a box model', $data['code'], $data['name']);
    flash('ok', $data['code'] . ' saved.');
    redirect('box_view.php?id=' . $id);
}

if ($do === 'status') {
    $b = row('SELECT id, code, status FROM boxes WHERE id = ?', array((int) post('id')));
    if ($b) {
        q('UPDATE boxes SET status = ? WHERE id = ?', array($b['status'] === 'Live' ? 'Hidden' : 'Live', $b['id']));
        log_activity($b['status'] === 'Live' ? 'Hid a box' : 'Made a box live', $b['code']);
        flash('ok', $b['code'] . ($b['status'] === 'Live' ? ' is hidden. It cannot be added to new quotations.' : ' is live.'));
        redirect('box_view.php?id=' . $b['id']);
    }
    redirect('boxes.php');
}

if ($do === 'prices') {
    $b = row('SELECT * FROM boxes WHERE id = ?', array((int) post('id')));
    if (!$b) {
        redirect('boxes.php');
    }
    $cost = isset($_POST['cost']) && is_array($_POST['cost']) ? $_POST['cost'] : array();
    $sell = isset($_POST['sell']) && is_array($_POST['sell']) ? $_POST['sell'] : array();
    $n = 0;
    $pdo->beginTransaction();
    foreach ($cost as $size => $by) {
        if (!preg_match('/^(\d+)×(\d+)×(\d+)$/u', $size, $m) || !is_array($by)) {
            continue;
        }
        foreach ($by as $k => $c) {
            if (!isset($tiers[$k])) {
                continue;
            }
            $s = isset($sell[$size][$k]) ? $sell[$size][$k] : '';
            if ($c === '' && $s === '') {
                continue;
            }
            $n += q('INSERT INTO box_prices (box_id, tier, w, h, d, cost, sell) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE cost = VALUES(cost), sell = VALUES(sell)',
                array($b['id'], $k, (int) $m[1], (int) $m[2], (int) $m[3], max(0, num($c)), max(0, num($s))))->rowCount() ? 1 : 0;
        }
    }
    q('UPDATE boxes SET updated_at = NOW() WHERE id = ?', array($b['id']));
    $pdo->commit();
    log_activity('Changed box prices', $b['code'], $n . ' prices');
    flash('ok', $n ? $n . ' price' . ($n === 1 ? '' : 's') . ' changed.' : 'Nothing was changed.');
    redirect('box_view.php?id=' . $b['id']);
}

if ($do === 'master') {
    save_setting('box_price_adj', (string) $pct(post('box_price_adj'), -50, 200));
    if (isset($tiers[post('box_default_tier')])) {
        save_setting('box_default_tier', post('box_default_tier'));
    }
    $ta = isset($_POST['tier_adj']) && is_array($_POST['tier_adj']) ? $_POST['tier_adj'] : array();
    foreach ($tiers as $k => $t) {
        q('UPDATE box_tiers SET price_adj = ? WHERE code = ?', array($pct(isset($ta[$k]) ? $ta[$k] : 0, -50, 200), $k));
    }
    log_activity('Changed box price adjustments', 'Price master');
    flash('ok', 'Saved. Box prices use the adjustments now.');
    redirect('box_prices.php');
}

if ($do === 'revise') {
    $p = $pct(post('pct'), -30, 100);
    if ($p == 0) {
        flash('warn', 'Enter a percentage other than 0.');
        redirect('box_prices.php');
    }
    $w = '';
    $par = array(1 + $p / 100);
    if (isset($tiers[post('tier')])) {
        $w .= ' AND p.tier = ?';
        $par[] = post('tier');
    }
    $cats = box_cats();
    if (isset($cats[post('cat')])) {
        $w .= ' AND b.cat = ?';
        $par[] = post('cat');
    }
    if (post('only') === 'below') {
        $w .= ' AND p.sell < p.cost';
    }
    $n = q("UPDATE box_prices p JOIN boxes b ON b.id = p.box_id SET p.sell = ROUND(p.sell * ? / 10) * 10 WHERE 1 = 1 $w", $par)->rowCount();
    log_activity('Rewrote box list prices', 'Price master', qty($p) . '% · ' . $n . ' prices');
    flash('ok', number_format($n) . ' selling prices changed by ' . qty($p) . '%.');
    redirect('box_prices.php');
}

if ($do === 'specs') {
    foreach ($tiers as $k => $t) {
        $nm = isset($_POST['name'][$k]) ? mb_substr(trim((string) $_POST['name'][$k]), 0, 30) : '';
        $d = array('name' => $nm !== '' ? $nm : $t['name']);
        foreach (array('box_mat' => 80, 'shutter_mat' => 80, 'back_mat' => 80, 'inner_fin' => 80, 'outer_fin' => 80, 'note' => 250) as $f => $len) {
            $d[$f] = isset($_POST[$f][$k]) ? mb_substr(trim((string) $_POST[$f][$k]), 0, $len) : '';
        }
        update('box_tiers', $d, 'code = ?', array($k));
    }
    log_activity('Changed standard specifications');
    flash('ok', 'Specifications saved.');
    redirect('box_specs.php');
}
redirect('boxes.php');
