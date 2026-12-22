<?php
/** Boxkart · Customers · Public site: what visitors see before they log in (Material Mart, box prices, Material Mart rates) and the home page text. */
require __DIR__ . '/includes/init.php';

$groups = array(
    'MATERIAL MART' => array('see_mart_public' => array('On the home page', 'The Material Mart button in the home page menu and its public page for visitors.', 'Shown on the home page', 'Hidden from the home page'),
        'see_mart' => array('In the client login', 'Material Mart in the client\'s menu and links, and its pages for ordering materials.', 'Shown to clients', 'Hidden from clients')),
    'RATES ON THE PUBLIC SITE' => array('see_prices_public' => array('Box / unit prices on the home page', 'Starting prices in Box / units & prices and on the box cards, for visitors who have not logged in.', 'Shown to visitors', 'Hidden until login'),
        'see_mart_rates_public' => array('Material Mart rates', 'The rate for each brand, thickness and colour on the public Material Mart page.', 'Shown to visitors', 'Hidden until login')),
);
if (is_post()) {
    foreach ($groups as $items) {
        foreach ($items as $k => $it) {
            save_setting($k, post($k) === '1' ? '1' : '0');
        }
    }
    if (trim(post('site_headline')) !== '') {
        save_setting('site_headline', mb_substr(trim(post('site_headline')), 0, 120));
    }
    save_setting('site_intro', mb_substr(isset($_POST['site_intro']) ? trim((string) $_POST['site_intro']) : '', 0, 300));
    log_activity('Changed the public site settings');
    flash('ok', 'Saved. The public site shows this now.');
    redirect('public_site.php');
}
$page = array('title' => 'Public site', 'crumb' => 'Customers', 'active' => 'pubrates');
include __DIR__ . '/includes/header.php';
?>
<div class="panel formpanel">
  <?= panel_head('Public site', 'What visitors see before they log in: Material Mart on the home page, box prices and Material Mart rates.') ?>
  <form method="post"><?= csrf_field() ?>
<?php foreach ($groups as $title => $items): ?>
    <?= sec($title) ?>
<?php foreach ($items as $k => $it): $on = setting($k, strpos($k, 'see_mart') === 0 ? '0' : '1') === '1'; ?>
    <label style="display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--line);cursor:pointer"><input type="checkbox" name="<?= $k ?>" value="1"<?= $on ? ' checked' : '' ?> style="margin-top:3px">
      <span><b style="font-size:15px"><?= e($it[0]) ?></b> <?= $on ? pill($it[2], 'green') : pill($it[3], 'red') ?><span class="sub" style="display:block"><?= e($it[1]) ?></span></span></label>
<?php endforeach; ?>
<?php if ($title === 'MATERIAL MART'): ?><p class="note" style="max-width:none">Your Material Mart catalogue, rates and material orders stay in the office either way.</p><?php else: ?><p class="note" style="max-width:none">Hidden rates show "Log in to see the rate" with Log in and Request a login buttons. Logged-in clients and the Boxkart team always see every rate.</p><?php endif; ?>
<?php endforeach; ?>
    <?= sec('PUBLIC HOME PAGE') ?>
    <div class="form"><?= f_input('site_headline', 'Headline', setting('site_headline'), array('maxlength' => 120, 'full' => 1)) ?><?= f_area('site_intro', 'Introduction', setting('site_intro'), array('maxlength' => 300, 'full' => 1, 'rows' => 3)) ?></div>
    <p class="note" style="margin-top:10px">The public site is at <a href="home.php" target="_blank" rel="noopener" style="color:var(--green-dark);font-weight:650">home.php</a>, the enquiry form at <a href="enquiry.php" target="_blank" rel="noopener" style="color:var(--green-dark);font-weight:650">enquiry.php</a> and the client login at <a href="portal_login.php" target="_blank" rel="noopener" style="color:var(--green-dark);font-weight:650">portal_login.php</a>.</p>
    <?= form_foot('Save', 'customers.php') ?>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
