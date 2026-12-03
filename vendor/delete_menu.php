<?php
/*
 * delete_menu.php - deletes one of this vendor's menu items.
 * Incoming data: POST item_id. vendor_id from the session.
 * Tables affected: menu_item (DELETE; its inventory and cart_item rows go with it by ON DELETE CASCADE).
 *   An item that appears in past orders cannot be deleted (order_item still points to it), so it is
 *   marked 'unavailable' instead: it disappears from students' menu but order history stays correct.
 * Redirect: back to dashboard.php?tab=menu with a message.
 */
require __DIR__ . '/../includes/vendor_guard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') back_to_dashboard('menu');

$item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare('SELECT item_name, image_path FROM menu_item WHERE item_id = ? AND vendor_id = ?');
$stmt->execute([$item_id, $vendor_id]);
$item = $stmt->fetch();
if (!$item) {
    flash('That menu item was not found.', 'err'); back_to_dashboard('menu');
}
$name         = $item['item_name'];
$remove_photo = null;   // set only when the item row is really deleted

$stmt = $pdo->prepare('SELECT COUNT(*) FROM order_item WHERE item_id = ?');
$stmt->execute([$item_id]);

try {
    $pdo->beginTransaction();
    if ((int)$stmt->fetchColumn() > 0) {
        // Soft delete: fk_order_item_menu is ON DELETE RESTRICT, so a real DELETE would be refused
        $pdo->prepare("UPDATE menu_item SET availability_status = 'unavailable' WHERE item_id = ? AND vendor_id = ?")
            ->execute([$item_id, $vendor_id]);
        $pdo->prepare('DELETE FROM cart_item WHERE item_id = ?')->execute([$item_id]);
        $msg = "\"$name\" has past orders, so it was removed from the menu instead of deleted.";
    } else {
        // Hard delete: inventory and cart_item rows go with it (ON DELETE CASCADE)
        $pdo->prepare('DELETE FROM menu_item WHERE item_id = ? AND vendor_id = ?')->execute([$item_id, $vendor_id]);
        $remove_photo = $item['image_path'];
        $msg = "Deleted \"$name\".";
    }
    $pdo->commit();
    delete_menu_photo($remove_photo);   // photo file goes only after the row is gone (soft delete keeps it)
    flash($msg);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());   // e.g. an order placed for this item a moment ago -> RESTRICT blocks the delete
    flash("Could not delete \"$name\". Please try again.", 'err');
}
back_to_dashboard('menu');
