<?php
require 'config.php';
require 'includes/auth.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM accidents WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$accident = $stmt->get_result()->fetch_assoc();

if (!$accident) {
    header('Location: accidents.php');
    exit;
}

$pageTitle = 'Edit Accident';
$activePage = 'accidents';

$vehicles = $conn->query("SELECT id, vehicle_type, vehicle_number, year_of_manufacture FROM vehicles ORDER BY vehicle_type, vehicle_number");

require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">
  <div class="page-header">
    <h3 class="page-title mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Accident Record</h3>
    <a href="accidents.php" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
  </div>

  <?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($_GET['error']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="section-card">
    <form method="POST" action="accident_update.php">
      <input type="hidden" name="id" value="<?php echo $accident['id']; ?>">

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Vehicle</label>
          <select name="vehicle_id" id="accidentVehicleSelect" class="form-select" onchange="applyAccidentDateLimits(this, 'accidentDateInput')">
            <option value="">-- Not linked to a specific vehicle --</option>
            <?php while ($v = $vehicles->fetch_assoc()): ?>
              <option value="<?php echo $v['id']; ?>" data-year="<?php echo htmlspecialchars($v['year_of_manufacture'] ?: ''); ?>" <?php echo $accident['vehicle_id'] == $v['id'] ? 'selected' : ''; ?>>
                [<?php echo strtoupper($v['vehicle_type']); ?>] <?php echo htmlspecialchars($v['vehicle_number']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Date <span class="required-star">*</span></label>
          <input type="date" name="accident_date" id="accidentDateInput" class="form-control" value="<?php echo htmlspecialchars($accident['accident_date']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Driver Name</label>
          <input type="text" name="driver_name" class="form-control" value="<?php echo htmlspecialchars($accident['driver_name'] ?? ''); ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Venue / Location</label>
          <input type="text" name="venue" class="form-control" value="<?php echo htmlspecialchars($accident['venue'] ?? ''); ?>" placeholder="Where the accident happened">
        </div>
        <div class="col-12">
          <label class="form-label">Details</label>
          <textarea name="details" class="form-control" rows="3"><?php echo htmlspecialchars($accident['details'] ?? ''); ?></textarea>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-success"><i class="fa-solid fa-check me-1"></i>Save Changes</button>
        <a href="accidents.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  applyAccidentDateLimits(document.getElementById('accidentVehicleSelect'), 'accidentDateInput');
});
</script>
<?php require 'includes/footer.php'; ?>
