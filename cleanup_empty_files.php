<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

echo "=== Cleaning Up Empty Backup Files ===\n\n";

$config = require __DIR__ . '/config/database.php';
$backupPath = $config['backup_path'];

echo "Scanning: $backupPath\n\n";

$totalDeleted = 0;
$totalSize = 0;

$folders = glob($backupPath . '\\*', GLOB_ONLYDIR);

foreach ($folders as $folder) {
    $files = glob($folder . '\\*.sql');
    
    foreach ($files as $file) {
        $size = filesize($file);
        
        if ($size === 0) {
            echo "❌ Deleting: " . basename($file) . " (0 bytes)\n";
            unlink($file);
            $totalDeleted++;
        } else {
            $totalSize += $size;
        }
    }
}

echo "\n";
echo "=== Summary ===\n";
echo "Deleted: $totalDeleted empty file(s)\n";
echo "Remaining backup size: " . formatBytes($totalSize) . "\n";

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    return round($bytes, $precision) . ' ' . $units[$i];
}

