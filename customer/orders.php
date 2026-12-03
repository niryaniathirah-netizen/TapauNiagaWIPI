<?php
/*
 * orders.php - lists all orders the logged-in student has placed, newest first,
 *              with a status badge and progress bar. js/app.js refreshes the list
 *              from get_orders.php every 8 seconds so "Ready" appears without reloading.
 * Incoming data: none (GET); user_id from the session.
 * Tables read: orders, vendor, payment (JOIN).
 * Redirect: none. Each order links to order_success.php?order_id=X for its details.
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

$stmt = $pdo->prepare(
  "SELECT o.order_id, o.order_status, o.pickup_time, v.vendor_name, p.amount
   FROM orders o
   JOIN vendor v       ON o.vendor_id = v.vendor_id
   LEFT JOIN payment p ON o.order_id = p.order_id
   WHERE o.user_id = ?
   ORDER BY o.order_date DESC, o.order_id DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$page_title = 'My orders';
$active     = 'orders';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-4" style="max-width:720px">
  <h1 class="h2">My orders</h1>
  <p class="text-muted">Status updates appear here on their own.</p>
  <?php show_flash(); ?>

  <div id="orderList">
    <?php if (!$orders): ?>
      <p class="text-muted">No orders yet. <a href="menu.php">Browse the menu</a>.</p>
    <?php endif; ?>
    <?php foreach ($orders as $o): ?>
      <div class="panel mb-3" data-order="<?= (int)$o['order_id'] ?>">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <h3 class="h6 mb-0"><a href="order_success.php?order_id=<?= (int)$o['order_id'] ?>">Order #<?= (int)$o['order_id'] ?></a></h3>
            <small class="text-muted"><?= e($o['vendor_name']) ?> · Pickup <?= e(substr($o['pickup_time'], 0, 5)) ?></small>
          </div>
          <span class="st"><?= status_badge($o['order_status']) ?></span>
        </div>
        <div class="stp"><?= status_steps($o['order_status']) ?></div>
        <div class="mt-2 fw-semibold">RM <?= number_format((float)$o['amount'], 2) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
