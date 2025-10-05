<?php
/**
 * PayPal Webhook Endpoint
 * Receives and processes webhooks from PayPal
 */

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/WebhookHandler.php';

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Get database connection
    $dbManager = DatabaseManager::getInstance();
    $pdo = $dbManager->getPlatformConnection();
    
    // Get the raw POST body
    $payload = file_get_contents('php://input');
    
    // Get PayPal headers for verification
    $authAlgo = $_SERVER['HTTP_PAYPAL_AUTH_ALGO'] ?? '';
    $transmission = $_SERVER['HTTP_PAYPAL_TRANSMISSION_ID'] ?? '';
    $certId = $_SERVER['HTTP_PAYPAL_CERT_ID'] ?? '';
    $signature = $_SERVER['HTTP_PAYPAL_TRANSMISSION_SIG'] ?? '';
    $timestamp = $_SERVER['HTTP_PAYPAL_TRANSMISSION_TIME'] ?? '';
    
    // Initialize webhook handler
    $webhookHandler = new WebhookHandler($pdo);
    
    // Process the webhook
    $result = $webhookHandler->handleWebhook('paypal', $payload, $signature);
    
    // Return success response
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'processed' => true,
        'result' => $result
    ]);
    
} catch (Exception $e) {
    // Log error
    error_log("PayPal webhook error: " . $e->getMessage());
    
    // Return error response
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'processed' => false
    ]);
}
?>