<?php
$msg = null; $err = null;

$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$editRow = null;
if ($editId) {
  $stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id=? LIMIT 1");
  $stmt->execute([$editId]);
  $editRow = $stmt->fetch();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (isset($_POST['delete_patient'])) {
      $id = (int)$_POST['delete_patient'];
      $pdo->prepare("DELETE FROM patients WHERE patient_id=?")->execute([$id]);
      $msg = 'Patient deleted.';
      if ($editId === $id) { $editRow = null; $editId = null; }
    } elseif (isset($_POST['update_patient'])) {
      $id = (int)$_POST['update_patient'];
      $stmt = $pdo->prepare("UPDATE patients SET first_name=?, last_name=?, gender=?, birth_date=?, phone=?, email=?, address=? WHERE patient_id=?");
      $stmt->execute([
        trim($_POST['first_name'] ?? ''),
        trim($_POST['last_name'] ?? ''),
        $_POST['gender'] ?? '',
        $_POST['birth_date'] ?: null,
        trim($_POST['phone'] ?? ''),
        trim($_POST['email'] ?? ''),
        trim($_POST['address'] ?? ''),
        $id,
      ]);
      $msg = 'Patient updated.';
      $editId = $id;
      $editRow = $pdo->prepare("SELECT * FROM patients WHERE patient_id=?");
      $editRow->execute([$id]);
      $editRow = $editRow->fetch();
    } elseif (isset($_POST['create_patient'])) {
      $stmt = $pdo->prepare("INSERT INTO patients(first_name,last_name,gender,birth_date,phone,email,address)
        VALUES(?,?,?,?,?,?,?)");
      $stmt->execute([
        trim($_POST['first_name'] ?? ''),
        trim($_POST['last_name'] ?? ''),
        $_POST['gender'] ?? '',
        $_POST['birth_date'] ?: null,
        trim($_POST['phone'] ?? ''),
        trim($_POST['email'] ?? ''),
        trim($_POST['address'] ?? ''),
      ]);
      $msg = 'Patient created successfully.';
    }
  } catch (Throwable $e) { $err = $e->getMessage(); }
}

$patients = $pdo->query("SELECT * FROM patients ORDER BY patient_id ASC LIMIT 100")->fetchAll();

$form = [
  'first_name' => $editRow['first_name'] ?? '',
  'last_name' => $editRow['last_name'] ?? '',
  'gender' => $editRow['gender'] ?? '',
  'birth_date' => $editRow['birth_date'] ?? '',
  'phone' => $editRow['phone'] ?? '',
  'email' => $editRow['email'] ?? '',
  'address' => $editRow['address'] ?? '',
];
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="h3 m-0">Patients</h1>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">Error: <?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-12">
    <div class="card card-glass p-3">
      <h2 class="h5"><?= $editId ? 'Edit Patient' : 'Register New Patient' ?></h2>
      <div id="patients-alert" class="mt-2"></div>
      <form method="post" class="mt-3" id="patientForm" <?= $editId ? '' : 'data-mode="create"' ?>>
        <?php if ($editId): ?>
          <input type="hidden" name="update_patient" value="<?= (int)$editId ?>" />
        <?php else: ?>
          <input type="hidden" name="create_patient" value="1" />
        <?php endif; ?>
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label">First Name</label>
            <input name="first_name" class="form-control" placeholder="First name" required value="<?= htmlspecialchars($form['first_name']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Last Name</label>
            <input name="last_name" class="form-control" placeholder="Last name" required value="<?= htmlspecialchars($form['last_name']) ?>">
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select" required>
              <option value="" disabled <?= $form['gender']===''?'selected':''; ?>>--select--</option>
              <option value="Male" <?= $form['gender']==='Male'?'selected':''; ?>>Male</option>
              <option value="Female" <?= $form['gender']==='Female'?'selected':''; ?>>Female</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Birth Date</label>
            <input type="date" name="birth_date" class="form-control" value="<?= htmlspecialchars($form['birth_date']) ?>">
          </div>
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input name="phone" class="form-control" placeholder="Phone number" value="<?= htmlspecialchars($form['phone']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="Email address" value="<?= htmlspecialchars($form['email']) ?>">
          </div>
        </div>
        <div class="mt-2">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2" placeholder="Address (street, city, country)"><?= htmlspecialchars($form['address']) ?></textarea>
        </div>
        <div class="mt-3">
          <button class="btn btn-success"><i class="bi bi-person-plus me-1"></i> <?= $editId ? 'Update Patient' : 'Save Patient' ?></button>
          <?php if ($editId): ?>
            <a class="btn btn-outline-light ms-2" href="index.php?page=patients">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-12">
    <div class="card card-glass p-3 mt-2">
      <div class="d-flex align-items-center justify-content-between"><h2 class="h6 m-0">Recent Patients</h2></div>
      <div class="table-responsive mt-2">
        <table class="table table-dark table-dark-glass table-hover align-middle" id="patientsTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Gender</th>
              <th>Phone</th>
              <th>Email</th>
              <th>Address</th>
              <th>Created</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="patients-list">
            <?php if (!$patients): ?>
              <tr><td colspan="8" class="text-center text-secondary">No patients yet.</td></tr>
            <?php else: $i=0; foreach ($patients as $p): $i++; ?>
              <tr>
                <td><?= $i ?></td>
                <td><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></td>
                <td><?= htmlspecialchars($p['gender']) ?></td>
                <td><?= htmlspecialchars($p['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['email'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['address'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['created_at']) ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-light" href="index.php?page=patients&edit_id=<?= (int)$p['patient_id'] ?>">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this patient?');">
                    <input type="hidden" name="delete_patient" value="<?= (int)$p['patient_id'] ?>" />
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
