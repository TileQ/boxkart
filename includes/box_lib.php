<?php
/**
 * Boxkart · box catalogue and box prices
 * Every box has a price list: one cost and one selling price for each standard size and each
 * specification level (Economy, Essential, Standard, Premium). A size in between is priced at
 * the next standard size up. Selling prices can be moved by a % for everything, for one
 * specification level, or for one box.
 */
if (!defined('APP_NAME')) {
    exit;
}

function box_cats()
{
    static $c = null;
    if ($c === null) {
        $c = array();
        foreach (rows('SELECT c.*, (SELECT COUNT(*) FROM boxes b WHERE b.cat = c.code) AS n FROM box_categories c ORDER BY c.sort_order, c.name') as $r) {
            $c[$r['code']] = $r;
        }
    }
    return $c;
}

function box_tiers()
{
    static $t = null;
    if ($t === null) {
        $t = array();
        foreach (rows('SELECT * FROM box_tiers ORDER BY sort_order') as $r) {
            $t[$r['code']] = $r;
        }
    }
    return $t;
}

function box_default_tier()
{
    $t = box_tiers();
    $d = setting('box_default_tier', 'P');
    return isset($t[$d]) ? $d : key($t);
}

/** The selling price after the three adjustments, rounded to ₹10. */
function box_adjusted($sell, $box, $tier)
{
    $t = box_tiers();
    $f = (1 + num(setting('box_price_adj', 0)) / 100) * (1 + (isset($t[$tier]) ? $t[$tier]['price_adj'] : 0) / 100) * (1 + $box['price_adj'] / 100);
    return abs($f - 1) < 0.00001 ? (float) $sell : round($sell * $f / 10) * 10;
}

/** Standard sizes of a box: array('w' => [...], 'h' => [...], 'd' => [...]). */
function box_sizes($box_id)
{
    $out = array('w' => array(), 'h' => array(), 'd' => array());
    foreach (array('w', 'h', 'd') as $k) {
        foreach (rows("SELECT DISTINCT $k AS v FROM box_prices WHERE box_id = ? ORDER BY v", array($box_id)) as $r) {
            $out[$k][] = (int) $r['v'];
        }
    }
    return $out;
}

/**
 * Price of one box at a size and specification level.
 * Returns array(cost, sell, how, w, h, d) or null when the box has no price list.
 * how: 'exact' a standard size · 'next' priced at the next standard size up · 'scaled' larger than the largest standard size
 */
