<?php
/*
 * header.php - the page <head> and top navigation shared by every page.
 * Set before including:
 *   $page_title  text for the browser tab (optional)
 *   $root        relative path from the page to the project folder: '..' for pages in
 *                auth/, customer/ or vendor/ (the default), '.' for index.php and contact.php
 *   $active      which nav link to highlight: 'home', 'contact', 'login', 'menu', 'orders', 'cart',
 *                'dashboard' (optional)
 * Table read: cart + cart_item (only to count the cart for a logged-in student; needs $pdo).
 */
$root       = $root ?? '..';
$page_title = $page_title ?? 'TapauNiaga';
$active     = $active ?? '';
$role       = $_SESSION['role'] ?? null;

$cart_count = 0;
if ($role === 'student' && isset($pdo)) {
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(ci.quantity), 0) FROM cart c JOIN cart_item ci ON c.cart_id = ci.cart_id WHERE c.user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = (int)$stmt->fetchColumn();
}
$nav  = fn(string $key) => $active === $key ? ' active' : '';
$home = match ($role) {
    'student' => 'customer/menu.php',
    'vendor'  => 'vendor/dashboard.php',
    default   => 'index.php',
};
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($page_title) ?> · TapauNiaga</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Young+Serif&family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
<link href="<?= $root ?>/css/style.css" rel="stylesheet">
</head>
<body>
<!-- White navbar with the text logo, as in our design prototype. The links depend on the role. -->
<nav class="navbar navbar-expand-md"><div class="container">
  <a class="brand" href="<?= $root ?>/<?= $home ?>">Tapau<span>Niaga</span></a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Menu">
    <span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav">
    <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
    <?php if ($role === 'student'): ?>
      <li><a class="nav-link<?= $nav('menu') ?>" href="<?= $root ?>/customer/menu.php">Menu</a></li>
      <li><a class="nav-link<?= $nav('orders') ?>" href="<?= $root ?>/customer/orders.php">My orders</a></li>
      <li><a class="nav-link<?= $nav('contact') ?>" href="<?= $root ?>/contact.php">Contact</a></li>
      <li><a class="btn btn-tapau<?= $nav('cart') ?>" href="<?= $root ?>/customer/cart.php">Cart (<span class="cart-count"><?= $cart_count ?></span>)</a></li>
      <li><a class="nav-link" href="<?= $root ?>/auth/logout.php">Log out</a></li>
    <?php elseif ($role === 'vendor'): ?>
      <li><a class="nav-link<?= $nav('dashboard') ?>" href="<?= $root ?>/vendor/dashboard.php">Dashboard</a></li>
      <li><a class="nav-link<?= $nav('contact') ?>" href="<?= $root ?>/contact.php">Contact</a></li>
      <li><a class="nav-link" href="<?= $root ?>/auth/logout.php">Log out</a></li>
    <?php else: ?>
      <li><a class="nav-link<?= $nav('home') ?>" href="<?= $root ?>/index.php">Home</a></li>
      <li><a class="nav-link" href="<?= $root ?>/index.php#about">About</a></li>
      <li><a class="nav-link<?= $nav('contact') ?>" href="<?= $root ?>/contact.php">Contact</a></li>
      <li><a class="nav-link<?= $nav('login') ?>" href="<?= $root ?>/auth/login.php">Log in</a></li>
      <li><a class="btn btn-tapau" href="<?= $root ?>/auth/signup.php">Sign up</a></li>
    <?php endif; ?>
    </ul>
  </div>
</div></nav>
