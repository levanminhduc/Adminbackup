<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$config = require __DIR__ . '/config/database.php';
$dbPath = $config['sqlite']['path'];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $db->prepare('UPDATE worker_status SET status = :status, pid = NULL WHERE id = 1');
$stmt->execute(['status' => 'stopped']);

echo "Worker status updated to 'stopped'\n";
echo "Backup will now only run when dashboard is open in browser.\n";

