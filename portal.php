<?php
/** Boxkart · client portal · the dashboard is the HTML's own page (portal_units.php?pg=dashboard); this address stays for old links */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$C = require_client();
redirect($C['role'] === 'site' ? 'portal_units.php?pg=track' : 'portal_units.php?pg=dashboard');
