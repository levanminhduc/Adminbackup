<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/vendor/autoload.php';

use Cron\CronExpression;

$config = require __DIR__ . '/config/database.php';
$dbPath = $config['sqlite']['path'];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Fixing Schedule Times ===\n\n";

$stmt = $db->query('SELECT * FROM backup_schedules WHERE enabled = 1');
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($schedules as $schedule) {
    $cron = new CronExpression($schedule['cron_expression']);
    $nextRun = $cron->getNextRunDate()->format('Y-m-d H:i:s');
    
    echo "Schedule: {$schedule['name']}\n";
    echo "  Old next_run: {$schedule['next_run_at']}\n";
    echo "  New next_run: $nextRun\n";
    
    $stmt = $db->prepare("UPDATE backup_schedules SET next_run_at = :next_run WHERE id = :id");
    $stmt->execute([
        'next_run' => $nextRun,
        'id' => $schedule['id']
    ]);
    
    echo "  ✓ Updated!\n\n";
}

echo "=== All schedules updated! ===\n";

