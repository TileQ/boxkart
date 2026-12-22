<?php
/**
 * Boxkart · small building blocks every screen uses: pills, bars, stat tiles, tables, tabs, form fields
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
/** Status pill. The colour follows the status word. */
function pill($text, $color = null)
{
    static $map = array(
        'New' => 'grey', 'Contacted' => 'grey', 'Qualified' => 'blue', 'Measurement' => 'blue', 'Quoted' => 'amber', 'Negotiation' => 'amber',
        'Won' => 'green', 'Lost' => 'red', 'Approved' => 'green', 'Pending' => 'amber', 'Completed' => 'green', 'In progress' => 'amber',
        'Not started' => 'grey', 'On hold' => 'red', 'Delayed' => 'red', 'Ready' => 'green', 'Dispatched' => 'grey', 'Delivered' => 'green',
        'In transit' => 'amber', 'Cleared' => 'green', 'Bounced' => 'red', 'Client-supplied' => 'purple', 'Factory purchase' => 'green',
        'Finished goods' => 'green', 'Part dispatch' => 'amber', 'Return' => 'grey', 'Scrap' => 'grey', 'Active' => 'green', 'Inactive' => 'grey',
        'Breach' => 'red', 'On track' => 'green', 'Estimate' => 'grey', 'Billing' => 'amber', 'Billed' => 'green', 'Unbilled' => 'amber',
        'Clear' => 'green', '0-30 days' => 'green', '31-60 days' => 'amber', '61-90 days' => 'red', '90+ days' => 'red',
        'Yes' => 'green', 'Needs approval' => 'red', 'Mandatory' => 'green', 'Issued' => 'green', 'Closed' => 'green',
        'Met' => 'green', 'Behind' => 'amber', 'At risk' => 'red', 'upcoming' => 'grey', 'Draft' => 'grey', 'Awaiting estimate' => 'purple',
        'Create' => 'green', 'Update' => 'amber', 'Rejected' => 'red', 'No change' => 'grey', 'Not billable' => 'grey',
    );
    if ($color === null) {
        $color = isset($map[$text]) ? $map[$text] : 'grey';
    }
    return '<span class="pill p-' . e($color) . '">' . e($text) . '</span>';
}

/** Progress bar with the percentage after it. */
function bar($pct, $late = false)
{
    $pct = (int) round($pct);
    return '<span class="bar"><i class="' . ($late ? 'late' : '') . '" style="width:' . max(0, min(100, $pct)) . '%"></i></span>' . $pct . '%';
}

/** Row of stat tiles: array(array('Label', 'value'), ...) — values are escaped. */
function stats($items)
{
    $h = '<div class="stats">';
    foreach ($items as $s) {
        $h .= '<div class="stat"><i>' . e($s[0]) . '</i><b>' . e($s[1]) . '</b></div>';
    }
    return $h . '</div>';
}

/**
 * A table.
 *   $cols  array(array('t' => 'Heading', 'n' => 1 (right aligned), 'w' => 1 (wrapping text)), ...)
 *   $rows  array of rows; each cell is ready-made HTML (escape text with e() before passing it)
 *   $hrefs optional address per row; the whole row then opens it
 */
