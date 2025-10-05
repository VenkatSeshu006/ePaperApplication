<?php
/**
 * Payment Gateway Interface
 * Common interface for all payment gateways
 */

interface PaymentGatewayInterface {
    
    /**
     * Create a recurring subscription
     * @param array $customer Customer data
     * @param array $plan Plan data
     * @param string $paymentMethodId Payment method identifier
     * @return array Subscription data
     */
    public function createSubscription($customer, $plan, $paymentMethodId = null);
    
    /**
     * Process a one-time payment
     * @param float $amount Amount to charge
     * @param string $currency Currency code
     * @param string $paymentMethodId Payment method identifier
     * @return array Payment result
     */
    public function processPayment($amount, $currency, $paymentMethodId);
    
    /**
     * Update an existing subscription
     * @param string $subscriptionId Gateway subscription ID
     * @param int $newPlanId New plan ID
     * @return array Update result
     */
    public function updateSubscription($subscriptionId, $newPlanId);
    
    /**
     * Cancel a subscription
     * @param string $subscriptionId Gateway subscription ID
     * @param bool $cancelAtPeriodEnd Whether to cancel immediately or at period end
     * @return array Cancellation result
     */
    public function cancelSubscription($subscriptionId, $cancelAtPeriodEnd = true);
    
    /**
     * Create a customer
     * @param array $customerData Customer information
     * @return array Customer data with gateway customer ID
     */
    public function createCustomer($customerData);
    
    /**
     * Add payment method to customer
     * @param string $customerId Gateway customer ID
     * @param array $paymentMethodData Payment method data
     * @return array Payment method data
     */
    public function addPaymentMethod($customerId, $paymentMethodData);
    
    /**
     * Process webhook events
     * @param array $eventData Webhook event data
     * @return array Processing result
     */
    public function processWebhook($eventData);
    
    /**
     * Get subscription details
     * @param string $subscriptionId Gateway subscription ID
     * @return array Subscription details
     */
    public function getSubscription($subscriptionId);
    
    /**
     * Get payment method details
     * @param string $paymentMethodId Gateway payment method ID
     * @return array Payment method details
     */
    public function getPaymentMethod($paymentMethodId);
    
    /**
     * Create a refund
     * @param string $paymentId Gateway payment ID
     * @param float $amount Amount to refund (optional, full refund if not specified)
     * @return array Refund result
     */
    public function createRefund($paymentId, $amount = null);
}

/**
 * Abstract base class for payment gateways
 */
abstract class BasePaymentGateway implements PaymentGatewayInterface {
    protected $config;
    protected $testMode;
    protected $apiKey;
    protected $secretKey;
    
    public function __construct($config) {
        $this->config = $config;
        $this->testMode = $config['test_mode'] ?? true;
        $this->loadConfiguration();
        $this->initialize();
    }
    
    /**
     * Load gateway-specific configuration
     */
    protected function loadConfiguration() {
        $gatewayConfig = json_decode($this->config['gateway_config'] ?? '{}', true);
        $this->apiKey = $gatewayConfig['api_key'] ?? '';
        $this->secretKey = $gatewayConfig['secret_key'] ?? '';
    }
    
    /**
     * Initialize the gateway SDK
     */
    abstract protected function initialize();
    
    /**
     * Validate webhook signature
     * @param string $payload Webhook payload
     * @param string $signature Webhook signature
     * @return bool Whether signature is valid
     */
    abstract public function validateWebhookSignature($payload, $signature);
    
    /**
     * Format money amount for gateway
     * @param float $amount Amount in dollars
     * @param string $currency Currency code
     * @return int Amount in smallest currency unit (cents)
     */
    protected function formatAmount($amount, $currency = 'USD') {
        // Most currencies use 2 decimal places
        $multiplier = 100;
        
        // Some currencies don't use decimal places
        $zeroDecimalCurrencies = ['JPY', 'KRW', 'CLP', 'ISK'];
        if (in_array(strtoupper($currency), $zeroDecimalCurrencies)) {
            $multiplier = 1;
        }
        
        return intval($amount * $multiplier);
    }
    
    /**
     * Parse money amount from gateway
     * @param int $amount Amount in smallest currency unit
     * @param string $currency Currency code
     * @return float Amount in dollars
     */
    protected function parseAmount($amount, $currency = 'USD') {
        $divisor = 100;
        
        $zeroDecimalCurrencies = ['JPY', 'KRW', 'CLP', 'ISK'];
        if (in_array(strtoupper($currency), $zeroDecimalCurrencies)) {
            $divisor = 1;
        }
        
        return floatval($amount / $divisor);
    }
    
    /**
     * Log gateway activity
     * @param string $action Action performed
     * @param array $data Associated data
     * @param string $level Log level (info, warning, error)
     */
    protected function log($action, $data = [], $level = 'info') {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'gateway' => $this->config['gateway_name'],
            'action' => $action,
            'data' => $data,
            'level' => $level
        ];
        
        // In production, this should log to a proper logging system
        error_log('Payment Gateway Log: ' . json_encode($logEntry));
    }
    
    /**
     * Handle gateway errors
     * @param Exception $e Exception from gateway
     * @throws Exception Formatted exception
     */
    protected function handleError($e) {
        $this->log('error', [
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'trace' => $e->getTraceAsString()
        ], 'error');
        
        throw new Exception("Payment gateway error: " . $e->getMessage(), $e->getCode());
    }
    
    /**
     * Generate webhook endpoint URL
     * @return string Webhook URL
     */
    protected function getWebhookUrl() {
        $baseUrl = $_SERVER['HTTP_HOST'] ?? 'aumverse.local';
        $protocol = isset($_SERVER['HTTPS']) ? 'https' : 'http';
        return "{$protocol}://{$baseUrl}/epaper-saas/webhooks/{$this->config['gateway_name']}";
    }
}