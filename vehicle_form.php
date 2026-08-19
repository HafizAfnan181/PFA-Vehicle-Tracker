<?php
require 'config.php';
require 'includes/auth.php';

$type = ($_GET['type'] ?? 'car') === 'bike' ? 'bike' : 'car';
$pageTitle = 'Add ' . ucfirst($type);
$activePage = $type === 'car' ? 'cars' : 'bikes';

$errorMessage = '';
if (($_GET['error'] ?? '') === 'duplicate') {
    $fieldLabels = [
        'vehicle_number' => 'Vehicle Number',
        'engine_number' => 'Engine Number',
        'chassis_number' => 'Chassis Number',
    ];
    $fields = array_filter(explode(',', $_GET['fields'] ?? ''));
    $labels = array_map(function ($f) use ($fieldLabels) { return $fieldLabels[$f] ?? $f; }, $fields);
    $errorMessage = 'This ' . implode(' / ', $labels) . ' is already used by another vehicle. Each vehicle must have a unique Vehicle Number, Engine Number, and Chassis Number.';
} elseif (($_GET['error'] ?? '') === '1') {
    $errorMessage = 'Vehicle Number is required.';
}

require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">
  <div class="page-header">
    <h3 class="page-title mb-0"><i class="fa-solid fa-plus me-2"></i>Add New <?php echo ucfirst($type); ?></h3>
    <a href="<?php echo $type === 'car' ? 'cars.php' : 'bikes.php'; ?>" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
  </div>

  <?php if ($errorMessage): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo htmlspecialchars($errorMessage); ?></div>
  <?php endif; ?>

  <div class="section-card">
    <form method="POST" action="vehicle_save.php">
      <input type="hidden" name="vehicle_type" value="<?php echo $type; ?>">

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Vehicle Number <span class="required-star">*</span></label>
          <input type="text" name="vehicle_number" class="form-control" placeholder="e.g. LEA-2024" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Engine Number</label>
          <input type="text" name="engine_number" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label">Chassis Number</label>
          <input type="text" name="chassis_number" class="form-control">
        </div>

        <div class="col-md-4">
          <label class="form-label">Brand</label>
          <input type="text" name="brand" class="form-control" placeholder="e.g. <?php echo $type === 'car' ? 'Toyota, Suzuki' : 'Honda, Yamaha'; ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Model</label>
          <input type="text" name="model" class="form-control" placeholder="e.g. <?php echo $type === 'car' ? 'Corolla, Cultus' : 'CD-70, YBR'; ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Power / Engine Capacity</label>
          <select name="power" class="form-select">
            <?php if ($type === 'bike'): ?>
              <option value="70cc">70cc</option>
              <option value="100cc">100cc</option>
              <option value="125cc">125cc</option>
              <option value="150cc">150cc</option>
              <option value="Other">Other</option>
            <?php else: ?>
              <option value="1000cc">1000cc</option>
              <option value="1300cc">1300cc</option>
              <option value="1500cc">1500cc</option>
              <option value="1800cc">1800cc</option>
              <option value="Other">Other</option>
            <?php endif; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Transmission <span class="required-star">*</span></label>
          <select name="transmission" class="form-select" required>
            <option value="manual">Manual</option>
            <option value="auto">Automatic</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Year of Manufacture</label>
          <input type="number" name="year_of_manufacture" class="form-control" min="1980" max="2100" placeholder="e.g. 2022">
        </div>
        <div class="col-md-4">
          <label class="form-label">Color</label>
          <input type="text" name="color" class="form-control">
        </div>

        <div class="col-md-6">
          <label class="form-label">Belongs to Team / Department</label>
          <input type="text" name="team" class="form-control" placeholder="e.g. Monitoring Team, Lahore Zone">
        </div>
        <div class="col-md-6">
          <label class="form-label">Assigned To (optional)</label>
          <input type="text" name="assigned_to" class="form-control" placeholder="Officer / office name">
        </div>
        <div class="col-md-6">
          <label class="form-label">Notes</label>
          <input type="text" name="notes" class="form-control">
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-success"><i class="fa-solid fa-check me-1"></i>Save <?php echo ucfirst($type); ?></button>
        <a href="<?php echo $type === 'car' ? 'cars.php' : 'bikes.php'; ?>" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
