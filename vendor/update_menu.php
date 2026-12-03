<?php
/*
 * update_menu.php - changes one of this vendor's menu items.
 * Incoming data: POST item_id, action:
 *   'save'         + item_name, description, price, stock_quantity, FILES photo (optional)
 *                                            -> new name, description, price, stock, and photo if one was chosen
 *   'availability' + available (1 or absent) -> available / sold out
 * vendor_id from the session; every query checks the item belongs to this vendor.
 * Tables affected: menu_item (UPDATE, image_path only when a new photo is chosen), inventory (INSERT or UPDATE).
 * Files: a new photo is saved in uploads/menu/; the photo it replaces is deleted after the save succeeds.
 * Validation: name 1-100 characters, description up to 255, price RM 0.10-999, stock 0-9999
 *             (same rules as add_menu.php).
 * Redirect: back to dashboard.php?tab=menu with a message.
 */
require __DIR__ . '/../includes/vendor_guard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') back_to_dashboard('menu');

$item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$action  = $_POST['action'] ?? '';

$stmt = $pdo->prepare('SELECT item_name FROM menu_item WHERE item_id = ? AND vendor_id = ?');
$stmt->execute([$item_id, $vendor_id]);
$name = $stmt->fetchColumn();
if ($name === false) {
    flash('That menu item was not found.', 'err'); back_to_dashboard('menu');
}

// Any database error below is caught at the end, so the vendor gets a message, never a raw SQL error.
$photo = null;
try {
if ($action === 'availability') {
    $status = !empty($_POST['available']) ? 'available' : 'sold_out';
    $pdo->prepare('UPDATE menu_item SET availability_status = ? WHERE item_id = ? AND vendor_id = ?')
        ->execute([$status, $item_id, $vendor_id]);
    flash("\"$name\" is now " . ($status === 'available' ? 'available' : 'sold out') . '.');

} elseif ($action === 'save') {
    $new_name = trim($_POST['item_name'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $price    = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $stock    = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT);
    if ($new_name === '' || mb_strlen($new_name) > 100) {
        flash('Enter an item name (max 100 characters).', 'err'); back_to_dashboard('menu');
    }
    if (mb_strlen($desc) > 255) {
        flash('Description can be at most 255 characters.', 'err'); back_to_dashboard('menu');
    }
    if ($price === false || $price === null || $price < 0.10 || $price > 999
        || $stock === false || $stock === null || $stock < 0 || $stock > 9999) {
        flash('Price must be RM 0.10-999 and stock 0-9999.', 'err'); back_to_dashboard('menu');
    }
    $photo = save_menu_photo($_FILES['photo'] ?? []);   // null = keep the current photo
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE menu_item SET item_name = ?, description = ?, price = ? WHERE item_id = ? AND vendor_id = ?')
        ->execute([$new_name, $desc === '' ? null : $desc, round($price, 2), $item_id, $vendor_id]);
    $old_photo = null;
    if ($photo !== null) {
        // remember the old photo, then point the item at the new one
        $stmt = $pdo->prepare('SELECT image_path FROM menu_item WHERE item_id = ? AND vendor_id = ?');
        $stmt->execute([$item_id, $vendor_id]);
        $old_photo = $stmt->fetchColumn();
        $pdo->prepare('UPDATE menu_item SET image_path = ? WHERE item_id = ? AND vendor_id = ?')
            ->execute([$photo, $item_id, $vendor_id]);
    }
    // inventory.item_id is unique, so this updates the row or creates it if missing
    $pdo->prepare('INSERT INTO inventory (item_id, stock_quantity) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE stock_quantity = VALUES(stock_quantity)')
        ->execute([$item_id, $stock]);
    $pdo->commit();
    delete_menu_photo($old_photo ?: null);              // only now, after the new photo is saved
    flash("Saved \"$new_name\".");

} else {
    flash('Invalid request.', 'err');
}
} catch (PhotoException $e) {
    flash($e->getMessage(), 'err');                     // bad photo: nothing was changed
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();   // undo a half-saved name/price/stock change
    delete_menu_photo($photo);                          // the new photo was not used, so remove the file
    error_log($e->getMessage());
    flash('Could not save the item. Please try again.', 'err');
}
back_to_dashboard('menu');
