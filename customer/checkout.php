<?php
/*
 * checkout.php - turns the student's cart into a real order.
 * Incoming data: POST pickup_time (HH:MM), payment_method. user_id from the session.
 * Tables affected: orders (INSERT), order_item (INSERT), inventory (UPDATE stock),
 *                  payment (INSERT), cart_item (DELETE); reads cart, menu_item, vendor (stall must be open).
 * Redirect: order_success.php?order_id=X on success; cart.php with an error otherwise.
 * Prices and the vendor come from the database, never from the form.
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: cart.php'); exit; }

$pickup  = trim($_POST['pickup_time'] ?? '');
$method  = $_POST['payment_method'] ?? '';
$user_id = $_SESSION['user_id'];

// Server-side validation
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $pickup)) {
    flash('Choose a valid pickup time.', 'err'); header('Location: cart.php'); exit;
}
if (!in_array($method, ['cash', 'qr_pay', 'online_banking'], true)) {
    flash('Choose a valid payment method.', 'err'); header('Location: cart.php'); exit;
}

// Read the cart lines with current prices from menu_item
$stmt = $pdo->prepare(
  "SELECT ci.item_id, ci.quantity, m.price, m.vendor_id, m.availability_status, v.operating_status
   FROM cart c
   JOIN cart_item ci ON c.cart_id = ci.cart_id
   JOIN menu_item m  ON ci.item_id = m.item_id
   JOIN vendor v     ON m.vendor_id = v.vendor_id
   WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$lines = $stmt->fetchAll();

if (!$lines) { flash('Your cart is empty.', 'err'); header('Location: cart.php'); exit; }

$vendor_id = $lines[0]['vendor_id'];
$total = 0;
// The stall may have closed after the student filled the cart
if ($lines[0]['operating_status'] !== 'open') {
    flash('This stall has just closed, so it is not taking orders right now.', 'err'); header('Location: cart.php'); exit;
}
foreach ($lines as $l) {
    if ($l['vendor_id'] !== $vendor_id || $l['availability_status'] !== 'available') {
        flash('An item in your cart is no longer available.', 'err'); header('Location: cart.php'); exit;
    }
    $total += $l['quantity'] * $l['price'];
}

try {
    $pdo->beginTransaction();

    // 1. Order header
    $pdo->prepare('INSERT INTO orders (user_id, vendor_id, pickup_time) VALUES (?, ?, ?)')
        ->execute([$user_id, $vendor_id, $pickup]);
    $order_id = $pdo->lastInsertId();

    $insItem = $pdo->prepare('INSERT INTO order_item (order_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
    $stock   = $pdo->prepare('UPDATE inventory SET stock_quantity = stock_quantity - ? WHERE item_id = ? AND stock_quantity >= ?');

    foreach ($lines as $l) {
        // 2. Order lines (price snapshot at order time)
        $insItem->execute([$order_id, $l['item_id'], $l['quantity'], $l['price']]);
        // 3. Reduce stock; if not enough, nothing was updated, so roll everything back
        $stock->execute([$l['quantity'], $l['item_id'], $l['quantity']]);
        if ($stock->rowCount() === 0) { throw new RuntimeException('Out of stock'); }
    }

    // 4. Payment record
    $pdo->prepare('INSERT INTO payment (order_id, amount, payment_method) VALUES (?, ?, ?)')
        ->execute([$order_id, $total, $method]);

    // 5. Empty the cart (the cart row stays, because cart.user_id is unique)
    $pdo->prepare('DELETE ci FROM cart_item ci JOIN cart c ON ci.cart_id = c.cart_id WHERE c.user_id = ?')
        ->execute([$user_id]);

    $pdo->commit();
    header('Location: order_success.php?order_id=' . (int)$order_id);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log($e->getMessage());
    flash('Could not place your order. An item may be out of stock.', 'err');
    header('Location: cart.php');
    exit;
}