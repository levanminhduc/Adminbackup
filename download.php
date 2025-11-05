<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$file = $_GET['file'] ?? '';

if (empty($file) || !file_exists($file)) {
    http_response_code(404);
    die('File not found');
}

if (strpos(realpath($file), 'D:\\Backup') !== 0) {
    http_response_code(403);
    die('Access denied');
}

$filename = basename($file);

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: no-cache');

readfile($file);
exit;

