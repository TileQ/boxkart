<?php
/**
 * B360 · configuration
 * Change the database values below to match your hosting (cPanel > MySQL Databases).
 */

// A file named config.local.php in this folder, if present, is read first and its values win.
// (Not required. Useful to keep a test computer's settings apart from the live ones.)
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// ---- Database ---------------------------------------------------------
// defined('DB_HOST') || define('DB_HOST', 'localhost');
// defined('DB_PORT') || define('DB_PORT', '3306');
// defined('DB_NAME') || define('DB_NAME', 'b360');
// defined('DB_USER') || define('DB_USER', 'root');
// defined('DB_PASS') || define('DB_PASS', '');

// ---- Database ---------------------------------------------------------
// defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
// defined('DB_PORT') || define('DB_PORT', getenv('DB_PORT') ?: '3306');
// defined('DB_NAME') || define('DB_NAME', getenv('DB_DATABASE') ?: 'b360');
// defined('DB_USER') || define('DB_USER', getenv('DB_USERNAME') ?: 'root');
// defined('DB_PASS') || define('DB_PASS', getenv('DB_PASSWORD') ?: '');


// ---- Database ---------------------------------------------------------
// Reads getenv(), then $_ENV / $_SERVER (php-fpm can hide variables from getenv()).
// Railway MySQL variables (MYSQLHOST etc.) are used when DB_* are not set.
if (!function_exists('b360_env')) {
    function b360_env()
    {
        foreach (func_get_args() as $k) {
            $v = getenv($k);
            if ($v === false || $v === '') {
                $v = isset($_ENV[$k]) ? $_ENV[$k] : (isset($_SERVER[$k]) ? $_SERVER[$k] : false);
            }
            if ($v !== false && $v !== '' && is_string($v)) {
                return $v;
            }
        }
        return null;
    }
}

defined('DB_HOST') || define('DB_HOST', b360_env('DB_HOST', 'MYSQLHOST') ?: 'localhost');
defined('DB_PORT') || define('DB_PORT', b360_env('DB_PORT', 'MYSQLPORT') ?: '3306');
defined('DB_NAME') || define('DB_NAME', b360_env('DB_DATABASE', 'MYSQLDATABASE') ?: 'b360');
defined('DB_USER') || define('DB_USER', b360_env('DB_USERNAME', 'MYSQLUSER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', b360_env('DB_PASSWORD', 'MYSQLPASSWORD') ?: '');

// ---- Application ------------------------------------------------------
defined('APP_NAME') || define('APP_NAME', 'Boxkart');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'by Homik Industries');
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Asia/Kolkata');

// Show PHP errors on screen. Keep false on the live server.
defined('APP_DEBUG') || define('APP_DEBUG', false);

// Sign-in protection
defined('LOGIN_MAX_FAILS') || define('LOGIN_MAX_FAILS', 5);       // wrong passwords allowed in a row
defined('LOGIN_LOCK_MINUTES') || define('LOGIN_LOCK_MINUTES', 15);   // lock time after that
defined('SESSION_IDLE_MINUTES') || define('SESSION_IDLE_MINUTES', 120);

// Uploads (design files for quotations)
defined('UPLOAD_MAX_MB') || define('UPLOAD_MAX_MB', 10);

