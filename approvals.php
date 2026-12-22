<?php
/** Boxkart · Home › Approvals: everything that waits for this login's decision, oldest first (the HTML's apPage265) */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Approvals', 'active' => 'approvals');
include __DIR__ . '/includes/header.php';
$K = ap_kinds();
$L = ap_items();
$late = 0;
$kinds = array();
foreach ($L as $i => $x) {
    $L[$i]['days'] = (int) floor(max(0, time() - strtotime($x['at'])) / 86400);
    $L[$i]['over'] = $L[$i]['days'] > $K[$x['k']][2];
    $late += $L[$i]['over'] ? 1 : 0;
    $kinds[$x['k']] = (isset($kinds[$x['k']]) ? $kinds[$x['k']] : 0) + 1;
}
$f = get('f') === 'late' || isset($kinds[get('f')]) ? get('f') : 'all';
echo '<div class="panel">';
echo panel_head('Approvals', 'Everything that waits for your decision, oldest first. Each kind has a target in days.');
echo stats(array(array('Waiting for a decision', count($L)), array('Past their target', $late . ($late ? ' · act on these first' : '')), array('Kinds', count($kinds))));
if (!$L) {
    echo '<div class="empty">Nothing is waiting for your decision.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
echo '<div style="display:flex;gap:6px;flex-wrap:wrap;margin:4px 0 12px">';
foreach (array('all' => 'All (' . count($L) . ')', 'late' => 'Past target (' . $late . ')') as $k => $t) {
    echo '<a class="btn ' . ($f === $k ? '' : 'ghost ') . 'sm" href="approvals.php?f=' . e($k) . '">' . e($t) . '</a>';
}
foreach ($kinds as $k => $n) {
    echo '<a class="btn ' . ($f === $k ? '' : 'ghost ') . 'sm" href="approvals.php?f=' . e($k) . '">' . e($K[$k][0] . ' (' . $n . ')') . '</a>';
}
echo '</div>';
$r = array();
$hr = array();
foreach ($L as $x) {
    if ($f !== 'all' && ($f === 'late' ? !$x['over'] : $x['k'] !== $f)) {
        continue;
    }
    $kk = $K[$x['k']];
    $r[] = array('<b>' . e($x['title']) . '</b><span class="sub">' . e($x['sub']) . '</span>', e($kk[0]), e($kk[1]), e(ap_age($x['at'])), $kk[2] . ' day' . ($kk[2] === 1 ? '' : 's'), $x['over'] ? pill('Past target', 'red') : pill('On time', 'green'));
    $hr[] = can_open($x['link']) ? $x['link'] : null;
}
echo tbl(array(array('t' => 'What', 'w' => 1), array('t' => 'Kind'), array('t' => 'Who decides'), array('t' => 'Waiting'), array('t' => 'Target'), array('t' => '')), $r, $hr, 'None of this kind.');
echo '</div>';
include __DIR__ . '/includes/footer.php';