function box_price($box, $tier, $w, $h, $d, $con = '', $top = '', $in = null)
{
    $sz = box_sizes($box['id']);
    if (!$sz['w']) {
        return null;
    }
    $want = array('w' => (int) $w, 'h' => (int) $h, 'd' => (int) $d);
    $custom = false;
    foreach ($want as $k => $v) {
        if (!in_array($v, $sz[$k])) {
            $custom = true;
        }
    }
    $ck = array('Groove-in (dado)' => 'd_dado', 'Screw and dowel' => 'd_screw', 'Glued dowel and screw' => 'd_glue', 'Minifix cam connectors' => 'd_cam');
    $all = array();
    foreach (rows('SELECT * FROM box_prices WHERE box_id = ? AND tier = ?', array($box['id'], $tier)) as $r) {
        $all[$r['w'] . 'x' . $r['h'] . 'x' . $r['d']] = $r;
    }
    // the price of one standard size with the chosen construction and top; null when that size has no exact data
    $at = function ($W, $H, $D) use ($all, $ck, $con, $top, $in, $box) {
        $k = $W . 'x' . $H . 'x' . $D;
        if (!isset($all[$k]) || $all[$k]['raw'] === null) {
            return null;
        }
        $r = $all[$k];
        $std = max(10, round($r['raw'] / 10) * 10);
        $f = $std > 0 && abs($r['sell'] - $std) > 0.5 ? $r['sell'] / $std : 1;   // a price typed in the Box list keeps its ratio
        $x = 0;
        if ($in && !empty($box['inside_edit'])) {
            // shelves more or fewer than the standard, and inside drawers (the first costs more: it brings the drawer block)
            $x += isset($in['sh']) && $in['sh'] !== null ? ((int) $in['sh'] - (int) $r['shelves']) * $r['d_shelf'] : 0;
            $n = isset($in['dr']) ? (int) $in['dr'] : 0;
            $x += $n > 0 && $r['d_dr1'] > 0 ? $r['d_dr1'] + ($n - 1) * $r['d_drn'] : 0;
        }
        return array(($r['raw'] + $x + (isset($ck[$con]) ? $r[$ck[$con]] : 0) + ($top === 'Two top rails' ? $r['d_rails'] : 0)) * $f, $r['cost']);
    };
    if (!$custom) {
        $x = $at($want['w'], $want['h'], $want['d']);
        if ($x) {
            return array('cost' => round($x[1]), 'sell' => box_adjusted(max(10, round($x[0] / 10) * 10), $box, $tier), 'how' => 'exact', 'w' => $want['w'], 'h' => $want['h'], 'd' => $want['d']);
        }
    } else {
        // custom size: read between the two nearest standard sizes on each side, then add the custom size percentage
        $br = array();
        foreach ($want as $k => $v) {
            $lo = null;
            $hi = null;
            foreach ($sz[$k] as $s) {
                if ($s <= $v) {
                    $lo = $s;
                }
                if ($s >= $v && $hi === null) {
                    $hi = $s;
                }
            }
            $n = count($sz[$k]);
            if ($lo === null) {
                $lo = $sz[$k][0];
                $hi = $n > 1 ? $sz[$k][1] : $sz[$k][0];
            } elseif ($hi === null) {
                $hi = $sz[$k][$n - 1];
                $lo = $n > 1 ? $sz[$k][$n - 2] : $hi;
            }
            $br[$k] = array($lo, $hi, $hi == $lo ? ($v == $lo ? 0 : null) : ($v - $lo) / ($hi - $lo));
        }
        $ok = true;
        $sum = 0;
        $cost = 0;
        foreach (array(0, 1) as $a) {
            foreach (array(0, 1) as $b) {
                foreach (array(0, 1) as $c) {
                    $wt = 1;
                    foreach (array('w' => $a, 'h' => $b, 'd' => $c) as $k => $side) {
                        $t = $br[$k][2];
                        if ($t === null) {
                            $ok = false;
                            $t = 0;
                        }
                        $wt *= $side ? $t : 1 - $t;
                    }
                    if (abs($wt) < 1e-9) {
                        continue;
                    }
                    $x = $at($br['w'][$a], $br['h'][$b], $br['d'][$c]);
                    if (!$x) {
                        $ok = false;
                    } else {
                        $sum += $wt * $x[0];
                        $cost += $wt * $x[1];
                    }
                }
            }
        }
        if ($ok && $sum > 0) {
            $sum *= 1 + num(setting('box_custom_pct', 5)) / 100;
            return array('cost' => round($cost), 'sell' => box_adjusted(max(10, round($sum / 10) * 10), $box, $tier), 'how' => 'custom', 'w' => $want['w'], 'h' => $want['h'], 'd' => $want['d']);
        }
    }
    // boxes without exact price data (added in the Box list): the price of the next standard size up, scaled when above the largest
    $use = array();
    $scale = 1;
    $how = 'exact';
    foreach ($want as $k => $v) {
        $pick = null;
        foreach ($sz[$k] as $s) {
            if ($s >= $v) {
                $pick = $s;
                break;
            }
        }
        if ($pick === null) {
            $pick = end($sz[$k]);
            $scale *= $v / $pick;
            $how = 'scaled';
        } elseif ($pick !== $v && $how === 'exact') {
            $how = 'next';
        }
        $use[$k] = $pick;
    }
    $k = $use['w'] . 'x' . $use['h'] . 'x' . $use['d'];
    if (!isset($all[$k])) {
        return null;
    }
    $sell = box_adjusted($all[$k]['sell'] * $scale, $box, $tier);
    if ($scale != 1) {
        $sell = round($sell / 10) * 10;
    }
    return array('cost' => round($all[$k]['cost'] * $scale), 'sell' => $sell, 'how' => $how, 'w' => $use['w'], 'h' => $use['h'], 'd' => $use['d']);
}

