<?php
/**
 * Check Subscription Plans Table Schema
 * 
 * This script checks what columns exist in the subscription_plans table
 * and shows sample data to help identify schema issues.
 */

require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

echo "<h1>Subscription Plans Table Schema Check</h1>";
echo "<hr>";

try {
    $dbManager = new DatabaseManager();
    $platformConn = $dbManager->getPlatformConnection();
    
    echo "<h2>1. Available Columns</h2>";
    $columnsStmt = $platformConn->query("SHOW COLUMNS FROM subscription_plans");
    $columns = $columnsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>{$column['Field']}</strong></td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>2. Column Analysis</h2>";
    $columnNames = array_column($columns, 'Field');
    
    $expectedColumns = [
        'sort_order' => 'For ordering plans in the UI',
        'is_active' => 'For filtering active/inactive plans',
        'status' => 'Alternative to is_active',
        'price_monthly' => 'Monthly pricing',
        'price_yearly' => 'Annual pricing',
        'price' => 'Generic price field',
        'stripe_price_id_monthly' => 'Stripe monthly price ID',
        'stripe_price_id_yearly' => 'Stripe yearly price ID'
    ];
    
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Column Name</th><th>Status</th><th>Purpose</th></tr>";
    foreach ($expectedColumns as $colName => $purpose) {
        $exists = in_array($colName, $columnNames);
        $status = $exists ? "<span style='color: green;'>✓ EXISTS</span>" : "<span style='color: red;'>✗ MISSING</span>";
        echo "<tr><td><strong>$colName</strong></td><td>$status</td><td>$purpose</td></tr>";
    }
    echo "</table>";
    
    echo "<h2>3. Sample Data (First 5 Plans)</h2>";
    $dataStmt = $platformConn->query("SELECT * FROM subscription_plans LIMIT 5");
    $sampleData = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($sampleData)) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr>";
        foreach (array_keys($sampleData[0]) as $header) {
            echo "<th>$header</th>";
        }
        echo "</tr>";
        
        foreach ($sampleData as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p><em>No data in subscription_plans table</em></p>";
    }
    
    echo "<h2>4. Recommendations</h2>";
    $missingColumns = [];
    foreach ($expectedColumns as $colName => $purpose) {
        if (!in_array($colName, $columnNames)) {
            $missingColumns[] = $colName;
        }
    }
    
    if (!empty($missingColumns)) {
        echo "<div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107;'>";
        echo "<h3>⚠️ Missing Columns Detected</h3>";
        echo "<p>The following columns are missing: <strong>" . implode(', ', $missingColumns) . "</strong></p>";
        echo "<p>You should run: <code>/tools/setup/update_subscription_plans_table.php</code></p>";
        echo "<p>Or manually add these columns using the SQL in <code>tools/setup/SUBSCRIPTION_PLANS_FIX.md</code></p>";
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; padding: 15px; border-left: 4px solid #28a745;'>";
        echo "<h3>✓ All Expected Columns Present</h3>";
        echo "<p>Your subscription_plans table has all the expected columns.</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p><small>Generated: " . date('Y-m-d H:i:s') . "</small></p>";
