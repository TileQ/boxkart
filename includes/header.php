<?php
/**
 * B360 · top of every signed-in page: the main menu and the title bar.
 * Set before including:  $page = array('title' => 'Leads', 'crumb' => 'Job Work Management', 'active' => 'leads');
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
if (!isset($page)) {
    $page = array();
}
$__title  = isset($page['title']) ? $page['title'] : APP_NAME;
$__crumb  = isset($page['crumb']) ? $page['crumb'] : 'Job Work Management';
$__active = isset($page['active']) ? $page['active'] : '';

// The main menu. Job Work is the main menu; Sales Management and Cutlist Pro follow as normal pages.
$__menu = array(
    array('head' => 'Job Work Management', 'icon' => '<path d="M3 7h18v13H3z"/><path d="M8 7V4h8v3"/><path d="M3 12h18"/>', 'href' => 'leads.php', 'items' => array(
        array('leads',     '01', 'Leads',             'leads.php'),
        array('leaddesk',  '—',  'Lead desk',         'lead_desk.php'),
        array('clients',   '02', 'Clients',           'clients.php'),
        array('quote',     '03', 'Quotation',         'quotations.php'),
        array('order',     '04', 'Order Plan',        'order_plan.php'),
        array('material',  '05', 'Material In / Out', 'material.php'),
        array('payment',   '06', 'Payments',          'payments.php'),
        array('-'),
        array('report',    '—',  'Reports',           'reports.php'),
        array('master',    '—',  'Master',            'master.php'),
    )),
    array('head' => 'Orders', 'icon' => '', 'href' => 'dashboard.php', 'items' => array(
        array('supdash',  '—', 'Super admin dashboard', 'dashboard_super.php'),
        array('dash',     '—', 'Dashboard',   'dashboard.php'),
        array('alerts',   '—', 'Alerts',      'alerts.php'),
        array('orders',   '—', 'Orders',      'orders.php'),
        array('assist',   '—', 'New order',   'order_form.php'),
        array('assisted', '—', 'Assisted submission', 'assist.php'),
        array('assistb',  '—', 'New order with Box Units', 'order_quote.php'),
        array('quotes',   '—', 'Quotations', 'quotations.php'),
        array('qflow',    '—', 'Quotation workflow', 'order_flow.php'),
        array('slots',    '—', 'M2D slots',      'm2d_slots.php'),
        array('mmord',    '—', 'Material orders', 'order_mart.php'),
        array('pay',      '—', 'Order payments', 'order_payments.php'),
        array('msgs',     '—', 'Messages',       'messages.php'),
    )),
    array('head' => 'Production and delivery', 'icon' => '', 'href' => 'prod_plan.php', 'items' => array(
        array('opplan',   '—', 'Production planning', 'prod_plan.php'),
        array('fplan',    '—', 'Production Planning (panels)', 'factory.php'),
        array('dcheck',   '—', 'Design check',        'design_check.php'),
        array('prod',     '—', 'Production update',   'prod_update.php'),
        array('oppack',   '—', 'Packing',             'packing.php'),
        array('signoff',  '—', 'Supervisor sign-off', 'prod_signoff.php'),
        array('trace',    '—', 'Labels and scan',     'labels.php'),
        array('probs',    '—', 'Problems',            'prod_problems.php'),
        array('-'),
        array('dispatch', '—', 'Dispatch',            'dispatch.php'),
        array('fit',      '—', 'Site work',           'site_work.php'),
    )),
    array('head' => 'Customers', 'icon' => '', 'href' => 'customers.php', 'items' => array(
        array('crm',      '—', 'Customers',        'customers.php'),
        array('crmrank',  '—', 'Top customers',    'customers_top.php'),
        array('crmfu',    '—', 'Follow-ups',       'crm_followups.php'),
        array('accounts', '—', 'Client accounts',  'client_accounts.php'),
        array('apps',     '—', 'Login requests',   'login_requests.php'),
        array('enq',      '—', 'Enquiries',        'enquiries.php'),
        array('cview',    '—', 'What clients see', 'client_see.php'),
        array('pubrates', '—', 'Public site',      'public_site.php'),
        array('crmset',   '—', 'CRM settings',     'crm_settings.php'),
    )),
    array('head' => 'Fixio', 'icon' => '', 'href' => 'fixio.php', 'items' => array(
        array('fxdash',  '—', 'Fixio dashboard',       'fixio.php'),
        array('fxbook',  '—', 'Work orders',           'fx_orders.php'),
        array('fxsched', '—', 'Schedule',              'fx_schedule.php'),
        array('fxreq',   '—', 'Service requests',      'fx_requests.php'),
        array('fxwar',   '—', 'Warranty and AMC',      'fx_warranty.php'),
        array('fxtech',  '—', 'Teams and technicians', 'fx_teams.php'),
        array('fxsub',   '—', 'Sub-contractors',       'fx_subs.php'),
        array('fxpnl',   '—', 'Project P&L',           'fx_pnl.php'),
        array('fxpart',  '—', 'Partner desk',          'fx_partners.php'),
        array('fxset',   '—', 'Fixio settings',        'fx_settings.php'),
    )),
    array('head' => 'Partners', 'icon' => '', 'href' => 'partner_desk.php', 'items' => array(
        array('fldesk', '—', 'Registration desk',   'partner_desk.php'),
        array('flwork', '—', 'Partner assignments', 'partner_jobs.php'),
        array('flnet',  '—', 'Partners',            'partners.php'),
        array('mywork', '—', 'My site work',        'design_work.php'),
    )),
    array('head' => 'Sales Management', 'icon' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>', 'href' => 'sales_dashboard.php', 'items' => array(
        array('s_dash',    '01', 'Dashboard',          'sales_dashboard.php'),
        array('s_plan',    '02', 'Plan',               'sales_plan.php'),
        array('s_targets', '03', 'Targets',            'sales_targets.php'),
        array('s_team',    '04', 'Team performance',   'sales_team.php'),
        array('s_cat',     '05', 'Category breakdown', 'sales_category.php'),
        array('s_funnel',  '06', 'Funnel',             'sales_funnel.php'),
        array('s_live',    '07', 'Live from B360',     'sales_live.php'),
        array('-'),
        array('s_master',  '—',  'Sales master',       'sales_master.php'),
        array('s_bands',   '—',  'Category bands',     'sales_bands.php'),
        array('s_reports', '—',  'Reports',            'sales_reports.php'),
        array('s_records', '—',  'Sales records',      'sales_records.php'),
    )),
    array('head' => 'Quotes and invoices', 'icon' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/><path d="M9 13h7M9 17h5"/>', 'href' => 'com_quotations.php', 'items' => array(
        array('cqm',  '01', 'Quotation management', 'com_quotations.php'),
        array('cqn',  '02', 'Create quotation',     'com_edit.php?kind=q'),
        array('cim',  '03', 'Invoice management',   'com_invoices.php'),
        array('cin',  '04', 'Create invoice',       'com_edit.php?kind=i'),
        array('-'),
        array('ctq',  '—',  'Quotation templates',  'com_templates.php?kind=q'),
        array('cti',  '—',  'Invoice templates',    'com_templates.php?kind=i'),
        array('ctx',  '—',  'Tax and GST',          'com_tax.php'),
        array('cpt',  '—',  'Payment terms',        'com_terms.php'),
        array('cds',  '—',  'Discounts',            'com_discounts.php'),
        array('company', '—', 'Company details',    'company.php'),
        array('cnum', '—',  'Document numbering',   'com_numbering.php'),
        array('crep', '—',  'Reports',              'com_reports.php'),
    )),
    array('head' => 'Products and prices', 'icon' => '<path d="M12 3 3 7.5 12 12l9-4.5z"/><path d="M3 7.5v9L12 21l9-4.5v-9"/><path d="M12 12v9"/>', 'href' => 'boxes.php', 'items' => array(
        array('blist',   '—', 'Box list',            'boxes.php'),
        array('builder', '—', 'Box builder',         'box_builder.php'),
        array('price',   '—', 'Price master',        'box_prices.php'),
        array('boxrates','—', 'Costing and rates',   'box_rates.php'),
        array('specstd', '—', 'Standard specifications', 'box_specs.php'),
        array('-'),
        array('mmcat',   '—', 'Material library',    'library.php'),
        array('mmrates', '—', 'Material rates',      'library_rates.php'),
        array('stock',   '—', 'Stock and purchases', 'stock.php'),
        array('ttier',   '—', 'Trade tiers',         'trade_tiers.php'),
    )),
    array('head' => 'Cutlist Pro', 'icon' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 10h18M10 10v11M15 3v7"/>', 'href' => 'cutlists.php', 'items' => array(
        array('cutlists',  '—',  'Panel lists',        'cutlists.php'),
        array('cut_new',   '—',  'New panel list',     'cutlist_edit.php'),
    )),
    array('head' => 'Settings', 'icon' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>', 'href' => 'password.php', 'items' => array(
        array('team',      '—',  'Team logins',        'team.php'),
        array('howto',     '—',  'Demo videos',        'demo_videos.php'),
        array('password',  '—',  'Change password',    'password.php'),
        array('activity',  '—',  'Activity',           'activity.php'),
    )),
);
// a login sees only the pages its role may open
foreach ($__menu as $__gi => $__g) {
    $__keep = array();
    foreach ($__g['items'] as $__it) {
        if ($__it[0] === '-') {
            if ($__keep && $__keep[count($__keep) - 1][0] !== '-') {
                $__keep[] = $__it;
            }
        } elseif (can_open($__it[3]) && ($__it[0] !== 'supdash' || $USER['role'] === 'super_admin')) {
            $__keep[] = $__it;
        }
    }
    if ($__keep && $__keep[count($__keep) - 1][0] === '-') {
        array_pop($__keep);
    }
    if (!$__keep) {
        unset($__menu[$__gi]);
        continue;
    }
    $__menu[$__gi]['items'] = $__keep;
    $__first = $__keep[0];
    if (!can_open($__g['href'])) {
        $__menu[$__gi]['href'] = $__first[3];
    }
}
$__roles = roles();
$__initials = '';
foreach (preg_split('/\s+/', trim($USER['name'])) as $__w) {
    $__initials .= mb_strtoupper(mb_substr($__w, 0, 1));
}
$__initials = mb_substr($__initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($__title) ?> · <?= e(APP_NAME) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 rx=%277%27 fill=%27%235CA92F%27/%3E%3Ctext x=%2716%27 y=%2722%27 font-family=%27Arial%27 font-size=%2715%27 font-weight=%27700%27 text-anchor=%27middle%27 fill=%27white%27%3E360%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="assets/css/app.css?v=2">
<link rel="stylesheet" href="assets/css/theme.css?v=6">
<link rel="stylesheet" href="assets/css/boxpic.css?v=1">
<?php if (!empty($page['css'])): foreach ((array) $page['css'] as $__c): ?>
<link rel="stylesheet" href="<?= e($__c) ?>">
<?php endforeach; endif; ?>
</head>
<body>
<div class="app">
  <aside class="side">
    <div class="brand"><a href="dashboard.php"><svg class="mark" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#4ea72e"/><path d="M16 6.5 7.5 10.8v10.4L16 25.5l8.5-4.3V10.8z" fill="none" stroke="#fff" stroke-width="1.7" stroke-linejoin="round"/><path d="M7.5 10.8 16 15l8.5-4.2M16 15v10.5M11.7 8.7l8.6 4.3" fill="none" stroke="#fff" stroke-width="1.7" stroke-linejoin="round"/></svg><b>B360 Admin</b></a></div>
<?php foreach ($__menu as $__gk => $__g):
    $__on = false;
    foreach ($__g['items'] as $__it) {
        if ($__it[0] === $__active) {
            $__on = true;
        }
    } ?>
    <button type="button" class="modhead<?= $__on ? '' : ' off' ?>" data-grp="g<?= (int) $__gk ?>" aria-expanded="<?= $__on ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $__g['icon'] ?></svg><?= e($__g['head']) ?><svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
    <ul class="sublist"<?= $__on ? '' : ' hidden' ?>>
<?php foreach ($__g['items'] as $__it): if ($__it[0] === '-'): ?>
      <li class="divider"></li>
<?php else: ?>
      <li><a class="<?= $__it[0] === $__active ? 'on' : '' ?>" href="<?= e($__it[3]) ?>"><span class="n"><?= e($__it[1]) ?></span><?= e($__it[2]) ?><?php if ($__it[0] === 'alerts' && ($__alN = alert_events_new()) > 0): ?> <b style="background:#c0392b;color:#fff;border-radius:999px;padding:1px 7px;font-size:11px;margin-left:4px"><?= $__alN ?></b><?php endif; ?></a></li>
<?php endif; endforeach; ?>
    </ul>
<?php endforeach; ?>
    <ul class="sublist acct">
      <li><a href="logout.php"><span class="n">⎋</span>Sign out</a></li>
    </ul>
  </aside>
  <script>
  /* side menu: groups open and close, stay as you left them, and the menu keeps its place when a page opens */
  (function () {
    var side = document.querySelector('.side'), open = {};
    try { open = JSON.parse(localStorage.getItem('b360menu') || '{}') || {}; } catch (e) {}
    function set(h, on) { h.setAttribute('aria-expanded', on ? 'true' : 'false'); if (h.nextElementSibling) h.nextElementSibling.hidden = !on; }
    side.querySelectorAll('.modhead[data-grp]').forEach(function (h) {
      if (open[h.dataset.grp] === 1 || (h.getAttribute('aria-expanded') === 'true' && open[h.dataset.grp] !== 0)) set(h, true);
      h.addEventListener('click', function () { var on = h.getAttribute('aria-expanded') !== 'true'; set(h, on); open[h.dataset.grp] = on ? 1 : 0; try { localStorage.setItem('b360menu', JSON.stringify(open)); } catch (e) {} });
    });
    // the group of the page you are on is always open
    var cur = side.querySelector('.sublist a.on'); if (cur) { var ul = cur.closest('.sublist'); if (ul.hidden && ul.previousElementSibling) set(ul.previousElementSibling, true); }
    try { var y = sessionStorage.getItem('b360menuY'); if (y !== null) side.scrollTop = +y; } catch (e) {}
    if (cur) { var r = cur.getBoundingClientRect(), b = side.getBoundingClientRect(); if (r.top < b.top + 60 || r.bottom > b.bottom - 10) cur.scrollIntoView({ block: 'center' }); }
    function keep() { try { sessionStorage.setItem('b360menuY', side.scrollTop); } catch (e) {} }
    side.addEventListener('click', function (e) { if (e.target.closest('a')) keep(); });
    window.addEventListener('beforeunload', keep);
  })();
  </script>
  <div class="main">
    <header class="top">
      <div style="display:flex;align-items:center;gap:10px;min-width:0">
        <button class="btn ghost jw-menu" type="button" aria-label="Open the menu" data-menu>☰</button>
        <div class="pagename"><div class="crumb"><?= e($__crumb) ?></div><h1><?= e($__title) ?></h1></div>
        <span class="who"><?= e($USER['name']) ?> · <?= e(isset($__roles[$USER['role']]) ? $__roles[$USER['role']][0] : $USER['role']) ?></span>
      </div>
      <div class="r">
                <a class="btn ghost" href="logout.php">Sign out</a>
      </div>
    </header>
    <div class="wrap">
<?= flash_html() ?>