/** Boxes with cost and selling price at the default size for one specification level. */
function box_list($tier, $where = '', $params = array())
{
    $list = rows("SELECT b.*, c.name AS cat_name, p.cost, p.sell AS base_sell
                    FROM boxes b JOIN box_categories c ON c.code = b.cat
                    LEFT JOIN box_prices p ON p.box_id = b.id AND p.tier = ? AND p.w = b.def_w AND p.h = b.def_h AND p.d = b.def_d
                   WHERE 1 = 1 $where ORDER BY c.sort_order, b.id", array_merge(array($tier), $params));
    foreach ($list as $i => $b) {
        $list[$i]['sell'] = $b['base_sell'] === null ? null : box_adjusted($b['base_sell'], $b, $tier);
        $list[$i]['margin'] = $b['base_sell'] !== null && $list[$i]['sell'] > 0 ? ($list[$i]['sell'] - $b['cost']) / $list[$i]['sell'] * 100 : null;
    }
    return $list;
}

function box_margin_pill($m)
{
    if ($m === null) {
        return '—';
    }
    return pill(($m < 0 ? '−' : '') . number_format(abs($m), 1) . '%', $m < 0 ? 'red' : ($m < 8 ? 'amber' : 'green'));
}

/* ---------- HTML v198: construction and shutter opening, chosen per box ---------- */
function box_constructions()
{
    return array('' => 'From the specification', 'Groove-in (dado)' => 'Groove-in (dado)', 'Screw and dowel' => 'Screw and dowel', 'Glued dowel and screw' => 'Glued dowel and screw', 'Minifix cam connectors' => 'Minifix cam connectors');
}

function box_tops()
{
    return array('' => 'Standard top', 'Full top' => 'Full top', 'Two top rails' => 'Two top rails');
}

function box_openings()
{
    return array('' => 'Standard opening', 'Hinged left' => 'Hinged left', 'Hinged right' => 'Hinged right', 'Pair from the centre' => 'Pair from the centre', 'Flap lifts up' => 'Flap lifts up', 'Flap opens down' => 'Flap opens down');
}

/** The checked construction and opening as array(construction text, opening text) from raw input. */
function box_build_clean($con, $top, $open)
{
    $c = isset(box_constructions()[$con]) ? $con : '';
    $t = isset(box_tops()[$top]) ? $top : '';
    $o = isset(box_openings()[$open]) ? $open : '';
    return array(trim($c . ($c !== '' && $t !== '' ? ', ' : '') . $t), $o);
}

/** The checked construction and top as array(construction, top), for the price. */
function box_build_keys($con, $top)
{
    $c = box_constructions();
    $t = box_tops();
    return array(isset($c[$con]) ? $con : '', isset($t[$top]) ? $top : '');
}

/** The three choosers as form fields. */
function box_build_fields($prefix = 'bp')
{
    $h = '';
    foreach (array('Con' => array('Box construction', box_constructions()), 'Top' => array('Top', box_tops()), 'Open' => array('Shutter opening', box_openings())) as $k => $x) {
        $h .= '<div class="f"><label>' . e($x[0]) . '</label><select id="' . $prefix . $k . '">';
        foreach ($x[1] as $v => $t) {
            $h .= '<option value="' . e($v) . '">' . e($t) . '</option>';
        }
        $h .= '</select></div>';
    }
    return $h;
}

/* ---------- box pictures (2D drawing, 3D render, open, 360° frames) exported from the HTML ---------- */
function box_pic_key($code)
{
    $k = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $code);
    return $k !== '' && is_file(__DIR__ . '/../assets/boxpics/' . $k . '-3d.webp') ? $k : '';
}

/** The picture of a box with its 2D / 3D / Open / 360° buttons. A plain box drawing when there is no picture. */
function box_pic_html($code, $name, $mode = '3d')
{
    $k = box_pic_key($code);
    if ($k === '') {
        return '<div class="bp none"><div class="bp-stage"><svg viewBox="0 0 64 64"><path d="M32 8 10 19v26l22 11 22-11V19z"/><path d="M10 19l22 11 22-11M32 30v26"/></svg></div></div>';
    }
    $mode = in_array($mode, array('2d', '3d', 'open', '360'), true) ? $mode : '3d';
    $src = 'assets/boxpics/' . $k . ($mode === '2d' ? '-2d.svg' : ($mode === 'open' ? '-open.webp' : ($mode === '360' ? '-r0.webp' : '-3d.webp')));
    $h = '<div class="bp" data-bp="' . e($k) . '" data-m="' . $mode . '"><div class="bp-seg" role="group" aria-label="Picture">';
    foreach (array('2d' => '2D', '3d' => '3D', 'open' => 'Open', '360' => '360°') as $m => $t) {
        $h .= '<button type="button" data-bpm="' . $m . '" aria-pressed="' . ($m === $mode ? 'true' : 'false') . '">' . $t . '</button>';
    }
    return $h . '</div><div class="bp-stage"><img src="' . $src . '" alt="' . e($name) . '" loading="lazy" draggable="false" width="480" height="400"><span class="bp-hint">Drag to turn</span></div></div>';
}

/* ---------- HTML v128/v129: the inside of a box — shelves, inside drawers, hanging rod ---------- */

/** What can be changed inside this box at this size: array(edit, shelves standard, drawers allowed, rod standard). */
function box_inside($box, $tier, $w, $h, $d)
{
    $none = array('edit' => false, 'shelves' => 0, 'drawers' => false, 'rod' => false);
    if (empty($box['inside_edit'])) {
        return $none;
    }
    // the standard size at or just below the asked size decides the standard number of shelves
    $r = row('SELECT shelves, d_shelf, d_dr1 FROM box_prices WHERE box_id = ? AND tier = ? AND raw IS NOT NULL ORDER BY (w <= ?) DESC, (h <= ?) DESC, (d <= ?) DESC, ABS(h - ?) + ABS(w - ?) + ABS(d - ?) LIMIT 1',
        array($box['id'], $tier, (int) $w, (int) $h, (int) $d, (int) $h, (int) $w, (int) $d));
    if (!$r) {
        return $none;
    }
    return array('edit' => true, 'shelves' => (int) $r['shelves'], 'drawers' => $r['d_dr1'] > 0 && $d >= 350, 'rod' => !empty($box['has_rod']), 'max' => max(0, min(12, (int) floor(($h - 36) / 78) - 1)));
}

