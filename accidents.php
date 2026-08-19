<?php
require 'config.php';
require 'includes/auth.php';

$pageTitle = 'Accidents';
$activePage = 'accidents';

$preselectVehicle = intval($_GET['vehicle_id'] ?? 0);

$vehicles = $conn->query("SELECT id, vehicle_type, vehicle_number, year_of_manufacture FROM vehicles ORDER BY vehicle_type, vehicle_number");

$accidents = $conn->query("
  SELECT a.*, v.vehicle_number, v.vehicle_type
  FROM accidents a
  LEFT JOIN vehicles v ON v.id = a.vehicle_id
  ORDER BY a.accident_date DESC, a.id DESC
");

require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">

  <div class="page-header">
    <h3 class="page-title mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>Accidents</h3>
    <a href="#addAccident" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addAccidentModal">
      <i class="fa-solid fa-plus me-1"></i>Report Accident
    </a>
  </div>

  <?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($_GET['error']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="section-card">
    <?php if ($accidents->num_rows === 0): ?>
      <p class="text-muted small mb-0">No accidents recorded yet.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-pfa align-middle">
          <thead><tr>
            <th>Date</th><th>Vehicle</th><th>Driver</th><th>Venue</th><th>Details</th><th></th>
          </tr></thead>
          <tbody>
          <?php while ($a = $accidents->fetch_assoc()): ?>
            <tr>
              <td><?php echo date('d M Y', strtotime($a['accident_date'])); ?></td>
              <td>
                <?php if ($a['vehicle_number']): ?>
                  <span class="badge bg-secondary text-uppercase"><?php echo htmlspecialchars($a['vehicle_type']); ?></span>
                  <a href="vehicle_detail.php?id=<?php echo $a['vehicle_id']; ?>"><?php echo htmlspecialchars($a['vehicle_number']); ?></a>
                <?php else: ?>
                  <span class="text-muted">N/A</span>
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($a['driver_name'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($a['venue'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($a['details'] ?: '-'); ?></td>
              <td>
                <a href="accident_edit.php?id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-success me-1">
                  <i class="fa-solid fa-pen-to-square"></i>
                </a>
                <a href="accident_delete.php?id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Delete this accident record?');">
                  <i class="fa-solid fa-trash"></i>
                </a>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Add Accident Modal -->
<div class="modal fade" id="addAccidentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Report an Accident</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="accident_save.php">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Vehicle</label>
            <select name="vehicle_id" id="accidentVehicleSelect" class="form-select" onchange="applyAccidentDateLimits(this, 'accidentDateInput')">
              <option value="">-- Not linked to a specific vehicle --</option>
              <?php while ($v = $vehicles->fetch_assoc()): ?>
                <option value="<?php echo $v['id']; ?>" data-year="<?php echo htmlspecialchars($v['year_of_manufacture'] ?: ''); ?>" <?php echo $preselectVehicle == $v['id'] ? 'selected' : ''; ?>>
                  [<?php echo strtoupper($v['vehicle_type']); ?>] <?php echo htmlspecialchars($v['vehicle_number']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Date <span class="required-star">*</span></label>
            <input type="date" name="accident_date" id="accidentDateInput" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Driver Name</label>
            <input type="text" name="driver_name" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Venue / Location</label>
            <input type="text" name="venue" class="form-control" placeholder="Where the accident happened">
          </div>
          <div class="mb-3">
            <label class="form-label">Details</label>
            <textarea name="details" class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  applyAccidentDateLimits(document.getElementById('accidentVehicleSelect'), 'accidentDateInput');
  <?php if ($preselectVehicle): ?>
  new bootstrap.Modal(document.getElementById('addAccidentModal')).show();
  <?php endif; ?>
});
</script>

<?php require 'includes/footer.php'; ?>
