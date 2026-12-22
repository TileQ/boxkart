<?php
/** Boxkart · Settings · Team logins: who can sign in, with which role */
require __DIR__ . '/includes/init.php';

$roles = roles();
$users = rows('SELECT * FROM users ORDER BY is_active DESC, id');
$new = isset($_SESSION['new_login']) ? $_SESSION['new_login'] : null;
unset($_SESSION['new_login']);
$page = array('title' => 'Team logins', 'crumb' => 'Settings', 'active' => 'team');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Team logins', 'One login for each person. The role decides which pages the person sees. A new login must set its own password the first time.') ?>
<?php if ($new): ?>
  <div class="flash ok" style="margin-top:16px">Give these to <?= e($new[0]) ?> now; the password is not shown again. Username <b><?= e($new[1]) ?></b> · temporary password <b style="font-family:ui-monospace,Menlo,Consolas,monospace"><?= e($new[2]) ?></b></div>
<?php endif;
$out = array();
foreach ($users as $u) {
    $me = (int) $u['id'] === (int) $USER['id'];
    $act = '';
    if (!$me) {
        $act = post_button('team_action.php', array('do' => 'reset', 'id' => $u['id']), 'New password', 'mini', 'Give ' . $u['name'] . ' a new temporary password?') . ' '
            . post_button('team_action.php', array('do' => 'toggle', 'id' => $u['id']), $u['is_active'] ? 'Disable' : 'Enable', 'mini');
    }
    $sel = '<form method="post" action="team_action.php" class="inline">' . csrf_field() . '<input type="hidden" name="do" value="role"><input type="hidden" name="id" value="' . (int) $u['id'] . '"><select name="role" data-autosubmit' . ($me ? ' disabled' : '') . '>';
    foreach ($roles as $k => $r) {
        $sel .= '<option value="' . e($k) . '"' . ($u['role'] === $k ? ' selected' : '') . '>' . e($r[0]) . '</option>';
    }
    $out[] = array('<b>' . e($u['name']) . '</b>' . ($me ? ' ' . pill('You', 'grey') : '') . ($u['is_supervisor'] ? ' ' . pill('Supervisor', 'blue') : '') . '<span class="sub">' . e(trim($u['phone'] . ' ' . $u['email'])) . '</span>', e($u['username']), $sel . '</select></form>',
        $u['is_active'] ? ($u['must_change'] ? pill('Password not set yet', 'amber') : pill('Active', 'green')) : pill('Disabled', 'grey'), $u['last_login_at'] ? d($u['last_login_at']) : 'Never', $act);
}
echo tbl(array(array('t' => 'Name'), array('t' => 'Username'), array('t' => 'Role'), array('t' => 'Status'), array('t' => 'Last login'), array('t' => '')), $out);
?>
  <div class="grid2" style="margin-top:18px">
    <form method="post" action="team_action.php" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="add">
      <h3>Add a team login</h3>
      <div class="form">
        <?= f_input('name', 'Name', '', array('required' => 1, 'maxlength' => 100)) ?>
        <?= f_input('username', 'Username', '', array('required' => 1, 'maxlength' => 60, 'placeholder' => 'letters and numbers', 'attr' => 'pattern="[A-Za-z0-9._\-]{3,60}" autocomplete="off"')) ?>
        <div class="f"><label>Role</label><select name="role"><?php foreach ($roles as $k => $r): ?><option value="<?= e($k) ?>"<?= $k === 'admin' ? ' selected' : '' ?>><?= e($r[0]) ?></option><?php endforeach; ?></select></div>
        <?= f_input('phone', 'Mobile · optional', '', array('maxlength' => 20)) ?>
        <?= f_input('email', 'Email · optional', '', array('type' => 'email', 'maxlength' => 120)) ?>
        <div class="f"><label>&nbsp;</label><label style="text-transform:none;letter-spacing:0;font-weight:400;font-size:14px"><input type="checkbox" name="is_supervisor" value="1"> Supervisor (production)</label></div>
      </div>
      <div class="tools" style="margin-top:14px"><button class="btn" type="submit">Create the login</button></div>
    </form>
    <div>
      <?= sec('WHAT EACH ROLE CAN DO') ?>
      <?php $rows = array();
foreach ($roles as $r) {
    $rows[] = array('<b>' . e($r[0]) . '</b>', e($r[1]));
}
echo kv($rows); ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php';
