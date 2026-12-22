<?php
/**
 * Boxkart · Job Work · Leads · bulk import from Excel
 * Paste the rows (or choose the CSV file), check the preview, then apply. Nothing is saved before Apply.
 * The same rules as the screen: no moving backwards, no jump to Won or Lost, work type must be in the master.
 */
require __DIR__ . '/includes/init.php';

$HMAP = array('leadno' => 'id', 'leadnumber' => 'id', 'id' => 'id', 'name' => 'name', 'contactname' => 'name', 'leadname' => 'name', 'phone' => 'ph', 'mobile' => 'ph', 'phonenumber' => 'ph',
    'company' => 'co', 'companyname' => 'co', 'source' => 'src', 'worktype' => 'work', 'work' => 'work', 'value' => 'val', 'estvalue' => 'val', 'estimatedvalue' => 'val', 'amount' => 'val',
    'stage' => 'stage', 'status' => 'stage', 'owner' => 'owner', 'assignedto' => 'owner', 'nextfollowup' => 'next', 'followup' => 'next', 'followupdate' => 'next', 'remarks' => 'rem', 'note' => 'rem', 'notes' => 'rem');

/** Read the pasted text and decide, row by row, what would happen. */
function import_read($txt, $HMAP)
{
    $txt = trim(str_replace("\xEF\xBB\xBF", '', $txt));
    if ($txt === '') {
        return array('error' => 'Nothing pasted yet.');
    }
    $lines = preg_split('/\r\n|\r|\n/', $txt);
    $lines = array_values(array_filter($lines, function ($x) {
        return trim($x) !== '';
    }));
    $delim = strpos($lines[0], "\t") !== false ? "\t" : ',';
    $cols = array();
    foreach (str_getcsv($lines[0], $delim) as $h) {
        $k = preg_replace('/[^a-z]/', '', strtolower($h));
        $cols[] = isset($HMAP[$k]) ? $HMAP[$k] : null;
    }
    if (!in_array('ph', $cols, true) && !in_array('id', $cols, true)) {
        return array('error' => 'Header row not recognised. It needs at least a Lead No or Phone column — download the template to see the expected columns.');
    }
    $stages = jw_lead_stages();
    $works = rows('SELECT id, name, is_active FROM jw_work_types');
    $owners = pairs("SELECT name, id FROM jw_people WHERE role = 'owner' AND is_active = 1");
    $sources = pairs('SELECT name, id FROM jw_lead_sources');
    $out = array();
    foreach (array_slice($lines, 1) as $n => $ln) {
        $cells = str_getcsv($ln, $delim);
        $r = array();
        foreach ($cols as $i => $c) {
            if ($c) {
                $r[$c] = isset($cells[$i]) ? trim($cells[$i]) : '';
            }
        }
        $g = function ($k) use ($r) {
            return isset($r[$k]) ? $r[$k] : '';
        };
        $rw = array('n' => $n + 2, 'raw' => $r, 'errs' => array(), 'warn' => array(), 'changes' => array(), 'set' => array());
        $phone = preg_replace('/\s+/', '', $g('ph'));
        $hit = null;
        if ($g('id') !== '') {
            $x = jw_leads('AND l.lead_no = ?', array($g('id')));
            $hit = $x ? $x[0] : null;
        }
        if (!$hit && $phone !== '') {
            $x = jw_leads('AND l.phone = ?', array($phone));
            $hit = $x ? $x[0] : null;
        }
        $rw['target'] = $hit;
        $rw['action'] = $hit ? 'Update' : 'New';

        // stage
        if ($g('stage') !== '') {
            $st = jw_lead_stage_by_name($g('stage'));
            if (!$st) {
                $rw['errs'][] = 'Stage "' . $g('stage') . '" is not a defined stage';
            } elseif (jw_lead_closed($st['name'])) {
                $rw['errs'][] = $st['name'] . ' cannot be set by import — it needs a conversion or a loss reason';
            } else {
                $rw['set']['stage'] = $st;
                if ($hit) {
                    $from = (int) $hit['seq'];
                    $to = (int) $st['seq'];
                    if ($hit['closed']) {
                        $rw['errs'][] = 'Lead is closed (' . $hit['stage'] . ')';
                    } elseif ($to < $from) {
                        $rw['errs'][] = 'Cannot move backwards, ' . $hit['stage'] . ' → ' . $st['name'];
                    } elseif ($to - $from > 1) {
                        $rw['warn'][] = 'skips ' . ($to - $from - 1) . ' stage' . ($to - $from - 1 === 1 ? '' : 's');
                    }
                }
            }
        }
        // work type must exist in the master
        if ($g('work') !== '') {
            $w = null;
            foreach ($works as $x) {
                if (strcasecmp($x['name'], $g('work')) === 0) {
                    $w = $x;
                }
            }
            if (!$w) {
                $rw['errs'][] = 'Work type "' . $g('work') . '" is not in the work type master';
            } else {
                if (!$w['is_active']) {
                    $rw['warn'][] = 'work type is inactive';
                }
                $rw['set']['work'] = $w;
            }
        }
        // value
        if ($g('val') !== '') {
            $clean = preg_replace('/[,₹\s]/u', '', $g('val'));
            if (!is_numeric($clean)) {
                $rw['errs'][] = 'Value is not a number';
            } else {
                $rw['set']['val'] = (float) $clean;
            }
        }
        // owner
        if ($g('owner') !== '') {
            if (isset($owners[$g('owner')])) {
                $rw['set']['owner'] = array('id' => $owners[$g('owner')], 'name' => $g('owner'));
            } else {
                $rw['warn'][] = 'owner "' . $g('owner') . '" is not in the follow-up owners master — left unchanged';
            }
        }
        // source
        if ($g('src') !== '' && isset($sources[$g('src')])) {
            $rw['set']['src'] = $sources[$g('src')];
        }
        // follow-up date: yyyy-mm-dd or dd-mm-yyyy
        if ($g('next') !== '') {
            $dt = date_or_null($g('next'));
            if (!$dt && preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $g('next'), $m)) {
                $dt = date_or_null($m[3] . '-' . $m[2] . '-' . $m[1]);
            }
            if (!$dt) {
                $rw['errs'][] = 'Next follow-up "' . $g('next') . '" is not a date (use YYYY-MM-DD)';
            } else {
                $rw['set']['next'] = $dt;
            }
        }
        if (!$hit) {
            if ($g('name') === '' || $phone === '') {
                $rw['errs'][] = 'A new lead needs both name and phone';
            }
            if ($g('id') !== '') {
                $rw['warn'][] = 'lead number ' . $g('id') . ' not found — will be created as new';
            }
        } else {
            if (isset($rw['set']['stage']) && $rw['set']['stage']['name'] !== $hit['stage']) {
                $rw['changes'][] = 'Stage ' . $hit['stage'] . ' → ' . $rw['set']['stage']['name'];
            }
            if (isset($rw['set']['work']) && $rw['set']['work']['name'] !== $hit['work']) {
                $rw['changes'][] = 'Work ' . $hit['work'] . ' → ' . $rw['set']['work']['name'];
            }
            if (isset($rw['set']['owner']) && $rw['set']['owner']['name'] !== $hit['owner']) {
                $rw['changes'][] = 'Owner ' . $hit['owner'] . ' → ' . $rw['set']['owner']['name'];
            }
            if (isset($rw['set']['next']) && $rw['set']['next'] !== $hit['next_followup']) {
                $rw['changes'][] = 'Follow-up → ' . d($rw['set']['next']);
            }
            if (isset($rw['set']['val']) && abs($rw['set']['val'] - (float) $hit['est_value']) > 0.004) {
                $rw['changes'][] = 'Value → ' . money($rw['set']['val']);
            }
            if (!$rw['changes']) {
                $rw['warn'][] = 'no change';
            }
        }
        $rw['phone'] = $phone;
        $out[] = $rw;
    }
    return array('rows' => $out);
}

