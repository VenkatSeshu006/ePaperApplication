<?php
$page_title = "Customer Management"; 

// Start output buffering to prevent header issues
ob_start();

session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

// Check admin authentication
if (!isset($_SESSION['platform_admin_id'])) {
    header("Location: " . PLATFORM_ADMIN_URL . "login.php");
    exit();
}

$dbManager = DatabaseManager::getInstance();
$platformConn = $dbManager->getPlatformConnection();
$tenantManager = new TenantManager();

// Handle tenant actions BEFORE including header
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $tenantId = $_POST['tenant_id'] ?? '';
    
    switch ($action) {
        case 'suspend_tenant':
            try {
                $reason = $_POST['suspend_reason'] ?? 'Administrative action';
                $result = suspendTenant($tenantId, $reason);
                $_SESSION['success'] = "Tenant suspended successfully";
            } catch (Exception $e) {
                $_SESSION['error'] = "Error suspending tenant: " . $e->getMessage();
            }
            break;
            
        case 'reactivate_tenant':
            try {
                $result = reactivateTenant($tenantId);
                $_SESSION['success'] = "Tenant reactivated successfully";
            } catch (Exception $e) {
                $_SESSION['error'] = "Error reactivating tenant: " . $e->getMessage();
            }
            break;
            
        case 'delete_tenant':
            try {
                $result = deleteTenant($tenantId);
                $_SESSION['success'] = "Tenant deleted successfully";
            } catch (Exception $e) {
                $_SESSION['error'] = "Error deleting tenant: " . $e->getMessage();
            }
            break;
    }
    
    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Helper functions (defined before header include to avoid errors)
