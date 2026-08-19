<?php
require 'config.php';
require 'includes/auth.php';

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("SELECT vehicle_id FROM maintenance_types WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    // 1. Delete associated maintenance records from database
    $delRec = $conn->prepare("DELETE FROM maintenance_records WHERE type_id = ?");
    $delRec->bind_param('i', $id);
    $delRec->execute();

    // 2. Delete maintenance type from database
    $del = $conn->prepare("DELETE FROM maintenance_types WHERE id = ?");
    $del->bind_param('i', $id);
    $del->execute();

    // 3. Clean up backup store JSON
    $dataDir = getPfaDataDir();
    $backupJsonPath = $dataDir . '/pfa_tracker_backup_store.json';
    if (file_exists($backupJsonPath)) {
        $existingContent = @file_get_contents($backupJsonPath);
        if ($existingContent) {
            $store = json_decode($existingContent, true);
            if (is_array($store)) {
                unset($store['maintenance_types'][(string)$id], $store['maintenance_types'][$id]);

                if (isset($store['maintenance_records']) && is_array($store['maintenance_records'])) {
                    foreach ($store['maintenance_records'] as $mrId => $mr) {
                        if (isset($mr['type_id']) && intval($mr['type_id']) === $id) {
                            unset($store['maintenance_records'][$mrId]);
                        }
                    }
                }

                @file_put_contents($backupJsonPath, json_encode($store, JSON_PRETTY_PRINT));
            }
        }
    }
} else {
    $row = null;
}

if ($row) {
    header('Location: vehicle_detail.php?id=' . $row['vehicle_id']);
} else {
    header('Location: index.php');
}
exit;

