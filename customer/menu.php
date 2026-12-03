<?php
/*
 * menu.php - lists the food from every open stall so the student can add it to their cart.
 * Incoming data: GET q (optional search text, max 50 characters); user_id from the session.
 * Tables read: menu_item, vendor, inventory (JOIN). The search matches item name,
 *              description or stall name with LIKE, passed as a ? parameter (never pasted into the SQL).
 * Redirect: none. Each "Add to cart" button posts to add_to_cart.php (quantity 1;
 *           the student changes quantities in the cart).
 */
require __DIR__ . '/../includes/auth_guard.php';
require_role('student');
require __DIR__ . '/../includes/db_connect.php';
require __DIR__ . '/../includes/helpers.php';

$q = mb_substr(trim($_GET['q'] ?? ''), 0, 50);
// Escape LIKE wildcards so "%" or "_" typed by the student are searched literally
$like = '%' . addcslashes($q, '%_\\') . '%';

$stmt = $pdo->prepare(
  "SELECT m.item_id, m.item_name, m.description, m.image_path, m.price, m.availability_status,
          v.vendor_id, v.vendor_name, COALESCE(i.stock_quantity, 0) AS stock_quantity
   FROM menu_item m
   JOIN vendor v         ON m.vendor_id = v.vendor_id
   LEFT JOIN inventory i ON m.item_id = i.item_id
   WHERE v.operating_status = ? AND m.availability_status <> ?
     AND (m.item_name LIKE ? OR m.description LIKE ? OR v.vendor_name LIKE ?)
   ORDER BY v.vendor_name, m.item_name");
$stmt->execute(['open', 'unavailable', $like, $like, $like]);
$items  = $stmt->fetchAll();
$stalls = array_unique(array_column($items, 'vendor_name'));

$page_title = 'Menu';
$active     = 'menu';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-4">
  <h1 class="h2">Today's menu</h1>
  <p class="text-muted">Pick a stall, add what you want, then choose a pickup time in your cart.</p>
  <?php show_flash(); ?>

  <!-- Search: GET menu.php?q=... (handled at the top of this file) -->
  <form class="d-flex flex-wrap gap-2 mb-3" method="GET" action="menu.php" role="search">
    <label class="visually-hidden" for="q">Search food or stall</label>
    <input class="form-control flex-grow-1" style="max-width:420px" id="q" name="q" type="search"
           maxlength="50" placeholder="Search food or stall, e.g. laksa" value="<?= e($q) ?>">
    <button class="btn btn-tapau" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline-secondary" href="menu.php">Clear</a><?php endif; ?>
  </form>

  <?php if (!$items && $q !== ''): ?>
    <div class="panel"><p class="text-muted mb-0">No food matches "<?= e($q) ?>". <a href="menu.php">Show the full menu</a>.</p></div>
  <?php elseif (!$items): ?>
    <div class="panel"><p class="text-muted mb-0">No stalls are open right now. Check back later.</p></div>
  <?php else: ?>
    <div id="chips" class="chips mb-3">
      <button type="button" class="stall-chip on" data-s="All">All</button>
      <?php foreach ($stalls as $s): ?>
        <button type="button" class="stall-chip" data-s="<?= e($s) ?>"><?= e($s) ?></button>
      <?php endforeach; ?>
    </div>

    <div id="menuGrid" class="row g-3">
      <?php foreach ($items as $m):
        $stock   = (int)$m['stock_quantity'];
        $can_buy = $m['availability_status'] === 'available' && $stock > 0; ?>
        <div class="col-6 col-md-4 col-lg-3" data-vendor="<?= e($m['vendor_name']) ?>">
          <!-- food card as in the prototype: yellow tile, name, stall, price, full-width button -->
          <div class="food <?= $can_buy ? '' : 'soldout' ?>">
            <!-- vendor's photo if there is one, otherwise the emoji tile -->
            <div class="thumb" aria-hidden="true">
              <?php if ($m['image_path']): ?>
                <img src="../<?= e($m['image_path']) ?>" alt="" loading="lazy">
              <?php else: ?>
                <?= food_icon($m['item_name']) ?>
              <?php endif; ?>
            </div>
            <div class="body">
              <h2 class="food-name"><?= e($m['item_name']) ?></h2>
              <small class="text-muted"><?= e($m['vendor_name']) ?></small>
              <?php if ($m['description']): ?><small class="text-muted"><?= e($m['description']) ?></small><?php endif; ?>
              <?php if ($can_buy && $stock <= 5): ?><small class="text-danger">Only <?= $stock ?> left</small><?php endif; ?>
              <span class="price">RM <?= number_format($m['price'], 2) ?></span>
              <form method="POST" action="add_to_cart.php" class="add-form">
                <input type="hidden" name="item_id" value="<?= (int)$m['item_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button class="btn btn-tapau w-100" type="submit" <?= $can_buy ? '' : 'disabled' ?>
                        aria-label="<?= $can_buy ? 'Add ' . e($m['item_name']) . ' to cart' : e($m['item_name']) . ' is sold out' ?>">
                  <?= $can_buy ? 'Add to cart' : 'Sold out' ?>
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
