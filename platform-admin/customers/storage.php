<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/StorageManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$tenantId = intval($_GET['id'] ?? 0);
if (!$tenantId) {
    header('Location: ../monitoring/storage.php');
    exit;
}

$error_message = '';
$success_message = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $storageManager = new StorageManager();
    
    try {
        switch ($action) {
            case 'refresh_tenant':
                $refreshTenantId = intval($_POST['tenant_id'] ?? 0);
                if ($refreshTenantId === $tenantId) {
                    // Verify database exists before calculating
                    $dbManager = DatabaseManager::getInstance();
                    $dbManager->getTenantConnection($tenantId); // Test connection
                    
                    $usage = $storageManager->calculateTenantStorageUsage($tenantId);
                    $success_message = "Storage recalculated successfully: " . $usage['formatted_total'];
                }
                break;
                
            case 'cleanup_files':
                $daysOld = intval($_POST['days_old'] ?? 30);
                $cleanup = $storageManager->cleanupOldFiles($tenantId, $daysOld);
                $success_message = "Cleaned up " . $cleanup['deleted_files_count'] . " files (" . $cleanup['formatted_deleted_size'] . ")";
                break;
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
    
    // Redirect to same page to prevent form resubmission
    if ($success_message) {
        $_SESSION['success_message'] = $success_message;
    }
    if ($error_message) {
        $_SESSION['error_message'] = $error_message;
    }
    header('Location: storage.php?id=' . $tenantId);
    exit;
}

// Get success/error messages from session
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

$storageManager = new StorageManager();
$tenantManager = new TenantManager();

// Get tenant info
try {
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    $stmt = $platformConn->prepare("
        SELECT t.*, sp.name as plan_name, sp.storage_limit_gb as plan_storage_limit_gb
        FROM tenants t
        LEFT JOIN subscription_plans sp ON t.subscription_plan = sp.plan_code
        WHERE t.id = ?
    ");
    $stmt->execute([$tenantId]);
    $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$tenant) {
        header('Location: ../monitoring/storage.php?error=Tenant not found');
        exit;
    }
    
    // Get detailed storage breakdown
    $storageUsage = $storageManager->calculateTenantStorageUsage($tenantId);
    $storageStats = $storageManager->getTenantStorageStats($tenantId);
    
} catch (Exception $e) {
    $error = "Error loading tenant storage details: " . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        Storage Details: <?php echo htmlspecialchars($tenant['company_name']); ?>
                        <span class="badge badge-<?php echo $storageStats['is_over_limit'] ? 'danger' : ($storageStats['is_warning_threshold'] ? 'warning' : 'success'); ?> ml-2">
                            <?php echo round($storageStats['usage_percentage'], 1); ?>%
                        </span>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="../monitoring/storage.php">Storage Management</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($tenant['company_name']); ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error_message']); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Storage Overview Cards -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo $storageStats['formatted_used']; ?></h3>
                            <p>Storage Used</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-hdd"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo $storageStats['formatted_limit']; ?></h3>
                            <p>Storage Limit</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-database"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-<?php echo $storageStats['is_over_limit'] ? 'danger' : 'warning'; ?>">
                        <div class="inner">
                            <h3><?php echo $storageStats['formatted_available']; ?></h3>
                            <p>Available Space</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-secondary">
                        <div class="inner">
                            <h3><?php echo round($storageStats['usage_percentage'], 1); ?>%</h3>
                            <p>Usage Percentage</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-percentage"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Storage Breakdown -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Storage Breakdown by Category</h3>
                            <div class="card-tools">
                                <form method="post" style="display: inline;" action="">
                                    <input type="hidden" name="action" value="refresh_tenant">
                                    <input type="hidden" name="tenant_id" value="<?php echo $tenantId; ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-sync mr-1"></i>Refresh Storage
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-container mb-4">
                                <canvas id="storageBreakdownChart" width="400" height="200"></canvas>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Size</th>
                                            <th>Percentage</th>
                                            <th>Files Count</th>
                                            <th>Average File Size</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $totalSize = $storageUsage['total_size'];
                                        $categoryLabels = [
                                            'editions' => 'Editions',
                                            'categories' => 'Categories', 
                                            'clips' => 'Clips',
                                            'areamaps' => 'Area Maps',
                                            'settings' => 'Settings'
                                        ];
                                        
                                        foreach ($storageUsage['breakdown'] as $category => $size):
                                            $percentage = $totalSize > 0 ? ($size / $totalSize) * 100 : 0;
                                            $label = $categoryLabels[$category] ?? ucfirst($category);
                                            
                                            // Get file count for this category
                                            $uploadPath = __DIR__ . '/../../tenants/' . $tenant['subdomain'] . '/uploads/' . $category;
                                            $fileCount = 0;
                                            $avgFileSize = 0;
                                            
                                            if (is_dir($uploadPath)) {
                                                $iterator = new RecursiveIteratorIterator(
                                                    new RecursiveDirectoryIterator($uploadPath, RecursiveDirectoryIterator::SKIP_DOTS)
                                                );
                                                
                                                foreach ($iterator as $file) {
                                                    if ($file->isFile()) {
                                                        $fileCount++;
                                                    }
                                                }
                                                
                                                $avgFileSize = $fileCount > 0 ? $size / $fileCount : 0;
                                            }
                                        ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-<?php echo $category === 'editions' ? 'newspaper' : ($category === 'clips' ? 'cut' : ($category === 'areamaps' ? 'map' : 'folder')); ?> mr-2"></i>
                                                <?php echo $label; ?>
                                            </td>
                                            <td><?php echo $storageManager->formatStorageSize($size); ?></td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-primary" style="width: <?php echo $percentage; ?>%"></div>
                                                </div>
                                                <small><?php echo round($percentage, 1); ?>%</small>
                                            </td>
                                            <td><?php echo number_format($fileCount); ?></td>
                                            <td><?php echo $storageManager->formatStorageSize($avgFileSize); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent File Activity -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Recent File Activity</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get recent files across all upload directories
                            $recentFiles = [];
                            $uploadBasePath = __DIR__ . '/../../tenants/' . $tenant['subdomain'] . '/uploads';
                            
                            if (is_dir($uploadBasePath)) {
                                $iterator = new RecursiveIteratorIterator(
                                    new RecursiveDirectoryIterator($uploadBasePath, RecursiveDirectoryIterator::SKIP_DOTS)
                                );
                                
                                foreach ($iterator as $file) {
                                    if ($file->isFile()) {
                                        $recentFiles[] = [
                                            'path' => $file->getPathname(),
                                            'name' => $file->getFilename(),
                                            'size' => $file->getSize(),
                                            'modified' => $file->getMTime(),
                                            'category' => basename(dirname($file->getPathname()))
                                        ];
                                    }
                                }
                                
                                // Sort by modification time (most recent first)
                                usort($recentFiles, function($a, $b) {
                                    return $b['modified'] - $a['modified'];
                                });
                                
                                // Take only the first 20
                                $recentFiles = array_slice($recentFiles, 0, 20);
                            }
                            ?>
                            
                            <?php if (!empty($recentFiles)): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>File</th>
                                                <th>Category</th>
                                                <th>Size</th>
                                                <th>Modified</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentFiles as $file): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-file mr-2"></i>
                                                    <?php echo htmlspecialchars($file['name']); ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-secondary">
                                                        <?php echo ucfirst($file['category']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $storageManager->formatStorageSize($file['size']); ?></td>
                                                <td><?php echo date('M j, Y H:i', $file['modified']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No files found in upload directories.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tenant Information & Actions -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Tenant Information</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Company:</strong></td>
                                    <td><?php echo htmlspecialchars($tenant['company_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Subdomain:</strong></td>
                                    <td>
                                        <a href="<?php echo PLATFORM_PROTOCOL . '://' . $tenant['subdomain'] . '.' . PLATFORM_DOMAIN; ?>" target="_blank">
                                            <?php echo htmlspecialchars($tenant['subdomain']); ?>
                                            <i class="fas fa-external-link-alt ml-1"></i>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Admin Email:</strong></td>
                                    <td><?php echo htmlspecialchars($tenant['admin_email']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Plan:</strong></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo htmlspecialchars($tenant['plan_name'] ?? $tenant['subscription_plan']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo $tenant['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($tenant['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td><?php echo date('M j, Y', strtotime($tenant['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Last Check:</strong></td>
                                    <td>
                                        <?php if ($storageStats['last_storage_check']): ?>
                                            <?php echo date('M j, Y H:i', strtotime($storageStats['last_storage_check'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Never</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Storage Alerts -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Storage Alerts</h3>
                        </div>
                        <div class="card-body">
                            <?php if ($storageStats['is_over_limit']): ?>
                                <div class="alert alert-danger">
                                    <h6><i class="fas fa-exclamation-triangle mr-2"></i>Over Storage Limit!</h6>
                                    <p class="mb-2">This tenant has exceeded their storage limit.</p>
                                    <p class="mb-0">
                                        <strong>Used:</strong> <?php echo $storageStats['formatted_used']; ?><br>
                                        <strong>Limit:</strong> <?php echo $storageStats['formatted_limit']; ?>
                                    </p>
                                </div>
                            <?php elseif ($storageStats['is_near_limit']): ?>
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-bell mr-2"></i>Near Storage Limit</h6>
                                    <p class="mb-0">This tenant is using over 90% of their storage limit.</p>
                                </div>
                            <?php elseif ($storageStats['is_warning_threshold']): ?>
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle mr-2"></i>Approaching Limit</h6>
                                    <p class="mb-0">This tenant is using over 75% of their storage limit.</p>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-success">
                                    <h6><i class="fas fa-check-circle mr-2"></i>Storage Healthy</h6>
                                    <p class="mb-0">Storage usage is within normal limits.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Management Actions</h3>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="../views/tenant_details.php?id=<?php echo $tenantId; ?>" class="btn btn-primary btn-block">
                                    <i class="fas fa-user mr-2"></i>View Tenant Details
                                </a>
                                
                                <?php if ($storageStats['is_over_limit']): ?>
                                <button type="button" class="btn btn-warning btn-block" 
                                        onclick="showCleanupModal(<?php echo $tenantId; ?>, '<?php echo htmlspecialchars($tenant['company_name']); ?>')">
                                    <i class="fas fa-broom mr-2"></i>Cleanup Old Files
                                </button>
                                <?php endif; ?>
                                
                                <a href="../monitoring/storage.php" class="btn btn-secondary btn-block">
                                    <i class="fas fa-arrow-left mr-2"></i>Back to Storage Management
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Storage Breakdown Chart
    const ctx = document.getElementById('storageBreakdownChart').getContext('2d');
    
    const breakdown = <?php echo json_encode($storageUsage['breakdown']); ?>;
    const labels = [];
    const data = [];
    const colors = ['#007bff', '#28a745', '#ffc107', '#dc3545', '#6f42c1'];
    
    let colorIndex = 0;
    for (const [category, size] of Object.entries(breakdown)) {
        if (size > 0) {
            labels.push(category.charAt(0).toUpperCase() + category.slice(1));
            data.push(size);
        }
    }
    
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors.slice(0, labels.length),
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});

function showCleanupModal(tenantId, tenantName) {
    // This would show a cleanup modal similar to the storage management page
    if (confirm('Clean up old files for ' + tenantName + '? This action cannot be undone.')) {
        // Redirect to storage management with cleanup action
        window.location.href = '../monitoring/storage.php?action=cleanup&tenant_id=' + tenantId;
    }
}
</script>

<style>
.chart-container {
    position: relative;
    height: 300px;
}
</style>

<?php include '../includes/footer.php'; ?>