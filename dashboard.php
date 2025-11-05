<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

$config = require __DIR__ . '/config/database.php';
$dbPath = $config['sqlite']['path'];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $db->query("SELECT COUNT(*) as count FROM backup_schedules WHERE enabled = 1");
$activeSchedules = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$today = date('Y-m-d');
$stmt = $db->prepare("SELECT COUNT(*) as count FROM backup_history WHERE DATE(started_at) = :today");
$stmt->execute(['today' => $today]);
$todayBackups = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $db->query("
    SELECT 
        COUNT(CASE WHEN status = 'success' THEN 1 END) as success_count,
        COUNT(*) as total_count
    FROM backup_history
");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$successRate = $stats['total_count'] > 0 ? round(($stats['success_count'] / $stats['total_count']) * 100, 1) : 0;

$stmt = $db->query("SELECT SUM(file_size) as total_size FROM backup_history WHERE status = 'success'");
$totalSize = $stmt->fetch(PDO::FETCH_ASSOC)['total_size'] ?? 0;

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Backup Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/countdown.css" rel="stylesheet">
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
        }
        .sidebar .nav-link {
            font-weight: 500;
            color: rgba(255, 255, 255, .8);
        }
        .sidebar .nav-link:hover {
            color: #fff;
        }
        .sidebar .nav-link.active {
            color: #fff;
        }

        .stat-card {
            border-left: 4px solid;
        }
        .stat-card.primary { border-color: #0d6efd; }
        .stat-card.success { border-color: #198754; }
        .stat-card.info { border-color: #0dcaf0; }
        .stat-card.warning { border-color: #ffc107; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-md-block bg-dark sidebar">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active bg-primary text-white" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="scheduler.php">
                            <i class="fas fa-clock"></i> Schedules
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <main class="col-md-10 ms-sm-auto px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Backup Dashboard</h1>
                <div>
                    <span id="worker-status-badge" class="badge bg-secondary">
                        <i class="fas fa-spinner fa-spin"></i> Loading...
                    </span>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-body">
                    <div id="countdown-container">
                        <div class="text-center py-5">
                            <i class="fas fa-spinner fa-spin fa-3x text-muted mb-3"></i>
                            <h4>Loading countdown...</h4>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Active Schedules</h6>
                                    <h2><?= $activeSchedules ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-clock fa-3x text-primary opacity-25"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Today's Backups</h6>
                                    <h2><?= $todayBackups ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-database fa-3x text-success opacity-25"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Success Rate</h6>
                                    <h2><?= $successRate ?>%</h2>
                                </div>
                                <div>
                                    <i class="fas fa-check-circle fa-3x text-info opacity-25"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted">Storage Used</h6>
                                    <h2><?= formatBytes($totalSize) ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-hdd fa-3x text-warning opacity-25"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Recent Backups</h5>
                </div>
                <div class="card-body">
                    <div id="recent-backups-list">
                        <div class="text-center py-3">
                            <i class="fas fa-spinner fa-spin"></i> Loading...
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3 mb-3">
                <small class="text-muted" id="worker-details"></small>
            </div>
        </main>
    </div>
</div>

<div id="connection-status" class="badge bg-secondary position-fixed bottom-0 end-0 m-3">
    <i class="fas fa-spinner fa-spin"></i> Connecting...
</div>

<script src="assets/js/countdown.js"></script>
<script>
setInterval(function() {
    fetch('cron.php')
        .then(response => response.json())
        .then(data => {
            console.log('Cron check:', data);
        })
        .catch(error => {
            console.error('Cron error:', error);
        });
}, 60000);

fetch('cron.php');
</script>
</body>
</html>
