<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$config = require __DIR__ . '/database.php';
$dbPath = $config['sqlite']['path'];
$dbDir = dirname($dbPath);

if (!is_dir($dbDir)) {
    mkdir($dbDir, 0755, true);
}

$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec("
CREATE TABLE IF NOT EXISTS backup_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    databases TEXT NOT NULL,
    cron_expression TEXT NOT NULL,
    enabled INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_run_at DATETIME,
    next_run_at DATETIME,
    description TEXT
)
");

$db->exec("
CREATE TABLE IF NOT EXISTS backup_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    schedule_id INTEGER,
    database_name TEXT NOT NULL,
    file_path TEXT,
    file_size INTEGER,
    status TEXT NOT NULL,
    started_at DATETIME NOT NULL,
    completed_at DATETIME,
    error_message TEXT,
    duration_seconds INTEGER,
    FOREIGN KEY (schedule_id) REFERENCES backup_schedules(id) ON DELETE SET NULL
)
");

$db->exec("
CREATE TABLE IF NOT EXISTS system_settings (
    key TEXT PRIMARY KEY,
    value TEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
)
");

$db->exec("
CREATE TABLE IF NOT EXISTS worker_status (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    status TEXT NOT NULL,
    started_at DATETIME,
    last_heartbeat DATETIME,
    pid INTEGER,
    error_message TEXT
)
");

$db->exec("CREATE INDEX IF NOT EXISTS idx_schedules_enabled ON backup_schedules(enabled)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_schedules_next_run ON backup_schedules(next_run_at)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_history_schedule ON backup_history(schedule_id)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_history_status ON backup_history(status)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_history_started ON backup_history(started_at)");

$stmt = $db->query("SELECT COUNT(*) FROM worker_status WHERE id = 1");
if ($stmt->fetchColumn() == 0) {
    $db->exec("INSERT INTO worker_status (id, status) VALUES (1, 'stopped')");
}

echo "Database initialized successfully at: $dbPath\n";

