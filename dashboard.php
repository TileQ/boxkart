<?php
/** Boxkart · Dashboard: money to collect, the factory, orders by channel, and what needs the team */
require __DIR__ . '/includes/init.php';

$see_orders = can_open('orders.php');
$orders = $see_orders ? orders_list(order_scope()) : array();
$ch = order_channels();
$st = order_stages();
$due = 0;
$due_n = 0;
$by_stage = array();
$by_ch = array();
$since = date('Y-m-d', strtotime('-30 days'));
$pieces = 0;
foreach ($orders as $o) {
    $by_stage[$o['stage']] = (isset($by_stage[$o['stage']]) ? $by_stage[$o['stage']] : 0) + 1;
    if (!isset($by_ch[$o['channel']])) {
        $by_ch[$o['channel']] = array(0, 0, 0);
    }
    if ($o['stage'] !== 'cancelled') {
        $by_ch[$o['channel']][0]++;
        $by_ch[$o['channel']][2] += $o['total'];
        if ($o['order_date'] >= $since) {
            $by_ch[$o['channel']][1]++;
        }
    }
    if ($o['due'] > 0.5) {
        $due += $o['due'];
        $due_n++;
    }
    if ($o['stage'] === 'prod') {
        $pieces += $o['pieces'];
    }
}
$g = function ($k) use ($by_stage) {
    return isset($by_stage[$k]) ? $by_stage[$k] : 0;
};
$al = alerts_now();
$page = array('title' => 'Dashboard', 'crumb' => 'Orders', 'active' => 'dash');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Dashboard', 'Good ' . (date('G') < 12 ? 'morning' : (date('G') < 17 ? 'afternoon' : 'evening')) . ', ' . $USER['name'] . '. This is where Boxkart stands today, ' . date('d-m-Y') . '.') ?>
<?php if ($USER['role'] === 'super_admin'):
    // billing = payments confirmed in the bank, by month
    $target = (float) setting('billing_target', 0);
    $bill = pairs("SELECT DATE_FORMAT(pay_date, '%Y-%m'), SUM(CASE WHEN kind = 'refund' THEN -amount ELSE amount END) FROM order_payments WHERE status = 'Confirmed' AND pay_date >= ? GROUP BY 1", array(date('Y-m-01', strtotime('-5 months'))));
    $now = isset($bill[date('Y-m')]) ? (float) $bill[date('Y-m')] : 0;
    $dim = (int) date('t');
    $pace = $target * (int) date('j') / $dim;
    $fun = array(array('Enquiries and login requests', (int) val('SELECT COUNT(*) FROM login_requests') + (int) val('SELECT COUNT(*) FROM jw_leads')), array('Orders received', count($orders)),
        array('Approved', count(array_filter($orders, function ($o) { return !in_array($o['stage'], array('confirm', 'cancelled'), true); }))),
        array('Advance paid', count(array_filter($orders, function ($o) { return $o['stage'] !== 'cancelled' && $o['paid'] > 0; }))),
        array('Delivered', $g('done')));
    $fmax = max(1, $fun[0][1], $fun[1][1]); ?>
  <?= sec('SUPER ADMIN · THIS MONTH') ?>
  <div class="grid2">
    <div>
      <?= kv(array(array('Billed this month', '<b style="font-size:22px">' . money($now) . '</b>'), array('Month target', $target > 0 ? money($target) : 'Not set'), array('Expected by today', $target > 0 ? money(round($pace)) : '—'),
          array('Against pace', $target > 0 ? ($now >= $pace ? pill('Ahead by ' . money(round($now - $pace)), 'green') : pill('Behind by ' . money(round($pace - $now)), 'red')) : '—'),
          array('Needed per day left', $target > 0 && $dim > (int) date('j') ? money(round(max(0, $target - $now) / ($dim - (int) date('j')))) : '—'))) ?>
      <form method="post" action="crm_action.php" class="tools" style="margin-top:14px;align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="do" value="target">
        <div class="f" style="width:220px"><label>Billing target for a month ₹</label><input type="number" name="billing_target" min="0" step="1000" value="<?= (float) $target ?>"></div><button class="btn ghost" type="submit">Save</button></form>
      <p class="note">Billing is the payments confirmed in the bank.</p>
    </div>
    <div>
      <div style="display:flex;gap:10px;align-items:flex-end;height:150px">
