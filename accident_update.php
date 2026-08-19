<?php
require 'config.php';
require 'includes/auth.php';
require 'includes/date_rules.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: accidents.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);
$vehicleId = ($_POST['vehicle_id'] ?? '') === '' ? null : intval($_POST['vehicle_id']);
$accidentDate = trim($_POST['accident_date'] ?? '');
$driverName = trim($_POST['driver_name'] ?? '');
$venue = trim($_POST['venue'] ?? '');
$details = trim($_POST['details'] ?? '');

if ($id <= 0) {
    header('Location: accidents.php');
    exit;
}

if ($accidentDate === '') {
    header('Location: accident_edit.php?id=' . $id);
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
    header('Location: accident_edit.php?id=' . $id . '&error=' . urlencode($dateCheck['message']));
    exit;
}

$stmt = $conn->prepare("UPDATE accidents SET vehicle_id = ?, accident_date = ?, driver_name = ?, venue = ?, details = ? WHERE id = ?");
$stmt->bind_param('issssi', $vehicleId, $accidentDate, $driverName, $venue, $details, $id);
$stmt->execute();

header('Location: accidents.php');
exit;
