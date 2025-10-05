<?php
/**
 * Tenant Actions Controller
 * Handles tenant deletion and subscription cancellation requests
 */

// Start session and check authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include required classes
require_once __DIR__ . '/../../shared/classes/TenantManager.php';
require_once __DIR__ . '/../../shared/config/platform_config.php';

header('Content-Type: application/json');

// Get action from POST data
$action = $_POST['action'] ?? '';
$tenantId = intval($_POST['tenant_id'] ?? 0);

if (!$tenantId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid tenant ID']);
    exit();
}

$tenantManager = new TenantManager();

try {
    switch ($action) {
        case 'cancel_subscription':
            // Cancel subscription (keeps tenant, stops billing)
            $immediate = isset($_POST['immediate']) && $_POST['immediate'] === 'true';
            $reason = $_POST['reason'] ?? '';
            
            error_log("=== API: Cancel Subscription Request ===");
            error_log("Tenant ID: $tenantId");
            error_log("Immediate: " . ($immediate ? 'Yes' : 'No'));
            error_log("Reason: $reason");
            
            $result = $tenantManager->cancelSubscription($tenantId, $reason, $immediate);
            
            if ($result['success']) {
                http_response_code(200);
                echo json_encode($result);
            } else {
                http_response_code(500);
                echo json_encode($result);
            }
            break;
            
        case 'delete_tenant':
            // Complete tenant deletion (removes everything)
            $deleteDatabase = !isset($_POST['keep_database']) || $_POST['keep_database'] !== 'true';
            $deleteFiles = !isset($_POST['keep_files']) || $_POST['keep_files'] !== 'true';
            $confirmText = $_POST['confirm_text'] ?? '';
            
            error_log("=== API: Delete Tenant Request ===");
            error_log("Tenant ID: $tenantId");
            error_log("Delete Database: " . ($deleteDatabase ? 'Yes' : 'No'));
            error_log("Delete Files: " . ($deleteFiles ? 'Yes' : 'No'));
            error_log("Confirmation Text: $confirmText");
            
            // Verify confirmation text matches "DELETE"
            if (strtoupper(trim($confirmText)) !== 'DELETE') {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Confirmation text must be "DELETE" to proceed'
                ]);
                break;
            }
            
            $result = $tenantManager->deleteTenant($tenantId, $deleteDatabase, $deleteFiles);
            
            if ($result['success']) {
                http_response_code(200);
                echo json_encode($result);
            } else {
                http_response_code(500);
                echo json_encode($result);
            }
            break;
            
        case 'reactivate_tenant':
            // Reactivate a cancelled/suspended tenant
            error_log("=== API: Reactivate Tenant Request ===");
            error_log("Tenant ID: $tenantId");
            
            // Get platform connection
            $dbManager = DatabaseManager::getInstance();
            $platformConn = $dbManager->getPlatformConnection();
            
            // Check if tenant exists
            $stmt = $platformConn->prepare("SELECT * FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$tenant) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Tenant not found']);
                break;
            }
            
            // Update tenant status to active
            $stmt = $platformConn->prepare("
                UPDATE tenants 
                SET status = 'active', updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$tenantId]);
            
            // Reactivate subscription
            $stmt = $platformConn->prepare("
                UPDATE subscriptions 
                SET status = 'active',
                    current_period_end = DATE_ADD(NOW(), INTERVAL 1 MONTH),
                    updated_at = NOW()
                WHERE tenant_id = ?
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$tenantId]);
            
            // Log reactivation
            $stmt = $platformConn->prepare("
                INSERT INTO audit_logs (
                    admin_id, action, target_type, target_id, 
                    details, ip_address, created_at
                ) VALUES (?, 'tenant_reactivated', 'tenant', ?, ?, ?, NOW())
            ");
            
            $adminId = $_SESSION['platform_admin_id'];
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
            $details = json_encode([
                'reactivated_at' => date('Y-m-d H:i:s'),
                'company_name' => $tenant['company_name']
            ]);
            
            $stmt->execute([$adminId, $tenantId, $details, $ipAddress]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Tenant reactivated successfully',
                'tenant_id' => $tenantId
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    error_log("ERROR in tenant_actions.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>
