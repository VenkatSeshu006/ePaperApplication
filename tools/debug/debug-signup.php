<?php
/**
 * Debug Signup Form - Simple Test Version
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Debug Information</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>Form Data Received:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    try {
        echo "<h3>Testing Class Loading:</h3>";
        
        // Test if files exist
        $files = [
            'shared/config/platform_config.php',
            'shared/classes/TenantManager.php',
            'shared/classes/SubscriptionPlanManager.php',
            'shared/classes/EmailService.php'
        ];
        
        foreach ($files as $file) {
            if (file_exists(__DIR__ . '/' . $file)) {
                echo "✅ $file exists<br>";
            } else {
                echo "❌ $file NOT FOUND<br>";
            }
        }
        
        echo "<h3>Testing Includes:</h3>";
        require_once __DIR__ . '/shared/config/platform_config.php';
        echo "✅ Config loaded<br>";
        
        require_once __DIR__ . '/shared/classes/TenantManager.php';
        echo "✅ TenantManager loaded<br>";
        
        $tenantManager = new TenantManager();
        echo "✅ TenantManager created<br>";
        
        // Test database connection
        echo "<h3>Testing Database:</h3>";
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . PLATFORM_DB_NAME . ";charset=" . DB_CHARSET,
            DB_USERNAME,
            DB_PASSWORD,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        echo "✅ Database connection successful<br>";
        
        // Test subdomain availability
        $testSubdomain = $_POST['subdomain'] ?? 'test';
        $available = $tenantManager->isSubdomainAvailable($testSubdomain);
        echo "✅ Subdomain '$testSubdomain' available: " . ($available ? 'Yes' : 'No') . "<br>";
        
        echo "<h3>✅ All tests passed! Form should work.</h3>";
        
    } catch (Exception $e) {
        echo "<h3>❌ Error:</h3>";
        echo "<div style='color: red; background: #ffe6e6; padding: 10px; border-radius: 5px;'>";
        echo "<strong>Error:</strong> " . $e->getMessage() . "<br>";
        echo "<strong>File:</strong> " . $e->getFile() . "<br>";
        echo "<strong>Line:</strong> " . $e->getLine() . "<br>";
        echo "<strong>Stack trace:</strong><pre>" . $e->getTraceAsString() . "</pre>";
        echo "</div>";
    }
    
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Signup Form</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input[type="text"], input[type="email"], input[type="password"], select {
            width: 300px; padding: 8px; border: 1px solid #ccc; border-radius: 4px;
        }
        button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Debug Signup Form</h1>
    <p>This is a simple debug version to test the signup functionality.</p>
    
    <form method="POST">
        <div class="form-group">
            <label>Plan:</label>
            <select name="plan" required>
                <option value="basic">Basic ($29.99/month)</option>
                <option value="professional">Professional ($79.99/month)</option>
                <option value="enterprise">Enterprise ($199.99/month)</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Company Name:</label>
            <input type="text" name="company_name" value="Test Company" required>
        </div>
        
        <div class="form-group">
            <label>Subdomain:</label>
            <input type="text" name="subdomain" value="testcompany" required>
        </div>
        
        <div class="form-group">
            <label>Admin Name:</label>
            <input type="text" name="admin_name" value="Test Admin" required>
        </div>
        
        <div class="form-group">
            <label>Admin Email:</label>
            <input type="email" name="admin_email" value="admin@testcompany.com" required>
        </div>
        
        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="admin_password" value="testpassword123" required>
        </div>
        
        <div class="form-group">
            <input type="checkbox" name="terms" required> I agree to the terms
        </div>
        
        <button type="submit">Start Free Trial (Debug)</button>
    </form>
</body>
</html>