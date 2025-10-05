<?php
/**
 * Automated Renewal System
 * Handles subscription renewals, failed payments, and billing cycles
 */

require_once 'PaymentGatewayManager.php';
require_once 'PlanActivationManager.php';

class AutomatedRenewalSystem {
    private $pdo;
    private $paymentManager;
    private $planActivationManager;
    private $config;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->paymentManager = new PaymentGatewayManager($pdo);
        $this->planActivationManager = new PlanActivationManager($pdo);
        $this->config = $this->loadConfig();
    }
    
    /**
     * Process all pending renewals (run via cron daily)
     */
    public function processRenewals() {
        try {
            $renewalsProcessed = 0;
            $errors = [];
            
            // Get subscriptions due for renewal
            $dueSubscriptions = $this->getSubscriptionsDueForRenewal();
            
            foreach ($dueSubscriptions as $subscription) {
                try {
                    $result = $this->processSubscriptionRenewal($subscription);
                    if ($result['status'] === 'success') {
                        $renewalsProcessed++;
                    }
                } catch (Exception $e) {
                    $errors[] = [
                        'subscription_id' => $subscription['id'],
                        'tenant_id' => $subscription['tenant_id'],
                        'error' => $e->getMessage()
                    ];
                    error_log("Renewal failed for subscription {$subscription['id']}: " . $e->getMessage());
                }
            }
            
            // Process failed payment retries
            $retriesProcessed = $this->processFailedPaymentRetries();
            
            // Update subscription statuses
            $this->updateExpiredSubscriptions();
            
            return [
                'renewals_processed' => $renewalsProcessed,
                'retries_processed' => $retriesProcessed,
                'errors' => $errors,
                'total_due' => count($dueSubscriptions)
            ];
            
        } catch (Exception $e) {
            error_log("Error processing renewals: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process individual subscription renewal
     */
    private function processSubscriptionRenewal($subscription) {
        try {
            $this->pdo->beginTransaction();
            
            // Get plan details
            $plan = $this->getPlan($subscription['plan_id']);
            if (!$plan) {
                throw new Exception("Plan not found: {$subscription['plan_id']}");
            }
            
            // Get tenant details
            $tenant = $this->getTenant($subscription['tenant_id']);
            if (!$tenant) {
                throw new Exception("Tenant not found: {$subscription['tenant_id']}");
            }
            
            // Check if auto-renewal is enabled
            if (!$subscription['auto_renew']) {
                $this->handleManualRenewalRequired($subscription);
                $this->pdo->commit();
                return ['status' => 'manual_renewal_required'];
            }
            
            // Create renewal transaction
            $transactionId = $this->createRenewalTransaction($subscription, $plan);
            
            // Process payment through gateway
            $gateway = $subscription['gateway_name'];
            $paymentResult = $this->processRenewalPayment($gateway, $subscription, $plan, $transactionId);
            
            if ($paymentResult['status'] === 'success') {
                // Update subscription billing cycle
                $this->updateSubscriptionBillingCycle($subscription['id'], $plan);
                
                // Create new billing cycle
                $this->createBillingCycle($subscription, $plan, $transactionId);
                
                // Update transaction status
                $this->updateTransactionStatus($transactionId, 'completed', $paymentResult);
                
                // Send renewal success notification
                $this->sendRenewalSuccessNotification($tenant, $plan);
                
                $this->pdo->commit();
                
                return [
                    'status' => 'success',
                    'transaction_id' => $transactionId,
                    'amount' => $plan['price']
                ];
                
            } else {
                // Handle payment failure
                $this->handleRenewalPaymentFailure($subscription, $transactionId, $paymentResult);
                $this->pdo->commit();
                
                return [
                    'status' => 'failed',
                    'transaction_id' => $transactionId,
                    'error' => $paymentResult['error'] ?? 'Payment failed'
                ];
            }
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    /**
     * Process failed payment retries
     */
    private function processFailedPaymentRetries() {
        $retriesProcessed = 0;
        
        // Get failed transactions eligible for retry
        $failedTransactions = $this->getFailedTransactionsForRetry();
        
        foreach ($failedTransactions as $transaction) {
            try {
                $result = $this->retryFailedPayment($transaction);
                if ($result['status'] === 'success') {
                    $retriesProcessed++;
                }
            } catch (Exception $e) {
                error_log("Payment retry failed for transaction {$transaction['id']}: " . $e->getMessage());
            }
        }
        
        return $retriesProcessed;
    }
    
    /**
     * Retry a failed payment
     */
    private function retryFailedPayment($transaction) {
        try {
            $this->pdo->beginTransaction();
            
            // Get subscription and plan
            $subscription = $this->getSubscription($transaction['subscription_id']);
            $plan = $this->getPlan($transaction['plan_id']);
            
            if (!$subscription || !$plan) {
                throw new Exception("Subscription or plan not found for retry");
            }
            
            // Check retry limits
            $retryAttempts = $this->getRetryAttempts($transaction['id']);
            if ($retryAttempts >= $this->config['max_retry_attempts']) {
                $this->handleMaxRetriesReached($transaction, $subscription);
                $this->pdo->commit();
                return ['status' => 'max_retries_reached'];
            }
            
            // Attempt payment retry
            $gateway = $transaction['gateway_name'];
            $paymentResult = $this->processRenewalPayment($gateway, $subscription, $plan, $transaction['id']);
            
            // Update retry count
            $this->incrementRetryAttempts($transaction['id']);
            
            if ($paymentResult['status'] === 'success') {
                // Payment succeeded on retry
                $this->updateTransactionStatus($transaction['id'], 'completed', $paymentResult);
                $this->updateSubscriptionStatus($subscription['id'], 'active');
                
                // Reactivate plan
                $this->planActivationManager->reactivatePlan($subscription['tenant_id'], $transaction['id']);
                
                $this->pdo->commit();
                return ['status' => 'success'];
                
            } else {
                // Payment still failed
                $this->updateTransactionStatus($transaction['id'], 'failed', $paymentResult);
                
                // Schedule next retry or suspend if max retries reached
                if ($retryAttempts + 1 >= $this->config['max_retry_attempts']) {
                    $this->handleMaxRetriesReached($transaction, $subscription);
                } else {
                    $this->scheduleNextRetry($transaction['id']);
                }
                
                $this->pdo->commit();
                return ['status' => 'retry_failed'];
            }
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    /**
     * Update expired subscriptions
     */
    private function updateExpiredSubscriptions() {
        // Mark subscriptions as expired if past due date and max retries reached
        $stmt = $this->pdo->prepare("
            UPDATE tenant_subscriptions 
            SET status = 'expired' 
            WHERE status = 'past_due' 
            AND current_period_end < DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$this->config['grace_period_days']]);
        
        // Suspend expired tenants
        $expiredSubscriptions = $this->getExpiredSubscriptions();
        foreach ($expiredSubscriptions as $subscription) {
            try {
                $this->planActivationManager->suspendPlan($subscription['tenant_id'], 'subscription_expired');
            } catch (Exception $e) {
                error_log("Failed to suspend expired tenant {$subscription['tenant_id']}: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Send renewal reminders
     */
    public function sendRenewalReminders() {
        try {
            $remindersSent = 0;
            
            // Get subscriptions due for renewal in X days
            $upcomingRenewals = $this->getUpcomingRenewals($this->config['reminder_days']);
            
            foreach ($upcomingRenewals as $subscription) {
                try {
                    $this->sendRenewalReminderNotification($subscription);
                    $this->markReminderSent($subscription['id']);
                    $remindersSent++;
                } catch (Exception $e) {
                    error_log("Failed to send renewal reminder for subscription {$subscription['id']}: " . $e->getMessage());
                }
            }
            
            return $remindersSent;
            
        } catch (Exception $e) {
            error_log("Error sending renewal reminders: " . $e->getMessage());
            throw $e;
        }
    }
    
    // Helper methods
    private function loadConfig() {
        return [
            'max_retry_attempts' => 3,
            'retry_delay_days' => [1, 3, 7], // Days to wait between retries
            'grace_period_days' => 10,
            'reminder_days' => 7 // Send reminder 7 days before renewal
        ];
    }
    
    private function getSubscriptionsDueForRenewal() {
        $stmt = $this->pdo->prepare("
            SELECT ts.*, sp.price, sp.currency, sp.name as plan_name
            FROM tenant_subscriptions ts
            JOIN subscription_plans sp ON ts.plan_id = sp.id
            WHERE ts.status = 'active'
            AND ts.next_billing_date <= CURDATE()
            AND ts.auto_renew = 1
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getFailedTransactionsForRetry() {
        $stmt = $this->pdo->prepare("
            SELECT pt.*, ts.gateway_subscription_id
            FROM payment_transactions pt
            JOIN tenant_subscriptions ts ON pt.subscription_id = ts.id
            WHERE pt.status = 'failed'
            AND pt.transaction_type = 'renewal'
            AND pt.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND (pt.next_retry_at IS NULL OR pt.next_retry_at <= NOW())
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function createRenewalTransaction($subscription, $plan) {
        $stmt = $this->pdo->prepare("
            INSERT INTO payment_transactions 
            (tenant_id, subscription_id, plan_id, gateway_name, transaction_type, amount, currency, status)
            VALUES (?, ?, ?, ?, 'renewal', ?, ?, 'pending')
        ");
        
        $stmt->execute([
            $subscription['tenant_id'],
            $subscription['id'],
            $plan['id'],
            $subscription['gateway_name'],
            $plan['price'],
            $plan['currency'] ?? 'USD'
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    private function processRenewalPayment($gateway, $subscription, $plan, $transactionId) {
        try {
            // Use stored payment method for renewal
            $paymentMethodId = $subscription['payment_method'] ?? null;
            
            if (!$paymentMethodId) {
                return ['status' => 'failed', 'error' => 'No payment method on file'];
            }
            
            // Process payment through gateway
            $result = $this->paymentManager->processPayment(
                $gateway,
                $subscription['tenant_id'],
                $plan['id'],
                $paymentMethodId,
                $plan['price'],
                $plan['currency'] ?? 'USD'
            );
            
            return ['status' => 'success', 'result' => $result];
            
        } catch (Exception $e) {
            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }
    
    private function updateSubscriptionBillingCycle($subscriptionId, $plan) {
        $stmt = $this->pdo->prepare("
            UPDATE tenant_subscriptions 
            SET current_period_start = CURDATE(),
                current_period_end = DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
                next_billing_date = DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
                last_payment_date = CURDATE()
            WHERE id = ?
        ");
        $stmt->execute([$subscriptionId]);
    }
    
    private function createBillingCycle($subscription, $plan, $transactionId) {
        $stmt = $this->pdo->prepare("
            INSERT INTO billing_cycles 
            (tenant_id, subscription_id, cycle_start, cycle_end, plan_id, base_amount, total_amount, currency, status)
            VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), ?, ?, ?, ?, 'active')
        ");
        
        $stmt->execute([
            $subscription['tenant_id'],
            $subscription['id'],
            $plan['id'],
            $plan['price'],
            $plan['price'],
            $plan['currency'] ?? 'USD'
        ]);
    }
    
    private function updateTransactionStatus($transactionId, $status, $result = null) {
        $stmt = $this->pdo->prepare("
            UPDATE payment_transactions 
            SET status = ?, gateway_response = ?, processed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, json_encode($result), $transactionId]);
    }
    
    private function handleRenewalPaymentFailure($subscription, $transactionId, $paymentResult) {
        // Update subscription to past_due
        $this->updateSubscriptionStatus($subscription['id'], 'past_due');
        
        // Update transaction status
        $this->updateTransactionStatus($transactionId, 'failed', $paymentResult);
        
        // Schedule first retry
        $this->scheduleNextRetry($transactionId, 1);
        
        // Send payment failure notification
        $this->sendPaymentFailureNotification($subscription);
    }
    
    private function updateSubscriptionStatus($subscriptionId, $status) {
        $stmt = $this->pdo->prepare("UPDATE tenant_subscriptions SET status = ? WHERE id = ?");
        $stmt->execute([$status, $subscriptionId]);
    }
    
    private function scheduleNextRetry($transactionId, $retryNumber = null) {
        if ($retryNumber === null) {
            $retryNumber = $this->getRetryAttempts($transactionId) + 1;
        }
        
        $delayDays = $this->config['retry_delay_days'][$retryNumber - 1] ?? 7;
        $nextRetry = date('Y-m-d H:i:s', strtotime("+{$delayDays} days"));
        
        $stmt = $this->pdo->prepare("
            UPDATE payment_transactions 
            SET next_retry_at = ? 
            WHERE id = ?
        ");
        $stmt->execute([$nextRetry, $transactionId]);
    }
    
    private function getRetryAttempts($transactionId) {
        $stmt = $this->pdo->prepare("SELECT retry_attempts FROM payment_transactions WHERE id = ?");
        $stmt->execute([$transactionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['retry_attempts'] ?? 0;
    }
    
    private function incrementRetryAttempts($transactionId) {
        $stmt = $this->pdo->prepare("
            UPDATE payment_transactions 
            SET retry_attempts = COALESCE(retry_attempts, 0) + 1 
            WHERE id = ?
        ");
        $stmt->execute([$transactionId]);
    }
    
    private function handleMaxRetriesReached($transaction, $subscription) {
        // Update subscription status
        $this->updateSubscriptionStatus($subscription['id'], 'past_due');
        
        // Suspend plan
        $this->planActivationManager->suspendPlan($subscription['tenant_id'], 'payment_failed_max_retries');
        
        // Send final notice
        $this->sendMaxRetriesNotification($subscription);
    }
    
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
    
    private function getSubscription($subscriptionId) {
        $stmt = $this->pdo->prepare("SELECT * FROM tenant_subscriptions WHERE id = ?");
        $stmt->execute([$subscriptionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function getExpiredSubscriptions() {
        $stmt = $this->pdo->prepare("SELECT * FROM tenant_subscriptions WHERE status = 'expired'");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getUpcomingRenewals($reminderDays) {
        $stmt = $this->pdo->prepare("
            SELECT ts.*, t.email, t.name as tenant_name, sp.name as plan_name, sp.price
            FROM tenant_subscriptions ts
            JOIN tenants t ON ts.tenant_id = t.id
            JOIN subscription_plans sp ON ts.plan_id = sp.id
            WHERE ts.status = 'active'
            AND ts.next_billing_date = DATE_ADD(CURDATE(), INTERVAL ? DAY)
            AND ts.reminder_sent = 0
        ");
        $stmt->execute([$reminderDays]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function markReminderSent($subscriptionId) {
        $stmt = $this->pdo->prepare("UPDATE tenant_subscriptions SET reminder_sent = 1 WHERE id = ?");
        $stmt->execute([$subscriptionId]);
    }
    
    // Notification methods (to be implemented)
    private function sendRenewalSuccessNotification($tenant, $plan) {
        // TODO: Implement renewal success notifications
    }
    
    private function sendPaymentFailureNotification($subscription) {
        // TODO: Implement payment failure notifications
    }
    
    private function sendRenewalReminderNotification($subscription) {
        // TODO: Implement renewal reminder notifications
    }
    
    private function sendMaxRetriesNotification($subscription) {
        // TODO: Implement max retries notifications
    }
    
    private function handleManualRenewalRequired($subscription) {
        // TODO: Handle manual renewal process
    }
}