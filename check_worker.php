<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$config = require 'config/database.php';
$db = new PDO('sqlite:' . $config['sqlite']['path']);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Checking Worker Status ===\n";
$stmt = $db->query('SELECT * FROM worker_status WHERE id = 1');
$status = $stmt->fetch(PDO::FETCH_ASSOC);

if ($status) {
    echo "Status: {$status['status']}\n";
    echo "PID: {$status['pid']}\n";
    echo "Last Heartbeat: {$status['last_heartbeat']}\n";
    
    if ($status['last_heartbeat']) {
        $lastHeartbeat = strtotime($status['last_heartbeat']);
        $now = time();
        $age = $now - $lastHeartbeat;
        echo "Heartbeat age: $age seconds ago\n";
        
        if ($age > 10) {
            echo "⚠ WARNING: Worker is NOT running or stale!\n";
        } else {
            echo "✓ Worker is running and healthy\n";
        }
    }
} else {
    echo "⚠ No worker status found\n";
}

echo "\n=== Checking Schedules ===\n";
$stmt = $db->query('SELECT * FROM backup_schedules WHERE enabled = 1');
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($schedules as $s) {
    echo "Schedule: {$s['name']}\n";
    echo "  Cron: {$s['cron_expression']}\n";
    echo "  Next Run: {$s['next_run_at']}\n";
    echo "  Last Run: {$s['last_run_at']}\n";
    
    $now = date('Y-m-d H:i:s');
    echo "  Current Time: $now\n";
    
    if ($s['next_run_at'] && $s['next_run_at'] <= $now) {
        echo "  ⚠ SHOULD RUN NOW!\n";
    } else {
        echo "  ✓ Scheduled for future\n";
    }
    echo "\n";
}

echo "\n=== Checking Recent Backup History ===\n";
$stmt = $db->query('SELECT * FROM backup_history ORDER BY started_at DESC LIMIT 5');
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($history) > 0) {
    foreach ($history as $h) {
        echo "Backup: {$h['schedule_name']} - {$h['database_name']}\n";
        echo "  Started: {$h['started_at']}\n";
        echo "  Status: {$h['status']}\n";
        echo "  Duration: {$h['duration_seconds']}s\n\n";
    }
} else {
    echo "No backup history found\n";
}

