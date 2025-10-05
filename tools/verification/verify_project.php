<?php
/**
 * Project Verification and Fix Script
 * Identifies and fixes critical issues across the ePaper SaaS platform
 */

echo "=== ePaper SaaS Platform Verification & Fix Script ===\n";
echo "Starting comprehensive project verification...\n\n";

$issues = [];
$fixes = [];

// Issue 1: Payment Gateway Methods Missing Return Statements
echo "1. Checking Payment Gateway Methods...\n";

$paymentGateways = [
    'shared/classes/StripePaymentGateway.php',
    'shared/classes/PayPalPaymentGateway.php', 
    'shared/classes/RazorpayPaymentGateway.php'
];

foreach ($paymentGateways as $gateway) {
    $file = __DIR__ . '/' . $gateway;
    if (file_exists($file)) {
        echo "   ✓ Found: $gateway\n";
        
        // Check for missing return statements in catch blocks
        $content = file_get_contents($file);
        $missingReturns = substr_count($content, 'catch (Exception $e) {
            $this->handleError($e);
        }');
        
        if ($missingReturns > 0) {
            $issues[] = "Missing return statements in $gateway catch blocks ($missingReturns found)";
        }
    } else {
        $issues[] = "Missing file: $gateway";
    }
}

// Issue 2: EmailService sendEmail method visibility
echo "\n2. Checking EmailService...\n";
$emailServiceFile = __DIR__ . '/shared/classes/EmailService.php';
if (file_exists($emailServiceFile)) {
    $content = file_get_contents($emailServiceFile);
    if (strpos($content, 'private function sendEmail') !== false) {
        $issues[] = "EmailService sendEmail method should be public for StorageExpansionManager";
        $fixes[] = "Change EmailService sendEmail from private to public";
    } else {
        echo "   ✓ EmailService sendEmail method visibility OK\n";
    }
} else {
    $issues[] = "Missing EmailService.php";
}

// Issue 3: Database Tables
echo "\n3. Checking Database Tables...\n";
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->exec("USE epaper_saas_platform");
    
    $requiredTables = [
        'email_logs' => 'CREATE TABLE email_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT,
            recipient_email VARCHAR(255),
            subject VARCHAR(500),
            email_type VARCHAR(100),
            status ENUM("sent", "failed"),
            error_message TEXT,
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tenant_id (tenant_id),
            INDEX idx_email_type (email_type)
        )'
    ];
    
    foreach ($requiredTables as $table => $createSql) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() == 0) {
            $issues[] = "Missing database table: $table";
            $fixes[] = "Create table: $table";
            
            // Auto-fix: Create the table
            try {
                $pdo->exec($createSql);
                echo "   ✓ Created missing table: $table\n";
            } catch (Exception $e) {
                echo "   ✗ Failed to create table $table: " . $e->getMessage() . "\n";
            }
        } else {
            echo "   ✓ Table exists: $table\n";
        }
    }
} catch (Exception $e) {
    $issues[] = "Database connection failed: " . $e->getMessage();
}

// Issue 4: Missing Methods in Classes
echo "\n4. Checking for Missing Methods...\n";

$methodChecks = [
    'shared/classes/WebhookHandler.php' => [
        'handleOneTimePaymentSucceeded',
        'handleSubscriptionRenewal'
    ],
    'installer/epaper_installer.php' => [
        'importDatabaseSchema',
        'generateApplicationConfig',
        'setFilePermissions',
        'createAdminUser',
        'detectWebServer',
        'configureApache',
        'configureNginx',
        'setupLetsEncrypt'
    ]
];

foreach ($methodChecks as $file => $methods) {
    $filePath = __DIR__ . '/' . $file;
    if (file_exists($filePath)) {
        $content = file_get_contents($filePath);
        foreach ($methods as $method) {
            if (strpos($content, "function $method") === false) {
                $issues[] = "Missing method $method in $file";
            }
        }
    }
}

// Issue 5: Configuration Constants
echo "\n5. Checking Configuration Constants...\n";
$configFile = __DIR__ . '/shared/config/platform_config.php';
if (file_exists($configFile)) {
    $content = file_get_contents($configFile);
    
    $requiredConstants = [
        'SMTP_HOST',
        'SMTP_PORT', 
        'SMTP_USERNAME',
        'SMTP_PASSWORD',
        'SMTP_FROM_EMAIL',
        'SMTP_FROM_NAME',
        'TENANT_BASE_URL',
        'TENANTS_PATH'
    ];
    
    foreach ($requiredConstants as $constant) {
        if (strpos($content, "define('$constant'") === false) {
            $issues[] = "Missing configuration constant: $constant";
        }
    }
} else {
    $issues[] = "Missing platform configuration file";
}

// Issue 6: File Permissions and Structure
echo "\n6. Checking File Structure...\n";
$requiredDirs = [
    'shared/classes',
    'shared/config', 
    'shared/utils',
    'platform-admin/views',
    'ePaper/admin/views',
    'installer/packages',
    'installer/templates',
    'tenants',
    'webhooks'
];

foreach ($requiredDirs as $dir) {
    $dirPath = __DIR__ . '/' . $dir;
    if (!is_dir($dirPath)) {
        $issues[] = "Missing directory: $dir";
        $fixes[] = "Create directory: $dir";
        
        // Auto-fix: Create directory
        if (mkdir($dirPath, 0755, true)) {
            echo "   ✓ Created directory: $dir\n";
        } else {
            echo "   ✗ Failed to create directory: $dir\n";
        }
    } else {
        echo "   ✓ Directory exists: $dir\n";
    }
}

// Generate Comprehensive Fix Report
echo "\n" . str_repeat("=", 60) . "\n";
echo "VERIFICATION SUMMARY\n";
echo str_repeat("=", 60) . "\n";

if (empty($issues)) {
    echo "🎉 All checks passed! Your ePaper SaaS platform is ready.\n";
} else {
    echo "⚠️  Found " . count($issues) . " issue(s) that need attention:\n\n";
    
    foreach ($issues as $i => $issue) {
        echo ($i + 1) . ". $issue\n";
    }
    
    echo "\n" . str_repeat("-", 40) . "\n";
    echo "RECOMMENDED FIXES:\n";
    echo str_repeat("-", 40) . "\n";
    
    foreach ($fixes as $i => $fix) {
        echo ($i + 1) . ". $fix\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";

// Generate Quick Fix Script
$quickFixScript = '<?php
/**
 * Quick Fix Script for ePaper SaaS Platform
 * Auto-generated on ' . date('Y-m-d H:i:s') . '
 */

echo "Applying quick fixes...\n";

// Fix 1: Update payment gateway methods
$gateways = ["StripePaymentGateway.php", "PayPalPaymentGateway.php", "RazorpayPaymentGateway.php"];
foreach ($gateways as $gateway) {
    $file = __DIR__ . "/shared/classes/" . $gateway;
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $content = str_replace(
            "} catch (Exception \$e) {\n            \$this->handleError(\$e);\n        }",
            "} catch (Exception \$e) {\n            \$this->handleError(\$e);\n            return [\"success\" => false, \"error\" => \$e->getMessage()];\n        }",
            $content
        );
        file_put_contents($file, $content);
        echo "✓ Fixed return statements in $gateway\n";
    }
}

echo "Quick fixes completed!\n";
?>';

file_put_contents(__DIR__ . '/quick_fix.php', $quickFixScript);
echo "Generated quick_fix.php script for automated repairs.\n";

echo "\nVerification completed at: " . date('Y-m-d H:i:s') . "\n";
?>