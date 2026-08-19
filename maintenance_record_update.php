<?php
require 'config.php';
require 'includes/auth.php';
require 'includes/date_rules.php';
header('Content-Type: application/json');

$id = intval($_POST['record_id'] ?? 0);
$workDate = trim($_POST['work_date'] ?? '');
$workshop = trim($_POST['workshop'] ?? '');
$description = trim($_POST['description'] ?? '');
$cost = ($_POST['cost'] ?? '') === '' ? null : floatval($_POST['cost']);

if ($id <= 0 || $workDate === '') {
    echo json_encode(['success' => false, 'message' => 'Date is required.']);
    exit;
}

// Look up the vehicle's year of manufacture (via this record's maintenance
// type) so the work date can be checked against it.
$yearStmt = $conn->prepare("SELECT v.year_of_manufacture FROM maintenance_records mr JOIN maintenance_types mt ON mt.id = mr.type_id JOIN vehicles v ON v.id = mt.vehicle_id WHERE mr.id = ?");
$yearStmt->bind_param('i', $id);
$yearStmt->execute();
$yearRow = $yearStmt->get_result()->fetch_assoc();
$yearOfManufacture = $yearRow['year_of_manufacture'] ?? null;

$dateCheck = validate_record_date($workDate, $yearOfManufacture);
if (!$dateCheck['valid']) {
    echo json_encode(['success' => false, 'message' => $dateCheck['message']]);
    exit;
}

$stmt = $conn->prepare("UPDATE maintenance_records SET work_date = ?, workshop = ?, description = ?, cost = ? WHERE id = ?");
$stmt->bind_param('sssdi', $workDate, $workshop, $description, $cost, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
