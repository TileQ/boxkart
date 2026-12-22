<?php
/**
 * Boxkart · public website · Fixio: book an installation without a login, track a job with its number and the mobile number, register as a Fixio partner.
 * The fields and the rules are those of the HTML's public Fixio page. A visitor reaches one job only, and only with its number and its mobile number.
 */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$v = in_array(get('v'), array('track', 'partner', 'done'), true) ? get('v') : 'book';
$E = array();
$D = array();
$ph10 = function ($s) {
    $d = preg_replace('/\D/', '', (string) $s);
    return strlen($d) === 12 && substr($d, 0, 2) === '91' ? substr($d, 2) : $d;
};
$t = function ($k, $n) {
    return mb_substr(trim(preg_replace('/\s+/', ' ', isset($_POST[$k]) && is_scalar($_POST[$k]) ? (string) $_POST[$k] : '')), 0, $n);
};
$ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : '';
$slots = fx_list_setting('fx_slots');
$floors = array('Ground floor', 'Upper floor, with lift', 'Upper floor, no lift');
$roles = array('tech' => 'Technician', 'team' => 'Team with my own crew', 'sup' => 'Supervisor', 'qc' => 'Quality inspector');
$job = null;
if (!empty($_SESSION['fxtrk'])) {
    $job = row('SELECT o.*, t.name AS team FROM fx_orders o LEFT JOIN fx_teams t ON t.id = o.team_id WHERE o.id = ?', array((int) $_SESSION['fxtrk']));
}

