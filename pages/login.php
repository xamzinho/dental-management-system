<?php
// Ensure session is available before using auth helpers
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$flash = function_exists('consume_flash') ? consume_flash() : null;
$msg = null; $err = null;

// Redirect if already signed in
if (function_exists('is_logged_in') && is_logged_in()) {
  header('Location: index.php?page=dashboard');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $remember = !empty($_POST['remember']);

  try {
    if ($username === '' || $password === '') {
      throw new RuntimeException('Username and password are required.');
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) {
      throw new RuntimeException('Incorrect username or password.');
    }
    if (strtolower($user['status'] ?? '') !== 'active' && ($user['status'] ?? '') !== 'Active') {
      throw new RuntimeException('Account is not active.');
    }
    if (!password_verify($password, $user['password'])) {
      throw new RuntimeException('Incorrect username or password.');
    }

    login_user($pdo, $user, $remember);
    $landing = role_homepage($user['user_type'] ?? '');
    header('Location: index.php?page=' . urlencode($landing));
    exit;
  } catch (Throwable $e) {
    $err = $e->getMessage();
  }
}
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-4">
    <div class="card card-glass p-4">
      <h1 class="h4 mb-3 text-center">Sign In</h1>
      <?php if ($flash): ?><div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

      <form method="post">
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input name="username" class="form-control" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="remember" name="remember" <?= !empty($_POST['remember']) ? 'checked' : '' ?> />
          <label class="form-check-label" for="remember">Remember me</label>
        </div>
        <button class="btn btn-primary w-100">Sign In</button>
        <div class="d-flex justify-content-between align-items-center small text-secondary mt-3">
          <a href="index.php?page=forgot" class="text-secondary">Forgot password?</a>
          <a href="index.php?page=register" class="text-secondary">Sign up</a>
        </div>
      </form>
    </div>
  </div>
</div>
