<?php
/** Boxkart · factory on the HTML's own screens: MySQL orders handed to the Boxkart engine, panel by panel. */

/** Stages of an order that are in the factory. */
function factory_stages()
{
    return array('prod', 'signoff', 'dispatch');
}

/** Clients with an order in the factory, each with its orders as the engine keeps them. Orders made before the Box Units screens (no engine order) are returned apart, in 'old'. */
function factory_engine_clients($design = false)
{
    // orders on the road are shown too, so Dispatch lists the loads not yet received
    // the Design check screen gets the orders waiting for it, and the ones released lately; the other screens never see an unreleased order
    $in = "'" . implode("','", array_merge(factory_stages(), array('transit'), $design ? array('design') : array())) . "'";
    $out = array();
    $old = array();
    $biz = array();
    $ids = array();
    foreach (rows("SELECT o.id, o.order_no, o.client_id, o.title, o.stage, o.engine_json IS NOT NULL AS ej, o.need_by, o.priority, o.signoff_at, o.signoff_by, o.ready_at, o.total, o.design_query, o.design_by, o.design_at, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id
                   WHERE o.channel IN ('box', 'm2d', 'drawing') AND (o.stage IN ($in) OR (o.stage = 'done' AND o.delivered_at > DATE_SUB(NOW(), INTERVAL 180 DAY)
                     AND (EXISTS (SELECT 1 FROM order_pieces p WHERE p.order_id = o.id AND p.load_id IS NOT NULL AND p.fixed_at IS NULL) OR EXISTS (SELECT 1 FROM prod_issues i WHERE i.order_id = o.id AND i.kind = 'repl' AND i.status <> 'done'))))
                   ORDER BY o.id") as $r) {
        if (!$r['ej']) {
            $old[] = array('id' => (int) $r['id'], 'no' => $r['order_no'], 'firm' => $r['company'], 'title' => $r['title']);
            continue;
        }
        $ids[(int) $r['client_id']][$r['order_no']] = $r;
    }
    foreach ($ids as $cid => $want) {
        $c = row('SELECT * FROM jw_clients WHERE id = ?', array($cid));
        $eo = portal_engine_orders($cid);
        $biz = $eo['biz'];
        $orders = array();
        foreach ($eo['orders'] as $o) {
            if (!isset($want[$o['no']])) {
                continue;
            }
            $r = $want[$o['no']];
            $o['quoteName'] = $r['title'] !== '' ? $r['title'] : (isset($o['quoteName']) ? $o['quoteName'] : $o['no']);
            if ($r['need_by']) {
                $o['dispatchBy'] = strtotime($r['need_by']) * 1000;
            }
            $o['phpId'] = (int) $r['id'];
            // whether the balance is in (the present rule: a load leaves once the full balance is paid)
            $o['phpPaid'] = ((float) $r['total'] - (float) val("SELECT COALESCE(SUM(CASE WHEN kind = 'refund' THEN -amount ELSE amount END), 0) FROM order_payments WHERE order_id = ? AND status = 'Confirmed'", array($r['id']))) <= 0.5;
            $o['phpStage'] = $r['stage'];
            // design check: waiting orders are 'confirmed' for the engine, with any query to the office; released ones carry who released them
            unset($o['dck']);
            if ($r['stage'] === 'design') {
                $o['stage'] = 'confirmed';
                if ($r['design_query'] !== '') {
                    $o['dck'] = array('query' => array('at' => time() * 1000, 'by' => 'Production design', 'text' => $r['design_query']));
                }
            } elseif ($r['design_at']) {
                $o['dck'] = array('at' => strtotime($r['design_at']) * 1000, 'by' => $r['design_by'], 'items' => array());
            }
            // packing completed per box, and the supervisor's confirmation
            $pre = preg_replace('/[^A-Za-z0-9]/', '', $r['order_no']);
            $jc = isset($o['jc']) && is_array($o['jc']) ? $o['jc'] : array();
            $jc['pkDone'] = array();
            $jc['pk'] = array();
            foreach (rows('SELECT box_label, at_ms, by_name FROM prod_box_done WHERE order_id = ?', array($r['id'])) as $b) {
                $jc['pkDone'][$b['box_label']] = array('at' => (float) $b['at_ms'], 'by' => $b['by_name']);
                if (preg_match('/-([HX]\d+)$/', $b['box_label'], $m)) {
                    $jc['pk'][$m[1]] = array('at' => (float) $b['at_ms'], 'by' => $b['by_name']);
                }
            }
            $fj = factory_job_load($r['id']);
            $jc['pi'] = array();
            $jc['inst'] = array();
            foreach (rows('SELECT pid, kind, state, at_ms, by_name FROM prod_panel_site WHERE order_id = ?', array($r['id'])) as $m) {
                $jc[$m['kind'] === 'inst' ? 'inst' : 'pi'][$m['pid']] = array('st' => $m['state'], 'at' => (float) $m['at_ms'], 'by' => $m['by_name']);
            }
            $jc['pi'] = (object) $jc['pi'];
            $jc['inst'] = (object) $jc['inst'];
            $o['loads'] = order_engine_loads($r);
            unset($o['siteReady']);
            if ($sr = order_site_ready(row('SELECT * FROM orders WHERE id = ?', array($r['id'])))) {
                $o['siteReady'] = $sr;
            }
            foreach (array('created', 'inward', 'log', 'alloc', 'excess') as $k) {
                unset($jc[$k]);
                if ($fj[$k] !== null) {
                    $jc[$k] = $fj[$k];
                }
            }
            $o['iss'] = $fj['iss'];
            $jc['pkDone'] = (object) $jc['pkDone'];
            $jc['pk'] = (object) $jc['pk'];
            $o['jc'] = $jc;
            unset($o['supOk']);
            $o['supNeed'] = true;
            if ($r['signoff_at']) {
                $o['supOk'] = array('at' => strtotime($r['signoff_at']) * 1000, 'by' => $r['signoff_by']);
            }
            if ($r['ready_at']) {
                $o['readyAt'] = strtotime($r['ready_at']) * 1000;
            }
            if ($r['stage'] === 'signoff') {
                // every panel is packed and the supervisor has not signed yet: the engine calls this ready
                $o['stage'] = 'ready';
            }
            $run = val('SELECT r.run_no FROM prod_run_orders x JOIN prod_runs r ON r.id = x.run_id WHERE x.order_id = ?', array($r['id']));
            if ($run) {
                $o['run'] = $run;
            } else {
                unset($o['run']);
            }
            $o['phpPanels'] = (int) val('SELECT COUNT(*) FROM prod_panels WHERE order_id = ?', array($r['id']));
            $o['ptl'] = array();
            foreach (rows('SELECT code, scope, at_ms, by_name, note, via FROM prod_scans WHERE order_id = ? ORDER BY at_ms, id', array($r['id'])) as $e) {
                $o['ptl'][] = array('c' => $e['code'], 't' => (float) $e['at_ms'], 'b' => $e['by_name'], 's' => $e['scope'], 'x' => $e['note'], 'via' => $e['via']);
            }
            // pieces received or fixed on the present Site work page count as received / fixed here too
            $pre1 = preg_replace('/[^A-Za-z0-9]/', '', $r['order_no']) . '-';
            foreach (rows("SELECT package_no, site_status, fixed_at, updated_at FROM order_pieces WHERE order_id = ? AND load_id IS NOT NULL AND (site_status IN ('ok', 'damaged') OR fixed_at IS NOT NULL)", array($r['id'])) as $p) {
                if (strpos($p['package_no'], $pre1) !== 0) {
                    continue;
                }
                $k = 'K' . substr($p['package_no'], strlen($pre1));
                $have = array();
                foreach ($o['ptl'] as $e) {
                    if ($e['s'] === $k) {
                        $have[$e['c']] = 1;
                    }
                }
                $t = ($p['updated_at'] ? strtotime($p['updated_at']) : time()) * 1000;
                if (!isset($have['received'])) {
                    $o['ptl'][] = array('c' => 'received', 't' => $t, 'b' => 'Site work page', 's' => $k, 'x' => $p['site_status'] === 'damaged' ? 'damaged' : '', 'via' => 'fitter');
                }
                if ($p['fixed_at'] && !isset($have['fixed'])) {
                    $o['ptl'][] = array('c' => 'fixed', 't' => strtotime($p['fixed_at']) * 1000, 'b' => 'Site work page', 's' => $k, 'x' => '', 'via' => 'fitter');
                }
            }
            $orders[] = $o;
        }
        if ($orders) {
            $nos = array();
            foreach ($orders as $x) {
                $nos[$x['no']] = 1;
            }
            $pays = array_values(array_filter($eo['pays'], function ($p) use ($nos) { return isset($nos[$p['ref']]); }));
            $out[] = array('id' => 'PHP-' . $cid, 'firm' => $c['company'], 'name' => (string) $c['name'], 'phone' => (string) $c['phone'], 'addr' => (string) $c['address'], 'orders' => $orders, 'pays' => $pays);
        }
    }
    return array('clients' => $out, 'old' => $old, 'biz' => $biz);
}

/** Factory steps in the order they are done, with their rank. Assembly and Labelling share rank 4 (a flat-pack order is labelled, not assembled). */
function factory_codes()
{
    return array('cut' => 1, 'edge' => 2, 'drill' => 3, 'asm' => 4, 'label' => 4, 'qc' => 5, 'packed' => 6);
}

/**
 * How far every box of an order has got, from the scans: the lowest step all of its panels have reached.
 * Returns array('line-box' => step 0..6). A scan counts for a panel when it is of that panel, of its package, of its box line or of the whole order.
 */
function factory_box_steps($orderId)
{
    $rank = factory_codes();
    $all = 0;
    $L = array();
    $K = array();
    $P = array();
    foreach (rows('SELECT code, scope FROM prod_scans WHERE order_id = ?', array($orderId)) as $e) {
        $r = isset($rank[$e['code']]) ? $rank[$e['code']] : 0;
        $s = $e['scope'];
        if ($s === 'all') {
            $all = max($all, $r);
        } elseif ($s[0] === 'L') {
            $L[substr($s, 1)] = max(isset($L[substr($s, 1)]) ? $L[substr($s, 1)] : 0, $r);
        } elseif ($s[0] === 'K') {
            $K[substr($s, 1)] = max(isset($K[substr($s, 1)]) ? $K[substr($s, 1)] : 0, $r);
        } else {
            $P[$s] = max(isset($P[$s]) ? $P[$s] : 0, $r);
        }
    }
    $pre = strlen(preg_replace('/[^A-Za-z0-9]/', '', (string) val('SELECT order_no FROM orders WHERE id = ?', array($orderId)))) + 1;
    $box = array();
    foreach (rows('SELECT label, line_no, box_no FROM prod_panels WHERE order_id = ?', array($orderId)) as $p) {
        $pid = substr($p['label'], $pre);
        $k = $p['line_no'] . '-' . $p['box_no'];
        $r = max($all, isset($L[$p['line_no']]) ? $L[$p['line_no']] : 0, isset($K[$k]) ? $K[$k] : 0, isset($P[$pid]) ? $P[$pid] : 0);
        $box[$k] = isset($box[$k]) ? min($box[$k], $r) : $r;
    }
    return $box;
}

/**
 * Carry the panel scans over to the box-by-box records (order_pieces), so the present screens, the sign-off and dispatch see the same progress.
 * Boxes are matched by position: box b of line l is the b-th piece of the l-th box line. When the lines do not match, nothing is changed.
 */
function factory_sync_pieces($order, $who)
{
    prod_make_pieces($order);
    $steps = factory_box_steps($order['id']);
    $byLine = array();
    foreach (rows('SELECT p.id, p.line_id, p.station FROM order_pieces p JOIN order_lines l ON l.id = p.line_id WHERE p.order_id = ? ORDER BY l.sort_order, l.id, p.id', array($order['id'])) as $p) {
        $byLine[$p['line_id']][] = $p;
    }
    $byLine = array_values($byLine);
    $pre = preg_replace('/[^A-Za-z0-9]/', '', $order['order_no']);
    $lines = array();
    foreach (array_keys($steps) as $k) {
        $lb = explode('-', $k);
        $lines[(int) $lb[0]] = max(isset($lines[(int) $lb[0]]) ? $lines[(int) $lb[0]] : 0, (int) $lb[1]);
    }
    if (count($lines) !== count($byLine)) {
        return false;
    }
    ksort($lines);
    $i = 0;
    foreach ($lines as $ln => $boxes) {
        if (count($byLine[$i]) !== $boxes) {
            return false;
        }
        $i++;
    }
    $i = 0;
    foreach ($lines as $ln => $boxes) {
        foreach ($byLine[$i] as $b => $p) {
            $st = min(prod_last(), isset($steps[$ln . '-' . ($b + 1)]) ? $steps[$ln . '-' . ($b + 1)] : 0);
            if ($st > (int) $p['station']) {
                q('UPDATE order_pieces SET station = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($st, $who, $p['id']));
                if ($st >= prod_last()) {
                    // the package number of a packed box is its package label
                    q("UPDATE order_pieces SET package_no = ? WHERE id = ? AND package_no = ''", array(mb_substr($pre . '-' . $ln . '-' . ($b + 1), 0, 20), $p['id']));
                }
            }
        }
        $i++;
    }
    return true;
}

/** Production runs, the offcut library and the sheet settings, in the shape the engine keeps them. */
function factory_engine_runs()
{
    $runs = array();
    foreach (rows('SELECT * FROM prod_runs ORDER BY id DESC LIMIT 200') as $r) {
        $orders = array();
        foreach (rows('SELECT o.order_no, o.client_id FROM prod_run_orders x JOIN orders o ON o.id = x.order_id WHERE x.run_id = ? ORDER BY x.sort_no', array($r['id'])) as $x) {
            $orders[] = array('id' => 'PHP-' . (int) $x['client_id'], 'no' => $x['order_no']);
        }
        $runs[] = array('no' => $r['run_no'], 'at' => (float) $r['at_ms'], 'by' => 'PHP-SA', 'byName' => $r['by_name'], 'orders' => $orders, 'sheets' => (int) $r['sheets'], 'sep' => (int) $r['sep_sheets'], 'pieces' => (int) $r['pieces'],
            'yield' => (int) $r['yield_pct'], 'offIds' => array_map(function ($x) { return $x['code']; }, rows('SELECT code FROM prod_offcuts WHERE used_run = ? ORDER BY id', array($r['run_no']))),
            'offAdded' => (int) $r['off_added'], 'offUsed' => (int) $r['off_used'], 'partsM2' => (float) $r['parts_m2'], 'est' => (float) $r['est_sheets'], 'act' => (int) $r['act_sheets']);
    }
    $items = array();
    foreach (rows('SELECT * FROM prod_offcuts ORDER BY id') as $x) {
        $it = array('id' => $x['code'], 'key' => $x['board_key'], 'name' => $x['board_name'], 't' => (float) $x['thk_mm'], 'grain' => (bool) $x['grain'], 'L' => (int) $x['len_mm'], 'W' => (int) $x['wid_mm'], 'src' => $x['src_run'],
            'at' => (float) $x['at_ms'], 'st' => $x['status']);
        if ($x['status'] === 'used') {
            $it['run'] = $x['used_run'];
            $it['usedAt'] = (float) $x['used_ms'];
        } elseif ($x['status'] === 'gone') {
            $it['goneAt'] = (float) $x['gone_ms'];
        }
        $items[] = $it;
    }
    $common = array();
    foreach (rows('SELECT len_mm, wid_mm, times FROM prod_part_sizes ORDER BY times DESC LIMIT 300') as $c) {
        $common[] = array((int) $c['len_mm'], (int) $c['wid_mm'], (int) $c['times']);
    }
    // only the sheet size and the yield of the costing sheet: purchase rates stay out of the factory screens
    $cost = array();
    foreach (rows("SELECT rpath, rate FROM cost_rates WHERE src = 'cost' AND (rpath LIKE 'sheet.%' OR rpath = 'yield')") as $c) {
        engine_path_set($cost, $c['rpath'], (float) $c['rate']);
    }
    return array('runs' => $runs, 'rseq' => (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(run_no, '-', -1) AS UNSIGNED)), 0) FROM prod_runs") + 1,
        'off' => array('seq' => (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING(code, 4) AS UNSIGNED)), 0) FROM prod_offcuts"), 'items' => $items, 'common' => $common), 'cost' => (object) $cost);
}

