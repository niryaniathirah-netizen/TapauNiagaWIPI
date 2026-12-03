<?php
/*
 * vendor_guard.php - loaded first by every page in vendor/.
 * Makes sure a vendor is logged in, connects to the database, loads helpers and sets
 * $vendor_id to the logged-in vendor's own stall. Every vendor query must filter on
 * $vendor_id so one vendor can never change another vendor's orders or menu.
 * Table read: vendor (only if the session does not already hold vendor_id).
 * Redirect: guests to auth/login.php; students to customer/menu.php (via require_role).
 */
require __DIR__ . '/auth_guard.php';
require_role('vendor');
require __DIR__ . '/db_connect.php';
require __DIR__ . '/helpers.php';

if (empty($_SESSION['vendor_id'])) {
    $stmt = $pdo->prepare('SELECT vendor_id FROM vendor WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $_SESSION['vendor_id'] = $stmt->fetchColumn() ?: null;
}
$vendor_id = (int)($_SESSION['vendor_id'] ?? 0);

if (!$vendor_id) {
    // A vendor account with no stall row yet: nothing on the dashboard can work.
    http_response_code(403);
    exit('Your vendor account is not linked to a stall yet. Please ask the TapauNiaga team to set up your stall.');
}

// Which buttons a vendor sees for each order status: next status => button label.
const VENDOR_NEXT = [
    'pending'   => ['confirmed' => 'Accept', 'cancelled' => 'Reject'],
    'confirmed' => ['preparing' => 'Start preparing'],
    'preparing' => ['ready' => 'Mark as ready'],
    'ready'     => ['completed' => 'Collected'],
];

// Send the vendor back to the dashboard, on the tab they were using.
function back_to_dashboard(string $tab = 'orders'): never {
    header('Location: dashboard.php' . ($tab === 'menu' ? '?tab=menu' : ''));
    exit;
}
