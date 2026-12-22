<?php
/**
 * Boxkart · Quotes and invoices · every save for the settings pages
 *   tpl_add | tpl_save | tpl_del       templates
 *   term_add | term_save | term_del    payment terms
 *   disc_add | disc_save | disc_del    discounts        maxdisc   the highest discount allowed
 *   tax                                tax and GST      numbering document numbering
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('com_quotations.php');
}
$do = post('do');
$id = (int) post('id');

// ---------- templates ----------
if ($do === 'tpl_add') {
    $kind = post('kind') === 'i' ? 'i' : 'q';
    insert('com_templates', array('kind' => $kind, 'name' => 'New template', 'is_default' => 0, 'intro' => '', 'terms' => '', 'notes' => ''));
    flash('ok', 'Template added. Give it a name and its wording.');
    redirect('com_templates.php?kind=' . $kind);
}
if ($do === 'tpl_save' || $do === 'tpl_del') {
    $t = row('SELECT * FROM com_templates WHERE id = ?', array($id));
    if (!$t) {
        redirect('com_templates.php');
    }
    $back = 'com_templates.php?kind=' . $t['kind'];
    if ($do === 'tpl_del') {
        if (val('SELECT COUNT(*) FROM com_templates WHERE kind = ?', array($t['kind'])) <= 1) {
            flash('err', 'Keep at least one template.');
            redirect($back);
        }
        q('DELETE FROM com_templates WHERE id = ?', array($id));
        if (!val('SELECT COUNT(*) FROM com_templates WHERE kind = ? AND is_default = 1', array($t['kind']))) {
            q('UPDATE com_templates SET is_default = 1 WHERE kind = ? ORDER BY id LIMIT 1', array($t['kind']));
        }
        flash('ok', 'Template deleted.');
        redirect($back);
    }
    $name = mb_substr(post('name'), 0, 60);
    if ($name === '') {
        flash('err', 'Give the template a name.');
        redirect($back);
    }
    update('com_templates', array('name' => $name, 'intro' => mb_substr(post('intro'), 0, 300), 'terms' => mb_substr(isset($_POST['terms']) ? trim((string) $_POST['terms']) : '', 0, 2000), 'notes' => mb_substr(post('notes'), 0, 600)), 'id = ?', array($id));
    if (post('is_default') === '1') {
        q('UPDATE com_templates SET is_default = (id = ?) WHERE kind = ?', array($id, $t['kind']));
    }
    log_activity('Changed template', $name);
    flash('ok', $name . ' saved.');
    redirect($back);
}

// ---------- payment terms ----------
if ($do === 'term_add') {
    insert('com_terms', array('name' => 'New terms', 'wording' => '', 'adv_pct' => 0));
    flash('ok', 'Payment terms added. Give them a name and wording.');
    redirect('com_terms.php');
}
if ($do === 'term_save') {
    $name = mb_substr(post('name'), 0, 80);
    if ($name === '') {
        flash('err', 'Give it a name.');
    } elseif (val('SELECT COUNT(*) FROM com_terms WHERE name = ? AND id <> ?', array($name, $id))) {
        flash('err', 'Payment terms named "' . $name . '" already exist.');
    } else {
        update('com_terms', array('name' => $name, 'adv_pct' => min(100, max(0, num(post('adv_pct')))), 'wording' => mb_substr(post('wording'), 0, 600)), 'id = ?', array($id));
        log_activity('Changed payment terms', $name);
        flash('ok', $name . ' saved.');
    }
    redirect('com_terms.php');
}
if ($do === 'term_del') {
    if (val('SELECT COUNT(*) FROM com_terms') <= 1) {
        flash('err', 'Keep at least one.');
    } else {
        q('DELETE FROM com_terms WHERE id = ?', array($id));
        flash('ok', 'Deleted. Documents already made keep the terms they were made with.');
    }
    redirect('com_terms.php');
}

// ---------- discounts ----------
if ($do === 'disc_add') {
    insert('com_discounts', array('name' => 'New discount ' . date('His'), 'dtype' => 'pct', 'value' => 0));
    flash('ok', 'Discount added. Give it a name and a value.');
    redirect('com_discounts.php');
}
if ($do === 'disc_save') {
    $name = mb_substr(post('name'), 0, 80);
    $type = post('dtype') === 'flat' ? 'flat' : 'pct';
    $v = max(0, num(post('value')));
    $max = (float) setting('com_max_disc', 15);
    if ($name === '') {
        flash('err', 'Give it a name.');
    } elseif (val('SELECT COUNT(*) FROM com_discounts WHERE name = ? AND id <> ?', array($name, $id))) {
        flash('err', 'A discount named "' . $name . '" already exists.');
    } elseif ($type === 'pct' && $v > $max) {
        flash('err', 'Above the ' . qty($max) . '% limit.');
    } else {
        update('com_discounts', array('name' => $name, 'dtype' => $type, 'value' => $v), 'id = ?', array($id));
        log_activity('Changed discount', $name);
        flash('ok', $name . ' saved.');
    }
    redirect('com_discounts.php');
}
if ($do === 'disc_del') {
    if (val('SELECT COUNT(*) FROM com_discounts') <= 1) {
        flash('err', 'Keep at least one.');
    } else {
        q('DELETE FROM com_discounts WHERE id = ?', array($id));
        flash('ok', 'Deleted.');
    }
    redirect('com_discounts.php');
}
if ($do === 'maxdisc') {
    $m = min(100, max(0, num(post('max'))));
    save_setting('com_max_disc', (string) $m);
    flash('ok', 'Discounts are limited to ' . qty($m) . '%.');
    redirect('com_discounts.php');
}

// ---------- tax ----------
if ($do === 'tax') {
    $code = post('code');
    $gst = (int) post('gst');
    if (!preg_match('/^\d{2}$/', $code)) {
        flash('err', 'The state code is two digits, like 33 for Tamil Nadu.');
        redirect('com_tax.php');
    }
    save_setting('com_gst', (string) (in_array($gst, com_gst_rates(), true) ? $gst : 18));
    save_setting('com_state', post('state') !== '' ? mb_substr(post('state'), 0, 40) : 'Tamil Nadu');
    save_setting('com_state_code', $code);
    save_setting('com_valid_days', (string) max(1, (int) post('valid')));
    save_setting('com_due_days', (string) max(0, (int) post('due')));
    foreach (com_line_types() as $k => $_) {
        save_setting('com_hsn_' . $k, mb_substr(post('hsn_' . $k), 0, 12));
    }
    log_activity('Changed tax settings', 'GST', $gst . '%');
    flash('ok', 'Tax and GST settings saved.');
    redirect('com_tax.php');
}

// ---------- numbering ----------
if ($do === 'numbering') {
    $qn = (int) post('qn');
    $in = (int) post('in');
    $pad = (int) post('pad');
    if ($qn < 1 || $in < 1 || $pad < 1 || $pad > 8) {
        flash('err', 'Numbers start at 1; digits are 1 to 8.');
        redirect('com_numbering.php');
    }
    // never go back to a number that is already on a document
    $clash = function ($kind, $next) {
        return val('SELECT COUNT(*) FROM com_docs WHERE kind = ? AND doc_no IS NOT NULL', array($kind)) && $next < (int) setting($kind === 'q' ? 'com_q_next' : 'com_i_next', 1);
    };
    if ($clash('q', $qn) || $clash('i', $in)) {
        flash('warn', 'The next number was moved back. If a document already has that number, saving the next one will be refused; raise the number if that happens.');
    }
    save_setting('com_q_prefix', mb_substr(post('qp'), 0, 20));
    save_setting('com_i_prefix', mb_substr(post('ip'), 0, 20));
    save_setting('com_q_next', (string) $qn);
    save_setting('com_i_next', (string) $in);
    save_setting('com_pad', (string) $pad);
    save_setting('com_fy', post('fy') === '1' ? '1' : '0');
    log_activity('Changed document numbering', post('qp') . ' / ' . post('ip'));
    flash('ok', 'Numbering saved.');
    redirect('com_numbering.php');
}
redirect('com_quotations.php');
