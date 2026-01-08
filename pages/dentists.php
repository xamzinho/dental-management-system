<?php
$msg = null; $err = null;

$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$editRow = null;
if ($editId) {
  $stmt = $pdo->prepare("SELECT * FROM dentists WHERE dentist_id=? LIMIT 1");
  $stmt->execute([$editId]);
  $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (isset($_POST['delete_dentist'])) {
      $id = (int)$_POST['delete_dentist'];
      $pdo->prepare("DELETE FROM dentists WHERE dentist_id=?")->execute([$id]);
      $msg = 'Dentist deleted.';
      if ($editId === $id) { $editId = null; $editRow = null; }
    } elseif (isset($_POST['update_dentist'])) {
      $id = (int)$_POST['update_dentist'];
      $stmt = $pdo->prepare("UPDATE dentists SET first_name=?, last_name=?, specialization=?, phone=?, email=? WHERE dentist_id=?");
      $stmt->execute([
        trim($_POST['first_name'] ?? ''),
        trim($_POST['last_name'] ?? ''),
        trim($_POST['specialization'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['email'] ?? ''),
        $id,
      ]);
      $msg = 'Dentist updated.';
      $editId = $id;
      $editRow = $pdo->prepare("SELECT * FROM dentists WHERE dentist_id=?");
      $editRow->execute([$id]);
      $editRow = $editRow->fetch();
    } elseif (isset($_POST['create_dentist'])) {
      $stmt = $pdo->prepare("INSERT INTO dentists(first_name,last_name,specialization,phone,email) VALUES(?,?,?,?,?)");
      $stmt->execute([
        trim($_POST['first_name'] ?? ''),
        trim($_POST['last_name'] ?? ''),
        trim($_POST['specialization'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['email'] ?? ''),
      ]);
      $msg = 'Dentist created successfully.';
    }
  } catch (Throwable $e) { $err = $e->getMessage(); }
}

$dentists = $pdo->query("SELECT * FROM dentists ORDER BY created_at ASC LIMIT 100")->fetchAll();

$form = [
  'first_name' => $editRow['first_name'] ?? '',
  'last_name' => $editRow['last_name'] ?? '',
  'specialization' => $editRow['specialization'] ?? '',
  'phone' => $editRow['phone'] ?? '',
  'email' => $editRow['email'] ?? '',
];
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="h3 m-0">Dentists</h1>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">Error: <?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-12">
    <div class="card card-glass p-3">
      <h2 class="h5"><?= $editId ? 'Edit Dentist' : 'Add Dentist' ?></h2>
      <form method="post" class="mt-3">
        <?php if ($editId): ?>
          <input type="hidden" name="update_dentist" value="<?= (int)$editId ?>" />
        <?php else: ?>
          <input type="hidden" name="create_dentist" value="1" />
        <?php endif; ?>
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label">First Name</label>
            <input name="first_name" class="form-control" required value="<?= htmlspecialchars($form['first_name']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Last Name</label>
            <input name="last_name" class="form-control" required value="<?= htmlspecialchars($form['last_name']) ?>">
          </div>
        </div>
        <div class="mt-1">
          <label class="form-label">Specialization</label>
          <input name="specialization" class="form-control" placeholder="Specialization" value="<?= htmlspecialchars($form['specialization']) ?>">
        </div>
        <div class="row g-2 mt-1">
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input name="phone" class="form-control" value="<?= htmlspecialchars($form['phone']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($form['email']) ?>">
          </div>
        </div>
        <div class="mt-3">
          <button class="btn btn-success"><i class="bi bi-person-plus me-1"></i> <?= $editId ? 'Update Dentist' : 'Save Dentist' ?></button>
          <?php if ($editId): ?><a class="btn btn-outline-light ms-2" href="index.php?page=dentists">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-12">
    <div class="card card-glass p-3 mt-2">
      <h2 class="h6">Recent Dentists</h2>
      <div class="table-responsive mt-2">
        <table class="table table-dark table-dark-glass table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Specialization</th>
              <th>Phone</th>
              <th>Created</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$dentists): ?>
              <tr><td colspan="6" class="text-center text-secondary">No dentists yet.</td></tr>
            <?php else: $i=0; foreach ($dentists as $d): $i++; ?>
              <tr>
                <td><?= $i ?></td>
                <td><?= htmlspecialchars($d['first_name'] . ' ' . $d['last_name']) ?></td>
                <td><?= htmlspecialchars($d['specialization'] ?? '') ?></td>
                <td><?= htmlspecialchars($d['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($d['created_at']) ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-light" href="index.php?page=dentists&edit_id=<?= (int)$d['dentist_id'] ?>"><i class="bi bi-pencil"></i></a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this dentist?');">
                    <input type="hidden" name="delete_dentist" value="<?= (int)$d['dentist_id'] ?>" />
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
