<?php
/** Boxkart · Home › Dashboards › Daily report: one day of Boxkart in figures, for the owner */
require __DIR__ . '/includes/init.php';

if (!is_office()) {
    flash('err', 'The daily report is for the office.');
    redirect('dashboard.php');
}
$date = date_or_null(get('d'));
$date = $date && $date <= date('Y-m-d') ? $date : date('Y-m-d');
$R = daily_report($date);
$co = setting('company_name', BRAND);
$wa = $co . ' · daily report · ' . d($date) . "\n";
foreach ($R as $sec => $rows) {
    $wa .= "\n" . $sec . "\n";
    foreach ($rows as $r) {
        $wa .= '• ' . $r[0] . ': ' . html_entity_decode(strip_tags((string) $r[1]), ENT_QUOTES, 'UTF-8') . "\n";
    }
}
$page = array('title' => 'Daily report', 'active' => 'drep');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Daily report · ' . d($date), 'What happened at Boxkart on the day: sales, money in, factory and delivery, purchasing and the team. Figures marked "today\'s position" are as of now.',
      '<form method="get" action="daily_report.php" style="display:flex;gap:6px"><input type="date" name="d" value="' . e($date) . '" max="' . e(date('Y-m-d')) . '" aria-label="Day"><button class="btn ghost" type="submit">Show</button></form>'
      . '<a class="btn ghost" href="daily_report.php?d=' . e(date('Y-m-d', strtotime($date . ' -1 day'))) . '">‹ Day before</a>'
      . '<button class="btn ghost noprint" type="button" onclick="window.print()">Print</button><a class="btn noprint" target="_blank" rel="noopener" href="' . e(wa_href('', $wa)) . '">Send on WhatsApp</a>') ?>
<?php foreach ($R as $sec => $rows): ?>
  <?= sec(mb_strtoupper($sec)) ?>
<?php
    $t = array();
    foreach ($rows as $r) {
        $t[] = array(e($r[0]), '<b>' . e((string) $r[1]) . '</b>', '<span class="sub" style="display:inline">' . e($r[2]) . '</span>');
    }
    echo tbl(array(array('t' => 'What'), array('t' => 'On the day', 'n' => 1), array('t' => '')), $t);
endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
