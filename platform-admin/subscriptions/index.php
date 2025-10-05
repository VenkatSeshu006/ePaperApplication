<?php
$page_title = "Subscription Management";

session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/PaymentGatewayManager.php';
require_once __DIR__ . '/../../shared/classes/PlanActivationManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

// Handle subscription actions
if ($_POST['action'] ?? '') {
    $paymentManager = new PaymentGatewayManager($pdo);
    $planManager = new PlanActivationManager($pdo);
    
    switch ($_POST['action']) {
        case 'cancel_subscription':
            $subscriptionId = $_POST['subscription_id'];
            try {
                $result = $planManager->suspendPlan($subscriptionId, 'admin_cancelled');
                $_SESSION['success'] = "Subscription cancelled successfully";
            } catch (Exception $e) {
                $_SESSION['error'] = "Error cancelling subscription: " . $e->getMessage();
            }
            break;
            
        case 'reactivate_subscription':
            $subscriptionId = $_POST['subscription_id'];
            try {
                $result = $planManager->reactivatePlan($subscriptionId);
                $_SESSION['success'] = "Subscription reactivated successfully";
            } catch (Exception $e) {
                $_SESSION['error'] = "Error reactivating subscription: " . $e->getMessage();
            }
            break;
            
        case 'change_plan':
            $subscriptionId = $_POST['subscription_id'];
            $newPlanId = $_POST['new_plan_id'];
            try {
                $result = $planManager->upgradePlan($subscriptionId, $newPlanId);
                $_SESSION['success'] = "Plan changed successfully";
            } catch (Exception $e) {
                $_SESSION['error'] = "Error changing plan: " . $e->getMessage();
            }
            break;
    }
    
    header("Location: subscription_management.php");
    exit;
}

// Pagination and filters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 25;
$offset = ($page - 1) * $perPage;

