<?php
/** Boxkart · Fixio · open a drawing or a progress photo of a work order (team only) */
require __DIR__ . '/includes/init.php';

fx_file_send(row('SELECT * FROM fx_files WHERE id = ?', array((int) get('id'))));
