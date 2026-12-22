<?php
/**
 * Boxkart · Client material: material a client sends for their own order or job card.
 * It is kept apart from Boxkart stock, is not valued, can only be issued to the order it came for,
 * and what is left is returned to the client or noted (the HTML's Client material page, v252 and v253).
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function cmat_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            q('SELECT id FROM client_mat_moves LIMIT 1');
            $ok = true;
        } catch (Exception $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** kind => array(label, +1 into the store / -1 out of it) */
function cmat_kinds()
{
    return array('in' => array('Received from the client', 1), 'issue' => array('Issued to the order', -1), 'ret' => array('Returned to the client', -1), 'left' => array('Leftover noted', -1));
}

function cmat_units()
{
    return array('sheets', 'pieces', 'rolls', 'metres', 'kg', 'sets', 'pairs', 'boxes');
}

/** Orders and job cards material can be received for: not cancelled, not finished long ago. */
function cmat_targets()
{
    $out = array();
    foreach (rows("SELECT o.id, o.order_no, o.title, o.stage, c.id AS cid, c.company FROM orders o JOIN jw_clients c ON c.id = o.client_id
                   WHERE o.stage NOT IN ('cancelled') ORDER BY o.id DESC LIMIT 400") as $r) {
        $out['order:' . $r['id']] = array('type' => 'order', 'id' => (int) $r['id'], 'no' => $r['order_no'], 'client_id' => (int) $r['cid'], 'client' => $r['company'], 'what' => $r['title']);
    }
    foreach (rows('SELECT j.id, j.job_no, j.work_name, c.id AS cid, c.company FROM jw_jobs j JOIN jw_clients c ON c.id = j.client_id ORDER BY j.id DESC LIMIT 400') as $r) {
        $out['job:' . $r['id']] = array('type' => 'job', 'id' => (int) $r['id'], 'no' => $r['job_no'], 'client_id' => (int) $r['cid'], 'client' => $r['company'], 'what' => $r['work_name']);
    }
    return $out;
}

/** Client-supplied items of Job work goods received notes come into the store once each. */
function cmat_pull_grn()
{
    if (!cmat_ready()) {
        return 0;
    }
    $n = 0;
    foreach (rows("SELECT i.id, i.material, i.uom, i.qty, g.grn_no, g.grn_date, g.job_id, g.ref_no, j.job_no, c.id AS cid, c.company
                   FROM jw_grn_items i JOIN jw_grn g ON g.id = i.grn_id JOIN jw_jobs j ON j.id = g.job_id JOIN jw_clients c ON c.id = g.client_id
                   LEFT JOIN client_mat_moves m ON m.grn_item_id = i.id
                   WHERE i.ownership = 'Client-supplied' AND i.qty > 0 AND m.id IS NULL ORDER BY i.id") as $r) {
        insert('client_mat_moves', array('kind' => 'in', 'ref_type' => 'job', 'ref_id' => $r['job_id'], 'ref_no' => $r['job_no'], 'client_id' => $r['cid'], 'client_name' => mb_substr($r['company'], 0, 160),
            'item' => mb_substr($r['material'], 0, 120), 'unit' => mb_substr(mb_strtolower($r['uom']), 0, 20), 'qty' => $r['qty'], 'move_date' => $r['grn_date'],
            'doc_no' => mb_substr($r['grn_no'] . ($r['ref_no'] !== '' && $r['ref_no'] !== null ? ' · ' . $r['ref_no'] : ''), 0, 60), 'note' => 'Job work goods received', 'grn_item_id' => $r['id'], 'by_name' => 'Job work'));
        $n++;
    }
    return $n;
}

/** What is in the store, line by line: one line per order or job card, material and unit. */
function cmat_balances($type = null, $id = null)
{
    if (!cmat_ready()) {
        return array();
    }
    $w = '';
    $p = array();
    if ($type !== null) {
        $w = ' WHERE ref_type = ? AND ref_id = ?';
        $p = array($type, $id);
    }
    $B = array();
    $K = cmat_kinds();
    foreach (rows('SELECT * FROM client_mat_moves' . $w . ' ORDER BY id', $p) as $m) {
        $k = $m['ref_type'] . ':' . $m['ref_id'] . '|' . mb_strtolower($m['item']) . '|' . $m['unit'];
        if (!isset($B[$k])) {
            $B[$k] = array('key' => $k, 'ref_type' => $m['ref_type'], 'ref_id' => (int) $m['ref_id'], 'ref_no' => $m['ref_no'], 'client_id' => (int) $m['client_id'], 'client' => $m['client_name'], 'item' => $m['item'], 'unit' => $m['unit'],
                'in' => 0, 'issue' => 0, 'ret' => 0, 'left' => 0, 'bal' => 0, 'last' => 0);
        }
        if (isset($K[$m['kind']])) {
            $B[$k][$m['kind']] += (float) $m['qty'];
            $B[$k]['bal'] = round($B[$k]['bal'] + $K[$m['kind']][1] * (float) $m['qty'], 2);
        }
        $B[$k]['last'] = (int) $m['id'];
    }
    usort($B, function ($a, $b) {
        return $b['last'] - $a['last'];
    });
    return $B;
}

/** A short notice for the order page or the job card: what the client sent and what is still in the store. */
function cmat_note_html($type, $id)
{
    $B = cmat_balances($type, $id);
    if (!$B) {
        return '';
    }
    $p = array();
    foreach ($B as $b) {
        $p[] = e($b['item']) . ': received ' . e(qty($b['in'])) . ', issued ' . e(qty($b['issue'])) . ', <b>' . e(qty($b['bal'])) . ' ' . e($b['unit']) . ' in the store</b>';
    }
    return '<div class="callout" style="margin-bottom:14px"><b>Client material for this ' . ($type === 'job' ? 'job card' : 'order') . '.</b> ' . implode(' · ', $p) . '. It is kept apart from Boxkart stock and can only be used here. <a href="client_material.php?ref=' . e($type . ':' . (int) $id) . '">Open the client material store</a></div>';
}
