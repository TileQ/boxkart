<?php
/** Boxkart · Customers · Login requests: firms asking for a client login */
require __DIR__ . '/includes/init.php';

$tab = in_array(get('tab'), array('Received', 'Approved', 'Rejected', 'all'), true) ? get('tab') : 'Received';
$n = pairs('SELECT status, COUNT(*) FROM login_requests GROUP BY status');
$list = $tab === 'all' ? rows('SELECT * FROM login_requests ORDER BY id DESC LIMIT 300') : rows('SELECT * FROM login_requests WHERE status = ? ORDER BY id DESC LIMIT 300', array($tab));
$g = function ($k) use ($n) {
    return isset($n[$k]) ? (int) $n[$k] : 0;
};
$page = array('title' => 'Login requests', 'crumb' => 'Customers', 'active' => 'apps');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Login requests', 'Designers, dealers and contractors who ask for a client login. Approving makes the client account and its login; the firm is matched to an existing client by phone.', search_box()) ?>
  <details class="box" style="margin-top:16px"><summary style="cursor:pointer;font-weight:650">+ Enter a request for a firm that phoned</summary>
    <form method="post" action="crm_action.php" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="do" value="req_add">
      <div class="form" style="grid-template-columns:repeat(3,1fr)">
        <?= f_input('firm', 'Firm', '', array('required' => 1, 'maxlength' => 150)) ?><?= f_input('contact', 'Contact name', '', array('required' => 1, 'maxlength' => 100)) ?><?= f_input('phone', 'Mobile', '', array('required' => 1, 'maxlength' => 20)) ?>
        <?= f_input('email', 'Email', '', array('type' => 'email', 'maxlength' => 120)) ?><?= f_input('gstin', 'GSTIN', '', array('maxlength' => 20)) ?><?= f_input('city', 'City', '', array('maxlength' => 80)) ?>
        <?= f_select('trade', 'Trade', array('Designer', 'Dealer', 'Contractor', 'Architect', 'Homeowner'), 'Designer') ?><?= f_input('note', 'Note', '', array('maxlength' => 300)) ?>
      </div><div class="tools" style="margin-top:14px"><button class="btn" type="submit">Add the request</button></div></form></details>
  <?= tabs('login_requests.php', array('Received' => array('Received', $g('Received')), 'Approved' => array('Approved', $g('Approved')), 'Rejected' => array('Rejected', $g('Rejected')), 'all' => array('All', array_sum($n))), $tab) ?>
<?php
$out = array();
foreach ($list as $r) {
    if ($r['status'] === 'Received') {
        $act = post_button('crm_action.php', array('do' => 'req_ok', 'rid' => $r['id']), 'Approve', 'mini go') . ' <form method="post" action="crm_action.php" class="inline" style="display:inline-flex;gap:6px">' . csrf_field()
            . '<input type="hidden" name="do" value="req_no"><input type="hidden" name="rid" value="' . (int) $r['id'] . '"><input name="reason" placeholder="Reason" maxlength="250" required style="width:150px"><button class="mini" type="submit">Reject</button></form>';
    } else {
        $act = pill($r['status'], $r['status'] === 'Approved' ? 'green' : 'red') . '<span class="sub">' . e($r['decided_by']) . ' · ' . d($r['decided_at']) . ($r['reason'] !== '' ? ' · ' . e($r['reason']) : '') . '</span>'
            . ($r['client_id'] ? '<span class="sub"><a href="client_view.php?id=' . (int) $r['client_id'] . '" style="color:var(--green-dark)">Open the client</a></span>' : '');
    }
    $out[] = array(d($r['created_at']), '<b>' . e($r['firm']) . '</b><span class="sub">' . e(trim($r['city'] . ' ' . $r['gstin'])) . '</span>', e($r['contact']) . '<span class="sub">' . e(trim($r['phone'] . ' ' . $r['email'])) . '</span>', e($r['trade']), e($r['note']),
        pill($r['source'] === 'site' ? 'Website' : 'Office', 'grey'), $act);
}
echo tbl(array(array('t' => 'Asked on'), array('t' => 'Firm'), array('t' => 'Contact'), array('t' => 'Trade'), array('t' => 'Note'), array('t' => 'From'), array('t' => '')), $out, null, 'No request here.');
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
