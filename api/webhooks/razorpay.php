<?php
/**
 * Razorpay Webhook Endpoint
 * Receives and processes webhooks from Razorpay (UPI/India)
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
    
    // Get Razorpay signature
    $signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
    
    // Initialize webhook handler
    $webhookHandler = new WebhookHandler($pdo);
    
    // Process the webhook
    $result = $webhookHandler->handleWebhook('razorpay', $payload, $signature);
    
    // Return success response
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'processed' => true,
        'result' => $result
    ]);
    
} catch (Exception $e) {
    // Log error
    error_log("Razorpay webhook error: " . $e->getMessage());
    
    // Return error response
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'processed' => false
    ]);
}
?>