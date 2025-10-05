<?php
/**
 * Plan Activation Manager
 * Handles automatic plan activation upon successful payments
 */

class PlanActivationManager {
    private $pdo;
    private $storageManager;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        require_once __DIR__ . '/StorageManager.php';
        $this->storageManager = new StorageManager();
    }
    
    /**
     * Activate a plan for a tenant after successful payment
     */
    public function activatePlan($tenantId, $planId, $transactionId = null) {
        try {
            $this->pdo->beginTransaction();
            
            // Get plan details
            $plan = $this->getPlan($planId);
            if (!$plan) {
                throw new Exception("Plan not found: $planId");
            }
            
            // Get tenant details
            $tenant = $this->getTenant($tenantId);
            if (!$tenant) {
                throw new Exception("Tenant not found: $tenantId");
            }
            
            // Calculate activation dates
            $currentDate = date('Y-m-d');
            $activationData = $this->calculateActivationDates($plan, $currentDate);
            
            // Update tenant with new plan
            $this->updateTenantPlan($tenantId, $planId, $activationData);
            
            // Update storage limits
            $this->updateStorageLimits($tenantId, $plan['storage_limit']);
            
            // Create billing cycle
            $this->createBillingCycle($tenantId, $planId, $activationData, $transactionId);
            
            // Log activation
            $this->logPlanActivation($tenantId, $planId, $activationData, $transactionId);
            
            // Send activation notification
            $this->sendActivationNotification($tenant, $plan, $activationData);
            
            $this->pdo->commit();
            
            return [
                'status' => 'success',
                'tenant_id' => $tenantId,
                'plan_id' => $planId,
                'activation_date' => $activationData['start_date'],
                'expiry_date' => $activationData['end_date'],
                'trial_end' => $activationData['trial_end'] ?? null
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Plan activation failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process plan upgrade
     */
    public function upgradePlan($tenantId, $newPlanId, $transactionId = null) {
        try {
            $this->pdo->beginTransaction();
            
            // Get current subscription
            $currentSub = $this->getCurrentSubscription($tenantId);
            if (!$currentSub) {
                throw new Exception("No active subscription found for tenant: $tenantId");
            }
            
            // Get new plan
            $newPlan = $this->getPlan($newPlanId);
            if (!$newPlan) {
                throw new Exception("New plan not found: $newPlanId");
            }
            
            // Calculate proration if mid-cycle
            $prorationCredit = $this->calculateUpgradeProration($currentSub, $newPlan);
            
            // Update subscription
            $this->updateSubscriptionPlan($currentSub['id'], $newPlanId);
            
            // Update tenant storage limits immediately
            $this->updateStorageLimits($tenantId, $newPlan['storage_limit']);
            
            // Record plan change
            $this->recordPlanChange($tenantId, $currentSub['plan_id'], $newPlanId, 'upgrade', $prorationCredit, $transactionId);
            
            // Log upgrade
            $this->logPlanUpgrade($tenantId, $currentSub['plan_id'], $newPlanId, $prorationCredit);
            
            // Send upgrade notification
            $this->sendUpgradeNotification($tenantId, $newPlan);
            
            $this->pdo->commit();
            
            return [
                'status' => 'success',
                'tenant_id' => $tenantId,
                'old_plan_id' => $currentSub['plan_id'],
                'new_plan_id' => $newPlanId,
                'proration_credit' => $prorationCredit,
                'effective_immediately' => true
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Plan upgrade failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process plan downgrade
     */
    public function downgradePlan($tenantId, $newPlanId, $effectiveDate = null) {
        try {
            $this->pdo->beginTransaction();
            
            // Get current subscription
            $currentSub = $this->getCurrentSubscription($tenantId);
            if (!$currentSub) {
                throw new Exception("No active subscription found for tenant: $tenantId");
            }
            
            // Get new plan
            $newPlan = $this->getPlan($newPlanId);
            if (!$newPlan) {
                throw new Exception("New plan not found: $newPlanId");
            }
            
            // Check if storage usage exceeds new plan limits
            $storageUsageResult = $this->storageManager->calculateTenantStorageUsage($tenantId);
            $storageUsage = $storageUsageResult['total_size'];
            if ($storageUsage > $newPlan['storage_limit']) {
                throw new Exception("Cannot downgrade: Current storage usage ({$storageUsage} bytes) exceeds new plan limit ({$newPlan['storage_limit']} bytes)");
            }
            
            // Determine effective date (immediate or end of period)
            $effectiveDate = $effectiveDate ?: $currentSub['current_period_end'];
            $immediateDowngrade = $effectiveDate === date('Y-m-d');
            
            if ($immediateDowngrade) {
                // Immediate downgrade
                $this->updateSubscriptionPlan($currentSub['id'], $newPlanId);
                $this->updateStorageLimits($tenantId, $newPlan['storage_limit']);
            } else {
                // Schedule downgrade for period end
                $this->scheduleDowngrade($currentSub['id'], $newPlanId, $effectiveDate);
            }
            
            // Record plan change
            $this->recordPlanChange($tenantId, $currentSub['plan_id'], $newPlanId, 'downgrade', 0, null, $effectiveDate);
            
            // Log downgrade
            $this->logPlanDowngrade($tenantId, $currentSub['plan_id'], $newPlanId, $effectiveDate);
            
            // Send downgrade notification
            $this->sendDowngradeNotification($tenantId, $newPlan, $effectiveDate);
            
            $this->pdo->commit();
            
            return [
                'status' => 'success',
                'tenant_id' => $tenantId,
                'old_plan_id' => $currentSub['plan_id'],
                'new_plan_id' => $newPlanId,
                'effective_date' => $effectiveDate,
                'immediate' => $immediateDowngrade
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Plan downgrade failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Suspend plan (for failed payments)
     */
    public function suspendPlan($tenantId, $reason = 'payment_failed') {
        try {
            $this->pdo->beginTransaction();
            
            // Update subscription status
            $this->updateSubscriptionStatus($tenantId, 'suspended');
            
            // Update tenant status
            $stmt = $this->pdo->prepare("UPDATE tenants SET subscription_status = 'suspended' WHERE id = ?");
            $stmt->execute([$tenantId]);
            
            // Log suspension
            $this->logPlanSuspension($tenantId, $reason);
            
            // Send suspension notification
            $this->sendSuspensionNotification($tenantId, $reason);
            
            $this->pdo->commit();
            
            return ['status' => 'suspended', 'reason' => $reason];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Plan suspension failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Reactivate suspended plan
     */
    public function reactivatePlan($tenantId, $transactionId = null) {
        try {
            $this->pdo->beginTransaction();
            
            // Get subscription
            $subscription = $this->getCurrentSubscription($tenantId);
            if (!$subscription || $subscription['status'] !== 'suspended') {
                throw new Exception("No suspended subscription found for tenant: $tenantId");
            }
            
            // Update subscription status
            $this->updateSubscriptionStatus($tenantId, 'active');
            
            // Update tenant status
            $stmt = $this->pdo->prepare("UPDATE tenants SET subscription_status = 'active' WHERE id = ?");
            $stmt->execute([$tenantId]);
            
            // Update billing dates
            $this->updateBillingDates($subscription['id']);
            
            // Log reactivation
            $this->logPlanReactivation($tenantId, $transactionId);
            
            // Send reactivation notification
            $this->sendReactivationNotification($tenantId);
            
            $this->pdo->commit();
            
            return ['status' => 'reactivated', 'tenant_id' => $tenantId];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Plan reactivation failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process scheduled plan changes (run via cron)
     */
    public function processScheduledChanges() {
        try {
            // Get scheduled downgrades
            $stmt = $this->pdo->prepare("
                SELECT * FROM plan_changes 
                WHERE status = 'pending' 
                AND effective_date <= CURDATE()
                AND change_type = 'downgrade'
            ");
            $stmt->execute();
            $scheduledChanges = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($scheduledChanges as $change) {
                try {
                    $this->applyScheduledChange($change);
                } catch (Exception $e) {
                    error_log("Failed to apply scheduled change {$change['id']}: " . $e->getMessage());
                }
            }
            
            return count($scheduledChanges);
            
        } catch (Exception $e) {
            error_log("Error processing scheduled changes: " . $e->getMessage());
            throw $e;
        }
    }
    
    // Helper methods
    private function getPlan($planId) {
        $stmt = $this->pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
        $stmt->execute([$planId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getTenant($tenantId) {
        $stmt = $this->pdo->prepare("SELECT * FROM tenants WHERE id = ?");
        $stmt->execute([$tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getCurrentSubscription($tenantId) {
        $stmt = $this->pdo->prepare("SELECT * FROM tenant_subscriptions WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function calculateActivationDates($plan, $startDate) {
        $start = new DateTime($startDate);
        $trialDays = $plan['trial_days'] ?? 0;
        
        $data = [
            'start_date' => $startDate,
            'billing_cycle' => $plan['billing_cycle'] ?? 'monthly'
        ];
        
        if ($trialDays > 0) {
            $trialEnd = clone $start;
            $trialEnd->add(new DateInterval("P{$trialDays}D"));
            $data['trial_end'] = $trialEnd->format('Y-m-d');
            $data['end_date'] = $trialEnd->format('Y-m-d');
        } else {
            $end = clone $start;
            $end->add(new DateInterval('P1M')); // 1 month
            $data['end_date'] = $end->format('Y-m-d');
        }
        
        return $data;
    }
    
    private function updateTenantPlan($tenantId, $planId, $activationData) {
        $stmt = $this->pdo->prepare("
            UPDATE tenants 
            SET subscription_plan_id = ?, 
                subscription_status = 'active',
                subscription_start_date = ?,
                subscription_end_date = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $planId,
            $activationData['start_date'],
            $activationData['end_date'],
            $tenantId
        ]);
    }
    
    private function updateStorageLimits($tenantId, $storageLimit) {
        $stmt = $this->pdo->prepare("UPDATE tenants SET storage_limit = ? WHERE id = ?");
        $stmt->execute([$storageLimit, $tenantId]);
    }
    
    private function createBillingCycle($tenantId, $planId, $activationData, $transactionId) {
        $plan = $this->getPlan($planId);
        
        $stmt = $this->pdo->prepare("
            INSERT INTO billing_cycles 
            (tenant_id, subscription_id, cycle_start, cycle_end, plan_id, base_amount, total_amount, currency)
            VALUES (?, (SELECT id FROM tenant_subscriptions WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 1), ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $tenantId,
            $tenantId,
            $activationData['start_date'],
            $activationData['end_date'],
            $planId,
            $plan['price'],
            $plan['price'],
            $plan['currency'] ?? 'USD'
        ]);
    }
    
    private function calculateUpgradeProration($currentSub, $newPlan) {
        // Simple proration calculation
        // In production, this would be more sophisticated
        return 0.00;
    }
    
    private function updateSubscriptionPlan($subscriptionId, $newPlanId) {
        $stmt = $this->pdo->prepare("UPDATE tenant_subscriptions SET plan_id = ? WHERE id = ?");
        $stmt->execute([$newPlanId, $subscriptionId]);
    }
    
    private function recordPlanChange($tenantId, $fromPlanId, $toPlanId, $changeType, $prorationAmount = 0, $transactionId = null, $effectiveDate = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO plan_changes 
            (tenant_id, from_plan_id, to_plan_id, change_type, effective_date, proration_amount, transaction_id, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $effectiveDate = $effectiveDate ?: date('Y-m-d');
        $status = $effectiveDate === date('Y-m-d') ? 'applied' : 'pending';
        
        $stmt->execute([
            $tenantId,
            $fromPlanId,
            $toPlanId,
            $changeType,
            $effectiveDate,
            $prorationAmount,
            $transactionId,
            $status
        ]);
    }
    
    private function scheduleDowngrade($subscriptionId, $newPlanId, $effectiveDate) {
        $stmt = $this->pdo->prepare("
            UPDATE tenant_subscriptions 
            SET scheduled_plan_id = ?, scheduled_change_date = ? 
            WHERE id = ?
        ");
        $stmt->execute([$newPlanId, $effectiveDate, $subscriptionId]);
    }
    
    private function updateSubscriptionStatus($tenantId, $status) {
        $stmt = $this->pdo->prepare("UPDATE tenant_subscriptions SET status = ? WHERE tenant_id = ?");
        $stmt->execute([$status, $tenantId]);
    }
    
    private function updateBillingDates($subscriptionId) {
        $stmt = $this->pdo->prepare("
            UPDATE tenant_subscriptions 
            SET current_period_start = CURDATE(),
                current_period_end = DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
                next_billing_date = DATE_ADD(CURDATE(), INTERVAL 1 MONTH)
            WHERE id = ?
        ");
        $stmt->execute([$subscriptionId]);
    }
    
    private function applyScheduledChange($change) {
        $this->pdo->beginTransaction();
        
        try {
            // Apply the plan change
            $subscription = $this->getCurrentSubscription($change['tenant_id']);
            $this->updateSubscriptionPlan($subscription['id'], $change['to_plan_id']);
            
            // Update storage limits
            $newPlan = $this->getPlan($change['to_plan_id']);
            $this->updateStorageLimits($change['tenant_id'], $newPlan['storage_limit']);
            
            // Mark change as applied
            $stmt = $this->pdo->prepare("UPDATE plan_changes SET status = 'applied', applied_at = NOW() WHERE id = ?");
            $stmt->execute([$change['id']]);
            
            $this->pdo->commit();
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    // Logging methods
    private function logPlanActivation($tenantId, $planId, $activationData, $transactionId) {
        error_log("Plan activated: Tenant $tenantId, Plan $planId, Transaction $transactionId");
    }
    
    private function logPlanUpgrade($tenantId, $oldPlanId, $newPlanId, $prorationCredit) {
        error_log("Plan upgraded: Tenant $tenantId, $oldPlanId -> $newPlanId, Credit: $prorationCredit");
    }
    
    private function logPlanDowngrade($tenantId, $oldPlanId, $newPlanId, $effectiveDate) {
        error_log("Plan downgraded: Tenant $tenantId, $oldPlanId -> $newPlanId, Effective: $effectiveDate");
    }
    
    private function logPlanSuspension($tenantId, $reason) {
        error_log("Plan suspended: Tenant $tenantId, Reason: $reason");
    }
    
    private function logPlanReactivation($tenantId, $transactionId) {
        error_log("Plan reactivated: Tenant $tenantId, Transaction: $transactionId");
    }
    
    // Notification methods (to be implemented)
    private function sendActivationNotification($tenant, $plan, $activationData) {
        // TODO: Implement email/SMS notifications
    }
    
    private function sendUpgradeNotification($tenantId, $newPlan) {
        // TODO: Implement upgrade notifications
    }
    
    private function sendDowngradeNotification($tenantId, $newPlan, $effectiveDate) {
        // TODO: Implement downgrade notifications
    }
    
    private function sendSuspensionNotification($tenantId, $reason) {
        // TODO: Implement suspension notifications
    }
    
    private function sendReactivationNotification($tenantId) {
        // TODO: Implement reactivation notifications
    }
}