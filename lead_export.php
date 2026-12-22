<?php
/** Boxkart · Job Work · Leads · export every lead to Excel (CSV), or download the import template */
require __DIR__ . '/includes/init.php';

$head = array('Lead No', 'Name', 'Phone', 'Company', 'Source', 'Work Type', 'Value', 'Stage', 'Owner', 'Next Follow-up', 'Remarks');
if (get('template')) {
    csv_download('lead-import-template.csv', $head, array(
        array('', 'Mr. Example', '9800000000', 'Example Interiors', 'Walk-in', 'Panel', '50000', 'New', '', date('Y-m-d', strtotime('+2 days')), 'New lead: leave Lead No empty'),
    ));
}
$data = array();
foreach (jw_leads() as $l) {
    $data[] = array($l['lead_no'], $l['name'], $l['phone'], $l['company'], $l['source'], $l['work'], (float) $l['val'], $l['stage'], $l['owner'], $l['next_followup'], $l['loss_reason']);
}
log_activity('Leads exported', '', count($data) . ' rows');
csv_download('leads-' . date('Ymd') . '.csv', $head, $data);