/** Check what was asked against what the box allows. Returns array(sh => int|null, dr => int, rod => ''|'yes'|'no'). */
function box_inside_clean($info, $sh, $dr, $rod)
{
    if (!$info['edit']) {
        return array('sh' => null, 'dr' => 0, 'rod' => '');
    }
    $sh = $sh === '' || $sh === null ? null : max(0, min($info['max'], (int) $sh));
    return array('sh' => $sh !== null && $sh === $info['shelves'] ? null : $sh, 'dr' => $info['drawers'] ? max(0, min(4, (int) $dr)) : 0, 'rod' => in_array($rod, array('yes', 'no'), true) && ($rod === 'yes') !== $info['rod'] ? $rod : '');
}

/** The inside choices in words, for the order line: '3 shelves · 2 inside drawers · with hanging rod'. Empty when all standard. */
function box_inside_text($in)
{
    $t = array();
    if ($in['sh'] !== null) {
        $t[] = $in['sh'] . ($in['sh'] === 1 ? ' shelf' : ' shelves');
    }
    if ($in['dr'] > 0) {
        $t[] = $in['dr'] . ($in['dr'] === 1 ? ' inside drawer' : ' inside drawers');
    }
    if ($in['rod'] !== '') {
        $t[] = $in['rod'] === 'yes' ? 'with hanging rod' : 'no hanging rod';
    }
    return implode(' · ', $t);
}

/** A front drawing of the inside, without shutters: carcass, shelves, inside drawers at the bottom, hanging rod. */
function box_inside_svg($w, $h, $shelves, $drawers, $rod)
{
    $W = 300;
    $H = max(120, min(420, round($W * $h / max(1, $w))));
    $W = $H >= 420 ? max(110, round(420 * $w / max(1, $h))) : $W;
    $t = max(5, round(18 * $W / max(1, $w)));
    $ix = 30 + $t;
    $iy = 20 + $t;
    $iw = $W - 2 * $t;
    $ih = $H - 2 * $t;
    $dh = $drawers > 0 ? min($ih * 0.5, $drawers * 180 * $H / max(1, $h)) : 0;
    $s = '<svg viewBox="0 0 ' . ($W + 60) . ' ' . ($H + 46) . '" class="insvg" role="img" aria-label="Inside of the box"><rect x="30" y="20" width="' . $W . '" height="' . $H . '" fill="#e8f3e1" stroke="#2f7d24" stroke-width="1.4"/>'
        . '<rect x="' . $ix . '" y="' . $iy . '" width="' . $iw . '" height="' . $ih . '" fill="#fff" stroke="#2f7d24" stroke-width="1"/>';
    $top = $iy + ($rod ? min(60, $ih * 0.22) : 0);
    $room = $iy + $ih - $dh - $top;
    for ($i = 1; $i <= $shelves; $i++) {
        $y = round($top + $room * $i / ($shelves + 1), 1);
        $s .= '<rect x="' . $ix . '" y="' . ($y - $t / 2) . '" width="' . $iw . '" height="' . $t . '" fill="#d3e6c8" stroke="#2f7d24" stroke-width=".8"/>';
    }
    if ($rod) {
        $y = round($iy + min(40, $ih * 0.12), 1);
        $s .= '<line x1="' . $ix . '" y1="' . $y . '" x2="' . ($ix + $iw) . '" y2="' . $y . '" stroke="#6b736c" stroke-width="3" stroke-linecap="round"/>';
    }
    for ($i = 0; $i < $drawers; $i++) {
        $y = round($iy + $ih - $dh + $dh * $i / $drawers, 1);
        $bh = round($dh / $drawers - 4, 1);
        $s .= '<rect x="' . ($ix + 4) . '" y="' . ($y + 2) . '" width="' . ($iw - 8) . '" height="' . $bh . '" rx="2" fill="#f4ead9" stroke="#8a6a3c" stroke-width="1"/><line x1="' . ($ix + $iw / 2 - 16) . '" y1="' . ($y + 2 + $bh / 2) . '" x2="' . ($ix + $iw / 2 + 16) . '" y2="' . ($y + 2 + $bh / 2) . '" stroke="#8a6a3c" stroke-width="2" stroke-linecap="round"/>';
    }
    return $s . '<text x="' . (30 + $W / 2) . '" y="' . ($H + 38) . '" text-anchor="middle" font-size="11" font-family="ui-monospace,Menlo,monospace" fill="#18201a">' . (int) $w . ' W</text>'
        . '<text x="14" y="' . (20 + $H / 2) . '" text-anchor="middle" font-size="11" font-family="ui-monospace,Menlo,monospace" fill="#18201a" transform="rotate(-90 14 ' . (20 + $H / 2) . ')">' . (int) $h . ' H</text></svg>';
}

