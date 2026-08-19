<?php
/**
 * PFA Vehicle Maintenance Tracker
 * Database configuration & SQLite/MySQL Auto-Compatibility Adapter
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pfa_vehicle_tracker');

function getPfaDataDir() {
    // 1. Try local data folder relative to app root
    $localDir = __DIR__ . '/data';
    if (!file_exists($localDir)) {
        @mkdir($localDir, 0777, true);
    }
    if (file_exists($localDir) && is_writable($localDir)) {
        $testFile = $localDir . '/.perm_test';
        if (@file_put_contents($testFile, '1') !== false) {
            @unlink($testFile);
            return $localDir;
        }
    }

    // 2. Fallback to User AppData directory if app root is read-only (e.g., Program Files)
    $appData = getenv('APPDATA') ?: getenv('LOCALAPPDATA');
    if (!$appData) {
        $appData = sys_get_temp_dir();
    }

    $userDir = rtrim($appData, '/\\') . '/PFA-Vehicle-Tracker/data';
    if (!file_exists($userDir)) {
        @mkdir($userDir, 0777, true);
    }
    return $userDir;
}

$dataDir = getPfaDataDir();
$sqliteFile = $dataDir . '/pfa_tracker.sqlite';

class SQLiteResult {
    private $rows;
    private $currentIndex = 0;
    public $num_rows = 0;

    public function __construct(array $rows) {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc() {
        if ($this->currentIndex < $this->num_rows) {
            return $this->rows[$this->currentIndex++];
        }
        return null;
    }

    public function fetch_row() {
        if ($this->currentIndex < $this->num_rows) {
            $row = $this->rows[$this->currentIndex++];
            return array_values($row);
        }
        return null;
    }

    public function fetch_all($mode = MYSQLI_ASSOC) {
        if ($mode === MYSQLI_NUM) {
            return array_map('array_values', $this->rows);
        }
        return $this->rows;
    }
}

class SQLiteStatement {
    private $pdo;
    private $stmt;
    private $params = [];
    private $executedResult = null;
    public $errno = 0;
    public $error = '';
    public $insert_id = 0;

    public function __construct(PDO $pdo, string $sql) {
        $this->pdo = $pdo;
        // Normalize MySQL specific syntax to SQLite
        $sql = preg_replace('/AUTO_INCREMENT/i', 'AUTOINCREMENT', $sql);
        $sql = preg_replace('/ENGINE\s*=\s*\w+/i', '', $sql);
        $this->stmt = $this->pdo->prepare($sql);
    }

    public function bind_param($types, &...$vars) {
        $this->params = [];
        foreach ($vars as $i => &$var) {
            $this->params[] = &$var;
        }
        return true;
    }

    public function execute() {
        $this->errno = 0;
        $this->error = '';
        try {
            $boundParams = [];
            foreach ($this->params as $p) {
                $boundParams[] = $p;
            }
            $success = $this->stmt->execute($boundParams);
            if ($success) {
                $lastId = (int)$this->pdo->lastInsertId();
                if ($lastId > 0) {
                    $this->insert_id = $lastId;
                    $GLOBALS['sqlite_last_insert_id'] = $lastId;
                }
            }
            return $success;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            if (strpos($e->getMessage(), 'CONSTRAINT') !== false || strpos($e->getMessage(), 'UNIQUE') !== false) {
                $this->errno = 1062; // MySQL duplicate entry error code
                $GLOBALS['sqlite_last_errno'] = 1062;
            } else {
                $this->errno = 1;
                $GLOBALS['sqlite_last_errno'] = 1;
            }
            return false;
        }
    }

    public function get_result() {
        try {
            $rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            return new SQLiteResult($rows);
        } catch (Exception $e) {
            return new SQLiteResult([]);
        }
    }

    public function close() {
        return true;
    }
}

class SQLiteConnection {
    private $pdo;
    public $error = '';
    public $connect_error = null;

    public function __construct(string $dbPath) {
        try {
            $isNew = !file_exists($dbPath) || filesize($dbPath) === 0;
            $this->pdo = new PDO('sqlite:' . $dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->exec('PRAGMA journal_mode = WAL;');
            $this->pdo->exec('PRAGMA synchronous = NORMAL;');
            $this->pdo->exec('PRAGMA foreign_keys = ON;');
            if ($isNew) {
                $this->initSchema();
            }
        } catch (PDOException $e) {
            $this->connect_error = $e->getMessage();
        }
    }

    private function initSchema() {
        $queries = [
            "CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );",
            "CREATE TABLE IF NOT EXISTS vehicles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vehicle_type TEXT NOT NULL,
                vehicle_number TEXT NOT NULL UNIQUE,
                engine_number TEXT DEFAULT NULL UNIQUE,
                chassis_number TEXT DEFAULT NULL UNIQUE,
                brand TEXT DEFAULT NULL,
                model TEXT DEFAULT NULL,
                power TEXT DEFAULT NULL,
                transmission TEXT NOT NULL DEFAULT 'manual',
                year_of_manufacture TEXT DEFAULT NULL,
                color TEXT DEFAULT NULL,
                assigned_to TEXT DEFAULT NULL,
                team TEXT DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );",
            "CREATE TABLE IF NOT EXISTS maintenance_types (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vehicle_id INTEGER NOT NULL,
                type_name TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
            );",
            "CREATE TABLE IF NOT EXISTS maintenance_records (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                type_id INTEGER NOT NULL,
                work_date DATE NOT NULL,
                workshop TEXT DEFAULT NULL,
                description TEXT DEFAULT NULL,
                cost REAL DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (type_id) REFERENCES maintenance_types(id) ON DELETE CASCADE
            );",
            "CREATE TABLE IF NOT EXISTS accidents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                vehicle_id INTEGER DEFAULT NULL,
                accident_date DATE NOT NULL,
                driver_name TEXT DEFAULT NULL,
                venue TEXT DEFAULT NULL,
                details TEXT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
            );"
        ];

        foreach ($queries as $q) {
            $this->pdo->exec($q);
        }

        // Seed default admin user if users table is empty
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM users");
        if ($stmt && $stmt->fetchColumn() == 0) {
            $defaultUsername = 'pfa_admin';
            $defaultPassword = password_hash('PFA@Vehicle2026', PASSWORD_DEFAULT);
            $ins = $this->pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $ins->execute([$defaultUsername, $defaultPassword]);
        }
    }

    public function query(string $sql) {
        $this->errno = 0;
        $this->error = '';
        try {
            $stmt = $this->pdo->query($sql);
            if ($stmt) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                return new SQLiteResult($rows);
            }
            return new SQLiteResult([]);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->errno = 1;
            return false;
        }
    }

    public function prepare(string $sql) {
        return new SQLiteStatement($this->pdo, $sql);
    }

    public function set_charset(string $charset) {
        return true;
    }

    public function real_escape_string(string $string) {
        return addslashes($string);
    }

    public function escape_string(string $string) {
        return addslashes($string);
    }

    public function __get($name) {
        if ($name === 'insert_id') {
            return $GLOBALS['sqlite_last_insert_id'] ?? (int)$this->pdo->lastInsertId();
        }
        if ($name === 'errno') {
            return $GLOBALS['sqlite_last_errno'] ?? 0;
        }
        return null;
    }
}

// In standalone application, default directly to SQLite to avoid 4-second MySQL connection timeout penalty
$useMysql = false;
if (defined('ENABLE_MYSQL') && ENABLE_MYSQL === true && extension_loaded('mysqli')) {
    mysqli_report(MYSQLI_REPORT_OFF);
    @$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) {
        $useMysql = true;
        $conn->set_charset('utf8mb4');
    }
}

if (!$useMysql) {
    $conn = new SQLiteConnection($sqliteFile);
    if ($conn->connect_error) {
        die('Database initialization error: ' . $conn->connect_error);
    }
}

// Start session on every page that includes this file
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
