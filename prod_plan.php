<?php
/** Boxkart · Production planning: every order in the factory with its dates, priority and progress */
require __DIR__ . '/includes/init.php';

$list = prod_orders("AND o.stage IN ('pay', 'design', 'prod')");
usort($list, function ($a, $b) {
    $pa = array('Urgent' => 0, 'High' => 1, 'Normal' => 2);
    $x = $pa[$a['priority']] - $pa[$b['priority']];
    return $x ? $x : strcmp($a['need_by'] ? $a['need_by'] : '9999', $b['need_by'] ? $b['need_by'] : '9999');
});
$in = $late = $pieces = $coming = 0;
foreach ($list as $o) {
    if ($o['stage'] === 'prod') {
        $in++;
        $pieces += $o['n_pieces'] - $o['n_packed'];
        $late += $o['late'] ? 1 : 0;
    } else {
        $coming++;
    }
}
$page = array('title' => 'Production planning', 'crumb' => 'Production and delivery', 'active' => 'opplan');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Production Planning', 'Orders in the factory and the ones coming up, most urgent first. Set the planned dates and the priority; the factory works in this order.', search_box('Find a project')) ?>
  <?= stats(array(array('In production', $in), array('Pieces still to pack', $pieces), array('Past the needed date', $late), array('Coming up (payment due)', $coming))) ?>
  <form method="post" action="prod_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="plan">
<?php
$out = array();
foreach ($list as $o) {
    $id = (int) $o['id'];
    $sel = '<select name="priority[' . $id . ']">';
    foreach (array('Normal', 'High', 'Urgent') as $p) {
        $sel .= '<option' . ($o['priority'] === $p ? ' selected' : '') . '>' . $p . '</option>';
    }
    $out[] = array('<a href="prod_order.php?id=' . $id . '" style="font-weight:650;color:var(--green-dark)">' . e($o['order_no']) . '</a><span class="sub">' . e($o['title']) . '</span>', e($o['company']), order_pill($o['stage']),
        $o['need_by'] ? '<span' . ($o['late'] ? ' style="color:#ab322d;font-weight:650"' : '') . '>' . d($o['need_by']) . '</span>' : '—', $o['n_pieces'] ? $o['n_packed'] . ' / ' . $o['n_pieces'] : qty($o['pieces']),
        $o['stage'] === 'prod' ? prod_bar($o['progress']) : '—', $sel . '</select>',
        '<input type="date" name="plan_start[' . $id . ']" value="' . e($o['plan_start']) . '">', '<input type="date" name="plan_end[' . $id . ']" value="' . e($o['plan_end']) . '">');
}
echo tbl(array(array('t' => 'Order'), array('t' => 'Client'), array('t' => 'Stage'), array('t' => 'Needed by'), array('t' => 'Packed'), array('t' => 'Progress'), array('t' => 'Priority'), array('t' => 'Planned start'), array('t' => 'Planned finish')), $out, null, 'No order is in production or waiting for its advance.');
if ($list): ?>
    <div class="mfoot"><button class="btn" type="submit">Save the plan</button></div>
<?php endif; ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