function suspendTenant($tenantId, $reason) {
    global $platformConn;
    
    try {
        $platformConn->beginTransaction();
        
        // Update tenant status
        $stmt = $platformConn->prepare("UPDATE tenants SET status = 'suspended', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$tenantId]);
        
        // Suspend active subscriptions
        $stmt = $platformConn->prepare("UPDATE subscriptions SET status = 'suspended' WHERE tenant_id = ? AND status = 'active'");
        $stmt->execute([$tenantId]);
        
        $platformConn->commit();
        return true;
    } catch (Exception $e) {
        $platformConn->rollBack();
        throw $e;
    }
}

function reactivateTenant($tenantId) {
    global $platformConn;
    
    try {
        $platformConn->beginTransaction();
        
        // Update tenant status
        $stmt = $platformConn->prepare("UPDATE tenants SET status = 'active', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$tenantId]);
        
        // Reactivate suspended subscriptions that haven't expired
        $stmt = $platformConn->prepare("
            UPDATE subscriptions 
            SET status = 'active' 
            WHERE tenant_id = ? AND status = 'suspended' AND current_period_end > NOW()
        ");
        $stmt->execute([$tenantId]);
        
        $platformConn->commit();
        return true;
    } catch (Exception $e) {
        $platformConn->rollBack();
        throw $e;
    }
}

function deleteTenant($tenantId) {
    global $platformConn;
    
    try {
        $platformConn->beginTransaction();
        
        // This should be done carefully - maybe just mark as deleted instead of actual deletion
        $stmt = $platformConn->prepare("UPDATE tenants SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$tenantId]);
        
        // Cancel all subscriptions
        $stmt = $platformConn->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        
        $platformConn->commit();
        return true;
    } catch (Exception $e) {
        $platformConn->rollBack();
        throw $e;
    }
}

// Include header AFTER POST processing
require_once '../includes/header.php';

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filter settings
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$planFilter = $_GET['plan'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if ($status) {
    $whereConditions[] = "t.status = ?";
    $params[] = $status;
}

if ($search) {
    $whereConditions[] = "(t.company_name LIKE ? OR t.admin_email LIKE ? OR t.subdomain LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($planFilter) {
    $whereConditions[] = "sp.plan_code = ?";
    $params[] = $planFilter;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

try {
    // Get total count for pagination
    $countQuery = "
        SELECT COUNT(*) as total
        FROM tenants t
        LEFT JOIN subscriptions sub ON t.id = sub.tenant_id AND sub.status = 'active'
        LEFT JOIN subscription_plans sp ON t.subscription_plan = sp.plan_code
        $whereClause
    ";
    $countStmt = $platformConn->prepare($countQuery);
    $countStmt->execute($params);
    $totalTenants = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalTenants / $perPage);

    // Get tenants
    $query = "
        SELECT t.*, sp.name as plan_name, sp.price as plan_price,
               sub.current_period_start, sub.current_period_end, sub.status as subscription_status,
               (SELECT SUM(amount) FROM payment_transactions pt WHERE pt.tenant_id = t.id AND pt.status = 'completed') as total_paid
        FROM tenants t
        LEFT JOIN subscriptions sub ON t.id = sub.tenant_id AND sub.status = 'active'
        LEFT JOIN subscription_plans sp ON t.subscription_plan = sp.plan_code
        $whereClause
        ORDER BY t.created_at DESC
        LIMIT $perPage OFFSET $offset
    ";

    $stmt = $platformConn->prepare($query);
    $stmt->execute($params);
    $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get available plans for filter
    $plansStmt = $platformConn->query("SELECT plan_code, name as plan_name FROM subscription_plans WHERE is_active = 1 ORDER BY id");
    $availablePlans = $plansStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Customer listing error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    $tenants = [];
    $availablePlans = [];
    $totalTenants = 0;
    $totalPages = 0;
    $error = "Error loading customer data: " . $e->getMessage();
    
    // For debugging in development environment
    if (ENVIRONMENT === 'development') {
        echo "<div class='alert alert-danger'>Debug Error: " . $e->getMessage() . "</div>";
    }
}
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Customer Management</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item active">Customer Management</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
    <div class="container-fluid">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
        
        <!-- Summary Stats -->
        <div class="row mb-4">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= number_format($totalTenants) ?></h3>
                        <p>Total Customers</p>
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
                        $activeCount = 0;
                        foreach ($tenants as $tenant) {
                            if ($tenant['status'] === 'active') $activeCount++;
                        }
                        ?>
                        <h3><?= number_format($activeCount) ?></h3>
                        <p>Active Customers</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <?php
                        $suspendedCount = 0;
                        foreach ($tenants as $tenant) {
                            if ($tenant['status'] === 'suspended') $suspendedCount++;
                        }
                        ?>
                        <h3><?= number_format($suspendedCount) ?></h3>
                        <p>Suspended Customers</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-pause-circle"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-secondary">
                    <div class="inner">
                        <?php
                        $totalRevenue = 0;
                        foreach ($tenants as $tenant) {
                            $totalRevenue += $tenant['total_paid'] ?? 0;
                        }
                        ?>
                        <h3>$<?= number_format($totalRevenue, 0) ?></h3>
                        <p>Total Revenue</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Filters</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Plan</label>
                                <select name="plan" class="form-control">
                                    <option value="">All Plans</option>
                                    <?php foreach ($availablePlans as $plan): ?>
                                        <option value="<?= $plan['plan_code'] ?>" <?= $planFilter == $plan['plan_code'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($plan['plan_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Company, email, subdomain..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/" class="btn btn-secondary">Clear</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/create.php" class="btn btn-success">
                                        <i class="fas fa-plus"></i> Add New Customer
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Customers Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    Customers (<?= number_format($totalTenants) ?> total)
                </h3>
                <div class="card-tools">
                    <button class="btn btn-sm btn-info" onclick="exportCustomers()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Contact</th>
                            <th>Subdomain</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Revenue</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tenants)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <p class="text-muted">No customers found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tenants as $tenant): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($tenant['company_name']) ?></strong>
                                        <?php if ($tenant['custom_domain']): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($tenant['custom_domain']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($tenant['admin_first_name'] . ' ' . $tenant['admin_last_name']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($tenant['admin_email']) ?></small>
                                    </td>
                                    <td>
                                        <a href="http://<?= htmlspecialchars($tenant['subdomain']) ?>.aumverse.local/epaper-saas/" target="_blank">
                                            <?= htmlspecialchars($tenant['subdomain']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($tenant['plan_name']): ?>
                                            <span class="badge badge-info"><?= htmlspecialchars($tenant['plan_name']) ?></span>
                                            <br><small class="text-muted">$<?= number_format($tenant['plan_price'], 2) ?>/month</small>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">No Plan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClasses = [
                                            'active' => 'success',
                                            'suspended' => 'warning',
                                            'inactive' => 'secondary',
                                            'deleted' => 'danger'
                                        ];
                                        $statusClass = $statusClasses[$tenant['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge badge-<?= $statusClass ?>">
                                            <?= ucfirst($tenant['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong>$<?= number_format($tenant['total_paid'] ?? 0, 2) ?></strong>
                                    </td>
                                    <td>
                                        <small>
                                            <?= date('M j, Y', strtotime($tenant['created_at'])) ?><br>
                                            <?= date('H:i', strtotime($tenant['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/details.php?id=<?= $tenant['id'] ?>" class="btn btn-info btn-xs">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/storage.php?id=<?= $tenant['id'] ?>" class="btn btn-secondary btn-xs">
                                                <i class="fas fa-hdd"></i>
                                            </a>
                                            <?php if ($tenant['status'] === 'active'): ?>
                                                <button type="button" class="btn btn-warning btn-xs" onclick="suspendTenant(<?= $tenant['id'] ?>, '<?= htmlspecialchars($tenant['company_name']) ?>')">
                                                    <i class="fas fa-pause"></i>
                                                </button>
                                            <?php elseif ($tenant['status'] === 'suspended'): ?>
                                                <button type="button" class="btn btn-success btn-xs" onclick="reactivateTenant(<?= $tenant['id'] ?>, '<?= htmlspecialchars($tenant['company_name']) ?>')">
                                                    <i class="fas fa-play"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-danger btn-xs" onclick="deleteTenant(<?= $tenant['id'] ?>, '<?= htmlspecialchars($tenant['company_name']) ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer clearfix">
                    <ul class="pagination pagination-sm m-0 float-right">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page - 1 ?><?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>">
                                    &laquo; Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page + 1 ?><?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>">
                                    Next &raquo;
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    
                    <div class="float-left">
                        Showing <?= number_format($offset + 1) ?> to <?= number_format(min($offset + $perPage, $totalTenants)) ?> 
                        of <?= number_format($totalTenants) ?> customers
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</section>

<!-- Suspend Modal -->
<div class="modal fade" id="suspendModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fas fa-pause-circle"></i> Suspend Customer
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <p>Are you sure you want to suspend <strong id="suspendCustomerName"></strong>?</p>
                    <div class="form-group">
                        <label>Reason for suspension:</label>
                        <textarea name="suspend_reason" class="form-control" rows="3" placeholder="Enter reason for suspension..." required></textarea>
                    </div>
                    <input type="hidden" name="action" value="suspend_tenant">
                    <input type="hidden" name="tenant_id" id="suspendTenantId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-pause"></i> Suspend Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i> Delete Customer
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> This action will mark the customer as cancelled.
                    </div>
                    <p class="lead">Are you sure you want to delete <strong id="deleteCustomerName"></strong>?</p>
                    <p class="text-muted mb-2">This action will:</p>
                    <ul class="text-muted">
                        <li>Mark the tenant status as "Cancelled"</li>
                        <li>Cancel all active subscriptions</li>
                        <li>Preserve all data for potential recovery</li>
                    </ul>
                    <input type="hidden" name="action" value="delete_tenant">
                    <input type="hidden" name="tenant_id" id="deleteTenantId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Yes, Delete Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reactivate Confirmation Modal -->
<div class="modal fade" id="reactivateModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-play-circle"></i> Reactivate Customer
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <p>Are you sure you want to reactivate <strong id="reactivateCustomerName"></strong>?</p>
                    <p class="text-muted">This will restore their account and active subscriptions.</p>
                    <input type="hidden" name="action" value="reactivate_tenant">
                    <input type="hidden" name="tenant_id" id="reactivateTenantId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-play"></i> Reactivate Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Suspend tenant
function suspendTenant(tenantId, customerName) {
    $('#suspendTenantId').val(tenantId);
    $('#suspendCustomerName').text(customerName);
    $('#suspendModal').modal('show');
}

// Reactivate tenant
function reactivateTenant(tenantId, customerName) {
    $('#reactivateTenantId').val(tenantId);
    $('#reactivateCustomerName').text(customerName);
    $('#reactivateModal').modal('show');
}

// Delete tenant with confirmation
function deleteTenant(tenantId, customerName) {
    $('#deleteTenantId').val(tenantId);
    $('#deleteCustomerName').text(customerName);
    $('#deleteModal').modal('show');
}

$(document).ready(function() {
    // Enable auto-refresh
    enableAutoRefresh();
});

// Auto-refresh the page every 30 seconds to keep customer list synchronized
function enableAutoRefresh() {
    setInterval(function() {
        // Only refresh if no modals are open and no forms are being submitted
        if (!$('.modal.show').length && !$('form:visible').length) {
            location.reload();
        }
    }, 30000); // 30 seconds
}

// Export customers function
function exportCustomers() {
    // Create download of filtered customer list
    window.location.href = 'export_customers.php?' + new URLSearchParams(window.location.search);
}
</script>

    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once '../includes/footer.php'; ?>