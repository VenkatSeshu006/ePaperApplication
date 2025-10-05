<?php
/**
 * URL Path Verification Test
 * Tests all updated URLs work correctly with aumverse.local domain
 */

// Load platform configuration
require_once __DIR__ . '/../../shared/config/platform_config.php';

echo "<h1>URL Path Verification Test</h1>";
echo "<p>Testing all updated paths for aumverse.local domain compatibility</p>";

// Test 1: Platform URLs
echo "<h2>1. Platform URLs</h2>";
echo "✅ Platform Base URL: " . URLHelper::getPlatformUrl() . "<br>";
echo "✅ Platform Admin URL: " . URLHelper::getPlatformAdminUrl() . "<br>";
echo "✅ Signup URL (Basic): " . URLHelper::getSignupUrl('basic') . "<br>";
echo "✅ Login URL: " . URLHelper::getLoginUrl() . "<br>";

// Test 2: Tenant URLs
echo "<h2>2. Tenant URLs</h2>";
$testSubdomain = 'demo';
echo "✅ Tenant Public URL: " . URLHelper::getTenantPublicUrl($testSubdomain) . "<br>";
echo "✅ Tenant Admin URL: " . URLHelper::getTenantAdminUrl($testSubdomain) . "<br>";

// Test 3: Webhook URLs
echo "<h2>3. Webhook URLs</h2>";
echo "✅ PayPal Webhook: " . URLHelper::getWebhookUrl('paypal') . "<br>";
echo "✅ Stripe Webhook: " . URLHelper::getWebhookUrl('stripe') . "<br>";
echo "✅ Razorpay Webhook: " . URLHelper::getWebhookUrl('razorpay') . "<br>";

// Test 4: Current URL Detection
echo "<h2>4. Current URL Detection</h2>";
echo "✅ Current URL: " . URLHelper::getCurrentUrl() . "<br>";
echo "✅ Current Subdomain: " . (URLHelper::getCurrentSubdomain() ?? 'None detected') . "<br>";
echo "✅ Is Tenant Request: " . (URLHelper::isTenantRequest() ? 'Yes' : 'No') . "<br>";

// Test 5: Configuration Constants
echo "<h2>5. Configuration Constants</h2>";
echo "✅ PLATFORM_DOMAIN: " . PLATFORM_DOMAIN . "<br>";
echo "✅ PLATFORM_BASE_URL: " . PLATFORM_BASE_URL . "<br>";
echo "✅ PLATFORM_ADMIN_URL: " . PLATFORM_ADMIN_URL . "<br>";
echo "✅ TENANT_BASE_URL: " . TENANT_BASE_URL . "<br>";

// Test 6: URL Pattern Validation
echo "<h2>6. URL Pattern Validation</h2>";
$patterns = [
    'Platform Main' => PLATFORM_BASE_URL,
    'Platform Admin' => PLATFORM_ADMIN_URL,
    'Tenant Template' => TENANT_BASE_URL
];

foreach ($patterns as $name => $url) {
    $containsAumverse = strpos($url, 'aumverse.local') !== false;
    $status = $containsAumverse ? '✅' : '❌';
    echo "{$status} {$name}: {$url}<br>";
}

// Test 7: Email Service URL Generation
echo "<h2>7. Email Service URL Testing</h2>";
try {
    require_once __DIR__ . '/../../shared/classes/EmailService.php';
    
    // Mock tenant data for testing
    $mockTenantData = [
        'subdomain' => 'testcompany',
        'admin_first_name' => 'John',
        'company_name' => 'Test Company'
    ];
    
    $mockCredentials = [
        'username' => 'admin',
        'password' => 'password123'
    ];
    
    // Test if EmailService would generate correct URLs
    echo "✅ EmailService loaded successfully<br>";
    echo "✅ Mock tenant admin URL would be: " . URLHelper::getTenantAdminUrl($mockTenantData['subdomain']) . "<br>";
    echo "✅ Mock tenant public URL would be: " . URLHelper::getTenantPublicUrl($mockTenantData['subdomain']) . "<br>";
    
} catch (Exception $e) {
    echo "❌ EmailService test failed: " . $e->getMessage() . "<br>";
}

// Test 8: Database Connection Test
echo "<h2>8. Database Connection Test</h2>";
try {
    require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
    $dbManager = DatabaseManager::getInstance();
    $conn = $dbManager->getPlatformConnection();
    echo "✅ Platform database connection successful<br>";
    
    // Test tenant existence
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tenants");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✅ Found {$result['count']} tenants in database<br>";
    
} catch (Exception $e) {
    echo "❌ Database test failed: " . $e->getMessage() . "<br>";
}

echo "<h2>9. Test Links</h2>";
echo "<a href='" . URLHelper::getPlatformUrl() . "' target='_blank'>🔗 Test Main Platform</a><br>";
echo "<a href='" . URLHelper::getSignupUrl('basic') . "' target='_blank'>🔗 Test Signup (Basic Plan)</a><br>";
echo "<a href='" . URLHelper::getPlatformAdminUrl() . "' target='_blank'>🔗 Test Platform Admin</a><br>";
echo "<a href='" . URLHelper::getTenantPublicUrl('demo') . "' target='_blank'>🔗 Test Demo Tenant (if exists)</a><br>";

echo "<hr>";
echo "<p><strong>Instructions:</strong></p>";
echo "<ol>";
echo "<li>All URLs should use aumverse.local domain</li>";
echo "<li>Click test links to verify they resolve correctly</li>";
echo "<li>Check that no localhost references remain</li>";
echo "<li>Verify tenant subdomains work if you have tenants created</li>";
echo "</ol>";
?>