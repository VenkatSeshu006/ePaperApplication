<?php
/**
 * Simple Signup Test
 * Test just the core functionality
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Signup Test</h1>";

try {
    // Test the include files
    echo "Testing includes...<br>";
    require_once __DIR__ . '/shared/config/platform_config.php';
    echo "✅ Config loaded<br>";
    
    require_once __DIR__ . '/shared/classes/TenantManager.php';
    echo "✅ TenantManager class loaded<br>";
    
    // Test database connection
    echo "Testing database connection...<br>";
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . PLATFORM_DB_NAME . ";charset=" . DB_CHARSET,
        DB_USERNAME,
        DB_PASSWORD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Database connected<br>";
    
    // Test TenantManager creation
    echo "Testing TenantManager instantiation...<br>";
    $tenantManager = new TenantManager();
    echo "✅ TenantManager created<br>";
    
    // Test methods
    echo "Testing isSubdomainAvailable...<br>";
    $available = $tenantManager->isSubdomainAvailable('test-unique-subdomain-' . time());
    echo "✅ isSubdomainAvailable works: " . ($available ? 'true' : 'false') . "<br>";
    
    echo "Testing emailExists...<br>";
    $exists = $tenantManager->emailExists('test@nonexistent-email-' . time() . '.com');
    echo "✅ emailExists works: " . ($exists ? 'true' : 'false') . "<br>";
    
    // Test subscription plans
    echo "Testing subscription plans...<br>";
    $plans = SUBSCRIPTION_PLANS;
    echo "✅ Plans loaded: " . count($plans) . " plans available<br>";
    foreach ($plans as $key => $plan) {
        echo "  - $key: {$plan['name']} (\${$plan['price_monthly']}/month)<br>";
    }
    
    echo "<h2>✅ All core components working!</h2>";
    echo "<p>The signup system should work. If the button isn't working, it might be a JavaScript or form submission issue.</p>";
    
    // Show what the actual signup URL should be
    echo "<h3>Test Links:</h3>";
    echo "<a href='signup.php?plan=basic'>Test Basic Plan Signup</a><br>";
    echo "<a href='signup.php?plan=professional'>Test Professional Plan Signup</a><br>";
    echo "<a href='signup.php?plan=enterprise'>Test Enterprise Plan Signup</a><br>";
    
} catch (Exception $e) {
    echo "<h2>❌ Error Found:</h2>";
    echo "<div style='background: #ffe6e6; padding: 10px; border: 1px solid #ff0000; border-radius: 5px;'>";
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<strong>File:</strong> " . $e->getFile() . "<br>";
    echo "<strong>Line:</strong> " . $e->getLine() . "<br>";
    echo "</div>";
}
?>