<?php
/**
 * Boxkart · top of every signed-in page: the main menu and the title bar.
 * Set before including:  $page = array('title' => 'Leads', 'crumb' => 'Job Work Management', 'active' => 'leads');
 */
if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
if (!isset($page)) {
    $page = array();
}
$__title  = isset($page['title']) ? $page['title'] : BRAND;
$__crumb  = isset($page['crumb']) ? $page['crumb'] : BRAND;
$__active = isset($page['active']) ? $page['active'] : '';
if ($__active === 'quote') {
    $__active = 'quotes'; // job work quotations sit under Sales & CRM › Quotations
}

// The main menu: the twelve groups of Boxkart v260 (Home, Sales & CRM, Production, Job work, Purchasing & stock,
// Delivery & site, Products & pricing, Cost management, Finance, People, Messages, Settings). A row ('=', name) is the
// name of a menu entry; the pages under it follow. People appears when its pages are added.
$__menu = array(
    array('head' => 'Home', 'icon' => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>', 'href' => 'dashboard.php', 'items' => array(
        array('=', 'My work'),
        array('alerts', '—', 'Alerts', 'alerts.php'),
        array('approvals', '—', 'Approvals', 'approvals.php'),
        array('mywork', '—', 'My site work', 'design_work.php'),
        array('myleave', '—', 'My leave', 'my_leave.php'),
        array('=', 'Calendar'),
        array('cal', '—', 'Calendar', 'calendar.php'),
        array('calnotes', '—', 'Notes board', 'calendar.php?view=board'),
        array('caltasks', '—', 'Task board', 'calendar.php?view=tasks'),
        array('=', 'Dashboards'),
        array('supdash', '—', 'Super admin dashboard', 'dashboard_super.php'),
        array('dash', '—', 'Dashboard', 'dashboard.php'),
        array('s_dash', '—', 'Sales dashboard', 'sales_dashboard.php'),
        array('drep', '—', 'Daily report', 'daily_report.php'),
    )),
    array('head' => 'Sales & CRM', 'icon' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>', 'href' => 'leads.php', 'items' => array(
        array('=', 'Leads'),
        array('leads', '—', 'Leads', 'leads.php'),
        array('leaddesk', '—', 'Lead desk', 'lead_desk.php'),
        array('enq', '—', 'Enquiries', 'enquiries.php'),
        array('=', 'Customers'),
        array('crm', '—', 'Customers', 'customers.php'),
        array('crmrank', '—', 'Top customers', 'customers_top.php'),
        array('crmfu', '—', 'Follow-ups', 'crm_followups.php'),
        array('cdup', '—', 'Client daily updates', 'client_updates.php'),
        array('clients', '—', 'Job work clients', 'clients.php'),
        array('accounts', '—', 'Client accounts', 'client_accounts.php'),
        array('apps', '—', 'Login requests', 'login_requests.php'),
        array('cview', '—', 'What clients see', 'client_see.php'),
        array('=', 'Quotations'),
        array('qall', '—', 'All quotations', 'register.php?kind=q'),
        array('quotes', '—', 'Quotations', 'quotations.php'),
        array('qflow', '—', 'Quotation workflow', 'order_flow.php'),
        array('assisted', '—', 'Assisted submission', 'assist.php'),
        array('cqm', '—', 'Manual quotations', 'com_quotations.php'),
        array('cqn', '—', 'New manual quotation', 'com_edit.php?kind=q'),
        array('jwq', '—', 'Job work quotations', 'register.php?kind=q&type=jw'),
        array('jwqn', '—', 'New job work quotation', 'quotation_new.php'),
        array('=', 'Orders'),
        array('orders', '—', 'Orders', 'orders.php'),
        array('assist', '—', 'New order', 'order_form.php'),
        array('assistb', '—', 'New order with Box Units', 'order_quote.php'),
        array('mmord', '—', 'Material orders', 'order_mart.php'),
        array('=', 'Targets'),
        array('s_plan', '—', 'Plan', 'sales_plan.php'),
        array('s_targets', '—', 'Targets', 'sales_targets.php'),
        array('s_team', '—', 'Team performance', 'sales_team.php'),
        array('s_cat', '—', 'Category breakdown', 'sales_category.php'),
        array('s_funnel', '—', 'Funnel', 'sales_funnel.php'),
        array('s_live', '—', 'Live from Boxkart', 'sales_live.php'),
        array('s_master', '—', 'Sales master', 'sales_master.php'),
        array('s_bands', '—', 'Category bands', 'sales_bands.php'),
        array('s_reports', '—', 'Sales reports', 'sales_reports.php'),
        array('s_records', '—', 'Sales records', 'sales_records.php'),
    )),
    array('head' => 'Production', 'icon' => '<path d="M3 21V9l6 4V9l6 4V5h6v16z"/>', 'href' => 'prod_plan.php', 'items' => array(
        array('=', 'Design check'),
        array('dcheck', '—', 'Design check', 'design_check.php'),
        array('=', 'Planning'),
        array('opplan', '—', 'Production planning', 'prod_plan.php'),
        array('fplan', '—', 'Sheets and panels', 'factory.php'),
        array('machines', '—', 'Machines', 'machines.php'),
        array('cutlists', '—', 'Cutlist Pro panel lists', 'cutlists.php'),
        array('cut_new', '—', 'New panel list', 'cutlist_edit.php'),
        array('=', 'Job cards'),
        array('order', '—', 'Job cards', 'order_plan.php'),
        array('=', 'Production update'),
        array('prod', '—', 'Production update', 'prod_update.php'),
        array('signoff', '—', 'Supervisor sign-off', 'prod_signoff.php'),
        array('probs', '—', 'Problems', 'prod_problems.php'),
        array('=', 'Packing'),
        array('oppack', '—', 'Packing', 'packing.php'),
        array('=', 'Labels & traceability'),
        array('trace', '—', 'Labels and scan', 'labels.php'),
    )),
    array('head' => 'Job work', 'icon' => '<path d="M3 7h18v13H3z"/><path d="M8 7V4h8v3"/><path d="M3 12h18"/>', 'href' => 'material.php', 'items' => array(
        array('material', '—', 'Material In / Out', 'material.php'),
        array('payment', '—', 'Job work payments', 'payments.php'),
        array('report', '—', 'Job work reports', 'reports.php'),
        array('master', '—', 'Job work master', 'master.php'),
    )),
    array('head' => 'Purchasing & stock', 'icon' => '<path d="M3 4h3l2 11h11l2-8H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="18" cy="19" r="1.5"/>', 'href' => 'library.php', 'items' => array(
        array('=', 'Materials & stock'),
        array('matmaster', '—', 'Material master', 'mat_master.php'),
        array('mmcat', '—', 'Material library', 'library.php'),
        array('mmrates', '—', 'Material rates', 'library_rates.php'),
        array('stock', '—', 'Stock and purchases', 'stock.php'),
        array('cmat', '—', 'Client material', 'client_material.php'),
        array('=', 'Store'),
        array('mmissue', '—', 'Material issue', 'stock_issue.php'),
        array('mmcount', '—', 'Stock count', 'stock_count.php'),
        array('mmrep', '—', 'Stock reports', 'stock_report.php'),
        array('=', 'Purchasing'),
        array('purneed', '—', 'Material needs', 'purchasing.php?tab=needs'),
        array('purpo', '—', 'Purchase orders', 'purchasing.php?tab=po'),
        array('purret', '—', 'Purchase returns', 'purchasing.php?tab=ret'),
        array('purcmp', '—', 'Price comparison', 'purchasing.php?tab=cmp'),
        array('pursup', '—', 'Suppliers', 'purchasing.php?tab=sup'),
    )),
    array('head' => 'Delivery & site', 'icon' => '<path d="M2 7h11v9H2z"/><path d="M13 10h5l3 3v3h-8z"/><circle cx="6" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>', 'href' => 'dispatch.php', 'items' => array(
        array('=', 'Dispatch'),
        array('dispatch', '—', 'Dispatch', 'dispatch.php'),
        array('=', 'Site work'),
        array('fit', '—', 'Site work', 'site_work.php'),
        array('=', 'Measurement visits'),
        array('slots', '—', 'M2D slots', 'm2d_slots.php'),
        array('=', 'Installations (Fixio)'),
        array('fxdash', '—', 'Fixio dashboard', 'fixio.php'),
        array('fxbook', '—', 'Work orders', 'fx_orders.php'),
        array('fxsched', '—', 'Schedule', 'fx_schedule.php'),
        array('=', 'Service & warranty'),
        array('fxreq', '—', 'Service requests', 'fx_requests.php'),
        array('fxwar', '—', 'Warranty and AMC', 'fx_warranty.php'),
        array('=', 'Installation teams'),
        array('fxtech', '—', 'Teams and technicians', 'fx_teams.php'),
        array('fxsub', '—', 'Sub-contractors', 'fx_subs.php'),
        array('=', 'Partners'),
        array('fldesk', '—', 'Registration desk', 'partner_desk.php'),
        array('fxpart', '—', 'Partner desk', 'fx_partners.php'),
        array('flwork', '—', 'Partner assignments', 'partner_jobs.php'),
        array('flnet', '—', 'Partners', 'partners.php'),
    )),
    array('head' => 'Products & pricing', 'icon' => '<path d="M12 3 3 7.5 12 12l9-4.5z"/><path d="M3 7.5v9L12 21l9-4.5v-9"/><path d="M12 12v9"/>', 'href' => 'boxes.php', 'items' => array(
        array('=', 'Box builder'),
        array('builder', '—', 'Box builder', 'box_builder.php'),
        array('=', 'Product library'),
        array('blist', '—', 'Box list', 'boxes.php'),
        array('=', 'Specifications'),
        array('matbrands', '—', 'Materials & brands', 'mat_brands.php'),
        array('specstd', '—', 'Standard specifications', 'box_specs.php'),
        array('=', 'Price master'),
        array('price', '—', 'Price master', 'box_prices.php'),
        array('ttier', '—', 'Trade tiers', 'trade_tiers.php'),
        array('cds', '—', 'Discounts', 'com_discounts.php'),
        array('cpt', '—', 'Payment terms', 'com_terms.php'),
    )),
    array('head' => 'Cost management', 'icon' => '<path d="M6 4h12M6 9h12M9 4c6 0 6 9 0 9H6l8 7"/>', 'href' => 'box_rates.php', 'items' => array(
        array('costmgmt', '—', 'Cost dashboard', 'cost_mgmt.php'),
        array('costmast', '—', 'Cost masters', 'cost_mgmt.php?tab=cmmaster'),
        array('costhist', '—', 'Cost sheets by order', 'cost_mgmt.php?tab=cmhist'),
        array('costprof', '—', 'Profitability', 'cost_mgmt.php?tab=cmprofit'),
        array('costrep', '—', 'Cost reports', 'cost_mgmt.php?tab=cmrep'),
        array('boxrates', '—', 'Costing and rates', 'box_rates.php'),
    )),
    array('head' => 'Finance', 'icon' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/><path d="M9 13h7M9 17h5"/>', 'href' => 'order_payments.php', 'items' => array(
        array('=', 'Payments & receipts'),
        array('pay', '—', 'Order payments', 'order_payments.php'),
        array('=', 'Invoices'),
        array('invall', '—', 'All invoices', 'register.php?kind=i'),
        array('cim', '—', 'Manual invoices', 'com_invoices.php'),
        array('cin', '—', 'New manual invoice', 'com_edit.php?kind=i'),
        array('=', 'Payables'),
        array('purbill', '—', 'Supplier bills', 'purchasing.php?tab=bills'),
        array('=', 'Cash flow & budget'),
        array('cashflow', '—', 'Cash flow', 'cashflow.php'),
        array('budget', '—', 'Budget', 'budget.php'),
        array('=', 'Profit & loss'),
        array('fxpnl', '—', 'Fixio project P&L', 'fx_pnl.php'),
        array('=', 'Reports'),
        array('crep', '—', 'Reports', 'com_reports.php'),
    )),
    array('head' => 'People', 'icon' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M15.5 14.2c3 .2 5.5 2.6 5.5 5.8"/>', 'href' => 'attendance.php', 'items' => array(
        array('=', 'Employees'),
        array('hremp', '—', 'Employees', 'people.php?tab=emp'),
        array('hrperf', '—', 'Responsibilities and performance', 'people.php?tab=perf'),
        array('=', 'Leave & payroll'),
        array('hrleave', '—', 'Leave', 'people.php?tab=leave'),
        array('hrpay', '—', 'Payroll', 'people.php?tab=pay'),
        array('hrset', '—', 'Leave and payroll settings', 'people_settings.php'),
        array('=', 'Attendance'),
        array('attday', '—', 'Attendance', 'attendance.php'),
        array('attend', '—', 'Month', 'attendance.php?tab=month'),
        array('movemap', '—', 'Movement map', 'attendance.php?tab=move'),
        array('sitelab', '—', 'Site labour', 'labour.php'),
    )),
    array('head' => 'Messages', 'icon' => '<path d="M4 5h16v11H8l-4 4z"/>', 'href' => 'messages.php', 'items' => array(
        array('msgs', '—', 'Messages', 'messages.php'),
    )),
    array('head' => 'Settings', 'icon' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>', 'href' => 'company.php', 'items' => array(
        array('=', 'Company'),
        array('company', '—', 'Company details', 'company.php'),
        array('hol', '—', 'Holidays', 'holidays.php'),
        array('=', 'Team & roles'),
        array('team', '—', 'Team logins', 'team.php'),
        array('password', '—', 'Change password', 'password.php'),
        array('=', 'Documents'),
        array('cnum', '—', 'Document numbering', 'com_numbering.php'),
        array('ctq', '—', 'Quotation templates', 'com_templates.php?kind=q'),
        array('cti', '—', 'Invoice templates', 'com_templates.php?kind=i'),
        array('ctx', '—', 'Tax and GST', 'com_tax.php'),
        array('=', 'Rules'),
        array('crmset', '—', 'CRM settings', 'crm_settings.php'),
        array('fxset', '—', 'Fixio settings', 'fx_settings.php'),
        array('=', 'Public site'),
        array('pubrates', '—', 'Public site', 'public_site.php'),
        array('howto', '—', 'Demo videos', 'demo_videos.php'),
        array('=', 'Activity log'),
        array('activity', '—', 'Activity', 'activity.php'),
        array('=', 'Data & backup'),
        array('accexp', '—', 'Accountant export', 'acc_export.php'),
        array('brandmove', '—', 'Rename records to Boxkart', 'brand_move.php'),
    )),
);
// Some pages have a rule of their own that is stricter than their area: the menu follows it, so that no line opens a page
// that sends the login back.
$__page_ok = function ($key) use ($USER) {
    $r = $USER['role'];
    if (in_array($key, array('msgs', 'slots', 'mmord', 'assistb', 'assisted', 'assist'), true)) {
        return in_array($r, array('super_admin', 'admin'), true);
    }
    if ($key === 'pay') {
        return order_can('pay');
    }
    if ($key === 'builder') {
        return $r === 'super_admin';
    }
    if ($key === 'fplan') {
        return in_array($r, array('super_admin', 'admin', 'prod', 'pdesign', 'dispatch', 'fitter'), true);
    }
    return true;
};
// a login sees only the pages its role may open
foreach ($__menu as $__gi => $__g) {
    $__keep = array();
    foreach ($__g['items'] as $__it) {
        if ($__it[0] === '=') {
            if ($__keep && $__keep[count($__keep) - 1][0] === '=') {
                array_pop($__keep);
            }
            $__keep[] = $__it;
        } elseif (can_open($__it[3]) && (!in_array($__it[0], array('supdash', 'costmgmt', 'costmast', 'costhist', 'costprof', 'costrep', 'matbrands'), true) || $USER['role'] === 'super_admin') && (!in_array($__it[0], array('drep', 'movemap'), true) || is_office()) && (!in_array($__it[0], array('hremp', 'hrperf', 'hrleave', 'hrset'), true) || hr_is_mgr()) && ($__it[0] !== 'hrpay' || hr_can_pay()) && $__page_ok($__it[0])) {
            $__keep[] = $__it;
        }
    }
    if ($__keep && $__keep[count($__keep) - 1][0] === '=') {
        array_pop($__keep);
    }
    $__pages = array();
    foreach ($__keep as $__it) {
        if ($__it[0] !== '=') {
            $__pages[] = $__it;
        }
    }
    if (!$__pages) {
        unset($__menu[$__gi]);
        continue;
    }
    $__menu[$__gi]['items'] = $__keep;
    if (!can_open($__g['href'])) {
        $__menu[$__gi]['href'] = $__pages[0][3];
    }
    $__lab = '';
    foreach ($__keep as $__it) {
        if ($__it[0] === '=') {
            $__lab = $__it[1];
        } elseif ($__it[0] === $__active) {
            $__crumb = $__g['head'] . ($__lab !== '' && $__lab !== $__g['head'] ? ' · ' . $__lab : '');
        }
    }
}
// Each menu entry (the '=' rows) is one line of the menu; its pages open from a row of tabs at the top of the page, as in
// the HTML (v260). A group without entries is one entry of its own. An entry that holds a full-screen page (the Boxkart
// engine screens have their own bar, not this header) stays opened out in the menu, so that every page can be reached.
$__fullscreen = array('box_builder.php', 'cost_mgmt.php', 'cutlist_edit.php', 'factory.php', 'fixio.php', 'fx_orders.php', 'fx_partners.php', 'fx_pnl.php', 'fx_requests.php', 'fx_schedule.php', 'fx_subs.php', 'fx_teams.php', 'fx_warranty.php',
    'mat_brands.php', 'partner_desk.php', 'partner_jobs.php', 'partners.php', 'lead_desk.php', 'design_work_app.php');
