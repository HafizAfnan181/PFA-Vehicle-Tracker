<?php
/**
 * RUN THIS FILE ONCE IN YOUR BROWSER if you already had vehicles added
 * before the "Lubricants / Maintenance / Accessories" fixed columns
 * feature was introduced.
 *
 * e.g. http://localhost/pfa-vehicle-tracker/migrate_fixed_types.php
 *
 * It is safe to run multiple times -- it only adds a fixed column to a
 * vehicle if that vehicle doesn't already have it.
 *
 * Make sure you have already run the ALTER TABLE statements from the
 * bottom of database.sql (for the "team" column) before running this.
 */
require 'config.php';
require 'includes/auth.php';

$fixedTypes = ['Lubricants', 'Maintenance', 'Accessories'];

$vehicles = $conn->query("SELECT id, vehicle_number FROM vehicles");
$added = 0;
$vehicleCount = 0;

$checkStmt = $conn->prepare("SELECT id FROM maintenance_types WHERE vehicle_id = ? AND type_name = ?");
$insertStmt = $conn->prepare("INSERT INTO maintenance_types (vehicle_id, type_name) VALUES (?, ?)");

while ($v = $vehicles->fetch_assoc()) {
    $vehicleCount++;
    foreach ($fixedTypes as $typeName) {
        $checkStmt->bind_param('is', $v['id'], $typeName);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->num_rows > 0;

        if (!$exists) {
            $insertStmt->bind_param('is', $v['id'], $typeName);
            $insertStmt->execute();
            $added++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Migrate Fixed Columns - PFA Vehicle Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
      <div class="card auth-card mt-5">
        <div class="auth-card-top"></div>
        <div class="card-body p-4 p-md-5 text-center">
          <h4 class="brand-title mb-3">Migration Complete</h4>
          <div class="alert alert-success">
            Checked <?php echo $vehicleCount; ?> vehicle(s) and added
            <?php echo $added; ?> missing fixed column(s)
            (Lubricants / Maintenance / Accessories).
          </div>
          <a href="index.php" class="btn btn-success w-100">Go to Dashboard</a>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
