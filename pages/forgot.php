<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$flash = function_exists('consume_flash') ? consume_flash() : null;
$msg = null; $err = null; $info = null;

$tokenParam = trim($_GET['token'] ?? '');
$emailParam = trim($_GET['email'] ?? '');
$mode = ($tokenParam !== '' && $emailParam !== '') ? 'reset' : 'request';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['request_reset'])) {
    $identifier = trim($_POST['identifier'] ?? '');
    if ($identifier === '') {
      $err = 'Please enter your username or email.';
    } else {
      $stmt = $pdo->prepare("SELECT user_id, username, email, status FROM users WHERE (username=? OR email=?) LIMIT 1");
      $stmt->execute([$identifier, $identifier]);
      $user = $stmt->fetch();
      if (!$user || strcasecmp($user['status'] ?? '', 'Active') !== 0) {
        $msg = 'If the account exists and is active, a reset link has been generated below.';
      } else {
        $pdo->prepare('DELETE FROM password_resets WHERE email=?')->execute([$user['email']]);
        $rawToken = bin2hex(random_bytes(16));
        $ins = $pdo->prepare('INSERT INTO password_resets(email, token) VALUES(?, ?)');
        $ins->execute([$user['email'], $rawToken]);

        $resetLink = 'index.php?page=forgot&token=' . urlencode($rawToken) . '&email=' . urlencode($user['email']);
        $msg = 'Reset link generated (shown below for demo).';
        $info = [
          'token' => $rawToken,
          'link' => $resetLink,
        ];
      }
    }
  } elseif (isset($_POST['reset_password'])) {
    $tokenInput = trim($_POST['token'] ?? '');
    $emailInput = trim($_POST['email'] ?? '');
    $newPass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($tokenInput === '' || $emailInput === '') {
      $err = 'Invalid reset link. Please request a new one.';
    } elseif ($newPass === '' || $confirm === '') {
      $err = 'Please enter and confirm your new password.';
    } elseif ($newPass !== $confirm) {
      $err = 'Passwords do not match.';
    } elseif (strlen($newPass) < 6) {
      $err = 'Password must be at least 6 characters.';
    } else {
      $stmt = $pdo->prepare('SELECT * FROM password_resets WHERE email=? ORDER BY created_at DESC LIMIT 1');
      $stmt->execute([$emailInput]);
      $row = $stmt->fetch();
      if (!$row || !hash_equals($row['token'], $tokenInput)) {
        $err = 'Reset link expired or invalid. Please request a new one.';
      } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $upd = $pdo->prepare('UPDATE users SET password=? WHERE email=?');
        $upd->execute([$hash, $emailInput]);
        $pdo->prepare('DELETE FROM password_resets WHERE email=?')->execute([$emailInput]);
        if (function_exists('set_flash')) {
          set_flash('success', 'Password updated. Please sign in.');
        }
        header('Location: index.php?page=login');
        exit;
      }
    }
    $mode = 'reset';
    $tokenParam = $tokenInput;
    $emailParam = $emailInput;
  }
}
?>

<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6 col-xl-5">
    <div class="card card-glass p-4">
      <h1 class="h5 mb-3 text-center">Forgot Password</h1>
      <?php if ($flash): ?><div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

      <?php if ($mode === 'request'): ?>
        <form method="post" class="mt-2">
          <div class="mb-3">
            <label class="form-label">Username or Email</label>
            <input name="identifier" class="form-control" required value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>">
            <div class="form-text">For demo, the reset link will be shown after submission.</div>
          </div>
          <button class="btn btn-primary w-100" name="request_reset" value="1">Send Reset Link</button>
        </form>
        <?php if ($info): ?>
          <div class="alert alert-info mt-3">
            <div class="fw-semibold mb-1">Reset link (demo):</div>
            <div class="small text-break">Token: <code><?= htmlspecialchars($info['token']) ?></code></div>
            <div class="small text-break">Link: <a class="text-decoration-none" href="<?= htmlspecialchars($info['link']) ?>"><?= htmlspecialchars($info['link']) ?></a></div>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <form method="post" class="mt-2">
          <input type="hidden" name="token" value="<?= htmlspecialchars($tokenParam) ?>" />
          <input type="hidden" name="email" value="<?= htmlspecialchars($emailParam) ?>" />
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
          <button class="btn btn-success w-100" name="reset_password" value="1">Reset Password</button>
          <div class="d-flex justify-content-between small text-secondary mt-3">
            <a href="index.php?page=login" class="text-secondary">Back to login</a>
            <a href="index.php?page=forgot" class="text-secondary">Request new link</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
