<?php
/** Boxkart · the address of the site itself: the team goes to its dashboard, a client to the portal, everyone else to the public page. */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
redirect(current_user() ? 'dashboard.php' : (portal_client() ? 'portal.php' : 'home.php'));
