<?php
/**
 * Tenant Subscription Management - Plan Upgrade/Downgrade Interface
 * Located in each tenant's admin panel
 */

// Include tenant configuration
require_once '../config.php';
require_once '../../../shared/classes/TenantManager.php';
require_once '../../../shared/classes/SubscriptionPlanManager.php';
require_once '../../../shared/classes/PaymentGatewayManager.php';
require_once '../../../shared/classes/EmailService.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: login.php');
    exit;
}

$tenantManager = new TenantManager();
$planManager = new SubscriptionPlanManager();
$emailService = new EmailService();

// Initialize payment manager with default gateway (can be changed per transaction)
$paymentManager = new PaymentGatewayManager('stripe');

// Get current tenant subdomain from config or derive from URL
$tenantSubdomain = defined('TENANT_SUBDOMAIN') ? constant('TENANT_SUBDOMAIN') : 
    (isset($_SERVER['HTTP_HOST']) ? explode('.', $_SERVER['HTTP_HOST'])[0] : 'demo');

// Get current tenant info
$currentTenant = $tenantManager->getTenantBySubdomain($tenantSubdomain);
if (!$currentTenant) {
    die('Tenant not found');
}

// Get current subscription
$currentSubscription = $planManager->getCurrentSubscription($currentTenant['id']);
$availablePlans = $planManager->getActivePlans();

// Handle plan change request
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {
            case 'change_plan':
                $newPlanCode = $_POST['new_plan_code'];
                $paymentGateway = $_POST['payment_gateway'] ?? 'stripe';
                
                $result = handlePlanChange($currentTenant, $currentSubscription, $newPlanCode, $paymentGateway);
                
                if ($result['success']) {
                    $message = $result['message'];
                    $messageType = 'success';
                    
                    // Refresh subscription data
                    $currentSubscription = $planManager->getCurrentSubscription($currentTenant['id']);
                } else {
                    $message = $result['message'];
                    $messageType = 'error';
                }
                break;
                
            case 'cancel_subscription':
                $result = cancelSubscription($currentTenant);
                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'error';
                break;
        }
    } catch (Exception $e) {
        $message = 'An error occurred: ' . $e->getMessage();
        $messageType = 'error';
    }
}

/**
 * Handle plan upgrade/downgrade
 */
function handlePlanChange($tenant, $currentSub, $newPlanCode, $gateway) {
    global $planManager, $paymentManager, $emailService;
    
    // Get new plan details
    $newPlan = $planManager->getPlanByCode($newPlanCode);
    if (!$newPlan) {
        return ['success' => false, 'message' => 'Invalid plan selected'];
    }
    
    // Get current plan
    $currentPlan = $planManager->getPlanByCode($currentSub['plan_code']);
    
    // Calculate price difference for upgrades
    $priceDifference = $newPlan['price'] - $currentPlan['price'];
    $isUpgrade = $priceDifference > 0;
    $isDowngrade = $priceDifference < 0;
    
    if ($isUpgrade && $priceDifference > 0) {
        // Process immediate payment for upgrade
        $paymentData = [
            'amount' => $priceDifference,
            'currency' => 'USD',
            'description' => "Plan upgrade from {$currentPlan['name']} to {$newPlan['name']}",
            'tenant_id' => $tenant['id'],
            'plan_code' => $newPlanCode
        ];
        
        // Create a payment method ID (in real implementation, this would come from frontend)
        $paymentMethodId = 'pm_' . uniqid();
        
        $paymentResult = $paymentManager->processPayment(
            $gateway, 
            $tenant['id'], 
            $newPlan['id'], 
            $paymentMethodId, 
            $priceDifference
        );
        
        if (!$paymentResult['success']) {
            return ['success' => false, 'message' => 'Payment failed: ' . $paymentResult['message']];
        }
    }
    
    // Update subscription
    $updateResult = $planManager->updateSubscriptionPlan(
        $tenant['id'], 
        $newPlanCode, 
        $isDowngrade ? 'end_of_cycle' : 'immediate'
    );
    
    if ($updateResult['success']) {
        // Update tenant storage limit if immediate change
        if (!$isDowngrade) {
            $storageUpdateResult = updateTenantStorageLimit($tenant['id'], $newPlan['storage_limit']);
            if (!$storageUpdateResult['success']) {
                error_log("Failed to update storage limit: " . $storageUpdateResult['message']);
            }
        }
        
        // Send confirmation email
        try {
            $emailService->sendPlanChangeConfirmation(
                $tenant,
                $currentPlan,
                $newPlan,
                $isDowngrade ? $currentSub['expires_at'] : date('Y-m-d H:i:s')
            );
        } catch (Exception $e) {
            error_log("Failed to send plan change email: " . $e->getMessage());
        }
        
        $changeType = $isUpgrade ? 'upgraded' : ($isDowngrade ? 'downgraded' : 'changed');
        $effectiveText = $isDowngrade ? ' (effective at the end of current billing cycle)' : '';
        
        return [
            'success' => true, 
            'message' => "Plan successfully {$changeType} to {$newPlan['name']}{$effectiveText}"
        ];
    } else {
        return ['success' => false, 'message' => $updateResult['message']];
    }
}

