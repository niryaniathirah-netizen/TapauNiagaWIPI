<?php
/*
 * login.php - authenticates a user and starts a secure session.
 * Incoming data: POST email, password.
 * Tables affected: user (SELECT), vendor (SELECT, vendors only).
 * Redirect: student -> customer/menu.php, vendor -> vendor/dashboard.php; back here with an error if login fails.
 */
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT user_id, full_name, password, role FROM user WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);   // prevents session fixation
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];

        if ($user['role'] === 'vendor') {
            $stmt = $pdo->prepare('SELECT vendor_id FROM vendor WHERE user_id = ?');
            $stmt->execute([$user['user_id']]);
            $_SESSION['vendor_id'] = $stmt->fetchColumn() ?: null;
            header('Location: ../vendor/dashboard.php');
        } else {
            header('Location: ../customer/menu.php');
        }
        exit;
    }
    $error = 'Invalid email or password.';
}
$page_title = 'Log in';
$active     = 'login';
require __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <form class="panel auth" method="POST" action="login.php">
    <h1 class="h3 mb-3">Welcome back</h1>
    <?php if (isset($_GET['registered'])): ?><div class="flash ok">Account created. Please log in.</div><?php endif; ?>
    <?php if (isset($_GET['denied'])): ?><div class="flash err">Please log in to continue.</div><?php endif; ?>
    <?php if ($error): ?><div class="flash err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" id="email" name="email" type="email" required autocomplete="email"
           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    <label class="form-label" for="pw">Password</label>
    <input class="form-control mb-4" id="pw" name="password" type="password" required autocomplete="current-password">
    <button class="btn btn-tapau w-100" type="submit">Log in</button>
    <p class="mt-3 mb-0 small">New here? <a href="signup.php">Create an account</a></p>
  </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>