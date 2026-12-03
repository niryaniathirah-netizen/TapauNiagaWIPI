<?php
/*
 * get_orders.php - JSON feed polled by dashboard.php (js/app.js) every 15 seconds so the
 *                  vendor sees a "New order received" banner without reloading.
 * Incoming data: none (GET); vendor_id from the session.
 * Table read: orders.
 * Output: JSON {latest_order_id, pending}. Returns 401 when the session has expired.
 */
require __DIR__ . '/../includes/session.php';
header('Content-Type: application/json');

if (($_SESSION['role'] ?? null) !== 'vendor' || empty($_SESSION['vendor_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'not logged in']);
    exit;
}

require __DIR__ . '/../includes/db_connect.php';

$stmt = $pdo->prepare(
  "SELECT COALESCE(MAX(order_id), 0) AS latest_order_id, COALESCE(SUM(order_status = 'pending'), 0) AS pending
   FROM orders
   WHERE vendor_id = ? AND order_status IN ('pending', 'confirmed', 'preparing', 'ready')");
$stmt->execute([$_SESSION['vendor_id']]);
$row = $stmt->fetch();
echo json_encode(['latest_order_id' => (int)$row['latest_order_id'], 'pending' => (int)$row['pending']]);