$txt = '';
$res = null;
if (is_post()) {
    $txt = isset($_POST['data']) ? (string) $_POST['data'] : '';
    if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name']) && $_FILES['file']['size'] < 2 * 1024 * 1024) {
        $txt = file_get_contents($_FILES['file']['tmp_name']);
    }
    $res = import_read($txt, $HMAP);

    if (post('do') === 'apply' && empty($res['error'])) {
        $up = 0;
        $cr = 0;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $first = jw_lead_stage_by_name('New');
            $other = val("SELECT id FROM jw_work_types WHERE name = 'Others'");
            $imp_src = val("SELECT id FROM jw_lead_sources WHERE name = 'Import'");
            foreach ($res['rows'] as $rw) {
                if ($rw['errs']) {
                    continue;
                }
                $s = $rw['set'];
                $raw = $rw['raw'];
                $rem = isset($raw['rem']) ? $raw['rem'] : '';
                if ($rw['target']) {
                    if (!$rw['changes']) {
                        continue;
                    }
                    $l = $rw['target'];
                    $set = array();
                    $before = '';
                    if (isset($s['stage']) && $s['stage']['name'] !== $l['stage']) {
                        $set['stage_id'] = $s['stage']['id'];
                        $set['stage_since'] = today();
                        $before = $l['stage'] . ' → ' . $s['stage']['name'];
                    }
                    if (isset($s['work'])) {
                        $set['work_type_id'] = $s['work']['id'];
                    }
                    if (isset($s['owner'])) {
                        $set['owner_id'] = $s['owner']['id'];
                    }
                    if (isset($s['next'])) {
                        $set['next_followup'] = $s['next'];
                    }
                    if (isset($s['val'])) {
                        $set['est_value'] = $s['val'];
                    }
                    if (!empty($raw['co'])) {
                        $set['company'] = mb_substr($raw['co'], 0, 150);
                    }
                    if (!empty($raw['name'])) {
                        $set['name'] = mb_substr($raw['name'], 0, 100);
                    }
                    update('jw_leads', $set, 'id = ?', array($l['id']));
                    jw_lead_log($l['id'], 'Bulk update from Excel' . ($before ? ' — ' . $before : '') . ($rem !== '' ? ' · ' . $rem : ''));
                    $up++;
                } else {
                    $new = insert('jw_leads', array(
                        'lead_no'       => next_no('lead'),
                        'name'          => mb_substr($raw['name'], 0, 100),
                        'phone'         => mb_substr($rw['phone'], 0, 20),
                        'company'       => isset($raw['co']) ? mb_substr($raw['co'], 0, 150) : '',
                        'source_id'     => isset($s['src']) ? $s['src'] : $imp_src,
                        'work_type_id'  => isset($s['work']) ? $s['work']['id'] : $other,
                        'est_value'     => isset($s['val']) ? $s['val'] : 0,
                        'stage_id'      => isset($s['stage']) ? $s['stage']['id'] : $first['id'],
                        'stage_since'   => today(),
                        'owner_id'      => isset($s['owner']) ? $s['owner']['id'] : null,
                        'next_followup' => isset($s['next']) ? $s['next'] : null,
                        'created_by'    => $USER['id'],
                    ));
                    jw_lead_log($new, 'Created by bulk import' . ($rem !== '' ? ' — ' . $rem : ''));
                    $cr++;
                }
            }
            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        log_activity('Leads imported', '', $up . ' updated, ' . $cr . ' created');
        flash('ok', $up . ' lead' . ($up === 1 ? '' : 's') . ' updated · ' . $cr . ' created.');
        redirect('leads.php');
    }
}