$__tabs = array();   // the pages of the entry this page belongs to
foreach ($__menu as $__gi => $__g) {
    $__ents = array();
    $__cur = -1;
    foreach ($__g['items'] as $__it) {
        if ($__it[0] === '=') {
            $__ents[] = array('label' => $__it[1], 'pages' => array(), 'wide' => false, 'on' => false);
            $__cur = count($__ents) - 1;
            continue;
        }
        if ($__cur < 0) {
            $__ents[] = array('label' => $__g['head'], 'pages' => array(), 'wide' => false, 'on' => false);
            $__cur = 0;
        }
        $__ents[$__cur]['pages'][] = $__it;
        if (in_array(strtok($__it[3], '?'), $__fullscreen, true)) {
            $__ents[$__cur]['wide'] = true;
        }
        if ($__it[0] === $__active) {
            $__ents[$__cur]['on'] = true;
        }
    }
    foreach ($__ents as $__e) {
        if ($__e['on'] && count($__e['pages']) > 1 && !$__e['wide']) {
            $__tabs = $__e['pages'];
        }
    }
    $__menu[$__gi]['ents'] = $__ents;
}
/** The count shown beside a page's name in the menu and in the row of tabs. */
$__badge = function ($key) {
    static $memo = array();
    if (!isset($memo[$key])) {
        $n = $key === 'matmaster' ? mat_asks_count() : ($key === 'alerts' ? alert_events_new() : 0);
        $memo[$key] = $n > 0 ? ' <b style="background:' . ($key === 'matmaster' ? '#c98a00' : '#c0392b') . ';color:#fff;border-radius:999px;padding:1px 7px;font-size:11px;margin-left:4px">' . (int) $n . '</b>' : '';
    }
    return $memo[$key];
};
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
<title><?= e($__title) ?> · <?= e(BRAND) ?></title>
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="stylesheet" href="assets/css/app.css?v=2">
<link rel="stylesheet" href="assets/css/theme.css?v=10">
<link rel="stylesheet" href="assets/css/boxpic.css?v=1">
<?php if (!empty($page['css'])): foreach ((array) $page['css'] as $__c): ?>
<link rel="stylesheet" href="<?= e($__c) ?>">
<?php endforeach; endif; ?>
</head>
<body>
<div class="app">
  <aside class="side">
    <div class="brand"><a href="dashboard.php"><img class="logo-img" src="assets/logo.svg" alt="Boxkart" style="height:30px;width:auto;display:block"><b style="font-size:12px;letter-spacing:.06em;text-transform:uppercase;opacity:.7;margin-left:8px">Admin</b></a></div>
