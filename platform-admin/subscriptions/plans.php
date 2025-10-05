<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/SubscriptionPlanManager.php';
require_once __DIR__ . '/../../shared/utils/currency_helper.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$planManager = new SubscriptionPlanManager();
$error_message = '';
$success_message = '';

// Handle plan actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete' && isset($_POST['plan_id'])) {
        try {
            $planManager->deletePlan($_POST['plan_id']);
            $success_message = 'Subscription plan deleted successfully!';
        } catch (Exception $e) {
            $error_message = 'Error deleting plan: ' . $e->getMessage();
        }
    }
}

// Get all plans and usage stats
$plans = $planManager->getAllPlans(true); // Include inactive plans
$usageStats = $planManager->getPlanUsageStats();

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Subscription Plans</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Subscription Plans</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="row mb-3">
                <div class="col-12">
                    <a href="create.php" class="btn btn-primary">
                        <i class="fas fa-plus mr-2"></i>Create New Plan
                    </a>
                    <a href="dashboard.php" class="btn btn-info">
                        <i class="fas fa-chart-bar mr-2"></i>Usage Analytics
                    </a>
                </div>
            </div>

            <!-- Subscription Plans Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Subscription Plans Management</h3>
                            <div class="card-tools">
                                <a href="create.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus mr-1"></i>Create New Plan
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped data-table">
                                    <thead>
                                        <tr>
                                            <th>Plan</th>
                                            <th>Pricing</th>
                                            <th>Limits</th>
                                            <th>Features</th>
                                            <th>Usage</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($plans as $plan): ?>
                                        <?php 
                                            $features = $planManager->getFormattedFeatures($plan);
                                            $usage = null;
                                            foreach ($usageStats as $stat) {
                                                if ($stat['plan_code'] === $plan['plan_code']) {
                                                    $usage = $stat;
                                                    break;
                                                }
                                            }
                                        ?>
                                        <tr class="<?php echo ($plan['is_active'] ?? 1) ? '' : 'table-secondary'; ?>">
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($plan['plan_name'] ?? $plan['name'] ?? $plan['plan_code']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        Code: <?php echo htmlspecialchars($plan['plan_code']); ?>
                                                    </small>
                                                    <?php if (!empty($plan['description'])): ?>
                                                    <br>
                                                    <small class="text-info">
                                                        <?php echo htmlspecialchars($plan['description']); ?>
                                                    </small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong class="text-success">
                                                        <?php echo formatCurrency($plan['price_monthly'] ?? $plan['monthly_price'] ?? 0); ?>/month
                                                    </strong>
                                                    <br>
                                                    <span class="text-muted">
                                                        <?php echo formatCurrency($plan['price_yearly'] ?? $plan['yearly_price'] ?? 0); ?>/year
                                                    </span>
                                                    <br>
                                                    <small class="badge badge-info">
                                                        <?php 
                                                        $priceMonthly = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                                                        $priceYearly = $plan['price_yearly'] ?? $plan['yearly_price'] ?? 0;
                                                        if ($priceMonthly > 0 && $priceYearly > 0) {
                                                            $yearlyDiscount = (($priceMonthly * 12) - $priceYearly) / ($priceMonthly * 12) * 100;
                                                            echo round($yearlyDiscount) . '% yearly savings';
                                                        } else {
                                                            echo 'N/A';
                                                        }
                                                        ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="fas fa-hdd text-primary"></i> 
                                                    <?php echo $planManager->formatStorageSize($plan['storage_limit']); ?>
                                                    <br>
                                                    <i class="fas fa-newspaper text-warning"></i> 
                                                    <?php echo $plan['max_editions'] == -1 ? 'Unlimited' : $plan['max_editions']; ?> Editions
                                                    <br>
                                                    <i class="fas fa-tags text-info"></i> 
                                                    <?php echo $plan['max_categories'] == -1 ? 'Unlimited' : $plan['max_categories']; ?> Categories
                                                    <br>
                                                    <i class="fas fa-users text-success"></i> 
                                                    <?php echo $plan['max_users'] == -1 ? 'Unlimited' : $plan['max_users']; ?> Users
                                                </small>
                                            </td>
                                            <td>
                                                <div class="feature-list">
                                                    <?php foreach (array_slice($features, 5) as $feature): ?>
                                                        <span class="badge badge-secondary mb-1"><?php echo htmlspecialchars($feature); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($usage): ?>
                                                    <div>
                                                        <strong><?php echo $usage['active_tenants']; ?></strong> active
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo $usage['tenant_count']; ?> total tenants
                                                        </small>
                                                        <?php if ($usage['total_storage_used'] > 0): ?>
                                                        <br>
                                                        <small class="text-info">
                                                            <?php echo $planManager->formatStorageSize($usage['total_storage_used']); ?> used
                                                        </small>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">No usage</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (($plan['is_active'] ?? $plan['status'] ?? 1) == 1 || ($plan['status'] ?? '') == 'active'): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Inactive</span>
                                                <?php endif; ?>
                                                <br>
                                                <small class="text-muted">
                                                    Order: <?php echo $plan['sort_order'] ?? $plan['display_order'] ?? $plan['id']; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group-vertical btn-group-sm">
                                                    <a href="edit.php?id=<?php echo $plan['id']; ?>" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="view.php?id=<?php echo $plan['id']; ?>" 
                                                       class="btn btn-info btn-sm">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                    <?php 
                                                    $isActive = ($plan['is_active'] ?? 1) == 1 || ($plan['status'] ?? '') == 'active';
                                                    if ($isActive && (!$usage || $usage['active_tenants'] == 0)): 
                                                    ?>
                                                    <form method="post" style="display: inline;" 
                                                          onsubmit="return confirm('Are you sure you want to delete this plan?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                    <?php endif; ?>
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
            </div>

            <!-- Plan Statistics Cards -->
            <div class="row">
                <div class="col-md-3">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo count(array_filter($plans, function($p) { 
                                return ($p['is_active'] ?? 1) == 1 || ($p['status'] ?? '') == 'active'; 
                            })); ?></h3>
                            <p>Active Plans</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo array_sum(array_column($usageStats, 'active_tenants')); ?></h3>
                            <p>Total Active Subscriptions</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>
                                <?php 
                                $totalRevenue = 0;
                                foreach ($usageStats as $stat) {
                                    foreach ($plans as $plan) {
                                        if ($plan['plan_code'] === $stat['plan_code']) {
                                            $priceMonthly = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                                            $totalRevenue += $stat['active_tenants'] * $priceMonthly;
                                            break;
                                        }
                                    }
                                }
                                echo formatCurrencyIndian($totalRevenue);
                                ?>
                            </h3>
                            <p>Monthly Revenue Potential</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo $planManager->formatStorageSize(array_sum(array_column($usageStats, 'total_storage_used'))); ?></h3>
                            <p>Total Storage Used</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-hdd"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
.feature-list .badge {
    font-size: 0.7em;
    margin-right: 2px;
}

.table td {
    vertical-align: middle;
}

.btn-group-vertical .btn {
    margin-bottom: 2px;
}

.table-secondary {
    opacity: 0.7;
}
</style>

<?php include '../includes/footer.php'; ?>