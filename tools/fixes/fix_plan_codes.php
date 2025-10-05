<?php
/**
 * Fix Plan Codes in Subscription Plans
 * Updates existing plans with proper plan_code values
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Fix Plan Codes</h1>";

try {
    // Connect to database
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Select the platform database
    $pdo->exec("USE epaper_saas_platform");
    echo "✅ Connected to epaper_saas_platform database<br>";
    
    // Check current plans
    $stmt = $pdo->query("SELECT id, plan_code, name, price, storage_limit_gb FROM subscription_plans ORDER BY price");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Current Plans (before fix):</h2>";
    foreach ($plans as $plan) {
        echo "ID {$plan['id']}: plan_code='{$plan['plan_code']}', name='{$plan['name']}', price=\${$plan['price']}<br>";
    }
    
    // Update plan codes based on price or existing names
    echo "<h2>Updating Plan Codes:</h2>";
    
    foreach ($plans as $plan) {
        $newPlanCode = '';
        $price = floatval($plan['price']);
        
        if ($price <= 30) {
            $newPlanCode = 'basic';
        } elseif ($price <= 80) {
            $newPlanCode = 'professional';
        } else {
            $newPlanCode = 'enterprise';
        }
        
        // Update the plan code
        $updateStmt = $pdo->prepare("UPDATE subscription_plans SET plan_code = ? WHERE id = ?");
        $updateStmt->execute([$newPlanCode, $plan['id']]);
        
        echo "✅ Updated plan ID {$plan['id']} to plan_code '{$newPlanCode}'<br>";
    }
    
    // Show updated plans
    echo "<h2>Updated Plans:</h2>";
    $stmt = $pdo->query("SELECT id, plan_code, name, price, storage_limit_gb, status FROM subscription_plans ORDER BY price");
    $updatedPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($updatedPlans as $plan) {
        echo "✅ {$plan['plan_code']}: {$plan['name']} (\${$plan['price']}, {$plan['storage_limit_gb']}GB, {$plan['status']})<br>";
    }
    
    // Test the basic plan query
    echo "<h2>Testing Basic Plan Query:</h2>";
    $testStmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE plan_code = 'basic' AND status = 'active'");
    $testStmt->execute();
    $basicPlan = $testStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($basicPlan) {
        echo "✅ Basic plan query successful!<br>";
        echo "✅ Plan: {$basicPlan['name']}<br>";
        echo "✅ Price: \${$basicPlan['price']}<br>";
        echo "✅ Storage: {$basicPlan['storage_limit_gb']} GB<br>";
    } else {
        echo "❌ Basic plan query still failing<br>";
    }
    
    echo "<p><a href='../verification/test_tenant_creation.php'>🔗 Test Tenant Creation Now</a></p>";
    echo "<p><a href='../../signup.php?plan=basic'>🔗 Test Signup Process</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Database Error:</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>