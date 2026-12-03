<?php
/*
 * dashboard.php - the vendor's kitchen dashboard.
 *   Tab "Incoming orders": active orders for this stall, with buttons to move each one
 *                          to its next status (js/app.js sends them to update_order.php with
 *                          fetch(), so the card changes without a page reload). Status chips
 *                          filter the cards on the page (All / Pending / Confirmed / ...).
 *   Tab "Menu items":      add an item (add_menu.php), edit name/description/price/stock or switch it
 *                          available/sold out (update_menu.php), delete it (delete_menu.php).
 *   The stall open/closed switch posts to toggle_stall.php.
 * Incoming data: GET tab ('orders' or 'menu'); vendor_id from the session.
 * Tables read: vendor, orders, order_item, menu_item, user, payment, inventory.
 * Redirect: none (vendor_guard.php handles access).
 */
require __DIR__ . '/../includes/vendor_guard.php';

$tab = ($_GET['tab'] ?? '') === 'menu' ? 'menu' : 'orders';

$stmt = $pdo->prepare('SELECT vendor_name, operating_status FROM vendor WHERE vendor_id = ?');
$stmt->execute([$vendor_id]);
$stall = $stmt->fetch();

// Orders still in progress, earliest pickup first
$stmt = $pdo->prepare(
  "SELECT o.order_id, o.order_status, o.pickup_time, o.order_date,
          u.full_name, u.phone_number, p.amount, p.payment_method, p.payment_status,
          GROUP_CONCAT(CONCAT(m.item_name, ' × ', oi.quantity) ORDER BY oi.order_item_id SEPARATOR ', ') AS items
   FROM orders o
   JOIN user u           ON o.user_id = u.user_id
   JOIN order_item oi    ON o.order_id = oi.order_id
   JOIN menu_item m      ON oi.item_id = m.item_id
   LEFT JOIN payment p   ON o.order_id = p.order_id
   WHERE o.vendor_id = ? AND o.order_status IN ('pending', 'confirmed', 'preparing', 'ready')
   -- every non-aggregated column is listed so the query also runs under ONLY_FULL_GROUP_BY (MySQL 8 / most hosts)
   GROUP BY o.order_id, o.order_status, o.pickup_time, o.order_date,
            u.full_name, u.phone_number, p.amount, p.payment_method, p.payment_status
   ORDER BY o.pickup_time, o.order_id");
$stmt->execute([$vendor_id]);
$active_orders = $stmt->fetchAll();

// The last 10 finished orders, for reference
$stmt = $pdo->prepare(
  "SELECT o.order_id, o.order_status, o.pickup_time, o.order_date, u.full_name, p.amount
   FROM orders o
   JOIN user u         ON o.user_id = u.user_id
   LEFT JOIN payment p ON o.order_id = p.order_id
   WHERE o.vendor_id = ? AND o.order_status IN ('completed', 'cancelled')
   ORDER BY o.order_date DESC, o.order_id DESC
   LIMIT 10");
$stmt->execute([$vendor_id]);
$past_orders = $stmt->fetchAll();

// Today's takings from collected orders
$stmt = $pdo->prepare(
  "SELECT COUNT(*) AS n, COALESCE(SUM(p.amount), 0) AS total
   FROM orders o JOIN payment p ON o.order_id = p.order_id
   WHERE o.vendor_id = ? AND o.order_status = 'completed' AND DATE(o.order_date) = CURDATE()");
$stmt->execute([$vendor_id]);
$today = $stmt->fetch();

$stmt = $pdo->prepare(
  "SELECT m.item_id, m.item_name, m.description, m.image_path, m.price, m.availability_status,
          COALESCE(i.stock_quantity, 0) AS stock_quantity
   FROM menu_item m LEFT JOIN inventory i ON m.item_id = i.item_id
   WHERE m.vendor_id = ? AND m.availability_status <> 'unavailable'  -- 'unavailable' = removed (see delete_menu.php)
   ORDER BY m.item_name");
$stmt->execute([$vendor_id]);
$menu = $stmt->fetchAll();

$pending_count = count(array_filter($active_orders, fn($o) => $o['order_status'] === 'pending'));
$latest_id     = $active_orders ? max(array_column($active_orders, 'order_id')) : 0;
$pay_label     = ['cash' => 'Cash', 'qr_pay' => 'E-wallet / QR', 'online_banking' => 'Online banking'];
$is_open       = $stall['operating_status'] === 'open';

$page_title = 'Vendor dashboard';
$active     = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-2">
    <div>
      <h1 class="h2 mb-0">Kitchen dashboard</h1>
      <p class="text-muted mb-0"><?= e($stall['vendor_name']) ?></p>
    </div>
    <form method="POST" action="toggle_stall.php" class="panel py-2 d-flex align-items-center gap-2">
      <div class="form-check form-switch mb-0">
        <input class="form-check-input auto-submit" type="checkbox" role="switch" id="stallOpen"
               name="open" value="1" <?= $is_open ? 'checked' : '' ?>>
        <label class="form-check-label fw-semibold" for="stallOpen">Stall is <?= $is_open ? 'open' : 'closed' ?></label>
      </div>
      <noscript><button class="btn btn-sm btn-navy">Save</button></noscript>
    </form>
  </div>
  <?php if (!$is_open): ?>
    <div class="flash err">Your stall is closed, so students cannot see your menu or order from you.</div>
  <?php endif; ?>

  <?php show_flash(); ?>

  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="panel"><div class="text-muted small">Waiting to accept</div><div class="h3 mb-0" id="statPending"><?= $pending_count ?></div></div></div>
    <div class="col-6 col-md-3"><div class="panel"><div class="text-muted small">In progress</div><div class="h3 mb-0" id="statActive"><?= count($active_orders) ?></div></div></div>
    <div class="col-6 col-md-3"><div class="panel"><div class="text-muted small">Collected today</div><div class="h3 mb-0"><?= (int)$today['n'] ?></div></div></div>
    <div class="col-6 col-md-3"><div class="panel"><div class="text-muted small">Takings today</div><div class="h3 mb-0">RM <?= number_format($today['total'], 2) ?></div></div></div>
  </div>

  <div id="newOrderBanner" class="flash ok d-none" role="status">
    New order received. <a href="dashboard.php">Refresh to see it</a>.
  </div>

  <ul class="nav nav-pills mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link <?= $tab === 'orders' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tOrders" type="button">
      Incoming orders <span class="badge text-bg-warning" id="tabPending"<?= $pending_count ? '' : ' hidden' ?>><?= $pending_count ?></span></button></li>
    <li class="nav-item"><button class="nav-link <?= $tab === 'menu' ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tMenu" type="button">
      Menu items</button></li>
  </ul>

  <div class="tab-content">
    <!-- ORDERS -->
    <div class="tab-pane fade <?= $tab === 'orders' ? 'show active' : '' ?>" id="tOrders">
      <?php if ($active_orders): ?>
        <!-- Status filter: js/app.js hides the cards whose data-status does not match -->
        <div id="statusChips" class="chips mb-3" role="group" aria-label="Filter orders by status">
          <button type="button" class="stall-chip on" data-s="all">All</button>
          <?php foreach (array_keys(VENDOR_NEXT) as $s): ?>
            <button type="button" class="stall-chip" data-s="<?= e($s) ?>"><?= e(ucfirst($s)) ?></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div id="vOrders" class="row g-3" data-latest="<?= (int)$latest_id ?>">
        <?php if (!$active_orders): ?>
          <div class="col-12"><div class="panel text-muted">No orders in progress. New orders will show up here.</div></div>
        <?php endif; ?>
        <?php foreach ($active_orders as $o): ?>
          <div class="col-md-6" data-status="<?= e($o['order_status']) ?>">
            <div class="panel h-100" data-order="<?= (int)$o['order_id'] ?>">
              <div class="d-flex justify-content-between">
                <strong>Order #<?= (int)$o['order_id'] ?></strong>
                <span class="st"><?= status_badge($o['order_status']) ?></span>
              </div>
              <small class="text-muted">Pickup <?= e(substr($o['pickup_time'], 0, 5)) ?> · <?= e($o['items']) ?></small>
              <div class="small mt-1">
                <?= e($o['full_name']) ?><?php if ($o['phone_number']): ?> · <a href="tel:<?= e($o['phone_number']) ?>"><?= e($o['phone_number']) ?></a><?php endif; ?>
              </div>
              <div class="small">
                RM <?= number_format((float)$o['amount'], 2) ?> · <?= e($pay_label[$o['payment_method']] ?? $o['payment_method']) ?>
                (<?= e($o['payment_status']) ?>)
              </div>
              <div class="stp"><?= status_steps($o['order_status']) ?></div>
              <form method="POST" action="update_order.php" class="order-form d-flex flex-wrap gap-2 mt-3">
                <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                <?php foreach (VENDOR_NEXT[$o['order_status']] ?? [] as $next => $label): ?>
                  <button class="btn <?= $next === 'cancelled' ? 'btn-outline-danger' : ($next === 'confirmed' ? 'btn-navy' : 'btn-tapau') ?>"
                          name="order_status" value="<?= e($next) ?>"
                          <?= $next === 'cancelled' ? 'data-confirm="Reject order #' . (int)$o['order_id'] . '? The student will see it as cancelled."' : '' ?>>
                    <?= e($label) ?>
                  </button>
                <?php endforeach; ?>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="col-12" id="noMatch" hidden><div class="panel text-muted">No orders with this status.</div></div>
      </div>

      <?php if ($past_orders): ?>
        <h2 class="h5 mt-4">Recently finished</h2>
        <div class="panel table-wrap">
          <table class="table align-middle mb-0">
            <thead><tr><th>Order</th><th>Student</th><th>Pickup</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($past_orders as $o): ?>
              <tr>
                <td>#<?= (int)$o['order_id'] ?></td>
                <td><?= e($o['full_name']) ?></td>
                <td><?= e(substr($o['pickup_time'], 0, 5)) ?></td>
                <td>RM <?= number_format((float)$o['amount'], 2) ?></td>
                <td><?= status_badge($o['order_status']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- MENU -->
    <div class="tab-pane fade <?= $tab === 'menu' ? 'show active' : '' ?>" id="tMenu">
      <!-- enctype="multipart/form-data" is needed, or the browser does not send the photo file -->
      <form id="addForm" class="panel mb-3 row g-2 align-items-end" method="POST" action="add_menu.php" enctype="multipart/form-data">
        <div class="col-sm-6 col-lg-4">
          <label class="form-label" for="in">Item name</label>
          <input class="form-control" id="in" name="item_name" maxlength="100" required>
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
          <label class="form-label" for="ip">Price (RM)</label>
          <input class="form-control" id="ip" name="price" type="number" step="0.10" min="0.10" max="999" required>
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
          <label class="form-label" for="is">Stock</label>
          <input class="form-control" id="is" name="stock_quantity" type="number" min="0" max="9999" value="20" required>
        </div>
        <div class="col-sm-8 col-lg-4">
          <label class="form-label" for="idesc">Description (optional)</label>
          <input class="form-control" id="idesc" name="description" maxlength="255">
        </div>
        <div class="col-sm-8 col-lg-5">
          <label class="form-label" for="iphoto">Photo (optional, JPG/PNG/WebP, max 2 MB)</label>
          <input class="form-control" id="iphoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="col-sm-4 col-lg-3 ms-auto">
          <button class="btn btn-tapau w-100" type="submit">Add item</button>
        </div>
      </form>

      <div class="panel table-wrap" id="vMenu">
        <?php if (!$menu): ?>
          <p class="text-muted mb-0">You have no menu items yet. Add your first one above.</p>
        <?php else: ?>
        <table class="table align-middle mb-0">
          <thead><tr><th>Item</th><th>Price (RM)</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($menu as $m):
            $avail = $m['availability_status'] === 'available';
            $form  = 'edit' . (int)$m['item_id']; ?>
            <tr data-item="<?= (int)$m['item_id'] ?>">
              <td class="item-edit">
                <div class="d-flex align-items-center gap-2">
                  <?php if ($m['image_path']): ?>
                    <img src="../<?= e($m['image_path']) ?>" alt="" width="40" height="40" class="rounded object-fit-cover">
                  <?php else: ?>
                    <span aria-hidden="true"><?= food_icon($m['item_name']) ?></span>
                  <?php endif; ?>
                  <input form="<?= $form ?>" class="form-control form-control-sm fw-semibold" name="item_name"
                         maxlength="100" value="<?= e($m['item_name']) ?>" aria-label="Item name" required>
                </div>
                <input form="<?= $form ?>" class="form-control form-control-sm mt-1" name="description"
                       maxlength="255" value="<?= e($m['description']) ?>" placeholder="Description (optional)" aria-label="Description">
                <!-- new photo for this item (optional); sent with the row's Save button -->
                <input form="<?= $form ?>" class="form-control form-control-sm mt-1" name="photo" type="file"
                       accept="image/jpeg,image/png,image/webp" aria-label="New photo for <?= e($m['item_name']) ?> (optional)">
              </td>
              <td><input form="<?= $form ?>" class="form-control form-control-sm qty-input" name="price" type="number"
                         step="0.10" min="0.10" max="999" value="<?= e($m['price']) ?>" aria-label="Price" required></td>
              <td><input form="<?= $form ?>" class="form-control form-control-sm qty-input" name="stock_quantity" type="number"
                         min="0" max="9999" value="<?= (int)$m['stock_quantity'] ?>" aria-label="Stock" required></td>
              <td>
                <?php if (!$avail): ?><span class="status cancelled">Sold out</span>
                <?php elseif ((int)$m['stock_quantity'] === 0): ?><span class="status pending">No stock</span>
                <?php else: ?><span class="status ready">Available</span><?php endif; ?>
              </td>
              <td class="text-nowrap">
                <form id="<?= $form ?>" method="POST" action="update_menu.php" class="d-inline" enctype="multipart/form-data">
                  <input type="hidden" name="item_id" value="<?= (int)$m['item_id'] ?>">
                  <input type="hidden" name="action" value="save">
                  <button class="btn btn-sm btn-navy">Save</button>
                </form>
                <form method="POST" action="update_menu.php" class="d-inline-block align-middle ms-2">
                  <input type="hidden" name="item_id" value="<?= (int)$m['item_id'] ?>">
                  <input type="hidden" name="action" value="availability">
                  <div class="form-check form-switch d-inline-block mb-0">
                    <input class="form-check-input auto-submit" type="checkbox" role="switch" name="available" value="1"
                           <?= $avail ? 'checked' : '' ?> aria-label="Available to order">
                  </div>
                  <noscript><button class="btn btn-sm btn-outline-secondary">Set</button></noscript>
                </form>
                <button type="button" class="btn btn-sm btn-outline-danger del ms-1"
                        data-item="<?= (int)$m['item_id'] ?>" data-name="<?= e($m['item_name']) ?>">Delete</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Delete confirmation (opened by js/app.js, which fills in the item) -->
  <div class="modal fade" id="delModal" tabindex="-1" aria-labelledby="delTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="delete_menu.php">
      <div class="modal-body">
        <h2 class="h5" id="delTitle">Delete <span id="delName">this menu item</span>?</h2>
        <p class="mb-0">Are you sure you want to delete this? It cannot be undone.</p>
        <input type="hidden" name="item_id" id="delItem">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep item</button>
        <button type="submit" class="btn btn-tapau">Delete item</button>
      </div>
    </form></div>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