$page = array('title' => 'Import leads', 'crumb' => 'Job Work Management · Leads', 'active' => 'leads');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Import leads', 'Copy the rows from Excel with the header row and paste them below, or choose the CSV file. Existing leads are matched by Lead No or Phone and updated; the others are created. Nothing is saved until you press Apply.',
      '<a class="btn ghost" href="lead_export.php?template=1">Download template</a><a class="btn ghost" href="leads.php">← All leads</a>') ?>
  <form method="post" action="lead_import.php" enctype="multipart/form-data" style="margin-top:16px">
    <?= csrf_field() ?>
    <div class="f full"><label>Rows from Excel (with the header row)</label>
      <textarea name="data" rows="8" style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px" placeholder="Lead No,Name,Phone,Company,Source,Work Type,Value,Stage,Owner,Next Follow-up,Remarks"><?= e($txt) ?></textarea></div>
    <div class="tools" style="margin-top:10px">
      <input type="file" name="file" accept=".csv,.txt">
      <button class="btn ghost" type="submit" name="do" value="preview">Check the rows</button>
<?php
$ready = 0;
if ($res && empty($res['error'])) {
    foreach ($res['rows'] as $rw) {
        if (!$rw['errs'] && !($rw['action'] === 'Update' && !$rw['changes'])) {
            $ready++;
        }
    }
}
if ($ready): ?>
      <button class="btn" type="submit" name="do" value="apply">Apply to <?= $ready ?> lead<?= $ready === 1 ? '' : 's' ?></button>
<?php endif; ?>
    </div>
  </form>

<?php if ($res && !empty($res['error'])): ?>
  <div class="flash err" style="margin-top:16px"><?= e($res['error']) ?></div>
<?php elseif ($res):
    $upd = $new = $same = $bad = 0;
    $out = array();
    foreach ($res['rows'] as $rw) {
        if ($rw['errs']) {
            $bad++;
            $state = pill('Rejected');
            $what = '<span style="color:#a83a36">' . e(implode(' · ', $rw['errs'])) . '</span>';
        } elseif ($rw['action'] === 'Update' && !$rw['changes']) {
            $same++;
            $state = pill('No change');
            $what = '—';
        } else {
            if ($rw['action'] === 'New') {
                $new++;
                $state = pill('Create');
                $what = 'New lead at stage ' . e(isset($rw['set']['stage']) ? $rw['set']['stage']['name'] : 'New');
            } else {
                $upd++;
                $state = pill('Update');
                $what = e(implode(' · ', $rw['changes']));
            }
            $w = array_diff($rw['warn'], array('no change'));
            if ($w) {
                $what .= ' <span style="color:#9a6a10">(' . e(implode(', ', $w)) . ')</span>';
            }
        }
        $who = ($rw['target'] ? $rw['target']['lead_no'] . ' · ' : '') . (!empty($rw['raw']['co']) ? $rw['raw']['co'] : (!empty($rw['raw']['name']) ? $rw['raw']['name'] : '—'));
        $out[] = array((int) $rw['n'], e($who), $state, $what);
    }
    echo sec('PREVIEW — NOTHING SAVED YET');
    echo stats(array(array('Rows read', count($res['rows'])), array('To update', $upd), array('To create', $new), array('Unchanged', $same), array('Rejected', $bad)));
    echo tbl(array(array('t' => 'Row'), array('t' => 'Lead'), array('t' => 'Action'), array('t' => 'What changes', 'w' => 1)), $out);
endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php';
