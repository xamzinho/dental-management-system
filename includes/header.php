<?php if (!isset($pageTitle)) { $pageTitle = 'Dental Management'; } ?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
  </head>
  <body data-page="<?= htmlspecialchars($page ?? '') ?>">
    <?php $isLogged = isset($_SESSION['user']); $username = $_SESSION['user']['username'] ?? ''; ?>
    <nav class="navbar navbar-expand-lg topbar">
      <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
          <i class="bi bi-hospital me-2"></i>
          <span>Dental Management System</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topbarNav" aria-controls="topbarNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="topbarNav">
          <ul class="navbar-nav mb-2 mb-lg-0 align-items-lg-center">
            <li class="nav-item"><a class="nav-link" href="index.php?page=home">Home</a></li>
            <?php if (!$isLogged): ?>
              <li class="nav-item"><a class="nav-link" href="index.php?page=register">Register</a></li>
              <li class="nav-item"><a class="nav-link" href="index.php?page=login">Login</a></li>
            <?php else: ?>
              <li class="nav-item d-flex align-items-center text-white px-2">
                <i class="bi bi-person-circle me-1"></i>
                <span class="small"><?= htmlspecialchars($username) ?></span>
              </li>
              <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>
    <div class="app-wrapper d-flex">
