<?php
/** Boxkart · the public website and the client portal: client sign-in, page frame, prices a client sees */
if (!defined('APP_NAME')) {
    exit;
}

/** The signed-in client: the account joined to its client record, or null. */
/**
 * Assisted mode: a signed-in office user working on a client's account for them. Returns the session's record
 * (client_id, account_id, by, name, at, firm) or null. It ends by itself when the office user signs out.
 */
function assist_on()
{
    static $a = false;
    if ($a === false) {
        $a = null;
        $x = isset($_SESSION['assist']) && is_array($_SESSION['assist']) ? $_SESSION['assist'] : null;
        if ($x && !empty($_SESSION['uid']) && (int) $_SESSION['uid'] === (int) $x['by'] && !empty($_SESSION['cid']) && (int) $_SESSION['cid'] === (int) $x['account_id'] && empty($_SESSION['cmid'])
            && val("SELECT COUNT(*) FROM users WHERE id = ? AND is_active = 1 AND role IN ('super_admin', 'admin')", array((int) $x['by']))) {
            $a = $x;
        } elseif ($x) {
            // the office user is gone: the client's pages close with them
            unset($_SESSION['assist'], $_SESSION['cid'], $_SESSION['cseen'], $_SESSION['cart']);
        }
    }
    return $a;
}

/** One line of the assisted-work log. The same step on the same reference is written once in two minutes. */
function assist_note($what, $ref = '')
{
    $a = assist_on();
    if (!$a) {
        return;
    }
    $what = mb_substr($what, 0, 120);
    $ref = mb_substr((string) $ref, 0, 40);
    if (val('SELECT COUNT(*) FROM assist_log WHERE user_id = ? AND client_id = ? AND what = ? AND ref = ? AND at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)', array($a['by'], $a['client_id'], $what, $ref))) {
        return;
    }
    insert('assist_log', array('user_id' => $a['by'], 'user_name' => $a['name'], 'client_id' => $a['client_id'], 'what' => $what, 'ref' => $ref));
}

/** In assisted mode Boxkart prepares the work; accepting, approving and paying stay with the client. */
function assist_blocked_msg()
{
    return 'In assisted mode Boxkart prepares the work. The client accepts, approves and pays in their own login.';
}

