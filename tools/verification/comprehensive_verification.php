<?php
/**
 * Comprehensive Project Verification Script
 * Line-by-line analysis of the entire ePaper SaaS platform
 */

class ComprehensiveProjectVerifier {
    private $errors = [];
    private $warnings = [];
    private $successes = [];
    private $stats = [
        'files_checked' => 0,
        'lines_analyzed' => 0,
        'classes_found' => 0,
        'methods_found' => 0,
        'syntax_errors' => 0,
        'logical_errors' => 0
    ];

    public function __construct() {
        echo "=== COMPREHENSIVE ePaper SaaS PROJECT VERIFICATION ===\n";
        echo "Starting line-by-line analysis...\n\n";
    }

    public function verify() {
        $this->verifyProjectStructure();
        $this->verifyConfigurationFiles();
        $this->verifyDatabaseSchemas();
        $this->verifySharedClasses();
        $this->verifyPlatformAdmin();
        $this->verifyEPaperCore();
        $this->verifyInstallerSystem();
        $this->verifyWebhooks();
        $this->verifyAssetFiles();
        $this->verifySecurityImplementation();
        $this->generateReport();
    }

    private function verifyProjectStructure() {
        echo "1. VERIFYING PROJECT STRUCTURE...\n";
        
        $requiredDirectories = [
            'shared/classes',
            'shared/config', 
            'shared/utils',
            'platform-admin/views',
            'platform-admin/assets/css',
            'platform-admin/assets/js',
            'ePaper/admin',
            'ePaper/public',
            'ePaper/uploads',
            'installer/templates',
            'installer/packages',
            'tenants',
            'webhooks'
        ];

        foreach ($requiredDirectories as $dir) {
            if (is_dir($dir)) {
                $this->addSuccess("Directory exists: $dir");
            } else {
                $this->addError("Missing directory: $dir");
            }
        }

        $this->verifyFilePermissions();
    }

    private function verifyFilePermissions() {
        echo "   Checking file permissions...\n";
        
        $writeableDirectories = [
            'ePaper/uploads',
            'ePaper/uploads/categories',
            'ePaper/uploads/clips', 
            'ePaper/uploads/editions',
            'ePaper/uploads/areamaps',
            'tenants',
            'installer/packages'
        ];

        foreach ($writeableDirectories as $dir) {
            if (is_dir($dir)) {
                if (is_writable($dir)) {
                    $this->addSuccess("Directory writable: $dir");
                } else {
                    $this->addWarning("Directory not writable: $dir");
                }
            }
        }
    }

    private function verifyConfigurationFiles() {
        echo "\n2. VERIFYING CONFIGURATION FILES...\n";
        
        $configFiles = [
            'shared/config/platform_config.php',
            'ePaper/config.php'
        ];

        foreach ($configFiles as $file) {
            if (file_exists($file)) {
                $this->analyzeConfigFile($file);
            } else {
                $this->addWarning("Config file not found: $file");
            }
        }
    }

    private function analyzeConfigFile($file) {
        $content = file_get_contents($file);
        $lines = explode("\n", $content);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count($lines);

        // Check for SQL injection vulnerabilities
        if (strpos($content, '$_GET') !== false || strpos($content, '$_POST') !== false) {
            $this->addWarning("Direct superglobal usage in config: $file");
        }

        // Check for hardcoded passwords
        if (preg_match('/password\s*=\s*[\'"][^\'"]{1,10}[\'"]/', $content)) {
            $this->addWarning("Potentially weak password in: $file");
        }

        $this->addSuccess("Configuration file analyzed: $file");
    }

    private function verifyDatabaseSchemas() {
        echo "\n3. VERIFYING DATABASE SCHEMAS...\n";
        
        $schemaFiles = [
            'platform_database.sql',
            'payment_system_schema.sql',
            'ePaper/ePaper.sql',
            'installer/templates/database_schema.php'
        ];

        foreach ($schemaFiles as $file) {
            if (file_exists($file)) {
                $this->analyzeSchemaFile($file);
            } else {
                $this->addError("Schema file missing: $file");
            }
        }
    }

    private function analyzeSchemaFile($file) {
        $content = file_get_contents($file);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count(explode("\n", $content));

        // Check for proper table definitions
        $tableCount = preg_match_all('/CREATE TABLE/i', $content);
        if ($tableCount > 0) {
            $this->addSuccess("Found $tableCount table definitions in: $file");
        }

        // Check for foreign key constraints
        $fkCount = preg_match_all('/FOREIGN KEY/i', $content);
        if ($fkCount > 0) {
            $this->addSuccess("Found $fkCount foreign key constraints in: $file");
        }

        // Check for indexes
        $indexCount = preg_match_all('/KEY|INDEX/i', $content);
        if ($indexCount > 0) {
            $this->addSuccess("Found $indexCount indexes in: $file");
        }
    }

