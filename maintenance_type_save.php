<?php
require 'config.php';
require 'includes/auth.php';
header('Content-Type: application/json');

$vehicleId = intval($_POST['vehicle_id'] ?? 0);
$typeName = trim($_POST['type_name'] ?? '');

if ($vehicleId <= 0 || $typeName === '') {
    echo json_encode(['success' => false, 'message' => 'Column name is required.']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO maintenance_types (vehicle_id, type_name) VALUES (?, ?)");
$stmt->bind_param('is', $vehicleId, $typeName);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
