<?php
$page_title = "Customer Details"; 

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check admin authentication first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['platform_admin_id'])) {
    header("Location: ../login.php");
    exit();
}

// Include required files
require_once '../../shared/config/platform_config.php';
require_once '../../shared/classes/DatabaseManager.php';
require_once '../../shared/classes/TenantManager.php';

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

// Get tenant ID
$tenantId = $_GET['id'] ?? null;
if (!$tenantId) {
    header("Location: index.php");
    exit();
}

// Get tenant details - Fixed query to match actual database schema
$stmt = $pdo->prepare("
    SELECT t.*, 
           s.plan as subscription_plan,
           s.status as subscription_status,
           s.current_period_start,
           s.current_period_end,
           s.created_at as subscription_created
    FROM tenants t
    LEFT JOIN subscriptions s ON t.id = s.tenant_id
    WHERE t.id = ?
    ORDER BY s.created_at DESC
    LIMIT 1
");
$stmt->execute([$tenantId]);
$tenant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tenant) {
    $_SESSION['error'] = "Customer not found";
    header("Location: index.php");
    exit();
}

// Get payment history - Fixed to use correct table name
$stmt = $pdo->prepare("
    SELECT pt.*
    FROM payment_transactions pt
    WHERE pt.tenant_id = ?
    ORDER BY pt.created_at DESC
    LIMIT 10
");
$stmt->execute([$tenantId]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare("
    SELECT pt.*, sp.name as plan_name
    FROM payment_transactions pt
    LEFT JOIN subscription_plans sp ON pt.plan_id = sp.id
    WHERE pt.tenant_id = ?
    ORDER BY pt.created_at DESC
    LIMIT 10
");
$stmt->execute([$tenantId]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get storage usage history (last 30 days) - This table may not exist, so use try-catch
$storageHistory = [];
try {
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date, storage_used
        FROM tenant_storage_logs
        WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY created_at ASC
    ");
    $stmt->execute([$tenantId]);
    $storageHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Table doesn't exist yet, that's okay
    error_log("Storage logs table not available: " . $e->getMessage());
}

// Get activity logs
$activities = [];
try {
    $stmt = $pdo->prepare("
        SELECT al.*
        FROM audit_logs al
        WHERE al.target_type = 'tenant' AND al.target_id = ?
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$tenantId]);
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Table doesn't exist yet, that's okay
    error_log("Audit logs table not available: " . $e->getMessage());
}

// Calculate statistics
$totalPaid = array_sum(array_column(array_filter($payments, function($p) { 
    return $p['status'] === 'completed'; 
}), 'amount'));

$storageUsagePercent = $tenant['storage_limit'] > 0 ? 
    round(($tenant['storage_used'] / $tenant['storage_limit']) * 100, 1) : 0;

// Now include header after all database queries
require_once '../includes/header.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= htmlspecialchars($tenant['company_name']) ?></h1>
                    <p class="text-muted">Customer Details</p>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="index.php">Customers</a></li>
                        <li class="breadcrumb-item active">Details</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

<section class="content">
    <div class="container-fluid">
        
        <!-- Customer Overview -->
        <div class="row">
            <div class="col-md-3">
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <div class="profile-user-img img-fluid img-circle bg-primary d-inline-flex align-items-center justify-content-center" 
                                 style="width: 128px; height: 128px; font-size: 48px; color: white;">
                                <?= strtoupper(substr($tenant['company_name'], 0, 2)) ?>
                            </div>
                        </div>

                        <h3 class="profile-username text-center"><?= htmlspecialchars($tenant['company_name']) ?></h3>

                        <p class="text-muted text-center">
                            <span class="badge badge-<?= $tenant['status'] === 'active' ? 'success' : ($tenant['status'] === 'suspended' ? 'warning' : 'danger') ?>">
                                <?= ucfirst($tenant['status']) ?>
                            </span>
                        </p>

                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b>Total Revenue</b> <a class="float-right">$<?= number_format($totalPaid, 2) ?></a>
                            </li>
                            <li class="list-group-item">
                                <b>Storage Used</b> 
                                <a class="float-right"><?= number_format($tenant['storage_used'] / 1024, 2) ?> GB</a>
                            </li>
                            <li class="list-group-item">
                                <b>Member Since</b> 
                                <a class="float-right"><?= date('M Y', strtotime($tenant['created_at'])) ?></a>
                            </li>
                        </ul>

                        <div class="row">
                            <div class="col-6">
                                <?php if ($tenant['status'] === 'active'): ?>
                                    <button class="btn btn-warning btn-block" onclick="suspendCustomer()">
                                        <i class="fas fa-pause"></i> Suspend
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-success btn-block" onclick="reactivateCustomer()">
                                        <i class="fas fa-play"></i> Reactivate
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="col-6">
                                <a href="<?= htmlspecialchars($tenant['subdomain']) ?>.localhost" target="_blank" class="btn btn-primary btn-block">
                                    <i class="fas fa-external-link-alt"></i> Visit Site
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Contact Information</h3>
                    </div>
                    <div class="card-body">
                        <strong><i class="fas fa-user mr-1"></i> Admin</strong>
                        <p class="text-muted">
                            <?= htmlspecialchars($tenant['admin_first_name'] . ' ' . $tenant['admin_last_name']) ?>
                        </p>

                        <strong><i class="fas fa-envelope mr-1"></i> Email</strong>
                        <p class="text-muted"><?= htmlspecialchars($tenant['admin_email']) ?></p>

                        <strong><i class="fas fa-globe mr-1"></i> Subdomain</strong>
                        <p class="text-muted"><?= htmlspecialchars($tenant['subdomain']) ?></p>

                        <?php if ($tenant['custom_domain']): ?>
                            <strong><i class="fas fa-link mr-1"></i> Custom Domain</strong>
                            <p class="text-muted"><?= htmlspecialchars($tenant['custom_domain']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header p-2">
                        <ul class="nav nav-pills">
                            <li class="nav-item"><a class="nav-link active" href="#subscription" data-toggle="tab">Subscription</a></li>
                            <li class="nav-item"><a class="nav-link" href="#payments" data-toggle="tab">Payments</a></li>
                            <li class="nav-item"><a class="nav-link" href="#storage" data-toggle="tab">Storage</a></li>
                            <li class="nav-item"><a class="nav-link" href="#activity" data-toggle="tab">Activity</a></li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content">
                            
                            <!-- Subscription Tab -->
                            <div class="active tab-pane" id="subscription">
                                <?php if ($tenant['subscription_plan']): ?>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5>Current Plan: <?= htmlspecialchars(ucfirst($tenant['subscription_plan'])) ?></h5>
                                            <p class="text-muted">
                                                <?php 
                                                $planPrices = ['basic' => 29, 'professional' => 99, 'enterprise' => 299];
                                                $price = $planPrices[$tenant['subscription_plan']] ?? 0;
                                                echo '$' . number_format($price, 2) . '/month';
                                                ?>
                                            </p>
                                            
                                            <dl class="row">
                                                <dt class="col-sm-4">Status:</dt>
                                                <dd class="col-sm-8">
                                                    <span class="badge badge-<?= $tenant['subscription_status'] === 'active' ? 'success' : ($tenant['subscription_status'] === 'trialing' ? 'info' : 'warning') ?>">
                                                        <?= ucfirst($tenant['subscription_status']) ?>
                                                    </span>
                                                </dd>
                                                
                                                <?php if ($tenant['current_period_start']): ?>
                                                <dt class="col-sm-4">Current Period:</dt>
                                                <dd class="col-sm-8">
                                                    <?= date('M j, Y', strtotime($tenant['current_period_start'])) ?> - 
                                                    <?= date('M j, Y', strtotime($tenant['current_period_end'])) ?>
                                                </dd>
                                                
                                                <dt class="col-sm-4">Subscribed:</dt>
                                                <dd class="col-sm-8"><?= date('M j, Y', strtotime($tenant['subscription_created'])) ?></dd>
                                                <?php endif; ?>
                                            </dl>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Plan Features</h6>
                                            <ul class="list-unstyled">
                                                <li><i class="fas fa-check text-success"></i> <?= $tenant['storage_limit'] ?> GB Storage</li>
                                                <li><i class="fas fa-check text-success"></i> Unlimited Articles</li>
                                                <li><i class="fas fa-check text-success"></i> Email Support</li>
                                                <li><i class="fas fa-check text-success"></i> Custom Branding</li>
                                            </ul>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <h5><i class="icon fas fa-exclamation-triangle"></i> No Active Subscription</h5>
                                        This customer does not have an active subscription plan.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Payments Tab -->
                            <div class="tab-pane" id="payments">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Plan</th>
                                                <th>Gateway</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($payments as $payment): ?>
                                                <tr>
                                                    <td><?= date('M j, Y', strtotime($payment['created_at'])) ?></td>
                                                    <td>$<?= number_format($payment['amount'], 2) ?></td>
                                                    <td><?= htmlspecialchars($payment['plan_name'] ?? 'N/A') ?></td>
                                                    <td>
                                                        <span class="badge badge-info"><?= ucfirst($payment['gateway_name']) ?></span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusClasses = [
                                                            'completed' => 'success',
                                                            'failed' => 'danger',
                                                            'pending' => 'warning',
                                                            'refunded' => 'info'
                                                        ];
                                                        $statusClass = $statusClasses[$payment['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge badge-<?= $statusClass ?>">
                                                            <?= ucfirst($payment['status']) ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Storage Tab -->
                            <div class="tab-pane" id="storage">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Storage Usage</h6>
                                        <div class="progress mb-3" style="height: 30px;">
                                            <?php
                                            $progressClass = 'bg-success';
                                            if ($storageUsagePercent > 80) $progressClass = 'bg-danger';
                                            elseif ($storageUsagePercent > 60) $progressClass = 'bg-warning';
                                            ?>
                                            <div class="progress-bar <?= $progressClass ?>" 
                                                 style="width: <?= $storageUsagePercent ?>%">
                                                <?= $storageUsagePercent ?>%
                                            </div>
                                        </div>
                                        
                                        <dl class="row">
                                            <dt class="col-sm-4">Used:</dt>
                                            <dd class="col-sm-8"><?= number_format($tenant['storage_used'] / 1024, 2) ?> GB</dd>
                                            
                                            <dt class="col-sm-4">Limit:</dt>
                                            <dd class="col-sm-8"><?= number_format($tenant['storage_limit'], 0) ?> GB</dd>
                                            
                                            <dt class="col-sm-4">Available:</dt>
                                            <dd class="col-sm-8"><?= number_format($tenant['storage_limit'] - ($tenant['storage_used'] / 1024), 2) ?> GB</dd>
                                        </dl>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Storage Breakdown</h6>
                                        <ul class="list-unstyled">
                                            <li><i class="fas fa-images text-primary"></i> Images: ~60% of usage</li>
                                            <li><i class="fas fa-file-pdf text-danger"></i> Documents: ~25% of usage</li>
                                            <li><i class="fas fa-database text-info"></i> Database: ~15% of usage</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Activity Tab -->
                            <div class="tab-pane" id="activity">
                                <div class="timeline">
                                    <?php foreach ($activities as $activity): ?>
                                        <div class="time-label">
                                            <span class="bg-blue"><?= date('M j, Y', strtotime($activity['created_at'])) ?></span>
                                        </div>
                                        <div>
                                            <i class="fas fa-user bg-green"></i>
                                            <div class="timeline-item">
                                                <span class="time">
                                                    <i class="fas fa-clock"></i> <?= date('H:i', strtotime($activity['created_at'])) ?>
                                                </span>
                                                <h3 class="timeline-header">
                                                    <?= htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']) ?>
                                                    <?= ucfirst(str_replace('_', ' ', $activity['action'])) ?>
                                                </h3>
                                                <div class="timeline-body">
                                                    <?= htmlspecialchars($activity['details']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Dangerous Actions Card -->
                <div class="card card-danger collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-triangle"></i> Dangerous Actions
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Warning:</strong> These actions are irreversible and should be used with extreme caution.
                        </div>
                        
                        <div class="row">
                            <!-- Cancel Subscription -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-warning">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-ban"></i> Cancel Subscription
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>What this does:</strong></p>
                                        <ul>
                                            <li>Stops future billing</li>
                                            <li>Keeps tenant data intact</li>
                                            <li>Can be immediate or at period end</li>
                                            <li>Tenant can be reactivated later</li>
                                        </ul>
                                        
                                        <button class="btn btn-warning btn-block" onclick="showCancelSubscriptionModal()">
                                            <i class="fas fa-ban"></i> Cancel Subscription
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Delete Tenant -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-danger">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-trash"></i> Delete Tenant
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>What this does:</strong></p>
                                        <ul>
                                            <li><strong>Permanently deletes all data</strong></li>
                                            <li>Removes tenant database</li>
                                            <li>Deletes all uploaded files</li>
                                            <li><strong>Cannot be undone!</strong></li>
                                        </ul>
                                        
                                        <button class="btn btn-danger btn-block" onclick="showDeleteTenantModal()">
                                            <i class="fas fa-trash"></i> Permanently Delete Tenant
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- Cancel Subscription Modal -->
<div class="modal fade" id="cancelSubscriptionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fas fa-ban"></i> Cancel Subscription
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Confirm Subscription Cancellation</strong>
                    <p class="mb-0">You are about to cancel the subscription for <strong><?= htmlspecialchars($tenant['company_name']) ?></strong>.</p>
                </div>
                
                <form id="cancelSubscriptionForm">
                    <input type="hidden" name="tenant_id" value="<?= $tenantId ?>">
                    <input type="hidden" name="action" value="cancel_subscription">
                    
                    <div class="form-group">
                        <label>Cancellation Type:</label>
                        <div class="custom-control custom-radio">
                            <input type="radio" id="cancelEndOfPeriod" name="immediate" value="false" class="custom-control-input" checked>
                            <label class="custom-control-label" for="cancelEndOfPeriod">
                                <strong>Cancel at End of Period</strong>
                                <br><small class="text-muted">Tenant keeps access until current period ends</small>
                            </label>
                        </div>
                        <div class="custom-control custom-radio mt-2">
                            <input type="radio" id="cancelImmediate" name="immediate" value="true" class="custom-control-input">
                            <label class="custom-control-label" for="cancelImmediate">
                                <strong>Cancel Immediately</strong>
                                <br><small class="text-muted">Tenant access suspended right away</small>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="cancellationReason">Reason for Cancellation (optional):</label>
                        <textarea class="form-control" id="cancellationReason" name="reason" rows="3" placeholder="e.g., Customer request, non-payment, etc."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="btn btn-warning" onclick="confirmCancelSubscription()">
                    <i class="fas fa-ban"></i> Confirm Cancellation
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Tenant Modal -->
<div class="modal fade" id="deleteTenantModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white">
                    <i class="fas fa-exclamation-triangle"></i> DANGER: Permanent Deletion
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <h5><i class="fas fa-exclamation-triangle"></i> WARNING: This action cannot be undone!</h5>
                    <p class="mb-0">You are about to <strong>permanently delete</strong> all data for <strong><?= htmlspecialchars($tenant['company_name']) ?></strong>.</p>
                </div>
                
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>The following will be permanently deleted:</h6>
                        <ul>
                            <li><i class="fas fa-check text-danger"></i> Tenant database (epaper_tenant_<?= $tenantId ?>)</li>
                            <li><i class="fas fa-check text-danger"></i> All uploaded files and editions</li>
                            <li><i class="fas fa-check text-danger"></i> User accounts and permissions</li>
                            <li><i class="fas fa-check text-danger"></i> Subscription and billing records</li>
                            <li><i class="fas fa-check text-danger"></i> All configuration and settings</li>
                        </ul>
                    </div>
                </div>
                
                <form id="deleteTenantForm" class="mt-3">
                    <input type="hidden" name="tenant_id" value="<?= $tenantId ?>">
                    <input type="hidden" name="action" value="delete_tenant">
                    
                    <div class="form-group">
                        <label><strong>Type "DELETE" to confirm:</strong></label>
                        <input type="text" class="form-control" id="deleteConfirmText" name="confirm_text" 
                               placeholder="Type DELETE in capital letters" autocomplete="off" required>
                        <small class="form-text text-muted">You must type DELETE exactly as shown to proceed.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDeleteTenant()" disabled>
                    <i class="fas fa-trash"></i> Permanently Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function suspendCustomer() {
    if (confirm('Are you sure you want to suspend <?= addslashes($tenant['company_name']) ?>?')) {
        window.location.href = 'customer_management.php?action=suspend&id=<?= $tenant['id'] ?>';
    }
}

function reactivateCustomer() {
    // Use the API endpoint
    if (confirm('Are you sure you want to reactivate <?= addslashes($tenant['company_name']) ?>?')) {
        $.ajax({
            url: '../controllers/tenant_actions.php',
            method: 'POST',
            data: {
                action: 'reactivate_tenant',
                tenant_id: <?= $tenant['id'] ?>
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        confirmButtonColor: '#28a745'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message,
                        confirmButtonColor: '#dc3545'
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to reactivate tenant. Please try again.',
                    confirmButtonColor: '#dc3545'
                });
            }
        });
    }
}

function showCancelSubscriptionModal() {
    $('#cancelSubscriptionModal').modal('show');
}

function showDeleteTenantModal() {
    $('#deleteTenantModal').modal('show');
}

// Enable delete button only when confirmation text is correct
$('#deleteConfirmText').on('input', function() {
    const confirmText = $(this).val().trim();
    $('#confirmDeleteBtn').prop('disabled', confirmText !== 'DELETE');
});

function confirmCancelSubscription() {
    const formData = $('#cancelSubscriptionForm').serialize();
    
    // Show loading
    Swal.fire({
        title: 'Processing...',
        text: 'Cancelling subscription',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: '../controllers/tenant_actions.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            $('#cancelSubscriptionModal').modal('hide');
            
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Subscription Cancelled',
                    text: response.message,
                    confirmButtonColor: '#28a745'
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Cancellation Failed',
                    text: response.message,
                    confirmButtonColor: '#dc3545'
                });
            }
        },
        error: function(xhr) {
            $('#cancelSubscriptionModal').modal('hide');
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while cancelling the subscription. Please try again.',
                confirmButtonColor: '#dc3545'
            });
        }
    });
}