if (is_post()) {
    $do = post('do');
    /* ---------- book without a login ---------- */
    if ($do === 'book') {
        $list = fx_service_list();
        $svc = array_values(array_intersect(isset($_POST['svc']) && is_array($_POST['svc']) ? $_POST['svc'] : array(), $list));
        $D = array('svc' => $svc, 'name' => $t('name', 60), 'phone' => $ph10(post('phone')), 'site' => $t('site', 80), 'pin' => $t('pin', 6), 'addr' => $t('addr', 300), 'date' => post('date'), 'slot' => in_array(post('slot'), $slots, true) ? post('slot') : '',
            'floor' => in_array(post('floor'), $floors, true) ? post('floor') : $floors[0], 'notes' => $t('notes', 300));
        if (!$svc) {
            $E['svc'] = 'Pick at least one thing to install.';
        }
        if (mb_strlen($D['name']) < 2) {
            $E['name'] = 'Enter your name.';
        }
        if (!preg_match('/^[6-9]\d{9}$/', $D['phone'])) {
            $E['phone'] = 'Enter a 10-digit mobile number.';
        }
        if (mb_strlen($D['site']) < 2) {
            $E['site'] = 'Name the site.';
        }
        if (!preg_match('/^\d{6}$/', $D['pin'])) {
            $E['pin'] = 'Enter the 6-digit pincode.';
        }
        if (mb_strlen($D['addr']) < 6) {
            $E['addr'] = 'Add the site address.';
        }
        $date = date_or_null($D['date']);
        if (!$date || $date <= today()) {
            $E['date'] = 'Pick a date from tomorrow.';
        }
        if ($E) {
            $E['_'] = 'Fix the highlighted fields to book.';
        } elseif (!public_form_ok('fxbook')) {
            $E['_'] = 'That is many bookings from here. Please call Fixio, or try again in ten minutes.';
        } else {
            $no = next_no('fxwo');
            $id = insert('fx_orders', array('wo_no' => $no, 'customer' => $D['name'], 'phone' => $D['phone'], 'site_name' => $D['site'], 'address' => $D['addr'], 'pincode' => $D['pin'], 'floor_no' => '', 'access_note' => $D['floor'], 'service' => $svc[0],
                'svc_list' => mb_substr(implode(', ', $svc), 0, 300), 'title' => mb_substr($D['notes'], 0, 200), 'notes' => $D['notes'], 'pref_date' => $date, 'pref_slot' => $D['slot'], 'status' => 'new', 'gst_pct' => num(setting('fx_gst', 18)),
                'approve_code' => (string) random_int(1000, 9999), 'source' => 'site'));
            fx_log($id, 'Booked on the website', $D['name'] . ' (client)');
            log_activity('Fixio booking from the website', $no, $D['name']);
            $_SESSION['fxtrk'] = $id;
            $_SESSION['fxdone'] = $no;
            redirect('service.php?v=done');
        }
    }
    /* ---------- track my job ---------- */
    if ($do === 'track') {
        $v = 'track';
        q('DELETE FROM fx_track_tries WHERE tried_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        if ((int) val('SELECT COUNT(*) FROM fx_track_tries WHERE ip = ? AND tried_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)', array($ip)) >= 8) {
            $E['_'] = 'Too many tries. Wait ten minutes, or call Fixio.';
        } else {
            $o = row('SELECT id, phone, site_phone FROM fx_orders WHERE wo_no = ?', array(strtoupper($t('no', 20))));
            $p = $ph10(post('phone'));
            if ($o && strlen($p) === 10 && ($ph10($o['phone']) === $p || $ph10($o['site_phone']) === $p)) {
                $_SESSION['fxtrk'] = (int) $o['id'];
                redirect('service.php?v=track');
            }
            insert('fx_track_tries', array('ip' => $ip));
            unset($_SESSION['fxtrk']);
            $job = null;
            $E['_'] = 'No job matches that number and mobile.';
        }
    }
    if ($do === 'track_close') {
        unset($_SESSION['fxtrk']);
        redirect('service.php?v=track');
    }
    /* ---------- the tracked job: accept the charge, approve, ask for a fix ---------- */
    if (in_array($do, array('qok', 'approve', 'fix'), true)) {
        $v = 'track';
        if (!$job) {
            redirect('service.php?v=track');
        }
        $who = $job['customer'] . ' (client)';
        if ($do === 'qok' && $job['amount'] > 0 && !$job['charge_ok_at'] && !in_array($job['status'], array('completed', 'cancelled'), true)) {
            q('UPDATE fx_orders SET charge_ok_at = NOW() WHERE id = ?', array($job['id']));
            fx_log($job['id'], 'Customer accepted the charge: ₹' . number_format((float) $job['amount']) . ' + GST', $who);
            flash('ok', 'Thank you. The team goes ahead as scheduled.');
        } elseif ($do === 'approve' && $job['status'] === 'approval') {
            update('fx_orders', array('status' => 'completed', 'completed_at' => date('Y-m-d H:i:s'), 'warranty_months' => (int) setting('fx_warranty_months', 12), 'approval' => 'Approved by the customer (' . $job['customer'] . ')', 'approved_by' => 'customer',
                'rating' => max(1, min(5, (int) post('rating'))), 'feedback' => $t('fb', 400)), 'id = ?', array($job['id']));
            fx_log($job['id'], 'Approved by the customer', $who);
            log_activity('Fixio work order completed', $job['wo_no'], $job['customer']);
            flash('ok', 'Thank you. The job is complete and your warranty has started.');
        } elseif ($do === 'fix' && $job['status'] === 'approval' && mb_strlen($t('why', 400)) >= 3) {
            update('fx_orders', array('status' => 'working'), 'id = ?', array($job['id']));
            fx_log($job['id'], 'Customer asked for a fix: ' . $t('why', 400), $who);
            flash('ok', 'Sent to the team.');
        } else {
            flash('err', $do === 'fix' ? 'Write what needs fixing.' : 'That cannot be done on this job now.');
        }
        redirect('service.php?v=track');
    }
    /* ---------- become a Fixio partner ---------- */
    if ($do === 'partner') {
        $v = 'partner';
        $keys = array_values(array_intersect(isset($_POST['skill']) && is_array($_POST['skill']) ? $_POST['skill'] : array(), array_keys(fx_skill_keys())));
        $D = array('name' => $t('name', 60), 'phone' => $ph10(post('phone')), 'city' => $t('city', 40), 'role' => isset($roles[post('role')]) ? post('role') : 'tech', 'exp' => max(0, min(50, (int) post('exp'))), 'size' => max(1, min(200, (int) post('size'))),
            'about' => $t('about', 400), 'skills' => $keys);
        if (mb_strlen($D['name']) < 2) {
            $E['name'] = 'Enter your name.';
        }
        if (!preg_match('/^[6-9]\d{9}$/', $D['phone'])) {
            $E['phone'] = 'Enter a 10-digit mobile number.';
        } elseif (val("SELECT COUNT(*) FROM fx_partners WHERE phone = ? AND status = 'To check'", array($D['phone']))) {
            $E['phone'] = 'This number already has a registration waiting.';
        }
        if (mb_strlen($D['city']) < 2) {
            $E['city'] = 'Enter your city.';
        }
        if (!$keys) {
            $E['skills'] = 'Pick at least one.';
        }
        if ($E) {
            $E['_'] = 'Fix the highlighted fields.';
        } elseif (!public_form_ok('fxpart')) {
            $E['_'] = 'That is many registrations from here. Try again in ten minutes.';
        } else {
            $pid = insert('fx_partners', array('firm' => $D['name'], 'contact' => $D['name'], 'phone' => $D['phone'], 'city' => $D['city'], 'services' => fx_keys_to_skills($keys, ', '), 'team_size' => $D['size'], 'prole' => $D['role'], 'exp_years' => $D['exp'], 'about' => $D['about']));
            log_activity('Fixio partner registration from the website', $D['name'], $D['city']);
            alert_add(array('admin'), 'Fixio partner registration · ' . $D['name'], $D['city'] . ' · ' . $roles[$D['role']] . ' · ' . $D['phone'], 'fx_partners.php', 'Boxkart Fixio · new partner registration: ' . $D['name'] . ', ' . $D['city'] . ', ' . $D['phone'] . '. Open Boxkart admin → Fixio → Partner desk.');
            flash('ok', 'Thank you, ' . strtok($D['name'], ' ') . '. Your registration FXR-' . str_pad((string) $pid, 3, '0', STR_PAD_LEFT) . ' is with the Fixio team. We call you within two working days.');
            redirect('service.php?v=partner');
        }
    }
}

