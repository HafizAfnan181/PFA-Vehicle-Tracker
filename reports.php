<?php
require 'config.php';
require 'includes/auth.php';

$pageTitle = 'Reports';
$activePage = 'reports';

// ---- Filter inputs ----
$reportType = ($_GET['report_type'] ?? 'maintenance') === 'accident' ? 'accident' : 'maintenance';
$vehicleScope = trim($_GET['vehicle_id'] ?? 'all'); // all | all_cars | all_bikes | <numeric id>
$functionName = trim($_GET['function_name'] ?? 'all');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$hasSubmitted = isset($_GET['generate']);

// ---- Dropdown data ----
$vehicleOptions = $conn->query("SELECT id, vehicle_type, vehicle_number FROM vehicles ORDER BY vehicle_type, vehicle_number");
$functionOptions = $conn->query("SELECT DISTINCT type_name FROM maintenance_types ORDER BY type_name");

/**
 * Builds the "WHERE" fragment + params for filtering by vehicle scope.
 */
function buildVehicleScopeClause($vehicleScope, $alias = 'v') {
    if ($vehicleScope === 'all_cars') {
        return [" AND {$alias}.vehicle_type = 'car' ", [], ''];
    }
    if ($vehicleScope === 'all_bikes') {
        return [" AND {$alias}.vehicle_type = 'bike' ", [], ''];
    }
    if ($vehicleScope !== '' && $vehicleScope !== 'all' && ctype_digit((string)$vehicleScope)) {
        return [" AND {$alias}.id = ? ", [intval($vehicleScope)], 'i'];
    }
    return ['', [], ''];
}

$records = null;
$totalCost = 0;
$totalCount = 0;

if ($hasSubmitted && $reportType === 'maintenance') {
    $sql = "
      SELECT mr.id, mr.work_date, mr.workshop, mr.description, mr.cost,
             mt.type_name,
             v.id AS vehicle_id, v.vehicle_type, v.vehicle_number, v.team, v.assigned_to
      FROM maintenance_records mr
      JOIN maintenance_types mt ON mt.id = mr.type_id
      JOIN vehicles v ON v.id = mt.vehicle_id
      WHERE 1=1
    ";
    $params = [];
    $types = '';

    list($scopeSql, $scopeParams, $scopeTypes) = buildVehicleScopeClause($vehicleScope, 'v');
    $sql .= $scopeSql;
    $params = array_merge($params, $scopeParams);
    $types .= $scopeTypes;

    if ($functionName !== '' && $functionName !== 'all') {
        $sql .= " AND mt.type_name = ? ";
        $params[] = $functionName;
        $types .= 's';
    }
    if ($dateFrom !== '') {
        $sql .= " AND mr.work_date >= ? ";
        $params[] = $dateFrom;
        $types .= 's';
    }
    if ($dateTo !== '') {
        $sql .= " AND mr.work_date <= ? ";
        $params[] = $dateTo;
        $types .= 's';
    }

    $sql .= " ORDER BY v.vehicle_type, v.vehicle_number, mt.type_name, mr.work_date ";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
        $totalCount++;
        $totalCost += floatval($row['cost']);
    }
}

if ($hasSubmitted && $reportType === 'accident') {
    $sql = "
      SELECT a.id, a.accident_date, a.driver_name, a.venue, a.details,
             v.id AS vehicle_id, v.vehicle_type, v.vehicle_number, v.team, v.assigned_to
      FROM accidents a
      LEFT JOIN vehicles v ON v.id = a.vehicle_id
      WHERE 1=1
    ";
    $params = [];
    $types = '';

    // For "All Cars" / "All Bikes" / a specific vehicle, only accidents
    // linked to a matching vehicle are included (accidents with no
    // linked vehicle only ever show up under "All Vehicles").
    list($scopeSql, $scopeParams, $scopeTypes) = buildVehicleScopeClause($vehicleScope, 'v');
    $sql .= $scopeSql;
    $params = array_merge($params, $scopeParams);
    $types .= $scopeTypes;

    if ($dateFrom !== '') {
        $sql .= " AND a.accident_date >= ? ";
        $params[] = $dateFrom;
        $types .= 's';
    }
    if ($dateTo !== '') {
        $sql .= " AND a.accident_date <= ? ";
        $params[] = $dateTo;
        $types .= 's';
    }

    $sql .= " ORDER BY a.accident_date DESC, a.id DESC ";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
        $totalCount++;
    }
}