function tbl($cols, $rows, $hrefs = null, $empty = 'Nothing here yet.')
{
    if (!$rows) {
        return '<div class="tblwrap"><div class="empty">' . e($empty) . '</div></div>';
    }
    $h = '<div class="tblwrap"><table><thead><tr>';
    foreach ($cols as $c) {
        $h .= '<th class="' . (!empty($c['n']) ? 'num' : '') . '">' . (!empty($c['raw']) ? $c['t'] : e($c['t'])) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach ($rows as $i => $r) {
        $href = ($hrefs && !empty($hrefs[$i])) ? $hrefs[$i] : '';
        $h .= $href ? '<tr class="link" data-href="' . e($href) . '">' : '<tr>';
        foreach (array_values($r) as $j => $cell) {
            $cls = (!empty($cols[$j]['n']) ? 'num ' : '') . (!empty($cols[$j]['w']) ? 'w' : '');
            $h .= '<td class="' . trim($cls) . '">' . $cell . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
}

/** Label / value list: array(array('Label', '<html>'), ...) — values are ready-made HTML. */
function kv($items)
{
    $h = '<div class="kv">';
    foreach ($items as $x) {
        $h .= '<i>' . e($x[0]) . '</i><span>' . $x[1] . '</span>';
    }
    return $h . '</div>';
}

/** Tab strip. $tabs is key => label (or key => array(label, count)). $param is the name the chosen tab travels under. */
function tabs($base, $tabs, $current, $extra = '', $param = 'tab')
{
    $sep = strpos($base, '?') === false ? '?' : '&';
    $h = '<div class="tabs">';
    foreach ($tabs as $k => $t) {
        $label = is_array($t) ? $t[0] : $t;
        $cnt = (is_array($t) && $t[1] !== null) ? '<span class="cnt">' . e($t[1]) . '</span>' : '';
        $h .= '<a class="' . ($k === $current ? 'on' : '') . '" href="' . e($base . $sep . $param . '=' . $k . $extra) . '">' . e($label) . $cnt . '</a>';
    }
    return $h . '</div>';
}

/** Section heading inside a panel. */
function sec($title)
{
    return '<div class="sec">' . e($title) . '</div>';
}

/** The heading block of a module page. $actions is ready-made HTML. */
function panel_head($title, $note, $actions = '')
{
    return '<div class="phead"><div><h2>' . e($title) . '</h2><p class="note">' . e($note) . '</p></div><div class="tools">' . $actions . '</div></div>';
}

/** The search box that filters the rows of the table under it. */
function search_box($placeholder = 'Search')
{
    return '<input class="search" type="search" placeholder="' . e($placeholder) . '" data-filter-table>';
}

// ---- form fields -----------------------------------------------------------
function f_attrs($o)
{
    $a = '';
    if (!empty($o['required'])) {
        $a .= ' required';
    }
    if (!empty($o['readonly'])) {
        $a .= ' readonly';
    }
    if (isset($o['placeholder'])) {
        $a .= ' placeholder="' . e($o['placeholder']) . '"';
    }
    if (isset($o['min'])) {
        $a .= ' min="' . e($o['min']) . '"';
    }
    if (isset($o['step'])) {
        $a .= ' step="' . e($o['step']) . '"';
    }
    if (isset($o['max'])) {
        $a .= ' max="' . e($o['max']) . '"';
    }
    if (isset($o['maxlength'])) {
        $a .= ' maxlength="' . (int) $o['maxlength'] . '"';
    }
    if (isset($o['id'])) {
        $a .= ' id="' . e($o['id']) . '"';
    }
    if (isset($o['list'])) {
        $a .= ' list="' . e($o['list']) . '"';
    }
    if (isset($o['attr'])) {
        $a .= ' ' . $o['attr'];
    }
    return $a;
}

function f_wrap($label, $inner, $o)
{
    return '<div class="f' . (!empty($o['full']) ? ' full' : '') . '"><label class="' . (!empty($o['required']) ? 'req' : '') . '">' . e($label) . '</label>' . $inner
        . (isset($o['help']) ? '<span class="help">' . e($o['help']) . '</span>' : '') . '</div>';
}

function f_input($name, $label, $value = '', $o = array())
{
    $type = isset($o['type']) ? $o['type'] : 'text';
    return f_wrap($label, '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . f_attrs($o) . '>', $o);
}

/** $options: a list of names, or value => label when $o['assoc'] is set. */
function f_select($name, $label, $options, $value = '', $o = array())
{
    $h = '<select name="' . e($name) . '"' . f_attrs($o) . '>';
    if (isset($o['blank'])) {
        $h .= '<option value="">' . e($o['blank']) . '</option>';
    }
    foreach ($options as $k => $v) {
        $val = !empty($o['assoc']) ? $k : $v;
        $h .= '<option value="' . e($val) . '"' . ((string) $val === (string) $value ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return f_wrap($label, $h . '</select>', $o);
}

function f_area($name, $label, $value = '', $o = array())
{
    $rows = isset($o['rows']) ? (int) $o['rows'] : 2;
    return f_wrap($label, '<textarea name="' . e($name) . '" rows="' . $rows . '"' . f_attrs($o) . '>' . e($value) . '</textarea>', $o);
}

/** Bottom of a form: Cancel and Save. */
function form_foot($save, $cancel_url)
{
    return '<div class="mfoot"><a class="btn ghost" href="' . e($cancel_url) . '">Cancel</a><button class="btn" type="submit">' . e($save) . '</button></div>';
}

/** A small button that posts one action (approve, release, delete ...). */
function post_button($action_url, $fields, $label, $class = 'mini', $confirm = '')
{
    $h = '<form method="post" action="' . e($action_url) . '" class="inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h . '<button class="' . e($class) . '" type="submit">' . e($label) . '</button></form>';
}
