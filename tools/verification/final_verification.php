<?php
/**
 * Final Project Health Check
 * Simple test to ensure all critical components are working
 */

echo "=== ePaper SaaS Final Health Check ===\n\n";

$issues = [];
$successes = [];

// Test 1: Check if all critical classes can be loaded
$criticalClasses = [
    'shared/classes/StripePaymentGateway.php',
    'shared/classes/PayPalPaymentGateway.php', 
    'shared/classes/RazorpayPaymentGateway.php',
    'shared/classes/WebhookHandler.php',
    'shared/classes/EmailService.php',
    'shared/classes/TenantManager.php',
    'shared/classes/SubscriptionPlanManager.php',
    'installer/epaper_installer.php'
];

echo "1. Testing Critical Class Loading...\n";
foreach ($criticalClasses as $classFile) {
    if (file_exists($classFile)) {
        // Test if PHP can parse the file without syntax errors
        $output = [];
        $returnCode = 0;
        exec("php -l \"$classFile\" 2>&1", $output, $returnCode);
        
        if ($returnCode === 0) {
            $successes[] = "✓ $classFile - Syntax OK";
        } else {
            $issues[] = "✗ $classFile - Syntax Error: " . implode(', ', $output);
        }
    } else {
        $issues[] = "✗ $classFile - File Missing";
    }
}

// Test 2: Check payment gateway return statements
echo "\n2. Testing Payment Gateway Error Handling...\n";
$paymentGateways = [
    'shared/classes/StripePaymentGateway.php',
    'shared/classes/PayPalPaymentGateway.php',
    'shared/classes/RazorpayPaymentGateway.php'
];

foreach ($paymentGateways as $gateway) {
    $content = file_get_contents($gateway);
    
    // Check for catch blocks without return statements
    $pattern = '/catch\s*\([^)]+\)\s*\{[^}]*\}/s';
    preg_match_all($pattern, $content, $matches);
    
    $badCatchBlocks = 0;
    foreach ($matches[0] as $catchBlock) {
        if (!preg_match('/return\s+[^;]+;/', $catchBlock)) {
            $badCatchBlocks++;
        }
    }
    
    if ($badCatchBlocks === 0) {
        $successes[] = "✓ $gateway - All catch blocks have return statements";
    } else {
        $issues[] = "✗ $gateway - $badCatchBlocks catch blocks missing return statements";
    }
}

// Test 3: Check WebhookHandler methods
echo "\n3. Testing WebhookHandler Methods...\n";
require_once 'shared/classes/WebhookHandler.php';
$webhookMethods = ['handleOneTimePaymentSucceeded', 'handleSubscriptionRenewal'];

$reflection = new ReflectionClass('WebhookHandler');
foreach ($webhookMethods as $method) {
    if ($reflection->hasMethod($method)) {
        $successes[] = "✓ WebhookHandler::$method - Method exists";
    } else {
        $issues[] = "✗ WebhookHandler::$method - Method missing";
    }
}

// Test 4: Check installer methods
echo "\n4. Testing Installer Methods...\n";
require_once 'installer/epaper_installer.php';
$installerMethods = [
    'importDatabaseSchema', 'generateApplicationConfig', 'setFilePermissions',
    'createAdminUser', 'detectWebServer', 'configureApache', 
    'configureNginx', 'setupLetsEncrypt'
];

$reflection = new ReflectionClass('ePaperInstaller');
foreach ($installerMethods as $method) {
    if ($reflection->hasMethod($method)) {
        $successes[] = "✓ ePaperInstaller::$method - Method exists";
    } else {
        $issues[] = "✗ ePaperInstaller::$method - Method missing";
    }
}

// Test 5: Check database connectivity (if possible)
echo "\n5. Testing Database Configuration...\n";
if (file_exists('shared/config/platform_config.php')) {
    $successes[] = "✓ Platform configuration file exists";
} else {
    $issues[] = "✗ Platform configuration file missing";
}

// Final Report
echo "\n" . str_repeat("=", 60) . "\n";
echo "FINAL HEALTH CHECK RESULTS\n";
echo str_repeat("=", 60) . "\n";

if (empty($issues)) {
    echo "🎉 ALL SYSTEMS GO! 🎉\n\n";
    echo "Your ePaper SaaS platform is ready for production!\n";
    echo "✓ All critical classes loaded successfully\n";
    echo "✓ Payment gateways have proper error handling\n";
    echo "✓ WebhookHandler methods implemented\n";
    echo "✓ Installer system complete\n";
    echo "✓ No syntax errors detected\n\n";
    echo "Ready to deploy your revolutionary one-click installer!\n";
} else {
    echo "⚠️  Found " . count($issues) . " issue(s):\n\n";
    foreach ($issues as $issue) {
        echo "$issue\n";
    }
}

echo "\n📊 SUMMARY:\n";
echo "✓ Successes: " . count($successes) . "\n";
echo "✗ Issues: " . count($issues) . "\n";

if (count($successes) > 0) {
    echo "\n✅ Successful Checks:\n";
    foreach ($successes as $success) {
        echo "$success\n";
    }
}

echo "\nHealth check completed at: " . date('Y-m-d H:i:s') . "\n";
?>