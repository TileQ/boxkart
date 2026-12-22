<?php
/** Boxkart · company details: entered once, printed on every quotation, invoice, challan and GRN */
require __DIR__ . '/includes/init.php';

$fields = array(
    'company_name'    => array('Company name', 'text', 1),
    'company_legal'   => array('Legal name (on invoices)', 'text', 0),
    'company_gstin'   => array('GSTIN', 'text', 0),
    'company_phone'   => array('Phone', 'text', 0),
    'company_email'   => array('Email', 'email', 0),
    'company_address' => array('Office address', 'area', 0),
    'factory_address' => array('Factory address', 'area', 0),
    'company_web'     => array('Website', 'text', 0),
    'company_whatsapp'=> array('WhatsApp', 'text', 0),
    'company_hours'   => array('Support hours', 'text', 0),
    'company_bank'    => array('Bank account (printed on invoices)', 'text', 0),
    'company_ifsc'    => array('IFSC', 'text', 0),
    'company_upi'     => array('UPI ID', 'text', 0),
    'gst_pct'         => array('GST % on quotations and invoices', 'number', 1),
    'sheet_sft'       => array('Board size in sft (8 × 4 = 32)', 'number', 1),
    'cut_wastage_pct' => array('Cutlist wastage %', 'number', 1),
);

if (is_post()) {
    foreach ($fields as $k => $f) {
        $v = post($k);
        if ($f[1] === 'number') {
            $v = (string) max(0, num($v));
        }
        if ($k === 'company_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            flash('err', 'Check the email address.');
            redirect('company.php');
        }
        if ($f[2] && $v === '') {
            flash('err', $f[0] . ' cannot be empty.');
            redirect('company.php');
        }
        save_setting($k, $v);
    }
    log_activity('Company details saved');
    flash('ok', 'Company details saved.');
    redirect('company.php');
}

$page = array('title' => 'Company details', 'crumb' => 'Quotes and invoices', 'active' => 'company');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Company details', 'Entered once and used everywhere: every quotation, invoice, delivery challan and GRN prints these.') ?>
  <form method="post" action="company.php" style="margin-top:16px">
    <?= csrf_field() ?>
    <div class="form">
<?php foreach ($fields as $k => $f) {
    $o = array('required' => $f[2]);
    if ($f[1] === 'area') {
        echo f_area($k, $f[0], setting($k), array('full' => 1));
    } else {
        if ($f[1] === 'number') {
            $o['step'] = 'any';
            $o['min'] = 0;
        }
        $o['type'] = $f[1];
        echo f_input($k, $f[0], setting($k), $o);
    }
} ?>
    </div>
    <?= form_foot('Save details', 'leads.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