/** The job card of an order as the engine keeps it: inward, log, allocation, excess pieces, and the order's problems. */
function factory_job_load($orderId)
{
    $j = row('SELECT * FROM prod_jobs WHERE order_id = ?', array($orderId));
    $out = array('created' => $j && $j['created_ms'] ? (float) $j['created_ms'] : ($j ? strtotime($j['created_at']) * 1000 : null), 'inward' => null, 'log' => array(), 'alloc' => array(), 'excess' => array(), 'iss' => array());
    if ($j && $j['inward_ms']) {
        $out['inward'] = array('due' => $j['due_ms'] !== null ? (float) $j['due_ms'] : null, 'pri' => $j['priority'] ?: 'normal', 'who' => $j['incharge'], 'matOk' => (bool) $j['mat_ok'], 'bomOk' => (bool) $j['bom_ok'], 'plan' => (bool) $j['plan_ok'],
            'note' => $j['note'], 'at' => (float) $j['inward_ms'], 'by' => $j['inward_by']);
    }
    foreach (rows('SELECT at_ms, txt, by_name FROM prod_job_log WHERE order_id = ? ORDER BY at_ms, id', array($orderId)) as $l) {
        $out['log'][] = array('at' => (float) $l['at_ms'], 't' => $l['txt'], 'by' => $l['by_name'], 'uid' => '');
    }
    foreach (rows('SELECT * FROM prod_alloc WHERE order_id = ? ORDER BY id', array($orderId)) as $a) {
        $z = array('id' => $a['uid'], 'code' => $a['code'], 'key' => $a['board_key'], 'name' => $a['board_name'], 't' => (float) $a['thk_mm'], 'sheet' => (int) $a['sheet_no'], 'of' => (int) $a['sheet_of'], 'brand' => $a['brand'], 'batch' => $a['batch'],
            'loc' => $a['loc'], 'at' => (float) $a['at_ms'], 'by' => $a['by_name'], 'scans' => array());
        foreach (rows('SELECT * FROM prod_alloc_scans WHERE alloc_id = ? ORDER BY at_ms, id', array($a['id'])) as $sc) {
            $z['scans'][] = array('at' => (float) $sc['at_ms'], 'by' => $sc['by_name'], 'loc' => $sc['loc'], 'ok' => (bool) $sc['ok'], 'msg' => $sc['msg'], 'target' => $sc['target']);
        }
        if ($a['issued_ms']) {
            $z['issued'] = array('at' => (float) $a['issued_ms'], 'by' => $a['issued_by'], 'loc' => $a['issued_loc']);
        }
        if ($a['moved_to'] !== '') {
            $z['moved'] = $a['moved_to'];
        }
        $out['alloc'][] = $z;
    }
    foreach (rows('SELECT * FROM prod_excess WHERE order_id = ? ORDER BY id', array($orderId)) as $x) {
        $out['excess'][] = array('id' => $x['uid'], 'room' => $x['room'], 'name' => $x['name'], 'size' => $x['size'], 'qty' => (int) $x['qty'], 'at' => (float) $x['at_ms'], 'by' => $x['by_name']);
    }
    foreach (rows('SELECT * FROM prod_issues WHERE order_id = ? ORDER BY n, id', array($orderId)) as $i) {
        $e = array('id' => $i['uid'], 'n' => (int) $i['n'], 'at' => (float) $i['at_ms'], 'by' => $i['by_name'], 'status' => $i['status'], 'log' => array(), 'kind' => $i['kind'], 'text' => $i['txt'], 'src' => $i['src']);
        if ($i['line_no']) {
            $e['line'] = (int) $i['line_no'];
        }
        if ($i['part_no'] !== null) {
            $e['part'] = (int) $i['part_no'];
        }
        if ($i['box_no']) {
            $e['box'] = (int) $i['box_no'];
        }
        if ($i['qty']) {
            $e['qty'] = (int) $i['qty'];
        }
        if ($i['answer'] !== '') {
            $e['ans'] = $i['answer'];
        }
        if ($i['vehicle'] !== '') {
            $e['veh'] = $i['vehicle'];
        }
        foreach (rows('SELECT at_ms, txt, by_name FROM prod_issue_log WHERE issue_id = ? ORDER BY at_ms, id', array($i['id'])) as $g) {
            $e['log'][] = array('at' => (float) $g['at_ms'], 'by' => $g['by_name'], 't' => $g['txt']);
        }
        $out['iss'][] = $e;
    }
    return $out;
}

