<?php
require 'config.php';
require 'includes/auth.php';

$reportType = ($_GET['report_type'] ?? 'maintenance') === 'accident' ? 'accident' : 'maintenance';
$vehicleScope = trim($_GET['vehicle_id'] ?? 'all');
$functionName = trim($_GET['function_name'] ?? 'all');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

function buildVehicleScopeClause($vehicleScope, $alias = 'v') {
    if ($vehicleScope === 'all_cars') {
        return [" AND {$alias}.vehicle_type = 'car' ", [], ''];
    }
    if ($vehicleScope === 'all_bikes') {
        return [" AND {$alias}.vehicle_type = 'bike' ", [], ''];
    }
    if ($vehicleScope !== '' && $vehicleScope !== 'all' && ctype_digit((string)$vehicleScope)) {
        return [" AND {$alias}.id = ? ", [intval($vehicleScope)], 'i'];
    }
    return ['', [], ''];
}

$filename = ($reportType === 'accident' ? 'pfa_accident_report_' : 'pfa_maintenance_report_') . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel

if ($reportType === 'maintenance') {
    $sql = "
      SELECT mr.work_date, mr.workshop, mr.description, mr.cost,
             mt.type_name,
             v.vehicle_type, v.vehicle_number, v.team, v.assigned_to
      FROM maintenance_records mr
      JOIN maintenance_types mt ON mt.id = mr.type_id
      JOIN vehicles v ON v.id = mt.vehicle_id
      WHERE 1=1
    ";
    $params = [];
    $types = '';

    list($scopeSql, $scopeParams, $scopeTypes) = buildVehicleScopeClause($vehicleScope, 'v');
    $sql .= $scopeSql;
    $params = array_merge($params, $scopeParams);
    $types .= $scopeTypes;

    if ($functionName !== '' && $functionName !== 'all') {
        $sql .= " AND mt.type_name = ? ";
        $params[] = $functionName;
        $types .= 's';
    }
    if ($dateFrom !== '') {
        $sql .= " AND mr.work_date >= ? ";
        $params[] = $dateFrom;
        $types .= 's';
    }
    if ($dateTo !== '') {
        $sql .= " AND mr.work_date <= ? ";
        $params[] = $dateTo;
        $types .= 's';
    }

    $sql .= " ORDER BY v.vehicle_type, v.vehicle_number, mt.type_name, mr.work_date ";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    fputcsv($out, ['Vehicle Type', 'Vehicle Number', 'Team', 'Assigned To', 'Function', 'Date', 'Repaired/Serviced At', 'Description', 'Cost (Rs.)']);

    while ($row = $result->fetch_assoc()) {
        fputcsv($out, [
            strtoupper($row['vehicle_type']),
            $row['vehicle_number'],
            $row['team'] ?: '',
            $row['assigned_to'] ?: '',
            $row['type_name'],
            date('d M Y', strtotime($row['work_date'])),
            $row['workshop'] ?: '',
            $row['description'] ?: '',
            $row['cost'] !== null ? number_format($row['cost'], 2, '.', '') : '',
        ]);
    }
} else {
    $sql = "
      SELECT a.accident_date, a.driver_name, a.venue, a.details,
             v.vehicle_type, v.vehicle_number, v.team, v.assigned_to
      FROM accidents a
      LEFT JOIN vehicles v ON v.id = a.vehicle_id
      WHERE 1=1
    ";
    $params = [];
    $types = '';

    list($scopeSql, $scopeParams, $scopeTypes) = buildVehicleScopeClause($vehicleScope, 'v');
    $sql .= $scopeSql;
    $params = array_merge($params, $scopeParams);
    $types .= $scopeTypes;

    if ($dateFrom !== '') {
        $sql .= " AND a.accident_date >= ? ";
        $params[] = $dateFrom;
        $types .= 's';
    }
    if ($dateTo !== '') {
        $sql .= " AND a.accident_date <= ? ";
        $params[] = $dateTo;
        $types .= 's';
    }

    $sql .= " ORDER BY a.accident_date DESC ";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    fputcsv($out, ['Vehicle Type', 'Vehicle Number', 'Team', 'Assigned To', 'Date', 'Driver', 'Venue', 'Details']);

    while ($row = $result->fetch_assoc()) {
        fputcsv($out, [
            $row['vehicle_type'] ? strtoupper($row['vehicle_type']) : '',
            $row['vehicle_number'] ?: 'N/A',
            $row['team'] ?: '',
            $row['assigned_to'] ?: '',
            date('d M Y', strtotime($row['accident_date'])),
            $row['driver_name'] ?: '',
            $row['venue'] ?: '',
            $row['details'] ?: '',
        ]);
    }
}

fclose($out);
exit;