/**
 * Cancel subscription
 */
function cancelSubscription($tenant) {
    global $planManager;
    
    $result = $planManager->cancelSubscription($tenant['id']);
    
    if ($result['success']) {
        return [
            'success' => true,
            'message' => 'Subscription cancelled. Access will continue until the end of your billing period.'
        ];
    } else {
        return ['success' => false, 'message' => $result['message']];
    }
}

/**
 * Update tenant storage limit
 */
function updateTenantStorageLimit($tenantId, $newLimit) {
    global $tenantManager;
    
    // Use StorageExpansionManager for safe storage expansion
    require_once '../../../shared/classes/StorageExpansionManager.php';
    $storageManager = new StorageExpansionManager();
    
    return $storageManager->expandTenantStorage($tenantId, $newLimit);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management - <?php echo htmlspecialchars($currentTenant['company_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .plan-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .plan-card.current-plan {
            border-color: #28a745;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .plan-card.recommended {
            border-color: #007bff;
            position: relative;
        }
        .plan-card.recommended::before {
            content: 'Recommended';
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            background: #007bff;
            color: white;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .storage-bar {
            height: 10px;
            border-radius: 5px;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-light">
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-4">
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-credit-card"></i> Subscription Plans</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($availablePlans as $plan): 
                                $isCurrent = $currentSubscription && $currentSubscription['plan_code'] === $plan['plan_code'];
                                $isRecommended = $plan['is_popular'];
                                $storageGB = round($plan['storage_limit'] / (1024*1024*1024), 1);
                            ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card plan-card h-100 <?php echo $isCurrent ? 'current-plan' : ''; ?> <?php echo $isRecommended ? 'recommended' : ''; ?>">
                                    <div class="card-header text-center">
                                        <h6 class="card-title"><?php echo htmlspecialchars($plan['name']); ?></h6>
                                        <div class="h4 text-primary">
                                            $<?php echo number_format($plan['price'], 2); ?>
                                            <small class="text-muted">/<?php echo $plan['billing_cycle']; ?></small>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-unstyled">
                                            <li><i class="fas fa-hdd text-success"></i> <?php echo $storageGB; ?>GB Storage</li>
                                            <li><i class="fas fa-users text-info"></i> <?php echo $plan['max_users']; ?> Users</li>
                                            <li><i class="fas fa-newspaper text-warning"></i> <?php echo $plan['max_editions']; ?> Editions</li>
                                            <?php if ($plan['features']): ?>
                                                <?php foreach (json_decode($plan['features'], true) as $feature): ?>
                                                <li><i class="fas fa-check text-success"></i> <?php echo htmlspecialchars($feature); ?></li>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                    <div class="card-footer text-center">
                                        <?php if ($isCurrent): ?>
                                            <span class="badge bg-success">Current Plan</span>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-primary btn-sm" 
                                                    onclick="showPlanChangeModal('<?php echo $plan['plan_code']; ?>', '<?php echo htmlspecialchars($plan['name']); ?>', <?php echo $plan['price']; ?>)">
                                                <?php echo $plan['price'] > $currentSubscription['plan_price'] ? 'Upgrade' : 'Downgrade'; ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Current Subscription Info -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-info-circle"></i> Current Subscription</h6>
                    </div>
                    <div class="card-body">
                        <?php if ($currentSubscription): ?>
                            <p><strong>Plan:</strong> <?php echo htmlspecialchars($currentSubscription['plan_name']); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge bg-<?php echo $currentSubscription['status'] === 'active' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($currentSubscription['status']); ?>
                                </span>
                            </p>
                            <p><strong>Next Billing:</strong> <?php echo date('M j, Y', strtotime($currentSubscription['expires_at'])); ?></p>
                            <p><strong>Monthly Cost:</strong> $<?php echo number_format($currentSubscription['plan_price'], 2); ?></p>
                        <?php else: ?>
                            <p class="text-muted">No active subscription found.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Storage Usage -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-hdd"></i> Storage Usage</h6>
                    </div>
                    <div class="card-body">
                        <?php 
                        $storageData = $tenantManager->getTenantStorageUsage($currentTenant['id']);
                        $storageUsed = $storageData['total_size'] ?? 0;
                        $storageLimit = $currentTenant['storage_limit'];
                        $usagePercent = $storageLimit > 0 ? ($storageUsed / $storageLimit) * 100 : 0;
                        $usedGB = round($storageUsed / (1024*1024*1024), 2);
                        $limitGB = round($storageLimit / (1024*1024*1024), 1);
                        ?>
                        <p><strong>Used:</strong> <?php echo $usedGB; ?>GB of <?php echo $limitGB; ?>GB</p>
                        <div class="storage-bar bg-light">
                            <div class="bg-<?php echo $usagePercent > 90 ? 'danger' : ($usagePercent > 75 ? 'warning' : 'success'); ?>" 
                                 style="width: <?php echo min(100, $usagePercent); ?>%; height: 100%;"></div>
                        </div>
                        <small class="text-muted"><?php echo round($usagePercent, 1); ?>% used</small>
                        
                        <?php if ($usagePercent > 90): ?>
                        <div class="alert alert-warning mt-2 mb-0">
                            <small><i class="fas fa-exclamation-triangle"></i> Storage almost full. Consider upgrading your plan.</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-cogs"></i> Actions</h6>
                    </div>
                    <div class="card-body">
                        <button type="button" class="btn btn-outline-danger btn-sm w-100 mb-2" 
                                onclick="showCancelModal()">
                            <i class="fas fa-times"></i> Cancel Subscription
                        </button>
                        <a href="billing_history.php" class="btn btn-outline-secondary btn-sm w-100">
                            <i class="fas fa-history"></i> Billing History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Plan Change Modal -->
    <div class="modal fade" id="planChangeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Change Subscription Plan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="change_plan">
                        <input type="hidden" name="new_plan_code" id="modal_plan_code">
                        
                        <p id="plan_change_description"></p>
                        
                        <div class="mb-3">
                            <label for="payment_gateway" class="form-label">Payment Method</label>
                            <select name="payment_gateway" id="payment_gateway" class="form-select" required>
                                <option value="stripe">Credit Card (Stripe)</option>
                                <option value="paypal">PayPal</option>
                                <option value="razorpay">Razorpay</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <small><i class="fas fa-info-circle"></i> 
                            Upgrades take effect immediately. Downgrades take effect at the end of your current billing cycle.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="confirm_change_btn">Confirm Change</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Cancel Subscription Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Cancel Subscription</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="cancel_subscription">
                        <p>Are you sure you want to cancel your subscription?</p>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Your account will remain active until the end of your current billing period.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Subscription</button>
                        <button type="submit" class="btn btn-danger">Yes, Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showPlanChangeModal(planCode, planName, planPrice) {
            const currentPrice = <?php echo $currentSubscription['plan_price'] ?? 0; ?>;
            const priceDiff = planPrice - currentPrice;
            const isUpgrade = priceDiff > 0;
            
            document.getElementById('modal_plan_code').value = planCode;
            
            let description = `Change to ${planName} plan`;
            if (isUpgrade) {
                description += ` (additional $${priceDiff.toFixed(2)}/month)`;
            } else if (priceDiff < 0) {
                description += ` (save $${Math.abs(priceDiff).toFixed(2)}/month)`;
            }
            
            document.getElementById('plan_change_description').textContent = description;
            document.getElementById('confirm_change_btn').textContent = isUpgrade ? 'Upgrade Plan' : 'Downgrade Plan';
            
            new bootstrap.Modal(document.getElementById('planChangeModal')).show();
        }
        
        function showCancelModal() {
            new bootstrap.Modal(document.getElementById('cancelModal')).show();
        }
    </script>
</body>
</html>