<?php
/**
 * Webhook Handler
 * Processes webhook events from payment gateways
 */

require_once __DIR__ . '/PaymentGatewayManager.php';
require_once __DIR__ . '/PlanActivationManager.php';

class WebhookHandler {
    private $pdo;
    private $paymentManager;
    private $planActivationManager;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->paymentManager = new PaymentGatewayManager($pdo);
        $this->planActivationManager = new PlanActivationManager($pdo);
    }
    
    /**
     * Route webhook to appropriate gateway handler
     */
    public function handleWebhook($gatewayName, $payload, $signature = null) {
        try {
            // Log incoming webhook
            $this->logWebhook($gatewayName, $payload, 'received');
            
            // Validate webhook signature
            if (!$this->validateSignature($gatewayName, $payload, $signature)) {
                throw new Exception("Invalid webhook signature for $gatewayName");
            }
            
            // Process webhook based on gateway
            switch ($gatewayName) {
                case 'stripe':
                    return $this->handleStripeWebhook($payload);
                case 'paypal':
                    return $this->handlePayPalWebhook($payload);
                case 'razorpay':
                    return $this->handleRazorpayWebhook($payload);
                default:
                    throw new Exception("Unsupported gateway: $gatewayName");
            }
            
        } catch (Exception $e) {
            $this->logWebhook($gatewayName, $payload, 'error', $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Handle Stripe webhooks
     */
    private function handleStripeWebhook($payload) {
        $event = json_decode($payload, true);
        $eventType = $event['type'] ?? '';
        $eventData = $event['data']['object'] ?? [];
        
        $this->logWebhook('stripe', $payload, 'processing', "Event: $eventType");
        
        switch ($eventType) {
            case 'invoice.payment_succeeded':
                return $this->handlePaymentSucceeded('stripe', $eventData);
                
            case 'invoice.payment_failed':
                return $this->handlePaymentFailed('stripe', $eventData);
                
            case 'customer.subscription.created':
                return $this->handleSubscriptionCreated('stripe', $eventData);
                
            case 'customer.subscription.updated':
                return $this->handleSubscriptionUpdated('stripe', $eventData);
                
            case 'customer.subscription.deleted':
                return $this->handleSubscriptionCancelled('stripe', $eventData);
                
            case 'payment_intent.succeeded':
                return $this->handleOneTimePaymentSucceeded('stripe', $eventData);
                
            default:
                $this->logWebhook('stripe', $payload, 'ignored', "Unhandled event: $eventType");
                return ['status' => 'ignored', 'event_type' => $eventType];
        }
    }
    
    /**
     * Handle PayPal webhooks
     */
    private function handlePayPalWebhook($payload) {
        $event = json_decode($payload, true);
        $eventType = $event['event_type'] ?? '';
        $resource = $event['resource'] ?? [];
        
        $this->logWebhook('paypal', $payload, 'processing', "Event: $eventType");
        
        switch ($eventType) {
            case 'PAYMENT.CAPTURE.COMPLETED':
                return $this->handlePaymentSucceeded('paypal', $resource);
                
            case 'PAYMENT.CAPTURE.DENIED':
            case 'PAYMENT.CAPTURE.DECLINED':
                return $this->handlePaymentFailed('paypal', $resource);
                
            case 'BILLING.SUBSCRIPTION.ACTIVATED':
                return $this->handleSubscriptionCreated('paypal', $resource);
                
            case 'BILLING.SUBSCRIPTION.UPDATED':
                return $this->handleSubscriptionUpdated('paypal', $resource);
                
            case 'BILLING.SUBSCRIPTION.CANCELLED':
            case 'BILLING.SUBSCRIPTION.SUSPENDED':
                return $this->handleSubscriptionCancelled('paypal', $resource);
                
            default:
                $this->logWebhook('paypal', $payload, 'ignored', "Unhandled event: $eventType");
                return ['status' => 'ignored', 'event_type' => $eventType];
        }
    }
    
    /**
     * Handle Razorpay webhooks
     */
    private function handleRazorpayWebhook($payload) {
        $event = json_decode($payload, true);
        $eventType = $event['event'] ?? '';
        $entity = $event['payload']['payment']['entity'] ?? $event['payload']['subscription']['entity'] ?? [];
        
        $this->logWebhook('razorpay', $payload, 'processing', "Event: $eventType");
        
        switch ($eventType) {
            case 'payment.captured':
                return $this->handlePaymentSucceeded('razorpay', $entity);
                
            case 'payment.failed':
                return $this->handlePaymentFailed('razorpay', $entity);
                
            case 'subscription.activated':
                return $this->handleSubscriptionCreated('razorpay', $entity);
                
            case 'subscription.charged':
                return $this->handleSubscriptionRenewal('razorpay', $entity);
                
            case 'subscription.cancelled':
                return $this->handleSubscriptionCancelled('razorpay', $entity);
                
            default:
                $this->logWebhook('razorpay', $payload, 'ignored', "Unhandled event: $eventType");
                return ['status' => 'ignored', 'event_type' => $eventType];
        }
    }
    
    /**
     * Handle successful payment
     */
    private function handlePaymentSucceeded($gateway, $eventData) {
        try {
            $this->pdo->beginTransaction();
            
            // Extract payment information
            $paymentInfo = $this->extractPaymentInfo($gateway, $eventData);
            
            // Find related transaction
            $transaction = $this->findTransactionByGatewayId($gateway, $paymentInfo['payment_id']);
            
            if ($transaction) {
                // Update transaction status
                $this->updateTransactionStatus($transaction['id'], 'completed', $eventData);
                
                // Activate plan
                $result = $this->planActivationManager->activatePlan(
                    $transaction['tenant_id'],
                    $transaction['plan_id'],
                    $transaction['id']
                );
                
                $this->pdo->commit();
                
                $this->logWebhook($gateway, $eventData, 'processed', "Plan activated for tenant {$transaction['tenant_id']}");
                
                return [
                    'status' => 'processed',
                    'action' => 'plan_activated',
                    'tenant_id' => $transaction['tenant_id'],
                    'transaction_id' => $transaction['id']
                ];
            } else {
                // Handle subscription renewal or one-time payment
                return $this->handleStandalonePayment($gateway, $paymentInfo);
            }
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    /**
     * Handle failed payment
     */
    private function handlePaymentFailed($gateway, $eventData) {
        try {
            $this->pdo->beginTransaction();
            
            // Extract payment information
            $paymentInfo = $this->extractPaymentInfo($gateway, $eventData);
            
            // Find related transaction or subscription
            $transaction = $this->findTransactionByGatewayId($gateway, $paymentInfo['payment_id']);
            
            if ($transaction) {
                // Update transaction status
                $this->updateTransactionStatus($transaction['id'], 'failed', $eventData);
                
                // Handle failed payment logic
                $this->handleFailedPaymentLogic($transaction);
            }
            
            // Find subscription if this is a renewal failure
            $subscription = $this->findSubscriptionByGatewayId($gateway, $paymentInfo['subscription_id'] ?? '');
            
            if ($subscription) {
                $this->handleFailedRenewal($subscription, $paymentInfo);
            }
            
            $this->pdo->commit();
            
            $this->logWebhook($gateway, $eventData, 'processed', "Payment failed handled");
            
            return [
                'status' => 'processed',
                'action' => 'payment_failed',
                'transaction_id' => $transaction['id'] ?? null,
                'subscription_id' => $subscription['id'] ?? null
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    /**
     * Handle subscription creation
     */
    private function handleSubscriptionCreated($gateway, $eventData) {
        try {
            $this->pdo->beginTransaction();
            
            // Extract subscription information
            $subscriptionInfo = $this->extractSubscriptionInfo($gateway, $eventData);
            
            // Find or create subscription record
            $subscription = $this->findOrCreateSubscription($gateway, $subscriptionInfo);
            
            // Activate plan if not already active
            if ($subscription && $subscription['status'] !== 'active') {
                $this->planActivationManager->activatePlan(
                    $subscription['tenant_id'],
                    $subscription['plan_id']
                );
            }
            
            $this->pdo->commit();
            
            $this->logWebhook($gateway, $eventData, 'processed', "Subscription created/activated");
            
            return [
                'status' => 'processed',
                'action' => 'subscription_created',
                'subscription_id' => $subscription['id'] ?? null
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    /**
     * Handle subscription updates
     */
    private function handleSubscriptionUpdated($gateway, $eventData) {
        try {
            $this->pdo->beginTransaction();
            
            // Extract subscription information
            $subscriptionInfo = $this->extractSubscriptionInfo($gateway, $eventData);
            
            // Find subscription
            $subscription = $this->findSubscriptionByGatewayId($gateway, $subscriptionInfo['subscription_id']);
            
            if ($subscription) {
                // Update subscription details
                $this->updateSubscriptionFromWebhook($subscription['id'], $subscriptionInfo);
            }
            
            $this->pdo->commit();
            
            $this->logWebhook($gateway, $eventData, 'processed', "Subscription updated");
            
            return [
                'status' => 'processed',
                'action' => 'subscription_updated',
                'subscription_id' => $subscription['id'] ?? null
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    /**
     * Handle subscription cancellation
     */
    private function handleSubscriptionCancelled($gateway, $eventData) {
        try {
            $this->pdo->beginTransaction();
            
            // Extract subscription information
            $subscriptionInfo = $this->extractSubscriptionInfo($gateway, $eventData);
            
            // Find subscription
            $subscription = $this->findSubscriptionByGatewayId($gateway, $subscriptionInfo['subscription_id']);
            
            if ($subscription) {
                // Update subscription status
                $this->updateSubscriptionStatus($subscription['id'], 'cancelled');
                
                // Suspend plan
                $this->planActivationManager->suspendPlan($subscription['tenant_id'], 'subscription_cancelled');
            }
            
            $this->pdo->commit();
            
            $this->logWebhook($gateway, $eventData, 'processed', "Subscription cancelled");
            
            return [
                'status' => 'processed',
                'action' => 'subscription_cancelled',
                'subscription_id' => $subscription['id'] ?? null
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            throw $e;
        }
    }
    
    // Helper methods
    private function validateSignature($gatewayName, $payload, $signature) {
        // In production, implement proper signature validation for each gateway
        return true; // Mock validation
    }
    
    private function extractPaymentInfo($gateway, $eventData) {
        switch ($gateway) {
            case 'stripe':
                return [
                    'payment_id' => $eventData['payment_intent'] ?? $eventData['id'] ?? '',
                    'amount' => $eventData['amount_paid'] ?? $eventData['amount'] ?? 0,
                    'currency' => $eventData['currency'] ?? 'usd',
                    'subscription_id' => $eventData['subscription'] ?? null
                ];
                
            case 'paypal':
                return [
                    'payment_id' => $eventData['id'] ?? '',
                    'amount' => $eventData['amount']['value'] ?? 0,
                    'currency' => $eventData['amount']['currency_code'] ?? 'USD',
                    'subscription_id' => $eventData['billing_agreement_id'] ?? null
                ];
                
            case 'razorpay':
                return [
                    'payment_id' => $eventData['id'] ?? '',
                    'amount' => $eventData['amount'] ?? 0,
                    'currency' => $eventData['currency'] ?? 'INR',
                    'subscription_id' => $eventData['subscription_id'] ?? null
                ];
                
            default:
                return [];
        }
    }
    
    private function extractSubscriptionInfo($gateway, $eventData) {
        switch ($gateway) {
            case 'stripe':
                return [
                    'subscription_id' => $eventData['id'] ?? '',
                    'status' => $eventData['status'] ?? '',
                    'current_period_start' => $eventData['current_period_start'] ?? null,
                    'current_period_end' => $eventData['current_period_end'] ?? null,
                    'customer_id' => $eventData['customer'] ?? null
                ];
                
            case 'paypal':
                return [
                    'subscription_id' => $eventData['id'] ?? '',
                    'status' => $eventData['status'] ?? '',
                    'billing_info' => $eventData['billing_info'] ?? []
                ];
                
            case 'razorpay':
                return [
                    'subscription_id' => $eventData['id'] ?? '',
                    'status' => $eventData['status'] ?? '',
                    'current_period_start' => $eventData['current_start'] ?? null,
                    'current_period_end' => $eventData['current_end'] ?? null
                ];
                
            default:
                return [];
        }
    }
    
    private function findTransactionByGatewayId($gateway, $gatewayTransactionId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM payment_transactions 
            WHERE gateway_name = ? AND gateway_transaction_id = ?
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$gateway, $gatewayTransactionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function findSubscriptionByGatewayId($gateway, $gatewaySubscriptionId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM tenant_subscriptions 
            WHERE gateway_name = ? AND gateway_subscription_id = ?
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$gateway, $gatewaySubscriptionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function updateTransactionStatus($transactionId, $status, $gatewayResponse) {
        $stmt = $this->pdo->prepare("
            UPDATE payment_transactions 
            SET status = ?, gateway_response = ?, processed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, json_encode($gatewayResponse), $transactionId]);
    }
    
    private function updateSubscriptionStatus($subscriptionId, $status) {
        $stmt = $this->pdo->prepare("
            UPDATE tenant_subscriptions 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $subscriptionId]);
    }
    
    private function logWebhook($gateway, $data, $status, $message = '') {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'gateway' => $gateway,
            'status' => $status,
            'message' => $message,
            'data' => is_array($data) ? $data : json_decode($data, true)
        ];
        
        error_log("Webhook Log: " . json_encode($logData));
    }
    
    private function handleStandalonePayment($gateway, $paymentInfo) {
        // Handle payments not linked to a specific transaction
        // Could be subscription renewals, etc.
        return ['status' => 'processed', 'action' => 'standalone_payment'];
    }
    
    private function handleFailedPaymentLogic($transaction) {
        // Implement failed payment logic
        // Could involve retries, notifications, etc.
    }
    
    private function handleFailedRenewal($subscription, $paymentInfo) {
        // Handle failed subscription renewal
        // Update subscription status, send notifications, etc.
        $this->updateSubscriptionStatus($subscription['id'], 'past_due');
    }
    
    private function findOrCreateSubscription($gateway, $subscriptionInfo) {
        // Find existing subscription or create new one
        $existing = $this->findSubscriptionByGatewayId($gateway, $subscriptionInfo['subscription_id']);
        
        if ($existing) {
            return $existing;
        }
        
        // Create new subscription record if needed
        // This would require more context about the customer/tenant
        return null;
    }
    
    private function updateSubscriptionFromWebhook($subscriptionId, $subscriptionInfo) {
        $updateData = [];
        
        if (isset($subscriptionInfo['status'])) {
            $updateData['status'] = $subscriptionInfo['status'];
        }
        
        if (isset($subscriptionInfo['current_period_start'])) {
            $updateData['current_period_start'] = date('Y-m-d', $subscriptionInfo['current_period_start']);
        }
        
        if (isset($subscriptionInfo['current_period_end'])) {
            $updateData['current_period_end'] = date('Y-m-d', $subscriptionInfo['current_period_end']);
        }
        
        if (!empty($updateData)) {
            $setClause = implode(' = ?, ', array_keys($updateData)) . ' = ?';
            $stmt = $this->pdo->prepare("UPDATE tenant_subscriptions SET $setClause WHERE id = ?");
            $stmt->execute([...array_values($updateData), $subscriptionId]);
        }
    }
    
    /**
     * Handle one-time payment succeeded
     */
    private function handleOneTimePaymentSucceeded($gateway, $eventData) {
        try {
            $paymentInfo = $this->extractPaymentInfo($gateway, $eventData);
            
            // Log the one-time payment
            $stmt = $this->pdo->prepare("
                INSERT INTO payment_transactions (
                    gateway, gateway_payment_id, amount, currency, status,
                    tenant_id, transaction_type, created_at
                ) VALUES (?, ?, ?, ?, 'completed', ?, 'one_time', NOW())
            ");
            
            $stmt->execute([
                $gateway,
                $paymentInfo['payment_id'],
                $paymentInfo['amount'],
                $paymentInfo['currency'],
                $paymentInfo['tenant_id'] ?? null
            ]);
            
            return [
                'status' => 'processed',
                'action' => 'one_time_payment_recorded',
                'payment_id' => $paymentInfo['payment_id']
            ];
            
        } catch (Exception $e) {
            error_log("One-time payment handling failed: " . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Failed to process one-time payment'
            ];
        }
    }
    
    /**
     * Handle subscription renewal
     */
    private function handleSubscriptionRenewal($gateway, $eventData) {
        try {
            $subscriptionInfo = $this->extractSubscriptionInfo($gateway, $eventData);
            
            // Find the subscription
            $stmt = $this->pdo->prepare("
                SELECT id, tenant_id FROM tenant_subscriptions 
                WHERE gateway_subscription_id = ?
            ");
            $stmt->execute([$subscriptionInfo['subscription_id']]);
            $subscription = $stmt->fetch();
            
            if (!$subscription) {
                throw new Exception("Subscription not found: " . $subscriptionInfo['subscription_id']);
            }
            
            // Update subscription renewal date
            $stmt = $this->pdo->prepare("
                UPDATE tenant_subscriptions 
                SET current_period_end = ?, status = 'active', updated_at = NOW()
                WHERE id = ?
            ");
            
            $newPeriodEnd = date('Y-m-d', $subscriptionInfo['current_period_end']);
            $stmt->execute([$newPeriodEnd, $subscription['id']]);
            
            // Log the renewal transaction
            $stmt = $this->pdo->prepare("
                INSERT INTO payment_transactions (
                    gateway, gateway_payment_id, amount, currency, status,
                    tenant_id, transaction_type, created_at
                ) VALUES (?, ?, ?, ?, 'completed', ?, 'renewal', NOW())
            ");
            
            $stmt->execute([
                $gateway,
                $subscriptionInfo['payment_id'] ?? 'renewal_' . time(),
                $subscriptionInfo['amount'] ?? 0,
                $subscriptionInfo['currency'] ?? 'USD',
                $subscription['tenant_id']
            ]);
            
            return [
                'status' => 'processed',
                'action' => 'subscription_renewed',
                'tenant_id' => $subscription['tenant_id'],
                'new_period_end' => $newPeriodEnd
            ];
            
        } catch (Exception $e) {
            error_log("Subscription renewal handling failed: " . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Failed to process subscription renewal'
            ];
        }
    }
}
?>