// Build a human-readable summary of the applied filters (used in title + print header)
$vehicleLabelMap = [
    'all' => 'All Vehicles (Cars + Bikes)',
    'all_cars' => 'All Cars',
    'all_bikes' => 'All Bikes',
];
$vehicleLabel = $vehicleLabelMap[$vehicleScope] ?? null;
if ($vehicleLabel === null) {
    $vStmt = $conn->prepare("SELECT vehicle_type, vehicle_number FROM vehicles WHERE id = ?");
    $vId = intval($vehicleScope);
    $vStmt->bind_param('i', $vId);
    $vStmt->execute();
    $vRow = $vStmt->get_result()->fetch_assoc();
    $vehicleLabel = $vRow ? (strtoupper($vRow['vehicle_type']) . ' - ' . $vRow['vehicle_number']) : 'All Vehicles (Cars + Bikes)';
}
$functionLabel = ($functionName !== '' && $functionName !== 'all') ? $functionName : 'All Functions';
$dateLabel = 'All Dates';
if ($dateFrom !== '' && $dateTo !== '') {
    $dateLabel = date('d M Y', strtotime($dateFrom)) . ' to ' . date('d M Y', strtotime($dateTo));
} elseif ($dateFrom !== '') {
    $dateLabel = 'From ' . date('d M Y', strtotime($dateFrom));
} elseif ($dateTo !== '') {
    $dateLabel = 'Up to ' . date('d M Y', strtotime($dateTo));
}

// Build query string (used for the CSV download link so it shares the same filters)
$exportQuery = http_build_query([
    'report_type' => $reportType,
    'vehicle_id' => $vehicleScope ?: 'all',
    'function_name' => $functionName ?: 'all',
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
]);

