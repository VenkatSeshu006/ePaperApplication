<?php
/**
 * Cleanup Failed Tenant - Use this to remove a failed/test tenant
 * Usage: http://aumverse.local/cleanup-tenant.php?subdomain=testcompany&confirm=yes
 */

require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/DatabaseManager.php';

// Security check - only allow in development
if (!defined('DEVELOPMENT_MODE') || !DEVELOPMENT_MODE) {
    die('This script is only available in development mode.');
}

$subdomain = $_GET['subdomain'] ?? '';
$confirm = $_GET['confirm'] ?? '';

if (empty($subdomain)) {
    die('Please provide a subdomain: ?subdomain=yoursubdomain&confirm=yes');
}

if ($confirm !== 'yes') {
    die('Please confirm by adding &confirm=yes to the URL');
}

try {
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    
    // Get tenant info
    $stmt = $platformConn->prepare("SELECT id, company_name FROM tenants WHERE subdomain = ?");
    $stmt->execute([$subdomain]);
    $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$tenant) {
        die("Tenant not found with subdomain: $subdomain");
    }
    
    $tenantId = $tenant['id'];
    $companyName = $tenant['company_name'];
    
    echo "<h2>Cleaning up tenant: $companyName (ID: $tenantId, Subdomain: $subdomain)</h2>";
    echo "<ul>";
    
    // Delete subscription
    $stmt = $platformConn->prepare("DELETE FROM subscriptions WHERE tenant_id = ?");
    if ($stmt->execute([$tenantId])) {
        echo "<li>✓ Deleted subscription records</li>";
    }
    
    // Delete tenant record
    $stmt = $platformConn->prepare("DELETE FROM tenants WHERE id = ?");
    if ($stmt->execute([$tenantId])) {
        echo "<li>✓ Deleted tenant record</li>";
    }
    
    // Drop tenant database
    $tenantDbName = "epaper_tenant_" . $tenantId;
    if ($dbManager->tenantDatabaseExists($tenantId)) {
        $dbManager->dropTenantDatabase($tenantId);
        echo "<li>✓ Dropped database: $tenantDbName</li>";
    } else {
        echo "<li>⚠ Database doesn't exist: $tenantDbName</li>";
    }
    
    // Delete tenant directory
    $tenantDir = __DIR__ . '/tenants/' . $subdomain;
    if (is_dir($tenantDir)) {
        function deleteDirectory($dir) {
            if (!file_exists($dir)) return true;
            if (!is_dir($dir)) return unlink($dir);
            foreach (scandir($dir) as $item) {
                if ($item == '.' || $item == '..') continue;
                if (!deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) return false;
            }
            return rmdir($dir);
        }
        
        if (deleteDirectory($tenantDir)) {
            echo "<li>✓ Deleted tenant directory: $tenantDir</li>";
        } else {
            echo "<li>⚠ Failed to delete directory: $tenantDir</li>";
        }
    } else {
        echo "<li>⚠ Directory doesn't exist: $tenantDir</li>";
    }
    
    echo "</ul>";
    echo "<h3 style='color: green;'>✓ Cleanup completed successfully!</h3>";
    echo "<p><a href='signup.php?plan=basic'>← Try signup again</a></p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>✗ Error during cleanup:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>