/** The stock code of a box as on the HTML site: BU-2S-ST/720-800-560 (code, specification letters, H-W-D; X = custom size). */
function box_sku($code, $tier, $w, $h, $d, $custom = false)
{
    $c = array('E' => 'EC', 'N' => 'ES', 'P' => 'ST', 'G' => 'PR');
    return $code . '-' . (isset($c[$tier]) ? $c[$tier] : $tier) . ($custom ? 'X' : '') . '/' . (int) $h . '-' . (int) $w . '-' . (int) $d;
}

/* ---------- the pricing engine in the browser (assets/engine) ---------- */

/** Put a value at a dotted path inside a nested array (keys such as bwr|18 stay whole). */
function engine_path_set(&$a, $path, $v)
{
    // a key such as pvc|0.8 has a dot of its own: everything from the part that holds the bar is one key
    $bar = strpos($path, '|');
    if ($bar !== false) {
        $cut = strrpos(substr($path, 0, $bar), '.');
        $p = $cut === false ? array($path) : array_merge(explode('.', substr($path, 0, $cut)), array(substr($path, $cut + 1)));
    } else {
        $p = explode('.', $path);
    }
    $ref = &$a;
    foreach ($p as $i => $k) {
        if ($i === count($p) - 1) {
            $ref[$k] = $v;
        } else {
            if (!isset($ref[$k]) || !is_array($ref[$k])) {
                $ref[$k] = array();
            }
            $ref = &$ref[$k];
        }
    }
}

/**
 * The costing sheet and rate card for the engine, from cost_rates.
 * $fold = true is for a client's browser: overheads and margin are multiplied into every rupee rate and sent as 0,
 * so the client's browser gets selling rates and never the margin. The price that comes out is the same.
 */
function engine_costing($fold)
{
    $cost = array('mode' => setting('price_mode', 'cost') === 'rate' ? 'rate' : 'cost', 'legs' => setting('cost_legs', 'box') === 'hw' ? 'hw' : 'box');
    $rate = array();
    $all = rows('SELECT src, rpath, rate, unit FROM cost_rates');
    $oh = 0;
    $mg = 0;
    foreach ($all as $r) {
        if ($r['src'] === 'cost' && $r['rpath'] === 'overhead') {
            $oh = (float) $r['rate'];
        } elseif ($r['src'] === 'cost' && $r['rpath'] === 'margin') {
            $mg = (float) $r['rate'];
        }
    }
    $F = $fold ? (1 + $oh / 100) * (1 + $mg / 100) : 1;
    foreach ($all as $r) {
        $v = (float) $r['rate'];
        if ($r['src'] === 'cost') {
            if ($fold) {
                if ($r['rpath'] === 'overhead' || $r['rpath'] === 'margin') {
                    $v = 0;
                } elseif ($r['unit'] !== '%' && $r['unit'] !== 'km') {
                    $v = round($v * $F, 4);
                }
            }
            engine_path_set($cost, $r['rpath'], $v);
        } else {
            engine_path_set($rate, $r['rpath'], $v);
        }
    }
    return array('cost' => $cost, 'rate' => $rate, 'F' => round($F, 6));
}

/**
 * The box catalogue for the engine, from MySQL: which built-in boxes are hidden or changed, the boxes made in the
 * Box builder (their full definition), and the price adjustments of the Price master.
 */
