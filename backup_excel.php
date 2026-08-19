<?php
/**
 * PFA Vehicle Maintenance Tracker
 * Excel Backup Generator
 * Creates / updates a single cumulative Excel (.xls) backup file combining old & new data.
 */

require 'config.php';
require 'includes/auth.php';

$dataDir = getPfaDataDir();
$backupJsonPath = $dataDir . '/pfa_tracker_backup_store.json';
$backupExcelPath = $dataDir . '/pfa_tracker_backup.xls';

// Load existing backup store if present
$store = [
    'vehicles' => [],
    'maintenance_types' => [],
    'maintenance_records' => [],
    'accidents' => []
];

if (file_exists($backupJsonPath)) {
    $existingContent = @file_get_contents($backupJsonPath);
    if ($existingContent) {
        $decoded = @json_decode($existingContent, true);
        if (is_array($decoded)) {
            foreach (['vehicles', 'maintenance_types', 'maintenance_records', 'accidents'] as $key) {
                if (isset($decoded[$key]) && is_array($decoded[$key])) {
                    foreach ($decoded[$key] as $k => $item) {
                        if (is_array($item) && isset($item['id'])) {
                            $store[$key][(string)$item['id']] = $item;
                        }
                    }
                }
            }
        }
    }
}

// 1. Fetch current DB vehicles and merge
$resVehicles = $conn->query("SELECT * FROM vehicles ORDER BY id ASC");
if ($resVehicles) {
    while ($row = $resVehicles->fetch_assoc()) {
        $store['vehicles'][(string)$row['id']] = $row;
    }
}

