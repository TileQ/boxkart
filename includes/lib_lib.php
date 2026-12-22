<?php
/**
 * Boxkart · Material library: the rules in one place.
 * One material, three prices, each from its buy rate:
 *   Units           the costing margin, used when boxes are costed
 *   Finished panels buy rate + overheads + the panels markup, rounded to ₹10
 *   Material Mart   the typed sell rate; when none is typed, buy rate + the Mart markup, rounded to ₹10
 * Stock is kept per option (thickness) and colour, and changes only through a purchase or an issue.
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}

function lib_use_names()
{
    return array('buy' => 'Purchase', 'units' => 'Used for units', 'panels' => 'Finished panels', 'mart' => 'Material Mart sale', 'adjust' => 'Damage / adjustment', 'ret' => 'Returned to stock');
}

function lib_categories()
{
    static $c = null;
    if ($c === null) {
        $c = array();
        foreach (rows('SELECT * FROM lib_categories ORDER BY sort_order') as $r) {
            $c[$r['code']] = $r;
        }
    }
    return $c;
}

function lib_r10($v)
{
    return round($v / 10) * 10;
}

/** A markup typed in a form: empty means "not set" (null), otherwise 0 to 300. */
function lib_markup_or_null($v)
{
    $v = trim((string) $v);
    return ($v === '' || !is_numeric($v)) ? null : max(0, min(300, (float) $v));
}

/** The Material Mart markup of an item: its own, else its group's, else the general one. */
function lib_mart_markup($item)
{
    if ($item['mart_markup'] !== null) {
        return (float) $item['mart_markup'];
    }
    $cats = lib_categories();
    if (isset($cats[$item['cat']]) && $cats[$item['cat']]['mart_markup'] !== null) {
        return (float) $cats[$item['cat']]['mart_markup'];
    }
    return (float) setting('markup_mart', 12);
}

/** What clients see for one option: array(price, source typed|buy|none, markup). */
function lib_sell($opt, $markup)
{
    if ($opt['sell_rate'] > 0) {
        return array((float) $opt['sell_rate'], 'typed', $markup);
    }
    if ($opt['buy_rate'] > 0) {
        return array(lib_r10($opt['buy_rate'] * (1 + $markup / 100)), 'buy', $markup);
    }
    return array(0, 'none', $markup);
}

/** The finished-panel price of a buy rate. */
function lib_panel_price($buy)
{
    return $buy > 0 ? lib_r10($buy * (1 + (float) setting('cost_overhead', 10) / 100) * (1 + (float) setting('markup_panels', 15) / 100)) : 0;
}

/** Items with their options and stock. $where starts with AND. */
function lib_items($where = '', $params = array())
{
    $items = rows("SELECT i.*, c.name AS cat_name, c.grp FROM lib_items i JOIN lib_categories c ON c.code = i.cat WHERE 1 = 1 $where ORDER BY c.sort_order, i.sort_order, i.id", $params);
    if (!$items) {
        return array();
    }
    $ids = array();
    foreach ($items as $i) {
        $ids[] = (int) $i['id'];
    }
    $opts = array();
    foreach (rows('SELECT o.*, (SELECT COALESCE(SUM(s.qty), 0) FROM lib_stock s WHERE s.option_id = o.id) AS stock FROM lib_item_options o WHERE o.item_id IN (' . implode(',', $ids) . ') ORDER BY o.sort_order, o.id') as $o) {
        $opts[$o['item_id']][] = $o;
    }
    foreach ($items as &$i) {
        $i['opts'] = isset($opts[$i['id']]) ? $opts[$i['id']] : array();
        $i['markup'] = lib_mart_markup($i);
    }
    unset($i);
    return $items;
}

function lib_item($id)
{
    $r = lib_items('AND i.id = ?', array((int) $id));
    return $r ? $r[0] : null;
}

/** "Label: value" lines of a specification as pairs. */
function lib_spec_rows($spec)
{
    $out = array();
    foreach (preg_split('/\n/', (string) $spec) as $l) {
        $p = strpos($l, ':');
        $row = $p > 0 ? array(trim(substr($l, 0, $p)), trim(substr($l, $p + 1))) : array('', trim($l));
        if ($row[1] !== '') {
            $out[] = $row;
        }
    }
    return $out;
}

function lib_colours($item)
{
    return array_values(array_filter(array_map('trim', explode(',', (string) $item['colours']))));
}

/**
 * Move stock in (+) or out (-). Call inside a transaction.
 * Returns the quantity of that option now on hand (all colours).
 */
function lib_stock_move($m)
{
    $lvl = row('SELECT id, qty FROM lib_stock WHERE option_id = ? AND colour = ? FOR UPDATE', array($m['option_id'], $m['colour']));
    if ($lvl) {
        q('UPDATE lib_stock SET qty = ? WHERE id = ?', array(round($lvl['qty'] + $m['qty'], 2), $lvl['id']));
    } else {
        insert('lib_stock', array('option_id' => $m['option_id'], 'colour' => $m['colour'], 'qty' => round($m['qty'], 2)));
    }
    $u = current_user();
    $m['by_name'] = $u ? $u['name'] : 'Boxkart';
    insert('lib_stock_moves', $m);
    return (float) val('SELECT COALESCE(SUM(qty), 0) FROM lib_stock WHERE option_id = ?', array($m['option_id']));
}
