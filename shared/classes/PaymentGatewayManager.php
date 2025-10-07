<?php
/**
 * Payment Gateway Manager
 * Handles all payment gateway operations and routing
 */

// Require payment gateway implementations
require_once __DIR__ . '/PaymentGatewayInterface.php';
require_once __DIR__ . '/StripePaymentGateway.php';
require_once __DIR__ . '/PayPalPaymentGateway.php';
require_once __DIR__ . '/RazorpayPaymentGateway.php';

class PaymentGatewayManager {
    private $pdo;
    private $gateways = [];
    private $config;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadConfiguration();
        $this->initializeGateways();
    }
    
    /**
     * Load payment gateway configuration from database
     */
    private function loadConfiguration() {
        $stmt = $this->pdo->prepare("SELECT * FROM payment_gateways WHERE is_active = 1");
        $stmt->execute();
        $this->config = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Initialize available payment gateways
     */
    private function initializeGateways() {
        foreach ($this->config as $gatewayConfig) {
            switch ($gatewayConfig['gateway_name']) {
                case 'stripe':
                    $this->gateways['stripe'] = new StripePaymentGateway($gatewayConfig);
                    break;
                case 'paypal':
                    $this->gateways['paypal'] = new PayPalPaymentGateway($gatewayConfig);
                    break;
                case 'razorpay':
                    $this->gateways['razorpay'] = new RazorpayPaymentGateway($gatewayConfig);
                    break;
            }
        }
    }
    
    /**
     * Get available payment gateways for a specific currency/country
     */
    public function getAvailableGateways($currency = 'USD', $country = 'US') {
        $available = [];
        
        foreach ($this->config as $gateway) {
            $supportedCurrencies = json_decode($gateway['supported_currencies'], true) ?: [];
            $supportedCountries = json_decode($gateway['supported_countries'], true) ?: [];
            
            if (in_array($currency, $supportedCurrencies) && in_array($country, $supportedCountries)) {
                $available[] = [
                    'gateway_name' => $gateway['gateway_name'],
                    'display_name' => $gateway['display_name'],
                    'test_mode' => $gateway['test_mode']
                ];
            }
        }
        
        return $available;
    }
    
    /**
     * Create a subscription with the specified gateway
     */
    public function createSubscription($gatewayName, $tenantId, $planId, $paymentMethodId = null) {
        if (!isset($this->gateways[$gatewayName])) {
            throw new Exception("Gateway '$gatewayName' not available");
        }
        
        // Get plan details
        $plan = $this->getPlan($planId);
        if (!$plan) {
            throw new Exception("Plan not found");
        }
        
        // Get tenant details
        $tenant = $this->getTenant($tenantId);
        if (!$tenant) {
            throw new Exception("Tenant not found");
        }
        
        // Create subscription with gateway
        $gateway = $this->gateways[$gatewayName];
        $subscriptionData = $gateway->createSubscription($tenant, $plan, $paymentMethodId);
        
        // Save subscription to database
        return $this->saveSubscription($tenantId, $planId, $gatewayName, $subscriptionData);
    }
    
    /**
     * Process a one-time payment
     */
    public function processPayment($gatewayName, $tenantId, $planId, $paymentMethodId, $amount, $currency = 'USD') {
        if (!isset($this->gateways[$gatewayName])) {
            throw new Exception("Gateway '$gatewayName' not available");
        }
        
        $gateway = $this->gateways[$gatewayName];
        
        // Create transaction record
        $transactionId = $this->createTransaction($tenantId, $planId, $gatewayName, $amount, $currency, 'one_time');
        
        try {
            // Process payment with gateway
            $paymentResult = $gateway->processPayment($amount, $currency, $paymentMethodId);
            
            // Update transaction status
            $this->updateTransactionStatus($transactionId, 'completed', $paymentResult);
            
            // Activate plan if payment successful
            if ($paymentResult['status'] === 'succeeded') {
                $this->activatePlan($tenantId, $planId);
            }
            
            return $paymentResult;
            
        } catch (Exception $e) {
            $this->updateTransactionStatus($transactionId, 'failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
    
    /**
     * Handle plan upgrade/downgrade
     */
    public function changePlan($tenantId, $newPlanId, $changeType = 'upgrade') {
        // Get current subscription
        $currentSub = $this->getCurrentSubscription($tenantId);
        if (!$currentSub) {
            throw new Exception("No active subscription found");
        }
        
        // Calculate proration
        $prorationAmount = $this->calculateProration($currentSub, $newPlanId, $changeType);
        
        // Get gateway
        $gateway = $this->gateways[$currentSub['gateway_name']];
        
        // Update subscription with gateway
        $result = $gateway->updateSubscription($currentSub['gateway_subscription_id'], $newPlanId);
        
        // Record plan change
        $this->recordPlanChange($tenantId, $currentSub['plan_id'], $newPlanId, $changeType, $prorationAmount);
        
        // Update local subscription
        $this->updateSubscription($currentSub['id'], ['plan_id' => $newPlanId]);
        
        return $result;
    }
    
    /**
     * Cancel subscription
     */
    public function cancelSubscription($tenantId, $cancelAtPeriodEnd = true) {
        $subscription = $this->getCurrentSubscription($tenantId);
        if (!$subscription) {
            throw new Exception("No active subscription found");
        }
        
        $gateway = $this->gateways[$subscription['gateway_name']];
        $result = $gateway->cancelSubscription($subscription['gateway_subscription_id'], $cancelAtPeriodEnd);
        
        // Update local subscription
        $updateData = [
            'cancel_at_period_end' => $cancelAtPeriodEnd,
            'cancelled_at' => date('Y-m-d H:i:s')
        ];
        
        if (!$cancelAtPeriodEnd) {
            $updateData['status'] = 'cancelled';
        }
        
        $this->updateSubscription($subscription['id'], $updateData);
        
        return $result;
    }
    
    /**
     * Process webhook events
     */
    public function processWebhook($gatewayName, $eventData) {
        // Record webhook event
        $eventId = $this->recordWebhookEvent($gatewayName, $eventData);
        
        try {
            if (!isset($this->gateways[$gatewayName])) {
                throw new Exception("Gateway '$gatewayName' not available");
            }
            
            $gateway = $this->gateways[$gatewayName];
            $result = $gateway->processWebhook($eventData);
            
            // Update event as processed
            $this->updateWebhookEvent($eventId, true, $result);
            
            return $result;
            
        } catch (Exception $e) {
            $this->updateWebhookEvent($eventId, false, ['error' => $e->getMessage()]);
            throw $e;
        }
    }
    
    /**
     * Get payment history for tenant
     */
    public function getPaymentHistory($tenantId, $limit = 50, $offset = 0) {
        $stmt = $this->pdo->prepare("
            SELECT pt.*, sp.name as plan_name, sp.price as plan_price
            FROM payment_transactions pt
            LEFT JOIN subscription_plans sp ON pt.plan_id = sp.id
            WHERE pt.tenant_id = ?
            ORDER BY pt.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$tenantId, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get subscription status
     */
    public function getSubscriptionStatus($tenantId) {
        $stmt = $this->pdo->prepare("
            SELECT ts.*, sp.name as plan_name, sp.price as plan_price, sp.storage_limit
            FROM tenant_subscriptions ts
            LEFT JOIN subscription_plans sp ON ts.plan_id = sp.id
            WHERE ts.tenant_id = ?
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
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
    
    private function createTransaction($tenantId, $planId, $gatewayName, $amount, $currency, $type) {
        $stmt = $this->pdo->prepare("
            INSERT INTO payment_transactions (tenant_id, plan_id, gateway_name, transaction_type, amount, currency, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$tenantId, $planId, $gatewayName, $type, $amount, $currency]);
        return $this->pdo->lastInsertId();
    }
    
    private function updateTransactionStatus($transactionId, $status, $gatewayResponse = null) {
        $updateData = ['status' => $status];
        if ($gatewayResponse) {
            $updateData['gateway_response'] = json_encode($gatewayResponse);
        }
        if ($status === 'completed') {
            $updateData['processed_at'] = date('Y-m-d H:i:s');
        }
        
        $setClause = implode(' = ?, ', array_keys($updateData)) . ' = ?';
        $stmt = $this->pdo->prepare("UPDATE payment_transactions SET $setClause WHERE id = ?");
        $stmt->execute([...array_values($updateData), $transactionId]);
    }
    
    private function saveSubscription($tenantId, $planId, $gatewayName, $subscriptionData) {
        $stmt = $this->pdo->prepare("
            INSERT INTO tenant_subscriptions 
            (tenant_id, plan_id, gateway_name, gateway_subscription_id, status, current_period_start, current_period_end, next_billing_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $tenantId,
            $planId,
            $gatewayName,
            $subscriptionData['subscription_id'],
            $subscriptionData['status'],
            $subscriptionData['current_period_start'],
            $subscriptionData['current_period_end'],
            $subscriptionData['next_billing_date']
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    private function getCurrentSubscription($tenantId) {
        $stmt = $this->pdo->prepare("SELECT * FROM tenant_subscriptions WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function calculateProration($currentSub, $newPlanId, $changeType) {
        // Implementation for proration calculation
        // This would calculate the difference in plan costs and time remaining
        return 0.00; // Placeholder
    }
    
    private function recordPlanChange($tenantId, $fromPlanId, $toPlanId, $changeType, $prorationAmount) {
        $stmt = $this->pdo->prepare("
            INSERT INTO plan_changes (tenant_id, from_plan_id, to_plan_id, change_type, effective_date, proration_amount)
            VALUES (?, ?, ?, ?, CURDATE(), ?)
        ");
        $stmt->execute([$tenantId, $fromPlanId, $toPlanId, $changeType, $prorationAmount]);
    }
    
    private function updateSubscription($subscriptionId, $updateData) {
        $setClause = implode(' = ?, ', array_keys($updateData)) . ' = ?';
        $stmt = $this->pdo->prepare("UPDATE tenant_subscriptions SET $setClause WHERE id = ?");
        $stmt->execute([...array_values($updateData), $subscriptionId]);
    }
    
    private function activatePlan($tenantId, $planId) {
        // Update tenant with new plan
        $stmt = $this->pdo->prepare("UPDATE tenants SET subscription_plan_id = ?, subscription_status = 'active' WHERE id = ?");
        $stmt->execute([$planId, $tenantId]);
    }
    
    private function recordWebhookEvent($gatewayName, $eventData) {
        $stmt = $this->pdo->prepare("
            INSERT INTO webhook_events (gateway_name, event_id, event_type, event_data)
            VALUES (?, ?, ?, ?)
        ");
        
        $eventId = $eventData['id'] ?? uniqid();
        $eventType = $eventData['type'] ?? 'unknown';
        
        $stmt->execute([$gatewayName, $eventId, $eventType, json_encode($eventData)]);
        return $this->pdo->lastInsertId();
    }
    
    private function updateWebhookEvent($eventId, $processed, $result) {
        $stmt = $this->pdo->prepare("
            UPDATE webhook_events 
            SET processed = ?, processing_result = ?, processed_at = CURRENT_TIMESTAMP, attempts = attempts + 1
            WHERE id = ?
        ");
        $stmt->execute([$processed, json_encode($result), $eventId]);
    }
}