<?php
require 'config.php';
require 'includes/auth.php';
require 'includes/date_rules.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: accidents.php');
    exit;
}

$vehicleId = ($_POST['vehicle_id'] ?? '') === '' ? null : intval($_POST['vehicle_id']);
$accidentDate = trim($_POST['accident_date'] ?? '');
$driverName = trim($_POST['driver_name'] ?? '');
$venue = trim($_POST['venue'] ?? '');
$details = trim($_POST['details'] ?? '');

if ($accidentDate === '') {
    header('Location: accidents.php');
    exit;
}

// If this accident is linked to a vehicle, look up its year of manufacture
// so the accident date can be checked against it.
$yearOfManufacture = null;
if ($vehicleId) {
    $yearStmt = $conn->prepare("SELECT year_of_manufacture FROM vehicles WHERE id = ?");
    $yearStmt->bind_param('i', $vehicleId);
    $yearStmt->execute();
    $yearRow = $yearStmt->get_result()->fetch_assoc();
    $yearOfManufacture = $yearRow['year_of_manufacture'] ?? null;
}

$dateCheck = validate_record_date($accidentDate, $yearOfManufacture);
if (!$dateCheck['valid']) {
    header('Location: accidents.php?error=' . urlencode($dateCheck['message']) . ($vehicleId ? '&vehicle_id=' . $vehicleId : ''));
    exit;
}

$stmt = $conn->prepare("INSERT INTO accidents (vehicle_id, accident_date, driver_name, venue, details) VALUES (?,?,?,?,?)");
$stmt->bind_param('issss', $vehicleId, $accidentDate, $driverName, $venue, $details);
$stmt->execute();

header('Location: accidents.php');
exit;
