<?php
/*
 * logout.php - ends the session.
 * Incoming data: none (GET).
 * Table affected: none.
 * Redirect: to login.php.
 * Clears the session data, deletes the session cookie in the browser, then destroys the session on the server.
 */
require __DIR__ . '/../includes/session.php';
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $p['path'],
    'domain'   => $p['domain'],
    'secure'   => $p['secure'],
    'httponly' => $p['httponly'],
    'samesite' => $p['samesite'],
]);
session_destroy();
header('Location: login.php');
exit;