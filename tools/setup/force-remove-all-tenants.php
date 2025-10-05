<?php
/**
 * Force Remove All Tenants - Direct Database Cleanup
 * This script bypasses the TenantManager and directly removes all tenant data
 */

require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

echo "\n=== FORCE TENANT REMOVAL ===\n\n";

try {
    $db = DatabaseManager::getInstance();
    $pdo = $db->getPlatformConnection();
    
    // Get all tenants
    $stmt = $pdo->query('SELECT id, company_name, subdomain FROM tenants ORDER BY id');
    $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($tenants)) {
        echo "✓ No tenants found.\n";
        exit(0);
    }
    
    echo "Found " . count($tenants) . " tenant(s) to remove:\n\n";
    foreach ($tenants as $t) {
        echo "  - ID {$t['id']}: {$t['company_name']} ({$t['subdomain']})\n";
    }
    
    echo "\nStarting cleanup...\n\n";
    
    $successCount = 0;
    $dbCount = 0;
    $dirCount = 0;
    
    foreach ($tenants as $tenant) {
        $tenantId = $tenant['id'];
        $subdomain = $tenant['subdomain'];
        $companyName = $tenant['company_name'];
        
        echo "Processing tenant {$tenantId}: {$companyName}...\n";
        
        // 1. Drop database if it exists
        $dbName = "epaper_tenant_" . $tenantId;
        try {
            $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
            echo "  ✓ Database '$dbName' dropped\n";
            $dbCount++;
        } catch (Exception $e) {
            echo "  ⚠ Database error: " . $e->getMessage() . "\n";
        }
        
        // 2. Delete tenant directory if it exists
        $tenantDir = __DIR__ . '/../../tenants/' . $subdomain;
        if (is_dir($tenantDir)) {
            try {
                deleteDirectory($tenantDir);
                echo "  ✓ Directory deleted: $subdomain\n";
                $dirCount++;
            } catch (Exception $e) {
                echo "  ⚠ Directory error: " . $e->getMessage() . "\n";
            }
        } else {
            echo "  - Directory not found: $subdomain\n";
        }
        
        // 3. Delete related records (ignore errors for missing tables)
        try {
            // Delete subscriptions
            $stmt = $pdo->prepare("DELETE FROM subscriptions WHERE tenant_id = ?");
            $stmt->execute([$tenantId]);
            
            // Delete storage logs (if table exists)
            try {
                $stmt = $pdo->prepare("DELETE FROM storage_logs WHERE tenant_id = ?");
                $stmt->execute([$tenantId]);
            } catch (Exception $e) {
                // Table might not exist, ignore
            }
            
            // Delete from tenants table
            $stmt = $pdo->prepare("DELETE FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            
            echo "  ✓ Database records deleted\n";
            $successCount++;
            
        } catch (Exception $e) {
            echo "  ✗ Record deletion error: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    // Verify cleanup
    $remaining = $pdo->query('SELECT COUNT(*) FROM tenants')->fetchColumn();
    
    echo "=== CLEANUP SUMMARY ===\n";
    echo "Tenants processed: " . count($tenants) . "\n";
    echo "Records deleted: $successCount\n";
    echo "Databases dropped: $dbCount\n";
    echo "Directories deleted: $dirCount\n";
    echo "Remaining tenants: $remaining\n";
    
    if ($remaining == 0) {
        echo "\n✓ All tenants successfully removed!\n";
    } else {
        echo "\n⚠ Some tenants remain. Manual cleanup may be needed.\n";
    }
    
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n";

/**
 * Recursively delete directory
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) {
        return;
    }
    
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item == '.' || $item == '..') {
            continue;
        }
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }
    
    rmdir($dir);
}
