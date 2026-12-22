<?php
/** Boxkart · public website · register for the Boxkart Partner Network: the HTML's full form (profile, skills, portfolio, photo, work samples, resume and documents), and the update when the Registration desk asks for more */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$avail = array('Full time', 'Part time', 'Weekends', 'On call');
// an update is open only after "Check my registration" matched the reference and the mobile number
$upd = !empty($_SESSION['pnupd']) ? row("SELECT * FROM partners WHERE id = ? AND status = 'info'", array($_SESSION['pnupd'])) : null;
$v = $upd ? array('name' => $upd['name'], 'phone' => $upd['phone'], 'wa' => $upd['wa'], 'email' => $upd['email'], 'city' => $upd['city'], 'role' => $upd['role'], 'experience' => $upd['experience'], 'pwork' => $upd['pwork'], 'availability' => $upd['availability'], 'skills' => $upd['skills'], 'portfolio' => $upd['portfolio'])
    : array('name' => '', 'phone' => '', 'wa' => '', 'email' => '', 'city' => '', 'role' => '', 'experience' => '', 'pwork' => '', 'availability' => '', 'skills' => '', 'portfolio' => '');
$E = array();
$done = null;
if (is_post()) {
    foreach ($v as $k => $x) {
        $v[$k] = trim(isset($_POST[$k]) ? (string) $_POST[$k] : '');
    }
    $ph = function ($s) {
        $d = preg_replace('/\D/', '', $s);
        return strlen($d) === 12 && substr($d, 0, 2) === '91' ? substr($d, 2) : $d;
    };
    $phone = $ph($v['phone']);
    $wa = $ph($v['wa']);
    if (!public_form_ok('partner')) {
        $E['_'] = 'That was sent too many times. Please wait ten minutes, or call us.';
    }
    if (mb_strlen($v['name']) < 3) {
        $E['name'] = 'Enter your full name.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $E['phone'] = 'Enter a 10-digit mobile number.';
    }
    if ($wa !== '' && !preg_match('/^[6-9]\d{9}$/', $wa)) {
        $E['wa'] = 'Enter a 10-digit WhatsApp number, or leave it blank.';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $E['email'] = 'Enter a valid email.';
    }
    if (mb_strlen($v['city']) < 2) {
        $E['city'] = 'Enter your city.';
    }
    if (!in_array($v['role'], partner_roles(), true)) {
        $E['role'] = 'Choose your role.';
    }
    if (!preg_match('/^\d{1,2}$/', $v['experience'])) {
        $E['experience'] = 'Years, as a number.';
    }
    if (mb_strlen($v['pwork']) < 2) {
        $E['pwork'] = 'Where would you like to work?';
    }
    if (!in_array($v['availability'], $avail, true)) {
        $E['availability'] = 'Choose your availability.';
    }
    if (mb_strlen($v['skills']) < 5) {
        $E['skills'] = 'Tell us your skills and specialization.';
    }
    if (post('agree') !== '1') {
        $E['agree'] = 'Please agree to the communication rules.';
    }
    if (empty($E['phone'])) {
        $dup = row("SELECT partner_no FROM partners WHERE phone = ? AND status <> 'rejected' AND id <> ?", array($phone, $upd ? $upd['id'] : 0));
        if ($dup) {
            $E['phone'] = 'This number is already registered (' . $dup['partner_no'] . '). Use Check my registration.';
        }
    }
    if (!$E) {
        $data = array('name' => mb_substr($v['name'], 0, 100), 'phone' => $phone, 'wa' => $wa, 'email' => mb_substr($v['email'], 0, 120), 'city' => mb_substr($v['city'], 0, 80), 'role' => $v['role'], 'experience' => $v['experience'], 'pwork' => mb_substr($v['pwork'], 0, 200),
            'availability' => $v['availability'], 'skills' => mb_substr($v['skills'], 0, 600), 'portfolio' => mb_substr($v['portfolio'], 0, 600), 'agreed_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'));
        if ($upd) {
            $pid = (int) $upd['id'];
            update('partners', $data + array('status' => 'pending'), 'id = ?', array($pid));
            partner_log_add($pid, 'Updated by the partner with more information', '', $data['name']);
            $no = $upd['partner_no'];
            unset($_SESSION['pnupd']);
        } else {
            $no = next_no('partner');
            $pid = insert('partners', $data + array('partner_no' => $no));
            partner_log_add($pid, 'Registration submitted', '', $data['name']);
        }
        alert_add(array('admin'), ($upd ? 'Registration updated' : 'New partner registration') . ' · ' . $no, $data['name'] . ' · ' . $data['city'] . ' · ' . $data['phone'], 'partner_desk.php', 'Boxkart · ' . ($upd ? 'partner registration updated' : 'new partner registration') . ' ' . $no . ': ' . $data['name'] . ', ' . $data['city'] . '. Open Boxkart admin → Partners → Registration desk.');
        $errs = array_merge(partner_files_posted('photo', 'photo', $pid, $data['name'], 1), partner_files_posted('samples', 'sample', $pid, $data['name']), partner_files_posted('docs', 'doc', $pid, $data['name']));
        $done = array('no' => $no, 'name' => $data['name'], 'upd' => (bool) $upd, 'errs' => $errs);
    }
}
$fld = function ($k, $label, $html, $help = '') use ($E) {
    return '<div class="f"><label for="pj-' . $k . '">' . e($label) . '</label>' . $html . (isset($E[$k]) ? '<span style="color:#ab322d;font-size:13px;font-weight:600">' . e($E[$k]) . '</span>' : ($help !== '' ? '<span class="sub">' . e($help) . '</span>' : '')) . '</div>';
};
$ti = function ($k, $label, $type = 'text', $ph = '', $attr = '') use ($v, $fld) {
    return $fld($k, $label, '<input id="pj-' . $k . '" type="' . $type . '" name="' . $k . '" value="' . e($v[$k]) . '"' . ($ph !== '' ? ' placeholder="' . e($ph) . '"' : '') . ' ' . $attr . '>');
};
$sel = function ($k, $label, $list) use ($v, $fld) {
    $h = '<select id="pj-' . $k . '" name="' . $k . '"><option value="">Choose…</option>';
    foreach ($list as $x) {
        $h .= '<option' . ($v[$k] === $x ? ' selected' : '') . '>' . e($x) . '</option>';
    }
    return $fld($k, $label, $h . '</select>');
};
portal_head('Partners', 'partner_join.php');
?>
<div class="narrow" style="max-width:860px">
<?php if ($done): ?>
  <div class="card1"><p><?= pill($done['upd'] ? 'Update received' : 'Registration received', 'green') ?></p><h2 style="margin:10px 0 6px">Thank you, <?= e($done['name']) ?>.</h2>
    <p class="lead">Your reference is <b style="font-family:ui-monospace,monospace"><?= e($done['no']) ?></b>. The Boxkart Registration Desk verifies your details, portfolio and credentials, usually within two working days. Once approved you receive your partner ID and an activation code.</p>
