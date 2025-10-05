<?php
/**
 * Database Migration: Add missing columns to subscription_plans table
 * Run this script if you're getting "Unknown column 'sort_order'" error
 */

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

echo "=================================================\n";
echo "Subscription Plans Table Update Script\n";
echo "=================================================\n\n";

try {
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    
    echo "Connected to database successfully!\n\n";
    
    // Check current table structure
    echo "Checking subscription_plans table structure...\n";
    $stmt = $platformConn->query("SHOW COLUMNS FROM subscription_plans");
    $existingColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Existing columns: " . implode(', ', $existingColumns) . "\n\n";
    
    $columnsToAdd = [];
    
    // Check for sort_order column
    if (!in_array('sort_order', $existingColumns)) {
        echo "❌ Missing column: sort_order\n";
        $columnsToAdd['sort_order'] = "ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 0 AFTER `is_active`";
    } else {
        echo "✅ Column exists: sort_order\n";
    }
    
    // Check for is_active column
    if (!in_array('is_active', $existingColumns)) {
        echo "❌ Missing column: is_active\n";
        $columnsToAdd['is_active'] = "ADD COLUMN `is_active` boolean NOT NULL DEFAULT TRUE AFTER `stripe_price_id_yearly`";
    } else {
        echo "✅ Column exists: is_active\n";
    }
    
    // Check for stripe price ID columns
    if (!in_array('stripe_price_id_monthly', $existingColumns)) {
        echo "❌ Missing column: stripe_price_id_monthly\n";
        $columnsToAdd['stripe_price_id_monthly'] = "ADD COLUMN `stripe_price_id_monthly` varchar(255) DEFAULT NULL AFTER `features`";
    } else {
        echo "✅ Column exists: stripe_price_id_monthly\n";
    }
    
    if (!in_array('stripe_price_id_yearly', $existingColumns)) {
        echo "❌ Missing column: stripe_price_id_yearly\n";
        $columnsToAdd['stripe_price_id_yearly'] = "ADD COLUMN `stripe_price_id_yearly` varchar(255) DEFAULT NULL AFTER `stripe_price_id_monthly`";
    } else {
        echo "✅ Column exists: stripe_price_id_yearly\n";
    }
    
    // Add missing columns
    if (!empty($columnsToAdd)) {
        echo "\n=================================================\n";
        echo "Adding missing columns...\n";
        echo "=================================================\n\n";
        
        foreach ($columnsToAdd as $columnName => $alterQuery) {
            try {
                $sql = "ALTER TABLE subscription_plans $alterQuery";
                echo "Executing: $sql\n";
                $platformConn->exec($sql);
                echo "✅ Successfully added column: $columnName\n\n";
            } catch (PDOException $e) {
                echo "❌ Error adding column $columnName: " . $e->getMessage() . "\n\n";
            }
        }
        
        // Add indexes if they don't exist
        echo "Adding indexes...\n";
        
        try {
            // Check if idx_is_active exists
            $indexCheck = $platformConn->query("SHOW INDEXES FROM subscription_plans WHERE Key_name = 'idx_is_active'");
            if ($indexCheck->rowCount() === 0) {
                $platformConn->exec("ALTER TABLE subscription_plans ADD KEY `idx_is_active` (`is_active`)");
                echo "✅ Added index: idx_is_active\n";
            } else {
                echo "✅ Index exists: idx_is_active\n";
            }
        } catch (PDOException $e) {
            echo "⚠️  Index idx_is_active: " . $e->getMessage() . "\n";
        }
        
        try {
            // Check if idx_sort_order exists
            $indexCheck = $platformConn->query("SHOW INDEXES FROM subscription_plans WHERE Key_name = 'idx_sort_order'");
            if ($indexCheck->rowCount() === 0) {
                $platformConn->exec("ALTER TABLE subscription_plans ADD KEY `idx_sort_order` (`sort_order`)");
                echo "✅ Added index: idx_sort_order\n";
            } else {
                echo "✅ Index exists: idx_sort_order\n";
            }
        } catch (PDOException $e) {
            echo "⚠️  Index idx_sort_order: " . $e->getMessage() . "\n";
        }
        
        echo "\n=================================================\n";
        echo "Update completed!\n";
        echo "=================================================\n\n";
        
    } else {
        echo "\n=================================================\n";
        echo "✅ All required columns exist!\n";
        echo "No updates needed.\n";
        echo "=================================================\n\n";
    }
    
    // Display final table structure
    echo "Final table structure:\n";
    $stmt = $platformConn->query("DESCRIBE subscription_plans");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    printf("%-30s %-20s %-10s %-10s\n", "Field", "Type", "Null", "Default");
    echo str_repeat("-", 80) . "\n";
    foreach ($columns as $column) {
        printf("%-30s %-20s %-10s %-10s\n", 
            $column['Field'], 
            $column['Type'], 
            $column['Null'], 
            $column['Default'] ?? 'NULL'
        );
    }
    
    echo "\n✅ Script completed successfully!\n";
    
} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
?>
