<?php
// PHP error configuration for clean JSON responses
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Migration to SQLite & Terminal Logging
$dbPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'admission.sqlite';
$schemaPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'database.sqlite.sql';

// Ensure the temp directory exists
if (!is_dir(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0777, true);
}

// Ensure sessions directory exists
$sessionPath = dirname($dbPath) . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
ini_set('session.save_path', $sessionPath);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * A simple PDO wrapper to log queries to the terminal
 */
class LoggedPDO extends PDO {
    public function __construct($dsn, $username = null, $password = null, $options = []) {
        parent::__construct($dsn, $username, $password, $options);
    }

    public function prepare($query, $options = []) {
        $this->log("Preparing: " . $query);
        return parent::prepare($query, $options);
    }

    public function query($query, ...$args) {
        $this->log("Query: " . $query);
        return parent::query($query, ...$args);
    }

    public function exec($statement) {
        $this->log("Executing: " . $statement);
        return parent::exec($statement);
    }

    private function log($message) {
        // Output to terminal via error_log (which php -S captures)
        $timestamp = date('H:i:s');
        error_log("\033[34m[SQL $timestamp]\033[0m $message");
    }
}

try {
    $dbExists = file_exists($dbPath);
    $pdo = new LoggedPDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Auto-initialize SQLite database if it's new
    if (!$dbExists && file_exists($schemaPath)) {
        error_log("\033[32m[DB INIT]\033[0m Initializing new SQLite database from schema...");
        $sql = file_get_contents($schemaPath);
        $pdo->exec($sql);
        error_log("\033[32m[DB INIT]\033[0m Database setup complete.");
    }

} catch(PDOException $e) {
    if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
    die("Database Error: " . $e->getMessage());
}
