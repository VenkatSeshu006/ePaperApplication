<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/SubscriptionPlanManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';
require_once __DIR__ . '/../../shared/utils/currency_helper.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$planManager = new SubscriptionPlanManager();
$tenantManager = new TenantManager();

// Get plan ID
$planId = intval($_GET['id'] ?? 0);
if (!$planId) {
    header('Location: plans.php');
    exit;
}

// Load plan details
try {
    $plan = $planManager->getPlanById($planId);
    if (!$plan) {
        header('Location: plans.php?error=Plan not found');
        exit;
    }
    
    // Get plan usage statistics for this specific plan
    $allUsageStats = $planManager->getPlanUsageStats();
    $usage = null;
    foreach ($allUsageStats as $stat) {
        if ($stat['plan_code'] === $plan['plan_code']) {
            $usage = $stat;
            break;
        }
    }
    if (!$usage) {
        $usage = ['active_tenants' => 0, 'total_storage_used' => 0];
    }
    
    // Get tenants on this plan
    $tenants = $tenantManager->getTenantsByPlan($plan['plan_code']);
    
} catch (Exception $e) {
    header('Location: plans.php?error=' . urlencode($e->getMessage()));
    exit;
}

// Calculate storage usage
$storageBytes = $plan['storage_limit'];
$storageDisplay = '';
if ($storageBytes >= 1024 * 1024 * 1024 * 1024) {
    $storageDisplay = number_format($storageBytes / (1024 * 1024 * 1024 * 1024), 1) . ' TB';
} else {
    $storageDisplay = number_format($storageBytes / (1024 * 1024 * 1024), 1) . ' GB';
}

