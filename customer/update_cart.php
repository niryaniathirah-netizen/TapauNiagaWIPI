<?php
/*
 * update_cart.php - changes a cart line's quantity or removes it.
 * Incoming data: POST action ('update' or 'remove'), cart_item_id, quantity.
 * Tables affected: cart_item (UPDATE/DELETE); reads cart, inventory.
 * Redirect: back to cart.php. The WHERE clause includes the student's own cart,
 *           so changing the ID in the form cannot touch someone else's cart.
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: cart.php'); exit; }

$action       = $_POST['action'] ?? '';
$cart_item_id = filter_input(INPUT_POST, 'cart_item_id', FILTER_VALIDATE_INT);
$quantity     = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare('SELECT cart_id FROM cart WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$cart_id = $stmt->fetchColumn();

if (!$cart_id || !$cart_item_id) { header('Location: cart.php'); exit; }

// The cart's "−" button sends quantity 0 on the last unit: treat that as remove.
if ($action === 'update' && $quantity === 0) {
    $action = 'remove';
}

if ($action === 'remove') {
    $pdo->prepare('DELETE FROM cart_item WHERE cart_item_id = ? AND cart_id = ?')
        ->execute([$cart_item_id, $cart_id]);
    flash('Item removed.');
} elseif ($action === 'update' && $quantity && $quantity > 0) {
    $stmt = $pdo->prepare(
      "SELECT i.stock_quantity FROM cart_item ci
       JOIN inventory i ON ci.item_id = i.item_id
       WHERE ci.cart_item_id = ? AND ci.cart_id = ?");
    $stmt->execute([$cart_item_id, $cart_id]);
    $stock = $stmt->fetchColumn();
    if ($stock === false || $quantity > (int)$stock) {
        flash('Not enough stock for that quantity.', 'err');
    } else {
        $pdo->prepare('UPDATE cart_item SET quantity = ? WHERE cart_item_id = ? AND cart_id = ?')
            ->execute([$quantity, $cart_item_id, $cart_id]);
        flash('Cart updated.');
    }
} else {
    flash('Invalid request.', 'err');
}
header('Location: cart.php');
exit;