<?php
// "Find a page": every page this login may open, by its own name, with its menu entry and group
$__find = array();
foreach ($__menu as $__g) {
    foreach ($__g['ents'] as $__e) {
        foreach ($__e['pages'] as $__it) {
            $__find[] = array($__it[2], $__g['head'] . ($__e['label'] !== $__g['head'] && $__e['label'] !== $__it[2] ? ' · ' . $__e['label'] : ''), $__it[3]);
        }
    }
} ?>
    <div class="pfind" role="search"><label class="sr-only" for="pfindQ">Find a page</label><input id="pfindQ" type="search" placeholder="Find a page" autocomplete="off" aria-controls="pfindL" aria-expanded="false"><ul id="pfindL" hidden></ul></div>
    <style>.pfind{position:relative;margin:10px 10px 10px}.pfind input{width:100%;box-sizing:border-box;font:inherit;font-size:14px;padding:8px 10px;border:1px solid var(--line);border-radius:9px;background:#fff}.pfind ul{list-style:none;margin:4px 0 0;padding:4px;position:absolute;left:0;right:0;z-index:30;background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 10px 28px rgba(20,30,15,.16);max-height:340px;overflow:auto}.pfind li a{display:block;padding:7px 9px;border-radius:7px;color:#1e241c;text-decoration:none;font-size:14px}.pfind li a small{display:block;font-size:11.5px;color:#7a8476}.pfind li a.cur,.pfind li a:hover{background:#eef6e7}.pfind li.none{padding:8px 9px;font-size:13px;color:#7a8476}.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}</style>
    <script>
    (function () {
      var P = <?= json_encode($__find) ?>, q = document.getElementById('pfindQ'), L = document.getElementById('pfindL'), cur = 0, hits = [];
      function esc(t) { var d = document.createElement('span'); d.textContent = t; return d.innerHTML; }
      function draw() {
        var v = q.value.trim().toLowerCase(); if (!v) { L.hidden = true; q.setAttribute('aria-expanded', 'false'); return; }
        var w = v.split(/\s+/);
        hits = P.filter(function (p) { var t = (p[0] + ' ' + p[1]).toLowerCase(); return w.every(function (x) { return t.indexOf(x) >= 0; }); });
        hits.sort(function (a, b) { return (a[0].toLowerCase().indexOf(w[0]) === 0 ? 0 : 1) - (b[0].toLowerCase().indexOf(w[0]) === 0 ? 0 : 1); });
        hits = hits.slice(0, 12); if (cur >= hits.length) cur = 0;
        L.innerHTML = hits.length ? hits.map(function (p, i) { return '<li><a href="' + esc(p[2]) + '"' + (i === cur ? ' class="cur"' : '') + '>' + esc(p[0]) + '<small>' + esc(p[1]) + '</small></a></li>'; }).join('') : '<li class="none">No page with that name.</li>';
        L.hidden = false; q.setAttribute('aria-expanded', 'true');
      }
      q.addEventListener('input', function () { cur = 0; draw(); });
      q.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); cur = Math.min(cur + 1, hits.length - 1); draw(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); cur = Math.max(cur - 1, 0); draw(); }
        else if (e.key === 'Enter') { if (!L.hidden && hits[cur]) { e.preventDefault(); window.location.href = hits[cur][2]; } }
        else if (e.key === 'Escape') { q.value = ''; draw(); }
      });
      document.addEventListener('click', function (e) { if (!e.target.closest('.pfind')) { L.hidden = true; q.setAttribute('aria-expanded', 'false'); } });
      q.addEventListener('focus', draw);
    })();
    </script>
