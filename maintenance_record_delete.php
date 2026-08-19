<?php
require 'config.php';
require 'includes/auth.php';
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("DELETE FROM maintenance_records WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();

$dataDir = getPfaDataDir();
$backupJsonPath = $dataDir . '/pfa_tracker_backup_store.json';
if (file_exists($backupJsonPath)) {
    $existingContent = @file_get_contents($backupJsonPath);
    if ($existingContent) {
        $store = json_decode($existingContent, true);
        if (is_array($store) && isset($store['maintenance_records'][$id])) {
            unset($store['maintenance_records'][$id]);
            @file_put_contents($backupJsonPath, json_encode($store, JSON_PRETTY_PRINT));
        }
    }
}

echo json_encode(['success' => true]);