require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">

  <div class="page-header no-print">
    <h3 class="page-title mb-0"><i class="fa-solid fa-file-lines me-2"></i>Reports</h3>
    <a href="index.php" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back to Dashboard</a>
  </div>

  <!-- Filter form -->
  <div class="section-card mb-4 no-print">
    <form method="GET" action="reports.php" class="row g-3">
      <input type="hidden" name="generate" value="1">

      <div class="col-md-3">
        <label class="form-label">Report Type</label>
        <select name="report_type" id="reportTypeSelect" class="form-select">
          <option value="maintenance" <?php echo $reportType === 'maintenance' ? 'selected' : ''; ?>>Maintenance Report (Lubricants / Maintenance / Accessories)</option>
          <option value="accident" <?php echo $reportType === 'accident' ? 'selected' : ''; ?>>Accident Report</option>
        </select>
      </div>

      <div class="col-md-3">
        <label class="form-label">Vehicle</label>
        <select name="vehicle_id" class="form-select">
          <option value="all" <?php echo $vehicleScope === 'all' ? 'selected' : ''; ?>>All Vehicles (Cars + Bikes)</option>
          <option value="all_cars" <?php echo $vehicleScope === 'all_cars' ? 'selected' : ''; ?>>All Cars</option>
          <option value="all_bikes" <?php echo $vehicleScope === 'all_bikes' ? 'selected' : ''; ?>>All Bikes</option>
          <optgroup label="Specific Vehicle">
            <?php while ($v = $vehicleOptions->fetch_assoc()): ?>
              <option value="<?php echo $v['id']; ?>" <?php echo ($vehicleScope == $v['id']) ? 'selected' : ''; ?>>
                [<?php echo strtoupper($v['vehicle_type']); ?>] <?php echo htmlspecialchars($v['vehicle_number']); ?>
              </option>
            <?php endwhile; ?>
          </optgroup>
        </select>
      </div>

      <div class="col-md-3" id="functionFilterWrap">
        <label class="form-label">Function / Column</label>
        <select name="function_name" class="form-select">
          <option value="all" <?php echo ($functionName === '' || $functionName === 'all') ? 'selected' : ''; ?>>All Functions</option>
          <?php while ($f = $functionOptions->fetch_assoc()): ?>
            <option value="<?php echo htmlspecialchars($f['type_name']); ?>" <?php echo ($functionName === $f['type_name']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($f['type_name']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="col-md-3">
        <label class="form-label"><?php echo $reportType === 'accident' ? 'Accident From Date' : 'From Date'; ?></label>
        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>" max="<?php echo date('Y-m-d'); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label"><?php echo $reportType === 'accident' ? 'Accident To Date' : 'To Date'; ?></label>
        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>" max="<?php echo date('Y-m-d'); ?>">
      </div>

      <div class="col-12">
        <button type="submit" class="btn btn-success"><i class="fa-solid fa-magnifying-glass me-1"></i>Generate Report</button>
      </div>
    </form>
  </div>

  <?php if ($hasSubmitted): ?>
    <div class="section-card print-area">
      <div class="report-print-title text-center">
        <h4 class="page-title mb-0">Punjab Food Authority - <?php echo $reportType === 'accident' ? 'Accident Report' : 'Vehicle Maintenance Report'; ?></h4>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
          <div><strong>Report Type:</strong> <?php echo $reportType === 'accident' ? 'Accident Report' : 'Maintenance Report'; ?></div>
          <div><strong>Vehicle:</strong> <?php echo htmlspecialchars($vehicleLabel); ?></div>
          <?php if ($reportType === 'maintenance'): ?>
            <div><strong>Function:</strong> <?php echo htmlspecialchars($functionLabel); ?></div>
          <?php endif; ?>
          <div><strong>Period:</strong> <?php echo htmlspecialchars($dateLabel); ?></div>
        </div>
        <div class="d-flex gap-2 no-print">
          <button type="button" class="btn btn-outline-success btn-sm" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i>Print
          </button>
          <a href="reports_export.php?<?php echo $exportQuery; ?>" class="btn btn-outline-success btn-sm">
            <i class="fa-solid fa-download me-1"></i>Download CSV
          </a>
          <a href="backup_excel.php" class="btn btn-success btn-sm">
            <i class="fa-solid fa-file-excel me-1"></i>Create Excel Backup
          </a>
        </div>
      </div>

      <?php if (empty($records)): ?>
        <p class="text-muted">No <?php echo $reportType === 'accident' ? 'accident' : 'maintenance'; ?> records found for the selected filters.</p>
      <?php elseif ($reportType === 'maintenance'): ?>
        <div class="table-responsive">
          <table class="table table-pfa align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Vehicle Type</th>
                <th>Vehicle Number</th>
                <th>Team</th>
                <th>Assigned To</th>
                <th>Function</th>
                <th>Date</th>
                <th>Repaired / Serviced At</th>
                <th>Description</th>
                <th>Cost (Rs.)</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 1; foreach ($records as $r): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td class="text-uppercase"><?php echo htmlspecialchars($r['vehicle_type']); ?></td>
                  <td><?php echo htmlspecialchars($r['vehicle_number']); ?></td>
                  <td><?php echo htmlspecialchars($r['team'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['assigned_to'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['type_name']); ?></td>
                  <td><?php echo date('d M Y', strtotime($r['work_date'])); ?></td>
                  <td><?php echo htmlspecialchars($r['workshop'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['description'] ?: '-'); ?></td>
                  <td><?php echo $r['cost'] !== null ? number_format($r['cost'], 2) : '-'; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="report-summary-box mt-3 d-flex flex-wrap gap-4">
          <div><strong>Total Records:</strong> <?php echo $totalCount; ?></div>
          <div><strong>Total Cost:</strong> Rs. <?php echo number_format($totalCost, 2); ?></div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-pfa align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Vehicle Type</th>
                <th>Vehicle Number</th>
                <th>Team</th>
                <th>Assigned To</th>
                <th>Date</th>
                <th>Driver</th>
                <th>Venue</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 1; foreach ($records as $r): ?>
                <tr>
                  <td><?php echo $i++; ?></td>
                  <td class="text-uppercase"><?php echo htmlspecialchars($r['vehicle_type'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['vehicle_number'] ?: 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($r['team'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['assigned_to'] ?: '-'); ?></td>
                  <td><?php echo date('d M Y', strtotime($r['accident_date'])); ?></td>
                  <td><?php echo htmlspecialchars($r['driver_name'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['venue'] ?: '-'); ?></td>
                  <td><?php echo htmlspecialchars($r['details'] ?: '-'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="report-summary-box mt-3 d-flex flex-wrap gap-4">
          <div><strong>Total Accidents:</strong> <?php echo $totalCount; ?></div>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var typeSelect = document.getElementById('reportTypeSelect');
  var functionWrap = document.getElementById('functionFilterWrap');

  function toggleFunctionFilter() {
    functionWrap.style.display = (typeSelect.value === 'accident') ? 'none' : '';
  }
  toggleFunctionFilter();
  typeSelect.addEventListener('change', toggleFunctionFilter);
});
</script>

<?php require 'includes/footer.php'; ?>
