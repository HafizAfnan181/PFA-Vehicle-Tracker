<?php
require 'config.php';
require 'includes/auth.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM vehicles WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();

if (!$vehicle) {
    header('Location: index.php');
    exit;
}

$type = $vehicle['vehicle_type'];
$pageTitle = 'Edit ' . ucfirst($type);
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
    <h3 class="page-title mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>Edit <?php echo ucfirst($type); ?> - <?php echo htmlspecialchars($vehicle['vehicle_number']); ?></h3>
    <a href="vehicle_detail.php?id=<?php echo $vehicle['id']; ?>" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
  </div>

  <?php if ($errorMessage): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo htmlspecialchars($errorMessage); ?></div>
  <?php endif; ?>

  <div class="section-card">
    <form method="POST" action="vehicle_update.php">
      <input type="hidden" name="id" value="<?php echo $vehicle['id']; ?>">
      <input type="hidden" name="vehicle_type" value="<?php echo $type; ?>">

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Vehicle Number <span class="required-star">*</span></label>
          <input type="text" name="vehicle_number" class="form-control" value="<?php echo htmlspecialchars($vehicle['vehicle_number']); ?>" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Engine Number</label>
          <input type="text" name="engine_number" class="form-control" value="<?php echo htmlspecialchars($vehicle['engine_number'] ?? ''); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Chassis Number</label>
          <input type="text" name="chassis_number" class="form-control" value="<?php echo htmlspecialchars($vehicle['chassis_number'] ?? ''); ?>">
        </div>

        <div class="col-md-4">
          <label class="form-label">Brand</label>
          <input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($vehicle['brand'] ?? ''); ?>" placeholder="e.g. <?php echo $type === 'car' ? 'Toyota, Suzuki' : 'Honda, Yamaha'; ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Model</label>
          <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($vehicle['model'] ?? ''); ?>" placeholder="e.g. <?php echo $type === 'car' ? 'Corolla, Cultus' : 'CD-70, YBR'; ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Power / Engine Capacity</label>
          <select name="power" class="form-select">
            <?php
            $powerOptions = $type === 'bike'
                ? ['70cc', '100cc', '125cc', '150cc', 'Other']
                : ['1000cc', '1300cc', '1500cc', '1800cc', 'Other'];
            foreach ($powerOptions as $opt):
            ?>
              <option value="<?php echo $opt; ?>" <?php echo ($vehicle['power'] === $opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Transmission <span class="required-star">*</span></label>
          <select name="transmission" class="form-select" required>
            <option value="manual" <?php echo $vehicle['transmission'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
            <option value="auto" <?php echo $vehicle['transmission'] === 'auto' ? 'selected' : ''; ?>>Automatic</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Year of Manufacture</label>
          <input type="number" name="year_of_manufacture" class="form-control" min="1980" max="2100" value="<?php echo htmlspecialchars($vehicle['year_of_manufacture'] ?? ''); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Color</label>
          <input type="text" name="color" class="form-control" value="<?php echo htmlspecialchars($vehicle['color'] ?? ''); ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Belongs to Team / Department</label>
          <input type="text" name="team" class="form-control" value="<?php echo htmlspecialchars($vehicle['team'] ?? ''); ?>" placeholder="e.g. Monitoring Team, Lahore Zone">
        </div>
        <div class="col-md-6">
          <label class="form-label">Assigned To (optional)</label>
          <input type="text" name="assigned_to" class="form-control" value="<?php echo htmlspecialchars($vehicle['assigned_to'] ?? ''); ?>" placeholder="Officer / office name">
        </div>
        <div class="col-md-6">
          <label class="form-label">Notes</label>
          <input type="text" name="notes" class="form-control" value="<?php echo htmlspecialchars($vehicle['notes'] ?? ''); ?>">
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-success"><i class="fa-solid fa-check me-1"></i>Save Changes</button>
        <a href="vehicle_detail.php?id=<?php echo $vehicle['id']; ?>" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
