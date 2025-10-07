<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/StorageManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$storageManager = new StorageManager();
$tenantManager = new TenantManager();

$error_message = '';
$success_message = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'refresh_tenant':
                $tenantId = intval($_POST['tenant_id'] ?? 0);
                if ($tenantId) {
                    $usage = $storageManager->calculateTenantStorageUsage($tenantId);
                    $success_message = "Storage recalculated: " . $usage['formatted_total'];
                }
                break;
                
            case 'refresh_all':
                $limit = intval($_POST['limit'] ?? 10);
                $results = $storageManager->refreshAllTenantsStorage($limit);
                $successful = array_filter($results, fn($r) => $r['success']);
                $success_message = "Refreshed " . count($successful) . " tenant storage calculations";
                break;
                
            case 'send_warnings':
                $warnings = $storageManager->sendStorageWarnings();
                $success_message = "Sent " . count($warnings) . " storage warning notifications";
                break;
                
            case 'cleanup_files':
                $tenantId = intval($_POST['tenant_id'] ?? 0);
                $daysOld = intval($_POST['days_old'] ?? 30);
                if ($tenantId) {
                    $cleanup = $storageManager->cleanupOldFiles($tenantId, $daysOld);
                    $success_message = "Cleaned up " . $cleanup['deleted_files_count'] . " files (" . $cleanup['formatted_deleted_size'] . ")";
                }
                break;
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

// Get platform storage statistics
$platformStats = $storageManager->getPlatformStorageStats();

