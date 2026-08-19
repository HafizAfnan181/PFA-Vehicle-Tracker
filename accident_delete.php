<?php
require 'config.php';
require 'includes/auth.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("DELETE FROM accidents WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();

$dataDir = getPfaDataDir();
$backupJsonPath = $dataDir . '/pfa_tracker_backup_store.json';
if (file_exists($backupJsonPath)) {
    $existingContent = @file_get_contents($backupJsonPath);
    if ($existingContent) {
        $store = json_decode($existingContent, true);
        if (is_array($store) && isset($store['accidents'][$id])) {
            unset($store['accidents'][$id]);
            @file_put_contents($backupJsonPath, json_encode($store, JSON_PRETTY_PRINT));
        }
    }
}

header('Location: accidents.php');
exit;
