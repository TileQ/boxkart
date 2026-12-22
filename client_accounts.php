<?php
/** Boxkart · Customers · Client accounts: the login each client uses on the client portal */
require __DIR__ . '/includes/init.php';

$list = rows('SELECT c.id, c.client_no, c.company, c.name, c.phone, c.gstin, a.id AS aid, a.login_id, a.status, a.must_change, a.last_login_at FROM jw_clients c LEFT JOIN client_accounts a ON a.client_id = c.id ORDER BY a.id IS NULL, c.company');
$new = isset($_SESSION['new_client_login']) ? $_SESSION['new_client_login'] : null;
unset($_SESSION['new_client_login']);
$n = array('with' => 0, 'active' => 0);
foreach ($list as $c) {
    $n['with'] += $c['aid'] ? 1 : 0;
    $n['active'] += $c['aid'] && $c['status'] === 'Active' ? 1 : 0;
}
$page = array('title' => 'Client accounts', 'crumb' => 'Customers', 'active' => 'accounts');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Client accounts', 'The Client ID and password a client uses on the client portal. A new or reset login must set its own password the first time.', search_box()) ?>
<?php if ($new): ?>
  <div class="flash ok" style="margin-top:16px">Give these to <?= e($new[0]) ?> now; the password is not shown again. Client ID <b><?= e($new[1]) ?></b> · temporary password <b style="font-family:ui-monospace,Menlo,Consolas,monospace"><?= e($new[2]) ?></b>
<?php $__c = row('SELECT c.phone, (SELECT r.email FROM login_requests r WHERE r.client_id = c.id ORDER BY r.id DESC LIMIT 1) AS email FROM client_accounts a JOIN jw_clients c ON c.id = a.client_id WHERE a.login_id = ?', array($new[1]));
    $__url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/portal_login.php';
    $__msg = 'Your Boxkart login for ' . $new[0] . ': Client ID ' . $new[1] . ', temporary password ' . $new[2] . '. Sign in at ' . $__url . ' and set your own password.';
    $__ph = $__c ? preg_replace('/[^0-9]/', '', $__c['phone']) : ''; ?>
    <div class="tools" style="margin-top:10px"><?php if (strlen($__ph) >= 10): ?><a class="mini go" target="_blank" rel="noopener" href="https://wa.me/<?= (strlen($__ph) === 10 ? '91' : '') . e($__ph) ?>?text=<?= rawurlencode($__msg) ?>">Send on WhatsApp to <?= e($__c['phone']) ?></a><?php endif; ?>
<?php if ($__c && $__c['email'] !== '' && $__c['email'] !== null): ?><a class="mini" href="mailto:<?= e($__c['email']) ?>?subject=<?= rawurlencode('Your Boxkart login') ?>&body=<?= rawurlencode($__msg) ?>">Send by email</a><?php endif; ?>
      <button class="mini" type="button" onclick="navigator.clipboard.writeText(<?= e(json_encode($__msg)) ?>);this.textContent='Copied'">Copy the message</button></div>
  </div>
<?php endif; ?>
  <?= stats(array(array('Clients', count($list)), array('With a login', $n['with']), array('Active logins', $n['active']), array('No login yet', count($list) - $n['with']))) ?>
<?php
$out = array();
foreach ($list as $c) {
    if ($c['aid']) {
        $act = post_button('crm_action.php', array('do' => 'acc_reset', 'id' => $c['id']), 'Reset password', 'mini', 'Give ' . $c['company'] . ' a new temporary password?') . ' ' . post_button('crm_action.php', array('do' => 'acc_toggle', 'id' => $c['id']), $c['status'] === 'Active' ? 'Disable' : 'Enable', 'mini');
        $st = $c['status'] !== 'Active' ? pill('Disabled', 'grey') : ($c['must_change'] ? pill('Password not set yet', 'amber') : pill('Active', 'green'));
    } else {
        $act = post_button('crm_action.php', array('do' => 'acc_make', 'id' => $c['id']), 'Create login', 'mini go');
        $st = pill('No login', 'grey');
    }
    $out[] = array($c['login_id'] ? '<b style="font-family:ui-monospace,Menlo,Consolas,monospace">' . e($c['login_id']) . '</b>' : '—', '<a href="client_view.php?id=' . (int) $c['id'] . '" style="font-weight:650;color:var(--green-dark)">' . e($c['company']) . '</a><span class="sub">' . e($c['client_no'] . ($c['gstin'] ? ' · ' . $c['gstin'] : '')) . '</span>',
        e($c['name']) . '<span class="sub">' . e($c['phone']) . '</span>', $st, $c['last_login_at'] ? d($c['last_login_at']) : 'Never', $act . ' <a class="mini" href="client_form.php?id=' . (int) $c['id'] . '">Firm, GSTIN, mobile</a>');
}
echo tbl(array(array('t' => 'Client ID'), array('t' => 'Firm'), array('t' => 'Contact'), array('t' => 'Status'), array('t' => 'Last login'), array('t' => '')), $out, null, 'No client yet.');
?>
  <div class="callout">Clients sign in with this Client ID at <a href="portal_login.php" target="_blank" rel="noopener"><b>portal_login.php</b></a> (the Login button on the public page). To give a client a password again, click Reset password: the new temporary password shows once at the top, with Send on WhatsApp.</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
