<?php
// Check admin authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['platform_admin_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

// Get server statistics
function getServerStats() {
    global $pdo;
    
    $stats = [];
    
    // Database size
    $stmt = $pdo->query("
        SELECT 
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS db_size_mb
        FROM information_schema.tables 
        WHERE table_schema = 'epaper_saas_platform'
    ");
    $stats['database_size_mb'] = $stmt->fetch(PDO::FETCH_ASSOC)['db_size_mb'] ?? 0;
    
    // Total storage used by all tenants
    $stmt = $pdo->query("SELECT SUM(storage_used) as total_storage FROM tenants");
    $stats['total_storage_gb'] = ($stmt->fetch(PDO::FETCH_ASSOC)['total_storage'] ?? 0) / 1024;
    
    // Active tenant count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tenants WHERE status = 'active'");
    $stats['active_tenants'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total tenants
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tenants");
    $stats['total_tenants'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Recent activity (last 24 hours)
    $stmt = $pdo->query("
        SELECT COUNT(*) as count 
        FROM audit_logs 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $stats['recent_activity'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Payment transactions today
    $stmt = $pdo->query("
        SELECT COUNT(*) as count, SUM(amount) as revenue
        FROM payment_transactions 
        WHERE DATE(created_at) = CURDATE() AND status = 'completed'
    ");
    $todayPayments = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['today_transactions'] = $todayPayments['count'] ?? 0;
    $stats['today_revenue'] = $todayPayments['revenue'] ?? 0;
    
    return $stats;
}

function getStorageByTenant() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT t.company_name, t.subdomain, t.storage_used, t.storage_limit, 
               ROUND((t.storage_used / t.storage_limit) * 100, 1) as usage_percent
        FROM tenants t 
        WHERE t.status = 'active' AND t.storage_used > 0
        ORDER BY usage_percent DESC
        LIMIT 10
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSystemActivity() {
    global $pdo;
    
    // Check if audit_logs table exists
    try {
        $stmt = $pdo->query("
            SELECT al.action, al.entity_type, al.entity_id, al.ip_address, al.created_at,
                   pa.first_name, pa.last_name
            FROM audit_logs al
            LEFT JOIN platform_admins pa ON al.admin_id = pa.id
            ORDER BY al.created_at DESC
            LIMIT 20
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // If table doesn't exist or there's an error, return empty array
        error_log("Audit logs error: " . $e->getMessage());
        return [];
    }
}

function getPerformanceMetrics() {
    global $pdo;
    
    // Database performance
    $stmt = $pdo->query("SHOW GLOBAL STATUS LIKE 'Questions'");
    $questions = $stmt->fetch(PDO::FETCH_ASSOC)['Value'] ?? 0;
    
    $stmt = $pdo->query("SHOW GLOBAL STATUS LIKE 'Uptime'");
    $uptime = $stmt->fetch(PDO::FETCH_ASSOC)['Value'] ?? 1;
    
    $qps = round($questions / $uptime, 2);
    
    // Connection stats
    $stmt = $pdo->query("SHOW GLOBAL STATUS LIKE 'Threads_connected'");
    $connections = $stmt->fetch(PDO::FETCH_ASSOC)['Value'] ?? 0;
    
    $stmt = $pdo->query("SHOW GLOBAL STATUS LIKE 'Max_used_connections'");
    $maxConnections = $stmt->fetch(PDO::FETCH_ASSOC)['Value'] ?? 1;
    
    return [
        'queries_per_second' => $qps,
        'active_connections' => $connections,
        'max_connections' => $maxConnections,
        'uptime_hours' => round($uptime / 3600, 1)
    ];
}

$serverStats = getServerStats();
$topStorageUsers = getStorageByTenant();
$recentActivity = getSystemActivity();
$performanceMetrics = getPerformanceMetrics();

// Get PHP system info
$phpVersion = phpversion();
$memoryLimit = ini_get('memory_limit');
$maxExecutionTime = ini_get('max_execution_time');
$uploadMaxFilesize = ini_get('upload_max_filesize');

$page_title = "Server Usage Monitoring";
include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Server Usage Monitoring</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                        <li class="breadcrumb-item active">Server Monitoring</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
        
        <!-- Server Overview -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= number_format($serverStats['total_storage_gb'], 1) ?> GB</h3>
                        <p>Total Storage Used</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-hdd"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= number_format($serverStats['active_tenants']) ?></h3>
                        <p>Active Tenants</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= number_format($serverStats['database_size_mb'], 1) ?> MB</h3>
                        <p>Database Size</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-database"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= number_format($serverStats['recent_activity']) ?></h3>
                        <p>Recent Activity (24h)</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Database Performance</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <div class="description-block border-right">
                                    <h5 class="description-header"><?= $performanceMetrics['queries_per_second'] ?></h5>
                                    <span class="description-text">Queries/Second</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="description-block">
                                    <h5 class="description-header"><?= $performanceMetrics['active_connections'] ?></h5>
                                    <span class="description-text">Active Connections</span>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-6">
                                <div class="description-block border-right">
                                    <h5 class="description-header"><?= $performanceMetrics['uptime_hours'] ?>h</h5>
                                    <span class="description-text">Uptime</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="description-block">
                                    <h5 class="description-header"><?= $performanceMetrics['max_connections'] ?></h5>
                                    <span class="description-text">Max Connections</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">System Information</h3>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <td><strong>PHP Version:</strong></td>
                                <td><?= $phpVersion ?></td>
                            </tr>
                            <tr>
                                <td><strong>Memory Limit:</strong></td>
                                <td><?= $memoryLimit ?></td>
                            </tr>
                            <tr>
                                <td><strong>Max Execution Time:</strong></td>
                                <td><?= $maxExecutionTime ?>s</td>
                            </tr>
                            <tr>
                                <td><strong>Upload Max Size:</strong></td>
                                <td><?= $uploadMaxFilesize ?></td>
                            </tr>
                            <tr>
                                <td><strong>Server Software:</strong></td>
                                <td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Storage Usage and Activity -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Top Storage Users</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Tenant</th>
                                        <th>Used</th>
                                        <th>Limit</th>
                                        <th>Usage %</th>
                                        <th>Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topStorageUsers as $tenant): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($tenant['company_name']) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($tenant['subdomain']) ?></small>
                                            </td>
                                            <td><?= number_format($tenant['storage_used'] / 1024, 2) ?> GB</td>
                                            <td><?= number_format($tenant['storage_limit'], 0) ?> GB</td>
                                            <td><?= $tenant['usage_percent'] ?>%</td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <?php
                                                    $progressClass = 'bg-success';
                                                    if ($tenant['usage_percent'] > 80) $progressClass = 'bg-danger';
                                                    elseif ($tenant['usage_percent'] > 60) $progressClass = 'bg-warning';
                                                    ?>
                                                    <div class="progress-bar <?= $progressClass ?>" 
                                                         style="width: <?= $tenant['usage_percent'] ?>%">
                                                        <?= $tenant['usage_percent'] ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Today's Activity</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12">
                                <div class="description-block">
                                    <h5 class="description-header"><?= number_format($serverStats['today_transactions']) ?></h5>
                                    <span class="description-text">Transactions</span>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="description-block">
                                    <h5 class="description-header">$<?= number_format($serverStats['today_revenue'], 2) ?></h5>
                                    <span class="description-text">Revenue Today</span>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="description-block">
                                    <h5 class="description-header"><?= number_format($serverStats['total_tenants'] - $serverStats['active_tenants']) ?></h5>
                                    <span class="description-text">Inactive Tenants</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent System Activity -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent System Activity</h3>
                        <div class="card-tools">
                            <button class="btn btn-sm btn-info" onclick="refreshActivity()">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Admin</th>
                                    <th>Action</th>
                                    <th>Target</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentActivity)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> No recent activity recorded
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentActivity as $activity): ?>
                                        <tr>
                                            <td>
                                                <small><?= date('M j, H:i:s', strtotime($activity['created_at'])) ?></small>
                                            </td>
                                        <td>
                                            <?= htmlspecialchars(($activity['first_name'] ?? 'System') . ' ' . ($activity['last_name'] ?? '')) ?>
                                        </td>
                                        <td>
                                            <?php
                                            $actionClasses = [
                                                'create' => 'success',
                                                'update' => 'info',
                                                'delete' => 'danger',
                                                'suspend' => 'warning',
                                                'reactivate' => 'success'
                                            ];
                                            $actionClass = 'secondary';
                                            foreach ($actionClasses as $key => $class) {
                                                if (strpos($activity['action'], $key) !== false) {
                                                    $actionClass = $class;
                                                    break;
                                                }
                                            }
                                            ?>
                                            <span class="badge badge-<?= $actionClass ?>">
                                                <?= ucfirst(str_replace('_', ' ', $activity['action'])) ?>
                                            </span>
                                        </td>
                                        <td><?= ucfirst($activity['entity_type'] ?? 'N/A') ?></td>
                                        <td>
                                            <small>
                                                <?php 
                                                if (isset($activity['entity_id']) && $activity['entity_id']) {
                                                    echo 'ID: ' . htmlspecialchars($activity['entity_id']);
                                                }
                                                if (isset($activity['ip_address']) && $activity['ip_address']) {
                                                    echo ' | IP: ' . htmlspecialchars($activity['ip_address']);
                                                }
                                                ?>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        </div>
    </section>
</div>

<script>
function refreshActivity() {
    location.reload();
}

// Auto-refresh every 5 minutes
setInterval(function() {
    location.reload();
}, 300000);
</script>

<?php require_once '../includes/footer.php'; ?>