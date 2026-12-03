<?php
/*
 * cart.php - shows the student's cart and the checkout form.
 * Incoming data: none (GET); user_id from the session.
 * Tables read: cart, cart_item, menu_item, vendor (JOIN).
 * Redirect: none. Forms post to update_cart.php and checkout.php.
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

$stmt = $pdo->prepare(
  "SELECT ci.cart_item_id, ci.quantity, m.item_name, m.price, v.vendor_name
   FROM cart c
   JOIN cart_item ci ON c.cart_id = ci.cart_id
   JOIN menu_item m  ON ci.item_id = m.item_id
   JOIN vendor v     ON m.vendor_id = v.vendor_id
   WHERE c.user_id = ?
   ORDER BY ci.cart_item_id");
$stmt->execute([$_SESSION['user_id']]);
$lines = $stmt->fetchAll();

$total = 0;
foreach ($lines as $l) { $total += $l['quantity'] * $l['price']; }

// Pickup slots shown to the student (PICKUP_SLOTS in includes/helpers.php)
$slots = PICKUP_SLOTS;
// Label shown => value stored in payment.payment_method
$methods = ['Online banking' => 'online_banking', 'E-wallet / QR' => 'qr_pay', 'Pay at pickup (cash)' => 'cash'];

$page_title = 'Cart';
$active     = 'cart';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-4">
  <h1 class="h2">Your cart</h1>
  <?php show_flash(); ?>

  <!-- Layout as in our design prototype (cart page): item list on the left, checkout panel on the right -->
  <div class="row g-4">
    <div class="col-lg-7"><div class="panel">
      <?php if (!$lines): ?>
        <p class="text-muted mb-0">Your cart is empty. <a href="menu.php">Browse the menu</a> to add food.</p>
      <?php else: ?>
        <p class="small text-muted mb-1">From <strong><?= e($lines[0]['vendor_name']) ?></strong></p>
        <?php foreach ($lines as $l): $q = (int)$l['quantity']; ?>
          <div class="d-flex align-items-center gap-3 py-2 border-bottom">
            <span class="fs-3" aria-hidden="true"><?= food_icon($l['item_name']) ?></span>
            <div class="flex-grow-1">
              <strong><?= e($l['item_name']) ?></strong>
              <div class="text-muted small">RM <?= number_format($l['price'], 2) ?> each</div>
            </div>
            <form method="POST" action="update_cart.php" class="btn-group">
              <input type="hidden" name="cart_item_id" value="<?= (int)$l['cart_item_id'] ?>">
              <input type="hidden" name="action" value="update">
              <!-- quantity 0 removes the line (see update_cart.php) -->
              <button class="btn btn-outline-secondary" name="quantity" value="<?= $q - 1 ?>"
                      aria-label="<?= $q > 1 ? 'One less' : 'Remove' ?>">−</button>
              <span class="btn disabled border"><?= $q ?></span>
              <button class="btn btn-outline-secondary" name="quantity" value="<?= $q + 1 ?>" aria-label="One more">+</button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div></div>

    <div class="col-lg-5">
      <!-- checkout panel: pickup slot, payment, total (price × quantity of every line), Place order -> checkout.php -->
      <form class="panel" method="POST" action="checkout.php">
        <label class="form-label fw-semibold" for="pickup">Pickup time</label>
        <select class="form-select mb-3" id="pickup" name="pickup_time" required>
          <option value="">Choose a slot</option>
          <?php foreach ($slots as $s): ?><option value="<?= $s ?>"><?= $s ?></option><?php endforeach; ?>
        </select>
        <label class="form-label fw-semibold" for="pay">Payment</label>
        <select class="form-select mb-3" id="pay" name="payment_method" required>
          <?php foreach ($methods as $label => $value): ?><option value="<?= $value ?>"><?= $label ?></option><?php endforeach; ?>
        </select>
        <div class="d-flex justify-content-between fs-5 mb-3"><span>Total</span><strong>RM <?= number_format($total, 2) ?></strong></div>
        <button class="btn btn-tapau w-100" type="submit" <?= $lines ? '' : 'disabled' ?>>Place order</button>
      </form>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>