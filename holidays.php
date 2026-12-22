<?php
/** Boxkart · Settings › Company › Holidays: days that are not working days, for leave and payroll */
require __DIR__ . '/includes/init.php';
$page = array('title' => 'Holidays', 'active' => 'hol');
include __DIR__ . '/includes/header.php';
if (!hr_ready()) {
    echo '<div class="flash warn"><b>Holidays need the People tables.</b> Import database/phase70.sql once.</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$y = preg_match('/^\d{4}$/', get('y')) ? (int) get('y') : (int) date('Y');
$mgr = hr_is_mgr();
$r = array();
foreach (rows('SELECT * FROM hr_holidays WHERE YEAR(hol_date) = ? ORDER BY hol_date', array($y)) as $h) {
    $r[] = array(e(d($h['hol_date'])), e(date('l', strtotime($h['hol_date']))), '<b>' . e($h['name']) . '</b>', $mgr ? post_button('people_action.php', array('do' => 'hol_del', 'hol_date' => $h['hol_date']), 'Remove', 'btn ghost sm', 'Remove ' . $h['name'] . '?') : '');
}
?>
<div class="panel">
  <?= panel_head('Holidays · ' . $y, 'Sundays are always off. These days are off as well: they are not counted as leave and are not working days in payroll.',
      '<a class="btn ghost" href="holidays.php?y=' . ($y - 1) . '">‹ ' . ($y - 1) . '</a><a class="btn ghost" href="holidays.php?y=' . ($y + 1) . '">' . ($y + 1) . ' ›</a>') ?>
  <?= tbl(array(array('t' => 'Date'), array('t' => 'Day'), array('t' => 'Holiday'), array('t' => '')), $r, null, 'No holidays entered for ' . $y . '.') ?>
<?php if ($mgr): ?>
  <?= sec('ADD A HOLIDAY') ?>
  <form method="post" action="people_action.php" class="form" style="max-width:620px"><?= csrf_field() ?><input type="hidden" name="do" value="hol_add">
    <div class="f"><label>Date</label><input type="date" name="hol_date" value="<?= e($y . date('-m-d')) ?>" required></div>
    <div class="f"><label>Name</label><input name="name" maxlength="80" placeholder="e.g. Pongal" required></div>
    <div class="f full"><button class="btn" type="submit">Add</button></div>
  </form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
