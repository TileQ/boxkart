<?php
/** Boxkart · Partners · open a partner's photo, work sample, document or a file uploaded on an assignment: the office, or the partner it belongs to */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$f = row('SELECT f.*, j.partner_id AS job_partner, j.user_id AS job_user FROM partner_files f LEFT JOIN partner_jobs j ON j.id = f.job_id WHERE f.id = ?', array((int) get('id')));
$me = partner_me();
$u = current_user();
$office = $u && $u['is_active'] && in_array(area_of('partner_desk.php'), role_areas($u['role']), true);
$mine = $u && $u['is_active'] && $f && $f['job_user'] && (int) $f['job_user'] === (int) $u['id']; // a Boxkart designer: the files of their own work
if (!$f || !($office || $mine || ($me && ((int) $f['partner_id'] === (int) $me['id'] || (int) $f['job_partner'] === (int) $me['id'])))) {
    http_response_code(404);
    exit('File not found.');
}
partner_file_send($f);