/** People who can be the in-charge of a job: the active team logins, as the engine lists its staff (never a password). */
function factory_engine_staff()
{
    $map = array('super_admin' => 'super', 'admin' => 'admin', 'prod' => 'prod', 'pdesign' => 'pdesign', 'dispatch' => 'dispatch', 'fitter' => 'fitter', 'designer' => 'designer', 'accounts' => 'accounts');
    $out = array();
    foreach (rows('SELECT id, name, role, is_supervisor FROM users WHERE is_active = 1 ORDER BY name') as $u) {
        if (isset($map[$u['role']])) {
            $out[] = array('id' => 'U' . (int) $u['id'], 'name' => $u['name'], 'role' => $map[$u['role']], 'sup' => (bool) $u['is_supervisor']);
        }
    }
    return $out;
}

/**
 * Every client's orders as the engine keeps them, for Cost management (dashboard, cost sheets, profitability, reports).
 * Orders made before the Box Units screens, and drawing, M2D and cutlist requests, have no box lines of the engine and cannot be costed there; their count is returned in 'old'.
 */
function cost_engine_clients()
{
    $out = array();
    $biz = array();
    foreach (rows('SELECT c.* FROM jw_clients c WHERE EXISTS (SELECT 1 FROM orders o WHERE o.client_id = c.id AND o.engine_json IS NOT NULL) ORDER BY c.id') as $c) {
        $eo = portal_engine_orders((int) $c['id']);
        $biz = $eo['biz'];
        if ($eo['orders']) {
            $out[] = array('id' => 'PHP-' . (int) $c['id'], 'firm' => $c['company'], 'name' => (string) $c['name'], 'phone' => (string) $c['phone'], 'addr' => (string) $c['address'], 'orders' => $eo['orders'], 'pays' => $eo['pays']);
        }
    }
    $n = 0;
    foreach ($out as $c) {
        foreach ($c['orders'] as $o) {
            $n += isset($o['stage']) && $o['stage'] === 'cancelled' ? 0 : 1;
        }
    }
    // orders the engine cannot cost: made before the Box Units screens, and drawing, M2D and cutlist requests (no box lines of the engine)
    return array('clients' => $out, 'biz' => $biz, 'old' => max(0, (int) val("SELECT COUNT(*) FROM orders WHERE stage <> 'cancelled'") - $n));
}
