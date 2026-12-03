<?php
/*
 * auth_guard.php - blocks pages from users who are not logged in or have the wrong role.
 * Incoming data: $_SESSION['user_id'] and $_SESSION['role'] (set by auth/login.php);
 *                the role the page needs is passed to require_role().
 * Table affected: none (reads the session only).
 * Redirect: guests go to auth/login.php?denied=1; a logged-in user with the wrong role
 *           goes to their own home page (student -> customer/menu.php, vendor -> vendor/dashboard.php).
 */
require __DIR__ . '/session.php';

// The project's web path, worked out from the current page's URL so it works whatever the
// folder is called (TapauNiaga, TapauNiaga_WIPI, ...). Every guarded page sits one folder
// below the project root (auth/, customer/, vendor/), so the root is two levels up.
if (!defined('BASE_URL')) {
    $base = dirname(dirname($_SERVER['SCRIPT_NAME']));
    define('BASE_URL', rtrim(str_replace('\\', '/', $base), '/'));
}

function require_role(string $required_role): void {
    // Question 1: logged in?
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header('Location: ' . BASE_URL . '/auth/login.php?denied=1');
        exit;
    }

    // Question 2: right role for this page?
    if ($_SESSION['role'] !== $required_role) {
        $home = ($_SESSION['role'] === 'vendor')
            ? BASE_URL . '/vendor/dashboard.php'
            : BASE_URL . '/customer/menu.php';
        header('Location: ' . $home);
        exit;
    }
}