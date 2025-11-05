<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

$config = require __DIR__ . '/../config/database.php';
$dbPath = $config['sqlite']['path'];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

while (true) {
    if (connection_aborted()) {
        break;
    }
    
    $stmt = $db->query("
        SELECT * FROM backup_schedules 
        WHERE enabled = 1 
        ORDER BY next_run_at ASC 
        LIMIT 1
    ");
    $nextSchedule = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $countdown = null;
    if ($nextSchedule && $nextSchedule['next_run_at']) {
        $nextRunTime = strtotime($nextSchedule['next_run_at']);
        $currentTime = time();
        $diff = $nextRunTime - $currentTime;
        
        if ($diff > 0) {
            $hours = floor($diff / 3600);
            $minutes = floor(($diff % 3600) / 60);
            $seconds = $diff % 60;
            
            $countdown = [
                'total_seconds' => $diff,
                'hours' => $hours,
                'minutes' => $minutes,
                'seconds' => $seconds,
                'next_run_at' => $nextSchedule['next_run_at'],
                'schedule_name' => $nextSchedule['name'],
                'databases' => json_decode($nextSchedule['databases'], true)
            ];
        }
    }
    
    $stmt = $db->query("SELECT * FROM worker_status WHERE id = 1");
    $workerStatus = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("
        SELECT * FROM backup_history 
        ORDER BY started_at DESC 
        LIMIT 5
    ");
    $recentBackups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $data = [
        'countdown' => $countdown,
        'worker_status' => $workerStatus,
        'recent_backups' => $recentBackups,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo "data: " . json_encode($data) . "\n\n";
    
    if (ob_get_level() > 0) {
        ob_flush();
    }
    flush();
    
    sleep(1);
}