function confirmDeleteTenant() {
    const confirmText = $('#deleteConfirmText').val().trim();
    
    if (confirmText !== 'DELETE') {
        Swal.fire({
            icon: 'error',
            title: 'Invalid Confirmation',
            text: 'You must type "DELETE" exactly to proceed.',
            confirmButtonColor: '#dc3545'
        });
        return;
    }
    
    const formData = $('#deleteTenantForm').serialize();
    
    // Show loading
    Swal.fire({
        title: 'Deleting Tenant...',
        text: 'This may take a few moments. Please do not close this window.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: '../controllers/tenant_actions.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            $('#deleteTenantModal').modal('hide');
            
            if (response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Tenant Deleted',
                    html: '<p>' + response.message + '</p><p class="text-muted">Redirecting to customer list...</p>',
                    confirmButtonColor: '#28a745',
                    timer: 3000,
                    timerProgressBar: true
                }).then(() => {
                    window.location.href = 'index.php';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Deletion Failed',
                    text: response.message,
                    confirmButtonColor: '#dc3545'
                });
            }
        },
        error: function(xhr) {
            $('#deleteTenantModal').modal('hide');
            let errorMsg = 'An error occurred while deleting the tenant.';
            
            try {
                const response = JSON.parse(xhr.responseText);
                errorMsg = response.message || errorMsg;
            } catch(e) {}
            
            Swal.fire({
                icon: 'error',
                title: 'Deletion Error',
                text: errorMsg,
                confirmButtonColor: '#dc3545'
            });
        }
    });
}
</script>

</section>
<!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once '../includes/footer.php'; ?>