// 2. Fetch current DB maintenance types and merge
$resMTypes = $conn->query("
    SELECT mt.*, v.vehicle_number
    FROM maintenance_types mt
    LEFT JOIN vehicles v ON v.id = mt.vehicle_id
    ORDER BY mt.id ASC
");
if ($resMTypes) {
    while ($row = $resMTypes->fetch_assoc()) {
        $store['maintenance_types'][(string)$row['id']] = $row;
    }
}

// 3. Fetch current DB maintenance records and merge
$resMRecords = $conn->query("
    SELECT mr.*, mt.type_name, v.vehicle_type, v.vehicle_number, v.team, v.assigned_to
    FROM maintenance_records mr
    LEFT JOIN maintenance_types mt ON mt.id = mr.type_id
    LEFT JOIN vehicles v ON v.id = mt.vehicle_id
    ORDER BY mr.id ASC
");
if ($resMRecords) {
    while ($row = $resMRecords->fetch_assoc()) {
        $store['maintenance_records'][(string)$row['id']] = $row;
    }
}

// 4. Fetch current DB accidents and merge
$resAccidents = $conn->query("
    SELECT a.*, v.vehicle_type, v.vehicle_number, v.team, v.assigned_to
    FROM accidents a
    LEFT JOIN vehicles v ON v.id = a.vehicle_id
    ORDER BY a.id ASC
");
if ($resAccidents) {
    while ($row = $resAccidents->fetch_assoc()) {
        $store['accidents'][(string)$row['id']] = $row;
    }
}

// Clean up orphaned records from store where parent vehicle or maintenance type no longer exists
$validVehicleIds = array_keys($store['vehicles']);
foreach ($store['maintenance_types'] as $id => $mt) {
    if (isset($mt['vehicle_id']) && !in_array((string)$mt['vehicle_id'], $validVehicleIds, true)) {
        unset($store['maintenance_types'][$id]);
    }
}

$validTypeIds = array_keys($store['maintenance_types']);
foreach ($store['maintenance_records'] as $id => $mr) {
    if (isset($mr['type_id']) && !in_array((string)$mr['type_id'], $validTypeIds, true)) {
        unset($store['maintenance_records'][$id]);
    }
}

foreach ($store['accidents'] as $id => $acc) {
    if (isset($acc['vehicle_id']) && $acc['vehicle_id'] !== null && !in_array((string)$acc['vehicle_id'], $validVehicleIds, true)) {
        unset($store['accidents'][$id]);
    }
}

// Save updated cumulative store back to JSON file
@file_put_contents($backupJsonPath, json_encode($store, JSON_PRETTY_PRINT));

// Helper for escaping text for XML Spreadsheet 2003
function xmlEscape($val) {
    if ($val === null || $val === '') return '';
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

// Build XML Spreadsheet 2003 document (.xls) containing all data in worksheets
ob_start();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Bottom"/>
   <Borders/>
   <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>
   <Interior/>
   <NumberFormat/>
   <Protection/>
  </Style>
  <Style ss:ID="Header">
   <Font ss:FontName="Calibri" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#198754" ss:Pattern="Solid"/>
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="Title">
   <Font ss:FontName="Calibri" ss:Size="14" ss:Color="#198754" ss:Bold="1"/>
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
  </Style>
  <Style ss:ID="Currency">
   <NumberFormat ss:Format="#,##0.00"/>
  </Style>
 </Styles>

 <!-- Worksheet 1: Vehicles -->
 <Worksheet ss:Name="Vehicles">
  <Table>
   <Row ss:StyleID="Header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Type</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Number</Data></Cell>
    <Cell><Data ss:Type="String">Engine Number</Data></Cell>
    <Cell><Data ss:Type="String">Chassis Number</Data></Cell>
    <Cell><Data ss:Type="String">Brand</Data></Cell>
    <Cell><Data ss:Type="String">Model</Data></Cell>
    <Cell><Data ss:Type="String">Power</Data></Cell>
    <Cell><Data ss:Type="String">Transmission</Data></Cell>
    <Cell><Data ss:Type="String">Year</Data></Cell>
    <Cell><Data ss:Type="String">Color</Data></Cell>
    <Cell><Data ss:Type="String">Assigned To</Data></Cell>
    <Cell><Data ss:Type="String">Team</Data></Cell>
    <Cell><Data ss:Type="String">Notes</Data></Cell>
    <Cell><Data ss:Type="String">Created At</Data></Cell>
   </Row>
   <?php foreach ($store['vehicles'] as $v): ?>
   <Row>
    <Cell><Data ss:Type="Number"><?php echo intval($v['id']); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape(strtoupper($v['vehicle_type'] ?? '')); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['vehicle_number'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['engine_number'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['chassis_number'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['brand'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['model'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['power'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape(strtoupper($v['transmission'] ?? '')); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['year_of_manufacture'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['color'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['assigned_to'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['team'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['notes'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($v['created_at'] ?? ''); ?></Data></Cell>
   </Row>
   <?php endforeach; ?>
  </Table>
 </Worksheet>

 <!-- Worksheet 2: Maintenance Records -->
 <Worksheet ss:Name="Maintenance Records">
  <Table>
   <Row ss:StyleID="Header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Type</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Number</Data></Cell>
    <Cell><Data ss:Type="String">Team</Data></Cell>
    <Cell><Data ss:Type="String">Assigned To</Data></Cell>
    <Cell><Data ss:Type="String">Function</Data></Cell>
    <Cell><Data ss:Type="String">Work Date</Data></Cell>
    <Cell><Data ss:Type="String">Workshop / Serviced At</Data></Cell>
    <Cell><Data ss:Type="String">Description</Data></Cell>
    <Cell><Data ss:Type="String">Cost (Rs.)</Data></Cell>
    <Cell><Data ss:Type="String">Created At</Data></Cell>
   </Row>
   <?php foreach ($store['maintenance_records'] as $mr): ?>
   <Row>
    <Cell><Data ss:Type="Number"><?php echo intval($mr['id']); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape(strtoupper($mr['vehicle_type'] ?? '')); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['vehicle_number'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['team'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['assigned_to'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['type_name'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['work_date'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['workshop'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['description'] ?? ''); ?></Data></Cell>
    <Cell ss:StyleID="Currency"><Data ss:Type="Number"><?php echo floatval($mr['cost'] ?? 0); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mr['created_at'] ?? ''); ?></Data></Cell>
   </Row>
   <?php endforeach; ?>
  </Table>
 </Worksheet>

 <!-- Worksheet 3: Accidents -->
 <Worksheet ss:Name="Accidents">
  <Table>
   <Row ss:StyleID="Header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Type</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Number</Data></Cell>
    <Cell><Data ss:Type="String">Team</Data></Cell>
    <Cell><Data ss:Type="String">Assigned To</Data></Cell>
    <Cell><Data ss:Type="String">Accident Date</Data></Cell>
    <Cell><Data ss:Type="String">Driver Name</Data></Cell>
    <Cell><Data ss:Type="String">Venue</Data></Cell>
    <Cell><Data ss:Type="String">Details</Data></Cell>
    <Cell><Data ss:Type="String">Created At</Data></Cell>
   </Row>
   <?php foreach ($store['accidents'] as $acc): ?>
   <Row>
    <Cell><Data ss:Type="Number"><?php echo intval($acc['id']); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape(strtoupper($acc['vehicle_type'] ?? '')); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['vehicle_number'] ?? 'N/A'); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['team'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['assigned_to'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['accident_date'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['driver_name'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['venue'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['details'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($acc['created_at'] ?? ''); ?></Data></Cell>
   </Row>
   <?php endforeach; ?>
  </Table>
 </Worksheet>

 <!-- Worksheet 4: Maintenance Types -->
 <Worksheet ss:Name="Maintenance Types">
  <Table>
   <Row ss:StyleID="Header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">Vehicle Number</Data></Cell>
    <Cell><Data ss:Type="String">Function Name</Data></Cell>
    <Cell><Data ss:Type="String">Created At</Data></Cell>
   </Row>
   <?php foreach ($store['maintenance_types'] as $mt): ?>
   <Row>
    <Cell><Data ss:Type="Number"><?php echo intval($mt['id']); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mt['vehicle_number'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mt['type_name'] ?? ''); ?></Data></Cell>
    <Cell><Data ss:Type="String"><?php echo xmlEscape($mt['created_at'] ?? ''); ?></Data></Cell>
   </Row>
   <?php endforeach; ?>
  </Table>
 </Worksheet>
</Workbook>
<?php
$xmlContent = ob_get_clean();

// Overwrite single backup file location on disk (only one backup file exists)
@file_put_contents($backupExcelPath, $xmlContent);

// Stream file for download as pfa_tracker_backup.xls
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="pfa_tracker_backup.xls"');
header('Content-Length: ' . strlen($xmlContent));
header('Cache-Control: max-age=0, must-revalidate');

echo $xmlContent;
exit;
