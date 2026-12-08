<?php
/** B360 · client portal · the Fixio booking form is on the B360 page itself */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';
require_client();
redirect('portal_units.php?pg=fixio&tab=book');
