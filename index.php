<?php
require 'config.php';
require 'includes/auth.php';

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

// ---- Basic counts ----
$totalCars = $conn->query("SELECT COUNT(*) c FROM vehicles WHERE vehicle_type='car'")->fetch_assoc()['c'];
$totalBikes = $conn->query("SELECT COUNT(*) c FROM vehicles WHERE vehicle_type='bike'")->fetch_assoc()['c'];

$carManual = $conn->query("SELECT COUNT(*) c FROM vehicles WHERE vehicle_type='car' AND transmission='manual'")->fetch_assoc()['c'];
$carAuto   = $conn->query("SELECT COUNT(*) c FROM vehicles WHERE vehicle_type='car' AND transmission='auto'")->fetch_assoc()['c'];
$bikeManual = $conn->query("SELECT COUNT(*) c FROM vehicles WHERE vehicle_type='bike' AND transmission='manual'")->fetch_assoc()['c'];
$bikeAuto   = $conn->query("SELECT COUNT(*) c FROM vehicles WHERE vehicle_type='bike' AND transmission='auto'")->fetch_assoc()['c'];

$totalAccidents = $conn->query("SELECT COUNT(*) c FROM accidents")->fetch_assoc()['c'];

// ---- Breakdown by power/cc ----
$carsByPower = $conn->query("SELECT power, COUNT(*) c FROM vehicles WHERE vehicle_type='car' GROUP BY power ORDER BY c DESC");
$bikesByPower = $conn->query("SELECT power, COUNT(*) c FROM vehicles WHERE vehicle_type='bike' GROUP BY power ORDER BY c DESC");

// ---- Recent accidents ----
$accidents = $conn->query("
  SELECT a.*, v.vehicle_number, v.vehicle_type
  FROM accidents a
  LEFT JOIN vehicles v ON v.id = a.vehicle_id
  ORDER BY a.accident_date DESC, a.id DESC
  LIMIT 8
");

require 'includes/header.php';
?>

<div class="container-fluid px-3 px-md-4">

  <div class="page-header">
    <h3 class="page-title mb-0"><i class="fa-solid fa-gauge me-2"></i>Dashboard</h3>
    <div class="d-flex gap-2 flex-wrap">
      <a href="vehicle_form.php?type=car" class="btn btn-success btn-sm"><i class="fa-solid fa-plus me-1"></i>Add Car</a>
      <a href="vehicle_form.php?type=bike" class="btn btn-success btn-sm"><i class="fa-solid fa-plus me-1"></i>Add Bike</a>
      <a href="reports.php" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-file-lines me-1"></i>Reports</a>
      <a href="accidents.php#addAccident" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-triangle-exclamation me-1"></i>Report Accident</a>
      <a href="backup_excel.php" class="btn btn-success btn-sm"><i class="fa-solid fa-file-excel me-1"></i>Create Excel Backup</a>
    </div>
  </div>

  <!-- Top stat cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-icon"><i class="fa-solid fa-car"></i></div>
        <div class="stat-value"><?php echo $totalCars; ?></div>
        <div class="stat-label">Total Cars</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-icon"><i class="fa-solid fa-motorcycle"></i></div>
        <div class="stat-value"><?php echo $totalBikes; ?></div>
        <div class="stat-label">Total Bikes</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-icon"><i class="fa-solid fa-gears"></i></div>
        <div class="stat-value"><?php echo $carManual + $bikeManual; ?></div>
        <div class="stat-label">Manual Vehicles</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-icon"><i class="fa-solid fa-robot"></i></div>
        <div class="stat-value"><?php echo $carAuto + $bikeAuto; ?></div>
        <div class="stat-label">Automatic Vehicles</div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <!-- Transmission breakdown -->
    <div class="col-md-6 col-lg-3">
      <div class="section-card h-100">
        <h6 class="page-title"><i class="fa-solid fa-car me-1"></i> Cars: Manual vs Auto</h6>
        <div class="d-flex justify-content-between border-bottom py-2">
          <span>Manual</span><strong><?php echo $carManual; ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2">
          <span>Automatic</span><strong><?php echo $carAuto; ?></strong>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-lg-3">
      <div class="section-card h-100">
        <h6 class="page-title"><i class="fa-solid fa-motorcycle me-1"></i> Bikes: Manual vs Auto</h6>
        <div class="d-flex justify-content-between border-bottom py-2">
          <span>Manual</span><strong><?php echo $bikeManual; ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2">
          <span>Automatic</span><strong><?php echo $bikeAuto; ?></strong>
        </div>
      </div>
    </div>

    <!-- Power breakdown -->
    <div class="col-md-6 col-lg-3">
      <div class="section-card h-100">
        <h6 class="page-title"><i class="fa-solid fa-bolt me-1"></i> Cars by Power</h6>
        <?php if ($carsByPower->num_rows === 0): ?>
          <p class="text-muted small mb-0">No cars added yet.</p>
        <?php else: while ($row = $carsByPower->fetch_assoc()): ?>
          <div class="d-flex justify-content-between border-bottom py-2">
            <span><?php echo htmlspecialchars($row['power'] ?: 'Not set'); ?></span>
            <strong><?php echo $row['c']; ?></strong>
          </div>
        <?php endwhile; endif; ?>
      </div>
    </div>
    <div class="col-md-6 col-lg-3">
      <div class="section-card h-100">
        <h6 class="page-title"><i class="fa-solid fa-bolt me-1"></i> Bikes by Power</h6>
        <?php if ($bikesByPower->num_rows === 0): ?>
          <p class="text-muted small mb-0">No bikes added yet.</p>
        <?php else: while ($row = $bikesByPower->fetch_assoc()): ?>
          <div class="d-flex justify-content-between border-bottom py-2">
            <span><?php echo htmlspecialchars($row['power'] ?: 'Not set'); ?></span>
            <strong><?php echo $row['c']; ?></strong>
          </div>
        <?php endwhile; endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Accidents -->
  <div class="section-card">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h6 class="page-title mb-0"><i class="fa-solid fa-triangle-exclamation me-1"></i> Recent Accidents (<?php echo $totalAccidents; ?> total)</h6>
      <a href="accidents.php" class="btn btn-sm btn-outline-success">View All / Add New</a>
    </div>
    <?php if ($accidents->num_rows === 0): ?>
      <p class="text-muted small mb-0">No accidents recorded yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-pfa align-middle">
        <thead><tr>
          <th>Date</th><th>Vehicle</th><th>Driver</th><th>Venue</th><th>Details</th>
        </tr></thead>
        <tbody>
        <?php while ($a = $accidents->fetch_assoc()): ?>
          <tr>
            <td><?php echo date('d M Y', strtotime($a['accident_date'])); ?></td>
            <td>
              <?php if ($a['vehicle_number']): ?>
                <span class="badge bg-secondary"><?php echo htmlspecialchars($a['vehicle_type']); ?></span>
                <?php echo htmlspecialchars($a['vehicle_number']); ?>
              <?php else: ?>
                <span class="text-muted">N/A</span>
              <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($a['driver_name'] ?: '-'); ?></td>
            <td><?php echo htmlspecialchars($a['venue'] ?: '-'); ?></td>
            <td class="text-truncate" style="max-width:220px;" title="<?php echo htmlspecialchars($a['details']); ?>"><?php echo htmlspecialchars($a['details'] ?: '-'); ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div>

<?php require 'includes/footer.php'; ?>
