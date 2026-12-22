<?php
/** Boxkart · Dispatch · the delivery note of one load (print) */
require __DIR__ . '/includes/init.php';

$l = row('SELECT l.*, o.order_no, o.title, o.site_address, o.client_id FROM order_loads l JOIN orders o ON o.id = l.order_id WHERE l.id = ?', array((int) get('id')));
if (!$l) {
    flash('err', 'That load was not found.');
    redirect('dispatch.php');
}
$c = row('SELECT * FROM jw_clients WHERE id = ?', array($l['client_id']));
if ($l['site_address'] !== '') {
    $c['address'] = $l['site_address'];
}
$out = array();
foreach (rows('SELECT * FROM order_pieces WHERE load_id = ? ORDER BY package_no, id', array($l['id'])) as $n => $p) {
    $out[] = array($n + 1, e($p['code']), e($p['description']), e($p['package_no'] !== '' ? $p['package_no'] : '—'));
}
$page = array('title' => $l['load_no'], 'crumb' => 'Production and delivery · Dispatch', 'active' => 'dispatch');
include __DIR__ . '/includes/header.php';
echo doc_bar('dispatch.php', '← Dispatch');
?>
<div class="doc">
  <?= doc_head('DELIVERY NOTE', array(array('Load no.', $l['load_no']), array('Dispatched on', d($l['dispatched_at'])))) ?>
  <?= doc_party('DELIVER TO', $c, array(array('Order', e($l['order_no'] . ($l['title'] !== '' ? ' · ' . $l['title'] : ''))), array('Vehicle', e($l['vehicle_no'])), array('Driver', e($l['driver'] !== '' ? $l['driver'] : '—')),
      array('Pieces', count($out)), array('Dispatched by', e($l['by_name'])), array('Note', e($l['note'] !== '' ? $l['note'] : '—')))) ?>
  <div class="sec">PIECES IN THIS LOAD</div>
  <?= tbl(array(array('t' => '#'), array('t' => 'Label'), array('t' => 'Piece'), array('t' => 'Package')), $out) ?>
  <?= doc_sign('Received in good condition') ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