// Get all tenants storage overview
$tenants = $storageManager->getAllTenantsStorageOverview();

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Storage Management</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Storage Management</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Platform Storage Overview -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo $platformStats['total_tenants']; ?></h3>
                            <p>Active Tenants</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo $platformStats['formatted_total_used']; ?></h3>
                            <p>Total Storage Used</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-hdd"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo $platformStats['warning_threshold_count']; ?></h3>
                            <p>Tenants Near Limit</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo $platformStats['over_limit_count']; ?></h3>
                            <p>Over Limit</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-ban"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Storage Management Actions -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Tenant Storage Usage</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#refreshModal">
                                    <i class="fas fa-sync mr-1"></i>Refresh All
                                </button>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="send_warnings">
                                    <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Send storage warnings to tenants over 75% usage?')">
                                        <i class="fas fa-bell mr-1"></i>Send Warnings
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-striped table-valign-middle">
                                <thead>
                                    <tr>
                                        <th>Tenant</th>
                                        <th>Plan</th>
                                        <th>Storage Usage</th>
                                        <th>Usage %</th>
                                        <th>Status</th>
                                        <th>Last Check</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tenants as $tenant): ?>
                                    <tr class="<?php echo $tenant['is_over_limit'] ? 'table-danger' : ($tenant['is_near_limit'] ? 'table-warning' : ''); ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($tenant['company_name']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($tenant['subdomain']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">
                                                <?php echo htmlspecialchars($tenant['plan_name'] ?? 'Unknown'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress mb-1" style="height: 8px;">
                                                <div class="progress-bar bg-<?php echo $tenant['is_over_limit'] ? 'danger' : ($tenant['is_warning_threshold'] ? 'warning' : 'success'); ?>" 
                                                     style="width: <?php echo min($tenant['usage_percentage'], 100); ?>%"></div>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo $tenant['formatted_used']; ?> / <?php echo $tenant['formatted_limit']; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $tenant['is_over_limit'] ? 'danger' : ($tenant['is_warning_threshold'] ? 'warning' : 'success'); ?>">
                                                <?php echo round($tenant['usage_percentage'] ?? 0, 1); ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $tenant['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($tenant['status']); ?>
                                            </span>
                                            <?php if ($tenant['is_over_limit']): ?>
                                                <br><small class="text-danger">Over Limit!</small>
                                            <?php elseif ($tenant['storage_warning_sent']): ?>
                                                <br><small class="text-warning">Warning Sent</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($tenant['last_storage_check']): ?>
                                                <?php echo date('M j, H:i', strtotime($tenant['last_storage_check'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Never</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <form method="post" style="display: inline;">
                                                    <input type="hidden" name="action" value="refresh_tenant">
                                                    <input type="hidden" name="tenant_id" value="<?php echo $tenant['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-primary" title="Refresh Storage">
                                                        <i class="fas fa-sync"></i>
                                                    </button>
                                                </form>
                                                
                                                <?php if ($tenant['is_over_limit']): ?>
                                                <button type="button" class="btn btn-outline-warning" 
                                                        onclick="showCleanupModal(<?php echo $tenant['id']; ?>, '<?php echo htmlspecialchars($tenant['company_name']); ?>')" 
                                                        title="Cleanup Old Files">
                                                    <i class="fas fa-broom"></i>
                                                </button>
                                                <?php endif; ?>
                                                
                                                <a href="../customers/storage.php?id=<?php echo $tenant['id']; ?>" 
                                                   class="btn btn-outline-info" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Storage Statistics -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Platform Storage Stats</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container mb-3">
                                <canvas id="storageChart" width="400" height="200"></canvas>
                            </div>
                            
                            <table class="table table-sm">
                                <tr>
                                    <td>Total Allocated:</td>
                                    <td class="text-right"><?php echo $platformStats['formatted_total_allocated']; ?></td>
                                </tr>
                                <tr>
                                    <td>Total Used:</td>
                                    <td class="text-right"><?php echo $platformStats['formatted_total_used']; ?></td>
                                </tr>
                                <tr>
                                    <td>Platform Usage:</td>
                                    <td class="text-right"><?php echo round($platformStats['platform_usage_percentage'] ?? 0, 1); ?>%</td>
                                </tr>
                                <tr>
                                    <td>Average Tenant Usage:</td>
                                    <td class="text-right"><?php echo round($platformStats['avg_usage_percentage'] ?? 0, 1); ?>%</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Storage Alerts</h3>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle mr-2"></i>Alert Thresholds</h6>
                                <ul class="mb-0">
                                    <li><strong>75%</strong> - Warning notification sent</li>
                                    <li><strong>90%</strong> - Near limit alert</li>
                                    <li><strong>100%</strong> - Upload blocking activated</li>
                                </ul>
                            </div>
                            
                            <?php if ($platformStats['over_limit_count'] > 0): ?>
                            <div class="alert alert-danger">
                                <h6><i class="fas fa-exclamation-triangle mr-2"></i>Immediate Action Required</h6>
                                <p class="mb-0"><?php echo $platformStats['over_limit_count']; ?> tenant(s) over storage limit</p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($platformStats['warning_threshold_count'] > 0): ?>
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-bell mr-2"></i>Monitor Closely</h6>
                                <p class="mb-0"><?php echo $platformStats['warning_threshold_count']; ?> tenant(s) approaching limit</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Refresh All Modal -->
<div class="modal fade" id="refreshModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h4 class="modal-title">Refresh Storage Calculations</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>This will recalculate storage usage for active tenants. This process may take some time.</p>
                    <div class="form-group">
                        <label for="limit">Limit to first:</label>
                        <select class="form-control" id="limit" name="limit">
                            <option value="10">10 tenants</option>
                            <option value="25">25 tenants</option>
                            <option value="50">50 tenants</option>
                            <option value="">All tenants</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="refresh_all">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Refresh Storage</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cleanup Modal -->
<div class="modal fade" id="cleanupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h4 class="modal-title">Cleanup Old Files</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Clean up old files for tenant: <strong id="cleanupTenantName"></strong></p>
                    <div class="form-group">
                        <label for="days_old">Delete files older than:</label>
                        <select class="form-control" id="days_old" name="days_old">
                            <option value="30">30 days</option>
                            <option value="60">60 days</option>
                            <option value="90">90 days</option>
                            <option value="180">180 days</option>
                        </select>
                    </div>
                    <div class="alert alert-warning">
                        <strong>Warning:</strong> This action cannot be undone. Files will be permanently deleted.
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="action" value="cleanup_files">
                    <input type="hidden" id="cleanupTenantId" name="tenant_id" value="">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Cleanup Files</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Storage Chart
    const ctx = document.getElementById('storageChart').getContext('2d');
    
    const totalUsed = <?php echo $platformStats['total_storage_used']; ?>;
    const totalAllocated = <?php echo $platformStats['total_storage_allocated']; ?>;
    const available = totalAllocated - totalUsed;
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Used Storage', 'Available Storage'],
            datasets: [{
                data: [totalUsed, available],
                backgroundColor: ['#dc3545', '#28a745'],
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
    $('#cleanupTenantId').val(tenantId);
    $('#cleanupTenantName').text(tenantName);
    $('#cleanupModal').modal('show');
}
</script>

<style>
.chart-container {
    position: relative;
    height: 200px;
}

.table-responsive {
    max-height: 600px;
    overflow-y: auto;
}
</style>

<?php include '../includes/footer.php'; ?>