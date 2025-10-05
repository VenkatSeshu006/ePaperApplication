<?php
/**
 * Platform Admin - Main Dashboard
 * Central hub for managing the ePaper SaaS platform
 */

session_start();

require_once __DIR__ . '/../shared/config/platform_config.php';
require_once __DIR__ . '/../shared/classes/DatabaseManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: login.php');
    exit;
}

$dbManager = DatabaseManager::getInstance();
$platformConn = $dbManager->getPlatformConnection();

// Get dashboard statistics
$stats = [];

try {
    // Total tenants
    $stmt = $platformConn->query("SELECT COUNT(*) as total FROM tenants WHERE status = 'active'");
    $stats['total_tenants'] = $stmt->fetch()['total'];

    // Total revenue this month
    $stmt = $platformConn->query("
        SELECT SUM(amount) as revenue 
        FROM payment_transactions 
        WHERE status = 'completed' 
        AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
        AND YEAR(created_at) = YEAR(CURRENT_DATE())
    ");
    $stats['monthly_revenue'] = $stmt->fetch()['revenue'] ?: 0;

    // Storage usage
    $stmt = $platformConn->query("SELECT SUM(storage_used) as total_storage FROM tenants");
    $stats['total_storage_used'] = $stmt->fetch()['total_storage'] ?: 0;

    // Recent tenants
    $stmt = $platformConn->query("
        SELECT t.*, sp.name as plan_name 
        FROM tenants t 
        LEFT JOIN tenant_subscriptions ts ON t.id = ts.tenant_id AND ts.status = 'active'
        LEFT JOIN subscription_plans sp ON ts.plan_id = sp.id
        ORDER BY t.created_at DESC 
        LIMIT 5
    ");
    $recent_tenants = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $stats = ['total_tenants' => 0, 'monthly_revenue' => 0, 'total_storage_used' => 0];
    $recent_tenants = [];
}

include 'includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-tachometer-alt"></i> Platform Dashboard</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item active">Dashboard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Main Navigation Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-users fa-2x me-3"></i>
                                <div>
                                    <h4><?php echo number_format($stats['total_tenants']); ?></h4>
                                    <p class="mb-0">Active Tenants</p>
                                </div>
                            </div>
                        </div>
                        <a href="customers/" class="card-footer text-white text-decoration-none">
                            <i class="fas fa-arrow-circle-right"></i> Manage Customers
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-credit-card fa-2x me-3"></i>
                                <div>
                                    <h4>$<?php echo number_format($stats['monthly_revenue'], 2); ?></h4>
                                    <p class="mb-0">Monthly Revenue</p>
                                </div>
                            </div>
                        </div>
                        <a href="subscriptions/" class="card-footer text-white text-decoration-none">
                            <i class="fas fa-arrow-circle-right"></i> Manage Subscriptions
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-hdd fa-2x me-3"></i>
                                <div>
                                    <h4><?php echo number_format($stats['total_storage_used'] / 1024 / 1024, 1); ?>MB</h4>
                                    <p class="mb-0">Storage Used</p>
                                </div>
                            </div>
                        </div>
                        <a href="monitoring/" class="card-footer text-white text-decoration-none">
                            <i class="fas fa-arrow-circle-right"></i> System Monitoring
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-dollar-sign fa-2x me-3"></i>
                                <div>
                                    <h4>Analytics</h4>
                                    <p class="mb-0">Billing & Reports</p>
                                </div>
                            </div>
                        </div>
                        <a href="billing/dashboard.php" class="card-footer text-white text-decoration-none">
                            <i class="fas fa-arrow-circle-right"></i> View Billing
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Tenants -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-clock"></i> Recent Tenants</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_tenants)): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Subdomain</th>
                                            <th>Plan</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_tenants as $tenant): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($tenant['subdomain']); ?></td>
                                            <td><?php echo htmlspecialchars($tenant['plan_name'] ?: 'No Plan'); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $tenant['status'] === 'active' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($tenant['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($tenant['created_at'])); ?></td>
                                            <td>
                                                <a href="customers/details.php?id=<?php echo $tenant['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <p class="text-muted text-center">No tenants found. <a href="customers/create.php">Create your first tenant</a>.</p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <a href="customers/" class="btn btn-primary">
                                <i class="fas fa-list"></i> View All Customers
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-pie"></i> System Status</h5>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <div class="text-success">
                                    <i class="fas fa-check-circle fa-3x"></i>
                                </div>
                                <h6 class="mt-2">System Online</h6>
                                <small class="text-muted">All services operational</small>
                            </div>
                            
                            <hr>
                            
                            <ul class="list-unstyled">
                                <li class="d-flex justify-content-between">
                                    <span><i class="fas fa-database text-info"></i> Database</span>
                                    <span class="text-success">Connected</span>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span><i class="fas fa-server text-primary"></i> Web Server</span>
                                    <span class="text-success">Running</span>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span><i class="fas fa-hdd text-warning"></i> Storage</span>
                                    <span class="text-success">Available</span>
                                </li>
                            </ul>
                        </div>
                        <div class="card-footer">
                            <a href="monitoring/" class="btn btn-block btn-outline-info">
                                <i class="fas fa-tachometer-alt"></i> Full System Monitor
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>$<?php echo number_format($stats['monthly_revenue'], 2); ?></h3>
                            <p>Monthly Revenue</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <a href="views/billing.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo formatBytes($stats['total_storage_used']); ?></h3>
                            <p>Storage Used</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-hdd"></i>
                        </div>
                        <a href="monitoring/storage.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo count($notifications); ?></h3>
                            <p>Notifications</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <a href="views/notifications.php" class="small-box-footer">
                            More info <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Recent Tenants -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Tenants</h3>
                            <div class="card-tools">
                                <a href="views/tenants.php" class="btn btn-tool">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Company</th>
                                        <th>Subdomain</th>
                                        <th>Plan</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_tenants as $tenant): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($tenant['company_name']); ?></td>
                                        <td>
                                            <a href="<?php echo TENANT_BASE_URL . $tenant['subdomain']; ?>" target="_blank">
                                                <?php echo htmlspecialchars($tenant['subdomain']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo getPlanBadgeClass($tenant['plan_name']); ?>">
                                                <?php echo ucfirst($tenant['plan_name'] ?: 'No Plan'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo getStatusBadgeClass($tenant['status']); ?>">
                                                <?php echo ucfirst($tenant['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($tenant['created_at'])); ?></td>
                                        <td>
                                            <a href="views/tenant_details.php?id=<?php echo $tenant['id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Notifications -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Notifications</h3>
                            <div class="card-tools">
                                <a href="views/notifications.php" class="btn btn-tool">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php if (empty($notifications)): ?>
                                    <li class="list-group-item">No new notifications</li>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notification): ?>
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo timeAgo($notification['created_at']); ?>
                                                </small>
                                            </div>
                                            <span class="badge badge-<?php echo getNotificationTypeBadgeClass($notification['type']); ?>">
                                                <?php echo ucfirst($notification['type']); ?>
                                            </span>
                                        </div>
                                    </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Quick Actions</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <a href="views/tenant_create.php" class="btn btn-success btn-block">
                                        <i class="fas fa-plus"></i> Create New Tenant
                                    </a>
                                </div>
                                <div class="col-md-3">
                                    <a href="views/billing.php" class="btn btn-info btn-block">
                                        <i class="fas fa-credit-card"></i> View Billing
                                    </a>
                                </div>
                                <div class="col-md-3">
                                    <a href="views/analytics.php" class="btn btn-warning btn-block">
                                        <i class="fas fa-chart-bar"></i> Analytics
                                    </a>
                                </div>
                                <div class="col-md-3">
                                    <a href="views/settings.php" class="btn btn-secondary btn-block">
                                        <i class="fas fa-cog"></i> Platform Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php
include 'includes/footer.php';

// Helper functions
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

function getPlanBadgeClass($plan) {
    switch ($plan) {
        case 'basic': return 'primary';
        case 'professional': return 'warning';
        case 'enterprise': return 'success';
        default: return 'secondary';
    }
}

function getStatusBadgeClass($status) {
    switch ($status) {
        case 'active': return 'success';
        case 'suspended': return 'warning';
        case 'cancelled': return 'danger';
        case 'pending': return 'info';
        default: return 'secondary';
    }
}

function getNotificationTypeBadgeClass($type) {
    switch ($type) {
        case 'system': return 'primary';
        case 'billing': return 'warning';
        case 'storage': return 'info';
        case 'security': return 'danger';
        default: return 'secondary';
    }
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    
    return date('M j, Y', strtotime($datetime));
}
?>