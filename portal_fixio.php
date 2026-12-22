<?php
/** Boxkart · client portal · Fixio now opens on the Boxkart page itself (portal_units.php?pg=fixio) */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
require_client();
redirect('portal_units.php?pg=fixio');
