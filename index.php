<?php
/*
 * index.php - public homepage.
 * Incoming data: none (GET).
 * Tables read: vendor + menu_item (open stalls and how many items each has available),
 *              menu_item + vendor + order_item (the most-ordered items that can still be ordered;
 *              the top two are shown on the example pickup ticket).
 * Redirect: a logged-in student goes straight to customer/menu.php, a vendor to vendor/dashboard.php.
 *           The buttons send guests to auth/signup.php or auth/login.php.
 * Layout: the hero, ticket card, About and Contact sections follow our own prototype
 *         (home page), filled with live data from the database.
 */
require __DIR__ . '/includes/session.php';
$role = $_SESSION['role'] ?? null;
if ($role === 'student') { header('Location: customer/menu.php'); exit; }
if ($role === 'vendor')  { header('Location: vendor/dashboard.php'); exit; }

require __DIR__ . '/includes/db_connect.php';
require __DIR__ . '/includes/helpers.php';

// Open stalls, with the number of items students can order right now
$stmt = $pdo->prepare(
  "SELECT v.vendor_name, v.description, COUNT(m.item_id) AS items
   FROM vendor v
   LEFT JOIN menu_item m ON m.vendor_id = v.vendor_id AND m.availability_status = ?
   WHERE v.operating_status = ?
   GROUP BY v.vendor_id, v.vendor_name, v.description   -- every non-aggregated column listed (works under ONLY_FULL_GROUP_BY)
   ORDER BY v.vendor_name");
$stmt->execute(['available', 'open']);
$stalls = $stmt->fetchAll();

// Most-ordered items (all time) from open stalls that are still available
$stmt = $pdo->prepare(
  "SELECT m.item_name, m.price, v.vendor_name, COALESCE(SUM(oi.quantity), 0) AS sold
   FROM menu_item m
   JOIN vendor v          ON m.vendor_id = v.vendor_id
   LEFT JOIN order_item oi ON oi.item_id = m.item_id
   WHERE m.availability_status = ? AND v.operating_status = ?
   GROUP BY m.item_id, m.item_name, m.price, v.vendor_name
   ORDER BY sold DESC, m.item_name
   LIMIT 3");
$stmt->execute(['available', 'open']);
$popular = $stmt->fetchAll();

// Example ticket: the next pickup slot today (UNIMAS time), or the first slot once all have passed
$now  = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuching')))->format('H:i');
$slot = PICKUP_SLOTS[0];
foreach (PICKUP_SLOTS as $s) {
    if ($s > $now) { $slot = $s; break; }
}
$ticket_items = array_slice($popular, 0, 2);

$root       = '.';
$page_title = 'Home';
$active     = 'home';
require __DIR__ . '/includes/header.php';
?>
<main class="container hero">
  <!-- HERO: headline + buttons on the left, example pickup ticket on the right -->
  <div class="row align-items-center g-4">
    <div class="col-md-7">
      <h1>Order before the lecture ends.</h1>
      <p class="lead mt-3">Pre-order from FSKPM micro-vendors, pick a collection slot, and walk straight past the queue.</p>
      <div class="d-flex flex-wrap gap-2 mt-4">
        <a class="btn btn-tapau btn-lg" href="auth/signup.php">Create account</a>
        <a class="btn btn-outline-secondary btn-lg" href="auth/login.php">Log in</a>
      </div>
    </div>
    <div class="col-md-5">
      <figure class="ticket mb-0" aria-label="Example pickup ticket">
        <div class="text-muted small">Pickup slot</div>
        <div class="slot"><?= e(date('g:i a', strtotime($slot))) ?></div>
        <div>
          <?php if ($ticket_items): ?>
            <?php foreach ($ticket_items as $t): ?><?= e($t['item_name']) ?> × 1<br><?php endforeach; ?>
          <?php else: ?>
            Your food × 1<br>
          <?php endif; ?>
        </div>
        <hr>
        <div class="d-flex justify-content-between">
          <span>Status</span>
          <?= status_badge('preparing') ?>
        </div>
      </figure>
    </div>
  </div>

  <section id="about" class="mt-5">
    <h2>About us</h2>
    <p style="max-width:60ch">TapauNiaga replaces lost messages and long queues with one shared order board for students and the FSKPM Niaga vendors.</p>
    <?php if ($stalls): ?>
      <p style="max-width:60ch">Open now:
        <?php foreach ($stalls as $i => $s): ?><?= $i ? ', ' : '' ?><strong><?= e($s['vendor_name']) ?></strong> (<?= (int)$s['items'] ?> items)<?php endforeach; ?>.
      </p>
    <?php endif; ?>
  </section>

  <section id="contact" class="mt-4 mb-4">
    <h2>Contact us</h2>
    <p>Questions? Email <a href="mailto:tapauniaga@example.com">tapauniaga@example.com</a>,
      or see our <a href="contact.php">Contact Us page</a> for our address, phone number and opening hours.</p>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