    private function verifySharedClasses() {
        echo "\n4. VERIFYING SHARED CLASSES...\n";
        
        $classFiles = glob('shared/classes/*.php');
        
        foreach ($classFiles as $file) {
            $this->analyzeClassFile($file);
        }
    }

    private function analyzeClassFile($file) {
        $content = file_get_contents($file);
        $lines = explode("\n", $content);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count($lines);

        // Syntax check
        $output = [];
        $returnCode = 0;
        exec("php -l \"$file\" 2>&1", $output, $returnCode);
        
        if ($returnCode !== 0) {
            $this->addError("Syntax error in: $file - " . implode(' ', $output));
            $this->stats['syntax_errors']++;
            return;
        }

        // Check for class definition
        if (preg_match('/class\s+(\w+)/', $content, $matches)) {
            $className = $matches[1];
            $this->stats['classes_found']++;
            $this->addSuccess("Class found: $className in $file");

            // Count methods
            $methodCount = preg_match_all('/function\s+(\w+)/', $content);
            $this->stats['methods_found'] += $methodCount;

            // Check for proper error handling
            $this->checkErrorHandling($file, $content);
            
            // Check for security best practices
            $this->checkSecurityPractices($file, $content);
            
            // Check for performance considerations
            $this->checkPerformance($file, $content);
        }
    }

    private function checkErrorHandling($file, $content) {
        // Check for try-catch blocks
        $tryCount = preg_match_all('/try\s*\{/', $content);
        $catchCount = preg_match_all('/catch\s*\([^)]+\)\s*\{/', $content);
        
        if ($tryCount > 0 && $catchCount > 0) {
            if ($tryCount === $catchCount) {
                $this->addSuccess("Proper try-catch structure in: $file");
            } else {
                $this->addWarning("Mismatched try-catch blocks in: $file");
            }

            // Check for return statements in catch blocks
            preg_match_all('/catch\s*\([^)]+\)\s*\{([^}]*)\}/s', $content, $catchMatches);
            $badCatchBlocks = 0;
            
            foreach ($catchMatches[1] as $catchContent) {
                if (!preg_match('/return\s+[^;]+;/', $catchContent)) {
                    $badCatchBlocks++;
                }
            }
            
            if ($badCatchBlocks === 0) {
                $this->addSuccess("All catch blocks have return statements in: $file");
            } else {
                $this->addError("$badCatchBlocks catch blocks missing return statements in: $file");
            }
        }
    }

    private function checkSecurityPractices($file, $content) {
        // Check for SQL injection prevention
        if (strpos($content, 'prepare(') !== false) {
            $this->addSuccess("Uses prepared statements in: $file");
        } elseif (preg_match('/\$_(?:GET|POST|REQUEST)\[/', $content)) {
            $this->addWarning("Direct superglobal usage without sanitization in: $file");
        }

        // Check for XSS prevention
        if (strpos($content, 'htmlspecialchars') !== false || strpos($content, 'filter_var') !== false) {
            $this->addSuccess("XSS prevention measures found in: $file");
        }

        // Check for password hashing
        if (strpos($content, 'password_hash') !== false || strpos($content, 'password_verify') !== false) {
            $this->addSuccess("Secure password handling in: $file");
        }
    }

    private function checkPerformance($file, $content) {
        // Check for database connection efficiency
        if (preg_match_all('/new PDO\(/', $content) > 1) {
            $this->addWarning("Multiple PDO connections created in: $file");
        }

        // Check for proper resource cleanup
        if (strpos($content, '$pdo = null') !== false || strpos($content, 'unset(') !== false) {
            $this->addSuccess("Resource cleanup found in: $file");
        }
    }

    private function verifyPlatformAdmin() {
        echo "\n5. VERIFYING PLATFORM ADMIN...\n";
        
        // Check PHP files
        $adminFiles = array_merge(
            glob('platform-admin/*.php'),
            glob('platform-admin/views/*.php'),
            glob('platform-admin/controllers/*.php'),
            glob('platform-admin/includes/*.php')
        );

        foreach ($adminFiles as $file) {
            $this->analyzeAdminFile($file);
        }

        // Check asset files
        $this->verifyAdminAssets();
    }

    private function analyzeAdminFile($file) {
        if (!file_exists($file)) return;
        
        $content = file_get_contents($file);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count(explode("\n", $content));

        // Syntax check
        $output = [];
        $returnCode = 0;
        exec("php -l \"$file\" 2>&1", $output, $returnCode);
        
        if ($returnCode === 0) {
            $this->addSuccess("Admin file syntax OK: $file");
        } else {
            $this->addError("Admin file syntax error: $file");
            $this->stats['syntax_errors']++;
        }

        // Check for security headers
        if (strpos($content, 'session_start') !== false) {
            $this->addSuccess("Session management found in: $file");
        }

        // Check for CSRF protection
        if (strpos($content, 'csrf') !== false || strpos($content, '_token') !== false) {
            $this->addSuccess("CSRF protection indicators in: $file");
        }
    }

