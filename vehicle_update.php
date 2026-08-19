<?php
require 'config.php';
require 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);
$vehicle_type = ($_POST['vehicle_type'] ?? 'car') === 'bike' ? 'bike' : 'car';
$vehicle_number = trim($_POST['vehicle_number'] ?? '');
$engine_number = trim($_POST['engine_number'] ?? '');
$chassis_number = trim($_POST['chassis_number'] ?? '');
$brand = trim($_POST['brand'] ?? '');
$model = trim($_POST['model'] ?? '');
$power = trim($_POST['power'] ?? '');
$transmission = ($_POST['transmission'] ?? 'manual') === 'auto' ? 'auto' : 'manual';
$year_of_manufacture = trim($_POST['year_of_manufacture'] ?? '');
$color = trim($_POST['color'] ?? '');
$assigned_to = trim($_POST['assigned_to'] ?? '');
$team = trim($_POST['team'] ?? '');
$notes = trim($_POST['notes'] ?? '');

// Empty optional unique fields must be stored as NULL (not ''), otherwise
// the UNIQUE constraint would treat two blank entries as duplicates.
$engine_number = $engine_number === '' ? null : $engine_number;
$chassis_number = $chassis_number === '' ? null : $chassis_number;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

if ($vehicle_number === '') {
    header('Location: vehicle_edit.php?id=' . $id . '&error=1');
    exit;
}

// ---- Uniqueness check: vehicle number, engine number, chassis number (excluding this vehicle) ----
$dupCheck = $conn->prepare("
  SELECT vehicle_number, engine_number, chassis_number FROM vehicles
  WHERE id != ?
    AND (
      vehicle_number = ?
      OR (engine_number IS NOT NULL AND engine_number = ?)
      OR (chassis_number IS NOT NULL AND chassis_number = ?)
    )
");
$dupCheck->bind_param('isss', $id, $vehicle_number, $engine_number, $chassis_number);
$dupCheck->execute();
$dupResult = $dupCheck->get_result();

$dupFields = [];
while ($row = $dupResult->fetch_assoc()) {
    if ($row['vehicle_number'] === $vehicle_number) $dupFields[] = 'vehicle_number';
    if ($engine_number !== null && $row['engine_number'] === $engine_number) $dupFields[] = 'engine_number';
    if ($chassis_number !== null && $row['chassis_number'] === $chassis_number) $dupFields[] = 'chassis_number';
}

if (!empty($dupFields)) {
    $dupFields = array_unique($dupFields);
    header('Location: vehicle_edit.php?id=' . $id . '&error=duplicate&fields=' . implode(',', $dupFields));
    exit;
}

$stmt = $conn->prepare("UPDATE vehicles SET
  vehicle_number = ?, engine_number = ?, chassis_number = ?, brand = ?, model = ?,
  power = ?, transmission = ?, year_of_manufacture = ?, color = ?, assigned_to = ?, team = ?, notes = ?
  WHERE id = ?");
$stmt->bind_param('ssssssssssssi',
  $vehicle_number, $engine_number, $chassis_number, $brand, $model,
  $power, $transmission, $year_of_manufacture, $color, $assigned_to, $team, $notes, $id
);

if (!$stmt->execute()) {
    if ($conn->errno === 1062) {
        header('Location: vehicle_edit.php?id=' . $id . '&error=duplicate&fields=vehicle_number,engine_number,chassis_number');
        exit;
    }
    header('Location: vehicle_edit.php?id=' . $id . '&error=1');
    exit;
}

header('Location: vehicle_detail.php?id=' . $id);
exit;
