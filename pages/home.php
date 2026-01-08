<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$flash = function_exists('consume_flash') ? consume_flash() : null;
?>

<div class="row align-items-center g-4">
  <div class="col-lg-7">
    <div class="card card-glass p-4">
      <div class="d-flex align-items-center mb-3">
        <i class="bi bi-hospital me-2 fs-3 text-primary"></i>
        <h1 class="h4 m-0">Dental Management System</h1>
      </div>
      <p class="text-secondary mb-3">Manage patients, appointments, treatments, payments, and staff from a single dashboard. Sign up to get started, then log in to access the control panel.</p>
      <ul class="text-secondary small ps-3">
        <li>Secure login with sessions, remember-me cookies, and auto timeout</li>
        <li>CRUD for patients, dentists, appointments, treatments, and payments</li>
        <li>MySQL-backed data with prepared statements</li>
      </ul>
      <div class="mt-3">
        <a class="btn btn-primary me-2" href="index.php?page=register"><i class="bi bi-person-plus me-1"></i> Create Account</a>
        <a class="btn btn-outline-light" href="index.php?page=login"><i class="bi bi-box-arrow-in-right me-1"></i> Sign In</a>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <?php if ($flash): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>
    <div class="card card-glass p-4">
      <h2 class="h6 text-uppercase text-secondary mb-3">Quick Stats</h2>
      <div class="row g-2">
        <div class="col-6">
          <div class="p-3 rounded-3" style="background: rgba(59,130,246,.08); border: 1px solid rgba(59,130,246,.2);">
            <div class="text-secondary small">Patients</div>
            <div class="fs-4 fw-bold text-white">Manage</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3" style="background: rgba(16,185,129,.08); border: 1px solid rgba(16,185,129,.2);">
            <div class="text-secondary small">Appointments</div>
            <div class="fs-4 fw-bold text-white">Schedule</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3 mt-2" style="background: rgba(234,179,8,.08); border: 1px solid rgba(234,179,8,.2);">
            <div class="text-secondary small">Payments</div>
            <div class="fs-4 fw-bold text-white">Track</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3 mt-2" style="background: rgba(244,63,94,.08); border: 1px solid rgba(244,63,94,.2);">
            <div class="text-secondary small">Treatments</div>
            <div class="fs-4 fw-bold text-white">Record</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