<?php foreach ($__menu as $__gk => $__g):
    $__on = false;
    foreach ($__g['items'] as $__it) {
        if ($__it[0] === $__active) {
            $__on = true;
        }
    } ?>
    <button type="button" class="modhead<?= $__on ? '' : ' off' ?>" data-grp="g<?= (int) $__gk ?>" aria-expanded="<?= $__on ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $__g['icon'] ?></svg><?= e($__g['head']) ?><svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
    <ul class="sublist"<?= $__on ? '' : ' hidden' ?>>
<?php foreach ($__g['ents'] as $__e):
    if ($__e['wide'] && count($__e['pages']) > 1):
        if ($__e['label'] !== $__g['head']): ?>
      <li class="sublab"><?= e($__e['label']) ?></li>
<?php   endif;
        foreach ($__e['pages'] as $__it): ?>
      <li><a class="<?= $__it[0] === $__active ? 'on' : '' ?>" href="<?= e($__it[3]) ?>"><span class="n"><?= e($__it[1]) ?></span><?= e($__it[2]) ?><?= $__badge($__it[0]) ?></a></li>
<?php   endforeach;
    else:
        $__b = '';
        foreach ($__e['pages'] as $__it) {
            $__b = $__b === '' ? $__badge($__it[0]) : $__b;
        } ?>
      <li><a class="<?= $__e['on'] ? 'on' : '' ?>" href="<?= e($__e['pages'][0][3]) ?>"<?= count($__e['pages']) > 1 ? ' title="' . e(implode(' · ', array_map(function ($x) { return $x[2]; }, $__e['pages']))) . '"' : '' ?>><span class="n">—</span><?= e($__e['label']) ?><?= $__b ?></a></li>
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
<?php
$__bell = array('today' => array(), 'late' => array());
$__bn = 0;
try {
    $__bell = cal_ready() ? cal_due_now() : $__bell;
    $__bnA = alert_events_new();
    if (is_office()) {
        cu_auto_run();
    }
    $__bn = $__bnA + count($__bell['today']) + count($__bell['late']);
} catch (Exception $__e) {
    $__bnA = 0;
}
?>
<?php $__att = att_ready() ? att_mine() : null; if (att_ready()): ?>
        <span class="attbar" id="attBar" data-csrf="<?= e(csrf_token()) ?>">