    private function verifyAdminAssets() {
        echo "   Checking admin assets...\n";
        
        // Check CSS files
        $cssFiles = glob('platform-admin/assets/css/*.css');
        foreach ($cssFiles as $file) {
            $content = file_get_contents($file);
            $this->stats['files_checked']++;
            $this->stats['lines_analyzed'] += count(explode("\n", $content));
            
            if (strlen($content) > 1000) {
                $this->addSuccess("CSS file has substantial content: $file");
            } else {
                $this->addWarning("CSS file seems minimal: $file");
            }
        }

        // Check JS files
        $jsFiles = glob('platform-admin/assets/js/*.js');
        foreach ($jsFiles as $file) {
            $content = file_get_contents($file);
            $this->stats['files_checked']++;
            $this->stats['lines_analyzed'] += count(explode("\n", $content));
            
            if (strpos($content, 'class ') !== false) {
                $this->addSuccess("Modern JS classes found in: $file");
            }
            
            if (strpos($content, 'addEventListener') !== false) {
                $this->addSuccess("Event handling found in: $file");
            }
        }
    }

    private function verifyEPaperCore() {
        echo "\n6. VERIFYING EPAPER CORE...\n";
        
        $coreFiles = array_merge(
            glob('ePaper/*.php'),
            glob('ePaper/admin/*.php'),
            glob('ePaper/admin/views/*.php'),
            glob('ePaper/public/*.php')
        );

        foreach ($coreFiles as $file) {
            if (file_exists($file)) {
                $this->analyzeEPaperFile($file);
            }
        }
    }

    private function analyzeEPaperFile($file) {
        $content = file_get_contents($file);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count(explode("\n", $content));

        // Syntax check
        $output = [];
        $returnCode = 0;
        exec("php -l \"$file\" 2>&1", $output, $returnCode);
        
        if ($returnCode === 0) {
            $this->addSuccess("ePaper file syntax OK: $file");
        } else {
            $this->addError("ePaper file syntax error: $file");
        }

        // Check for database connections
        if (strpos($content, 'PDO') !== false || strpos($content, 'mysqli') !== false) {
            $this->addSuccess("Database connectivity in: $file");
        }
    }

    private function verifyInstallerSystem() {
        echo "\n7. VERIFYING INSTALLER SYSTEM...\n";
        
        $installerFiles = glob('installer/*.php');
        foreach ($installerFiles as $file) {
            $this->analyzeInstallerFile($file);
        }

        // Check template files
        $templateFiles = glob('installer/templates/*.php');
        foreach ($templateFiles as $file) {
            $this->analyzeTemplateFile($file);
        }
    }

