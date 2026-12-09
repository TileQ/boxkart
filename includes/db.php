<?php
/**
 * B360 · database access (PDO, prepared statements only)
 */

if (!defined('APP_NAME')) {
    http_response_code(403);
    exit('No direct access.');
}
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ));
            $pdo->exec("SET time_zone = '+05:30'");
        } catch (PDOException $e) {
            http_response_code(500);
            // Server-side diagnostics only (goes to the PHP error log / Railway logs). No secrets.
            $diag = 'B360 DB connect FAILED'
                . ' | host_set=' . (DB_HOST !== 'localhost' ? 'yes' : 'default')
                . ' | port=' . DB_PORT
                . ' | name_set=' . (DB_NAME !== '' ? 'yes' : 'no') . ' name=' . DB_NAME
                . ' | user_set=' . (DB_USER !== '' ? 'yes' : 'no')
                . ' | pass_set=' . (DB_PASS !== '' ? 'yes' : 'no')
                . ' | pdo_mysql=' . (extension_loaded('pdo_mysql') ? 'yes' : 'NO')
                . ' | code=' . $e->getCode()
                . ' | msg=' . str_replace(array(DB_PASS, DB_HOST), array('***', '[host]'), $e->getMessage());
            error_log($diag);
            $msg = APP_DEBUG ? htmlspecialchars($e->getMessage()) : 'Check the database name, user and password in config/config.php, and that database/b360.sql has been imported.';
            exit('<div style="font-family:sans-serif;max-width:560px;margin:80px auto;padding:24px;border:1px solid #f0c0be;background:#fdeeed;border-radius:10px;color:#a83a36"><b>B360 cannot reach its database.</b><br><br>' . $msg . '</div>');
        }
    }
    return $pdo;
}

/** Run a statement and return it. */
function q($sql, $params = array())
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** All rows. */
function rows($sql, $params = array())
{
    return q($sql, $params)->fetchAll();
}

/** First row, or null. */
function row($sql, $params = array())
{
    $r = q($sql, $params)->fetch();
    return $r ? $r : null;
}

/** First column of the first row, or null. */
function val($sql, $params = array())
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Insert one row from an array of column => value. Returns the new id. */
function insert($table, $data)
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}

/** Update rows from an array of column => value. */
function update($table, $data, $where, $whereParams = array())
{
    $set = array();
    foreach (array_keys($data) as $c) {
        $set[] = '`' . $c . '` = ?';
    }
    $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $set) . ' WHERE ' . $where;
    return q($sql, array_merge(array_values($data), $whereParams))->rowCount();
}

/** A list as value => label for select boxes. */
function pairs($sql, $params = array())
{
    $out = array();
    foreach (q($sql, $params)->fetchAll(PDO::FETCH_NUM) as $r) {
        $out[$r[0]] = $r[1];
    }
    return $out;
}

/**
 * The next document number of a series (lead, client, quotation, job, grn, dc, receipt, invoice ...).
 * Safe when two people save at the same moment: the counter row is locked while it is read.
 */
function next_no($name)
{
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) {
        $pdo->beginTransaction();
    }
    $c = row('SELECT * FROM counters WHERE name = ? FOR UPDATE', array($name));
    if (!$c) {
        if ($own) {
            $pdo->rollBack();
        }
        throw new RuntimeException('Unknown document series: ' . $name);
    }
    q('UPDATE counters SET next_no = next_no + 1 WHERE name = ?', array($name));
    if ($own) {
        $pdo->commit();
    }
    $no = str_pad((string) $c['next_no'], (int) $c['pad'], '0', STR_PAD_LEFT);
    return $c['prefix'] . ($c['use_yymm'] ? date('ym') : '') . $no;
}