function engine_catalog()
{
    $custom = array();
    $over = array();
    $adj = array('g' => (float) num(setting('box_price_adj', 0)), 'box' => array(), 'tier' => array());
    foreach (rows('SELECT * FROM boxes ORDER BY id') as $b) {
        if ((float) $b['price_adj'] != 0) {
            $adj['box'][$b['code']] = (float) $b['price_adj'];
        }
        $m = $b['model_json'] ? json_decode($b['model_json'], true) : null;
        if (is_array($m) && isset($m['id'])) {
            $m['code'] = $b['code'];
            $m['name'] = $b['name'];
            $m['blurb'] = (string) $b['blurb'];
            $m['hidden'] = $b['status'] !== 'Live';
            $custom[] = $m;
            continue;
        }
        $o = array('name' => $b['name'], 'blurb' => (string) $b['blurb'], 'hidden' => $b['status'] !== 'Live', 'def' => array((int) $b['def_h'], (int) $b['def_w'], (int) $b['def_d']));
        if (is_array($m) && $m) {
            $o['x'] = $m; // what the Box builder changed on a built-in box (its lists of standard sizes and the like)
        }
        if ($b['max_w'] > 0 && $b['max_h'] > 0 && $b['max_d'] > 0) {
            $o['lim'] = array('H' => array((int) $b['min_h'], (int) $b['max_h']), 'W' => array((int) $b['min_w'], (int) $b['max_w']), 'D' => array((int) $b['min_d'], (int) $b['max_d']));
        }
        $over[$b['code']] = $o;
    }
    foreach (rows('SELECT code, price_adj FROM box_tiers') as $t) {
        if ((float) $t['price_adj'] != 0) {
            $adj['tier'][$t['code']] = (float) $t['price_adj'];
        }
    }
    // the rates of builder-made boxes that the super admin changed in the Box builder (Cost management)
    $ux = val("SELECT data FROM engine_store WHERE k = 'b360-unit-rates-v1'");
    $ux = $ux ? json_decode($ux, true) : null;
    // the Cost management masters (markup, wastage, production, charges, Price Master), as the engine keeps them
    $cmx = val("SELECT data FROM engine_store WHERE k = 'b360-cmx249-v1'");
    return array('custom' => $custom, 'over' => $over, 'adj' => $adj, 'uxr' => is_array($ux) && $ux ? $ux : null, 'cmx' => $cmx ? (string) $cmx : null);
}

/* ---------- the engine as a client's browser gets it: no cost rate, overhead or margin inside ---------- */

/** The end of the { ... } block that starts at $at in JavaScript source, minding quoted text. Returns the position after the closing brace, or -1. */
function engine_js_block_end($src, $at)
{
    $n = strlen($src);
    $depth = 0;
    for ($i = $at; $i < $n; $i++) {
        $c = $src[$i];
        if ($c === '{') {
            $depth++;
        } elseif ($c === '}') {
            if (--$depth === 0) {
                return $i + 1;
            }
        } elseif ($c === "'" || $c === '"' || $c === '`') {
            for ($i++; $i < $n && $src[$i] !== $c; $i++) {
                if ($src[$i] === '\\') {
                    $i++;
                }
            }
        }
    }
    return -1;
}

/** A plain JavaScript object literal (bare or single-quoted keys, numbers and single-quoted text) as a PHP array, or null. */
function engine_js_literal($lit)
{
    $j = preg_replace("/'((?:[^'\\\\]|\\\\.)*)'/", '"$1"', $lit);
    $j = preg_replace('/([{,]\s*)([A-Za-z_][A-Za-z0-9_]*)\s*:/', '$1"$2":', $j);
    $a = json_decode($j, true);
    return is_array($a) ? $a : null;
}

/** Selling rates only: every money rate of the cost table times the factor; sizes, yields and percentages stay; overhead and margin become 0. */
function engine_fold_defaults($a, $F, $path = '')
{
    foreach ($a as $k => $v) {
        $p = $path === '' ? (string) $k : $path . '.' . $k;
        if (is_array($v)) {
            $a[$k] = engine_fold_defaults($v, $F, $p);
        } elseif (is_int($v) || is_float($v)) {
            if ($p === 'overhead' || $p === 'margin') {
                $a[$k] = 0;
            } elseif (strpos($p, 'sheet.') !== 0 && !in_array($p, array('yield', 'consum', 'ship.radius'), true)) {
                $a[$k] = round($v * $F, 4);
            }
        }
    }
    return $a;
}

function engine_overlay($a, $b)
{
    foreach ($b as $k => $v) {
        if (is_array($v) && isset($a[$k]) && is_array($a[$k])) {
            $a[$k] = engine_overlay($a[$k], $v);
        } elseif (!is_array($v) && array_key_exists($k, $a) && !is_array($a[$k])) {
            $a[$k] = $v;
        }
    }
    return $a;
}

/**
 * The engine file for a client, a partner or a visitor: the cost tables written inside it are replaced by selling rates,
 * so neither Boxkart's cost rates nor the overhead and margin (alone or multiplied together) reach that browser.
 * Returns the changed source, or null when a table was not found exactly once (then nothing is served).
 */
