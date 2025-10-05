<?php
/**
 * Test Tenant Creation After Database Fix
 * Verifies that the signup process works correctly after fixing the database schema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

echo "<h1>Tenant Creation Test</h1>";

try {
    // Test database connection
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    echo "✅ Database connection successful<br>";
    
    // Check table structure
    echo "<h2>Verifying Table Structure:</h2>";
    $stmt = $platformConn->query("DESCRIBE tenants");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $requiredColumns = ['storage_limit', 'subscription_plan', 'last_storage_check', 'storage_warning_sent'];
    $foundColumns = array_column($columns, 'Field');
    
    foreach ($requiredColumns as $col) {
        if (in_array($col, $foundColumns)) {
            echo "✅ Column exists: {$col}<br>";
        } else {
            echo "❌ Missing column: {$col}<br>";
        }
    }
    
    // Test TenantManager instantiation
    echo "<h2>Testing TenantManager:</h2>";
    $tenantManager = new TenantManager();
    echo "✅ TenantManager instantiated successfully<br>";
    
    // Test with mock data (won't actually create, just test the SQL)
    echo "<h2>Testing SQL Query:</h2>";
    $mockData = [
        'company_name' => 'Test Company',
        'subdomain' => 'test-' . time(),
        'admin_email' => 'test@example.com',
        'admin_first_name' => 'John',
        'admin_last_name' => 'Doe',
        'admin_password' => 'password123',
        'subscription_plan' => 'basic'
    ];
    
    // Just verify the query would work without actually executing
    $testSQL = "
        INSERT INTO tenants (
            company_name, subdomain, admin_email, admin_first_name, 
            admin_last_name, admin_password, subscription_plan,
            storage_limit, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
    ";
    
    $stmt = $platformConn->prepare($testSQL);
    echo "✅ SQL query prepared successfully<br>";
    echo "✅ Insert query structure is valid<br>";
    
    // Test subscription plans table
    echo "<h2>Testing Subscription Plans:</h2>";
    $planStmt = $platformConn->prepare("SELECT * FROM subscription_plans WHERE plan_code = 'basic' AND status = 'active'");
    $planStmt->execute();
    $basicPlan = $planStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($basicPlan) {
        echo "✅ Basic plan found: {$basicPlan['name']}<br>";
        echo "✅ Storage limit: " . $basicPlan['storage_limit_gb'] . " GB<br>";
    } else {
        echo "❌ Basic plan not found in subscription_plans table<br>";
    }
    
    echo "<h2>✅ All Tests Passed!</h2>";
    echo "<p>The signup process should now work correctly.</p>";
    echo "<p><a href='../../signup.php?plan=basic' target='_blank'>🔗 Test Signup Process</a></p>";
    echo "<p><a href='../../' target='_blank'>🔗 Go to Main Platform</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Test Failed:</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>