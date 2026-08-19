<?php
require 'config.php';
require 'includes/auth.php';
require 'includes/date_rules.php';
header('Content-Type: application/json');

$typeId = intval($_POST['type_id'] ?? 0);
$workDate = trim($_POST['work_date'] ?? '');
$workshop = trim($_POST['workshop'] ?? '');
$description = trim($_POST['description'] ?? '');
$cost = ($_POST['cost'] ?? '') === '' ? null : floatval($_POST['cost']);

if ($typeId <= 0 || $workDate === '') {
    echo json_encode(['success' => false, 'message' => 'Date is required.']);
    exit;
}

// Look up the vehicle's year of manufacture (via this maintenance type) so
// the work date can be checked against it.
$yearStmt = $conn->prepare("SELECT v.year_of_manufacture FROM maintenance_types mt JOIN vehicles v ON v.id = mt.vehicle_id WHERE mt.id = ?");
$yearStmt->bind_param('i', $typeId);
$yearStmt->execute();
$yearRow = $yearStmt->get_result()->fetch_assoc();
$yearOfManufacture = $yearRow['year_of_manufacture'] ?? null;

$dateCheck = validate_record_date($workDate, $yearOfManufacture);
if (!$dateCheck['valid']) {
    echo json_encode(['success' => false, 'message' => $dateCheck['message']]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO maintenance_records (type_id, work_date, workshop, description, cost) VALUES (?,?,?,?,?)");
$stmt->bind_param('isssd', $typeId, $workDate, $workshop, $description, $cost);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
