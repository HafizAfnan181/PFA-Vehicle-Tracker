<?php
require 'config.php';
require 'includes/auth.php';

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Fetch vehicle type for redirection
    $stmt = $conn->prepare("SELECT vehicle_type, vehicle_number FROM vehicles WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $vehicleRow = $stmt->get_result()->fetch_assoc();

    // 1. Delete associated accidents from database
    $delAcc = $conn->prepare("DELETE FROM accidents WHERE vehicle_id = ?");
    $delAcc->bind_param('i', $id);
    $delAcc->execute();

    // 2. Delete associated maintenance records from database
    $delRecords = $conn->prepare("DELETE FROM maintenance_records WHERE type_id IN (SELECT id FROM maintenance_types WHERE vehicle_id = ?)");
    $delRecords->bind_param('i', $id);
    $delRecords->execute();

    // 3. Delete maintenance types from database
    $delTypes = $conn->prepare("DELETE FROM maintenance_types WHERE vehicle_id = ?");
    $delTypes->bind_param('i', $id);
    $delTypes->execute();

    // 4. Delete the vehicle itself from database
    $delVeh = $conn->prepare("DELETE FROM vehicles WHERE id = ?");
    $delVeh->bind_param('i', $id);
    $delVeh->execute();

    // 5. Clean up from cumulative backup store JSON if present
    $dataDir = getPfaDataDir();
    $backupJsonPath = $dataDir . '/pfa_tracker_backup_store.json';
    if (file_exists($backupJsonPath)) {
        $existingContent = @file_get_contents($backupJsonPath);
        if ($existingContent) {
            $store = json_decode($existingContent, true);
            if (is_array($store)) {
                // Remove vehicle
                unset($store['vehicles'][(string)$id], $store['vehicles'][$id]);

                // Find type IDs for this vehicle and remove them
                $removedTypeIds = [];
                if (isset($store['maintenance_types']) && is_array($store['maintenance_types'])) {
                    foreach ($store['maintenance_types'] as $mtId => $mt) {
                        if (isset($mt['vehicle_id']) && intval($mt['vehicle_id']) === $id) {
                            $removedTypeIds[] = intval($mtId);
                            if (isset($mt['id'])) $removedTypeIds[] = intval($mt['id']);
                            unset($store['maintenance_types'][$mtId]);
                        }
                    }
                }
                $removedTypeIds = array_unique($removedTypeIds);

                // Remove maintenance records belonging to removed types
                if (isset($store['maintenance_records']) && is_array($store['maintenance_records'])) {
                    foreach ($store['maintenance_records'] as $mrId => $mr) {
                        $mrTypeId = intval($mr['type_id'] ?? 0);
                        if (in_array($mrTypeId, $removedTypeIds, true) ||
                            (isset($mr['vehicle_number']) && $vehicleRow && $mr['vehicle_number'] === $vehicleRow['vehicle_number'])) {
                            unset($store['maintenance_records'][$mrId]);
                        }
                    }
                }

                // Remove accident reports for this vehicle
                if (isset($store['accidents']) && is_array($store['accidents'])) {
                    foreach ($store['accidents'] as $accId => $acc) {
                        if (isset($acc['vehicle_id']) && intval($acc['vehicle_id']) === $id) {
                            unset($store['accidents'][$accId]);
                        }
                    }
                }

                @file_put_contents($backupJsonPath, json_encode($store, JSON_PRETTY_PRINT));
            }
        }
    }
}

if (!empty($vehicleRow) && $vehicleRow['vehicle_type'] === 'bike') {
    header('Location: bikes.php');
} else {
    header('Location: cars.php');
}
exit;

