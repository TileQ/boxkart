<?php
/** Boxkart · Customers · Enquiries: what visitors sent from "Talk to us" on the public site. Set the status and keep a note. */
require __DIR__ . '/includes/init.php';

$states = enquiry_states();
if (is_post()) {
    $e = row('SELECT * FROM enquiries WHERE id = ?', array((int) post('id')));
    $st = post('status');
    if ($e && isset($states[$st])) {
        $note = mb_substr(trim(post('note')), 0, 300);
        q('UPDATE enquiries SET status = ?, note = ?, updated_at = NOW(), updated_by = ? WHERE id = ?', array($st, $note, $USER['name'], $e['id']));
        if ($st !== $e['status']) {
            log_activity('Enquiry status', $e['enq_no'], $states[$st]);
        }
        if ($note !== $e['note']) {
            log_activity('Enquiry note', $e['enq_no'], $note);
        }
        flash('ok', $e['enq_no'] . ' saved.');
    }
    redirect('enquiries.php' . (get('st') !== '' ? '?st=' . urlencode(get('st')) : ''));
}
if (get('csv') === '1') {
    $out = array();
    foreach (rows('SELECT * FROM enquiries ORDER BY id DESC') as $e) {
        $out[] = array($e['enq_no'], d($e['created_at']), $e['name'], $e['phone'], $e['email'], $e['city'], $e['topic'], $e['message'], $states[$e['status']], $e['note']);
    }
    csv_download('b360-enquiries.csv', array('Reference', 'Date', 'Name', 'Mobile', 'Email', 'City', 'About', 'Message', 'Status', 'Note'), $out);
}
$f = isset($states[get('st')]) ? get('st') : '';
$list = rows('SELECT * FROM enquiries' . ($f !== '' ? ' WHERE status = ?' : '') . ' ORDER BY id DESC LIMIT 400', $f !== '' ? array($f) : array());
$cnt = pairs('SELECT status, COUNT(*) FROM enquiries GROUP BY status');
$n = function ($k) use ($cnt) { return isset($cnt[$k]) ? (int) $cnt[$k] : 0; };

$page = array('title' => 'Enquiries', 'crumb' => 'Customers', 'active' => 'enq');
include __DIR__ . '/includes/header.php';
echo '<div class="panel">';
echo panel_head('Enquiries', 'Sent from "Talk to us" on the public site. Call back, set the status and keep a note.', '<a class="btn ghost" href="enquiries.php?csv=1">CSV</a> <a class="btn ghost" href="enquiry.php" target="_blank" rel="noopener">Open the public form</a>');
echo stats(array(array('New', $n('new'), $n('new') ? 'warn' : ''), array('Contacted', $n('contacted')), array('Closed', $n('closed'))));
echo '<div class="tools"><a class="mini' . ($f === '' ? ' on' : '') . '" href="enquiries.php">All</a>';
foreach ($states as $k => $t) {
    echo '<a class="mini' . ($f === $k ? ' on' : '') . '" href="enquiries.php?st=' . e($k) . '">' . e($t) . ' ' . $n($k) . '</a>';
}
echo '</div>';
if (!$list) {
    echo '<p class="note">No enquiries' . ($f !== '' ? ' with this status' : ' yet. They arrive from "Talk to us" on the home page') . '.</p>';
} else {
    echo '<div class="tblwrap"><table><thead><tr><th>Reference</th><th>From</th><th>About</th><th style="width:30%">Message</th><th>Status</th><th>Note</th><th></th></tr></thead><tbody>';
    foreach ($list as $e) {
        $fid = 'eq' . (int) $e['id'];
        echo '<tr><td><b>' . e($e['enq_no']) . '</b><span class="sub">' . e(d($e['created_at'])) . '</span></td><td>' . e($e['name']) . '<span class="sub"><a href="tel:' . e($e['phone']) . '">' . e($e['phone']) . '</a>' . ($e['email'] !== '' ? ' · ' . e($e['email']) : '') . ' · ' . e($e['city']) . '</span></td>'
            . '<td>' . e($e['topic']) . '</td><td>' . ($e['message'] !== '' ? nl2br(e($e['message'])) : '—') . '</td>'
            . '<td><form method="post" id="' . $fid . '"' . ($f !== '' ? ' action="enquiries.php?st=' . e($f) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $e['id'] . '"><select name="status" aria-label="Status of ' . e($e['enq_no']) . '">';
        foreach ($states as $k => $t) {
            echo '<option value="' . e($k) . '"' . ($e['status'] === $k ? ' selected' : '') . '>' . e($t) . '</option>';
        }
        echo '</select></form></td><td><input type="text" name="note" form="' . $fid . '" maxlength="300" value="' . e($e['note']) . '" placeholder="Add a note" aria-label="Note for ' . e($e['enq_no']) . '" style="min-width:200px"></td>'
            . '<td><button class="mini go" type="submit" form="' . $fid . '">Save</button></td></tr>';
    }
    echo '</tbody></table></div>';
}
?>
</div>
<?php include __DIR__ . '/includes/footer.php';
