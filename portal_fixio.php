<?php
/** B360 · client portal · Fixio now opens on the B360 page itself (portal_units.php?pg=fixio) */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
require_client();
redirect('portal_units.php?pg=fixio');
