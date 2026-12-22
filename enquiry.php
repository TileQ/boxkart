<?php
/** Boxkart · public website · Talk to us: an enquiry the team calls back */
define('B360_PUBLIC', true);
require __DIR__ . '/includes/init.php';

$topic = in_array(get('topic'), enquiry_topics(), true) ? get('topic') : enquiry_topics()[0];
portal_head('Talk to us');
?>
<div class="narrow"><h2>Talk to us</h2><p class="lead">Tell us what you need. The Boxkart team calls you back, usually within one working day.</p>
  <form class="card1" method="post" action="public_action.php"><?= csrf_field() ?><input type="hidden" name="do" value="enquiry"><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="form"><?= f_input('name', 'Your name', '', array('required' => 1, 'maxlength' => 100)) ?><?= f_input('phone', 'Mobile', '', array('required' => 1, 'maxlength' => 15, 'attr' => 'inputmode="tel" pattern="[0-9+ ]{10,15}"')) ?>
      <?= f_input('email', 'Email (optional)', '', array('type' => 'email', 'maxlength' => 120)) ?><?= f_input('city', 'City', '', array('required' => 1, 'maxlength' => 80)) ?>
      <?= f_select('topic', 'About', enquiry_topics(), $topic) ?><?= f_input('msg', 'Message (optional)', '', array('maxlength' => 600, 'full' => 1)) ?></div>
    <div class="mfoot"><a class="btn ghost" href="home.php">Cancel</a><button class="btn" type="submit">Send the enquiry</button></div></form></div>
<?php portal_foot();