function engine_client_source($src)
{
    $c = engine_costing(true);
    $F = (float) $c['F'];
    $num = function ($v) {
        return rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
    };
    // 1. the cost table
    $at = strpos($src, 'const COST_DEF = {');
    if ($at === false || strpos($src, 'const COST_DEF = {', $at + 5) !== false) {
        return null;
    }
    $a = $at + strlen('const COST_DEF = ');
    $b = engine_js_block_end($src, $a);
    $def = $b > 0 ? engine_js_literal(substr($src, $a, $b - $a)) : null;
    if (!$def || !isset($def['board'], $def['overhead'], $def['margin'])) {
        return null;
    }
    $sell = engine_overlay(engine_fold_defaults($def, $F), $c['cost']);
    $sell['overhead'] = 0;
    $sell['margin'] = 0;
    $src = substr($src, 0, $a) . json_encode($sell) . substr($src, $b);
    // 2. shutter designs
    if (!preg_match_all('/const SD_COST = (\{[^{}]*\});/', $src, $m, PREG_OFFSET_CAPTURE) || count($m[0]) !== 1) {
        return null;
    }
    $sd = engine_js_literal($m[1][0][0]);
    if (!$sd) {
        return null;
    }
    foreach ($sd as $k => $v) {
        $sd[$k] = round($v * $F, 4);
    }
    $src = substr($src, 0, $m[1][0][1]) . json_encode($sd) . substr($src, $m[1][0][1] + strlen($m[1][0][0]));
    // 3. Gola channel routing
    $g = "name:'Gola channel routing and front prep', qty:1, unit:'box', rate:120, cost:120}";
    if (substr_count($src, $g) !== 1) {
        return null;
    }
    $gv = $num(120 * $F);
    $src = str_replace($g, "name:'Gola channel routing and front prep', qty:1, unit:'box', rate:" . $gv . ', cost:' . $gv . '}', $src);
    // 4. the rates of builder-made boxes
    $at = strpos($src, 'const UX_RATE_DEF = {');
    if ($at === false || strpos($src, 'const UX_RATE_DEF = {', $at + 5) !== false) {
        return null;
    }
    $a = $at + strlen('const UX_RATE_DEF = ');
    $b = engine_js_block_end($src, $a);
    if ($b < 0) {
        return null;
    }
    $n = 0;
    $ux = preg_replace_callback('/\br:(\d+(?:\.\d+)?)/', function ($x) use ($F, $num, &$n) {
        $n++;
        return 'r:' . $num($x[1] * $F);
    }, substr($src, $a, $b - $a));
    if ($n < 10) {
        return null;
    }
    return substr($src, 0, $a) . $ux . substr($src, $b);
}

