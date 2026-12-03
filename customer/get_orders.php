<?php
/*
 * get_orders.php - JSON feed of the logged-in student's order statuses, polled by
 *                  orders.php (js/app.js) every 8 seconds.
 * Incoming data: none (GET); user_id from the session.
 * Table read: orders.
 * Output: JSON [{order_id, order_status}]. Returns 401 instead of redirecting when the
 *         session has expired, so the page's script can stop polling.
 */
require __DIR__ . '/../includes/session.php';
header('Content-Type: application/json');

if (($_SESSION['role'] ?? null) !== 'student' || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'not logged in']);
    exit;
}

require __DIR__ . '/../includes/db_connect.php';

$stmt = $pdo->prepare('SELECT order_id, order_status FROM orders WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
echo json_encode($stmt->fetchAll());
