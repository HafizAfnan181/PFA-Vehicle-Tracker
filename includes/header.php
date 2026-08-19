<?php
// $activePage should be set before including this file: dashboard | cars | bikes | accidents
$activePage = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : ''; ?>PFA Vehicle Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
  <div class="container-fluid px-3 px-md-4">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
      <img src="assets/img/pfa-logo.png" alt="PFA" class="navbar-logo me-2">
      <span>PFA Vehicle Tracker</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <li class="nav-item">
          <a class="nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="index.php"><i class="fa-solid fa-gauge me-1"></i>Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $activePage === 'cars' ? 'active' : ''; ?>" href="cars.php"><i class="fa-solid fa-car me-1"></i>Cars</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $activePage === 'bikes' ? 'active' : ''; ?>" href="bikes.php"><i class="fa-solid fa-motorcycle me-1"></i>Bikes</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $activePage === 'accidents' ? 'active' : ''; ?>" href="accidents.php"><i class="fa-solid fa-triangle-exclamation me-1"></i>Accidents</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="backup_excel.php"><i class="fa-solid fa-file-excel me-1"></i>Excel Backup</a>
        </li>
        <li class="nav-item ms-lg-2">
          <span class="nav-link text-white-50 d-none d-lg-inline"><i class="fa-solid fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></span>
        </li>
        <li class="nav-item">
          <a class="nav-link logout-link" href="logout.php"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<main class="app-main">
