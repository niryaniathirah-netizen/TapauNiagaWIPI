<?php
/*
 * order_success.php - confirms a placed order.
 * Incoming data: GET order_id. user_id from the session.
 * Tables read: orders, vendor, order_item, menu_item (JOIN).
 * Redirect: to orders.php if the order is not this student's.
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

$order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare(
  "SELECT o.order_id, o.order_status, o.pickup_time, v.vendor_name
   FROM orders o JOIN vendor v ON o.vendor_id = v.vendor_id
   WHERE o.order_id = ? AND o.user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();
if (!$order) { header('Location: orders.php'); exit; }

$stmt = $pdo->prepare(
  "SELECT m.item_name, oi.quantity, oi.unit_price
   FROM order_item oi JOIN menu_item m ON oi.item_id = m.item_id
   WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

$total = 0;
foreach ($items as $i) { $total += $i['unit_price'] * $i['quantity']; }

$page_title = 'Order #' . (int)$order['order_id'];
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-4" style="max-width:720px">
  <h1 class="h2">Order #<?= (int)$order['order_id'] ?> placed</h1>
  <p class="text-muted">Show this at <?= e($order['vendor_name']) ?> when you collect your food.</p>
  <div class="ticket my-4">
    <div class="text-muted small">Pickup slot</div>
    <div class="slot"><?= e(date('g:i a', strtotime($order['pickup_time']))) ?></div>
    <div>
      <?php foreach ($items as $i): ?>
        <?= e($i['item_name']) ?> × <?= (int)$i['quantity'] ?><br>
      <?php endforeach; ?>
    </div>
    <hr>
    <div class="d-flex justify-content-between"><span>Total</span><strong>RM <?= number_format($total, 2) ?></strong></div>
    <div class="d-flex justify-content-between mt-2"><span>Status</span><?= status_badge($order['order_status']) ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-tapau" href="orders.php">Track my orders</a>
    <a class="btn btn-outline-secondary" href="menu.php">Back to menu</a>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>