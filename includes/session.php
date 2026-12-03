<?php
/*
 * session.php - starts the PHP session with safer cookie settings. Used instead of a bare
 *               session_start() by every page that reads $_SESSION.
 * Incoming data: none (only checks whether the site is on HTTPS).
 * Table affected: none.  Redirect: none.
 * Cookie settings:
 *   httponly  - JavaScript cannot read the session cookie (limits damage from XSS)
 *   samesite  - Lax: the cookie is not sent on POSTs from other websites (basic CSRF protection)
 *   secure    - on the live HTTPS site the cookie is only sent over HTTPS (off on XAMPP http://localhost)
 * Session fixation is handled separately: auth/login.php calls session_regenerate_id(true) after login.
 * Also sets PHP's clock to Malaysia time, because every page loads this file first
 * (XAMPP defaults to Europe/Berlin and most hosts to UTC).
 */
date_default_timezone_set('Asia/Kuching');

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');   // ignore session IDs the server did not create
    session_start();
}