function portal_client()
{
    static $c = false;
    if ($c === false) {
        $c = empty($_SESSION['cid']) ? null : row("SELECT a.id AS aid, a.login_id, a.must_change, a.status, c.*, COALESCE(t.pct, 0) AS tier_pct, t.name AS tier_name
                                                    FROM client_accounts a JOIN jw_clients c ON c.id = a.client_id LEFT JOIN trade_tiers t ON t.id = c.tier_id WHERE a.id = ?", array($_SESSION['cid']));
        if ($c && $c['status'] !== 'Active') {
            $c = null;
        }
        if ($c) {
            // a person of the firm with a login of their own: their role decides what they may do
            $c['role'] = 'owner';
            $c['person'] = $c['name'];
            $c['mid'] = 0;
            $__as = assist_on();
            if ($__as) {
                $c['must_change'] = 0;
                $c['person'] = 'Boxkart (' . $__as['name'] . ') for ' . $c['name'];
            }
            if (!empty($_SESSION['cmid'])) {
                $m = row("SELECT * FROM client_members WHERE id = ? AND client_id = ? AND status = 'Active'", array((int) $_SESSION['cmid'], $c['id']));
                if (!$m) {
                    $c = null;
                } else {
                    $c['role'] = $m['role'] === 'super' ? 'owner' : $m['role'];
                    $c['person'] = $m['name'];
                    $c['mid'] = (int) $m['id'];
                    $c['must_change'] = $m['must_change'];
                    $c['login_id'] = $m['login_id'];
                }
            }
        }
    }
    return $c;
}

/** Every portal page calls this. A new login must set its own password first. */
function require_client()
{
    $c = portal_client();
    $idle = isset($_SESSION['cseen']) ? time() - $_SESSION['cseen'] : 0;
    if (!$c || $idle > SESSION_IDLE_MINUTES * 60) {
        unset($_SESSION['cid'], $_SESSION['cmid'], $_SESSION['cseen'], $_SESSION['cart']);
        header('Location: portal_login.php' . ($idle > SESSION_IDLE_MINUTES * 60 ? '?expired=1' : ''));
        exit;
    }
    $_SESSION['cseen'] = time();
    if ($c['must_change'] && basename($_SERVER['SCRIPT_NAME']) !== 'portal_password.php') {
        header('Location: portal_password.php');
        exit;
    }
    // a site engineer does not see prices: the PHP pages that show money send that login to Track Orders
    if ($c['role'] === 'site' && in_array(basename($_SERVER['SCRIPT_NAME']), array('portal_order.php', 'portal_orders.php', 'portal_invoice.php', 'portal_cart.php', 'portal_box.php', 'portal.php'), true)) {
        header('Location: portal_units.php?pg=track');
        exit;
    }
    return $c;
}

/** Returns array(true, account) or array(false, message). The same lock rules as the team login. */
function portal_attempt_login($login_id, $password)
{
    $bad = 'The Client ID or password is not correct.';
    // B360 is now Boxkart: a login typed with its old B360- ID is read as the BK- ID, and the other way round
    $__id = mb_strtoupper(trim($login_id));
    $__alt = strpos($__id, 'B360-') === 0 ? 'BK-' . substr($__id, 5) : (strpos($__id, 'BK-') === 0 ? 'B360-' . substr($__id, 3) : $__id);
    $a = row('SELECT * FROM client_accounts WHERE login_id IN (?, ?) ORDER BY login_id = ? DESC LIMIT 1', array($__id, $__alt, $__id));
    $mem = $a ? null : row('SELECT m.*, a.status AS firm_status FROM client_members m JOIN client_accounts a ON a.id = m.account_id WHERE m.login_id IN (?, ?) ORDER BY m.login_id = ? DESC LIMIT 1', array($__id, $__alt, $__id));
    if ($mem) {
        // a team login of a client firm: the same rules as the firm's own login
        if ($mem['status'] !== 'Active' || $mem['firm_status'] !== 'Active') {
            return array(false, 'This login is turned off. Ask your firm\'s super admin.');
        }
        if ($mem['locked_until'] && strtotime($mem['locked_until']) > time()) {
            return array(false, 'Too many wrong passwords. Try again in ' . (int) ceil((strtotime($mem['locked_until']) - time()) / 60) . ' minutes.');
        }
        if (!password_verify($password, $mem['password_hash'])) {
            $f = (int) $mem['failed_logins'] + 1;
            if ($f >= LOGIN_MAX_FAILS) {
                q('UPDATE client_members SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE) WHERE id = ?', array($mem['id']));
                return array(false, 'Too many wrong passwords. This login is locked for ' . LOGIN_LOCK_MINUTES . ' minutes.');
            }
            q('UPDATE client_members SET failed_logins = ? WHERE id = ?', array($f, $mem['id']));
            return array(false, $bad);
        }
        q('UPDATE client_members SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', array($mem['id']));
        session_regenerate_id(true);
        $_SESSION['cid'] = (int) $mem['account_id'];
        $_SESSION['cmid'] = (int) $mem['id'];
        $_SESSION['cseen'] = time();
        return array(true, $mem);
    }
    if (!$a) {
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return array(false, $bad);
    }
    if ($a['status'] !== 'Active') {
        return array(false, 'This login is disabled. Please call Boxkart.');
    }
    if ($a['locked_until'] && strtotime($a['locked_until']) > time()) {
        return array(false, 'Too many wrong passwords. Try again in ' . (int) ceil((strtotime($a['locked_until']) - time()) / 60) . ' minutes.');
    }
    if (!password_verify($password, $a['password_hash'])) {
        $f = (int) $a['failed_logins'] + 1;
        if ($f >= LOGIN_MAX_FAILS) {
            q('UPDATE client_accounts SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE) WHERE id = ?', array($a['id']));
            return array(false, 'Too many wrong passwords. This login is locked for ' . LOGIN_LOCK_MINUTES . ' minutes.');
        }
        q('UPDATE client_accounts SET failed_logins = ? WHERE id = ?', array($f, $a['id']));
        return array(false, $bad);
    }
    q('UPDATE client_accounts SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', array($a['id']));
    session_regenerate_id(true);
    $_SESSION['cid'] = (int) $a['id'];
    unset($_SESSION['cmid']);
    $_SESSION['cseen'] = time();
    return array(true, $a);
}

function see($key)
{
    // a switch that is also in "What clients see" follows the signed-in client's own setting when one is made for them
    $map = array('ch_box' => 'mod_box', 'ch_room' => 'mod_rooms', 'ch_cutlist' => 'mod_cutlist', 'ch_drawing' => 'mod_drawing', 'ch_m2d' => 'mod_m2d', 'progress' => 'vfactory', 'invoices' => 'doc_inv');
    if (isset($map[$key]) && !empty($_SESSION['cid'])) {
        static $mine = array();
        $cid = (int) $_SESSION['cid'];
        if (!isset($mine[$cid])) {
            // the session holds the login account; the setting belongs to the client behind it
            $mine[$cid] = pairs('SELECT v.vkey, v.shown FROM client_vis v JOIN client_accounts a ON a.client_id = v.client_id WHERE a.id = ?', array($cid));
        }
        if (isset($mine[$cid][$map[$key]])) {
            return (int) $mine[$cid][$map[$key]] === 1;
        }
    }
    // everything is on by default except Material Mart, which the super admin switches on
    return setting('see_' . $key, strpos($key, 'mart') === 0 ? '0' : '1') === '1';
}

/* ---------- What clients see: the same list as the HTML ---------- */

/** Groups of things a client can see: key => array(label, help, shown by default, the settings key that holds the default). */
function vis_items()
{
    return array(
        'Box views' => array(
            'v2d' => array('2D drawings', 'The 2D drawing of each box', 1, 'vis_v2d'), 'v3d' => array('3D render', 'The 3D picture of each box', 1, 'vis_v3d'), 'v360' => array('360° view', 'Turn the box round in 3D', 1, 'vis_v360'),
            'vinside' => array('Internal view', 'Inside the box: shelves, partitions and the section', 1, 'vis_vinside'),
            'vopen' => array('Open / close view', 'Open the doors and drawers in the 3D picture, and the Open picture on the box cards', 1, 'vis_vopen'),
            'vdet' => array('2D detail drawings', 'Measured front, inside sizes, side section and plan, and the room sheets: in the box window and in every document', 0, 'vis_vdet'),
            'vbuild' => array('Price build-up of each box', 'Boards, edge bands, hardware and work, line by line', 1, 'vis_vbuild'), 'vlooks' => array('Design models', 'The gallery of ready shutter designs', 1, 'vis_vlooks')),
        'Ways of ordering' => array(
            'mod_box' => array('Box Units', 'Order boxes by size and specification', 1, 'see_ch_box'), 'mod_rooms' => array('Room Planner', 'Draw a room and fit boxes', 1, 'see_ch_room'),
            'mod_cutlist' => array('Cutlist Pro', 'Send a cutlist for Homik to quote', 1, 'see_ch_cutlist'), 'mod_drawing' => array('Drawing Upload', 'Send drawings for a quotation', 1, 'see_ch_drawing'),
            'mod_m2d' => array('M2D Project', 'Measurement to delivery', 1, 'see_ch_m2d')),
        'Order page' => array(
            'vfactory' => array('Factory tracking', 'Every box and panel through cutting, edge banding, drilling and packing', 1, 'see_progress'),
            'vsize' => array('Panel cut sizes', 'The cut size of each panel: in the panel track list, the all-sizes list and the assembly instructions', 0, 'vis_vsize')),
        'Documents' => array(
            'doc_quote' => array('Quotations', 'Quotation documents', 1, 'vis_doc_quote'), 'doc_order' => array('Order summary', 'The order as submitted', 1, 'vis_doc_order'), 'doc_pi' => array('Proforma invoices', '', 1, 'vis_doc_pi'),
            'doc_inv' => array('Tax invoices', '', 1, 'see_invoices'), 'doc_rc' => array('Payment receipts', '', 1, 'vis_doc_rc'), 'doc_dn' => array('Delivery notes', '', 1, 'vis_doc_dn')),
    );
}

/** The default for every client: key => shown. */
function vis_defaults()
{
    $out = array();
    foreach (vis_items() as $items) {
        foreach ($items as $k => $it) {
            // payment receipts followed "Invoices and receipts" before they had a switch of their own
            $def = $k === 'doc_rc' ? setting('see_invoices', '1') : (string) $it[2];
            $out[$k] = setting($it[3], $def) === '1';
        }
    }
    return $out;
}

/** The changes made for one client: key => shown (only the keys that differ from "follow the default"). */
function vis_client($clientId)
{
    $out = array();
    foreach (rows('SELECT vkey, shown FROM client_vis WHERE client_id = ?', array($clientId)) as $r) {
        $out[$r['vkey']] = (int) $r['shown'] === 1;
    }
    return $out;
}

/* ---------- Demo videos ---------- */

/** The client modules that have a Watch demo button: the same list as the HTML. */
function demo_modules()
{
    return array('box' => 'Box Order', 'room' => 'Room Planner', 'cutlist' => 'Cutlist', 'drawing' => 'Drawing Upload', 'm2d' => 'M2D', 'track' => 'Order Tracking', 'quote' => 'Quotation', 'pay' => 'Payment');
}

/** The video link of each module that has one. */
function demo_links()
{
    $out = array();
    foreach (demo_modules() as $k => $t) {
        $v = trim((string) setting('demo_' . $k, ''));
        if ($v !== '') {
            $out[$k] = $v;
        }
    }
    return $out;
}


/** The price a client pays for a box: the list price less the trade tier, rounded to ₹10. */
function portal_price($sell, $client)
{
    $pct = $client ? (float) $client['tier_pct'] : 0;
    return $pct > 0 ? round($sell * (1 - $pct / 100)) : (float) $sell;   // the trade price is rounded to the rupee, as in the HTML
}

/** A public form may be sent a few times a minute from one browser, and never by a robot that fills the hidden field. */
function public_form_ok($key)
{
    if (post('website') !== '') {
        return false;
    }
    $now = time();
    $log = isset($_SESSION['pf'][$key]) ? array_filter($_SESSION['pf'][$key], function ($t) use ($now) {
        return $t > $now - 600;
    }) : array();
    if (count($log) >= 3) {
        return false;
    }
    $log[] = $now;
    $_SESSION['pf'][$key] = $log;
    return true;
}

function portal_head($title, $active = '')
{
    $c = portal_client();
    $nav = $c ? array('portal_units.php' => 'Box Units', 'portal_units.php?pg=rooms' => 'Room Planner', 'portal_units.php?pg=cutlist' => 'Cutlist Pro', 'portal_units.php?pg=drawing' => 'Drawing Upload', 'portal_units.php?pg=m2d' => 'M2D Project',
            'portal_units.php?pg=fixio' => 'Fixio', 'portal_units.php?pg=track' => 'Track Orders', 'portal_units.php?pg=dashboard' => 'Dashboard', 'portal_profile.php' => 'Profile')
        : array('catalogue.php' => 'Box / units & prices', 'home.php?way=room#ways' => 'Room planner', 'home.php?way=cutlist#ways' => 'Cutlist Pro', 'home.php?way=drawing#ways' => 'Upload design', 'home.php?way=m2d#ways' => 'M2D',
            'mart.php' => 'Material Mart', 'service.php' => 'Fixio', 'join.php' => 'How to get access', 'partner_join.php' => 'Partner Network');
    if ($c) {
        foreach (array('room', 'cutlist', 'drawing', 'm2d') as $__w) {
            if (!see('ch_' . $__w)) {
                unset($nav['portal_request.php?ch=' . $__w]);
            }
        }
        if (!see('ch_box')) {
            unset($nav['portal_units.php']);
        }
        if ($active === 'catalogue.php') {
            $active = 'portal_units.php';
        }
    }
    if (!$c) {
        foreach (array('room', 'cutlist', 'drawing', 'm2d') as $__w) {
            if (!see('ch_' . $__w)) {
                unset($nav['home.php?way=' . $__w . '#ways']);
            }
        }
    }
    if (!$c && !see('mart_public')) {
        unset($nav['mart.php']);
    }
    if ($c && see('mart')) {
        $nav['mart.php'] = 'Material Mart';
    }
    if ($c && !see('ch_box')) {
        unset($nav['catalogue.php']);
    }
    $n = $c && !empty($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
    echo '<!doctype html><html lang="en"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . ' · ' . e(setting('company_name', BRAND)) . '</title>'
        . '<meta name="description" content="' . e(setting('site_intro')) . '">'
        . '<link rel="stylesheet" href="assets/css/app.css?v=2"><link rel="stylesheet" href="assets/css/theme.css?v=5"><link rel="stylesheet" href="assets/css/site.css?v=10"><link rel="stylesheet" href="assets/css/boxpic.css?v=1"></head><body class="site">'
        . '<header class="sitebar"><a class="sbrand" href="' . ($c ? 'portal.php' : 'home.php') . '"><img src="assets/logo.svg" alt="Boxkart" style="height:32px;width:auto;display:block"><span>' . e(BRAND_TAG) . '</span></a><nav>';
    if ($c && function_exists('cu_ready') && cu_ready()) {
        $__cu = cu_unseen($c['id']);
        $nav['portal_updates.php'] = 'Daily updates' . ($__cu ? ' (' . $__cu . ')' : '');
    }
    foreach ($nav as $href => $label) {
        echo '<a href="' . $href . '"' . ($active === $href ? ' class="on"' : '') . '>' . e($label) . '</a>';
    }
    if (!$c) {
        $__cp = preg_replace('/[^0-9+]/', '', (string) setting('company_phone'));
        echo '<a class="contact" href="enquiry.php">&#9742; Talk to us</a>';
    }
    echo '</nav><div class="sright">';
    if ($c) {
        echo ($n ? '<a class="btn" href="portal_cart.php">Cart · ' . $n . '</a>' : '') . '<span class="who">' . e($c['company']) . ' · ' . e($c['login_id']) . '</span><a class="btn ghost" href="portal_logout.php">Sign out</a>';
    } else {
        $__ph = trim((string) setting('company_phone'));
        echo ($__ph !== '' ? '<a class="btn ghost sphone" href="tel:' . e(preg_replace('/[^0-9+]/', '', $__ph)) . '">&#9742; ' . e($__ph) . '</a>' : '') . '<a class="btn ghost" href="join.php">Request a login</a><a class="btn" href="portal_login.php">Login</a>';
    }
    echo '</div></header>';
    $__as = $c ? assist_on() : null;
    if ($__as) {
        // the HTML's assisted-session bar
        assist_note('Opened ' . $title);
        echo '<div class="as-bar" role="status" style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;background:#7a4b00;color:#fff;padding:9px 18px;font-size:14px"><span><b>Boxkart assisting ' . e($c['company']) . '</b> · you are ' . e($__as['name'])
            . '. Everything here is saved on the client\'s account and logged; the client reviews, approves and pays in their own login.</span><form method="post" action="assist_action.php" style="margin:0">' . csrf_field()
            . '<input type="hidden" name="do" value="end"><button class="btn" type="submit" style="background:#fff;color:#7a4b00">End assisted session</button></form></div>';
    }
    echo '<main class="sitewrap">' . flash_html();
}

function portal_foot()
{
    $ph = trim((string) setting('company_phone'));
    $tel = preg_replace('/[^0-9+]/', '', $ph);
    $col = function ($head, $links) {
        $h = '<div><h4>' . $head . '</h4>';
        foreach ($links as $l) {
            $h .= '<a href="' . e($l[0]) . '">' . e($l[1]) . '</a>';
        }
        return $h . '</div>';
    };
    $ways = array();
    foreach (array('room' => 'Room planner', 'box' => 'Box / units', 'cutlist' => 'Cutlist Pro', 'drawing' => 'Upload design', 'm2d' => 'M2D Project') as $k => $n) {
        if (see('ch_' . $k)) {
            $ways[] = array('home.php?way=' . $k . '#ways', $n);
        }
    }
    echo '</main><footer class="sitefoot cols"><div class="about"><b>Boxkart</b> <span>by ' . e(setting('company_legal', 'Homik Industries')) . '</span><p>Carcasses, shutters, panels and complete modular units, factory-made in standard or custom sizes to your specification, for interior designers, architects, engineers, carpenters and interior professionals.</p>'
        . ($ph !== '' ? '<p><a href="tel:' . e($tel) . '"><b>Call ' . e($ph) . '</b></a></p>' : '') . '<p>' . nl2br(e(setting('company_address'))) . '</p>' . (setting('company_gstin') ? '<p>GSTIN ' . e(setting('company_gstin')) . '</p>' : '') . '</div>'
        . $col('WAYS TO ORDER', $ways)
        . $col('ACCOUNT', array(array('portal_login.php', 'Login'), array('join.php', 'Request a login'), array('partner_join.php', 'Join as a partner'), array('fxp_login.php', 'Fixio partner login'), array('fxt_login.php', 'Fixio technician login'), array('login.php', 'Boxkart team login')))
        . $col('HELP', array_merge(array(array('catalogue.php', 'Box prices'), array('home.php#nh-how', 'How Boxkart works'), array('service.php', 'Fixio service'), array('policy.php?p=terms', 'Terms of use'), array('policy.php?p=privacy', 'Privacy policy'), array('policy.php?p=refund', 'Refund and cancellation')), $ph !== '' ? array(array('tel:' . $tel, 'Call us · ' . $ph)) : array()))
        . '<p class="fine">&copy; ' . date('Y') . ' Boxkart by ' . e(setting('company_legal', 'Homik Industries')) . '.</p></footer>'
                . (portal_client() ? '' : site_float())
        . '<div class="toast" id="toast" role="status"></div><script src="assets/js/app.js?v=2"></script></body></html>';
}

/** The WhatsApp and phone buttons that stay at the bottom of the public pages. */
function site_float()
{
    $ph = preg_replace('/[^0-9]/', '', (string) setting('company_phone'));
    $wa = preg_replace('/[^0-9]/', '', (string) setting('company_whatsapp'));
    $wa = $wa !== '' ? $wa : $ph;
    if ($ph === '' && $wa === '') {
        return '';
    }
    return '<div class="sfloat">' . ($wa !== '' ? '<a href="https://wa.me/' . (strlen($wa) === 10 ? '91' : '') . $wa . '" target="_blank" rel="noopener">WhatsApp</a>' : '')
        . ($ph !== '' ? '<a href="tel:' . $ph . '">&#9742; ' . e(setting('company_phone')) . '</a>' : '') . '<a class="go" href="join.php">Talk to us</a></div>';
}

/** The cart with every line priced again from the server price table: array(lines, subtotal). */
function portal_cart_priced($client)
{
    $cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : array();
    $tiers = box_tiers();
    $lines = array();
    $sub = 0;
    foreach ($cart as $i => $it) {
        $b = row("SELECT * FROM boxes WHERE id = ? AND status = 'Live'", array($it['box_id']));
        if ($b && !empty($it['studio'])) {
            // set in the box studio with its own specification: the price is the studio's, and the office checks it before approval
            $rate = portal_price($it['unit'], $client);
            $sub += $rate * $it['qty'];
            $lines[] = array('i' => $i, 'box' => $b, 'it' => $it, 'rate' => $rate, 'amount' => $rate * $it['qty'], 'sku' => $it['sku'], 'more' => 'Own specification' . (!empty($it['custom']) ? ' · custom size' : '') . (!empty($it['note']) ? ' · Note: ' . $it['note'] : ''), 'list' => (float) $it['unit']);
            continue;
        }
        $p = $b && isset($tiers[$it['tier']]) ? box_price($b, $it['tier'], $it['w'], $it['h'], $it['d'], isset($it['ck']) ? $it['ck'] : '', isset($it['tk']) ? $it['tk'] : '', isset($it['in']) ? $it['in'] : null) : null;
        if (!$p || $p['sell'] <= 0) {
            continue;
        }
        $rate = portal_price($p['sell'], $client);
        $sub += $rate * $it['qty'];
        $more = array($tiers[$it['tier']]['name']);
        foreach (array('con', 'open') as $k) {
            if (!empty($it[$k])) {
                $more[] = $it[$k];
            }
        }
        if (!empty($it['in']) && box_inside_text($it['in']) !== '') {
            $more[] = box_inside_text($it['in']);
        }
        $lines[] = array('i' => $i, 'box' => $b, 'it' => $it, 'rate' => $rate, 'amount' => $rate * $it['qty'], 'sku' => box_sku($b['code'], $it['tier'], $it['w'], $it['h'], $it['d'], $p['how'] === 'custom'), 'more' => implode(' · ', $more));
    }
    return array($lines, $sub);
}

/** The Quote panel of the Box Units page. */
function portal_quote_html($client)
{
    list($lines, $sub) = portal_cart_priced($client);
    $gst = (float) setting('order_gst_pct', 18);
    $n = 0;
    foreach ($lines as $l) {
        $n += $l['it']['qty'];
    }
    $h = '<div class="qp-head"><h3>Quote</h3><span class="qp-n" data-count="' . $n . '">' . $n . ' box' . ($n === 1 ? '' : 'es') . '</span></div>';
    if (!$lines) {
        return $h . '<div class="qp-empty">No box yet. Pick a size on a card and press <b>Add to quote</b>, or open a box to set its specification.</div>';
    }
    $h .= '<div class="qp-lines">';
    foreach ($lines as $l) {
        $h .= '<div class="qp-line"><div><b>' . e($l['box']['name']) . '</b><span class="sku">' . e($l['sku']) . '</span><span>' . (int) $l['it']['w'] . ' W × ' . (int) $l['it']['h'] . ' H × ' . (int) $l['it']['d'] . ' D mm · ' . e($l['more']) . '</span></div>'
            . '<div class="qp-r"><span>' . (int) $l['it']['qty'] . ' × ' . money($l['rate']) . '</span><b>' . money($l['amount']) . '</b><button type="button" data-qdel="' . (int) $l['i'] . '" aria-label="Remove ' . e($l['box']['name']) . '">Remove</button></div></div>';
    }
    $tax = round($sub * $gst / 100);
    return $h . '</div><div class="qp-tot"><div><span>Boxes</span><b>' . money($sub) . '</b></div><div><span>GST ' . qty($gst) . '%</span><b>' . money($tax) . '</b></div><div class="g"><span>Total</span><b>' . money($sub + $tax) . '</b></div></div>'
        . '<a class="btn qp-go" href="portal_cart.php">Review and submit</a><p class="qp-note">Prices are checked again when you submit. Boxkart confirms the order and tells you the advance to pay.</p>';
}

/* ---------- the client's quotes in progress and saved specifications (Box Units page), in tables ---------- */

/** Store what the Box Units page holds: every open quote with its lines, and the saved specifications. */
function portal_draft_save($clientId, $j)
{
    $pdo = db();
    $pdo->beginTransaction();
    $now = date('Y-m-d H:i:s');
    $keep = array();
    $str = function ($a, $k, $n) {
        return isset($a[$k]) && is_scalar($a[$k]) ? mb_substr((string) $a[$k], 0, $n) : '';
    };
    foreach (array_slice(array_values($j['quotes']), 0, 30) as $i => $qo) {
        if (!is_array($qo) || empty($qo['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $qo['id'])) {
            continue;
        }
        $meta = $qo;
        unset($meta['lines'], $meta['spec']);
        $data = array('name' => $str($qo, 'name', 150), 'pincode' => $str($qo, 'pincode', 10), 'spec_name' => $str($qo, 'specName', 100), 'spec_edited' => empty($qo['specEdited']) ? 0 : 1,
            'spec_json' => isset($qo['spec']) ? json_encode($qo['spec']) : null, 'meta_json' => json_encode($meta), 'is_active' => isset($j['activeQ']) && $j['activeQ'] === $qo['id'] ? 1 : 0, 'sort_order' => $i, 'updated_at' => $now);
        $id = val('SELECT id FROM portal_quotes WHERE client_id = ? AND qid = ?', array($clientId, $qo['id']));
        if ($id) {
            update('portal_quotes', $data, 'id = ?', array($id));
            q('DELETE FROM portal_quote_lines WHERE quote_id = ?', array($id));
        } else {
            $data['client_id'] = $clientId;
            $data['qid'] = $qo['id'];
            $id = insert('portal_quotes', $data);
        }
        $keep[] = (int) $id;
        foreach (array_slice(isset($qo['lines']) && is_array($qo['lines']) ? array_values($qo['lines']) : array(), 0, 300) as $k => $l) {
            if (!is_array($l) || empty($l['pid'])) {
                continue;
            }
            insert('portal_quote_lines', array('quote_id' => $id, 'lid' => $str($l, 'id', 40), 'box_code' => $str($l, 'code', 20), 'h' => isset($l['H']) ? (int) $l['H'] : 0, 'w' => isset($l['W']) ? (int) $l['W'] : 0, 'd' => isset($l['D']) ? (int) $l['D'] : 0,
                'fronts' => !isset($l['fronts']) || $l['fronts'] ? 1 : 0, 'minifix' => empty($l['minifix']) ? 0 : 1, 'qty' => max(1, min(999, isset($l['qty']) ? (int) $l['qty'] : 1)), 'note' => $str($l, 'note', 255), 'line_json' => json_encode($l), 'sort_order' => $k));
        }
    }
    q('DELETE FROM portal_quotes WHERE client_id = ?' . ($keep ? ' AND id NOT IN (' . implode(',', $keep) . ')' : ''), array($clientId));
    if (isset($j['library']) && is_array($j['library']) && $j['library']) {
        $ks = array();
        foreach (array_slice(array_values($j['library']), 0, 60) as $i => $sp) {
            if (!is_array($sp) || empty($sp['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $sp['id'])) {
                continue;
            }
            $data = array('name' => $str($sp, 'name', 100), 'is_default' => empty($sp['def']) ? 0 : 1, 'spec_json' => json_encode($sp), 'sort_order' => $i, 'updated_at' => $now);
            $id = val('SELECT id FROM portal_specs WHERE client_id = ? AND sid = ?', array($clientId, $sp['id']));
            if ($id) {
                update('portal_specs', $data, 'id = ?', array($id));
            } else {
                $data['client_id'] = $clientId;
                $data['sid'] = $sp['id'];
                $id = insert('portal_specs', $data);
            }
            $ks[] = (int) $id;
        }
        q('DELETE FROM portal_specs WHERE client_id = ?' . ($ks ? ' AND id NOT IN (' . implode(',', $ks) . ')' : ''), array($clientId));
    }
    // rooms of the Room Planner: the sizes in columns, the walls with their boxes as the room's own record
    if (isset($j['rooms']) && is_array($j['rooms'])) {
        $kr = array();
        foreach (array_slice(array_values($j['rooms']), 0, 60) as $i => $r) {
            if (!is_array($r) || empty($r['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $r['id'])) {
                continue;
            }
            $n = 0;
            foreach (isset($r['walls']) && is_array($r['walls']) ? $r['walls'] : array() as $w) {
                foreach (is_array($w) ? $w : array() as $layer) {
                    foreach (is_array($layer) ? $layer : array() as $b) {
                        $n += is_array($b) && empty($b['gap']) && !empty($b['pid']) ? 1 : 0;
                    }
                }
            }
            $json = json_encode($r);
            if (strlen($json) > 400000) {
                continue;
            }
            $data = array('project_pid' => $str($r, 'project', 40), 'quote_qid' => $str($r, 'qid', 40), 'name' => $str($r, 'name', 100), 'type' => $str($r, 'type', 20), 'x_mm' => isset($r['X']) ? (int) $r['X'] : 0, 'y_mm' => isset($r['Y']) ? (int) $r['Y'] : 0,
                'h_mm' => isset($r['H']) ? (int) $r['H'] : 0, 'wall_at' => isset($r['wallAt']) ? (int) $r['wallAt'] : 0, 'top_mm' => isset($r['top']) ? (int) $r['top'] : 0, 'walls_on' => mb_substr(implode(',', isset($r['on']) && is_array($r['on']) ? $r['on'] : array()), 0, 60),
                'boxes' => $n, 'room_json' => $json, 'is_active' => isset($j['activeRoom']) && $j['activeRoom'] === $r['id'] ? 1 : 0, 'sort_order' => $i, 'updated_at' => $now);
            $id = val('SELECT id FROM portal_rooms WHERE client_id = ? AND rid = ?', array($clientId, $r['id']));
            if ($id) {
                update('portal_rooms', $data, 'id = ?', array($id));
            } else {
                $data['client_id'] = $clientId;
                $data['rid'] = $r['id'];
                $id = insert('portal_rooms', $data);
            }
            $kr[] = (int) $id;
        }
        q('DELETE FROM portal_rooms WHERE client_id = ?' . ($kr ? ' AND id NOT IN (' . implode(',', $kr) . ')' : ''), array($clientId));
    }
    if (isset($j['projects']) && is_array($j['projects'])) {
        $kp = array();
        foreach (array_slice(array_values($j['projects']), 0, 100) as $i => $p) {
            if (!is_array($p) || empty($p['id']) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $p['id'])) {
                continue;
            }
            $data = array('name' => $str($p, 'name', 100), 'client_name' => $str($p, 'client', 100), 'type' => $str($p, 'type', 20), 'pincode' => $str($p, 'pincode', 10), 'site' => $str($p, 'site', 255), 'path' => $str($p, 'path', 20), 'spec_key' => $str($p, 'specKey', 60),
                'rooms_json' => isset($p['rooms']) ? json_encode($p['rooms']) : null, 'meta_json' => json_encode($p), 'sort_order' => $i, 'updated_at' => $now);
            $id = val('SELECT id FROM portal_projects WHERE client_id = ? AND pid = ?', array($clientId, $p['id']));
            if ($id) {
                update('portal_projects', $data, 'id = ?', array($id));
            } else {
                $data['client_id'] = $clientId;
                $data['pid'] = $p['id'];
                $id = insert('portal_projects', $data);
            }
            $kp[] = (int) $id;
        }
        q('DELETE FROM portal_projects WHERE client_id = ?' . ($kp ? ' AND id NOT IN (' . implode(',', $kp) . ')' : ''), array($clientId));
    }
    // the panel list of Cutlist Pro
    if (isset($j['cut']) && is_array($j['cut'])) {
        $cj = json_encode($j['cut']);
        if (strlen($cj) < 1500000) {
            $np = 0;
            foreach (isset($j['cut']['parts']) && is_array($j['cut']['parts']) ? $j['cut']['parts'] : array() as $pp) {
                $np += is_array($pp) ? max(1, isset($pp['q']) ? (int) $pp['q'] : (isset($pp['qty']) ? (int) $pp['qty'] : 1)) : 0;
            }
            q('INSERT INTO portal_cutlists (client_id, name, boards, panels, cut_json, updated_at) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), boards = VALUES(boards), panels = VALUES(panels), cut_json = VALUES(cut_json), updated_at = VALUES(updated_at)',
                array($clientId, mb_substr(isset($j['cut']['src']['name']) ? (string) $j['cut']['src']['name'] : '', 0, 100), isset($j['cut']['mats']) && is_array($j['cut']['mats']) ? count($j['cut']['mats']) : 0, $np, $cj, $now));
        }
    }
    q('DELETE FROM portal_drafts WHERE client_id = ?', array($clientId));
    $pdo->commit();
}

/** What the Box Units page opens with, built from the tables. Null when the client has nothing saved. */
function portal_draft_load($clientId)
{
    $out = array('quotes' => array(), 'activeQ' => null, 'library' => array());
    foreach (rows('SELECT * FROM portal_quotes WHERE client_id = ? ORDER BY sort_order, id', array($clientId)) as $r) {
        $qo = $r['meta_json'] ? json_decode($r['meta_json'], true) : array();
        $qo = is_array($qo) ? $qo : array();
        $qo['id'] = $r['qid'];
        $qo['name'] = $r['name'];
        $qo['pincode'] = $r['pincode'];
        $qo['specName'] = $r['spec_name'];
        $qo['specEdited'] = (bool) $r['spec_edited'];
        $qo['spec'] = $r['spec_json'] ? json_decode($r['spec_json'], true) : null;
        $qo['status'] = 'draft';
        $qo['lines'] = array();
        foreach (rows('SELECT * FROM portal_quote_lines WHERE quote_id = ? ORDER BY sort_order, id', array($r['id'])) as $l) {
            $lo = $l['line_json'] ? json_decode($l['line_json'], true) : null;
            if (!is_array($lo)) {
                continue;
            }
            $lo['qty'] = (int) $l['qty'];
            $lo['note'] = $l['note'];
            $qo['lines'][] = $lo;
        }
        if ($r['is_active']) {
            $out['activeQ'] = $r['qid'];
        }
        $out['quotes'][] = $qo;
    }
    foreach (rows('SELECT spec_json FROM portal_specs WHERE client_id = ? ORDER BY sort_order, id', array($clientId)) as $r) {
        $sp = json_decode((string) $r['spec_json'], true);
        if (is_array($sp)) {
            $out['library'][] = $sp;
        }
    }
    $cut = val('SELECT cut_json FROM portal_cutlists WHERE client_id = ?', array($clientId));
    $cut = $cut ? json_decode($cut, true) : null;
    $out['cut'] = is_array($cut) ? $cut : null;
    $out['rooms'] = array();
    $out['activeRoom'] = null;
    foreach (rows('SELECT rid, room_json, is_active FROM portal_rooms WHERE client_id = ? ORDER BY sort_order, id', array($clientId)) as $r) {
        $ro = json_decode((string) $r['room_json'], true);
        if (is_array($ro)) {
            $out['rooms'][] = $ro;
            if ($r['is_active']) {
                $out['activeRoom'] = $r['rid'];
            }
        }
    }
    $out['projects'] = array();
    foreach (rows('SELECT meta_json FROM portal_projects WHERE client_id = ? ORDER BY sort_order, id', array($clientId)) as $r) {
        $po = json_decode((string) $r['meta_json'], true);
        if (is_array($po)) {
            $out['projects'][] = $po;
        }
    }
    if (!$out['quotes']) {
        // an older save (before the tables) is still read once
        $old = val('SELECT data FROM portal_drafts WHERE client_id = ?', array($clientId));
        $old = $old ? json_decode($old, true) : null;
        return is_array($old) && !empty($old['quotes']) ? $old : ($out['library'] || $out['rooms'] || $out['projects'] || $out['cut'] ? $out : null);
    }
    return $out;
}

/** Check the lines the Box Units page sends (box, size inside its limits, price, sizes of the data). Returns the lines for the cart or order; $err is set when one is wrong. */
function portal_studio_lines($in, &$err)
{
    $err = '';
    $out = array();
    foreach (array_slice(is_array($in) ? $in : array(), 0, 100) as $l) {
        $b = is_array($l) && isset($l['code']) ? row("SELECT * FROM boxes WHERE code = ? AND status = 'Live'", array((string) $l['code'])) : null;
        $cfg = $b && isset($l['cfg']) && is_array($l['cfg']) ? $l['cfg'] : null;
        $spec = $b && isset($l['spec']) && is_array($l['spec']) ? $l['spec'] : null;
        if (!$b || !$cfg || !$spec) {
            $err = 'One box in the quote is no longer available. Remove it and try again.';
            return array();
        }
        $w = isset($cfg['W']) ? (int) $cfg['W'] : 0;
        $h = isset($cfg['H']) ? (int) $cfg['H'] : 0;
        $d = isset($cfg['D']) ? (int) $cfg['D'] : 0;
        foreach (array(array($w, 'min_w', 'max_w', 'width'), array($h, 'min_h', 'max_h', 'height'), array($d, 'min_d', 'max_d', 'depth')) as $c) {
            // a piece the Room Planner fitted to a wall (a filler across a run, a box trimmed to the wall) may be outside the catalogue range: only a plain sanity range applies to it
            if (!empty($cfg['room']) ? ($c[0] < 10 || $c[0] > 6000) : ($c[0] < 1 || ($b[$c[2]] > 0 && ($c[0] < $b[$c[1]] || $c[0] > $b[$c[2]])))) {
                $err = $b['name'] . ': ' . $c[3] . ' ' . $c[0] . ' mm is outside the ' . (int) $b[$c[1]] . '–' . (int) $b[$c[2]] . ' mm range.';
                return array();
            }
        }
        $unit = isset($l['unit']) && is_numeric($l['unit']) ? round((float) $l['unit'], 2) : 0;
        $cj = json_encode($cfg);
        $sj = json_encode($spec);
        if ($unit < 10 || $unit > 20000000 || strlen($cj) > 20000 || strlen($sj) > 20000) {
            $err = $b['name'] . ' could not be priced. Open it again.';
            return array();
        }
        $out[] = array('studio' => 1, 'box_id' => (int) $b['id'], 'code' => $b['code'], 'name' => $b['name'], 'tier' => '', 'w' => $w, 'h' => $h, 'd' => $d, 'qty' => max(1, min(200, isset($l['qty']) ? (int) $l['qty'] : 1)), 'unit' => $unit,
            'sku' => mb_substr(isset($l['sku']) ? (string) $l['sku'] : $b['code'], 0, 80), 'custom' => !empty($l['custom']), 'cfg' => $cj, 'spec' => $sj, 'note' => mb_substr(isset($cfg['note']) ? (string) $cfg['note'] : '', 0, 200));
    }
    return $out;
}

/**
 * The client's orders for the Track Orders screen of the Box Units engine: what was submitted (kept on the order),
 * with the live state from the tables on top: stage, estimation, revisions, quotation, approval, totals, history, payments.
 */
function portal_engine_orders($clientId)
{
    $stage = array('confirm' => 'submitted', 'pay' => 'confirmed', 'design' => 'production', 'prod' => 'production', 'signoff' => 'production', 'dispatch' => 'ready', 'transit' => 'dispatched', 'done' => 'delivered', 'cancelled' => 'cancelled');
    $ms = function ($t) {
        return $t ? strtotime($t) * 1000 : null;
    };
    $orders = array();
    $pays = array();
    $ids = array();
    foreach (rows('SELECT * FROM orders WHERE client_id = ? AND engine_json IS NOT NULL ORDER BY id DESC LIMIT 200', array($clientId)) as $r) {
        $o = json_decode($r['engine_json'], true);
        if (!is_array($o) || !isset($o['lines']) || !isset($o['totals'])) {
            continue;
        }
        $o['no'] = $r['order_no'];
        unset($o['assist'], $o['assistEd']);
        if ($r['assist_by']) {
            $o['assist'] = array('by' => 'U' . (int) $r['assist_by'], 'name' => $r['assist_name'], 'at' => $ms($r['assist_at']));
        }
        // delivery: the site-ready confirmation and the loads sent
        unset($o['siteReady']);
        if ($sr = order_site_ready($r)) {
            $o['siteReady'] = $sr;
        }
        $o['loads'] = order_engine_loads($r);
        $o['stage'] = isset($stage[$r['stage']]) ? $stage[$r['stage']] : 'submitted';
        $qf = isset($o['qf']) && is_array($o['qf']) ? $o['qf'] : array('src' => 'box', 'docs' => array());
        $qf['st'] = $r['qf_state'] !== '' ? $r['qf_state'] : 'approved';
        $qf['est'] = array();
        if ($r['est_no'] !== '') {
            $qf['est'][] = array('no' => $r['est_no'], 'rev' => (int) $r['est_rev'], 'at' => $ms($r['est_at']), 'valid' => $ms($r['est_valid'] . ' 23:59:59'), 'amt' => (float) $r['est_amount'], 'note' => '', 'by' => 'Boxkart');
        }
        $qf['revs'] = array();
        foreach (rows('SELECT message, created_at FROM order_revisions WHERE order_id = ? ORDER BY id', array($r['id'])) as $v) {
            $qf['revs'][] = array('at' => $ms($v['created_at']), 'msg' => $v['message']);
        }
        $qf['qt'] = $r['qt_no'] !== '' ? array('no' => $r['qt_no'], 'at' => $ms($r['qt_at']), 'valid' => $ms($r['qt_valid'] . ' 23:59:59'), 'note' => '') : null;
        $qf['ap'] = $r['client_ok_at'] ? array('at' => $ms($r['client_ok_at']), 'by' => $r['client_ok_by']) : null;
        $o['qf'] = $qf;
        $t = $o['totals'];
        $t['items'] = (float) $r['sub_total'];
        $t['del'] = (float) $r['delivery_amount'];
        $t['taxable'] = (float) $r['sub_total'] + (float) $r['delivery_amount'];
        $t['cgst'] = (float) $r['cgst'];
        $t['sgst'] = (float) $r['sgst'];
        $t['igst'] = (float) $r['igst'];
        $t['total'] = (float) $r['total'];
        $t['advPct'] = (float) $r['advance_pct'];
        $t['advance'] = round($r['total'] * $r['advance_pct'] / 100);
        $t['credit'] = 0;
        $t['payNow'] = $t['advance'];
        $t['balance'] = $t['total'] - $t['advance'];
        $o['totals'] = $t;
        $o['hist'] = array();
        foreach (rows('SELECT note, by_name, logged_at FROM order_logs WHERE order_id = ? ORDER BY id', array($r['id'])) as $h) {
            if (order_log_internal($h['note'])) {
                continue;
            }
            $o['hist'][] = array('at' => $ms($h['logged_at']), 't' => preg_replace('/^Design checked by [^:]{1,80}:/', 'Design checked:', $h['note']), 'who' => strpos($h['by_name'], '(client)') !== false ? 'you' : 'b360');
        }
        foreach (rows("SELECT * FROM order_payments WHERE order_id = ? AND status <> 'Rejected' ORDER BY id", array($r['id'])) as $p) {
            $pays[] = array('id' => 'P' . $p['id'], 'ref' => $r['order_no'], 'refNo' => $r['order_no'], 'refKind' => 'order', 'amount' => (float) $p['amount'], 'status' => $p['status'] === 'To check' ? 'check' : 'ok',
                'at' => $ms($p['pay_date']), 'no' => isset($p['receipt_no']) ? (string) $p['receipt_no'] : '', 'method' => isset($p['mode']) ? strtolower((string) $p['mode']) : 'bank', 'utr' => isset($p['ref_no']) ? (string) $p['ref_no'] : '');
        }
        $dn = order_doc_nos($r);
        $o['docs'] = array();
        if ($dn['pi_no'] !== '') {
            $o['docs'][] = array('kind' => 'pi', 'no' => $dn['pi_no'], 'at' => $ms($r['approved_at']));
        }
        if ($dn['inv_no'] !== '') {
            $o['docs'][] = array('kind' => 'inv', 'no' => $dn['inv_no'], 'at' => $ms($r['dispatched_at']));
        }
        if ($r['cancel_req_at']) {
            $o['cancelReq'] = array('at' => $ms($r['cancel_req_at']));
        } else {
            unset($o['cancelReq']);
        }
        unset($o['chg']);
        $cg = row('SELECT * FROM order_changes WHERE order_id = ? ORDER BY id DESC LIMIT 1', array($r['id']));
        if ($cg) {
            $o['chg'] = array('id' => 'C' . $cg['id'], 'at' => $ms($cg['created_at']), 'items' => json_decode((string) $cg['items_json'], true) ?: array(), 'note' => $cg['note'],
                'status' => $cg['status'] === 'agreed' ? 'ok' : ($cg['status'] === 'declined' ? 'no' : $cg['status']), 'newTotal' => (float) $cg['new_total'], 'decidedAt' => $ms($cg['closed_at']), 'why' => $cg['answer']);
        }
        $ids[$r['order_no']] = (int) $r['id'];
        $orders[] = $o;
    }
    $biz = array();
    foreach (array('name' => 'company_name', 'legal' => 'company_legal', 'upi' => 'company_upi', 'bank' => 'company_bank', 'ifsc' => 'company_ifsc', 'gstin' => 'company_gstin', 'phone' => 'company_phone', 'addr' => 'company_address') as $k => $key) {
        $v = trim((string) setting($key, ''));
        if ($v !== '') {
            $biz[$k] = $v;
        }
    }
    // requests sent from the Drawing Upload and M2D pages: what was sent (kept on the order), with the live state on top
    $reqs = array();
    foreach (rows("SELECT * FROM orders WHERE client_id = ? AND channel IN ('drawing', 'm2d', 'cutlist') AND engine_json IS NOT NULL ORDER BY id DESC LIMIT 200", array($clientId)) as $r) {
        $o = json_decode($r['engine_json'], true);
        if (!is_array($o) || !isset($o['kind']) || !in_array($o['kind'], array('drawing', 'm2d', 'cutlist'), true)) {
            continue;
        }
        $o['no'] = $r['order_no'];
        unset($o['assist'], $o['assistEd']);
        if ($r['assist_by']) {
            $o['assist'] = array('by' => 'U' . (int) $r['assist_by'], 'name' => $r['assist_name'], 'at' => $ms($r['assist_at']));
        }
        $qs = $r['qf_state'];
        // the engine's own "quote ready" state needs Boxkart's quote built inside the engine; here the quotation steps carry the estimation and quotation instead
        $o['status'] = $r['stage'] === 'cancelled' ? 'cancelled' : (in_array($qs, array('estimate', 'revise', 'accepted', 'quoted', 'approved'), true) || $r['stage'] !== 'confirm' ? 'estimation'
            : ($o['kind'] === 'm2d' ? (in_array($r['visit_state'], array('scheduled', 'measured'), true) ? $r['visit_state'] : 'booked') : 'received'));
        if ($o['kind'] === 'm2d' && $r['visit_at']) {
            $o['slotTs'] = strtotime($r['visit_at']) * 1000;
            $o['time'] = date('H:i', strtotime($r['visit_at']));
            $o['date'] = date('Y-m-d', strtotime($r['visit_at']));
        }
        $qf = array('src' => $o['kind'], 'docs' => array(), 'st' => $qs !== '' ? $qs : 'review', 'est' => array(), 'revs' => array(), 'qt' => null, 'ap' => null);
        if ($r['est_no'] !== '') {
            $qf['est'][] = array('no' => $r['est_no'], 'rev' => (int) $r['est_rev'], 'at' => $ms($r['est_at']), 'valid' => $ms($r['est_valid'] . ' 23:59:59'), 'amt' => (float) $r['est_amount'], 'note' => '', 'by' => 'Boxkart');
        }
        foreach (rows('SELECT message, created_at FROM order_revisions WHERE order_id = ? ORDER BY id', array($r['id'])) as $v) {
            $qf['revs'][] = array('at' => $ms($v['created_at']), 'msg' => $v['message']);
        }
        if ($r['qt_no'] !== '') {
            $qf['qt'] = array('no' => $r['qt_no'], 'at' => $ms($r['qt_at']), 'valid' => $ms($r['qt_valid'] . ' 23:59:59'), 'note' => '');
        }
        if ($r['client_ok_at']) {
            $qf['ap'] = array('at' => $ms($r['client_ok_at']), 'by' => $r['client_ok_by']);
        }
        $o['qf'] = $qf;
        $o['total'] = (float) $r['total'];
        $o['totals'] = array('total' => (float) $r['total'], 'advPct' => (float) $r['advance_pct'], 'advance' => round($r['total'] * $r['advance_pct'] / 100), 'payNow' => round($r['total'] * $r['advance_pct'] / 100));
        $o['phpStage'] = $r['stage'];
        $o['hist'] = array();
        foreach (rows('SELECT note, by_name, logged_at FROM order_logs WHERE order_id = ? ORDER BY id', array($r['id'])) as $h) {
            if (order_log_internal($h['note'])) {
                continue;
            }
            $o['hist'][] = array('at' => $ms($h['logged_at']), 't' => preg_replace('/^Design checked by [^:]{1,80}:/', 'Design checked:', $h['note']), 'who' => strpos($h['by_name'], '(client)') !== false ? 'you' : 'b360');
        }
        $o['files'] = array();
        foreach (rows('SELECT name, size_kb FROM order_files WHERE order_id = ? ORDER BY id', array($r['id'])) as $fl) {
            $o['files'][] = array('id' => 'f' . count($o['files']), 'name' => $fl['name'], 'size' => (int) $fl['size_kb'] * 1024, 'type' => '', 'thumb' => '');
        }
        $ids[$r['order_no']] = (int) $r['id'];
        $reqs[] = $o;
    }
    $mc = m2d_cfg();
    $slots = array();
    foreach (rows("SELECT visit_at FROM orders WHERE channel = 'm2d' AND stage = 'confirm' AND visit_state IN ('booked', 'scheduled') AND visit_at > NOW() AND client_id <> ?", array($clientId)) as $v) {
        $slots[] = strtotime($v['visit_at']) * 1000;
    }
    return array('orders' => $orders, 'pays' => $pays, 'ids' => $ids, 'biz' => $biz, 'reqs' => $reqs, 'm2d' => array('cap' => $mc['cap'], 'hrs' => $mc['hrs'], 'slots' => $slots, 'fee' => array('fee' => $mc['fee1'], 'farFee' => $mc['fee2'], 'fee3' => $mc['fee3'])));
}

/* ---------- chat and support tickets between a client and Boxkart ---------- */

/** The financial year of a date, as on invoices: 2026-27. */
function fy_of($date)
{
    $t = strtotime($date ?: 'now');
    $y = (int) date('Y', $t) - ((int) date('n', $t) < 4 ? 1 : 0);
    return $y . '-' . substr((string) ($y + 1), 2);
}

/** Give an order its proforma invoice number once it is confirmed, and its tax invoice number once it is dispatched (PI/2026-27/0001, INV/2026-27/0001). */
function order_doc_nos($o)
{
    $out = array('pi_no' => $o['pi_no'], 'inv_no' => $o['inv_no']);
    foreach (array('pi_no' => array('PI', array('pay', 'design', 'prod', 'signoff', 'dispatch', 'transit', 'done'), 'approved_at'), 'inv_no' => array('INV', array('transit', 'done'), 'dispatched_at')) as $col => $d) {
        if ($o[$col] !== '' || !in_array($o['stage'], $d[1], true)) {
            continue;
        }
        $pre = $d[0] . '/' . fy_of($o[$d[2]]) . '/';
        $n = (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING($col, ?) AS UNSIGNED)), 0) FROM orders WHERE $col LIKE ?", array(strlen($pre) + 1, $pre . '%'));
        $no = $pre . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
        q("UPDATE orders SET $col = ? WHERE id = ? AND $col = ''", array($no, $o['id']));
        $out[$col] = $no;
    }
    return $out;
}

/** The client's chats and tickets, in the shape the Box Units engine keeps them. */
function portal_engine_comms($clientId)
{
    $ms = function ($t) {
        return $t ? strtotime($t) * 1000 : 0;
    };
    $chats = array();
    $tickets = array();
    foreach (rows('SELECT * FROM portal_threads WHERE client_id = ? ORDER BY last_at DESC LIMIT 300', array($clientId)) as $t) {
        $msgs = array();
        foreach (rows('SELECT * FROM portal_messages WHERE thread_id = ? ORDER BY created_at, id', array($t['id'])) as $m) {
            $fl = array();
            foreach (rows('SELECT id, name, size_kb FROM portal_message_files WHERE message_id = ? ORDER BY id', array($m['id'])) as $f) {
                $fl[] = array('id' => 'mf' . (int) $f['id'], 'name' => $f['name'], 'size' => (int) $f['size_kb'] * 1024, 'url' => '../../portal_file.php?m=' . (int) $f['id']);
            }
            $msgs[] = array('id' => $m['uid'], 'at' => $ms($m['created_at']), 'from' => $m['from_who'] === 'me' ? 'me' : 'b360', 'text' => $m['body'], 'files' => $fl, 'demo' => false);
        }
        if ($t['kind'] === 'ticket') {
            $tickets[] = array('id' => $t['uid'], 'no' => $t['ticket_no'], 'at' => $ms($t['created_at']), 'cat' => $t['cat'] ?: 'other', 'ref' => $t['ref_type'] !== '' ? $t['ref_type'] . ':' . $t['ref_id'] : '', 'subject' => $t['title'],
                'prio' => $t['prio'] ?: 'normal', 'status' => $t['status'], 'read' => $ms($t['client_read_at']), 'msgs' => $msgs);
        } else {
            $chats[] = array('id' => $t['uid'], 'ref' => array('type' => $t['ref_type'] ?: 'general', 'id' => $t['ref_id'] ?: 'general'), 'title' => $t['title'], 'msgs' => $msgs, 'read' => $ms($t['client_read_at']), 'at' => $ms($t['last_at']));
        }
    }
    return array('chats' => $chats, 'tickets' => $tickets);
}

/** Store what the client wrote on the chat and support pages: new threads, new messages, read marks, ticket resolved / reopened. */
function portal_comms_save($clientId, $j, $who, $files = array())
{
    $pdo = db();
    $pdo->beginTransaction();
    $dt = function ($ms) {
        $t = is_numeric($ms) ? (int) ($ms / 1000) : 0;
        return date('Y-m-d H:i:s', $t > 1500000000 && $t < time() + 600 ? $t : time());
    };
    $uidOk = function ($u) {
        return is_string($u) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $u);
    };
    $new = 0;
    $one = function ($kind, $x) use ($clientId, $who, $dt, $uidOk, &$new, $files) {
        if (!is_array($x) || !isset($x['id']) || !$uidOk($x['id'])) {
            return;
        }
        $msgs = isset($x['msgs']) && is_array($x['msgs']) ? array_slice($x['msgs'], -200) : array();
        if ($kind === 'chat') {
            $rt = isset($x['ref']['type']) ? mb_substr((string) $x['ref']['type'], 0, 20) : 'general';
            $ri = isset($x['ref']['id']) ? mb_substr((string) $x['ref']['id'], 0, 60) : 'general';
            $t = row("SELECT * FROM portal_threads WHERE client_id = ? AND kind = 'chat' AND ref_type = ? AND ref_id = ?", array($clientId, $rt, $ri));
        } else {
            $ref = isset($x['ref']) && is_string($x['ref']) ? explode(':', $x['ref'], 2) : array('', '');
            $rt = mb_substr($ref[0], 0, 20);
            $ri = mb_substr(isset($ref[1]) ? $ref[1] : '', 0, 60);
            $t = row("SELECT * FROM portal_threads WHERE client_id = ? AND kind = 'ticket' AND uid = ?", array($clientId, $x['id']));
        }
        if (!$t) {
            if (!$msgs) {
                return;
            }
            $data = array('client_id' => $clientId, 'kind' => $kind, 'uid' => $x['id'], 'ref_type' => $rt, 'ref_id' => $ri, 'title' => mb_substr(isset($x[$kind === 'chat' ? 'title' : 'subject']) ? (string) $x[$kind === 'chat' ? 'title' : 'subject'] : '', 0, 150),
                'status' => 'open', 'last_at' => date('Y-m-d H:i:s'), 'created_at' => date('Y-m-d H:i:s'));
            if ($kind === 'ticket') {
                $n = (int) val("SELECT COALESCE(MAX(CAST(SUBSTRING(ticket_no, 5) AS UNSIGNED)), 0) FROM portal_threads WHERE ticket_no LIKE 'TKT-%'");
                $data['ticket_no'] = 'TKT-' . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
                $data['cat'] = mb_substr(isset($x['cat']) ? (string) $x['cat'] : 'other', 0, 20);
                $data['prio'] = isset($x['prio']) && $x['prio'] === 'urgent' ? 'urgent' : 'normal';
            }
            $id = insert('portal_threads', $data);
            $t = row('SELECT * FROM portal_threads WHERE id = ?', array($id));
        }
        foreach ($msgs as $m) {
            if (!is_array($m) || !isset($m['id']) || !$uidOk($m['id']) || !isset($m['text']) || (trim((string) $m['text']) === '' && empty($files[$m['id']]))) {
                continue;
            }
            if (val('SELECT COUNT(*) FROM portal_messages WHERE thread_id = ? AND uid = ?', array($t['id'], $m['id']))) {
                continue;
            }
            $at = $dt(isset($m['at']) ? $m['at'] : 0);
            $mid = insert('portal_messages', array('thread_id' => $t['id'], 'uid' => $m['id'], 'from_who' => 'me', 'body' => mb_substr((string) $m['text'], 0, 2000), 'by_name' => $who, 'created_at' => $at));
            foreach (isset($files[$m['id']]) ? array_slice($files[$m['id']], 0, 8) : array() as $f) {
                // stored under a random name; the real name is kept only in the database
                $stored = bin2hex(random_bytes(16)) . '.' . $f[2];
                $dir = dirname(__DIR__) . '/uploads/orders';
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                if (move_uploaded_file($f[1], $dir . '/' . $stored)) {
                    insert('portal_message_files', array('message_id' => $mid, 'name' => mb_substr(basename($f[0]), 0, 200), 'stored' => $stored, 'size_kb' => (int) ceil($f[3] / 1024)));
                }
            }
            q('UPDATE portal_threads SET last_at = GREATEST(last_at, ?) WHERE id = ?', array($at, $t['id']));
            $new++;
        }
        if (isset($x['read']) && is_numeric($x['read']) && $x['read'] > 0) {
            q('UPDATE portal_threads SET client_read_at = ? WHERE id = ? AND (client_read_at IS NULL OR client_read_at < ?)', array($dt($x['read']), $t['id'], $dt($x['read'])));
        }
        if ($kind === 'ticket' && isset($x['status']) && in_array($x['status'], array('open', 'resolved'), true) && $x['status'] !== $t['status'] && in_array($t['status'], array('open', 'resolved', 'waiting', 'progress'), true)
            && ($x['status'] === 'resolved' || $t['status'] === 'resolved')) {
            q('UPDATE portal_threads SET status = ?, last_at = NOW() WHERE id = ?', array($x['status'], $t['id']));
        }
    };
    foreach (isset($j['chats']) && is_array($j['chats']) ? array_slice($j['chats'], 0, 200) : array() as $x) {
        $one('chat', $x);
    }
    foreach (isset($j['tickets']) && is_array($j['tickets']) ? array_slice($j['tickets'], 0, 200) : array() as $x) {
        $one('ticket', $x);
    }
    $pdo->commit();
    return $new;
}

/** The team logins of a client firm, in the shape the Box Units engine keeps them (never a password). */
function portal_members($clientId)
{
    $out = array();
    foreach (rows('SELECT * FROM client_members WHERE client_id = ? ORDER BY id', array($clientId)) as $m) {
        $out[] = array('id' => $m['login_id'], 'name' => $m['name'], 'phone' => $m['phone'], 'role' => $m['role'], 'pw' => '', 'temp' => (bool) $m['must_change'], 'status' => $m['status'] === 'Active' ? 'active' : 'off',
            'created' => strtotime($m['created_at']) * 1000, 'last' => $m['last_login_at'] ? strtotime($m['last_login_at']) * 1000 : 0);
    }
    return $out;
}

/* ---------- Material Mart on the Box Units engine ---------- */

function mart_states()
{
    return array('received' => 'Received', 'quoted' => 'Price confirmed', 'confirmed' => 'Confirmed', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled');
}

/** The catalogue (selling rates only), the client's list and the client's material orders, in the shape of the engine. */
function portal_engine_mart($clientId)
{
    $items = array();
    $optOf = array();
    foreach (lib_items('AND i.show_mart = 1') as $it) {
        $labels = array();
        $pr = array();
        foreach ($it['opts'] as $o) {
            $s = lib_sell($o, $it['markup']);
            $labels[] = $o['label'];
            $pr[$o['label']] = (float) $s[0];
            $optOf[(int) $o['id']] = array('L' . (int) $it['id'], $o['label']);
        }
        if (!$labels) {
            continue;
        }
        $items[] = array('id' => 'L' . (int) $it['id'], 'cat' => $it['cat'], 'brand' => $it['brand'], 'name' => $it['name'], 'opts' => implode(', ', $labels), 'labels' => $labels, 'unit' => $it['unit'],
            'spec' => (string) $it['spec'], 'col' => (string) $it['swatch'], 'cols' => (string) $it['colours'], 'price' => '', 'pr' => (object) $pr, 'img' => '', 'on' => true);
    }
    $cart = array();
    foreach (rows('SELECT option_id, colour, qty FROM mart_cart WHERE client_id = ? ORDER BY option_id', array($clientId)) as $c) {
        if (isset($optOf[(int) $c['option_id']])) {
            $cart[] = array('id' => $optOf[(int) $c['option_id']][0], 'opt' => $optOf[(int) $c['option_id']][1], 'col' => $c['colour'], 'qty' => (int) $c['qty']);
        }
    }
    $orders = array();
    foreach (rows('SELECT * FROM mart_orders WHERE client_id = ? ORDER BY id DESC LIMIT 60', array($clientId)) as $o) {
        $lines = array();
        foreach (rows('SELECT * FROM mart_order_lines WHERE order_id = ? ORDER BY id', array($o['id'])) as $l) {
            $lines[] = array('id' => 'L' . (int) $l['item_id'], 'cat' => $l['cat'], 'brand' => $l['brand'], 'name' => $l['name'], 'opt' => $l['opt'] . ($l['colour'] !== '' ? ' · ' . $l['colour'] : ''), 'th' => $l['opt'], 'col' => $l['colour'], 'unit' => $l['unit'], 'qty' => (int) $l['qty'], 'price' => (float) $l['price']);
        }
        $orders[] = array('no' => $o['order_no'], 'at' => strtotime($o['created_at']) * 1000, 'items' => $lines, 'sub' => (float) $o['sub'], 'gst' => (float) $o['gst'], 'total' => $o['open_price'] ? 0 : (float) $o['total'],
            'quote' => $o['quote'] !== null ? (float) $o['quote'] : 0, 'status' => $o['status'], 'note' => $o['note'], 'reply' => $o['reply'], 'hist' => array());
    }
    return array('items' => $items, 'cart' => $cart, 'orders' => $orders);
}

/** The lines of a list sent by the browser ([{id:'L12', opt:'18 mm', qty:3}]) as catalogue rows with today's selling rate. Unknown or hidden items are left out. */
function mart_lines($in)
{
    $out = array();
    foreach (is_array($in) ? array_slice($in, 0, 80) : array() as $c) {
        if (!is_array($c) || !isset($c['id'], $c['opt']) || !preg_match('/^L(\d+)$/', (string) $c['id'], $m)) {
            continue;
        }
        $o = row('SELECT o.*, i.cat, i.brand, i.name, i.unit, i.mart_markup, i.colours FROM lib_item_options o JOIN lib_items i ON i.id = o.item_id WHERE o.item_id = ? AND o.label = ? AND i.show_mart = 1', array((int) $m[1], (string) $c['opt']));
        if (!$o) {
            continue;
        }
        $s = lib_sell($o, lib_mart_markup($o));
        $qty = max(1, min(9999, (int) (isset($c['qty']) ? $c['qty'] : 1)));
        // the colour must be one of the item's own colours
        $col = isset($c['col']) ? trim((string) $c['col']) : '';
        if ($col !== '' && !in_array($col, array_map('trim', explode(',', (string) $o['colours'])), true)) {
            $col = '';
        }
        $k = (int) $o['id'] . '|' . $col;
        if (isset($out[$k])) {
            $out[$k]['qty'] = min(9999, $out[$k]['qty'] + $qty);
        } else {
            $out[$k] = array('colour' => $col, 'item_id' => (int) $o['item_id'], 'option_id' => (int) $o['id'], 'cat' => $o['cat'], 'brand' => $o['brand'], 'name' => $o['name'], 'opt' => $o['label'], 'unit' => $o['unit'], 'qty' => $qty, 'price' => (float) $s[0]);
        }
    }
    return array_values($out);
}

/* ---------- enquiries from the public site ---------- */

/** What an enquiry can be about: the same list as the HTML. */
function enquiry_topics()
{
    return array('Box / units modules', 'Room planner', 'Cutlist Pro', 'Upload design', 'M2D project', 'Partnership', 'Other');
}

function enquiry_states()
{
    return array('new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed');
}