<?php if (!$__att): ?><button class="btn" type="button" data-att="in" title="Starts your day. Your phone's place is saved with it if you allow it.">Check in</button>
<?php elseif (!$__att['out_at']): ?><span class="att-in">In <?= e(substr($__att['in_at'], 11, 5)) ?></span><button class="btn ghost" type="button" data-att="out" title="Ends your day. Your phone's place is saved with it if you allow it.">Check out</button>
<?php else: ?><span class="att-in"><?= e(substr($__att['in_at'], 11, 5)) ?> to <?= e(substr($__att['out_at'], 11, 5)) ?></span><?php endif; ?>
        </span>
<?php endif; ?>
        <details class="bell"><summary class="btn ghost" aria-label="Notifications<?= $__bn ? ': ' . (int) $__bn : '' ?>"><svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg><?php if ($__bn): ?><b><?= (int) $__bn ?></b><?php endif; ?></summary>
          <div class="bell-pop">
<?php if ($__bnA): ?><a class="bell-i" href="alerts.php"><b><?= (int) $__bnA ?> new alert<?= $__bnA === 1 ? '' : 's' ?></b><span>What just happened</span></a><?php endif; ?>
<?php foreach (array('today' => 'Today', 'late' => 'Overdue') as $__bk => $__bt): foreach (array_slice($__bell[$__bk], 0, 6) as $__be): ?>
            <a class="bell-i<?= $__bk === 'late' ? ' late' : '' ?>" href="<?= e($__be['href'] !== '' ? $__be['href'] : 'calendar.php?view=list') ?>"><b><?= e($__be['title']) ?></b><span><?= e($__bt . ($__bk === 'late' ? ' · ' . d($__be['date']) : ($__be['time'] !== '' ? ' · ' . $__be['time'] : '')) . ' · ' . mb_substr($__be['sub'], 0, 60)) ?></span></a>
