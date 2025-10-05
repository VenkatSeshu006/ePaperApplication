<?php
/**
 * Quick Database Setup Script
 * Creates the platform database if it doesn't exist
 */

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$platform_db = 'epaper_saas_platform';

try {
    // Connect to MySQL server
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connected to MySQL server\n";
    
    // Check if platform database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '$platform_db'");
    if ($stmt->rowCount() == 0) {
        echo "❌ Platform database '$platform_db' does not exist\n";
        echo "📝 Creating platform database...\n";
        
        // Read and execute the platform database schema
        $sqlFile = __DIR__ . '/platform_database.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            
            // Split SQL into individual statements
            $statements = explode(';', $sql);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    try {
                        $pdo->exec($statement);
                    } catch (PDOException $e) {
                        // Continue on non-critical errors like "database already exists"
                        if (strpos($e->getMessage(), 'already exists') === false) {
                            throw $e;
                        }
                    }
                }
            }
            
            echo "✅ Platform database created successfully!\n";
        } else {
            echo "❌ SQL file not found: $sqlFile\n";
        }
    } else {
        echo "✅ Platform database '$platform_db' already exists\n";
    }
    
    // Test connection to platform database
    $platformPdo = new PDO("mysql:host=$host;dbname=$platform_db;charset=utf8mb4", $username, $password);
    $platformPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if required tables exist
    $requiredTables = ['tenants', 'subscriptions', 'subscription_plans', 'payments'];
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $stmt = $platformPdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() == 0) {
            $missingTables[] = $table;
        }
    }
    
    if (empty($missingTables)) {
        echo "✅ All required tables exist\n";
        
        // Check if subscription plans are populated
        $stmt = $platformPdo->query("SELECT COUNT(*) FROM subscription_plans");
        $planCount = $stmt->fetchColumn();
        
        if ($planCount == 0) {
            echo "📝 Adding default subscription plans...\n";
            
            $plans = [
                ['basic', 'Basic', 29.99, 299.99, 5368709120, 50, 10, 90],
                ['professional', 'Professional', 79.99, 799.99, 21474836480, 200, 50, 365],
                ['enterprise', 'Enterprise', 199.99, 1999.99, 107374182400, -1, -1, -1]
            ];
            
            $insertStmt = $platformPdo->prepare("
                INSERT INTO subscription_plans 
                (plan_code, plan_name, price_monthly, price_yearly, storage_limit, max_editions, max_categories, analytics_retention_days, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            
            foreach ($plans as $plan) {
                $insertStmt->execute($plan);
            }
            
            echo "✅ Default subscription plans added\n";
        } else {
            echo "✅ Subscription plans already exist ($planCount plans)\n";
        }
        
    } else {
        echo "❌ Missing tables: " . implode(', ', $missingTables) . "\n";
        echo "🔧 Please run the complete platform_database.sql script\n";
    }
    
    echo "\n🎉 Database setup complete!\n";
    echo "🔗 You can now test the subscription at: http://localhost/epaper-saas/signup.php\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>