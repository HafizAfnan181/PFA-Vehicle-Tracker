<?php
$dbPaths = [
    __DIR__ . '/../data/pfa_tracker.sqlite',
    __DIR__ . '/../dist/win-unpacked/resources/app/data/pfa_tracker.sqlite',
    getenv('LOCALAPPDATA') . '/Programs/PFA Vehicle Maintenance Tracker/resources/app/data/pfa_tracker.sqlite',
    getenv('APPDATA') . '/PFA-Vehicle-Tracker/data/pfa_tracker.sqlite',
];

$emptyJsonContent = json_encode([
    'vehicles' => new stdClass(),
    'maintenance_types' => [],
    'maintenance_records' => [],
    'accidents' => []
], JSON_PRETTY_PRINT);

foreach ($dbPaths as $path) {
    if (file_exists($path)) {
        echo "Processing SQLite DB: $path\n";
        try {
            $pdo = new PDO('sqlite:' . $path);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec("DELETE FROM vehicles;");
            $pdo->exec("DELETE FROM maintenance_types;");
            $pdo->exec("DELETE FROM maintenance_records;");
            $pdo->exec("DELETE FROM accidents;");
            $pdo->exec("VACUUM;");
            echo "Successfully cleaned tables in: $path\n";
        } catch (Exception $e) {
            echo "Error cleaning $path: " . $e->getMessage() . "\n";
        }

        $dir = dirname($path);
        $jsonFile = $dir . '/pfa_tracker_backup_store.json';
        file_put_contents($jsonFile, $emptyJsonContent);
        echo "Reset backup json: $jsonFile\n";

        $xlsFile = $dir . '/pfa_tracker_backup.xls';
        if (file_exists($xlsFile)) {
            @unlink($xlsFile);
            echo "Removed old excel backup: $xlsFile\n";
        }
    } else {
        echo "File does not exist (skipping): $path\n";
    }
}