<?php if ($done['errs']): ?><div class="flash warn">Some files were not kept: <?= e(implode(' ', $done['errs'])) ?></div><?php endif; ?>
    <div class="mfoot" style="justify-content:flex-start"><a class="btn ghost" href="partner_status.php">Check my registration</a><a class="btn ghost" href="home.php">Close</a></div></div>
<?php else: ?>
  <h2><?= $upd ? 'Update your registration' : 'Partner registration' ?></h2><p class="lead">The Boxkart Registration Desk checks every registration. Approved partners get a login. Already registered? <a href="partner_status.php" style="color:var(--green-dark);font-weight:650">Check my registration</a> · <a href="partner_login.php" style="color:var(--green-dark);font-weight:650">Partner login</a></p>
  <form class="card1" method="post" action="partner_join.php" enctype="multipart/form-data" novalidate><?= csrf_field() ?><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<?php if ($upd): ?><div class="flash warn">Updating registration <b><?= e($upd['partner_no']) ?></b>. <?= e($upd['desk_msg']) ?></div><?php endif; ?>
<?php if (isset($E['_'])): ?><div class="flash err"><?= e($E['_']) ?></div><?php elseif ($E): ?><div class="flash err">Please correct the fields marked below.</div><?php endif; ?>
    <div class="form" style="grid-template-columns:repeat(3,1fr)"><?= $ti('name', 'Full name', 'text', '', 'autocomplete="name" maxlength="80"') ?><?= $ti('phone', 'Mobile number', 'tel', '98765 43210', 'inputmode="tel" maxlength="14"') ?><?= $ti('wa', 'WhatsApp number', 'tel', 'Same as mobile if blank', 'inputmode="tel" maxlength="14"') ?>
      <?= $ti('email', 'Email ID', 'email', '', 'autocomplete="email" maxlength="120"') ?><?= $ti('city', 'Location / city', 'text', 'Coimbatore', 'maxlength="80"') ?><?= $sel('role', 'Professional role', partner_roles()) ?>
      <?= $ti('experience', 'Years of experience', 'text', '', 'inputmode="numeric" maxlength="2"') ?><?= $ti('pwork', 'Preferred work location', 'text', 'e.g. Coimbatore and Tiruppur', 'maxlength="200"') ?><?= $sel('availability', 'Availability', $avail) ?></div>
    <div class="form" style="grid-template-columns:1fr;margin-top:14px"><?= $fld('skills', 'Skills and specialization', '<textarea id="pj-skills" name="skills" rows="2" maxlength="600" placeholder="e.g. Modular kitchens, AutoCAD and SketchUp, site measurement">' . e($v['skills']) . '</textarea>') ?>
      <?= $fld('portfolio', 'Portfolio links (optional)', '<textarea id="pj-portfolio" name="portfolio" rows="2" maxlength="600" placeholder="Website, Behance, Google Drive or Instagram links">' . e($v['portfolio']) . '</textarea>') ?></div>
    <div class="form" style="grid-template-columns:repeat(3,1fr);margin-top:14px"><?= $fld('photo', 'Profile photo', '<input id="pj-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">', 'JPG or PNG, up to 2 MB') ?>
      <?= $fld('samples', 'Work samples', '<input id="pj-samples" type="file" name="samples[]" accept="image/jpeg,image/png,image/webp,.pdf" multiple>', 'Images or PDFs, up to 6 files, 2 MB each') ?>
      <?= $fld('docs', 'Resume and documents', '<input id="pj-docs" type="file" name="docs[]" accept=".pdf,.doc,.docx,image/jpeg,image/png" multiple>', 'Resume, ID proof, certificates') ?></div>
