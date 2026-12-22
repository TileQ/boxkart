<?php
/** Boxkart · public site · the five ways to order with their texts and demos, for the home page and the way pages. Sets $tier, $show, $cats, $slides (only the ways that are switched on). */
$tier = box_default_tier();
$show = see('prices_public') || portal_client();
$cats = array();
foreach (box_cats() as $k => $c) {
    $n = (int) val("SELECT COUNT(*) FROM boxes WHERE cat = ? AND status = 'Live'", array($k));
    if ($n) {
        $from = val("SELECT MIN(p.sell) FROM box_prices p JOIN boxes b ON b.id = p.box_id WHERE b.cat = ? AND b.status = 'Live' AND p.tier = ? AND p.sell > 0", array($k, $tier));
        $cats[] = array($k, $c['name'], $n, $from, box_pic_key(val("SELECT code FROM boxes WHERE cat = ? AND status = 'Live' ORDER BY id LIMIT 1", array($k))));
    }
}
$__nb = (int) val("SELECT COUNT(*) FROM boxes WHERE status = 'Live'");
$__adv = (int) setting('order_advance_pct', 80);
// the five ways to order, as on the HTML site: text on the left, its auto-playing demo on the right
$slides = array(
    'room' => array('tour' => 'rooms', 'name' => 'Room planner', 'lab' => 'Room planner', 'h' => 'Draw the room. Fit the boxes wall by wall.',
        'p' => 'Enter the room with its doors and windows, then place base units, wall units and lofts. Every run, corner, opening and the ceiling height is checked to the millimetre.',
        'steps' => array(array('Draw the room', 'Its size, doors and windows.'), array('Fit the boxes', 'Base units, wall units and lofts.'), array('Check the fit', 'Each problem with its fix, or auto-fit.'), array('See it in 3D', 'Walk around the room before you order.'), array('Place the order', 'Approve the quotation and pay the advance.')),
        'cta' => 'Login to open the room planner'),
    'box' => array('tour' => 'box', 'name' => 'Box / units', 'lab' => 'Box / units modules and prices', 'h' => 'Every box and unit we make, with its price.',
        'p' => $__nb . ' modular units: kitchen, wardrobes, living and TV, study, bedroom, bathroom, pooja and utility, plus shutters and panels. The price follows the size and specification you choose.',
        'steps' => array(array('Pick a box', $__nb . ' models in ' . count($cats) . ' categories.'), array('Set the size', 'Standard, or custom to the millimetre.'), array('Choose the spec', 'Economy to Premium, or your own.'), array('Place the order', 'Send the quote to Boxkart and confirm it.')),
        'cta' => 'Login for full details', 'more' => array('catalogue.php', 'See all box / unit prices')),
    'cutlist' => array('tour' => 'cut', 'name' => 'Cutlist Pro', 'lab' => 'Cutlist Pro', 'h' => 'Send your cutlist. We cut, edge-band and deliver.',
        'p' => 'Upload your cutlist or type it in. Boxkart sorts the panels by material, plans the sheets, prices the boards, cutting and edge band, and sends the quotation for you to approve.',
        'steps' => array(array('Send your cutlist', 'Upload CSV or Excel, or type it.'), array('Materials sorted', 'Each board matched to a Boxkart board.'), array('Quotation', 'Sheets, cutting, edge band, delivery.'), array('Place the order', 'Approve the quotation; we cut, edge-band and deliver.')),
        'cta' => 'Login to open Cutlist Pro'),
    'drawing' => array('tour' => 'design', 'name' => 'Upload design', 'lab' => 'Upload design', 'h' => 'Send your drawings. Boxkart prepares the quote.',
        'p' => 'Upload your design with the sizes you know. The Boxkart estimator breaks it into boxes, panels and other modular parts and sends you a priced quote. Nothing is charged for the quote.',
        'steps' => array(array('Send the drawings', 'PDF, DWG, DXF, SketchUp or images.'), array('Boxkart estimates', 'Every box worked out from your drawing.'), array('Review the quote', 'Approve it or ask for changes.'), array('Place the order', 'Pay the ' . $__adv . '% advance to start.')),
        'cta' => 'Login to upload a design'),
    'm2d' => array('tour' => 'm2d', 'name' => 'M2D Project', 'lab' => 'M2D · measurement to delivery', 'h' => 'Give us the site. We measure, make and deliver.',
        'p' => 'Boxkart visits the site, measures every wall, prepares the quote and delivers the boxes.',
        'steps' => array(array('Book the visit', 'We fix the day with you.'), array('Boxkart measures', 'Every wall, opening and service point.'), array('Quote and plans', 'Approve it or ask for changes.'), array('Place the order', 'Approve, pay the advance; track it to your site.')),
        'cta' => 'Login to start an M2D project'),
);
foreach (array_keys($slides) as $k) {
    if (!see('ch_' . $k)) {
        unset($slides[$k]);
    }
}
