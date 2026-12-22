<?php
/**
 * Boxkart · Settings › Data & backup › Rename records to Boxkart.
 * B360 is now Boxkart (HTML v223). The records already saved are moved the same way the HTML moves its own:
 * each B360- number becomes BK-, the name B360 in saved text becomes Boxkart, b-360.in becomes boxkart.co.
 * Passwords, uploaded files and pictures are not touched. Safe to run again: it writes only what still says B360.
 */
require __DIR__ . '/includes/init.php';
if ($USER['role'] !== 'super_admin') {
    flash('err', 'Only the super admin can rename the saved records.');
    redirect('dashboard.php');
}

function brand_fix($s)
{
    if (strpos($s, 'data:') === 0) {
        return $s;
    }
    $s = str_replace('B360 by Homik Industries', 'Boxkart', $s);
    $s = preg_replace('/B360-(?=[A-Z0-9])/', 'BK-', $s);
    $s = preg_replace('/B360-(?=[a-z$])/', 'Boxkart-', $s);
    $s = preg_replace('/B360(?![_A-Za-z0-9])/', 'Boxkart', $s);
    return str_replace(array('www.b-360.in', 'b-360.in'), array('www.boxkart.co', 'boxkart.co'), $s);
}

/** Walks every text column. $write = false only counts. Returns array(rows, per table, skipped notes). */
function brand_walk($write)
{
    $skipCol = array('password_hash', 'pin_hash', 'stored', 'design_file', 'path', 'token', 'csrf', 'swatch');
    $total = 0;
    $per = array();
    $notes = array();
    $cols = rows("SELECT table_name AS t, column_name AS c FROM information_schema.columns
                  WHERE table_schema = DATABASE() AND data_type IN ('char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'json')
                  ORDER BY table_name, ordinal_position");
    $pks = array();
    foreach (rows("SELECT table_name AS t, column_name AS c FROM information_schema.key_column_usage
                   WHERE table_schema = DATABASE() AND constraint_name = 'PRIMARY' ORDER BY table_name, ordinal_position") as $r) {
        $pks[$r['t']][] = $r['c'];
    }
    foreach ($cols as $col) {
        $t = $col['t'];
        $c = $col['c'];
        if (in_array($c, $skipCol, true) || !preg_match('/^[A-Za-z0-9_]+$/', $t . $c)) {
            continue;
        }
        $hit = (int) val("SELECT COUNT(*) FROM `$t` WHERE `$c` LIKE BINARY '%B360%' OR `$c` LIKE '%b-360.in%'");
        if (!$hit) {
            continue;
        }
        if (empty($pks[$t])) {
            $notes[] = "$t.$c: $hit rows left as they are (the table has no key)";
            continue;
        }
        $pk = $pks[$t];
        $sel = '`' . implode('`, `', $pk) . '`';
        $where = implode(' AND ', array_map(function ($k) {
            return "`$k` = ?";
        }, $pk));
        $n = 0;
        foreach (rows("SELECT $sel, `$c` AS __v FROM `$t` WHERE `$c` LIKE BINARY '%B360%' OR `$c` LIKE '%b-360.in%'") as $r) {
            $new = brand_fix((string) $r['__v']);
            if ($new === (string) $r['__v']) {
                continue;
            }
            if ($write) {
                $par = array($new);
                foreach ($pk as $k) {
                    $par[] = $r[$k];
                }
                try {
                    q("UPDATE `$t` SET `$c` = ? WHERE $where", $par);
                } catch (Exception $e) {
                    $notes[] = "$t.$c: one row kept its old value (" . mb_substr($e->getMessage(), 0, 90) . ')';
                    continue;
                }
            }
            $n++;
        }
        if ($n) {
            $per["$t.$c"] = $n;
            $total += $n;
        }
    }
    return array($total, $per, $notes);
}

if (is_post()) {
    csrf_check();
    @set_time_limit(300);
    list($n, $per, $notes) = brand_walk(true);
    q("INSERT INTO settings (skey, svalue) VALUES ('brand_moved_at', ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)", array(date('Y-m-d H:i:s')));
    log_activity('Renamed saved records to Boxkart', '', $n . ' values in ' . count($per) . ' columns');
    $_SESSION['brand_move_report'] = array($n, $per, $notes);
    flash('ok', $n . ' saved values renamed to Boxkart.');
    redirect('brand_move.php');
}

list($n, $per, $notes) = brand_walk(false);
$done = isset($_SESSION['brand_move_report']) ? $_SESSION['brand_move_report'] : null;
unset($_SESSION['brand_move_report']);
$page = array('title' => 'Rename records to Boxkart', 'active' => 'brandmove');
require __DIR__ . '/includes/header.php';
?>
<div class="callout"><b>B360 is now Boxkart.</b> New estimation, quotation and enquiry numbers already start with <span class="mono">BK-</span>. This page moves the records saved earlier the same way, and new client logins after it: every <span class="mono">B360-</span> number becomes <span class="mono">BK-</span> (orders, estimations, quotations, enquiries, client logins), the name B360 in saved text becomes Boxkart, and b-360.in becomes boxkart.co. Passwords, uploaded files and pictures are not touched. A client who types the old <span class="mono">B360-</span> ID still gets in.</div>
<?php if ($done): ?>
<div class="callout"><b><?= (int) $done[0] ?> values renamed.</b><?php foreach ($done[1] as $k => $v): ?> <span class="mono"><?= e($k) ?></span> <?= (int) $v ?> ·<?php endforeach; ?><?php foreach ($done[2] as $x): ?><br><?= e($x) ?><?php endforeach; ?></div>
<?php endif; ?>
<div class="card" style="padding:18px">
<?php if ($n): ?>
  <p><b><?= (int) $n ?></b> saved values still say B360.</p>
  <table class="tbl"><thead><tr><th>Where</th><th class="num">Values</th></tr></thead><tbody>
<?php foreach ($per as $k => $v): ?>
    <tr><td class="mono"><?= e($k) ?></td><td class="num"><?= (int) $v ?></td></tr>
<?php endforeach; ?>
  </tbody></table>
<?php foreach ($notes as $x): ?><p class="note"><?= e($x) ?></p><?php endforeach; ?>
  <p class="note">Take a database backup first. This cannot be undone from here, and numbers on documents already sent to clients will read BK- from now on.</p>
  <form method="post" onsubmit="return confirm('Rename <?= (int) $n ?> saved values to Boxkart? Take a database backup first.');"><?= csrf_field() ?><button class="btn" type="submit">Rename the saved records to Boxkart</button></form>
<?php else: ?>
  <p><b>Nothing left to rename.</b> Every saved record already says Boxkart<?= ($at = setting('brand_moved_at', '')) ? ' (last run ' . e($at) . ')' : '' ?>.</p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
