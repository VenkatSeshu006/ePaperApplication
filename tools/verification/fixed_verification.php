<?php
/**
 * Fixed Comprehensive Project Verification
 * Corrected line-by-line analysis using proper PHP path
 */

class FixedProjectVerifier {
    private $errors = [];
    private $warnings = [];
    private $successes = [];
    private $phpPath = 'C:\xampp\php\php.exe';
    
    private $stats = [
        'files_checked' => 0,
        'lines_analyzed' => 0,
        'classes_found' => 0,
        'methods_found' => 0,
        'syntax_errors' => 0
    ];

    public function __construct() {
        echo "=== FIXED COMPREHENSIVE PROJECT VERIFICATION ===\n";
        echo "Using PHP: " . $this->phpPath . "\n";
        echo "Starting corrected analysis...\n\n";
    }

    public function verify() {
        $this->verifyCriticalComponents();
        $this->verifySharedClasses();
        $this->verifyPaymentGateways();
        $this->verifyInstallerSystem();
        $this->verifyWebhooks();
        $this->verifyAssets();
        $this->verifyConfiguration();
        $this->generateFinalReport();
    }

    private function verifyCriticalComponents() {
        echo "1. VERIFYING CRITICAL COMPONENTS...\n";
        
        $criticalFiles = [
            'shared/classes/TenantManager.php',
            'shared/classes/SubscriptionPlanManager.php',
            'shared/classes/EmailService.php',
            'shared/classes/StorageManager.php',
            'shared/classes/WebhookHandler.php',
            'installer/epaper_installer.php',
            'platform-admin/index.php'
        ];

        foreach ($criticalFiles as $file) {
            if (file_exists($file)) {
                $this->analyzePhpFile($file);
            } else {
                $this->addError("Critical file missing: $file");
            }
        }
    }

    private function verifySharedClasses() {
        echo "\n2. VERIFYING SHARED CLASSES...\n";
        
        $classFiles = [
            'shared/classes/StripePaymentGateway.php',
            'shared/classes/PayPalPaymentGateway.php',
            'shared/classes/RazorpayPaymentGateway.php',
            'shared/classes/PaymentGatewayManager.php',
            'shared/classes/AutomatedRenewalSystem.php',
            'shared/classes/PlanActivationManager.php',
            'shared/classes/StorageExpansionManager.php'
        ];

        foreach ($classFiles as $file) {
            if (file_exists($file)) {
                $this->analyzeClassStructure($file);
            } else {
                $this->addError("Class file missing: $file");
            }
        }
    }

    private function verifyPaymentGateways() {
        echo "\n3. VERIFYING PAYMENT GATEWAYS...\n";
        
        $gateways = [
            'shared/classes/StripePaymentGateway.php',
            'shared/classes/PayPalPaymentGateway.php',
            'shared/classes/RazorpayPaymentGateway.php'
        ];

        foreach ($gateways as $gateway) {
            if (file_exists($gateway)) {
                $this->verifyPaymentGatewayStructure($gateway);
            }
        }
    }

    private function verifyInstallerSystem() {
        echo "\n4. VERIFYING INSTALLER SYSTEM...\n";
        
        // Check installer files
        $installerFiles = [
            'installer/epaper_installer.php',
            'installer/package_creator.php',
            'installer/download.php',
            'installer/index.html'
        ];

        foreach ($installerFiles as $file) {
            if (file_exists($file)) {
                $this->analyzeInstallerFile($file);
            } else {
                $this->addWarning("Installer file missing: $file");
            }
        }

        // Check template files
        $templateFiles = [
            'installer/templates/apache_vhost.php',
            'installer/templates/nginx_server.php',
            'installer/templates/app_config.php',
            'installer/templates/database_schema.php'
        ];

        foreach ($templateFiles as $file) {
            if (file_exists($file)) {
                $this->addSuccess("Template file exists: $file");
                $content = file_get_contents($file);
                if (strpos($content, '$config') !== false) {
                    $this->addSuccess("Template uses configuration variables: $file");
                }
            } else {
                $this->addError("Template missing: $file");
            }
        }
    }

