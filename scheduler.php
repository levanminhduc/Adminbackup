<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

session_start();

require_once __DIR__ . '/vendor/autoload.php';
use Cron\CronExpression;

$config = require __DIR__ . '/config/database.php';
$dbPath = $config['sqlite']['path'];
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$editSchedule = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $name = trim($_POST['name'] ?? '');
        $databases = $_POST['databases'] ?? [];
        $cronExpression = trim($_POST['cron_expression'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $id = $_POST['id'] ?? null;
        
        if (empty($name) || empty($databases) || empty($cronExpression)) {
            $message = '<div class="alert alert-danger">Please fill all required fields</div>';
        } else {
            try {
                $cron = new CronExpression($cronExpression);
                $nextRun = $cron->getNextRunDate()->format('Y-m-d H:i:s');
                
                $databasesJson = json_encode(array_values($databases));
                
                if ($id) {
                    $updatedAt = date('Y-m-d H:i:s');
                    $stmt = $db->prepare("
                        UPDATE backup_schedules
                        SET name = :name, databases = :databases, cron_expression = :cron,
                            description = :description, enabled = :enabled, next_run_at = :next_run,
                            updated_at = :updated_at
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'name' => $name,
                        'databases' => $databasesJson,
                        'cron' => $cronExpression,
                        'description' => $description,
                        'enabled' => $enabled,
                        'next_run' => $nextRun,
                        'updated_at' => $updatedAt,
                        'id' => $id
                    ]);
                    $message = '<div class="alert alert-success">Schedule updated successfully</div>';
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO backup_schedules (name, databases, cron_expression, description, enabled, next_run_at)
                        VALUES (:name, :databases, :cron, :description, :enabled, :next_run)
                    ");
                    $stmt->execute([
                        'name' => $name,
                        'databases' => $databasesJson,
                        'cron' => $cronExpression,
                        'description' => $description,
                        'enabled' => $enabled,
                        'next_run' => $nextRun
                    ]);
                    $message = '<div class="alert alert-success">Schedule created successfully</div>';
                }
            } catch (Exception $e) {
                $message = '<div class="alert alert-danger">Invalid cron expression: ' . $e->getMessage() . '</div>';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $stmt = $db->prepare("DELETE FROM backup_schedules WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $message = '<div class="alert alert-success">Schedule deleted successfully</div>';
        }
    } elseif ($action === 'toggle') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $stmt = $db->prepare("UPDATE backup_schedules SET enabled = NOT enabled WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $message = '<div class="alert alert-success">Schedule status updated</div>';
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM backup_schedules WHERE id = :id");
    $stmt->execute(['id' => $_GET['edit']]);
    $editSchedule = $stmt->fetch(PDO::FETCH_ASSOC);
}

$stmt = $db->query("SELECT * FROM backup_schedules ORDER BY created_at DESC");
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getCronDescription($cronExpression) {
    try {
        $cron = new CronExpression($cronExpression);
        
        $patterns = [
            '*/5 * * * *' => 'Every 5 minutes',
            '0 * * * *' => 'Hourly',
            '0 */2 * * *' => 'Every 2 hours',
            '0 2 * * *' => 'Daily at 2:00 AM',
            '0 3 * * 0' => 'Weekly on Sunday at 3:00 AM',
            '0 0 1 * *' => 'Monthly on 1st at midnight'
        ];
        
        if (isset($patterns[$cronExpression])) {
            return $patterns[$cronExpression];
        }
        
        return 'Custom: ' . $cronExpression;
    } catch (Exception $e) {
        return 'Invalid';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Backup Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-md-block bg-dark sidebar vh-100">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active bg-primary text-white" href="scheduler.php">
                            <i class="fas fa-clock"></i> Schedules
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <main class="col-md-10 ms-sm-auto px-md-4">
            <div class="pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Backup Schedules</h1>
            </div>
            
            <?= $message ?>

            <div class="card mb-4">
                <div class="card-header">
                    <h5><?= $editSchedule ? 'Edit Schedule' : 'Create New Schedule' ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="save">
                        <?php if ($editSchedule): ?>
                            <input type="hidden" name="id" value="<?= $editSchedule['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Schedule Name *</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?= htmlspecialchars($editSchedule['name'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Databases to Backup *</label>
                            <div class="form-check">
                                <input type="checkbox" id="select_all" class="form-check-input">
                                <label class="form-check-label" for="select_all"><strong>Select All</strong></label>
                            </div>
                            <?php
                            $selectedDbs = $editSchedule ? json_decode($editSchedule['databases'], true) : [];
                            foreach ($config['databases'] as $dbName):
                            ?>
                                <div class="form-check">
                                    <input type="checkbox" name="databases[]" value="<?= $dbName ?>"
                                           class="form-check-input db-checkbox" id="db_<?= $dbName ?>"
                                           <?= in_array($dbName, $selectedDbs) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="db_<?= $dbName ?>"><?= $dbName ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Cron Expression *</label>
                            <input type="text" name="cron_expression" id="cron_expression" class="form-control"
                                   value="<?= htmlspecialchars($editSchedule['cron_expression'] ?? '') ?>" required>
                            <small class="form-text text-muted" id="cron_description"></small>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setCron('*/5 * * * *')">Every 5 min</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setCron('0 * * * *')">Hourly</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setCron('0 2 * * *')">Daily 2 AM</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setCron('0 3 * * 0')">Weekly Sun 3 AM</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setCron('0 0 1 * *')">Monthly 1st</button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editSchedule['description'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3 form-check form-switch">
                            <input type="checkbox" name="enabled" class="form-check-input" id="enabled"
                                   <?= ($editSchedule['enabled'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="enabled">Enabled</label>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Schedule
                        </button>
                        <?php if ($editSchedule): ?>
                            <a href="scheduler.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>Existing Schedules</h5>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Databases</th>
                                <th>Schedule</th>
                                <th>Next Run</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?= htmlspecialchars($schedule['name']) ?></td>
                                    <td>
                                        <?php
                                        $dbs = json_decode($schedule['databases'], true);
                                        echo implode(', ', $dbs);
                                        ?>
                                    </td>
                                    <td><?= getCronDescription($schedule['cron_expression']) ?></td>
                                    <td><?= $schedule['next_run_at'] ?? 'Not scheduled' ?></td>
                                    <td>
                                        <?php if ($schedule['enabled']): ?>
                                            <span class="badge bg-success">Enabled</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?= $schedule['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">
                                                <i class="fas fa-toggle-on"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this schedule?')">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.getElementById('select_all').addEventListener('change', function() {
    document.querySelectorAll('.db-checkbox').forEach(cb => cb.checked = this.checked);
});

function setCron(expression) {
    document.getElementById('cron_expression').value = expression;
    updateCronDescription();
}

function updateCronDescription() {
    const cron = document.getElementById('cron_expression').value;
    const descriptions = {
        '*/5 * * * *': 'Every 5 minutes',
        '0 * * * *': 'Hourly',
        '0 */2 * * *': 'Every 2 hours',
        '0 2 * * *': 'Daily at 2:00 AM',
        '0 3 * * 0': 'Weekly on Sunday at 3:00 AM',
        '0 0 1 * *': 'Monthly on 1st at midnight'
    };
    document.getElementById('cron_description').textContent = descriptions[cron] || 'Custom: ' + cron;
}

document.getElementById('cron_expression').addEventListener('input', updateCronDescription);
updateCronDescription();
</script>
</body>
</html>