$W = (int) setting('fx_warranty_months', 12);
$fld = function ($n, $label, $html) use (&$E) {
    return '<label class="fxp-f' . (isset($E[$n]) ? ' bad' : '') . '"><span>' . e($label) . '</span>' . $html . (isset($E[$n]) ? '<small>' . e($E[$n]) . '</small>' : '') . '</label>';
};
$val = function ($k) use (&$D) {
    return isset($D[$k]) && !is_array($D[$k]) ? e($D[$k]) : '';
};
portal_head('Fixio service', 'service.php');
?>
<style>
.fxp{max-width:920px;margin:0 auto}.fxp h2{margin-bottom:6px}.fxp-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}.fxp-tabs a{padding:8px 14px;border:1px solid var(--line);border-radius:999px;text-decoration:none;color:inherit;font-weight:600;font-size:14px;background:#fff}.fxp-tabs a.on{background:#1f2a1c;color:#fff;border-color:#1f2a1c}
.fxp-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:22px 24px;margin-top:14px}.fxp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;margin:12px 0}
.fxp-f{display:flex;flex-direction:column;gap:5px;font-size:13px}.fxp-f>span{font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;color:#5a6657}.fxp-f input,.fxp-f select,.fxp-f textarea{padding:10px 12px;border:1px solid var(--line);border-radius:10px;font:inherit;font-size:15px;background:#fff}
.fxp-f.bad input,.fxp-f.bad select,.fxp-f.bad textarea{border-color:#c0392b}.fxp-f small,.fxp-err{color:#c0392b;font-size:13px}.fxp-full{grid-column:1/-1}.fxp-lab{font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;color:#5a6657;margin:14px 0 6px}
.fxp-svc{display:flex;flex-wrap:wrap;gap:8px}.fxp-svc label{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--line);border-radius:999px;padding:7px 12px;font-size:14px;cursor:pointer;background:#fff}.fxp-svc b{flex-basis:100%;font-size:13px;margin-top:6px}
.fxp-how{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin-top:14px}.fxp-how div{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 14px;font-size:13px}.fxp-how b{display:block;font-size:15px;margin-bottom:3px}
.fxp-step{display:flex;flex-wrap:wrap;gap:6px;list-style:none;padding:0;margin:16px 0}.fxp-step li{padding:6px 11px;border-radius:999px;border:1px solid var(--line);font-size:13px;color:#7a8577}.fxp-step li.done{background:#e6f2e1;color:#2c6b20;border-color:#cfe5c7}.fxp-step li.now{background:#2c6b20;color:#fff;border-color:#2c6b20;font-weight:700}
.fxp-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:10px 0}.fxp-kv small{display:block;color:#7a8577;font-size:12px}.fxp-otp{font-size:30px;letter-spacing:.3em;font-weight:800;font-family:ui-monospace,monospace}.fxp-tl{list-style:none;padding:0;margin:8px 0}.fxp-tl li{padding:8px 0;border-top:1px solid var(--line);font-size:14px}.fxp-tl small{display:block;color:#7a8577}
.fxp-ok{background:#e6f2e1;border:1px solid #cfe5c7;border-radius:12px;padding:12px 14px}.fxp-stars label{margin-right:10px}
</style>
<div class="fxp">
  <h2>Fixio: installation, done right</h2>
  <p class="lead">Modular kitchens, wardrobes, TV units and loose furniture, fit-outs and after-care — installed by trained teams, with a quality check, your approval and <?= $W ?> months of installation warranty.</p>
  <div class="fxp-tabs"><a href="service.php"<?= $v === 'book' || $v === 'done' ? ' class="on"' : '' ?>>Book an installation</a><a href="service.php?v=track"<?= $v === 'track' ? ' class="on"' : '' ?>>Track my job</a><a href="service.php?v=partner"<?= $v === 'partner' ? ' class="on"' : '' ?>>Become a Fixio partner</a><a href="fxt_login.php">Technician login</a><a href="fxp_login.php">Fixio partner login</a></div>
<?php if ($v === 'done' && !empty($_SESSION['fxdone'])) {
    $o = row('SELECT wo_no, phone FROM fx_orders WHERE wo_no = ?', array($_SESSION['fxdone'])); ?>
  <div class="fxp-card"><p class="fxp-ok" role="status">Booked. Your job number is <b style="font-family:ui-monospace,monospace"><?= e($o['wo_no']) ?></b>.</p>
    <p>We call <b><?= e($o['phone']) ?></b> to confirm the team, the time and the charge. Track this job any time with the job number and your mobile number.</p>
    <div class="mfoot" style="justify-content:flex-start"><a class="btn" href="service.php?v=track">Track this job</a><a class="btn ghost" href="service.php">Book another</a></div></div>
<?php } elseif ($v === 'track') { ?>
  <?php if ($job) {
        $flow = array('new' => 'Booked', 'scheduled' => 'Scheduled', 'assigned' => 'Team assigned', 'enroute' => 'On the way', 'onsite' => 'At the site', 'working' => 'Work', 'qc' => 'Quality check', 'approval' => 'Your approval', 'completed' => 'Completed');
        $st = $job['status'] === 'confirmed' ? 'new' : ($job['status'] === 'hold' ? 'scheduled' : $job['status']);
        $keys = array_keys($flow);
        $at = array_search($st, $keys, true);
        $tech = $job['tech_id'] ? row('SELECT name, phone FROM fx_people WHERE id = ?', array($job['tech_id'])) : null;
        $tot = round($job['amount'] * (1 + $job['gst_pct'] / 100));
        $svc = $job['svc_list'] !== '' ? $job['svc_list'] : $job['service']; ?>
  <div class="fxp-card">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><div><p class="fxp-lab" style="margin:0"><?= e($job['wo_no']) ?></p><h3 style="margin:4px 0"><?= e($svc) ?></h3><p class="lead" style="margin:0"><?= e($job['site_name'] !== '' ? $job['site_name'] : $job['address']) ?></p></div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="track_close"><button class="btn ghost" type="submit">Track another job</button></form></div>
    <?php if ($job['status'] === 'cancelled') { ?><p><b>Cancelled</b><?= $job['cancel_reason'] !== '' ? ' · ' . e($job['cancel_reason']) : '' ?></p><?php } else { ?>
    <ol class="fxp-step"><?php foreach ($keys as $i => $k) { ?><li class="<?= $job['status'] === 'completed' || $i < $at ? 'done' : ($i === $at ? 'now' : '') ?>"><?= e($flow[$k]) ?></li><?php } ?></ol><?php } ?>
    <div class="fxp-kv">
      <div><small>Visit</small><b><?= $job['visit_date'] ? e(d($job['visit_date'])) . ($job['slot'] !== '' ? ' · ' . e($job['slot']) : '') : ($job['pref_date'] ? 'Asked for ' . e(d($job['pref_date'])) . ' · to be confirmed' : 'To be confirmed') ?></b></div>
      <div><small>Team</small><b><?= $job['team'] ? e($job['team']) : 'To be assigned' ?></b></div>
      <?php if ($tech) { ?><div><small>Technician</small><b><?= e($tech['name']) ?><?= $tech['phone'] !== '' ? ' · ' . e($tech['phone']) : '' ?></b></div><?php } ?>
      <div><small>Charge</small><b><?= $job['amount'] > 0 ? '₹' . number_format($tot) . ' with GST' : 'To be confirmed' ?></b><?php if ($job['amount'] > 0) { ?><small>₹<?= number_format((float) $job['amount']) ?> + GST <?= (float) $job['gst_pct'] ?>%</small><?php } ?></div>
      <?php if ($job['status'] === 'completed' && $job['completed_at'] && $job['warranty_months'] > 0) { ?><div><small>Warranty until</small><b><?= e(d(date('Y-m-d', strtotime($job['completed_at'] . ' +' . (int) $job['warranty_months'] . ' months')))) ?></b></div><?php } ?>
    </div>
    <?php if ($job['amount'] > 0 && !$job['charge_ok_at'] && !in_array($job['status'], array('completed', 'cancelled', 'approval'), true)) { ?>
    <form method="post" class="fxp-ok" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="do" value="qok"><span>The charge for this job is <b>₹<?= number_format((float) $job['amount']) ?> + GST</b>. Accept it so the team goes ahead.</span><button class="btn" type="submit">Accept the charge</button></form><?php } ?>
    <?php if ($job['status'] === 'approval') { ?>
    <div class="fxp-ok" style="margin-top:12px"><h4 style="margin:0 0 6px">Check the work, then approve</h4><p>Walk through the site with the technician. Give this completion code to the technician only when you are happy, or approve here.</p><p class="fxp-otp"><?= e($job['approve_code']) ?></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="approve"><p class="fxp-stars"><?php for ($i = 5; $i >= 1; $i--) { ?><label><input type="radio" name="rating" value="<?= $i ?>"<?= $i === 5 ? ' checked' : '' ?>> <?= $i ?> ★</label><?php } ?></p>
        <label class="fxp-f"><span>Feedback (optional)</span><textarea name="fb" rows="2" maxlength="400"></textarea></label><div class="mfoot" style="justify-content:flex-start"><button class="btn" type="submit">Approve the work</button></div></form>
      <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="do" value="fix"><label class="fxp-f"><span>Something is not right?</span><textarea name="why" rows="2" maxlength="400" placeholder="What should the team fix before you approve?"></textarea></label><div class="mfoot" style="justify-content:flex-start"><button class="btn ghost" type="submit">Ask for a fix</button></div></form></div><?php } ?>
    <p class="fxp-lab">Timeline</p><ul class="fxp-tl"><?php foreach (rows('SELECT note, logged_at FROM fx_logs WHERE order_id = ? AND internal = 0 ORDER BY id DESC LIMIT 40', array($job['id'])) as $l) { ?><li><b><?= e($l['note']) ?></b><small><?= e(date('d-m-Y · g:i a', strtotime($l['logged_at']))) ?></small></li><?php } ?></ul>
  </div>
  <?php } else { ?>
  <form class="fxp-card" method="post" action="service.php?v=track"><?= csrf_field() ?><input type="hidden" name="do" value="track">
    <div class="fxp-grid"><?= $fld('no', 'Job number', '<input type="text" name="no" maxlength="20" placeholder="FX-2612001" required>') ?><?= $fld('phone', 'Mobile number', '<input type="tel" name="phone" maxlength="14" inputmode="tel" placeholder="The mobile number on the booking" required>') ?></div>
    <?= isset($E['_']) ? '<p class="fxp-err" role="alert">' . e($E['_']) . '</p>' : '' ?><div class="mfoot" style="justify-content:flex-start"><button class="btn" type="submit">Track</button></div></form>
  <?php } ?>
<?php } elseif ($v === 'partner') { ?>
  <form class="fxp-card" method="post" action="service.php?v=partner"><?= csrf_field() ?><input type="hidden" name="do" value="partner"><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <h3 style="margin-top:0">Become a Fixio partner</h3><p class="lead">Technicians, crews, supervisors and quality inspectors: grow with Fixio.</p>
    <div class="fxp-grid"><?= $fld('name', 'Name', '<input type="text" name="name" maxlength="60" value="' . $val('name') . '">') ?><?= $fld('phone', 'Mobile number', '<input type="tel" name="phone" maxlength="14" inputmode="tel" value="' . $val('phone') . '">') ?><?= $fld('city', 'City', '<input type="text" name="city" maxlength="40" value="' . $val('city') . '">') ?>
      <label class="fxp-f"><span>Join as</span><select name="role"><?php foreach ($roles as $k => $n) { ?><option value="<?= $k ?>"<?= isset($D['role']) && $D['role'] === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php } ?></select></label>
      <?= $fld('exp', 'Years of experience', '<input type="number" name="exp" min="0" max="50" value="' . $val('exp') . '">') ?><?= $fld('size', 'Crew size (if a team)', '<input type="number" name="size" min="1" max="200" value="' . (isset($D['size']) ? (int) $D['size'] : 1) . '">') ?></div>
    <p class="fxp-lab">What can you install?</p><div class="fxp-svc"><?php foreach (fx_skill_keys() as $k => $n) { ?><label><input type="checkbox" name="skill[]" value="<?= $k ?>"<?= isset($D['skills']) && in_array($k, $D['skills'], true) ? ' checked' : '' ?>> <?= e($n) ?></label><?php } ?></div><?= isset($E['skills']) ? '<p class="fxp-err">' . e($E['skills']) . '</p>' : '' ?>
    <label class="fxp-f" style="margin-top:12px"><span>About your work</span><textarea name="about" rows="2" maxlength="400"><?= $val('about') ?></textarea></label>
    <?= isset($E['_']) ? '<p class="fxp-err" role="alert">' . e($E['_']) . '</p>' : '' ?><div class="mfoot" style="justify-content:flex-start"><button class="btn" type="submit">Send my registration</button></div>
    <p class="lead" style="font-size:13px">Fixio checks every registration and trains approved partners on the Fixio app and standards.</p></form>
<?php } else { ?>
  <div class="fxp-how"><?php foreach (array('Book' => 'Online in two minutes, or call us.', 'Confirm' => 'We confirm the team, the time and the charge before the visit.', 'Track' => 'See the job move, step by step.', 'Install' => 'Trained technicians install, test and photograph the work.', 'Inspect' => 'A quality inspector checks the work.', 'Approve' => 'The job closes only when you approve. Warranty starts that day.') as $h => $x) { ?><div><b><?= $h ?></b><?= e($x) ?></div><?php } ?></div>
  <form class="fxp-card" method="post" action="service.php"><?= csrf_field() ?><input type="hidden" name="do" value="book"><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <p class="fxp-lab" style="margin-top:0">What should we install?</p><div class="fxp-svc"><?php $on = fx_service_list(); foreach (fx_services() as $g => $L) { $L = array_intersect($L, $on); if (!$L) { continue; } ?><b><?= e($g) ?></b><?php foreach ($L as $s) { ?><label><input type="checkbox" name="svc[]" value="<?= e($s) ?>"<?= isset($D['svc']) && in_array($s, $D['svc'], true) ? ' checked' : '' ?>> <?= e($s) ?></label><?php } } ?></div><?= isset($E['svc']) ? '<p class="fxp-err">' . e($E['svc']) . '</p>' : '' ?>
    <div class="fxp-grid"><?= $fld('name', 'Your name', '<input type="text" name="name" maxlength="60" autocomplete="name" value="' . $val('name') . '">') ?><?= $fld('phone', 'Mobile number at the site', '<input type="tel" name="phone" maxlength="14" inputmode="tel" placeholder="10-digit mobile" value="' . $val('phone') . '">') ?>
      <?= $fld('site', 'Site name', '<input type="text" name="site" maxlength="80" placeholder="e.g. Villa 12, Saravanampatti" value="' . $val('site') . '">') ?><?= $fld('pin', 'Pincode', '<input type="text" name="pin" maxlength="6" inputmode="numeric" placeholder="641029" value="' . $val('pin') . '">') ?>
      <div class="fxp-full"><?= $fld('addr', 'Site address', '<textarea name="addr" rows="2" maxlength="300">' . $val('addr') . '</textarea>') ?></div>
      <?= $fld('date', 'Preferred date', '<input type="date" name="date" min="' . date('Y-m-d', strtotime('+1 day')) . '" value="' . $val('date') . '">') ?>
      <label class="fxp-f"><span>Preferred time</span><select name="slot"><option value="">Any time</option><?php foreach ($slots as $s) { ?><option<?= isset($D['slot']) && $D['slot'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php } ?></select></label>
      <label class="fxp-f"><span>Floor and access</span><select name="floor"><?php foreach ($floors as $s) { ?><option<?= isset($D['floor']) && $D['floor'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php } ?></select></label>
      <div class="fxp-full"><label class="fxp-f"><span>Notes for the team (optional)</span><textarea name="notes" rows="2" maxlength="300"><?= $val('notes') ?></textarea></label></div></div>
    <?= isset($E['_']) ? '<p class="fxp-err" role="alert">' . e($E['_']) . '</p>' : '' ?><div class="mfoot" style="justify-content:flex-start"><button class="btn" type="submit">Book the installation</button></div>
    <p class="lead" style="font-size:13px">We call you to confirm the team, the time and the charge. Have a Boxkart login? <a href="portal_login.php">Sign in</a> to book with the full work list and track every job.</p></form>
<?php } ?>
</div>
<?php portal_foot();
