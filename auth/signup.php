<?php
/*
 * signup.php - registers a new student account.
 * Incoming data: POST full_name, email, phone_number, password, confirm_password.
 * Table affected: user (SELECT to check duplicate email, then INSERT).
 * Redirect: to login.php?registered=1 on success; stays on this page with errors otherwise.
 */
require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../includes/db_connect.php';

$errors = [];
$full_name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone_number'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // mb_strlen counts characters (like VARCHAR(100)), not bytes, so names with accents/emoji are measured correctly
    if ($full_name === '' || mb_strlen($full_name) > 100) $errors[] = 'Enter your full name (max 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) $errors[] = 'Enter a valid email (max 100 characters).';
    if ($phone !== '' && !preg_match('/^[0-9+\- ]{7,15}$/', $phone)) $errors[] = 'Phone number must be 7-15 digits.';
    if (strlen($password) < 8)   $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)  $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT user_id FROM user WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'That email is already registered.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        try {
            // Role is forced to 'student' here, never taken from the form.
            $stmt = $pdo->prepare("INSERT INTO user (full_name, email, password, phone_number, role) VALUES (?, ?, ?, ?, 'student')");
            $stmt->execute([$full_name, $email, $hash, $phone === '' ? null : $phone]);
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Could not create the account. Please try again.';
        }
    }
}
$page_title = 'Sign up';
require __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <form class="panel auth" method="POST" action="signup.php">
    <h1 class="h3 mb-3">Create your account</h1>
    <?php foreach ($errors as $err): ?>
      <div class="flash err"><?= htmlspecialchars($err) ?></div>
    <?php endforeach; ?>
    <label class="form-label" for="fn">Full name</label>
    <input class="form-control mb-3" id="fn" name="full_name" maxlength="100" required value="<?= htmlspecialchars($full_name) ?>">
    <label class="form-label" for="em">Email</label>
    <input class="form-control mb-3" id="em" name="email" type="email" maxlength="100" required autocomplete="email" value="<?= htmlspecialchars($email) ?>">
    <label class="form-label" for="ph">Phone (optional)</label>
    <input class="form-control mb-3" id="ph" name="phone_number" type="tel" value="<?= htmlspecialchars($phone) ?>">
    <label class="form-label" for="p1">Password</label>
    <input class="form-control mb-3" id="p1" name="password" type="password" minlength="8" required autocomplete="new-password">
    <label class="form-label" for="p2">Confirm password</label>
    <input class="form-control mb-4" id="p2" name="confirm_password" type="password" minlength="8" required autocomplete="new-password">
    <button class="btn btn-tapau w-100" type="submit">Sign up</button>
    <p class="mt-3 mb-0 small">Already registered? <a href="login.php">Log in</a></p>
  </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