$features = json_decode($plan['features'], true) ?: [];

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <?php echo htmlspecialchars($plan['plan_name'] ?? $plan['name'] ?? $plan['plan_code'] ?? 'Unknown Plan'); ?>
                        <?php 
                        $isActive = ($plan['is_active'] ?? 1) == 1 || ($plan['status'] ?? '') == 'active';
                        ?>
                        <span class="badge badge-<?php echo $isActive ? 'success' : 'secondary'; ?> ml-2">
                            <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                        </span>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="plans.php">Subscription Plans</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($plan['plan_name'] ?? $plan['name'] ?? $plan['plan_code'] ?? 'Plan'); ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Statistics Row -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo $usage['active_tenants'] ?? 0; ?></h3>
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
                            <?php 
                            $priceMonthly = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                            $monthlyRevenue = ($usage['active_tenants'] ?? 0) * $priceMonthly;
                            ?>
                            <h3><?php echo formatCurrency($monthlyRevenue); ?></h3>
                            <p>Monthly Revenue</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo $planManager->formatStorageSize($usage['total_storage_used'] ?? 0); ?></h3>
                            <p>Storage Used</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-hdd"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <?php 
                            $priceYearly = $plan['price_yearly'] ?? $plan['yearly_price'] ?? 0;
                            $yearlyRevenue = ($usage['active_tenants'] ?? 0) * $priceYearly;
                            ?>
                            <h3><?php echo formatCurrency($yearlyRevenue); ?></h3>
                            <p>Yearly Revenue</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Plan Details -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Plan Details</h3>
                            <div class="card-tools">
                                <a href="edit.php?id=<?php echo $plan['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit mr-1"></i>Edit Plan
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Basic Information</h5>
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Plan Code:</strong></td>
                                            <td><code><?php echo htmlspecialchars($plan['plan_code']); ?></code></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Plan Name:</strong></td>
                                            <td><?php echo htmlspecialchars($plan['plan_name'] ?? $plan['name'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Description:</strong></td>
                                            <td><?php echo htmlspecialchars($plan['description'] ?: 'No description'); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Sort Order:</strong></td>
                                            <td><?php echo $plan['sort_order'] ?? $plan['display_order'] ?? $plan['id']; ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Created:</strong></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($plan['created_at'])); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Last Updated:</strong></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($plan['updated_at'] ?? $plan['created_at'])); ?></td>
                                        </tr>
                                    </table>
                                </div>
                                
                                <div class="col-md-6">
                                    <h5>Pricing</h5>
                                    <div class="pricing-box text-center border rounded p-3 mb-3">
                                        <?php 
                                        $priceMonthly = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                                        $priceYearly = $plan['price_yearly'] ?? $plan['yearly_price'] ?? 0;
                                        ?>
                                        <h3 class="text-primary"><?php echo formatCurrency($priceMonthly); ?></h3>
                                        <p class="text-muted">per month</p>
                                        <hr>
                                        <h4 class="text-success"><?php echo formatCurrency($priceYearly); ?></h4>
                                        <p class="text-muted">per year</p>
                                        <span class="badge badge-info">
                                            <?php 
                                            if ($priceMonthly > 0) {
                                                $yearlyDiscount = (($priceMonthly * 12) - $priceYearly) / ($priceMonthly * 12) * 100;
                                                echo round($yearlyDiscount) . '% yearly savings';
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Plan Limits</h5>
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Storage Limit:</strong></td>
                                            <td><?php echo $storageDisplay; ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Max Editions:</strong></td>
                                            <td><?php echo $plan['max_editions'] == -1 ? 'Unlimited' : number_format($plan['max_editions']); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Max Categories:</strong></td>
                                            <td><?php echo $plan['max_categories'] == -1 ? 'Unlimited' : number_format($plan['max_categories']); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Max Users:</strong></td>
                                            <td><?php echo $plan['max_users'] == -1 ? 'Unlimited' : number_format($plan['max_users']); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Analytics Retention:</strong></td>
                                            <td><?php echo $plan['analytics_retention_days'] == -1 ? 'Unlimited' : $plan['analytics_retention_days'] . ' days'; ?></td>
                                        </tr>
                                    </table>
                                </div>
                                
                                <div class="col-md-6">
                                    <h5>Features</h5>
                                    <?php if (!empty($features)): ?>
                                        <div class="feature-list">
                                            <?php foreach ($features as $feature): ?>
                                                <div class="mb-2">
                                                    <i class="fas fa-check text-success mr-2"></i>
                                                    <?php echo htmlspecialchars($planManager->formatFeature($feature)); ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No features defined</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tenants on this plan -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Tenants on this Plan (<?php echo count($tenants); ?>)</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($tenants)): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Tenant</th>
                                                <th>Domain</th>
                                                <th>Status</th>
                                                <th>Created</th>
                                                <th>Storage Used</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tenants as $tenant): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($tenant['tenant_name'] ?? $tenant['name'] ?? $tenant['subdomain'] ?? 'Unknown'); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($tenant['subdomain'] ?? ''); ?></small>
                                                </td>
                                                <td>
                                                    <?php if (!empty($tenant['subdomain'])): ?>
                                                    <a href="<?php echo PLATFORM_PROTOCOL . '://' . $tenant['subdomain'] . '.' . PLATFORM_DOMAIN; ?>" 
                                                       target="_blank" class="text-info">
                                                        <?php echo $tenant['subdomain'] . '.' . PLATFORM_DOMAIN; ?>
                                                        <i class="fas fa-external-link-alt ml-1"></i>
                                                    </a>
                                                    <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php echo $tenant['status'] === 'active' ? 'success' : ($tenant['status'] === 'suspended' ? 'warning' : 'danger'); ?>">
                                                        <?php echo ucfirst($tenant['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo date('M j, Y', strtotime($tenant['created_at'])); ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $storageUsed = $tenant['storage_used'] ?? 0;
                                                    echo $planManager->formatStorageSize($storageUsed);
                                                    
                                                    // Calculate percentage
                                                    if ($plan['storage_limit'] > 0) {
                                                        $percentage = ($storageUsed / $plan['storage_limit']) * 100;
                                                        $colorClass = $percentage > 90 ? 'danger' : ($percentage > 75 ? 'warning' : 'success');
                                                        echo '<br><small class="text-' . $colorClass . '">' . round($percentage, 1) . '% used</small>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <a href="tenant_details.php?id=<?php echo $tenant['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No tenants on this plan yet</h5>
                                    <p class="text-muted">When users sign up for this plan, they will appear here.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Plan Usage Chart -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Usage Overview</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="usageChart" width="400" height="200"></canvas>
                            </div>
                            
                            <hr>
                            
                            <h6>Revenue Projection</h6>
                            <?php 
                            $priceMonthly = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                            $priceYearly = $plan['price_yearly'] ?? $plan['yearly_price'] ?? 0;
                            ?>
                            <table class="table table-sm">
                                <tr>
                                    <td>Current Monthly:</td>
                                    <td class="text-right"><?php echo formatCurrency(($usage['active_tenants'] ?? 0) * $priceMonthly); ?></td>
                                </tr>
                                <tr>
                                    <td>Current Yearly:</td>
                                    <td class="text-right"><?php echo formatCurrency(($usage['active_tenants'] ?? 0) * $priceYearly); ?></td>
                                </tr>
                                <tr>
                                    <td>Potential (50 tenants):</td>
                                    <td class="text-right"><?php echo formatCurrency(50 * $priceMonthly); ?>/mo</td>
                                </tr>
                                <tr>
                                    <td>Potential (100 tenants):</td>
                                    <td class="text-right"><?php echo formatCurrency(100 * $priceMonthly); ?>/mo</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Storage Analytics</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            $totalStorageUsed = $usage['total_storage_used'] ?? 0;
                            $totalStorageLimit = ($usage['active_tenants'] ?? 0) * $plan['storage_limit'];
                            $storagePercentage = $totalStorageLimit > 0 ? ($totalStorageUsed / $totalStorageLimit) * 100 : 0;
                            ?>
                            
                            <div class="progress mb-3">
                                <div class="progress-bar bg-info" role="progressbar" 
                                     style="width: <?php echo min($storagePercentage, 100); ?>%" 
                                     aria-valuenow="<?php echo round($storagePercentage); ?>" 
                                     aria-valuemin="0" aria-valuemax="100">
                                    <?php echo round($storagePercentage, 1); ?>%
                                </div>
                            </div>
                            
                            <table class="table table-sm">
                                <tr>
                                    <td>Total Used:</td>
                                    <td class="text-right"><?php echo $planManager->formatStorageSize($totalStorageUsed); ?></td>
                                </tr>
                                <tr>
                                    <td>Total Allocated:</td>
                                    <td class="text-right"><?php echo $planManager->formatStorageSize($totalStorageLimit); ?></td>
                                </tr>
                                <tr>
                                    <td>Per Tenant Limit:</td>
                                    <td class="text-right"><?php echo $storageDisplay; ?></td>
                                </tr>
                                <tr>
                                    <td>Average per Tenant:</td>
                                    <td class="text-right">
                                        <?php 
                                        $activeTenants = $usage['active_tenants'] ?? 0;
                                        if ($activeTenants > 0) {
                                            echo $planManager->formatStorageSize($totalStorageUsed / $activeTenants);
                                        } else {
                                            echo '0 B';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            </table>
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
    // Usage Chart
    const ctx = document.getElementById('usageChart').getContext('2d');
    
    const activeTenants = <?php echo $usage['active_tenants'] ?? 0; ?>;
    const totalTenants = <?php echo $usage['tenant_count'] ?? 0; ?>;
    const suspendedTenants = totalTenants - activeTenants;
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Active Tenants', 'Suspended Tenants'],
            datasets: [{
                data: [activeTenants, suspendedTenants],
                backgroundColor: ['#28a745', '#ffc107'],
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
</script>

<style>
.chart-container {
    position: relative;
    height: 200px;
}

.pricing-box {
    background: #f8f9fa;
}

.feature-list {
    max-height: 300px;
    overflow-y: auto;
}
</style>

<?php include '../includes/footer.php'; ?>