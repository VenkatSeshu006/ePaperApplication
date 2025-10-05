<?php
/**
 * Database Migration: Add Missing Columns to Tenants Table
 * Fixes the "storage_limit" column not found error
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Migration: Fix Tenants Table</h1>";

try {
    // Connect to database
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Select the platform database
    $pdo->exec("USE epaper_saas_platform");
    echo "✅ Connected to epaper_saas_platform database<br>";
    
    // Check current table structure
    echo "<h2>Current Tenants Table Structure:</h2>";
    $stmt = $pdo->query("DESCRIBE tenants");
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
    
    // Define required columns
    $requiredColumns = [
        'storage_limit' => 'bigint(20) NOT NULL DEFAULT 5368709120',
        'storage_used' => 'bigint(20) NOT NULL DEFAULT 0',
        'last_storage_check' => 'timestamp NULL DEFAULT NULL',
        'storage_warning_sent' => 'tinyint(1) NOT NULL DEFAULT 0',
        'trial_ends_at' => 'datetime DEFAULT NULL'
    ];
    
    echo "<h2>Adding Missing Columns:</h2>";
    $missingColumns = [];
    
    foreach ($requiredColumns as $columnName => $columnDefinition) {
        if (!in_array($columnName, $existingColumns)) {
            $missingColumns[] = $columnName;
            echo "❌ Missing column: {$columnName}<br>";
        } else {
            echo "✅ Column exists: {$columnName}<br>";
        }
    }
    
    if (empty($missingColumns)) {
        echo "<p><strong>✅ All required columns are present!</strong></p>";
    } else {
        echo "<h3>Adding Missing Columns:</h3>";
        
        foreach ($requiredColumns as $columnName => $columnDefinition) {
            if (in_array($columnName, $missingColumns)) {
                try {
                    $sql = "ALTER TABLE tenants ADD COLUMN {$columnName} {$columnDefinition}";
                    $pdo->exec($sql);
                    echo "✅ Added column: {$columnName}<br>";
                } catch (PDOException $e) {
                    echo "❌ Failed to add {$columnName}: " . $e->getMessage() . "<br>";
                }
            }
        }
    }
    
    // Add indexes if they don't exist
    echo "<h3>Checking Indexes:</h3>";
    $indexes = [
        'idx_storage_used' => 'CREATE INDEX idx_storage_used ON tenants (storage_used)',
        'idx_last_storage_check' => 'CREATE INDEX idx_last_storage_check ON tenants (last_storage_check)'
    ];
    
    foreach ($indexes as $indexName => $indexSQL) {
        try {
            $pdo->exec($indexSQL);
            echo "✅ Created index: {$indexName}<br>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
                echo "✅ Index already exists: {$indexName}<br>";
            } else {
                echo "❌ Failed to create index {$indexName}: " . $e->getMessage() . "<br>";
            }
        }
    }
    
    // Verify the table structure after migration
    echo "<h2>Updated Tenants Table Structure:</h2>";
    $stmt = $pdo->query("DESCRIBE tenants");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>✅ Migration Complete!</h2>";
    echo "<p>You can now try the signup process again.</p>";
    echo "<p><a href='../../signup.php?plan=basic'>Test Signup Process</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Database Error:</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please ensure:</p>";
    echo "<ul>";
    echo "<li>MySQL is running</li>";
    echo "<li>Database 'epaper_saas_platform' exists</li>";
    echo "<li>Database user has proper permissions</li>";
    echo "</ul>";
}
?>