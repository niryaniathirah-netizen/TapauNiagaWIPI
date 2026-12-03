<?php
/*
 * add_menu.php - adds a new item to this vendor's menu with its starting stock.
 * Incoming data: POST item_name, price, stock_quantity, description (optional);
 *                FILES photo (optional JPG/PNG/WebP, max 2 MB, saved in uploads/menu/). vendor_id from the session.
 * Tables affected: menu_item (INSERT, including image_path), inventory (INSERT).
 * Redirect: back to dashboard.php?tab=menu with a message.
 */
require __DIR__ . '/../includes/vendor_guard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') back_to_dashboard('menu');

$name  = trim($_POST['item_name'] ?? '');
$desc  = trim($_POST['description'] ?? '');
$price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
$stock = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT);

if ($name === '' || mb_strlen($name) > 100) {
    flash('Enter an item name (max 100 characters).', 'err'); back_to_dashboard('menu');
}
if (mb_strlen($desc) > 255) {   // same limit as update_menu.php, so the item can be edited later
    flash('Description can be at most 255 characters.', 'err'); back_to_dashboard('menu');
}
if ($price === false || $price === null || $price < 0.10 || $price > 999) {
    flash('Enter a price between RM 0.10 and RM 999.', 'err'); back_to_dashboard('menu');
}
if ($stock === false || $stock === null || $stock < 0 || $stock > 9999) {
    flash('Enter a stock amount between 0 and 9999.', 'err'); back_to_dashboard('menu');
}

$photo = null;
try {
    $photo = save_menu_photo($_FILES['photo'] ?? []);   // null when no photo was chosen
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO menu_item (vendor_id, item_name, description, image_path, price, availability_status) VALUES (?, ?, ?, ?, ?, 'available')")
        ->execute([$vendor_id, $name, $desc === '' ? null : $desc, $photo, round($price, 2)]);
    $item_id = $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO inventory (item_id, stock_quantity) VALUES (?, ?)')->execute([$item_id, $stock]);
    $pdo->commit();
    flash("Added \"$name\" to your menu.");
} catch (PhotoException $e) {
    flash($e->getMessage(), 'err');                     // bad photo: nothing was saved
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    delete_menu_photo($photo);                          // the item was not saved, so remove its photo file too
    error_log($e->getMessage());
    flash('Could not add the item. Please try again.', 'err');
}
back_to_dashboard('menu');
