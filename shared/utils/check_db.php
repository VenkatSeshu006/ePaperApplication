<?php
require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/DatabaseManager.php';

try {
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    
    echo "<h2>Database Connection: SUCCESS</h2>";
    echo "<p>Connected to platform database</p>";
    
    // Check what tables exist
    $stmt = $platformConn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Existing Tables (" . count($tables) . " total):</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>" . htmlspecialchars($table) . "</li>";
    }
    echo "</ul>";
    
    // Check specifically for payment tables
    $paymentTables = [
        'payment_transactions',
        'tenant_subscriptions', 
        'subscription_plans',
        'payment_methods',
        'billing_cycles',
        'webhook_logs'
    ];
    
    echo "<h3>Payment System Tables Status:</h3>";
    echo "<ul>";
    foreach ($paymentTables as $table) {
        $exists = in_array($table, $tables);
        $status = $exists ? "✅ EXISTS" : "❌ MISSING";
        echo "<li><strong>$table</strong>: $status</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<h2>Database Connection: FAILED</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>