<?php if ($E): ?><p class="note" style="margin-top:8px">Choose the files again: a browser does not keep them when a form comes back.</p><?php endif; ?>
    <details class="box" style="margin-top:16px"><summary style="cursor:pointer;font-weight:650">Partner communication rules</summary><ul style="margin:10px 0 0 18px;line-height:1.7"><li>Communicate only with the Boxkart team, through the platform.</li><li>Do not contact the client directly.</li><li>All instructions, updates, questions and submissions go through Boxkart. Boxkart is the bridge between the client and you.</li><li>Client and project details are shared only as the assigned work needs them.</li><li>Do not negotiate, share quotations or discuss prices or commercial terms with clients.</li></ul></details>
    <label style="display:flex;gap:10px;align-items:flex-start;margin-top:14px;cursor:pointer"><input type="checkbox" name="agree" value="1"<?= post('agree') === '1' || $upd ? ' checked' : '' ?> style="margin-top:3px"> <span>I agree to work through Boxkart and follow the communication rules.</span></label>
<?php if (isset($E['agree'])): ?><p style="color:#ab322d;font-size:13px;font-weight:600;margin:4px 0 0"><?= e($E['agree']) ?></p><?php endif; ?>
    <div class="mfoot"><a class="btn ghost" href="partner_status.php">Check my registration</a><button class="btn" type="submit"><?= $upd ? 'Send the update' : 'Submit registration' ?></button></div></form>
<?php endif; ?>
</div>
<?php portal_foot();
