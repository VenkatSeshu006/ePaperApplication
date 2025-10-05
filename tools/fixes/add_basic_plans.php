<?php
/**
 * Quick Fix: Add Basic Subscription Plans
 * Adds basic plans to subscription_plans table if they don't exist
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Quick Fix: Add Basic Subscription Plans</h1>";

try {
    // Connect to database
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Select the platform database
    $pdo->exec("USE epaper_saas_platform");
    echo "✅ Connected to epaper_saas_platform database<br>";
    
    // Check existing plans
    $stmt = $pdo->query("SELECT * FROM subscription_plans");
    $existingPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Current Plans:</h2>";
    if (empty($existingPlans)) {
        echo "❌ No plans found<br>";
    } else {
        foreach ($existingPlans as $plan) {
            echo "• {$plan['plan_code']}: {$plan['name']} (\${$plan['price']}, {$plan['storage_limit_gb']}GB, {$plan['status']})<br>";
        }
    }
    
    // Check if we have the basic plans we need
    $requiredPlans = ['basic', 'professional', 'enterprise'];
    $existingPlanCodes = array_column($existingPlans, 'plan_code');
    
    $missingPlans = array_diff($requiredPlans, $existingPlanCodes);
    
    if (!empty($missingPlans)) {
        echo "<h2>Adding Missing Plans:</h2>";
        
        $planData = [
            'basic' => [
                'name' => 'Basic Plan',
                'description' => 'Perfect for small newspapers and blogs',
                'price' => 29.99,
                'storage_limit_gb' => 5,
                'max_users' => 5,
                'features' => 'Basic analytics, Standard support',
                'trial_days' => 14
            ],
            'professional' => [
                'name' => 'Professional Plan', 
                'description' => 'Ideal for growing news organizations',
                'price' => 59.99,
                'storage_limit_gb' => 20,
                'max_users' => 15,
                'features' => 'Advanced analytics, Priority support, Custom branding',
                'trial_days' => 14
            ],
            'enterprise' => [
                'name' => 'Enterprise Plan',
                'description' => 'For large news organizations',
                'price' => 149.99,
                'storage_limit_gb' => 100,
                'max_users' => 50,
                'features' => 'Premium analytics, Dedicated support, White label, API access',
                'trial_days' => 14
            ]
        ];
        
        foreach ($missingPlans as $planCode) {
            if (isset($planData[$planCode])) {
                $plan = $planData[$planCode];
                
                $insertStmt = $pdo->prepare("
                    INSERT INTO subscription_plans (
                        plan_code, name, description, price, storage_limit_gb, 
                        max_users, features, trial_days, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
                ");
                
                $insertStmt->execute([
                    $planCode,
                    $plan['name'],
                    $plan['description'],
                    $plan['price'],
                    $plan['storage_limit_gb'],
                    $plan['max_users'],
                    $plan['features'],
                    $plan['trial_days']
                ]);
                
                echo "✅ Added {$planCode} plan<br>";
            }
        }
    } else {
        echo "<h2>✅ All required plans exist</h2>";
    }
    
    // Ensure basic plan is active
    $pdo->exec("UPDATE subscription_plans SET status = 'active' WHERE plan_code = 'basic'");
    echo "✅ Ensured basic plan is active<br>";
    
    // Test the query that was failing
    echo "<h2>Testing Basic Plan Query:</h2>";
    $testStmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE plan_code = 'basic' AND status = 'active'");
    $testStmt->execute();
    $basicPlan = $testStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($basicPlan) {
        echo "✅ Basic plan query successful: {$basicPlan['name']}<br>";
        echo "✅ Price: \${$basicPlan['price']}<br>";
        echo "✅ Storage: {$basicPlan['storage_limit_gb']} GB<br>";
        echo "✅ Status: {$basicPlan['status']}<br>";
    } else {
        echo "❌ Basic plan query still failing<br>";
    }
    
    echo "<h2>Final Plans List:</h2>";
    $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY plan_code");
    $allPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allPlans as $plan) {
        echo "✅ {$plan['plan_code']}: {$plan['name']} (\${$plan['price']}, {$plan['storage_limit_gb']}GB, {$plan['status']})<br>";
    }
    
    echo "<p><a href='../verification/test_tenant_creation.php'>🔗 Test Tenant Creation Now</a></p>";
    echo "<p><a href='../../signup.php?plan=basic'>🔗 Test Signup Process</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Database Error:</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>