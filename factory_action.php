<?php
/** Boxkart · factory on the HTML's screens · saves what the engine works out: the job card and the panels of an order */
require __DIR__ . '/includes/init.php';

header('Content-Type: application/json');
$out = function ($a) {
    echo json_encode($a);
    exit;
};
if (!is_post()) {
    $out(array('ok' => false, 'msg' => 'Not a save.'));
}
$do = post('do');
if (!in_array($USER['role'], array('super_admin', 'admin', 'prod', 'pdesign', 'dispatch', 'fitter'), true)) {
    $out(array('ok' => false, 'msg' => 'Your login cannot use the factory screens.'));
}
if ($do === 'panels') {
    // the panel list of one order, computed by the engine from the order's boxes; stored once, when the order first opens in the factory
    $o = row("SELECT * FROM orders WHERE id = ? AND stage IN ('prod', 'signoff', 'dispatch')", array((int) post('id')));
    $j = json_decode((string) post('data'), true);
    if (!$o || !is_array($j) || !isset($j['rows']) || !is_array($j['rows']) || count($j['rows']) > 6000) {
        $out(array('ok' => false, 'msg' => 'The panels could not be read.'));
    }
    if (val('SELECT COUNT(*) FROM prod_panels WHERE order_id = ?', array($o['id']))) {
        $out(array('ok' => true, 'n' => 0));
    }
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $o['order_no']);
    $n = 0;
    $boxes = array();
    db()->beginTransaction();
    foreach ($j['rows'] as $r) {
        if (!is_array($r) || !isset($r['pid']) || !preg_match('/^\d{1,3}\.\d{1,3}-\d{1,4}$/', (string) $r['pid'])) {
            continue;
        }
        $line = max(0, (int) $r['line']);
        $box = max(0, (int) $r['box']);
        $boxes[$line . '-' . $box] = 1;
        insert('prod_panels', array('order_id' => $o['id'], 'label' => $pre . '-' . $r['pid'], 'pkg_label' => $pre . '-' . $line . '-' . $box, 'line_no' => $line, 'box_no' => $box,
            'box_code' => mb_substr(isset($r['code']) ? (string) $r['code'] : '', 0, 40), 'part' => mb_substr(isset($r['name']) ? (string) $r['name'] : '', 0, 80),
            'len_mm' => max(0, min(9999, (int) $r['L'])), 'wid_mm' => max(0, min(9999, (int) $r['W'])), 'thk_mm' => max(0, min(99, (float) $r['t'])), 'material' => mb_substr(isset($r['mat']) ? (string) $r['mat'] : '', 0, 160)));
        $n++;
    }
    if ($n && !val('SELECT COUNT(*) FROM prod_jobs WHERE order_id = ?', array($o['id']))) {
        insert('prod_jobs', array('order_id' => $o['id'], 'job_no' => 'JC-' . $pre, 'boxes' => count($boxes), 'panels' => $n, 'created_by' => $USER['name']));
        order_log($o['id'], 'Job card JC-' . $pre . ' opened in the factory: ' . count($boxes) . ' box' . (count($boxes) === 1 ? '' : 'es') . ', ' . $n . ' panels');
    }
    db()->commit();
    $out(array('ok' => true, 'n' => $n));
}
if ($do === 'scans') {
    // scans and hand marks recorded on the engine's screens; the name of who scanned is the signed-in user, not what the browser says
    $o = row('SELECT * FROM orders WHERE id = ?', array((int) post('id')));
    $j = json_decode((string) post('data'), true);
    if (!$o || !is_array($j) || count($j) > 3000) {
        $out(array('ok' => false, 'msg' => 'The scans could not be read.'));
    }
    if ($o['stage'] !== 'prod') {
        $out(array('ok' => false, 'msg' => $o['order_no'] . ' is not in production now. Reload the page.'));
    }
    if (!order_can('prod') && !order_can('ready')) {
        $out(array('ok' => false, 'msg' => 'Your login cannot record factory steps.'));
    }
    if (val("SELECT COUNT(*) FROM prod_issues WHERE order_id = ? AND kind = 'hold' AND status <> 'done'", array($o['id']))) {
        $out(array('ok' => false, 'msg' => $o['order_no'] . ' is on hold: the factory asked the admin a question. Reload the page.'));
    }
    $rank = factory_codes();
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $o['order_no']);
    $n = 0;
    foreach ($j as $e) {
        if (!is_array($e) || !isset($e['c'], $e['s'], $e['t']) || !isset($rank[$e['c']]) || !is_numeric($e['t'])) {
            continue;
        }
        $s = (string) $e['s'];
        // the thing scanned must exist on this order
        if ($s === 'all') {
            $ok = true;
        } elseif (preg_match('/^L(\d{1,3})$/', $s, $m)) {
            $ok = (bool) val('SELECT COUNT(*) FROM prod_panels WHERE order_id = ? AND line_no = ?', array($o['id'], (int) $m[1]));
        } elseif (preg_match('/^K(\d{1,3})-(\d{1,4})$/', $s, $m)) {
            $ok = (bool) val('SELECT COUNT(*) FROM prod_panels WHERE order_id = ? AND line_no = ? AND box_no = ?', array($o['id'], (int) $m[1], (int) $m[2]));
        } elseif (preg_match('/^\d{1,3}\.\d{1,3}-\d{1,4}$/', $s)) {
            $ok = (bool) val('SELECT COUNT(*) FROM prod_panels WHERE order_id = ? AND label = ?', array($o['id'], $pre . '-' . $s));
        } else {
            $ok = false;
        }
        if (!$ok) {
            continue;
        }
        $t = (float) $e['t'];
        $t = $t > 1500000000000 && $t < (time() + 600) * 1000 ? $t : round(microtime(true) * 1000);
        $n += q('INSERT IGNORE INTO prod_scans (order_id, code, scope, at_ms, by_name, note, via) VALUES (?, ?, ?, ?, ?, ?, ?)',
            array($o['id'], $e['c'], $s, $t, $USER['name'], mb_substr(isset($e['x']) ? (string) $e['x'] : '', 0, 200), isset($e['via']) && in_array($e['via'], array('step', 'factory'), true) ? ($e['via'] === 'step' ? 'step' : 'sheet') : 'scan'))->rowCount();
    }
    $matched = $n ? factory_sync_pieces($o, $USER['name']) : true;
    $moved = $n && $matched ? prod_check_ready($o['id']) : false;
    $out(array('ok' => true, 'n' => $n, 'signoff' => $moved, 'matched' => $matched));
}
if ($do === 'run') {
    // a production run released on the Plan a run screen: its number, its orders and the figures of the cutting plan
    if (!order_can('prod') && !order_can('ready')) {
        $out(array('ok' => false, 'msg' => 'Your login cannot release a production run.'));
    }
    $j = json_decode((string) post('data'), true);
    if (!is_array($j) || !isset($j['no'], $j['orders']) || !preg_match('/^(BK-)?PR-\d{4,7}$/', (string) $j['no']) || !is_array($j['orders']) || !$j['orders'] || count($j['orders']) > 60) {
        $out(array('ok' => false, 'msg' => 'The run could not be read.'));
    }
    if (val('SELECT COUNT(*) FROM prod_runs WHERE run_no = ?', array($j['no']))) {
        $out(array('ok' => false, 'msg' => 'Run ' . $j['no'] . ' was already released by someone else. Reload the page and plan the run again.'));
    }
    $ids = array();
    foreach ($j['orders'] as $r) {
        $o = is_array($r) && isset($r['no'], $r['id']) && preg_match('/^PHP-(\d+)$/', (string) $r['id'], $m) ? row("SELECT id, order_no, stage FROM orders WHERE order_no = ? AND client_id = ?", array((string) $r['no'], (int) $m[1])) : null;
        if (!$o || $o['stage'] !== 'prod') {
            $out(array('ok' => false, 'msg' => (is_array($r) && isset($r['no']) ? mb_substr((string) $r['no'], 0, 30) : 'An order') . ' is not in production now. Reload the page.'));
        }
        if (val('SELECT COUNT(*) FROM prod_run_orders WHERE order_id = ?', array($o['id']))) {
            $out(array('ok' => false, 'msg' => $o['order_no'] . ' is already in a run. Reload the page.'));
        }
        $ids[] = $o;
    }
    $n = function ($k, $max) use ($j) {
        return isset($j[$k]) && is_numeric($j[$k]) ? max(0, min($max, $j[$k] + 0)) : 0;
    };
    db()->beginTransaction();
    $rid = insert('prod_runs', array('run_no' => $j['no'], 'released_at' => date('Y-m-d H:i:s'), 'at_ms' => round(microtime(true) * 1000), 'by_name' => $USER['name'], 'sheets' => (int) $n('sheets', 100000), 'sep_sheets' => (int) $n('sep', 100000),
        'pieces' => (int) $n('pieces', 1000000), 'yield_pct' => (int) $n('yield', 100), 'off_used' => (int) $n('offUsed', 100000), 'off_added' => (int) $n('offAdded', 100000), 'parts_m2' => $n('partsM2', 1000000),
        'est_sheets' => $n('est', 100000), 'act_sheets' => (int) $n('act', 100000)));
    foreach ($ids as $i => $o) {
        insert('prod_run_orders', array('run_id' => $rid, 'order_id' => $o['id'], 'sort_no' => $i));
        order_log($o['id'], 'Cutting planned' . (count($ids) > 1 ? ' with other orders' : '') . ' · production run ' . $j['no']);
    }
    db()->commit();
    log_activity('Released production run ' . $j['no'] . ': ' . count($ids) . ' order' . (count($ids) === 1 ? '' : 's') . ', ' . (int) $n('sheets', 100000) . ' sheets', 'Factory');
    $out(array('ok' => true, 'no' => $j['no']));
}
if ($do === 'offcuts') {
    // the offcut library as the engine holds it: new offcuts are added, an offcut used by a run or discarded changes its state; nothing is ever deleted here
    if (!order_can('prod') && !order_can('ready')) {
        $out(array('ok' => false, 'msg' => 'Your login cannot change the offcut library.'));
    }
    $j = json_decode((string) post('data'), true);
    if (!is_array($j) || !isset($j['items']) || !is_array($j['items']) || count($j['items']) > 4000) {
        $out(array('ok' => false, 'msg' => 'The offcuts could not be read.'));
    }
    $have = array();
    foreach (rows('SELECT code, status FROM prod_offcuts') as $x) {
        $have[$x['code']] = $x['status'];
    }
    $add = 0;
    $chg = 0;
    $ms = function ($v) {
        return is_numeric($v) && $v > 1500000000000 && $v < (time() + 600) * 1000 ? round($v) : round(microtime(true) * 1000);
    };
    db()->beginTransaction();
    foreach ($j['items'] as $x) {
        if (!is_array($x) || !isset($x['id'], $x['key'], $x['L'], $x['W']) || !preg_match('/^OC-\d{4,7}$/', (string) $x['id'])) {
            continue;
        }
        $st = isset($x['st']) && in_array($x['st'], array('stock', 'used', 'gone'), true) ? $x['st'] : 'stock';
        if (!isset($have[$x['id']])) {
            insert('prod_offcuts', array('code' => $x['id'], 'board_key' => mb_substr((string) $x['key'], 0, 120), 'board_name' => mb_substr(isset($x['name']) ? (string) $x['name'] : '', 0, 160), 'thk_mm' => max(0, min(99, (float) (isset($x['t']) ? $x['t'] : 0))),
                'grain' => empty($x['grain']) ? 0 : 1, 'len_mm' => max(0, min(9999, (int) $x['L'])), 'wid_mm' => max(0, min(9999, (int) $x['W'])), 'src_run' => mb_substr(isset($x['src']) ? (string) $x['src'] : '', 0, 12), 'status' => $st,
                'used_run' => $st === 'used' && isset($x['run']) ? mb_substr((string) $x['run'], 0, 12) : '', 'at_ms' => $ms(isset($x['at']) ? $x['at'] : 0), 'used_ms' => $st === 'used' ? $ms(isset($x['usedAt']) ? $x['usedAt'] : 0) : 0,
                'gone_ms' => $st === 'gone' ? $ms(isset($x['goneAt']) ? $x['goneAt'] : 0) : 0, 'gone_by' => $st === 'gone' ? $USER['name'] : ''));
            $add++;
        } elseif ($have[$x['id']] === 'stock' && $st === 'used') {
            q("UPDATE prod_offcuts SET status = 'used', used_run = ?, used_ms = ? WHERE code = ? AND status = 'stock'", array(mb_substr(isset($x['run']) ? (string) $x['run'] : '', 0, 12), $ms(isset($x['usedAt']) ? $x['usedAt'] : 0), $x['id']));
            $chg++;
        } elseif ($have[$x['id']] === 'stock' && $st === 'gone') {
            q("UPDATE prod_offcuts SET status = 'gone', gone_ms = ?, gone_by = ? WHERE code = ? AND status = 'stock'", array($ms(isset($x['goneAt']) ? $x['goneAt'] : 0), $USER['name'], $x['id']));
            log_activity('Discarded offcut ' . $x['id'], 'Factory');
            $chg++;
        }
    }
    if (isset($j['common']) && is_array($j['common'])) {
        foreach (array_slice($j['common'], 0, 300) as $c) {
            if (is_array($c) && count($c) >= 3 && is_numeric($c[0]) && is_numeric($c[1]) && is_numeric($c[2]) && $c[0] >= 100 && $c[1] >= 100 && $c[0] < 10000 && $c[1] < 10000) {
                q('INSERT INTO prod_part_sizes (len_mm, wid_mm, times) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE times = GREATEST(times, VALUES(times))', array((int) $c[0], (int) $c[1], min(1000000, (int) $c[2])));
            }
        }
    }
    db()->commit();
    $out(array('ok' => true, 'add' => $add, 'chg' => $chg));
}
if ($do === 'box_done') {
    // Packing: a box marked "packing completed". A panel box must have every panel scanned in at Packing first.
    if (!order_can('prod') && !order_can('ready')) {
        $out(array('ok' => false, 'msg' => 'Your login cannot mark packing.'));
    }
    $o = row("SELECT * FROM orders WHERE id = ? AND stage IN ('prod', 'signoff')", array((int) post('id')));
    $label = (string) post('label');
    $pre = $o ? preg_replace('/[^A-Za-z0-9]/', '', $o['order_no']) : '';
    if (!$o || !preg_match('/^' . preg_quote($pre, '/') . '-(\d{1,3}-\d{1,4}|[HX]\d{1,2})$/', $label, $m)) {
        $out(array('ok' => false, 'msg' => 'That box is not on an order in the factory. Reload the page.'));
    }
    if (ctype_digit($m[1][0])) {
        $steps = factory_box_steps($o['id']);
        if (!isset($steps[$m[1]])) {
            $out(array('ok' => false, 'msg' => 'That box is not on the order.'));
        }
        if ($steps[$m[1]] < 6) {
            $out(array('ok' => false, 'msg' => 'Not every panel of this box is scanned in at Packing yet. Reload the page.'));
        }
    }
    $n = q('INSERT IGNORE INTO prod_box_done (order_id, box_label, at_ms, by_name) VALUES (?, ?, ?, ?)', array($o['id'], $label, round(microtime(true) * 1000), $USER['name']))->rowCount();
    $out(array('ok' => true, 'n' => $n));
}
if ($do === 'signoff') {
    // Supervisor sign-off on the engine's screen: the same move as the present Supervisor sign-off page
    if (!order_can('signoff')) {
        $out(array('ok' => false, 'msg' => 'Only a production supervisor confirms production.'));
    }
    $o = row('SELECT * FROM orders WHERE id = ?', array((int) post('id')));
    if (!$o || $o['stage'] !== 'signoff') {
        $out(array('ok' => false, 'msg' => ($o ? $o['order_no'] : 'The order') . ' is not waiting for sign-off. Reload the page.'));
    }
    if (val("SELECT COUNT(*) FROM prod_issues WHERE order_id = ? AND status <> 'done' AND kind IN ('recut', 'hold', 'short')", array($o['id']))) {
        $out(array('ok' => false, 'msg' => $o['order_no'] . ' has an open recut, question or missing package. Close it under Problems first.'));
    }
    if (val("SELECT COUNT(*) FROM order_problems WHERE order_id = ? AND status = 'Open'", array($o['id']))) {
        $out(array('ok' => false, 'msg' => $o['order_no'] . ' has an open problem. Close it on the Problems page first.'));
    }
    q("UPDATE orders SET stage = 'dispatch', ready_at = NOW(), signoff_by = ?, signoff_at = NOW() WHERE id = ? AND stage = 'signoff'", array($USER['name'], $o['id']));
    order_log($o['id'], 'Supervisor confirmed production complete (box count, hardware and packing checked): ready to dispatch');
    $out(array('ok' => true, 'no' => $o['order_no']));
}
if ($do === 'jobcard') {
    // the job card and the problems of one order as the engine holds them. Rows are matched by their id: new ones are added under the signed-in user's name,
    // existing ones are updated, an excess piece that is gone is removed. Log lines are only ever added.
    if (!order_can('prod') && !order_can('ready') && !order_can('office')) {
        $out(array('ok' => false, 'msg' => 'Your login cannot change a job card.'));
    }
    $o = row("SELECT * FROM orders WHERE id = ? AND stage IN ('prod', 'signoff', 'dispatch', 'transit', 'done')", array((int) post('id')));
    $j = json_decode((string) post('data'), true);
    if (!$o || !is_array($j) || strlen((string) post('data')) > 900000) {
        $out(array('ok' => false, 'msg' => 'The job card could not be read. Reload the page.'));
    }
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $o['order_no']);
    $str = function ($a, $k, $n) {
        return isset($a[$k]) && is_scalar($a[$k]) ? mb_substr(trim((string) $a[$k]), 0, $n) : '';
    };
    $ms = function ($v) {
        return is_numeric($v) && $v > 1000000000000 && $v < (time() + 86400 * 800) * 1000 ? round($v) : 0;
    };
    $now = round(microtime(true) * 1000);
    $idOk = function ($v) {
        return is_string($v) && preg_match('/^[A-Za-z0-9_-]{1,20}$/', $v);
    };
    db()->beginTransaction();
    if (!val('SELECT COUNT(*) FROM prod_jobs WHERE order_id = ?', array($o['id']))) {
        insert('prod_jobs', array('order_id' => $o['id'], 'job_no' => 'JC-' . $pre, 'created_by' => $USER['name']));
    }
    if (isset($j['inward']) && is_array($j['inward'])) {
        $in = $j['inward'];
        $pri = in_array($str($in, 'pri', 8), array('normal', 'high', 'urgent'), true) ? $str($in, 'pri', 8) : 'normal';
        $who = preg_match('/^(U\d{1,9}|PHP-SA)$/', $str($in, 'who', 40)) ? $str($in, 'who', 40) : '';
        $first = !val('SELECT inward_ms FROM prod_jobs WHERE order_id = ?', array($o['id']));
        q('UPDATE prod_jobs SET due_ms = ?, priority = ?, incharge = ?, mat_ok = ?, bom_ok = ?, plan_ok = ?, note = ? WHERE order_id = ?',
            array(isset($in['due']) && $ms($in['due']) ? $ms($in['due']) : null, $pri, $who, empty($in['matOk']) ? 0 : 1, empty($in['bomOk']) ? 0 : 1, empty($in['plan']) ? 0 : 1, $str($in, 'note', 500), $o['id']));
        if ($first) {
            q('UPDATE prod_jobs SET inward_ms = ?, inward_by = ?, created_ms = IF(created_ms = 0, ?, created_ms) WHERE order_id = ?', array($now, $USER['name'], $now, $o['id']));
            order_log($o['id'], 'Job card: inward and handed over to production (' . $pri . ' priority)');
        }
        // the priority and the due date of the job card are the ones the planning list of the present screens shows
        q('UPDATE orders SET priority = ? WHERE id = ?', array($pri === 'normal' ? 'Normal' : ucfirst($pri), $o['id']));
    }
    foreach (isset($j['log']) && is_array($j['log']) ? array_slice($j['log'], -400) : array() as $l) {
        if (is_array($l) && isset($l['at'], $l['t']) && $ms($l['at']) && !val('SELECT COUNT(*) FROM prod_job_log WHERE order_id = ? AND at_ms = ? AND txt = ?', array($o['id'], $ms($l['at']), $str($l, 't', 300)))) {
            insert('prod_job_log', array('order_id' => $o['id'], 'at_ms' => $ms($l['at']), 'txt' => $str($l, 't', 300), 'by_name' => $USER['name']));
        }
    }
    foreach (isset($j['alloc']) && is_array($j['alloc']) ? array_slice($j['alloc'], 0, 600) : array() as $z) {
        if (!is_array($z) || !isset($z['id'], $z['code']) || !$idOk($z['id']) || !preg_match('/^AL-' . preg_quote($pre, '/') . '-\d{1,4}$/', (string) $z['code'])) {
            continue;
        }
        $a = row('SELECT * FROM prod_alloc WHERE code = ?', array($z['code']));
        if (!$a) {
            $aid = insert('prod_alloc', array('order_id' => $o['id'], 'uid' => $z['id'], 'code' => $z['code'], 'board_key' => $str($z, 'key', 120), 'board_name' => $str($z, 'name', 160), 'thk_mm' => max(0, min(99, (float) (isset($z['t']) ? $z['t'] : 0))),
                'sheet_no' => max(0, min(9999, (int) (isset($z['sheet']) ? $z['sheet'] : 0))), 'sheet_of' => max(0, min(9999, (int) (isset($z['of']) ? $z['of'] : 0))), 'brand' => $str($z, 'brand', 40), 'batch' => $str($z, 'batch', 40),
                'loc' => $str($z, 'loc', 40), 'at_ms' => $now, 'by_name' => $USER['name']));
            $a = row('SELECT * FROM prod_alloc WHERE id = ?', array($aid));
        } elseif ((int) $a['order_id'] !== (int) $o['id']) {
            continue;
        }
        if (!$a['issued_ms'] && isset($z['issued']) && is_array($z['issued'])) {
            q('UPDATE prod_alloc SET issued_ms = ?, issued_by = ?, issued_loc = ? WHERE id = ? AND issued_ms = 0', array($now, $USER['name'], $str($z['issued'], 'loc', 40), $a['id']));
        }
        if ($a['moved_to'] === '' && $str($z, 'moved', 30) !== '') {
            q("UPDATE prod_alloc SET moved_to = ? WHERE id = ? AND moved_to = ''", array($str($z, 'moved', 30), $a['id']));
        }
        foreach (isset($z['scans']) && is_array($z['scans']) ? array_slice($z['scans'], -60) : array() as $sc) {
            if (is_array($sc) && isset($sc['at']) && $ms($sc['at']) && !val('SELECT COUNT(*) FROM prod_alloc_scans WHERE alloc_id = ? AND at_ms = ? AND msg = ?', array($a['id'], $ms($sc['at']), $str($sc, 'msg', 200)))) {
                insert('prod_alloc_scans', array('alloc_id' => $a['id'], 'at_ms' => $ms($sc['at']), 'by_name' => $USER['name'], 'loc' => $str($sc, 'loc', 40), 'ok' => empty($sc['ok']) ? 0 : 1, 'msg' => $str($sc, 'msg', 200), 'target' => $str($sc, 'target', 30)));
            }
        }
    }
    if (isset($j['excess']) && is_array($j['excess'])) {
        $keep = array();
        foreach (array_slice($j['excess'], 0, 300) as $x) {
            if (!is_array($x) || !isset($x['id']) || !$idOk($x['id']) || $str($x, 'name', 60) === '') {
                continue;
            }
            $keep[] = $x['id'];
            if (!val('SELECT COUNT(*) FROM prod_excess WHERE order_id = ? AND uid = ?', array($o['id'], $x['id']))) {
                insert('prod_excess', array('order_id' => $o['id'], 'uid' => $x['id'], 'room' => $str($x, 'room', 80), 'name' => $str($x, 'name', 60), 'size' => $str($x, 'size', 30), 'qty' => max(1, min(9999, (int) (isset($x['qty']) ? $x['qty'] : 1))),
                    'at_ms' => $now, 'by_name' => $USER['name']));
            }
        }
        foreach (rows('SELECT id, uid FROM prod_excess WHERE order_id = ?', array($o['id'])) as $x) {
            if (!in_array($x['uid'], $keep, true)) {
                q('DELETE FROM prod_excess WHERE id = ?', array($x['id']));
            }
        }
    }
    foreach (array('pi' => array('ok', 'short', 'damaged', 'extra'), 'inst' => array('pending', 'done', 'issue', 'rework')) as $kind => $states) {
        foreach (isset($j[$kind]) && is_array($j[$kind]) ? array_slice($j[$kind], 0, 6000, true) : array() as $pid => $m) {
            if (!is_array($m) || !preg_match('/^\d{1,3}\.\d{1,3}-\d{1,4}$/', (string) $pid) || !isset($m['st']) || !preg_match('/^[a-z]{1,12}$/', (string) $m['st'])) {
                continue;
            }
            $was = val('SELECT state FROM prod_panel_site WHERE order_id = ? AND pid = ? AND kind = ?', array($o['id'], $pid, $kind));
            if ($was === false || $was === null) {
                insert('prod_panel_site', array('order_id' => $o['id'], 'pid' => $pid, 'kind' => $kind, 'state' => $m['st'], 'at_ms' => $now, 'by_name' => $USER['name']));
            } elseif ($was !== $m['st']) {
                q('UPDATE prod_panel_site SET state = ?, at_ms = ?, by_name = ? WHERE order_id = ? AND pid = ? AND kind = ?', array($m['st'], $now, $USER['name'], $o['id'], $pid, $kind));
            }
        }
    }
    $flow = array('open' => array('made', 'sent', 'done'), 'made' => array('sent', 'done'), 'sent' => array('done'), 'done' => array());
    foreach (isset($j['iss']) && is_array($j['iss']) ? array_slice($j['iss'], 0, 300) : array() as $e) {
        if (!is_array($e) || !isset($e['id']) || !$idOk($e['id']) || !in_array($str($e, 'kind', 8), array('recut', 'hold', 'short', 'repl'), true)) {
            continue;
        }
        $st = isset($flow[$str($e, 'status', 8)]) ? $str($e, 'status', 8) : 'open';
        $i = row('SELECT * FROM prod_issues WHERE order_id = ? AND uid = ?', array($o['id'], $e['id']));
        if (!$i) {
            $iid = insert('prod_issues', array('order_id' => $o['id'], 'uid' => $e['id'], 'n' => (int) val('SELECT COALESCE(MAX(n), 0) + 1 FROM prod_issues WHERE order_id = ?', array($o['id'])), 'kind' => $str($e, 'kind', 8),
                'line_no' => max(0, min(999, (int) (isset($e['line']) ? $e['line'] : 0))), 'part_no' => isset($e['part']) && is_numeric($e['part']) ? max(0, min(999, (int) $e['part'])) : null, 'box_no' => max(0, min(9999, (int) (isset($e['box']) ? $e['box'] : 0))),
                'qty' => max(0, min(999, (int) (isset($e['qty']) ? $e['qty'] : 0))), 'txt' => $str($e, 'text', 300), 'src' => $str($e, 'src', 10), 'status' => $st, 'at_ms' => $now, 'by_name' => $USER['name']));
            order_log($o['id'], 'Problem reported in the factory: ' . array('recut' => 'recut', 'hold' => 'question for the admin, order on hold', 'short' => 'package missing', 'repl' => 'replacement for the site')[$str($e, 'kind', 8)] . ' · ' . $str($e, 'text', 200));
            $i = row('SELECT * FROM prod_issues WHERE id = ?', array($iid));
        } elseif ($st !== $i['status'] && in_array($st, $flow[$i['status']], true)) {
            // a problem only moves forward: open → made → sent → done
            q('UPDATE prod_issues SET status = ?, answer = ?, vehicle = ? WHERE id = ?', array($st, $str($e, 'ans', 300), $str($e, 'veh', 40), $i['id']));
            if ($st === 'done') {
                order_log($o['id'], 'Problem #' . $i['n'] . ' closed' . ($str($e, 'ans', 300) !== '' ? ': ' . $str($e, 'ans', 200) : ''));
            }
        }
        foreach (isset($e['log']) && is_array($e['log']) ? array_slice($e['log'], -40) : array() as $g) {
            if (is_array($g) && isset($g['at']) && $ms($g['at']) && !val('SELECT COUNT(*) FROM prod_issue_log WHERE issue_id = ? AND at_ms = ? AND txt = ?', array($i['id'], $ms($g['at']), $str($g, 't', 200)))) {
                insert('prod_issue_log', array('issue_id' => $i['id'], 'at_ms' => $ms($g['at']), 'txt' => $str($g, 't', 200), 'by_name' => $USER['name']));
            }
        }
    }
    db()->commit();
    $out(array('ok' => true));
}
if ($do === 'load') {
    // Dispatch: one load leaves. The same rules and the same records as the present Dispatch page (order_loads, the load number, the stage),
    // plus the loaded and dispatched marks of each package for the panel tracking.
    if (!order_can('dispatch')) {
        $out(array('ok' => false, 'msg' => 'Only dispatch or the office sends a load.'));
    }
    $o = order_get((int) post('id'));
    if (!$o || $o['stage'] !== 'dispatch') {
        $out(array('ok' => false, 'msg' => ($o ? $o['order_no'] : 'The order') . ' is not ready to dispatch: every box must be packed and the supervisor must have signed off.'));
    }
    $veh = mb_strtoupper(mb_substr(trim(post('veh')), 0, 16));
    $drv = mb_substr(trim(post('drv')), 0, 40);
    $ph = preg_replace('/\D/', '', post('ph'));
    $ph = strlen($ph) > 10 ? substr($ph, -10) : $ph;
    $ovr = mb_substr(trim(post('ovr')), 0, 160);
    if ($veh === '' || mb_strlen($drv) < 2 || !preg_match('/^[6-9]\d{9}$/', $ph)) {
        $out(array('ok' => false, 'msg' => 'Enter the vehicle number, the driver and a 10-digit driver mobile.'));
    }
    $ready = !empty($o['site_ready_at']) || (bool) val('SELECT site_ready_at FROM orders WHERE id = ?', array($o['id']));
    if (!$ready && mb_strlen($ovr) < 5) {
        $out(array('ok' => false, 'msg' => 'The client has not confirmed the site is ready. Write why you are sending anyway.'));
    }
    $bal = $o['total'] - $o['paid'];
    if ($bal > 0.5) {
        $out(array('ok' => false, 'msg' => 'The balance of ' . money($bal) . ' is not in. A load leaves once it is paid. The office can send without it, with a reason, on the Dispatch page of the menu.'));
    }
    $pick = json_decode((string) post('pick'), true);
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $o['order_no']);
    $ids = array();
    $keys = array();
    $miss = array();
    foreach (is_array($pick) ? $pick : array() as $k => $v) {
        if (!preg_match('/^\d{1,3}-\d{1,4}$/', (string) $k)) {
            continue;
        }
        if ($v === 'miss') {
            $miss[] = $k;
            continue;
        }
        if ($v !== 'load') {
            continue;
        }
        $p = row('SELECT id FROM order_pieces WHERE order_id = ? AND package_no = ? AND load_id IS NULL AND station >= ?', array($o['id'], $pre . '-' . $k, prod_last()));
        if ($p) {
            $ids[] = (int) $p['id'];
            $keys[] = $k;
        }
    }
    if (!$ids) {
        $out(array('ok' => false, 'msg' => 'Choose at least one packed package to load.'));
    }
    db()->beginTransaction();
    $no = prod_make_load($o, $ids, $veh, $drv . ' · ' . $ph, $ready ? '' : 'Sent without the client\'s site-ready confirmation: ' . $ovr);
    if ($no === '') {
        db()->rollBack();
        $out(array('ok' => false, 'msg' => 'Those packages are already loaded. Reload the page.'));
    }
    $t = round(microtime(true) * 1000);
    foreach ($keys as $k) {
        q('INSERT IGNORE INTO prod_scans (order_id, code, scope, at_ms, by_name, note, via) VALUES (?, ?, ?, ?, ?, ?, ?)', array($o['id'], 'loaded', 'K' . $k, $t, $USER['name'], $veh, 'dispatch'));
        q('INSERT IGNORE INTO prod_scans (order_id, code, scope, at_ms, by_name, note, via) VALUES (?, ?, ?, ?, ?, ?, ?)', array($o['id'], 'dispatched', 'K' . $k, $t + 1, $USER['name'], 'vehicle ' . $veh . ' · ' . $no, 'dispatch'));
    }
    foreach ($miss as $k) {
        $lb = explode('-', $k);
        insert('prod_issues', array('order_id' => $o['id'], 'uid' => substr(bin2hex(random_bytes(6)), 0, 10), 'n' => (int) val('SELECT COALESCE(MAX(n), 0) + 1 FROM prod_issues WHERE order_id = ?', array($o['id'])), 'kind' => 'short',
            'line_no' => (int) $lb[0], 'box_no' => (int) $lb[1], 'qty' => 1, 'txt' => 'Package ' . $pre . '-' . $k . ' was not found at loading for ' . $no, 'src' => 'loading', 'status' => 'open', 'at_ms' => $t, 'by_name' => $USER['name']));
        order_log($o['id'], 'Package ' . $pre . '-' . $k . ' not found at loading for ' . $no . ': reported to the factory');
    }
    db()->commit();
    log_activity('Load dispatched', $no, $o['order_no'] . ' · ' . $veh);
    $left = (int) val('SELECT COUNT(*) FROM order_pieces WHERE order_id = ? AND load_id IS NULL', array($o['id']));
    $out(array('ok' => true, 'no' => $no, 'n' => count($ids), 'left' => $left, 'miss' => count($miss)));
}
if ($do === 'receive' || $do === 'fixed') {
    // Site work: a load received at the site package by package, and boxes fixed. The same records as the present Site work page.
    if (!in_array($USER['role'], array('super_admin', 'admin', 'fitter'), true)) {
        $out(array('ok' => false, 'msg' => 'Site work is recorded by the fitter or the office.'));
    }
    $o = order_get((int) post('id'));
    if (!$o || !in_array($o['stage'], array('dispatch', 'transit', 'done'), true)) {
        $out(array('ok' => false, 'msg' => 'That order has no load at the site. Reload the page.'));
    }
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $o['order_no']);
    $t = round(microtime(true) * 1000);
    if ($do === 'fixed') {
        $keys = json_decode((string) post('keys'), true);
        $n = 0;
        db()->beginTransaction();
        foreach (is_array($keys) ? array_slice($keys, 0, 500) : array() as $k) {
            if (!preg_match('/^\d{1,3}-\d{1,4}$/', (string) $k)) {
                continue;
            }
            if (q("UPDATE order_pieces SET fixed_at = NOW(), updated_at = NOW(), updated_by = ? WHERE order_id = ? AND package_no = ? AND load_id IS NOT NULL AND site_status IN ('ok', 'damaged') AND fixed_at IS NULL", array($USER['name'], $o['id'], $pre . '-' . $k))->rowCount()) {
                q('INSERT IGNORE INTO prod_scans (order_id, code, scope, at_ms, by_name, note, via) VALUES (?, ?, ?, ?, ?, ?, ?)', array($o['id'], 'fixed', 'K' . $k, $t, $USER['name'], 'fixed by ' . $USER['name'], 'fitter'));
                $n++;
            }
        }
        if (!$n) {
            db()->rollBack();
            $out(array('ok' => false, 'msg' => 'Tick boxes that were received and are not fixed yet.'));
        }
        $all = !val('SELECT COUNT(*) FROM order_pieces WHERE order_id = ? AND fixed_at IS NULL', array($o['id']));
        order_log($o['id'], $n . ' box' . ($n === 1 ? '' : 'es') . ' fixed at the site' . ($all ? ' · every box of the order is fixed' : ''));
        db()->commit();
        $out(array('ok' => true, 'n' => $n, 'all' => $all));
    }
    $L = row('SELECT * FROM order_loads WHERE order_id = ? AND load_no = ?', array($o['id'], (string) post('dn')));
    if (!$L || $L['received_at']) {
        $out(array('ok' => false, 'msg' => 'This load is already received.'));
    }
    $who = mb_substr(trim(post('who')), 0, 60);
    $note = mb_substr(trim(post('note')), 0, 200);
    if (mb_strlen($who) < 2) {
        $out(array('ok' => false, 'msg' => 'Enter who received the load at the site.'));
    }
    $pick = json_decode((string) post('pick'), true);
    $pick = is_array($pick) ? $pick : array();
    $bad = 0;
    db()->beginTransaction();
    foreach (rows('SELECT id, package_no, code FROM order_pieces WHERE load_id = ?', array($L['id'])) as $p) {
        $k = strpos($p['package_no'], $pre . '-') === 0 ? substr($p['package_no'], strlen($pre) + 1) : '';
        $v = $k !== '' && isset($pick[$k]) && in_array($pick[$k], array('ok', 'dmg', 'short'), true) ? $pick[$k] : 'ok';
        q('UPDATE order_pieces SET site_status = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($v === 'ok' ? 'ok' : ($v === 'dmg' ? 'damaged' : 'short'), $USER['name'], $p['id']));
        if ($v !== 'short' && $k !== '') {
            q('INSERT IGNORE INTO prod_scans (order_id, code, scope, at_ms, by_name, note, via) VALUES (?, ?, ?, ?, ?, ?, ?)', array($o['id'], 'received', 'K' . $k, $t, $USER['name'], $v === 'dmg' ? 'damaged' : 'received by ' . $who, 'fitter'));
        }
        if ($v !== 'ok') {
            $bad++;
            $lb = $k !== '' ? explode('-', $k) : array(0, 0);
            insert('prod_issues', array('order_id' => $o['id'], 'uid' => substr(bin2hex(random_bytes(6)), 0, 10), 'n' => (int) val('SELECT COALESCE(MAX(n), 0) + 1 FROM prod_issues WHERE order_id = ?', array($o['id'])), 'kind' => 'repl',
                'line_no' => (int) $lb[0], 'box_no' => (int) $lb[1], 'qty' => 1, 'txt' => ($v === 'dmg' ? 'Damaged' : 'Not in the load') . ' at delivery of ' . $L['load_no'] . ($note !== '' ? ': ' . $note : ''), 'src' => 'delivery', 'status' => 'open',
                'at_ms' => $t, 'by_name' => $USER['name']));
        }
    }
    q('UPDATE order_loads SET received_at = NOW(), received_by = ? WHERE id = ?', array($who, $L['id']));
    order_log($o['id'], $L['load_no'] . ' received at the site by ' . $who . ($bad ? ' · ' . $bad . ' package' . ($bad === 1 ? '' : 's') . ' short or damaged: replacement asked from the factory' : '') . ($note !== '' ? ' · ' . $note : ''));
    // as in the HTML: the order is delivered when every load has been received and nothing is left to send; replacements follow on their own
    $delivered = false;
    if ($o['stage'] === 'transit' && !val('SELECT COUNT(*) FROM order_loads WHERE order_id = ? AND received_at IS NULL', array($o['id'])) && !val('SELECT COUNT(*) FROM order_pieces WHERE order_id = ? AND load_id IS NULL', array($o['id']))) {
        q("UPDATE orders SET stage = 'done', delivered_at = NOW() WHERE id = ? AND stage = 'transit'", array($o['id']));
        order_log($o['id'], 'Every load received at the site: delivered');
        log_activity('Order delivered', $o['order_no']);
        $delivered = true;
    }
    db()->commit();
    $out(array('ok' => true, 'no' => $L['load_no'], 'bad' => $bad, 'delivered' => $delivered));
}
if ($do === 'dc_release' || $do === 'dc_query') {
    // Design check on the engine's screen: the same records and the same move as the present Design check page
    if (!order_can('design')) {
        $out(array('ok' => false, 'msg' => 'Only production design (or the office) releases orders to production.'));
    }
    $o = order_get((int) post('id'));
    if (!$o || $o['stage'] !== 'design') {
        $out(array('ok' => false, 'msg' => ($o ? $o['order_no'] : 'The order') . ' is not at the design check. Reload the page.'));
    }
    if ($do === 'dc_query') {
        $qn = mb_substr(trim(post('q')), 0, 300);
        if (mb_strlen($qn) < 4) {
            $out(array('ok' => false, 'msg' => 'Write the query for the office.'));
        }
        q('UPDATE orders SET design_query = ? WHERE id = ?', array($qn, $o['id']));
        order_log($o['id'], 'Design check query to the office: ' . $qn);
        $out(array('ok' => true, 'no' => $o['order_no'], 'query' => true));
    }
    $ticks = json_decode((string) post('ticks'), true);
    $need = array('size', 'spec', 'constr', 'hw', 'notes', 'parts');
    if (!is_array($ticks) || array_diff($need, $ticks)) {
        $out(array('ok' => false, 'msg' => 'Tick every item of your check first.'));
    }
    if ($o['design_query'] !== '') {
        $out(array('ok' => false, 'msg' => 'A query to the office is still open. The order can be released after the office answers it on the order page.'));
    }
    db()->beginTransaction();
    q("UPDATE orders SET design_checks = ?, stage = 'prod', prod_at = NOW(), design_by = ?, design_at = NOW() WHERE id = ? AND stage = 'design'", array(implode('|', array_keys(design_checklist())), $USER['name'], $o['id']));
    order_log($o['id'], 'Design checked by ' . $USER['name'] . ': sizes, specification, construction, hardware, notes and cutlist. Released to production');
    prod_make_pieces($o);
    db()->commit();
    log_activity('Design check passed', $o['order_no']);
    $out(array('ok' => true, 'no' => $o['order_no']));
}
$out(array('ok' => false, 'msg' => 'Unknown action.'));