<?php endforeach; if (count($__bell[$__bk]) > 6): ?><a class="bell-i" href="calendar.php?view=list"><span>+<?= count($__bell[$__bk]) - 6 ?> more <?= $__bk === 'late' ? 'overdue' : 'today' ?></span></a><?php endif; endforeach; ?>
<?php if (!$__bn): ?><div class="bell-i"><span>Nothing new, and nothing due today.</span></div><?php endif; ?>
            <a class="bell-all" href="calendar.php">Open the calendar</a>
          </div>
        </details>
                <a class="btn ghost" href="logout.php">Sign out</a>
      </div>
    </header>
    <script>
    /* attendance: check in and out from the top bar; the place is asked from the phone and is optional */
    (function () {
      var bar = document.getElementById('attBar'); if (!bar) return;
      bar.addEventListener('click', function (e) {
        var b = e.target.closest('[data-att]'); if (!b || b.disabled) return; b.disabled = true; var was = b.textContent; b.textContent = 'Saving…';
        function send(pos) {
          var f = new URLSearchParams(); f.append('_csrf', bar.dataset.csrf); f.append('do', b.dataset.att);
          if (pos && pos.coords) { f.append('lat', pos.coords.latitude); f.append('lng', pos.coords.longitude); f.append('acc', Math.round(pos.coords.accuracy || 0)); }
          fetch('attendance_action.php', { method: 'POST', credentials: 'same-origin', body: f }).then(function (r) { return r.json(); }).then(function (j) {
            if (!j.ok) { b.disabled = false; b.textContent = was; } try { sessionStorage.setItem('attMsg', j.msg || ''); } catch (x) {} if (j.ok) location.reload(); else alert(j.msg);
          }).catch(function () { b.disabled = false; b.textContent = was; alert('Not saved. Check your connection.'); });
        }
        if (navigator.geolocation) navigator.geolocation.getCurrentPosition(send, function () { send(null); }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }); else send(null);
      });
      try { var m = sessionStorage.getItem('attMsg'); if (m) { sessionStorage.removeItem('attMsg'); var d = document.createElement('div'); d.className = 'flash ok'; d.textContent = m; d.style.cssText = 'position:fixed;right:18px;top:64px;z-index:60;box-shadow:0 8px 24px rgba(20,30,15,.18)'; document.body.appendChild(d); setTimeout(function () { d.remove(); }, 5000); } } catch (x) {}
    })();
    </script>
    <div class="wrap">
<?php if ($__tabs): $GLOBALS['__tabrow'] = true; ?>
      <nav class="tabs noprint" aria-label="Pages of this menu entry" style="margin:0 0 16px"><?php foreach ($__tabs as $__it): ?><a class="<?= $__it[0] === $__active ? 'on' : '' ?>" href="<?= e($__it[3]) ?>"<?= $__it[0] === $__active ? ' aria-current="page"' : '' ?>><?= e($__it[2]) ?><?= $__badge($__it[0]) ?></a><?php endforeach; ?></nav>
<?php endif; ?>
<?= flash_html() ?>
