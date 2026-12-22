<?php
/** Boxkart · Super admin dashboard: the whole of Boxkart on one page. Billing against the sales master target, leads to payment, operations, what needs attention, and six months of billing against target. */
require __DIR__ . '/includes/init.php';

if ($USER['role'] !== 'super_admin') {
    redirect('dashboard.php');
}
$ym = date('Y-m');
$from = date('Y-m-01');
$to = date('Y-m-t');
$dim = (int) date('t');
$timeP = (int) round((int) date('j') / $dim * 100);
// short money, as on the HTML dashboard: ₹1.20 Cr, ₹4.50 L, ₹85K
$cmp = function ($n) {
    $n = (float) $n;
    return $n >= 1e7 ? '₹' . number_format($n / 1e7, 2) . ' Cr' : ($n >= 1e5 ? '₹' . number_format($n / 1e5, 2) . ' L' : ($n >= 1000 ? '₹' . round($n / 1000) . 'K' : money($n)));
};
$M = row('SELECT * FROM sales_masters WHERE ym = ?', array($ym));
$target = $M ? (float) $M['target'] : 0;
// billing: an order counts in the month its first payment was confirmed, at the order value before GST
$billedBy = array();
$billedN = 0;
foreach (rows("SELECT o.id, o.total - o.gst_amount AS val, (SELECT MIN(p.pay_date) FROM order_payments p WHERE p.order_id = o.id AND p.status = 'Confirmed' AND p.kind <> 'refund') AS paid_on
               FROM orders o WHERE o.stage <> 'cancelled' HAVING paid_on >= ?", array(date('Y-m-01', strtotime('-5 months')))) as $r) {
    $k = substr($r['paid_on'], 0, 7);
    $billedBy[$k] = (isset($billedBy[$k]) ? $billedBy[$k] : 0) + (float) $r['val'];
    $billedN += $k === $ym ? 1 : 0;
}
$billed = isset($billedBy[$ym]) ? $billedBy[$ym] : 0;
$pctT = $target > 0 ? (int) round($billed / $target * 100) : null;
$new = row("SELECT COUNT(*) n, COALESCE(SUM(total - gst_amount), 0) v FROM orders WHERE stage <> 'cancelled' AND order_date BETWEEN ? AND ?", array($from, $to));
$quoted = (int) val("SELECT COUNT(*) FROM orders WHERE (est_at BETWEEN ? AND ?) OR (qt_at BETWEEN ? AND ?)", array($from . ' 00:00:00', $to . ' 23:59:59', $from . ' 00:00:00', $to . ' 23:59:59'));
$st = pairs('SELECT stage, COUNT(*) FROM orders GROUP BY stage');
$g = function ($k) use ($st) { return isset($st[$k]) ? (int) $st[$k] : 0; };
$dueAmt = 0;
foreach (orders_list("AND o.stage = 'pay'") as $o) {
    $dueAmt += $o['due'];
}
$reqM = (int) val('SELECT COUNT(*) FROM login_requests WHERE created_at BETWEEN ? AND ?', array($from . ' 00:00:00', $to . ' 23:59:59'));
$reqWait = (int) val("SELECT COUNT(*) FROM login_requests WHERE status = 'Received'");
$enqM = (int) val('SELECT COUNT(*) FROM enquiries WHERE created_at BETWEEN ? AND ?', array($from . ' 00:00:00', $to . ' 23:59:59'));
$enqNew = (int) val("SELECT COUNT(*) FROM enquiries WHERE status = 'new'");
$leadsM = (int) val('SELECT COUNT(*) FROM jw_leads WHERE created_at BETWEEN ? AND ?', array($from . ' 00:00:00', $to . ' 23:59:59'));
$leadsOpen = (int) val('SELECT COUNT(*) FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE s.seq < 7');
$pipe = (float) val('SELECT COALESCE(SUM(l.est_value), 0) FROM jw_leads l JOIN jw_lead_stages s ON s.id = l.stage_id WHERE s.seq IN (5, 6)');
$m2d = (int) val("SELECT COUNT(*) FROM orders WHERE channel = 'm2d' AND stage NOT IN ('done', 'cancelled')");
$fx = array('open' => (int) val("SELECT COUNT(*) FROM fx_orders WHERE status NOT IN ('completed', 'cancelled')"), 'today' => (int) val("SELECT COUNT(*) FROM fx_orders WHERE visit_date = CURDATE() AND status NOT IN ('completed', 'cancelled')"),
    'newB' => (int) val("SELECT COUNT(*) FROM fx_requests WHERE status = 'New'"), 'waitQ' => (int) val("SELECT COUNT(*) FROM fx_quotes WHERE status = 'sent'"));
$fl = array('partners' => (int) val("SELECT COUNT(*) FROM partners WHERE status = 'active'"), 'open' => (int) val("SELECT COUNT(*) FROM partner_jobs WHERE status NOT IN ('done', 'review', 'submitted', 'off', 'draft')"),
    'review' => (int) val("SELECT COUNT(*) FROM partner_jobs WHERE status = 'review'"), 'apply' => (int) val("SELECT COUNT(*) FROM partners WHERE status = 'pending'"));
$mm = array('month' => (int) val('SELECT COUNT(*) FROM mart_orders WHERE created_at BETWEEN ? AND ?', array($from . ' 00:00:00', $to . ' 23:59:59')), 'open' => (int) val("SELECT COUNT(*) FROM mart_orders WHERE status NOT IN ('delivered', 'cancelled')"),
    'new' => (int) val("SELECT COUNT(*) FROM mart_orders WHERE status = 'received'"));
$toCheck = (int) val("SELECT COUNT(*) FROM order_payments WHERE status = 'To check'");
$visits = (int) val("SELECT COUNT(*) FROM orders WHERE channel = 'm2d' AND stage = 'confirm' AND visit_state = 'booked'");

$fun = array(array('Enquiries and login requests', $enqM + $reqM), array('New leads', $leadsM), array('Quotations shared', $quoted), array('Orders placed', (int) $new['n']), array('Paid and billed', $billedN));
$fMax = 1;
foreach ($fun as $f) {
    $fMax = max($fMax, $f[1]);
}
$ops = array(
    array('Production', $g('prod') . ' in production', $g('confirm') . ' waiting to confirm · ' . $g('dispatch') . ' ready to dispatch', 'prod_plan.php'),
    array('Dispatch and fitting', $g('transit') . ' on the way', $g('done') . ' delivered', 'dispatch.php'),
    array('M2D projects', $m2d . ' open', 'Measurement to delivery projects in hand', 'm2d_slots.php'),
    array('Fixio', $fx['open'] . ' open jobs', $fx['today'] . ' today · ' . $fx['newB'] . ' new bookings · ' . $fx['waitQ'] . ' quotations with clients', 'fx_orders.php'),
    array('Partner network', $fl['partners'] . ' active partners', $fl['open'] . ' jobs in hand · ' . $fl['review'] . ' to review', 'partner_jobs.php'),
    array('Material Mart', $mm['month'] . ' orders this month', $mm['open'] . ' open · public site ' . (see('mart_public') ? 'on' : 'off') . ' · clients ' . (see('mart') ? 'on' : 'off'), 'order_mart.php'),
);
$att = array();
if (!$M) {
    $att[] = array('No sales master for this month: nothing to measure the billing against', 'sales_master.php');
}
if ($enqNew) {
    $att[] = array($enqNew . ' new ' . ($enqNew === 1 ? 'enquiry' : 'enquiries') . ' to call back', 'enquiries.php');
}
if ($reqWait) {
    $att[] = array($reqWait . ' login ' . ($reqWait === 1 ? 'request is' : 'requests are') . ' waiting for approval', 'login_requests.php');
}
if ($g('pay')) {
    $att[] = array($g('pay') . ' ' . ($g('pay') === 1 ? 'order is' : 'orders are') . ' waiting for payment (' . money($dueAmt) . ')', 'order_payments.php');
}
if ($toCheck) {
    $att[] = array($toCheck . ' ' . ($toCheck === 1 ? 'payment' : 'payments') . ' reported by clients to check in the bank', 'order_payments.php');
}
if ($fl['review']) {
    $att[] = array($fl['review'] . ' site ' . ($fl['review'] === 1 ? 'job' : 'jobs') . ' submitted by partners or designers to review', 'partner_jobs.php');
}
if ($fl['apply']) {
    $att[] = array($fl['apply'] . ' partner ' . ($fl['apply'] === 1 ? 'application' : 'applications') . ' to decide', 'partners.php');
}
if ($visits) {
    $att[] = array($visits . ' measurement ' . ($visits === 1 ? 'visit' : 'visits') . ' to confirm', 'm2d_slots.php');
}
if ($mm['new']) {
    $att[] = array($mm['new'] . ' material ' . ($mm['new'] === 1 ? 'order' : 'orders') . ' to price or confirm', 'order_mart.php');
}
$trend = array();
$tMax = 1;
$targets = pairs('SELECT ym, target FROM sales_masters');
for ($k = 5; $k >= 0; $k--) {
    $key = date('Y-m', strtotime(date('Y-m-01') . ' -' . $k . ' months'));
    $t = array('l' => date('M', strtotime($key . '-01')), 'billed' => isset($billedBy[$key]) ? $billedBy[$key] : 0, 'target' => isset($targets[$key]) ? (float) $targets[$key] : 0);
    $tMax = max($tMax, $t['billed'], $t['target']);
    $trend[] = $t;
}
$kpi = function ($l, $v, $s, $tone, $href) {
    return '<a class="sd218-k ' . $tone . '" href="' . e($href) . '"><span class="lab">' . e($l) . '</span><b class="mono">' . e($v) . '</b>' . ($s !== '' ? '<small>' . e($s) . '</small>' : '') . '</a>';
};

$page = array('title' => 'Super admin dashboard', 'crumb' => 'Today', 'active' => 'supdash');
include __DIR__ . '/includes/header.php';
?>
<style>
.sd218{display:grid;gap:14px}.sd218-head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.sd218-head .help{margin:0}
.sd218-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
.sd218-k{background:var(--card,#fff);border:1px solid var(--line);border-top:3px solid var(--green,#3d8b2f);border-radius:12px;padding:12px 14px;cursor:pointer}.sd218-k.warn{border-top-color:#e08a00}.sd218-k.good{border-top-color:#2e7d32}
.sd218-k b{display:block;font-size:22px;margin:4px 0 2px}.sd218-k small{color:var(--muted);font-size:12px;line-height:1.35;display:block}
.sd218-bar{display:grid;grid-template-columns:90px 1fr 52px;gap:10px;align-items:center;margin:8px 0}.sd218-bar i{height:10px;border-radius:99px;background:var(--line);overflow:hidden}.sd218-bar u{display:block;height:100%;background:#555;border-radius:99px}.sd218-bar.ok u{background:#2e7d32}.sd218-bar.low u{background:#e08a00}
.sd218-two{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.sd218-fun{list-style:none;margin:0;padding:0;display:grid;gap:8px}.sd218-fun li{display:grid;grid-template-columns:minmax(150px,1.1fr) 2fr 40px;gap:10px;align-items:center;font-size:13.5px}.sd218-fun i{height:12px;border-radius:99px;background:var(--line);overflow:hidden}.sd218-fun u{display:block;height:100%;background:var(--green,#3d8b2f);border-radius:99px}
.sd218-att{list-style:none;margin:0;padding:0}.sd218-att button{display:flex;justify-content:space-between;gap:10px;width:100%;text-align:left;background:none;border:0;border-top:1px solid var(--line);padding:10px 2px;font:inherit;font-size:13.5px;cursor:pointer;color:inherit}.sd218-att li:first-child button{border-top:0}.sd218-att span{color:var(--muted)}
.sd218-ops{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.sd218-op{text-align:left;background:var(--card,#fff);border:1px solid var(--line);border-radius:12px;padding:12px 14px;font:inherit;cursor:pointer;color:inherit;display:grid;gap:3px}.sd218-op b{font-size:16px}.sd218-op small{color:var(--muted);font-size:12.5px}
.sd218-trend{display:flex;gap:12px;align-items:flex-end;padding-top:8px}.sd218-col{flex:1;display:grid;justify-items:center;gap:6px;font-size:12px}.sd218-col small{color:var(--muted)}
.sd218-cv{position:relative;width:100%;height:130px;display:flex;align-items:flex-end}.sd218-cv i{display:block;width:100%;background:#e08a00;border-radius:6px 6px 0 0;min-height:2px}.sd218-cv i.hit{background:#2e7d32}.sd218-cv em{position:absolute;left:-3px;right:-3px;border-top:2px dashed #333;opacity:.55}
.lm218{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.lm218 p{margin:0}
@media (max-width:1100px){.sd218-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:820px){.sd218-kpis,.sd218-ops{grid-template-columns:1fr 1fr}.sd218-two{grid-template-columns:1fr}}
.sd218 a.sd218-k,.sd218 a.sd218-op{text-decoration:none;color:inherit;display:block}.sd218 a.sd218-op{display:grid}.sd218 .lab{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}.sd218 .mono{font-family:var(--mono,monospace)}
.sd218 .tm-card{background:var(--card,#fff);border:1px solid var(--line);border-radius:12px;padding:14px 16px}.sd218 .sec-h{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:8px}.sd218 .sec-h p{margin:0}.sd218 .help{color:var(--muted);font-size:13px}
.sd218-att a{display:flex;justify-content:space-between;gap:10px;border-top:1px solid var(--line);padding:10px 2px;font-size:13.5px;color:inherit;text-decoration:none}.sd218-att li:first-child a{border-top:0}.sd218-head a{margin-left:14px;font-size:13.5px}
</style>
<div class="panel">
<?= panel_head('Super admin dashboard', 'The whole of Boxkart on one page: billing against target, leads to payment, operations and what needs attention.') ?>
<div class="sd218">
  <div class="sd218-head"><p class="help"><?= e(date('l, j F Y')) ?> · day <?= (int) date('j') ?> of <?= $dim ?></p><div><a href="leads.php">Lead management ›</a><a href="sales_master.php">Sales management ›</a><a href="sales_dashboard.php">Sales dashboard ›</a><a href="dashboard.php">Dashboard ›</a></div></div>
  <div class="sd218-kpis">
    <?= $kpi('Billed this month', $cmp($billed), $M ? $pctT . '% of ' . $cmp($target) . ' target · ' . $timeP . '% of the month gone' : 'no sales master for this month', $pctT !== null && $pctT >= $timeP ? 'good' : 'warn', 'sales_master.php') ?>
    <?= $kpi('Orders this month', (string) (int) $new['n'], $cmp($new['v']) . ' placed, before GST', '', 'orders.php') ?>
    <?= $kpi('Payments due', money($dueAmt), $g('pay') . ' ' . ($g('pay') === 1 ? 'order' : 'orders') . ' waiting', $g('pay') ? 'warn' : '', 'order_payments.php') ?>
    <?= $kpi('New leads this month', (string) ($leadsM + $reqM + $enqM), ($enqM + $reqM) . ' enquiries and login requests · ' . $leadsM . ' in Lead management', '', 'leads.php') ?>
    <?= $kpi('Open pipeline', $cmp($pipe), $leadsOpen . ' open leads · quotation to negotiation', '', 'leads.php') ?>
  </div>
<?php if ($M && $target > 0): ?>
  <section class="tm-card sd218-pace"><div class="sec-h"><p class="lab">Billing against the month's target</p><a href="sales_master.php">Targets ›</a></div>
    <div class="sd218-bar"><span>Month gone</span><i><u style="width:<?= $timeP ?>%"></u></i><b class="mono"><?= $timeP ?>%</b></div>
    <div class="sd218-bar <?= $pctT >= $timeP ? 'ok' : 'low' ?>"><span>Billed</span><i><u style="width:<?= min(100, $pctT) ?>%"></u></i><b class="mono"><?= $pctT ?>%</b></div>
    <p class="help"><?= $pctT >= $timeP ? 'Ahead of pace.' : 'Behind pace by ' . e($cmp($target * $timeP / 100 - $billed)) . '.' ?> Billing is Boxkart orders with payment confirmed, at the order value before GST.</p></section>
<?php endif; ?>
  <div class="sd218-two">
    <section class="tm-card"><div class="sec-h"><p class="lab">This month, enquiry to payment</p></div><ul class="sd218-fun"><?php foreach ($fun as $f): ?><li><span><?= e($f[0]) ?></span><i><u style="width:<?= (int) round($f[1] / $fMax * 100) ?>%"></u></i><b class="mono"><?= (int) $f[1] ?></b></li><?php endforeach; ?></ul></section>
    <section class="tm-card"><div class="sec-h"><p class="lab">Needs attention</p></div><?php if ($att): ?><ul class="sd218-att"><?php foreach (array_slice($att, 0, 9) as $a): ?><li><a href="<?= e($a[1]) ?>"><?= e($a[0]) ?><span>›</span></a></li><?php endforeach; ?></ul><?php else: ?><p class="help">Nothing waiting.</p><?php endif; ?></section>
  </div>
  <div class="sd218-ops"><?php foreach ($ops as $o): ?><a class="sd218-op" href="<?= e($o[3]) ?>"><span class="lab"><?= e($o[0]) ?></span><b><?= e($o[1]) ?></b><small><?= e($o[2]) ?></small></a><?php endforeach; ?></div>
  <section class="tm-card"><div class="sec-h"><p class="lab">Billing against target, last six months</p><span class="help">Bars are billed; the line is the sales master target</span></div>
    <div class="sd218-trend"><?php foreach ($trend as $t): ?><div class="sd218-col"><small class="mono"><?= $t['billed'] ? e($cmp($t['billed'])) : '—' ?></small><div class="sd218-cv"><i style="height:<?= (int) round($t['billed'] / $tMax * 100) ?>%" class="<?= $t['target'] && $t['billed'] >= $t['target'] ? 'hit' : '' ?>"></i><?php if ($t['target']): ?><em style="bottom:<?= (int) round($t['target'] / $tMax * 100) ?>%" title="Target <?= e($cmp($t['target'])) ?>"></em><?php endif; ?></div><span><?= e($t['l']) ?></span></div><?php endforeach; ?></div></section>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
