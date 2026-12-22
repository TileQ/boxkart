<?php
/** Boxkart · My site work: the site visits and design work the office gave to this Boxkart designer */
require __DIR__ . '/includes/init.php';

$st = pjob_statuses();
$types = partner_types();
if (is_post()) {
    $j = row('SELECT * FROM partner_jobs WHERE id = ? AND user_id = ?', array((int) post('jid'), $USER['id']));
    $to = post('to');
    if ($j && $j['status'] === 'open' && in_array($to, array('progress', 'declined'), true)) {
        q('UPDATE partner_jobs SET status = ? WHERE id = ?', array($to, $j['id']));
        pjob_log_add($j['id'], $to === 'progress' ? 'Accepted by ' . $USER['name'] : 'Not accepted by ' . $USER['name']);
        flash('ok', $j['job_no'] . ($to === 'progress' ? ' accepted. Fill in the site measurement.' : ' declined.'));
    } elseif ($j && $to === 'review') {
        // handing in is done in the work app, where Step 1 and the Room Planner record are checked first
        flash('warn', 'Open the job in your work app to hand it in.');
        redirect('design_work_app.php?job=' . (int) $j['id']);
    } elseif (false) {
        if (in_array($j['jtype'], array('visit', 'design'), true) && !val('SELECT COUNT(*) FROM site_surveys s JOIN survey_rooms r ON r.survey_id = s.id WHERE s.job_id = ?', array($j['id']))) {
            flash('err', 'Fill in the site measurement (at least one room) first.');
        } elseif (post('report') === '') {
            flash('err', 'Write a short report.');
        } else {
            q("UPDATE partner_jobs SET status = 'review', report = ?, submitted_at = NOW() WHERE id = ?", array(mb_substr(post('report'), 0, 800), $j['id']));
            pjob_log_add($j['id'], 'Completed work submitted for review');
            q("UPDATE site_surveys SET status = 'submitted' WHERE job_id = ?", array($j['id']));
            flash('ok', $j['job_no'] . ' handed in to the office.');
        }
    }
    redirect('design_work.php');
}
$list = rows('SELECT j.*, o.order_no, c.company, s.status AS survey_status, (SELECT COUNT(*) FROM survey_rooms r WHERE r.survey_id = s.id) AS rooms FROM partner_jobs j LEFT JOIN orders o ON o.id = j.order_id LEFT JOIN jw_clients c ON c.id = o.client_id
                LEFT JOIN site_surveys s ON s.job_id = j.id WHERE j.user_id = ? ORDER BY j.status IN (\'done\', \'cancelled\', \'declined\'), j.id DESC', array($USER['id']));
$page = array('title' => 'My site work', 'crumb' => 'Partners', 'active' => 'mywork');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('My site work', 'Site visits and design work the office gave you. Open a job in your work app: Step 1 is the initial site measurement, Step 2 the Room Planner, then hand it in with a short summary.', '<a class="btn" href="design_work_app.php">Open my work app</a>') ?>
<?php $out = array();
foreach ($list as $j) {
    $i = (int) $j['id'];
    $act = '—';
    if ($j['status'] === 'open') {
        $act = post_button('design_work.php', array('jid' => $i, 'to' => 'progress'), 'Accept', 'mini go') . ' ' . post_button('design_work.php', array('jid' => $i, 'to' => 'declined'), 'Decline', 'mini');
    } elseif (in_array($j['status'], array('progress', 'accepted', 'changes'), true)) {
        $act = '<a class="mini go" href="design_work_app.php?job=' . $i . '">Open the job' . ($j['rooms'] ? ' · ' . (int) $j['rooms'] . ' room' . ($j['rooms'] == 1 ? '' : 's') . ' measured' : '') . '</a>';
    } elseif ($j['survey_status']) {
        $act = '<a class="mini" href="survey.php?job=' . $i . '">See the site measurement</a>';
    }
    $out[] = array('<b>' . e($j['job_no']) . '</b><span class="sub">' . d($j['created_at']) . '</span>', e($types[$j['jtype']]) . '<span class="sub">' . e($j['title']) . '</span>', e($j['order_no'] ? $j['order_no'] . ' · ' . $j['company'] : ($j['ref'] !== '' ? $j['ref'] : '—')) . '<span class="sub">' . e($j['site']) . '</span>',
        $j['due_date'] ? d($j['due_date']) : '—', pill($st[$j['status']][0], $st[$j['status']][1]) . ($j['review'] !== '' ? '<span class="sub">' . e($j['review']) . '</span>' : ''), $act);
}
echo tbl(array(array('t' => 'Assignment'), array('t' => 'Work'), array('t' => 'For'), array('t' => 'Due'), array('t' => 'Status'), array('t' => '')), $out, null, 'The office has not given you any site work yet.'); ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
