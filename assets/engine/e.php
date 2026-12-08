<?php
/**
 * B360 · the engine page, served through PHP.
 *   ?raw=1  the engine as supplied, for the office screens: only for a signed-in office user.
 *   else    the client's copy: the cost tables inside are replaced by selling rates, so no cost rate, overhead or margin reaches a client, partner or visitor.
 * The file engine.html itself is closed to direct requests (see .htaccess here; on Nginx see README).
 */
define('B360_PUBLIC', true);
require __DIR__ . '/../../includes/init.php';

$raw = get('raw') === '1' && current_user();
if ($raw) {
    $file = __DIR__ . '/engine.html';
    $tag = 'r' . md5(filemtime($file) . '|' . filesize($file));
    $body = null;
} else {
    $r = engine_client_file();
    if (!$r) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        exit('The page could not be prepared. Please tell B360.');
    }
    list($file, $tag, $body) = $r;
    $tag = 'c' . $tag;
}
session_write_close();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-cache');
header('ETag: "' . $tag . '"');
header('X-Content-Type-Options: nosniff');
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH'], " \"W/") === $tag) {
    http_response_code(304);
    exit;
}
if ($body !== null) {
    echo $body;
} else {
    header('Content-Length: ' . filesize($file));
    readfile($file);
}
