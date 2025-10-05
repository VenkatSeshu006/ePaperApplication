<?php
/**
 * Remove All Tenants Script
 * WARNING: This will permanently delete all tenants, their databases, and files
 */

require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

echo "\n=== TENANT REMOVAL SCRIPT ===\n\n";

try {
    // Get database instance
    $db = DatabaseManager::getInstance();
    $pdo = $db->getPlatformConnection();
    
    // Get all tenants
    $stmt = $pdo->query('SELECT id, company_name, subdomain, custom_domain, admin_email, status FROM tenants ORDER BY id');
    $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($tenants)) {
        echo "✓ No tenants found in database.\n";
        exit(0);
    }
    
    echo "Found " . count($tenants) . " tenant(s):\n\n";
    
    foreach ($tenants as $tenant) {
        echo "ID: {$tenant['id']}\n";
        echo "  Company: {$tenant['company_name']}\n";
        echo "  Subdomain: {$tenant['subdomain']}\n";
        echo "  Custom Domain: " . ($tenant['custom_domain'] ?: 'None') . "\n";
        echo "  Admin Email: {$tenant['admin_email']}\n";
        echo "  Status: {$tenant['status']}\n";
        echo "  ---\n";
    }
    
    echo "\nStarting deletion process...\n\n";
    
    // Initialize TenantManager
    $tenantManager = new TenantManager();
    
    // Delete each tenant
    $successCount = 0;
    $failCount = 0;
    
    foreach ($tenants as $tenant) {
        echo "Deleting tenant: {$tenant['company_name']} (ID: {$tenant['id']})...\n";
        
        try {
            // Use the deleteTenant method from TenantManager
            // Parameters: tenantId, deleteDatabase (true), deleteFiles (true)
            $result = $tenantManager->deleteTenant(
                $tenant['id'],
                true,  // Delete database
                true   // Delete files
            );
            
            if ($result['success']) {
                echo "  ✓ Successfully deleted\n";
                $successCount++;
            } else {
                echo "  ✗ Failed: " . ($result['message'] ?? 'Unknown error') . "\n";
                $failCount++;
            }
        } catch (Exception $e) {
            echo "  ✗ Error: " . $e->getMessage() . "\n";
            $failCount++;
        }
        
        echo "\n";
    }
    
    // Summary
    echo "=== DELETION SUMMARY ===\n";
    echo "Total tenants processed: " . count($tenants) . "\n";
    echo "Successfully deleted: $successCount\n";
    echo "Failed: $failCount\n";
    
    if ($failCount === 0) {
        echo "\n✓ All tenants removed successfully!\n";
    } else {
        echo "\n⚠ Some deletions failed. Check errors above.\n";
    }
    
} catch (Exception $e) {
    echo "✗ CRITICAL ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n";