<?php $bmax = max(1, $target, $bill ? max($bill) : 0);
    for ($i = 5; $i >= 0; $i--):
        $k = date('Y-m', strtotime(date('Y-m-01') . ' -' . $i . ' months'));
        $v = isset($bill[$k]) ? (float) $bill[$k] : 0; ?>
        <div style="flex:1;text-align:center;font-size:12px;color:#5d655f"><div style="font-weight:650;color:var(--ink)"><?= $v > 0 ? e(money_short($v)) : '—' ?></div><div style="height:<?= max(2, round($v / $bmax * 100)) ?>px;background:<?= $i ? '#b9d9a8' : 'var(--green-dark)' ?>;border-radius:6px 6px 0 0;margin-top:4px"></div><?= e(date('M', strtotime($k . '-01'))) ?></div>
<?php endfor; ?>
      </div>
      <div style="margin-top:16px"><?php foreach ($fun as $f): ?>
        <div style="display:grid;grid-template-columns:200px 1fr 40px;gap:10px;align-items:center;padding:5px 0;font-size:14px"><span><?= e($f[0]) ?></span><span style="height:8px;border-radius:6px;background:#eceee8;overflow:hidden"><span style="display:block;height:100%;width:<?= round($f[1] / $fmax * 100) ?>%;background:var(--green)"></span></span><b style="text-align:right"><?= (int) $f[1] ?></b></div>
<?php endforeach; ?></div>
    </div>
  </div>
<?php endif; ?>
<?php if ($see_orders): ?>
  <?= stats(array(array('Payments due', is_office() ? money($due) : '—'), array('Amounts to follow up', is_office() ? $due_n : '—'), array('To approve', $g('confirm')), array('In production', $g('prod')), array('Pieces in the factory', qty($pieces)), array('Ready to dispatch', $g('dispatch')))) ?>
  <?= sec('ORDERS BY CHANNEL') ?>
  <div class="stats" style="margin-top:0">
<?php foreach ($ch as $k => $n):
    $c = isset($by_ch[$k]) ? $by_ch[$k] : array(0, 0, 0); ?>
    <a class="stat" href="orders.php?ch=<?= e($k) ?>&stage=all" style="display:block;color:inherit"><i><?= e($n) ?></i><b><?= (int) $c[0] ?></b><span class="sub"><?= (int) $c[1] ?> in 30 days<?= is_office() && $c[2] > 0 ? ' · ' . money_short($c[2]) : '' ?></span></a>
<?php endforeach; ?>
  </div>
<?php endif; ?>
  <div class="grid2" style="margin-top:18px">
    <div>
      <?= sec('NEEDS THE TEAM') ?>
<?php if (!$al): ?><p class="note">Nothing needs attention.</p><?php endif;
foreach (array_slice($al, 0, 9) as $a): ?>
      <a href="<?= e($a[3]) ?>" style="display:flex;gap:10px;align-items:flex-start;padding:9px 0;border-bottom:1px solid var(--line);color:inherit;font-size:14px"><?= pill($a[1], $a[0]) ?><span><?= e($a[2]) ?></span></a>
<?php endforeach;
if (count($al) > 9): ?><p class="note" style="margin-top:10px"><a href="alerts.php" style="color:var(--green-dark);font-weight:650">All <?= count($al) ?> alerts →</a></p><?php endif; ?>
    </div>
    <div>
      <?= sec('WHERE THE ORDERS ARE') ?>
<?php if (!$see_orders): ?><p class="note">Your login does not open orders.</p><?php else:
    $tot = max(1, count($orders));
    foreach ($st as $k => $s): ?>
      <a href="orders.php?stage=<?= e($k) ?>" style="display:grid;grid-template-columns:150px 1fr 40px;gap:10px;align-items:center;padding:7px 0;color:inherit;font-size:14px"><span><?= e($s[0]) ?></span>
        <span style="height:8px;border-radius:6px;background:#eceee8;overflow:hidden"><span style="display:block;height:100%;width:<?= round($g($k) / $tot * 100) ?>%;background:var(--green)"></span></span><b style="text-align:right"><?= $g($k) ?></b></a>
<?php endforeach; endif; ?>
    </div>
  </div>
<?php if (can_open('leads.php')):
    $leads = jw_leads();
    $open = 0;
    $today = 0;
    foreach ($leads as $l) {
        if (!$l['closed']) {
            $open++;
            $today += $l['due'] ? 1 : 0;
        }
    } ?>
  <?= sec('FOLLOW UP') ?>
  <?= stats(array(array('Open leads', $open), array('Follow up today', $today), array('Clients', (int) val('SELECT COUNT(*) FROM jw_clients')), array('Box models live', (int) val("SELECT COUNT(*) FROM boxes WHERE status = 'Live'")))) ?>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
