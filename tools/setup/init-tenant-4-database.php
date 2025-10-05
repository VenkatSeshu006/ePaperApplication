<?php
/**
 * Initialize Tenant Database for Tenant ID 4
 * Creates the database structure for epaper_tenant_4
 */

require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/DatabaseManager.php';

try {
    $dbManager = DatabaseManager::getInstance();
    $tenantId = 4;
    $dbName = 'epaper_tenant_4';
    
    echo "<h2>Initializing Database: $dbName</h2>";
    
    // Get connection to tenant database
    $tenantConn = $dbManager->getTenantConnection($tenantId);
    
    echo "<p>✅ Connected to $dbName</p>";
    
    // Read and execute SQL schema
    $sqlFile = __DIR__ . '/ePaper/ePaper.sql';
    $sql = file_get_contents($sqlFile);
    
    // Remove the problematic first line
    $lines = explode("\n", $sql);
    array_shift($lines); // Remove first line
    $sql = implode("\n", $lines);
    
    echo "<p>📄 SQL file loaded: " . strlen($sql) . " bytes</p>";
    
    // Split into individual statements
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^(--|\/\*|\*|$)/', $stmt);
        }
    );
    
    echo "<p>📝 Found " . count($statements) . " SQL statements</p>";
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $index => $statement) {
        try {
            if (!empty(trim($statement))) {
                $tenantConn->exec($statement . ';');
                $successCount++;
            }
        } catch (PDOException $e) {
            // Check if it's just a "table already exists" error
            if (strpos($e->getMessage(), 'already exists') === false) {
                echo "<p style='color: orange;'>⚠️ Statement " . ($index + 1) . ": " . $e->getMessage() . "</p>";
                $errorCount++;
            } else {
                $successCount++;
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>✅ Database Initialization Complete!</h3>";
    echo "<p><strong>Success:</strong> $successCount statements executed</p>";
    
    if ($errorCount > 0) {
        echo "<p style='color: orange;'><strong>Warnings:</strong> $errorCount statements had issues</p>";
    }
    
    // Verify tables were created
    $stmt = $tenantConn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h4>📋 Created Tables (" . count($tables) . "):</h4>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    echo "<hr>";
    echo "<p><a href='platform-admin/customers/storage.php?id=4'>→ View Tenant Storage</a></p>";
    echo "<p><a href='platform-admin/monitoring/storage.php'>→ Storage Management</a></p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Initialize Tenant Database</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
        h2 { color: #333; }
        h3 { color: #28a745; }
        p { margin: 10px 0; }
        ul { background: #f8f9fa; padding: 20px; border-radius: 5px; }
        li { margin: 5px 0; }
        a { color: #007bff; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
</body>
</html>