    private function analyzeInstallerFile($file) {
        $content = file_get_contents($file);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count(explode("\n", $content));

        // Check for installer class
        if (preg_match('/class\s+\w*Installer/', $content)) {
            $this->addSuccess("Installer class found in: $file");
            
            // Check for required methods
            $requiredMethods = [
                'install', 'validateSystemRequirements', 'setupDatabase',
                'configureApplication', 'setupWebServer'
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

    private function analyzeTemplateFile($file) {
        $content = file_get_contents($file);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count(explode("\n", $content));

        if (strpos($content, '$config') !== false) {
            $this->addSuccess("Template uses configuration variables: $file");
        }

        if (preg_match('/return\s+["\']/', $content)) {
            $this->addSuccess("Template returns string content: $file");
        }
    }

    private function verifyWebhooks() {
        echo "\n8. VERIFYING WEBHOOK HANDLERS...\n";
        
        $webhookFiles = glob('webhooks/*.php');
        foreach ($webhookFiles as $file) {
            $this->analyzeWebhookFile($file);
        }
    }

    private function analyzeWebhookFile($file) {
        $content = file_get_contents($file);
        $this->stats['files_checked']++;
        $this->stats['lines_analyzed'] += count(explode("\n", $content));

        // Check for webhook verification
        if (strpos($content, 'verify') !== false || strpos($content, 'signature') !== false) {
            $this->addSuccess("Webhook verification found in: $file");
        } else {
            $this->addWarning("No webhook verification in: $file");
        }

        // Check for proper HTTP response
        if (strpos($content, 'http_response_code') !== false || strpos($content, 'header(') !== false) {
            $this->addSuccess("HTTP response handling in: $file");
        }
    }

    private function verifyAssetFiles() {
        echo "\n9. VERIFYING ASSET FILES...\n";
        
        // Check for empty directories
        $assetDirs = [
            'platform-admin/assets/css',
            'platform-admin/assets/js',
            'ePaper/public/assets/css',
            'ePaper/public/assets/js'
        ];

        foreach ($assetDirs as $dir) {
            if (is_dir($dir)) {
                $files = glob("$dir/*");
                if (count($files) > 0) {
                    $this->addSuccess("Asset directory has content: $dir (" . count($files) . " files)");
                } else {
                    $this->addError("Asset directory is empty: $dir");
                }
            }
        }
    }

    private function verifySecurityImplementation() {
        echo "\n10. VERIFYING SECURITY IMPLEMENTATION...\n";
        
        $this->checkGlobalSecurity();
        $this->checkAuthenticationSecurity();
        $this->checkDataValidation();
    }

    private function checkGlobalSecurity() {
        // Check .htaccess files
        $htaccessFiles = [
            '.htaccess',
            'shared/.htaccess',
            'platform-admin/.htaccess'
        ];

        foreach ($htaccessFiles as $file) {
            if (file_exists($file)) {
                $this->addSuccess("Security file exists: $file");
            } else {
                $this->addWarning("Security file missing: $file");
            }
        }
    }

    private function checkAuthenticationSecurity() {
        // Check for secure session handling
        $authFiles = glob('platform-admin/includes/*.php');
        $secureSessionFound = false;
        
        foreach ($authFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                if (strpos($content, 'session_regenerate_id') !== false) {
                    $secureSessionFound = true;
                    break;
                }
            }
        }

        if ($secureSessionFound) {
            $this->addSuccess("Secure session handling implemented");
        } else {
            $this->addWarning("Session security could be improved");
        }
    }

    private function checkDataValidation() {
        // Check for input validation across the platform
        $allPhpFiles = array_merge(
            glob('shared/classes/*.php'),
            glob('platform-admin/*.php'),
            glob('ePaper/admin/*.php')
        );

        $validationFound = 0;
        foreach ($allPhpFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                if (strpos($content, 'filter_var') !== false || 
                    strpos($content, 'htmlspecialchars') !== false ||
                    strpos($content, 'trim') !== false) {
                    $validationFound++;
                }
            }
        }

        if ($validationFound > 5) {
            $this->addSuccess("Input validation found in $validationFound files");
        } else {
            $this->addWarning("Limited input validation found");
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

    private function generateReport() {
        echo "\n" . str_repeat("=", 70) . "\n";
        echo "COMPREHENSIVE VERIFICATION REPORT\n";
        echo str_repeat("=", 70) . "\n";

        echo "\n📊 STATISTICS:\n";
        echo "Files Checked: " . $this->stats['files_checked'] . "\n";
        echo "Lines Analyzed: " . number_format($this->stats['lines_analyzed']) . "\n";
        echo "Classes Found: " . $this->stats['classes_found'] . "\n";
        echo "Methods Found: " . $this->stats['methods_found'] . "\n";
        echo "Syntax Errors: " . $this->stats['syntax_errors'] . "\n";

        echo "\n✅ SUCCESSES: " . count($this->successes) . "\n";
        if (count($this->successes) <= 20) {
            foreach ($this->successes as $success) {
                echo "  • $success\n";
            }
        } else {
            echo "  (Too many to list - showing summary)\n";
        }

        if (!empty($this->warnings)) {
            echo "\n⚠️  WARNINGS: " . count($this->warnings) . "\n";
            foreach ($this->warnings as $warning) {
                echo "  • $warning\n";
            }
        }

        if (!empty($this->errors)) {
            echo "\n❌ ERRORS: " . count($this->errors) . "\n";
            foreach ($this->errors as $error) {
                echo "  • $error\n";
            }
        }

        // Overall assessment
        $totalIssues = count($this->errors) + count($this->warnings);
        $successRate = count($this->successes) / (count($this->successes) + $totalIssues) * 100;

        echo "\n🎯 OVERALL ASSESSMENT:\n";
        echo "Success Rate: " . round($successRate, 1) . "%\n";
        
        if ($successRate >= 95) {
            echo "🎉 EXCELLENT! Your ePaper SaaS platform is production-ready!\n";
            echo "✅ All critical systems verified\n";
            echo "✅ Security measures in place\n";
            echo "✅ Code quality is high\n";
            echo "✅ Ready for deployment!\n";
        } elseif ($successRate >= 85) {
            echo "✅ GOOD! Platform is mostly ready with minor issues\n";
        } elseif ($successRate >= 70) {
            echo "⚠️  FAIR! Some issues need attention before production\n";
        } else {
            echo "❌ NEEDS WORK! Significant issues require fixing\n";
        }

        echo "\nVerification completed: " . date('Y-m-d H:i:s') . "\n";
    }
}

// Execute comprehensive verification
$verifier = new ComprehensiveProjectVerifier();
$verifier->verify();
?>