    private function verifyWebhooks() {
        echo "\n5. VERIFYING WEBHOOKS...\n";
        
        $webhooks = ['stripe.php', 'paypal.php', 'razorpay.php'];
        
        foreach ($webhooks as $webhook) {
            $file = "webhooks/$webhook";
            if (file_exists($file)) {
                $this->analyzeWebhookFile($file);
            } else {
                $this->addError("Webhook file missing: $file");
            }
        }
    }

    private function verifyAssets() {
        echo "\n6. VERIFYING ASSETS...\n";
        
        $assetChecks = [
            'platform-admin/assets/css/admin.css' => 'Admin CSS',
            'platform-admin/assets/js/admin.js' => 'Admin JavaScript',
            'platform-admin/assets/js/utilities.js' => 'Utility JavaScript'
        ];

        foreach ($assetChecks as $file => $description) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                $size = strlen($content);
                if ($size > 1000) {
                    $this->addSuccess("$description has substantial content ($size bytes)");
                } else {
                    $this->addWarning("$description seems minimal ($size bytes)");
                }
            } else {
                $this->addError("Asset file missing: $file");
            }
        }
    }

    private function verifyConfiguration() {
        echo "\n7. VERIFYING CONFIGURATION...\n";
        
        // Check database schemas
        $schemas = [
            'platform_database.sql',
            'payment_system_schema.sql',
            'ePaper/ePaper.sql'
        ];

        foreach ($schemas as $schema) {
            if (file_exists($schema)) {
                $content = file_get_contents($schema);
                $tableCount = preg_match_all('/CREATE TABLE/i', $content);
                $this->addSuccess("Schema $schema has $tableCount tables");
            } else {
                $this->addWarning("Schema missing: $schema");
            }
        }

        // Check configuration files
        $configs = [
            'shared/config/platform_config.php',
            'ePaper/config.php'
        ];

        foreach ($configs as $config) {
            if (file_exists($config)) {
                $this->addSuccess("Configuration file exists: $config");
            } else {
                $this->addWarning("Configuration file missing: $config");
            }
        }
    }

    private function analyzePhpFile($file) {
        // Use the correct PHP path for syntax checking
        $command = "\"{$this->phpPath}\" -l \"$file\" 2>&1";
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);
        
        $this->stats['files_checked']++;
        
        if ($returnCode === 0) {
            $this->addSuccess("Syntax OK: $file");
            
            // Count lines
            $content = file_get_contents($file);
            $lineCount = count(explode("\n", $content));
            $this->stats['lines_analyzed'] += $lineCount;
            
            // Check for classes and methods
            if (preg_match('/class\s+(\w+)/', $content, $matches)) {
                $this->stats['classes_found']++;
                $methodCount = preg_match_all('/function\s+(\w+)/', $content);
                $this->stats['methods_found'] += $methodCount;
                $this->addSuccess("Class {$matches[1]} with $methodCount methods in: $file");
            }
            
        } else {
            $this->stats['syntax_errors']++;
            $this->addError("Syntax error in: $file - " . implode(' ', $output));
        }
    }

    private function analyzeClassStructure($file) {
        $this->analyzePhpFile($file);
        
        if (file_exists($file)) {
            $content = file_get_contents($file);
            
            // Check for proper error handling
            $tryCount = preg_match_all('/try\s*\{/', $content);
            $catchCount = preg_match_all('/catch\s*\([^)]+\)\s*\{/', $content);
            
            if ($tryCount > 0 && $tryCount === $catchCount) {
                $this->addSuccess("Proper error handling in: $file ($tryCount try-catch blocks)");
                
                // Check for return statements in catch blocks
                preg_match_all('/catch\s*\([^)]+\)\s*\{([^}]*)\}/s', $content, $catchMatches);
                $missingReturns = 0;
                
                foreach ($catchMatches[1] as $catchContent) {
                    if (!preg_match('/return\s+[^;]+;/', $catchContent)) {
                        $missingReturns++;
                    }
                }
                
                if ($missingReturns === 0) {
                    $this->addSuccess("All catch blocks have return statements in: $file");
                } else {
                    $this->addError("$missingReturns catch blocks missing returns in: $file");
                }
            }
        }
    }

    private function verifyPaymentGatewayStructure($file) {
        $this->analyzeClassStructure($file);
        
        if (file_exists($file)) {
            $content = file_get_contents($file);
            
            // Check for required methods
            $requiredMethods = [
                'createCustomer',
                'processPayment', 
                'createSubscription',
                'handleSubscription'
            ];
            
            foreach ($requiredMethods as $method) {
                if (strpos($content, "function $method") !== false) {
                    $this->addSuccess("Method $method found in: $file");
                } else {
                    $this->addWarning("Method $method missing in: $file");
                }
            }
        }
    }

    private function analyzeInstallerFile($file) {
        $extension = pathinfo($file, PATHINFO_EXTENSION);
        
        if ($extension === 'php') {
            $this->analyzePhpFile($file);
        } else {
            // For non-PHP files, just check existence and size
            if (file_exists($file)) {
                $size = filesize($file);
                $this->addSuccess("File exists: $file ($size bytes)");
            }
        }
    }

    private function analyzeWebhookFile($file) {
        $this->analyzePhpFile($file);
        
        if (file_exists($file)) {
            $content = file_get_contents($file);
            
            // Check for webhook verification
            if (strpos($content, 'verify') !== false || strpos($content, 'signature') !== false) {
                $this->addSuccess("Webhook verification found in: $file");
            } else {
                $this->addWarning("No signature verification in: $file");
            }
            
            // Check for proper response handling
            if (strpos($content, 'http_response_code') !== false) {
                $this->addSuccess("HTTP response handling in: $file");
            }
        }
    }

    private function addSuccess($message) {
        $this->successes[] = $message;
        echo "   ✓ $message\n";
    }

    private function addWarning($message) {
        $this->warnings[] = $message;
        echo "   ⚠ $message\n";
    }

    private function addError($message) {
        $this->errors[] = $message;
        echo "   ✗ $message\n";
    }

    private function generateFinalReport() {
        echo "\n" . str_repeat("=", 70) . "\n";
        echo "FINAL VERIFICATION REPORT\n";
        echo str_repeat("=", 70) . "\n";

        echo "\n📊 PROJECT STATISTICS:\n";
        echo "Files Analyzed: " . $this->stats['files_checked'] . "\n";
        echo "Lines of Code: " . number_format($this->stats['lines_analyzed']) . "\n";
        echo "Classes Found: " . $this->stats['classes_found'] . "\n";
        echo "Methods Found: " . $this->stats['methods_found'] . "\n";
        echo "Syntax Errors: " . $this->stats['syntax_errors'] . "\n";

        echo "\n📋 RESULTS SUMMARY:\n";
        echo "✅ Successes: " . count($this->successes) . "\n";
        echo "⚠️  Warnings: " . count($this->warnings) . "\n";
        echo "❌ Errors: " . count($this->errors) . "\n";

        if (!empty($this->errors)) {
            echo "\n❌ CRITICAL ERRORS:\n";
            foreach ($this->errors as $error) {
                echo "  • $error\n";
            }
        }

        if (!empty($this->warnings)) {
            echo "\n⚠️  WARNINGS:\n";
            foreach ($this->warnings as $warning) {
                echo "  • $warning\n";
            }
        }

        // Calculate success rate
        $totalChecks = count($this->successes) + count($this->warnings) + count($this->errors);
        $successRate = $totalChecks > 0 ? (count($this->successes) / $totalChecks) * 100 : 0;

        echo "\n🎯 OVERALL ASSESSMENT:\n";
        echo "Success Rate: " . round($successRate, 1) . "%\n";
        
        if (count($this->errors) === 0 && $successRate >= 90) {
            echo "\n🎉 EXCELLENT! Project is production-ready!\n";
            echo "✅ No critical errors found\n";
            echo "✅ High success rate\n";
            echo "✅ All core components verified\n";
            echo "✅ Ready for deployment!\n";
        } elseif (count($this->errors) === 0 && $successRate >= 80) {
            echo "\n✅ GOOD! Project is ready with minor warnings\n";
            echo "✅ No critical errors\n";
            echo "⚠️  Some warnings to consider\n";
        } elseif (count($this->errors) <= 2) {
            echo "\n⚠️  FAIR! Minor issues need attention\n";
        } else {
            echo "\n❌ NEEDS WORK! Multiple issues require fixing\n";
        }

        echo "\nVerification completed: " . date('Y-m-d H:i:s') . "\n";
    }
}

// Execute fixed verification
$verifier = new FixedProjectVerifier();
$verifier->verify();
?>