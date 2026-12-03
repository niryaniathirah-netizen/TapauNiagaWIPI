<?php
/*
 * add_to_cart.php - adds one menu item to the logged-in student's cart.
 * Incoming data: POST item_id, quantity. user_id comes from the session.
 * Tables affected: cart (SELECT/INSERT), cart_item (SELECT/INSERT/UPDATE);
 *                  reads menu_item, vendor, inventory.
 * Redirect: back to menu.php with a message (never shows a blank page).
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: menu.php'); exit; }

$item_id  = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$user_id  = $_SESSION['user_id'];

if (!$item_id || !$quantity || $quantity < 1) {
    flash('Invalid item or quantity.', 'err'); header('Location: menu.php'); exit;
}

// 1. The item must exist, be available, and its vendor must be open
$stmt = $pdo->prepare(
  "SELECT m.vendor_id, i.stock_quantity
   FROM menu_item m
   JOIN vendor v    ON m.vendor_id = v.vendor_id
   JOIN inventory i ON m.item_id = i.item_id
   WHERE m.item_id = ? AND m.availability_status = 'available' AND v.operating_status = 'open'");
$stmt->execute([$item_id]);
$item = $stmt->fetch();
if (!$item) { flash('That item is not available.', 'err'); header('Location: menu.php'); exit; }

// 2. Find this student's cart (one per user), or create it
$stmt = $pdo->prepare('SELECT cart_id FROM cart WHERE user_id = ?');
$stmt->execute([$user_id]);
$cart_id = $stmt->fetchColumn();
if (!$cart_id) {
    $pdo->prepare('INSERT INTO cart (user_id) VALUES (?)')->execute([$user_id]);
    $cart_id = $pdo->lastInsertId();
}

// 3. One vendor per cart: reject items from a different vendor
$stmt = $pdo->prepare(
  "SELECT DISTINCT m.vendor_id FROM cart_item ci
   JOIN menu_item m ON ci.item_id = m.item_id WHERE ci.cart_id = ?");
$stmt->execute([$cart_id]);
$vendor_in_cart = $stmt->fetchColumn();
if ($vendor_in_cart && (int)$vendor_in_cart !== (int)$item['vendor_id']) {
    flash('Your cart has items from another stall. Checkout or empty it first.', 'err');
    header('Location: menu.php'); exit;
}

// 4. Add the item, or increase the quantity if it is already in the cart
$stmt = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_item WHERE cart_id = ? AND item_id = ?');
$stmt->execute([$cart_id, $item_id]);
$line = $stmt->fetch();
$new_qty = $quantity + ($line['quantity'] ?? 0);

if ($new_qty > (int)$item['stock_quantity']) {
    flash('Not enough stock. Only ' . (int)$item['stock_quantity'] . ' left.', 'err');
    header('Location: menu.php'); exit;
}

if ($line) {
    $pdo->prepare('UPDATE cart_item SET quantity = ? WHERE cart_item_id = ?')
        ->execute([$new_qty, $line['cart_item_id']]);
} else {
    $pdo->prepare('INSERT INTO cart_item (cart_id, item_id, quantity) VALUES (?, ?, ?)')
        ->execute([$cart_id, $item_id, $quantity]);
}
flash('Added to cart.');
header('Location: menu.php');
exit;