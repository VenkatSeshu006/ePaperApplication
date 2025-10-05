<?php
/**
 * Database Migration: Fix Subscription Plans Table
 * Checks and fixes the subscription_plans table structure
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Subscription Plans Table Fix</h1>";

try {
    // Connect to database
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Select the platform database
    $pdo->exec("USE epaper_saas_platform");
    echo "✅ Connected to epaper_saas_platform database<br>";
    
    // Check if subscription_plans table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'subscription_plans'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        echo "❌ subscription_plans table does not exist. Creating it...<br>";
        
        // Create the subscription_plans table
        $createTableSQL = "
        CREATE TABLE `subscription_plans` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `plan_code` varchar(50) NOT NULL,
          `plan_name` varchar(100) NOT NULL,
          `price_monthly` decimal(10,2) NOT NULL,
          `price_yearly` decimal(10,2) NOT NULL,
          `storage_limit` bigint(20) NOT NULL DEFAULT 5368709120,
          `max_editions` int(11) NOT NULL DEFAULT 50,
          `max_categories` int(11) NOT NULL DEFAULT 10,
          `analytics_retention_days` int(11) NOT NULL DEFAULT 90,
          `features` JSON NOT NULL,
          `is_active` tinyint(1) NOT NULL DEFAULT 1,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `plan_code_unique` (`plan_code`),
          KEY `idx_is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $pdo->exec($createTableSQL);
        echo "✅ Created subscription_plans table<br>";
        
        // Insert default plans
        $insertPlansSQL = "
        INSERT INTO `subscription_plans` (`plan_code`, `plan_name`, `price_monthly`, `price_yearly`, `storage_limit`, `max_editions`, `max_categories`, `analytics_retention_days`, `features`) VALUES
        ('basic', 'Basic', 29.99, 299.99, 5368709120, 50, 10, 90, '[\"basic_analytics\", \"standard_support\"]'),
        ('professional', 'Professional', 59.99, 599.99, 21474836480, 200, 25, 180, '[\"advanced_analytics\", \"priority_support\", \"custom_branding\"]'),
        ('enterprise', 'Enterprise', 149.99, 1499.99, 107374182400, 1000, 100, 365, '[\"premium_analytics\", \"dedicated_support\", \"custom_branding\", \"api_access\", \"white_label\"]');
        ";
        
        $pdo->exec($insertPlansSQL);
        echo "✅ Inserted default subscription plans<br>";
        
    } else {
        echo "✅ subscription_plans table exists<br>";
        
        // Check current table structure
        echo "<h2>Current Subscription Plans Table Structure:</h2>";
        $stmt = $pdo->query("DESCRIBE subscription_plans");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $existingColumns = [];
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $column) {
            $existingColumns[] = $column['Field'];
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check if plan_code column exists
        if (!in_array('plan_code', $existingColumns)) {
            echo "❌ Missing plan_code column. Adding it...<br>";
            
            // Add plan_code column
            $pdo->exec("ALTER TABLE subscription_plans ADD COLUMN plan_code varchar(50) NOT NULL AFTER id");
            $pdo->exec("ALTER TABLE subscription_plans ADD UNIQUE KEY plan_code_unique (plan_code)");
            echo "✅ Added plan_code column<br>";
            
            // Update existing records with plan codes
            $pdo->exec("UPDATE subscription_plans SET plan_code = 'basic' WHERE id = 1");
            $pdo->exec("UPDATE subscription_plans SET plan_code = 'professional' WHERE id = 2");
            $pdo->exec("UPDATE subscription_plans SET plan_code = 'enterprise' WHERE id = 3");
            echo "✅ Updated existing records with plan codes<br>";
        }
        
        // Check other required columns
        $requiredColumns = [
            'is_active' => 'tinyint(1) NOT NULL DEFAULT 1',
            'storage_limit' => 'bigint(20) NOT NULL DEFAULT 5368709120',
            'max_editions' => 'int(11) NOT NULL DEFAULT 50',
            'max_categories' => 'int(11) NOT NULL DEFAULT 10',
            'analytics_retention_days' => 'int(11) NOT NULL DEFAULT 90'
        ];
        
        foreach ($requiredColumns as $columnName => $columnDefinition) {
            if (!in_array($columnName, $existingColumns)) {
                echo "❌ Missing column: {$columnName}. Adding it...<br>";
                $pdo->exec("ALTER TABLE subscription_plans ADD COLUMN {$columnName} {$columnDefinition}");
                echo "✅ Added column: {$columnName}<br>";
            } else {
                echo "✅ Column exists: {$columnName}<br>";
            }
        }
    }
    
    // Check if we have data in the table
    echo "<h2>Checking Subscription Plans Data:</h2>";
    $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY plan_code");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($plans)) {
        echo "❌ No subscription plans found. Adding default plans...<br>";
        
        $insertPlansSQL = "
        INSERT INTO `subscription_plans` (`plan_code`, `plan_name`, `price_monthly`, `price_yearly`, `storage_limit`, `max_editions`, `max_categories`, `analytics_retention_days`, `features`, `is_active`) VALUES
        ('basic', 'Basic', 29.99, 299.99, 5368709120, 50, 10, 90, '[\"basic_analytics\", \"standard_support\"]', 1),
        ('professional', 'Professional', 59.99, 599.99, 21474836480, 200, 25, 180, '[\"advanced_analytics\", \"priority_support\", \"custom_branding\"]', 1),
        ('enterprise', 'Enterprise', 149.99, 1499.99, 107374182400, 1000, 100, 365, '[\"premium_analytics\", \"dedicated_support\", \"custom_branding\", \"api_access\", \"white_label\"]', 1);
        ";
        
        $pdo->exec($insertPlansSQL);
        echo "✅ Added default subscription plans<br>";
        
        // Refresh the plans list
        $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY plan_code");
        $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Plan Code</th><th>Plan Name</th><th>Monthly Price</th><th>Storage Limit</th><th>Active</th></tr>";
    foreach ($plans as $plan) {
        $storageGB = round($plan['storage_limit'] / (1024*1024*1024), 1);
        echo "<tr>";
        echo "<td>{$plan['plan_code']}</td>";
        echo "<td>{$plan['plan_name']}</td>";
        echo "<td>\${$plan['price_monthly']}</td>";
        echo "<td>{$storageGB} GB</td>";
        echo "<td>" . ($plan['is_active'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>✅ Subscription Plans Table Fixed!</h2>";
    echo "<p>Now testing the tenant creation query...</p>";
    
    // Test the query that was failing
    $testStmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE plan_code = 'basic' AND is_active = 1");
    $testStmt->execute();
    $basicPlan = $testStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($basicPlan) {
        echo "✅ Basic plan query successful: {$basicPlan['plan_name']}<br>";
        echo "✅ Storage limit: " . round($basicPlan['storage_limit'] / (1024*1024*1024), 1) . " GB<br>";
    } else {
        echo "❌ Basic plan query failed<br>";
    }
    
    echo "<p><a href='test_tenant_creation.php'>🔗 Test Tenant Creation Again</a></p>";
    echo "<p><a href='../../signup.php?plan=basic'>🔗 Test Signup Process</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Database Error:</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>