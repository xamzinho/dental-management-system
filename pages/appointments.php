<?php
if (!function_exists('require_roles')) {
  require_once __DIR__ . '/../config/auth.php';
}
// RBAC: allow Admin, Doctor, Receptionist only
require_roles($pdo, ['Admin','Doctor','Receptionist']);

$msg = null; $err = null;

$role = current_role();
$isAdmin = has_role('Admin');
$isDoctor = has_role('Doctor');
$isReception = has_role('Receptionist');
$doctorDentistId = $_SESSION['user']['dentist_id'] ?? null;

// Doctors must be mapped to a dentist_id to scope their records
if ($isDoctor && !$doctorDentistId) {
  $err = 'Doctor account is missing a linked dentist profile. Contact admin.';
}

// Fetch selects with scoping
if ($isDoctor) {
  $patientsStmt = $pdo->prepare(
    "SELECT DISTINCT p.patient_id, CONCAT(p.first_name,' ',p.last_name) AS name
       FROM patients p
       JOIN appointments a ON a.patient_id = p.patient_id
      WHERE a.dentist_id = ?
      ORDER BY p.first_name, p.last_name"
  );
  $patientsStmt->execute([$doctorDentistId]);
  $patients = $patientsStmt->fetchAll();

  $dentistStmt = $pdo->prepare("SELECT dentist_id, CONCAT(first_name,' ',last_name) AS name FROM dentists WHERE dentist_id = ?");
  $dentistStmt->execute([$doctorDentistId]);
  $dentists = $dentistStmt->fetchAll();
} else {
  $patients = $pdo->query("SELECT patient_id, CONCAT(first_name,' ',last_name) AS name FROM patients ORDER BY first_name, last_name")->fetchAll();
  $dentists = $pdo->query("SELECT dentist_id, CONCAT(first_name,' ',last_name) AS name FROM dentists ORDER BY first_name, last_name")->fetchAll();
}

$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$editRow = null;
if ($editId) {
  $sql = "SELECT * FROM appointments WHERE appointment_id=?" . ($isDoctor ? " AND dentist_id=?" : "") . " LIMIT 1";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($isDoctor ? [$editId, $doctorDentistId] : [$editId]);
  $editRow = $stmt->fetch();
  if (!$editRow) { $editId = null; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (isset($_POST['delete_appointment'])) {
      $id = (int)$_POST['delete_appointment'];
      $sql = "DELETE FROM appointments WHERE appointment_id=?" . ($isDoctor ? " AND dentist_id=?" : "");
      $params = $isDoctor ? [$id, $doctorDentistId] : [$id];
      $pdo->prepare($sql)->execute($params);
      $msg = 'Appointment deleted.';
      if ($editId === $id) { $editId = null; $editRow = null; }
    } elseif (isset($_POST['update_appointment'])) {
      $id = (int)$_POST['update_appointment'];
      $dentistForSave = $isDoctor ? $doctorDentistId : (int)$_POST['dentist_id'];
      $sql = "UPDATE appointments SET patient_id=?, dentist_id=?, appointment_date=?, reason=?, status=? WHERE appointment_id=?" . ($isDoctor ? " AND dentist_id=?" : "");
      $params = [
        (int)$_POST['patient_id'],
        $dentistForSave,
        $_POST['appointment_date'],
        trim($_POST['reason'] ?? ''),
        $_POST['status'] ?? 'Scheduled',
        $id,
      ];
      if ($isDoctor) { $params[] = $doctorDentistId; }
      $stmt = $pdo->prepare($sql);
      $stmt->execute($params);
      $msg = 'Appointment updated.';
      $editId = $id;
      $editRow = $pdo->prepare("SELECT * FROM appointments WHERE appointment_id=?");
      $editRow->execute([$id]);
      $editRow = $editRow->fetch();
    } elseif (isset($_POST['create_appointment'])) {
      $dentistForSave = $isDoctor ? $doctorDentistId : (int)$_POST['dentist_id'];
      $stmt = $pdo->prepare("INSERT INTO appointments(patient_id,dentist_id,appointment_date,reason,status) VALUES(?,?,?,?,?)");
      $stmt->execute([
        (int)$_POST['patient_id'],
        $dentistForSave,
        $_POST['appointment_date'],
        trim($_POST['reason'] ?? ''),
        $_POST['status'] ?? 'Scheduled',
      ]);
      $msg = 'Appointment created successfully.';
    }
  } catch (Throwable $e) { $err = $e->getMessage(); }
}

