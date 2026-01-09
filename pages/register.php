<?php
if (!function_exists('consume_flash')) { require __DIR__ . '/../config/auth.php'; }
$flash = consume_flash();
$dentists = $pdo->query("SELECT dentist_id, CONCAT(first_name,' ',last_name) AS name FROM dentists ORDER BY first_name, last_name")->fetchAll();

$msg = null; $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $first = trim($_POST['first_name'] ?? '');
  $last = trim($_POST['last_name'] ?? '');
  $sex = $_POST['sex'] ?? '';
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm = $_POST['confirm_password'] ?? '';
  $phone = trim($_POST['phone'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $user_type = $_POST['user_type'] ?? '';
  $status = $_POST['status'] ?? '';
  $picturePath = null;
  $dentistId = isset($_POST['dentist_id']) && $_POST['dentist_id'] !== '' ? (int)$_POST['dentist_id'] : null;
  $defaultAvatars = [
    'Admin' => 'assets/img/avatars/admin.svg',
    'Doctor' => 'assets/img/avatars/doctor.svg',
    'Receptionist' => 'assets/img/avatars/receptionist.svg',
  ];

  try {
    // Basic validation
    if ($first === '' || $last === '' || $username === '' || $password === '') {
      throw new RuntimeException('First name, last name, username, and password are required.');
    }
    if ($password !== $confirm) {
      throw new RuntimeException('Password and confirm password do not match.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      throw new RuntimeException('Please provide a valid email address.');
    }
    if (!in_array($sex, ['Male','Female'], true)) {
      throw new RuntimeException('Sex must be Male or Female.');
    }
    if (!in_array($user_type, ['Admin','Doctor','Receptionist','Nurse'], true)) {
      throw new RuntimeException('Invalid user type selected.');
    }
    if ($user_type === 'Doctor') {
      if (!$dentistId) {
        throw new RuntimeException('Doctor accounts must be linked to an existing dentist profile.');
      }
      $dentCheck = $pdo->prepare('SELECT dentist_id FROM dentists WHERE dentist_id=? LIMIT 1');
      $dentCheck->execute([$dentistId]);
      if (!$dentCheck->fetch()) {
        throw new RuntimeException('Selected dentist profile not found.');
      }
    } else {
      $dentistId = null;
    }
    if (!in_array($status, ['Active','Inactive'], true)) {
      throw new RuntimeException('Invalid status selected.');
    }

    // Check username/email uniqueness
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE username=? OR email=? LIMIT 1');
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
      throw new RuntimeException('Username or email already exists.');
    }

    // Handle profile picture upload (optional)
    if (!empty($_FILES['profile_picture']['name'])) {
      $file = $_FILES['profile_picture'];
      if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Profile picture upload failed.');
      }
      if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Profile picture must be under 2MB.');
      }
      $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
      $mime = mime_content_type($file['tmp_name']);
      if (!isset($allowed[$mime])) {
        throw new RuntimeException('Profile picture must be a JPG or PNG.');
      }
      $ext = $allowed[$mime];
      $uploadDir = dirname(__DIR__) . '/uploads/avatars';
      if (!is_dir($uploadDir)) { mkdir($uploadDir, 0775, true); }
      $baseName = 'avatar_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
      $dest = $uploadDir . '/' . $baseName;
      if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to save profile picture.');
      }
      $picturePath = 'uploads/avatars/' . $baseName;
    }
    // If no upload, set role-based default avatar if available
    if (!$picturePath && isset($defaultAvatars[$user_type])) {
      $picturePath = $defaultAvatars[$user_type];
    }

    // Insert user
    $hash = password_hash($password, PASSWORD_BCRYPT);
  $ins = $pdo->prepare('INSERT INTO users(first_name,last_name,sex,phone,email,username,password,user_type,dentist_id,status,profile_picture) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
  $ins->execute([$first, $last, $sex, $phone, $email, $username, $hash, $user_type, $dentistId, $status, $picturePath]);

    set_flash('success', 'Account created. Please sign in.');
    header('Location: index.php?page=login');
    exit;
  } catch (Throwable $e) {
    $err = $e->getMessage();
  }
}
?>

<div class="row justify-content-center">
  <div class="col-lg-8 col-xl-7">
    <div class="card card-glass p-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 m-0">Create Account</h1>
        <a class="small text-secondary" href="index.php?page=login">Already have an account? Sign in</a>
      </div>
      <?php if ($flash): ?><div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label">First Name</label>
            <input name="first_name" class="form-control" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Last Name</label>
            <input name="last_name" class="form-control" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Sex</label>
            <select name="sex" class="form-select" required>
              <option value="" disabled <?= (($_POST['sex'] ?? '')==='')?'selected':''; ?>>--select--</option>
              <option value="Male" <?= (($_POST['sex'] ?? '')==='Male')?'selected':''; ?>>Male</option>
              <option value="Female" <?= (($_POST['sex'] ?? '')==='Female')?'selected':''; ?>>Female</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">User Type</label>
            <select name="user_type" class="form-select" required>
              <option value="" disabled <?= (($_POST['user_type'] ?? '')==='')?'selected':''; ?>>--select--</option>
              <option value="Admin" <?= (($_POST['user_type'] ?? '')==='Admin')?'selected':''; ?>>Admin</option>
              <option value="Doctor" <?= (($_POST['user_type'] ?? '')==='Doctor')?'selected':''; ?>>Doctor</option>
              <option value="Receptionist" <?= (($_POST['user_type'] ?? '')==='Receptionist')?'selected':''; ?>>Receptionist</option>
            </select>
          </div>
        </div>
        <div class="row g-2 mt-1 <?= (($_POST['user_type'] ?? '')==='Doctor')?'':'d-none'; ?>" id="dentist-link-row">
          <div class="col-md-12">
            <label class="form-label">Link to Dentist Profile (Doctors only)</label>
            <select name="dentist_id" class="form-select">
              <option value="" disabled <?= ($dentistId ?? null)?'':'selected'; ?>>--select dentist--</option>
              <?php foreach ($dentists as $d): ?>
                <option value="<?= (int)$d['dentist_id'] ?>" <?= (($dentistId ?? null)==$d['dentist_id'])?'selected':''; ?>><?= htmlspecialchars($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Required when creating Doctor accounts so appointments can be scoped.</div>
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Username</label>
            <input name="username" class="form-control" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Profile Picture</label>
            <input type="file" name="profile_picture" class="form-control" accept="image/*">
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Status</label>
            <select name="status" class="form-select" required>
              <option value="" disabled <?= (($_POST['status'] ?? '')==='')?'selected':''; ?>>--select--</option>
              <option value="Active" <?= (($_POST['status'] ?? '')==='Active')?'selected':''; ?>>Active</option>
              <option value="Inactive" <?= (($_POST['status'] ?? '')==='Inactive')?'selected':''; ?>>Inactive</option>
            </select>
          </div>
          <div class="col-md-6 d-flex align-items-end justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-light">Reset</button>
            <button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Submit</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function() {
  const role = document.querySelector('select[name="user_type"]');
  const row = document.getElementById('dentist-link-row');
  const select = row ? row.querySelector('select[name="dentist_id"]') : null;

  function syncDentistVisibility() {
    const isDoctor = role && role.value === 'Doctor';
    if (row) { row.classList.toggle('d-none', !isDoctor); }
    if (select) { select.required = !!isDoctor; if (!isDoctor) { select.value = ''; } }
  }

  if (role) {
    role.addEventListener('change', syncDentistVisibility);
    syncDentistVisibility();
  }
})();
</script>
