<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/vendor/autoload.php';

use Cron\CronExpression;
use Spatie\DbDumper\Databases\MySql;

header('Content-Type: application/json');

$config = require __DIR__ . '/config/database.php';
$dbPath = $config['sqlite']['path'];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$response = [
    'success' => false,
    'message' => '',
    'executed' => 0,
    'timestamp' => date('Y-m-d H:i:s'),
    'xampp_status' => []
];

function checkXAMPPStatus($config) {
    $status = [
        'apache' => false,
        'mysql' => false
    ];
    
    try {
        $dsn = "mysql:host={$config['mysql']['host']};port={$config['mysql']['port']}";
        $pdo = new PDO($dsn, $config['mysql']['username'], $config['mysql']['password']);
        $status['mysql'] = true;
    } catch (Exception $e) {
        $status['mysql'] = false;
    }
    
    $status['apache'] = true;
    
    return $status;
}

function executeSchedule($db, $schedule, $config) {
    $databases = json_decode($schedule['databases'], true);
    
    foreach ($databases as $database) {
        backupDatabase($db, $schedule['id'], $database, $config);
    }
    
    $nextRun = calculateNextRun($schedule['cron_expression']);
    $now = date('Y-m-d H:i:s');

    $stmt = $db->prepare("
        UPDATE backup_schedules
        SET last_run_at = :now,
            next_run_at = :next_run
        WHERE id = :id
    ");
    $stmt->execute([
        'now' => $now,
        'next_run' => $nextRun,
        'id' => $schedule['id']
    ]);
}

function backupDatabase($db, $scheduleId, $database, $config) {
    $startTime = microtime(true);
    $startedAt = date('Y-m-d H:i:s');

    try {
        $dsn = "mysql:host={$config['mysql']['host']};port={$config['mysql']['port']};dbname={$database}";
        $testConnection = new PDO($dsn, $config['mysql']['username'], $config['mysql']['password']);
        $testConnection = null;
    } catch (Exception $e) {
        $stmt = $db->prepare("
            INSERT INTO backup_history (schedule_id, database_name, status, started_at, completed_at, error_message, duration_seconds)
            VALUES (:schedule_id, :database_name, 'failed', :started_at, :completed_at, :error, :duration)
        ");
        $stmt->execute([
            'schedule_id' => $scheduleId,
            'database_name' => $database,
            'started_at' => $startedAt,
            'completed_at' => date('Y-m-d H:i:s'),
            'error' => 'MySQL connection failed: ' . $e->getMessage(),
            'duration' => round(microtime(true) - $startTime, 2)
        ]);
        return;
    }

    $stmt = $db->prepare("
        INSERT INTO backup_history (schedule_id, database_name, status, started_at)
        VALUES (:schedule_id, :database_name, 'running', :started_at)
    ");
    $stmt->execute([
        'schedule_id' => $scheduleId,
        'database_name' => $database,
        'started_at' => $startedAt
    ]);
    $historyId = $db->lastInsertId();

    try {
        $dateFolder = date('Y-m-d');
        $backupDir = $config['backup_path'] . '\\' . $dateFolder;

        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $timestamp = date('His');
        $filename = "{$database}{$timestamp}.sql";
        $tempFilename = "{$database}{$timestamp}.tmp";
        $filepath = $backupDir . '\\' . $filename;
        $tempFilepath = $backupDir . '\\' . $tempFilename;

        MySql::create()
            ->setDbName($database)
            ->setUserName($config['mysql']['username'])
            ->setPassword($config['mysql']['password'])
            ->setHost($config['mysql']['host'])
            ->setPort($config['mysql']['port'])
            ->setDumpBinaryPath($config['mysql_bin_path'])
            ->includeTables([])
            ->addExtraOption('--routines')
            ->addExtraOption('--triggers')
            ->addExtraOption('--events')
            ->addExtraOption('--add-drop-table')
            ->addExtraOption('--lock-tables')
            ->dumpToFile($tempFilepath);

        if (!file_exists($tempFilepath)) {
            throw new Exception("Backup file was not created");
        }

        $fileSize = filesize($tempFilepath);

        if ($fileSize === 0 || $fileSize === false) {
            unlink($tempFilepath);
            throw new Exception("Backup file is empty or invalid");
        }

        if (!rename($tempFilepath, $filepath)) {
            unlink($tempFilepath);
            throw new Exception("Failed to finalize backup file");
        }

        $duration = round(microtime(true) - $startTime, 2);
        $completedAt = date('Y-m-d H:i:s');

        $stmt = $db->prepare("
            UPDATE backup_history
            SET status = 'success',
                file_path = :file_path,
                file_size = :file_size,
                completed_at = :completed_at,
                duration_seconds = :duration
            WHERE id = :id
        ");
        $stmt->execute([
            'file_path' => $filepath,
            'file_size' => $fileSize,
            'completed_at' => $completedAt,
            'duration' => $duration,
            'id' => $historyId
        ]);

    } catch (Exception $e) {
        if (isset($tempFilepath) && file_exists($tempFilepath)) {
            unlink($tempFilepath);
        }
        if (isset($filepath) && file_exists($filepath)) {
            unlink($filepath);
        }

        $duration = round(microtime(true) - $startTime, 2);
        $completedAt = date('Y-m-d H:i:s');

        $stmt = $db->prepare("
            UPDATE backup_history
            SET status = 'failed',
                error_message = :error,
                completed_at = :completed_at,
                duration_seconds = :duration
            WHERE id = :id
        ");
        $stmt->execute([
            'error' => $e->getMessage(),
            'completed_at' => $completedAt,
            'duration' => $duration,
            'id' => $historyId
        ]);
    }
}

function calculateNextRun($cronExpression) {
    try {
        $cron = new CronExpression($cronExpression);
        return $cron->getNextRunDate()->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return date('Y-m-d H:i:s', strtotime('+1 hour'));
    }
}

$xamppStatus = checkXAMPPStatus($config);
$response['xampp_status'] = $xamppStatus;

if (!$xamppStatus['mysql']) {
    $response['success'] = false;
    $response['message'] = 'XAMPP MySQL is not running. Backup skipped.';
    echo json_encode($response);
    exit;
}

$now = date('Y-m-d H:i:s');
$stmt = $db->prepare("
    SELECT * FROM backup_schedules
    WHERE enabled = 1
    AND (next_run_at IS NULL OR next_run_at <= :now)
");
$stmt->execute(['now' => $now]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($schedules as $schedule) {
    executeSchedule($db, $schedule, $config);
    $response['executed']++;
}

$response['success'] = true;
$response['message'] = $response['executed'] > 0
    ? "Executed {$response['executed']} schedule(s)"
    : "No schedules to run";

echo json_encode($response);