$listSql =
  "SELECT a.appointment_id, a.appointment_date, a.status, a.reason,
          CONCAT(p.first_name,' ',p.last_name) AS patient,
          CONCAT(d.first_name,' ',d.last_name) AS dentist
     FROM appointments a
     JOIN patients p ON p.patient_id=a.patient_id
     JOIN dentists d ON d.dentist_id=a.dentist_id" .
  ($isDoctor ? " WHERE a.dentist_id=?" : "") .
  " ORDER BY a.appointment_date ASC
    LIMIT 100";
$listStmt = $pdo->prepare($listSql);
$listStmt->execute($isDoctor ? [$doctorDentistId] : []);
$list = $listStmt->fetchAll();

$form = [
  'patient_id' => $editRow['patient_id'] ?? '',
  'dentist_id' => $editRow['dentist_id'] ?? '',
  'appointment_date' => $editRow['appointment_date'] ?? '',
  'reason' => $editRow['reason'] ?? '',
  'status' => $editRow['status'] ?? '',
];
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="h3 m-0">Appointments</h1>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">Error: <?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-12">
    <div class="card card-glass p-3">
      <h2 class="h5"><?= $editId ? 'Edit Appointment' : 'New Appointment' ?></h2>
      <form method="post" class="mt-3">
        <?php if ($editId): ?>
          <input type="hidden" name="update_appointment" value="<?= (int)$editId ?>" />
        <?php else: ?>
          <input type="hidden" name="create_appointment" value="1" />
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
          <?php if ($isDoctor): ?>
            <input type="hidden" name="dentist_id" value="<?= (int)$doctorDentistId ?>">
            <input type="text" class="form-control" value="<?= htmlspecialchars($dentists[0]['name'] ?? 'My Profile') ?>" disabled>
          <?php else: ?>
            <select name="dentist_id" class="form-select" required>
              <option value="" disabled <?= $form['dentist_id']===''?'selected':''; ?>>--select--</option>
              <?php foreach ($dentists as $d): ?>
                <option value="<?= (int)$d['dentist_id'] ?>" <?= $form['dentist_id']==$d['dentist_id']?'selected':''; ?>><?= htmlspecialchars($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>
        <div class="mb-2">
          <label class="form-label">Date & Time</label>
          <input type="datetime-local" name="appointment_date" class="form-control" required value="<?= $form['appointment_date'] ? date('Y-m-d\TH:i', strtotime($form['appointment_date'])) : '' ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Reason</label>
          <input name="reason" class="form-control" placeholder="Reason for visit" value="<?= htmlspecialchars($form['reason']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select" required>
            <option value="" disabled <?= $form['status']===''?'selected':''; ?>>--select--</option>
            <option value="Scheduled" <?= $form['status']==='Scheduled'?'selected':''; ?>>Scheduled</option>
            <option value="Completed" <?= $form['status']==='Completed'?'selected':''; ?>>Completed</option>
            <option value="Cancelled" <?= $form['status']==='Cancelled'?'selected':''; ?>>Cancelled</option>
          </select>
        </div>
        <button class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i> <?= $editId ? 'Update Appointment' : 'Save Appointment' ?></button>
        <?php if ($editId): ?><a class="btn btn-outline-light ms-2" href="index.php?page=appointments">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="col-12">
    <div class="card card-glass p-3 mt-2">
      <h2 class="h6">Recent Appointments</h2>
      <div class="table-responsive mt-2">
        <table class="table table-dark table-dark-glass table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Date & Time</th>
              <th>Patient</th>
              <th>Dentist</th>
              <th>Reason</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$list): ?>
              <tr><td colspan="7" class="text-center text-secondary">No appointments yet.</td></tr>
            <?php else: $i=0; foreach ($list as $row): $i++; ?>
              <tr>
                <td><?= $i ?></td>
                <td><?= date('M d, Y h:i A', strtotime($row['appointment_date'])) ?></td>
                <td><?= htmlspecialchars($row['patient']) ?></td>
                <td><?= htmlspecialchars($row['dentist']) ?></td>
                <td><?= htmlspecialchars($row['reason'] ?? '') ?></td>
                <td>
                  <?php $badge = ['Scheduled'=>'info','Completed'=>'success','Cancelled'=>'danger'][$row['status']] ?? 'secondary'; ?>
                  <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($row['status']) ?></span>
                </td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-light" href="index.php?page=appointments&edit_id=<?= (int)$row['appointment_id'] ?>"><i class="bi bi-pencil"></i></a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this appointment?');">
                    <input type="hidden" name="delete_appointment" value="<?= (int)$row['appointment_id'] ?>" />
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
