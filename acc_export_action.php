<?php
/** Boxkart · Accountant export · save the ledger names used in the Tally files */
require __DIR__ . '/includes/init.php';
csrf_check();
if (is_post()) {
    $in = isset($_POST['c']) && is_array($_POST['c']) ? $_POST['c'] : array();
    $c = array();
    foreach (tl_def() as $k => $v) {
        $c[$k] = isset($in[$k]) ? mb_substr(trim(preg_replace('/[\x00-\x1F<>]/', '', (string) $in[$k])), 0, 60) : $v;
    }
    save_setting('tl_cfg', json_encode($c));
    log_activity('Tally ledger names changed', 'Accountant export');
    flash('ok', 'Ledger names saved.');
}
redirect('acc_export.php');
