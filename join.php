<?php
/** Boxkart · public website · ask for a client login */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

portal_head('Ask for a client login');
?>
<div class="narrow"><h2>Ask for a client login</h2><p class="lead">For interior designers, dealers, contractors and architects. We check your details and send you a Client ID, usually within one working day.</p>
  <form class="card1" method="post" action="public_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="join"><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="form"><?= f_input('firm', 'Firm', '', array('required' => 1, 'maxlength' => 150)) ?><?= f_input('contact', 'Your name', '', array('required' => 1, 'maxlength' => 100)) ?><?= f_input('phone', 'Mobile', '', array('required' => 1, 'maxlength' => 20, 'attr' => 'inputmode="tel" pattern="[0-9+ ]{8,15}"')) ?>
      <?= f_input('email', 'Email', '', array('type' => 'email', 'maxlength' => 120)) ?><?= f_select('trade', 'You are a', array('Designer', 'Dealer', 'Contractor', 'Architect', 'Homeowner'), 'Designer') ?><?= f_input('city', 'City', '', array('maxlength' => 80)) ?>
      <?= f_input('gstin', 'GSTIN (if you have one)', '', array('maxlength' => 20, 'full' => 1)) ?><?= f_input('note', 'Anything we should know', '', array('maxlength' => 300, 'full' => 1)) ?></div>
    <div class="mfoot"><a class="btn ghost" href="home.php">Cancel</a><button class="btn" type="submit">Send the request</button></div></form></div>
<?php portal_foot();
