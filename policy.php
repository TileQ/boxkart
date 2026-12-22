<?php
/** Boxkart · public website · Terms of use, Privacy policy, Refund and cancellation (the HTML's v237 texts, with the company's own details) */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
$TABS = array('terms' => 'Terms of use', 'privacy' => 'Privacy policy', 'refund' => 'Refund and cancellation');
$p = isset($TABS[get('p')]) ? get('p') : 'terms';
$T = require __DIR__ . '/includes/policy_text.php';
$adv = (int) setting('order_advance_pct', 80);
$legal = trim((string) setting('company_legal')) !== '' ? setting('company_legal') : setting('company_name', 'Boxkart');
$addr = trim((string) setting('company_address'));
$ph = trim((string) setting('company_phone'));
$html = strtr($T[$p], array('{LEGAL}' => e($legal), '{ADDR}' => e($addr !== '' ? $addr : 'Coimbatore'), '{PHONE}' => e($ph), '{ADV}' => $adv, '{BAL}' => 100 - $adv));
$home = portal_client() ? 'portal.php' : 'home.php';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($TABS[$p]) ?> · Boxkart</title><link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/css/app.css?v=2"><link rel="stylesheet" href="assets/css/theme.css?v=5"><link rel="stylesheet" href="assets/css/home266.css?v=3">
<style>
.pol{max-width:860px;margin:0 auto;padding:36px 24px 72px;font-family:var(--font-body);color:var(--ink)}
.pol h1{font:800 34px/1.15 var(--font-display);margin:0 0 18px}
.pol-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 22px}
.pol-tabs a{padding:9px 14px;border:1px solid var(--line);border-radius:999px;background:#fff;font-weight:600;font-size:14px;color:var(--ink);text-decoration:none}
.pol-tabs a[aria-current]{background:var(--accent);border-color:var(--accent);color:#fff}
.pol-doc{background:#fff;border:1px solid var(--line);border-radius:16px;padding:26px 28px;font-size:15.5px;line-height:1.62}
.pol-doc h3{font:700 18px/1.3 var(--font-display);margin:24px 0 8px}
.pol-doc h3:first-child{margin-top:0}
.pol-doc p{margin:0 0 12px}
.pol-doc ul{margin:0 0 12px;padding-left:22px}
.pol-doc li{margin:0 0 7px}
.pol-doc a{color:var(--accent)}
@media (max-width:600px){.pol{padding:24px 14px 56px}.pol h1{font-size:27px}.pol-doc{padding:18px 16px}}
</style></head><body class="guest view-home">
<header class="nhh"><a class="nhh-b" href="<?= $home ?>" aria-label="Boxkart: home"><img src="assets/logo-full.svg" alt="Boxkart"></a>
  <div class="nhh-r"><a class="nhh-btn" href="<?= $home ?>">← Home</a><?php if (!portal_client()): ?><a class="nhh-btn pri" href="portal_login.php">Login</a><?php endif; ?></div></header>
<main class="pol"><h1><?= e($TABS[$p]) ?></h1>
  <nav class="pol-tabs" aria-label="Policies"><?php foreach ($TABS as $k => $t): ?><a href="policy.php?p=<?= $k ?>"<?= $k === $p ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?></nav>
  <div class="pol-doc"><?= $html ?></div>
</main>
<footer class="nh-foot"><div class="nh-fin sm"><span>© <?= date('Y') ?> Boxkart.</span><nav class="nh-fl" aria-label="More"><?php foreach ($TABS as $k => $t): ?><button type="button" onclick="location.href='policy.php?p=<?= $k ?>'"><?= e($t) ?></button><?php endforeach; ?></nav></div></footer>
<script src="assets/js/lang.js?v=1"></script>
</body></html>
