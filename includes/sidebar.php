<?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>
<?php $isLogged = isset($_SESSION['user']); $role = $_SESSION['user']['role'] ?? null; ?>
<?php
$isAdmin = strcasecmp($role ?? '', 'Admin') === 0;
$isDoctor = strcasecmp($role ?? '', 'Doctor') === 0;
$isReception = strcasecmp($role ?? '', 'Receptionist') === 0;
?>

<aside class="sidebar d-flex flex-column p-3">
  <a href="index.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-decoration-none">
    <span class="fs-5 fw-semibold text-white"><i class="bi bi-hospital me-2"></i>Dental CMS</span>
  </a>
  <hr class="text-secondary" />
  <ul class="nav nav-pills flex-column mb-auto">
    <li class="nav-item"><a class="nav-link" href="index.php?page=home"><i class="bi bi-house me-2"></i>Home</a></li>
    <?php if ($isLogged): ?>
      <?php if ($isAdmin || $isDoctor): ?>
        <li class="nav-item"><a class="nav-link" href="index.php?page=dashboard"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
      <?php endif; ?>

      <?php if ($isAdmin || $isDoctor || $isReception): ?>
        <li><a class="nav-link" href="index.php?page=patients"><i class="bi bi-people me-2"></i>Patients</a></li>
        <li><a class="nav-link" href="index.php?page=appointments"><i class="bi bi-calendar-event me-2"></i>Appointments</a></li>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <li><a class="nav-link" href="index.php?page=dentists"><i class="bi bi-person-badge me-2"></i>Dentists</a></li>
      <?php endif; ?>

      <?php if ($isAdmin || $isDoctor): ?>
        <li><a class="nav-link" href="index.php?page=treatments"><i class="bi bi-clipboard2-pulse me-2"></i>Treatments</a></li>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <li><a class="nav-link" href="index.php?page=payments"><i class="bi bi-cash-coin me-2"></i>Payments</a></li>
      <?php endif; ?>
    <?php else: ?>
      <li><a class="nav-link" href="index.php?page=login"><i class="bi bi-box-arrow-in-right me-2"></i>Login</a></li>
      <li><a class="nav-link" href="index.php?page=register"><i class="bi bi-person-plus me-2"></i>Register</a></li>
    <?php endif; ?>
  </ul>
  <hr class="text-secondary" />
  <div class="d-flex align-items-center justify-content-between text-white fs-6">
    <div>
      <?php if ($isLogged): ?>
        <span><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['user']['username']) ?></span>
        <span class="ms-2 badge bg-secondary"><?= htmlspecialchars($_SESSION['user']['role']) ?></span>
      <?php else: ?>
        <span>Guest</span>
      <?php endif; ?>
    </div>
    <div>
      <?php if ($isLogged): ?>
        <a href="logout.php" class="text-white text-decoration-none fs-5" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
      <?php else: ?>
        <a href="index.php?page=login" class="text-white text-decoration-none fs-5" title="Login"><i class="bi bi-box-arrow-in-right"></i></a>
      <?php endif; ?>
    </div>
  </div>
  <!-- Version footer removed -->
</aside>
