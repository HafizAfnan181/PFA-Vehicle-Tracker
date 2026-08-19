<?php
require 'config.php';
require 'includes/auth.php';
header('Content-Type: application/json');

$typeId = intval($_GET['type_id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM maintenance_records WHERE type_id = ? ORDER BY work_date DESC, id DESC");
$stmt->bind_param('i', $typeId);
$stmt->execute();
$result = $stmt->get_result();

$records = [];
while ($row = $result->fetch_assoc()) {
    $row['work_date_formatted'] = date('d M Y', strtotime($row['work_date']));
    $records[] = $row;
}

echo json_encode(['success' => true, 'records' => $records]);