/** The client's copy of the engine, built when the engine file or a rate changes and kept in uploads/cache. Returns array(path, tag) or null. */
function engine_client_file()
{
    $raw = __DIR__ . '/../assets/engine/engine.html';
    $c = engine_costing(true);
    $tag = md5('v1|' . filemtime($raw) . '|' . filesize($raw) . '|' . json_encode($c['cost']) . '|' . $c['F']);
    $dir = __DIR__ . '/../uploads/cache';
    $file = $dir . '/engine_' . $tag . '.html';
    if (!is_file($file)) {
        $out = engine_client_source((string) file_get_contents($raw));
        if ($out === null) {
            return null;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        foreach ((array) glob($dir . '/engine_*.html') as $old) {
            @unlink($old);
        }
        if (@file_put_contents($file . '.tmp', $out) === false || !@rename($file . '.tmp', $file)) {
            return array(null, $tag, $out);
        }
    }
    return array($file, $tag, null);
}

/* ---------- Materials & brands (engine v266): the material list and the brand and shade list, kept in engine_store ---------- */

/** The two stored lists as array(key => json or null) */
function engine_mats()
{
    $o = array('b360-mats-v1' => null, 'b360-matm266-v1' => null);
    foreach (rows("SELECT k, data FROM engine_store WHERE k IN ('b360-mats-v1', 'b360-matm266-v1')") as $r) {
        if (is_array(json_decode($r['data'], true))) {
            $o[$r['k']] = (string) $r['data'];
        }
    }
    return $o;
}
/**
 * A script for the top of the engine page: every browser (office, client, partner, visitor) starts the engine with the
 * material, brand and shade lists of the database, never with an old copy of its own. Holds names, thicknesses, brands,
 * shades and selling rates only. Returns array(html, tag).
 */
function engine_mats_script()
{
    $m = engine_mats();
    $js = '';
    foreach ($m as $k => $v) {
        $js .= $v === null ? 'localStorage.removeItem(' . json_encode($k) . ');' : 'localStorage.setItem(' . json_encode($k) . ',' . json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . ');';
    }
    return array('<script id="php-mats">try{' . $js . '}catch(e){}</script>', substr(md5(json_encode($m)), 0, 10));
}
/**
 * Cost lines for materials added in Materials & brands. $cost is the engine's costing sheet; a material that has no
 * line in cost_rates yet gets one, so its purchase price is kept, shown in Costing and rates and sent to every browser.
 * Returns the number of lines added.
 */
function engine_mats_cost_rows($cost, $who)
{
    $tpl = array('board' => 'board.', 'back' => 'back.', 'lam' => 'lam.', 'edge' => 'edge.', 'hinge' => 'hw.hinge.', 'channel' => 'hw.channel.', 'lift' => 'hw.lift.', 'handle' => 'hw.handle.');
    $have = array();
    foreach (rows("SELECT rpath FROM cost_rates WHERE src = 'cost'") as $r) {
        $have[$r['rpath']] = 1;
    }
    $want = array();
    foreach (array('board', 'back', 'lam', 'edge') as $g) {
        if (isset($cost[$g]) && is_array($cost[$g])) {
            foreach ($cost[$g] as $k => $v) {
                if (is_numeric($v) && preg_match('/^[a-z0-9]{1,20}\|[a-z0-9.]{1,20}$/i', (string) $k)) {
                    $want[$tpl[$g] . $k] = array($g, (float) $v);
                }
            }
        }
    }
    foreach (array('hinge', 'channel', 'lift', 'handle') as $g) {
        if (isset($cost['hw'][$g]) && is_array($cost['hw'][$g])) {
            foreach ($cost['hw'][$g] as $k => $v) {
                if (is_numeric($v) && preg_match('/^[a-z0-9]{1,20}$/i', (string) $k)) {
                    $want[$tpl[$g] . $k] = array($g, (float) $v);
                }
            }
        }
    }
    $n = 0;
    foreach ($want as $path => $w) {
        if (isset($have[$path]) || strlen($path) > 60) {
            continue;
        }
        $like = row("SELECT grp, unit, seq FROM cost_rates WHERE src = 'cost' AND rpath LIKE ? ORDER BY seq DESC LIMIT 1", array($tpl[$w[0]] . '%'));
        if (!$like) {
            continue;
        }
        $v = max(0, min(10000000, round($w[1], 2)));
        insert('cost_rates', array('src' => 'cost', 'rpath' => $path, 'grp' => $like['grp'], 'label' => mb_substr(substr($path, strlen($tpl[$w[0]])), 0, 90), 'unit' => $like['unit'], 'rate' => $v, 'def_rate' => $v, 'seq' => (int) $like['seq'] + 1,
            'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => mb_substr($who, 0, 80)));
        $n++;
    }
    if ($n) {
        engine_mats_labels();
    }
    return $n;
}
/** Give the cost lines of added materials their names from the material list (a line starts with its key as the name). */
function engine_mats_labels()
{
    $m = engine_mats();
    $M = $m['b360-mats-v1'] ? json_decode($m['b360-mats-v1'], true) : array();
    if (!is_array($M)) {
        return;
    }
    $name = function ($sec, $k) use ($M) {
        return isset($M[$sec][$k]) && is_array($M[$sec][$k]) && !empty($M[$sec][$k]['added']) && !empty($M[$sec][$k]['n']) ? trim((string) $M[$sec][$k]['n']) : '';
    };
    $hw = array('hinge' => 'Hinge', 'channel' => 'Drawer channel, pair', 'lift' => 'Lift-up stay');
    foreach (rows("SELECT id, rpath, label FROM cost_rates WHERE src = 'cost' AND (rpath LIKE 'board.%' OR rpath LIKE 'back.%' OR rpath LIKE 'lam.%' OR rpath LIKE 'edge.%' OR rpath LIKE 'hw.hinge.%' OR rpath LIKE 'hw.channel.%' OR rpath LIKE 'hw.lift.%' OR rpath LIKE 'hw.handle.%')") as $r) {
        $lab = '';
        if (preg_match('/^(board|back|edge)\.([a-z0-9]+)\|([0-9.]+)$/i', $r['rpath'], $x)) {
            $n = $name($x[1], $x[2]);
            $lab = $n !== '' ? $n . ' ' . $x[3] . ' mm' : '';
        } elseif (preg_match('/^lam\.(inner|outer)\|([a-z0-9]+)$/i', $r['rpath'], $x)) {
            $n = $name($x[1], $x[2]);
            $lab = $n !== '' ? ($x[1] === 'inner' ? 'Inside · ' : 'Outside · ') . $n : '';
        } elseif (preg_match('/^hw\.(hinge|channel|lift)\.([a-z0-9]+)$/i', $r['rpath'], $x)) {
            $n = $name('hw', $x[2]);
            $lab = $n !== '' ? $hw[$x[1]] . ' · ' . $n : '';
        } elseif (preg_match('/^hw\.handle\.([a-z0-9]+)$/i', $r['rpath'], $x)) {
            $n = $name('handle', $x[1]);
            $lab = $n !== '' ? 'Handle · ' . $n : '';
        }
        $lab = mb_substr($lab, 0, 90);
        if ($lab !== '' && $lab !== $r['label']) {
            q('UPDATE cost_rates SET label = ? WHERE id = ?', array($lab, $r['id']));
        }
    }
}
