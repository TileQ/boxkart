<?php
/** Boxkart · Problems: what the factory and the site reported, and the office's answer */
require __DIR__ . '/includes/init.php';

$tab = get('tab') === 'closed' ? 'closed' : 'open';
$list = rows('SELECT pr.*, p.code, o.order_no, c.company FROM order_problems pr JOIN orders o ON o.id = pr.order_id JOIN jw_clients c ON c.id = o.client_id LEFT JOIN order_pieces p ON p.id = pr.piece_id
               WHERE pr.status = ? ORDER BY pr.id DESC LIMIT 200', array($tab === 'open' ? 'Open' : 'Closed'));
$n = (int) val("SELECT COUNT(*) FROM order_problems WHERE status = 'Open'");
$page = array('title' => 'Problems', 'crumb' => 'Production and delivery', 'active' => 'probs');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Problems', 'Damage, wrong sizes, missing parts and short deliveries reported by the factory and the site. The office answers and closes each one.', search_box()) ?>
  <?= tabs('prod_problems.php', array('open' => array('Open', $n), 'closed' => 'Closed'), $tab) ?>
<?php
$out = array();
foreach ($list as $pr) {
    $act = '—';
    if ($pr['status'] === 'Open' && is_office()) {
        $act = '<form method="post" action="prod_action.php" class="inline" style="display:flex;gap:6px">' . csrf_field() . '<input type="hidden" name="do" value="close"><input type="hidden" name="pid" value="' . (int) $pr['id'] . '"><input name="answer" placeholder="What was done" maxlength="300" required style="width:200px"><button class="mini go" type="submit">Close</button></form>';
    } elseif ($pr['status'] === 'Closed') {
        $act = e($pr['answer']) . '<span class="sub">' . e($pr['closed_by']) . ' · ' . d($pr['closed_at']) . '</span>';
    }
    $out[] = array(d($pr['raised_at']), '<a href="prod_order.php?id=' . (int) $pr['order_id'] . '" style="font-weight:650;color:var(--green-dark)">' . e($pr['order_no']) . '</a><span class="sub">' . e($pr['company']) . '</span>',
        pill($pr['place'] === 'site' ? 'Site' : 'Factory', $pr['place'] === 'site' ? 'blue' : 'purple'), '<b>' . e($pr['kind']) . '</b>' . ($pr['code'] ? '<span class="sub">' . e($pr['code']) . '</span>' : ''), e($pr['note']), e($pr['raised_by']), $act);
}
echo tbl(array(array('t' => 'When'), array('t' => 'Order'), array('t' => 'Where'), array('t' => 'Problem'), array('t' => 'Details'), array('t' => 'By'), array('t' => $tab === 'open' ? 'Answer' : 'What was done')), $out, null, $tab === 'open' ? 'No open problem.' : 'Nothing closed yet.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
