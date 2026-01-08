<?php
$patients = $pdo->query("SELECT patient_id, CONCAT(first_name,' ',last_name) AS name FROM patients ORDER BY first_name, last_name")->fetchAll();
$dentists = $pdo->query("SELECT dentist_id, CONCAT(first_name,' ',last_name) AS name FROM dentists ORDER BY first_name, last_name")->fetchAll();

$msg = null; $err = null;

$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$editRow = null;
if ($editId) {
  $stmt = $pdo->prepare("SELECT * FROM treatments WHERE treatment_id=? LIMIT 1");
  $stmt->execute([$editId]);
  $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (isset($_POST['delete_treatment'])) {
      $id = (int)$_POST['delete_treatment'];
      $pdo->prepare("DELETE FROM treatments WHERE treatment_id=?")->execute([$id]);
      $msg = 'Treatment deleted.';
      if ($editId === $id) { $editId = null; $editRow = null; }
    } elseif (isset($_POST['update_treatment'])) {
      $id = (int)$_POST['update_treatment'];
      $stmt = $pdo->prepare("UPDATE treatments SET patient_id=?, dentist_id=?, treatment_name=?, treatment_date=?, cost=?, notes=? WHERE treatment_id=?");
      $stmt->execute([
        (int)$_POST['patient_id'],
        (int)$_POST['dentist_id'],
        trim($_POST['treatment_name'] ?? ''),
        $_POST['treatment_date'],
        (float)$_POST['cost'],
        trim($_POST['notes'] ?? ''),
        $id,
      ]);
      $msg = 'Treatment updated.';
      $editId = $id;
      $editRow = $pdo->prepare("SELECT * FROM treatments WHERE treatment_id=?");
      $editRow->execute([$id]);
      $editRow = $editRow->fetch();
    } elseif (isset($_POST['create_treatment'])) {
      $stmt = $pdo->prepare("INSERT INTO treatments(patient_id,dentist_id,treatment_name,treatment_date,cost,notes) VALUES(?,?,?,?,?,?)");
      $stmt->execute([
        (int)$_POST['patient_id'],
        (int)$_POST['dentist_id'],
        trim($_POST['treatment_name'] ?? ''),
        $_POST['treatment_date'],
        (float)$_POST['cost'],
        trim($_POST['notes'] ?? ''),
      ]);
      $msg = 'Treatment saved successfully.';
    }
  } catch (Throwable $e) { $err = $e->getMessage(); }
}

$list = $pdo->query(
  "SELECT t.treatment_id, t.treatment_name, t.treatment_date, t.cost, t.notes,
          CONCAT(p.first_name,' ',p.last_name) AS patient,
          CONCAT(d.first_name,' ',d.last_name) AS dentist,
          t.patient_id, t.dentist_id
     FROM treatments t
     JOIN patients p ON p.patient_id=t.patient_id
     JOIN dentists d ON d.dentist_id=t.dentist_id
    ORDER BY t.treatment_date ASC, t.created_at ASC
    LIMIT 100"
)->fetchAll();

$form = [
  'patient_id' => $editRow['patient_id'] ?? '',
  'dentist_id' => $editRow['dentist_id'] ?? '',
  'treatment_name' => $editRow['treatment_name'] ?? '',
  'treatment_date' => $editRow['treatment_date'] ?? '',
  'cost' => $editRow['cost'] ?? '',
  'notes' => $editRow['notes'] ?? '',
];
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="h3 m-0">Treatments</h1>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">Error: <?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-12">
    <div class="card card-glass p-3">
      <h2 class="h5"><?= $editId ? 'Edit Treatment' : 'Add Treatment' ?></h2>
      <form method="post" class="mt-3">
        <?php if ($editId): ?>
          <input type="hidden" name="update_treatment" value="<?= (int)$editId ?>" />
        <?php else: ?>
          <input type="hidden" name="create_treatment" value="1" />
        <?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Patient</label>
          <select name="patient_id" class="form-select" required>
            <option value="" disabled <?= $form['patient_id']===''?'selected':''; ?>>--select--</option>
            <?php foreach ($patients as $p): ?>
              <option value="<?= (int)$p['patient_id'] ?>" <?= $form['patient_id']==$p['patient_id']?'selected':''; ?>><?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Dentist</label>
          <select name="dentist_id" class="form-select" required>
            <option value="" disabled <?= $form['dentist_id']===''?'selected':''; ?>>--select--</option>
            <?php foreach ($dentists as $d): ?>
              <option value="<?= (int)$d['dentist_id'] ?>" <?= $form['dentist_id']==$d['dentist_id']?'selected':''; ?>><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Treatment</label>
          <input name="treatment_name" class="form-control" placeholder="Treatment name" required value="<?= htmlspecialchars($form['treatment_name']) ?>">
        </div>
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label">Date</label>
            <input type="date" name="treatment_date" class="form-control" required value="<?= htmlspecialchars($form['treatment_date']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Cost</label>
            <input type="number" step="0.01" name="cost" class="form-control" required value="<?= htmlspecialchars($form['cost']) ?>">
          </div>
        </div>
        <div class="mb-3 mt-1">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($form['notes']) ?></textarea>
        </div>
        <button class="btn btn-primary"><i class="bi bi-clipboard2-plus me-1"></i> <?= $editId ? 'Update Treatment' : 'Save Treatment' ?></button>
        <?php if ($editId): ?><a class="btn btn-outline-light ms-2" href="index.php?page=treatments">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="col-12">
    <div class="card card-glass p-3 mt-2">
      <h2 class="h6">Recent Treatments</h2>
      <div class="table-responsive mt-2">
        <table class="table table-dark table-dark-glass table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Date</th>
              <th>Patient</th>
              <th>Dentist</th>
              <th>Treatment</th>
              <th>Cost</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$list): ?>
              <tr><td colspan="7" class="text-center text-secondary">No treatments yet.</td></tr>
            <?php else: $i=0; foreach ($list as $row): $i++; ?>
              <tr>
                <td><?= $i ?></td>
                <td><?= htmlspecialchars($row['treatment_date']) ?></td>
                <td><?= htmlspecialchars($row['patient']) ?></td>
                <td><?= htmlspecialchars($row['dentist']) ?></td>
                <td><?= htmlspecialchars($row['treatment_name']) ?></td>
                <td>$<?= number_format($row['cost'], 2) ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-light" href="index.php?page=treatments&edit_id=<?= (int)$row['treatment_id'] ?>"><i class="bi bi-pencil"></i></a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this treatment?');">
                    <input type="hidden" name="delete_treatment" value="<?= (int)$row['treatment_id'] ?>" />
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
