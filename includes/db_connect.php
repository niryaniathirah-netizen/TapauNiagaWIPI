<?php
/*
 * db_connect.php - opens the PDO connection ($pdo) used by every page. Connected by Member 1.
 * Incoming data: database settings from includes/config.php (environment variables,
 *                config.local.php on the live server, or XAMPP defaults).
 * Table affected: none (only connects to the tapauniaga_db database).
 * Redirect: none. If the connection fails, the real error goes to the server error log and
 *           the visitor sees a short "try again later" message with HTTP 503, never the raw
 *           PDO error (which could reveal the host or user name).
 * Settings: exceptions on errors, rows as associative arrays, and real prepared statements
 *           (EMULATE_PREPARES off) so every ? placeholder is sent to MySQL separately from the SQL.
 *           The connection uses Malaysia time (+08:00), so order_date and CURDATE() ("today" on the
 *           vendor dashboard) are correct even when the hosting server's clock runs on UTC.
 */
$cfg = require __DIR__ . '/config.php';

try {
    $pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00'",
    ]);
} catch (PDOException $e) {
    error_log('TapauNiaga DB connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('TapauNiaga is temporarily unavailable. Please try again in a few minutes.');
}
unset($cfg);