$status = $_GET['status'] ?? '';
$planId = $_GET['plan_id'] ?? '';
$searchTenant = $_GET['search_tenant'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if ($status) {
    $whereConditions[] = "ts.status = ?";
    $params[] = $status;
}

if ($planId) {
    $whereConditions[] = "ts.plan_id = ?";
    $params[] = $planId;
}

if ($searchTenant) {
    $whereConditions[] = "t.company_name LIKE ?";
    $params[] = "%$searchTenant%";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count
$countQuery = "
    SELECT COUNT(*) as total
    FROM tenant_subscriptions ts
    LEFT JOIN tenants t ON ts.tenant_id = t.id
    $whereClause
";
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalSubscriptions = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalSubscriptions / $perPage);

// Cast pagination values to integers to avoid SQL syntax error
$perPage = (int)$perPage;
$offset = (int)$offset;

// Get subscriptions
$query = "
    SELECT ts.*, sp.name as plan_name, sp.price as plan_price, sp.storage_limit, sp.billing_cycle,
           t.company_name as tenant_name, t.admin_email as tenant_email, t.status as tenant_status,
           bc.period_end as next_billing_date, bc.paid_at as last_payment_date
    FROM tenant_subscriptions ts
    LEFT JOIN subscription_plans sp ON ts.plan_id = sp.id
    LEFT JOIN tenants t ON ts.tenant_id = t.id
    LEFT JOIN billing_cycles bc ON ts.id = bc.subscription_id AND bc.status = 'pending'
    $whereClause
    ORDER BY ts.created_at DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all plans for filter and plan change
$plansStmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE status = 'active' ORDER BY price ASC");
$plansStmt->execute();
$plans = $plansStmt->fetchAll(PDO::FETCH_ASSOC);

// Get subscription stats
$statsQuery = "
    SELECT 
        ts.status,
        COUNT(*) as count,
        SUM(sp.price) as total_revenue
    FROM tenant_subscriptions ts
    LEFT JOIN subscription_plans sp ON ts.plan_id = sp.id
    GROUP BY ts.status
";
$statsStmt = $pdo->prepare($statsQuery);
$statsStmt->execute();
$stats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Subscription Management</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Subscriptions</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= $_SESSION['error'] ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row">
            <?php
            $statusColors = [
                'active' => 'success',
                'suspended' => 'warning',
                'cancelled' => 'danger',
                'expired' => 'secondary'
            ];
            
            foreach ($stats as $stat): 
                $color = $statusColors[$stat['status']] ?? 'info';
            ?>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-<?= $color ?>">
                        <div class="inner">
                            <h3><?= number_format($stat['count']) ?></h3>
                            <p><?= ucfirst($stat['status']) ?> Subscriptions</p>
                            <small>Revenue: $<?= number_format($stat['total_revenue'] ?? 0, 2) ?></small>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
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
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                    <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Plan</label>
                                <select name="plan_id" class="form-control">
                                    <option value="">All Plans</option>
                                    <?php foreach ($plans as $plan): ?>
                                        <option value="<?= $plan['id'] ?>" <?= $planId == $plan['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($plan['name']) ?> ($<?= number_format($plan['price'], 2) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Tenant</label>
                                <input type="text" name="search_tenant" class="form-control" placeholder="Search tenant name..." value="<?= htmlspecialchars($searchTenant) ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="subscription_management.php" class="btn btn-secondary">Clear</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Subscriptions Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    Subscriptions (<?= number_format($totalSubscriptions) ?> total)
                </h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tenant</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Next Billing</th>
                            <th>Last Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subscriptions)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <p class="text-muted">No subscriptions found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subscriptions as $subscription): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-secondary">#<?= $subscription['id'] ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($subscription['tenant_name']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($subscription['tenant_email']) ?></small>
                                        <br>
                                        <span class="badge badge-<?= $subscription['tenant_status'] === 'active' ? 'success' : 'warning' ?>">
                                            <?= ucfirst($subscription['tenant_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($subscription['plan_name']) ?></strong><br>
                                        <small class="text-muted">
                                            $<?= number_format($subscription['plan_price'], 2) ?>/month<br>
                                            <?= number_format($subscription['storage_limit'] / 1024 / 1024 / 1024, 1) ?>GB storage
                                        </small>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = $statusColors[$subscription['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge badge-<?= $statusClass ?>">
                                            <?= ucfirst($subscription['status']) ?>
                                        </span>
                                        <?php if ($subscription['scheduled_plan_id']): ?>
                                            <br><small class="text-info">Plan change scheduled</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?= date('M j, Y', strtotime($subscription['created_at'])) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($subscription['next_billing_date']): ?>
                                            <small><?= date('M j, Y', strtotime($subscription['next_billing_date'])) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($subscription['last_payment_date']): ?>
                                            <small><?= date('M j, Y', strtotime($subscription['last_payment_date'])) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-info btn-xs" onclick="viewSubscription(<?= $subscription['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <?php if ($subscription['status'] === 'active'): ?>
                                                <button type="button" class="btn btn-warning btn-xs" onclick="changePlan(<?= $subscription['id'] ?>, '<?= htmlspecialchars($subscription['plan_name']) ?>')">
                                                    <i class="fas fa-exchange-alt"></i>
                                                </button>
                                                <button type="button" class="btn btn-danger btn-xs" onclick="cancelSubscription(<?= $subscription['id'] ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php elseif (in_array($subscription['status'], ['suspended', 'cancelled'])): ?>
                                                <button type="button" class="btn btn-success btn-xs" onclick="reactivateSubscription(<?= $subscription['id'] ?>)">
                                                    <i class="fas fa-play"></i>
                                                </button>
                                            <?php endif; ?>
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
                        Showing <?= number_format($offset + 1) ?> to <?= number_format(min($offset + $perPage, $totalSubscriptions)) ?> 
                        of <?= number_format($totalSubscriptions) ?> subscriptions
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</section>

<!-- Change Plan Modal -->
<div class="modal fade" id="changePlanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Subscription Plan</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="change_plan">
                    <input type="hidden" name="subscription_id" id="changePlanSubscriptionId">
                    
                    <p>Current plan: <strong id="currentPlanName"></strong></p>
                    
                    <div class="form-group">
                        <label>New Plan</label>
                        <select name="new_plan_id" class="form-control" required>
                            <option value="">Select new plan...</option>
                            <?php foreach ($plans as $plan): ?>
                                <option value="<?= $plan['id'] ?>">
                                    <?= htmlspecialchars($plan['name']) ?> - $<?= number_format($plan['price'], 2) ?>/month
                                    (<?= number_format($plan['storage_limit'] / 1024 / 1024 / 1024, 1) ?>GB)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        The plan change will be scheduled and take effect at the next billing cycle. 
                        Proration will be calculated automatically.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewSubscription(subscriptionId) {
    // Redirect to detailed subscription view
    window.location.href = 'subscription_details.php?id=' + subscriptionId;
}

function cancelSubscription(subscriptionId) {
    if (confirm('Are you sure you want to cancel this subscription? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="cancel_subscription">
            <input type="hidden" name="subscription_id" value="${subscriptionId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function reactivateSubscription(subscriptionId) {
    if (confirm('Are you sure you want to reactivate this subscription?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="reactivate_subscription">
            <input type="hidden" name="subscription_id" value="${subscriptionId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function changePlan(subscriptionId, currentPlanName) {
    document.getElementById('changePlanSubscriptionId').value = subscriptionId;
    document.getElementById('currentPlanName').textContent = currentPlanName;
    $('#changePlanModal').modal('show');
}
</script>

        </div>
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once '../includes/footer.php'; ?>