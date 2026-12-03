<?php
/*
 * config.php - database settings for db_connect.php.
 * Incoming data: none from the browser. Values are read, in this order:
 *   1. environment variables DB_HOST, DB_NAME, DB_USER, DB_PASS (set on the hosting panel, if it supports them)
 *   2. includes/config.local.php (a copy of config.local.example.php holding the real hosting login;
 *      it is never shown to visitors because includes/.htaccess blocks this folder)
 *   3. the XAMPP defaults below (localhost / root / no password)
 * Table affected: none.  Redirect: none.  Returns an array; nothing is printed.
 */
$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

return [
    'host' => getenv('DB_HOST') ?: ($local['host'] ?? 'localhost'),
    'name' => getenv('DB_NAME') ?: ($local['name'] ?? 'tapauniaga_db'),
    'user' => getenv('DB_USER') ?: ($local['user'] ?? 'root'),
    'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($local['pass'] ?? ''),
];
