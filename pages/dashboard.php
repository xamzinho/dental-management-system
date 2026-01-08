<?php
// Counts
$counts = [
  'patients' => 0,
  'dentists' => 0,
  'appointments' => 0
];
foreach (['patients','dentists','appointments'] as $tbl) {
  $stmt = $pdo->query("SELECT COUNT(*) AS c FROM {$tbl}");
  $counts[$tbl] = (int)($stmt->fetch()['c'] ?? 0);
}

// Upcoming appointments
$upcoming = $pdo->query(
  "SELECT a.appointment_id, a.appointment_date, a.status,
          CONCAT(p.first_name,' ',p.last_name) AS patient,
          CONCAT(d.first_name,' ',d.last_name) AS dentist
     FROM appointments a
     JOIN patients p ON p.patient_id=a.patient_id
     JOIN dentists d ON d.dentist_id=a.dentist_id
    WHERE a.appointment_date >= NOW()
    ORDER BY a.appointment_date ASC
    LIMIT 8"
)->fetchAll();
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="h3 m-0">Dashboard</h1>
  <div>
    <a href="index.php?page=appointments" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New Appointment</a>
    <a href="index.php?page=patients" class="btn btn-outline-light ms-2"><i class="bi bi-person-plus me-1"></i> New Patient</a>
  </div>
  </div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card card-glass p-3">
      <div class="d-flex align-items-center">
        <div class="me-3"><i class="bi bi-people fs-2 text-info"></i></div>
        <div>
          <div class="text-secondary small">Patients</div>
          <div class="fs-4 fw-bold"><?= number_format($counts['patients']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-glass p-3">
      <div class="d-flex align-items-center">
        <div class="me-3"><i class="bi bi-person-badge fs-2 text-warning"></i></div>
        <div>
          <div class="text-secondary small">Dentists</div>
          <div class="fs-4 fw-bold"><?= number_format($counts['dentists']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-glass p-3">
      <div class="d-flex align-items-center">
        <div class="me-3"><i class="bi bi-calendar-week fs-2 text-success"></i></div>
        <div>
          <div class="text-secondary small">Appointments</div>
          <div class="fs-4 fw-bold"><?= number_format($counts['appointments']) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card card-glass p-3">
  <div class="d-flex align-items-center mb-2">
    <h2 class="h5 m-0">Upcoming Appointments</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-dark table-dark-glass table-hover align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>Date & Time</th>
          <th>Patient</th>
          <th>Dentist</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$upcoming): ?>
          <tr><td colspan="5" class="text-center text-secondary">No upcoming appointments.</td></tr>
        <?php else: foreach ($upcoming as $row): ?>
          <tr>
            <td><?= (int)$row['appointment_id'] ?></td>
            <td><?= date('M d, Y h:i A', strtotime($row['appointment_date'])) ?></td>
            <td><?= htmlspecialchars($row['patient']) ?></td>
            <td><?= htmlspecialchars($row['dentist']) ?></td>
            <td>
              <?php
                $status = $row['status'];
                $badge = ['Scheduled'=>'info','Completed'=>'success','Cancelled'=>'danger'][$status] ?? 'secondary';
              ?>
              <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($status) ?></span>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
