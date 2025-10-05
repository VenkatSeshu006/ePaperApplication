<?php
/**
 * Quick Test for Customer Details Page
 * Tests database connection and displays tenant info
 */

// Check admin authentication first
session_start();

// Set a test admin session if not set (FOR TESTING ONLY!)
if (!isset($_SESSION['platform_admin_id'])) {
    $_SESSION['platform_admin_id'] = 1; // Test admin ID
    echo "<div style='background: yellow; padding: 10px; margin: 10px;'>⚠️ WARNING: Test admin session created. This is for testing only!</div>";
}

// Include required files
require_once '../../shared/config/platform_config.php';
require_once '../../shared/classes/DatabaseManager.php';

echo "<h1>Customer Details Page Test</h1>";
echo "<hr>";

// Get database connection
try {
    $dbManager = DatabaseManager::getInstance();
    $pdo = $dbManager->getPlatformConnection();
    echo "✅ Database connection successful<br>";
} catch (Exception $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Get tenant ID from URL
$tenantId = $_GET['id'] ?? 4; // Default to tenant ID 4
echo "Testing with Tenant ID: $tenantId<br><br>";

// Test query
try {
    $stmt = $pdo->prepare("
        SELECT t.*, 
               s.plan as subscription_plan,
               s.status as subscription_status,
               s.current_period_start,
               s.current_period_end,
               s.created_at as subscription_created
        FROM tenants t
        LEFT JOIN subscriptions s ON t.id = s.tenant_id
        WHERE t.id = ?
        ORDER BY s.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$tenantId]);
    $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tenant) {
        echo "✅ Tenant found!<br><br>";
        echo "<h2>Tenant Information:</h2>";
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        foreach ($tenant as $key => $value) {
            echo "<tr>";
            echo "<td><strong>" . htmlspecialchars($key) . "</strong></td>";
            echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<br><br>";
        echo "<h3>Test Links:</h3>";
        echo "<a href='details.php?id=$tenantId' style='padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>View Full Details Page</a>";
    } else {
        echo "❌ Tenant not found with ID: $tenantId";
    }
    
} catch (Exception $e) {
    echo "❌ Query failed: " . $e->getMessage();
}

echo "<br><br>";
echo "<h3>Available Tenants:</h3>";
try {
    $stmt = $pdo->query("SELECT id, company_name, subdomain, status FROM tenants ORDER BY id DESC");
    $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<ul>";
    foreach ($tenants as $t) {
        echo "<li>";
        echo "<a href='?id=" . $t['id'] . "'>" . htmlspecialchars($t['company_name']) . "</a> ";
        echo "(" . htmlspecialchars($t['subdomain']) . ") - ";
        echo "<span style='color: " . ($t['status'] === 'active' ? 'green' : 'red') . "'>" . $t['status'] . "</span>";
        echo " | <a href='details.php?id=" . $t['id'] . "'>View Details</a>";
        echo "</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "❌ Failed to list tenants: " . $e->getMessage();
}
?>
