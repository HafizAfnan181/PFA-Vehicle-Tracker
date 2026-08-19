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
$pageTitle = $vehicle['vehicle_number'];
$activePage = $type === 'car' ? 'cars' : 'bikes';

// Maintenance types + count of records for each
$typesStmt = $conn->prepare("
  SELECT mt.id, mt.type_name, COUNT(mr.id) AS record_count
  FROM maintenance_types mt
  LEFT JOIN maintenance_records mr ON mr.type_id = mt.id
  WHERE mt.vehicle_id = ?
  GROUP BY mt.id
  ORDER BY mt.created_at ASC
");
$typesStmt->bind_param('i', $id);
$typesStmt->execute();
$types = $typesStmt->get_result();

// Accident history for this vehicle
$accStmt = $conn->prepare("SELECT * FROM accidents WHERE vehicle_id = ? ORDER BY accident_date DESC");
$accStmt->bind_param('i', $id);
$accStmt->execute();
$accidents = $accStmt->get_result();

require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">

  <div class="page-header">
    <h3 class="page-title mb-0">
      <i class="fa-solid <?php echo $type === 'car' ? 'fa-car' : 'fa-motorcycle'; ?> me-2"></i>
      <?php echo htmlspecialchars($vehicle['vehicle_number']); ?>
    </h3>
    <div class="d-flex gap-2">
      <a href="<?php echo $type === 'car' ? 'cars.php' : 'bikes.php'; ?>" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
      <a href="vehicle_edit.php?id=<?php echo $vehicle['id']; ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-pen-to-square me-1"></i>Edit Vehicle</a>
      <button class="btn btn-outline-danger btn-sm" onclick="confirmDeleteVehicle(<?php echo $vehicle['id']; ?>)"><i class="fa-solid fa-trash me-1"></i>Delete Vehicle</button>
    </div>
  </div>

  <!-- Vehicle Info -->
  <div class="section-card mb-4">
    <dl class="row detail-info mb-0">
      <div class="col-6 col-md-3">
        <dt>Vehicle Number</dt><dd><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Engine Number</dt><dd><?php echo htmlspecialchars($vehicle['engine_number'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Chassis Number</dt><dd><?php echo htmlspecialchars($vehicle['chassis_number'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Brand / Model</dt><dd><?php echo htmlspecialchars(trim($vehicle['brand'] . ' ' . $vehicle['model']) ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Power</dt><dd><?php echo htmlspecialchars($vehicle['power'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Transmission</dt><dd class="text-capitalize"><?php echo htmlspecialchars($vehicle['transmission']); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Year of Manufacture</dt><dd><?php echo htmlspecialchars($vehicle['year_of_manufacture'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Color</dt><dd><?php echo htmlspecialchars($vehicle['color'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Belongs to Team</dt><dd><?php echo htmlspecialchars($vehicle['team'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-3">
        <dt>Assigned To</dt><dd><?php echo htmlspecialchars($vehicle['assigned_to'] ?: '-'); ?></dd>
      </div>
      <div class="col-6 col-md-9">
        <dt>Notes</dt><dd><?php echo htmlspecialchars($vehicle['notes'] ?: '-'); ?></dd>
      </div>
    </dl>
  </div>

  <!-- Maintenance -->
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="page-title mb-0"><i class="fa-solid fa-screwdriver-wrench me-2"></i>Maintenance / Repair Work</h5>
  </div>
  <div class="row g-3 mb-4" id="typeCardsRow">
    <?php while ($t = $types->fetch_assoc()): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="type-card" onclick="openTypeModal(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars(addslashes($t['type_name'])); ?>')">
          <div class="type-icon"><i class="fa-solid fa-wrench"></i></div>
          <div class="type-name"><?php echo htmlspecialchars($t['type_name']); ?></div>
          <div class="type-count"><?php echo $t['record_count']; ?> record(s)</div>
        </div>
      </div>
    <?php endwhile; ?>
    <div class="col-6 col-md-4 col-lg-3">
      <div class="add-type-card p-3" data-bs-toggle="modal" data-bs-target="#addTypeModal">
        <i class="fa-solid fa-plus fa-lg mb-2"></i>
        <span>Add Maintenance Column</span>
      </div>
    </div>
  </div>

  <!-- Accident history for this vehicle -->
  <div class="section-card">
    <h6 class="page-title"><i class="fa-solid fa-triangle-exclamation me-1"></i> Accident History</h6>
    <?php if ($accidents->num_rows === 0): ?>
      <p class="text-muted small mb-0">No accidents recorded for this vehicle.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-pfa">
          <thead><tr><th>Date</th><th>Driver</th><th>Venue</th><th>Details</th></tr></thead>
          <tbody>
          <?php while ($a = $accidents->fetch_assoc()): ?>
            <tr>
              <td><?php echo date('d M Y', strtotime($a['accident_date'])); ?></td>
              <td><?php echo htmlspecialchars($a['driver_name'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($a['venue'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($a['details'] ?: '-'); ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <a href="accidents.php?vehicle_id=<?php echo $vehicle['id']; ?>#addAccident" class="btn btn-sm btn-outline-success mt-2">
      <i class="fa-solid fa-plus me-1"></i>Report Accident for this Vehicle
    </a>
  </div>

</div>

<!-- Modal: Add Maintenance Type -->
<div class="modal fade" id="addTypeModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Maintenance Column</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addTypeForm">
        <div class="modal-body">
          <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['id']; ?>">
          <label class="form-label">Column Name</label>
          <input type="text" name="type_name" class="form-control" placeholder="e.g. Oil Change, Indicator Change, Tyre Change" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Add Column</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: View / Add Maintenance Records for a Type -->
<div class="modal fade" id="typeRecordsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="typeRecordsModalTitle">Maintenance Records</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="recordsListContainer">
          <p class="text-muted small">Loading...</p>
        </div>
        <hr>
        <h6 class="page-title" id="recordFormHeading">Add New Record</h6>
        <form id="addRecordForm" class="row g-2">
          <input type="hidden" name="type_id" id="recordTypeId">
          <input type="hidden" name="record_id" id="editingRecordId" value="">
          <div class="col-md-4">
            <label class="form-label">Date</label>
            <input type="date" name="work_date" id="recordWorkDate" class="form-control" required
                   min="<?php echo !empty($vehicle['year_of_manufacture']) ? intval($vehicle['year_of_manufacture']) . '-01-01' : ''; ?>"
                   max="<?php echo date('Y-m-d'); ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Repaired / Serviced At</label>
            <input type="text" name="workshop" id="recordWorkshop" class="form-control" placeholder="Workshop / vendor name">
          </div>
          <div class="col-md-4">
            <label class="form-label">Cost (Rs.)</label>
            <input type="number" step="0.01" name="cost" id="recordCost" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" id="recordDescription" class="form-control" rows="2" placeholder="Details of the work done"></textarea>
          </div>
          <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-success" id="recordSubmitBtn"><i class="fa-solid fa-plus me-1"></i>Add Record</button>
            <button type="button" class="btn btn-outline-secondary d-none" id="cancelEditRecordBtn" onclick="resetRecordForm()">Cancel Edit</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
const VEHICLE_ID = <?php echo $vehicle['id']; ?>;

function confirmDeleteVehicle(id) {
  if (confirm('Are you sure you want to delete this vehicle? All its maintenance records will also be deleted.')) {
    window.location.href = 'vehicle_delete.php?id=' + id;
  }
}
</script>

<?php require 'includes/footer.php'; ?>
