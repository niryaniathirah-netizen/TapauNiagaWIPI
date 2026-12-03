<?php
/*
 * update_order.php - moves one of this vendor's orders to its next status.
 * Incoming data: POST order_id, order_status. vendor_id from the session.
 *   Sent two ways from dashboard.php:
 *   - by fetch() in js/app.js with header "Accept: application/json"  -> answers with JSON, no page reload
 *   - by a normal form submit (JavaScript off)                         -> flash message + redirect
 * Allowed moves (VENDOR_NEXT in includes/vendor_guard.php):
 *   pending -> confirmed or cancelled, confirmed -> preparing, preparing -> ready, ready -> completed.
 * Tables affected: orders (UPDATE status); when cancelled, inventory (UPDATE: stock is given back)
 *                  and payment (UPDATE: marked failed); when completed, payment (UPDATE: marked paid).
 * Output / redirect:
 *   JSON  {ok, message, order_id, status, buttons:[{status,label}], pending, active}
 *         (pending/active = this stall's new order counts, for the dashboard tiles)
 *   Form  back to dashboard.php with a flash message.
 */
require __DIR__ . '/../includes/vendor_guard.php';

$wants_json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

// One exit point for both kinds of request.
function respond(bool $ok, string $message, array $extra = []): never {
    global $wants_json;
    if ($wants_json) {
        if (!$ok) http_response_code(409);   // 409 Conflict: the move was not allowed or failed
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok, 'message' => $message] + $extra);
        exit;
    }
    flash($message, $ok ? 'ok' : 'err');
    back_to_dashboard();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') back_to_dashboard();

$order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$next     = $_POST['order_status'] ?? '';

try {
    $pdo->beginTransaction();

    // Lock the order row so two clicks cannot both move it
    $stmt = $pdo->prepare('SELECT order_status FROM orders WHERE order_id = ? AND vendor_id = ? FOR UPDATE');
    $stmt->execute([$order_id, $vendor_id]);
    $current = $stmt->fetchColumn();

    if ($current === false) {
        $pdo->rollBack();
        respond(false, 'That order was not found.');
    }
    if (!isset(VENDOR_NEXT[$current][$next])) {
        $pdo->rollBack();
        respond(false, "Order #$order_id is already $current. Refresh to see the latest.", ['status' => $current]);
    }

    $pdo->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?')->execute([$next, $order_id]);

    if ($next === 'cancelled') {
        // Give the reserved stock back
        $pdo->prepare(
          'UPDATE inventory i JOIN order_item oi ON i.item_id = oi.item_id
           SET i.stock_quantity = i.stock_quantity + oi.quantity
           WHERE oi.order_id = ?')->execute([$order_id]);
        $pdo->prepare("UPDATE payment SET payment_status = 'failed' WHERE order_id = ? AND payment_status = 'pending'")
            ->execute([$order_id]);
    }
    if ($next === 'completed') {
        // Food handed over: any unpaid payment (e.g. cash at pickup) is now paid
        $pdo->prepare("UPDATE payment SET payment_status = 'paid' WHERE order_id = ? AND payment_status = 'pending'")
            ->execute([$order_id]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    respond(false, 'Could not update the order. Please try again.');
}

// New counts for the "Waiting to accept" and "In progress" tiles
$stmt = $pdo->prepare(
  "SELECT COALESCE(SUM(order_status = 'pending'), 0) AS pending, COUNT(*) AS active
   FROM orders WHERE vendor_id = ? AND order_status IN ('pending', 'confirmed', 'preparing', 'ready')");
$stmt->execute([$vendor_id]);
$counts = $stmt->fetch();

// The buttons the card should show now (none once completed or cancelled)
$buttons = [];
foreach (VENDOR_NEXT[$next] ?? [] as $status => $label) {
    $buttons[] = ['status' => $status, 'label' => $label];
}

respond(true, "Order #$order_id is now $next.", [
    'order_id' => $order_id,
    'status'   => $next,
    'buttons'  => $buttons,
    'pending'  => (int)$counts['pending'],
    'active'   => (int)$counts['active'],
]);
