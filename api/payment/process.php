<?php
/**
 * Payment Processing Endpoint (Simplified for Trial)
 * Handles trial signups with payment method collection
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show errors to client

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

// Function to send JSON response
function sendResponse($success, $message, $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Function to log error
function logError($message, $context = []) {
    $logFile = __DIR__ . '/../../logs/payment_errors.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $contextJson = json_encode($context);
    $logMessage = "[$timestamp] $message | Context: $contextJson\n";
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// Function to recursively copy directory
function recursiveCopy($src, $dst) {
    if (!file_exists($src)) {
        return false;
    }
    
    if (!is_dir($dst)) {
        mkdir($dst, 0777, true);
    }
    
    $dir = opendir($src);
    while (($file = readdir($dir)) !== false) {
        if ($file != '.' && $file != '..') {
            $srcPath = $src . '/' . $file;
            $dstPath = $dst . '/' . $file;
            
            if (is_dir($srcPath)) {
                recursiveCopy($srcPath, $dstPath);
            } else {
                copy($srcPath, $dstPath);
            }
        }
    }
    closedir($dir);
    return true;
}

try {
    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(false, 'Invalid request method');
    }
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendResponse(false, 'Invalid JSON input');
    }
    
    // Validate required fields
    $requiredFields = ['company_name', 'subdomain', 'admin_name', 'admin_email', 'admin_password', 'plan', 'billing', 'payment_method'];
    
    foreach ($requiredFields as $field) {
        if (empty($input[$field])) {
            sendResponse(false, "Missing required field: $field");
        }
    }
    
    // Sanitize inputs
    $companyName = trim($input['company_name']);
    $subdomain = strtolower(trim($input['subdomain']));
    $adminName = trim($input['admin_name']);
    $adminEmail = trim($input['admin_email']);
    $adminPassword = $input['admin_password'];
    $phone = trim($input['phone'] ?? '');
    $plan = trim($input['plan']);
    $billing = trim($input['billing']);
    $paymentMethod = trim($input['payment_method']);
    
    // Validate subdomain format
    if (!preg_match('/^[a-z0-9-]+$/', $subdomain)) {
        sendResponse(false, 'Invalid subdomain format. Only lowercase letters, numbers, and hyphens allowed.');
    }
    
    // Validate email
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, 'Invalid email address');
    }
    
    // Validate password
    if (strlen($adminPassword) < 8) {
        sendResponse(false, 'Password must be at least 8 characters long');
    }
    
    // Validate plan
    if (!isset(SUBSCRIPTION_PLANS[$plan])) {
        sendResponse(false, 'Invalid subscription plan');
    }
    
    // Get database connections
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    
    // Check if subdomain already exists
    $stmt = $platformConn->prepare("SELECT tenant_id FROM tenants WHERE subdomain = ?");
    $stmt->execute([$subdomain]);
    
    if ($stmt->fetch()) {
        sendResponse(false, 'Subdomain already exists. Please choose a different one.');
    }
    
    // Check if email already exists
    $stmt = $platformConn->prepare("SELECT tenant_id FROM tenants WHERE admin_email = ?");
    $stmt->execute([$adminEmail]);
    
    if ($stmt->fetch()) {
        sendResponse(false, 'Email address already registered. Please use a different email.');
    }
    
    // Start transaction
    $platformConn->beginTransaction();
    
    try {
        // Calculate pricing
        $planDetails = SUBSCRIPTION_PLANS[$plan];
        $price = ($billing === 'yearly') ? $planDetails['price_yearly'] : $planDetails['price_monthly'];
        $trialDays = 14; // Free trial period
        $trialEndDate = date('Y-m-d H:i:s', strtotime("+$trialDays days"));
        
        // Create tenant record
        $stmt = $platformConn->prepare("
            INSERT INTO tenants (
                company_name, subdomain, admin_name, admin_email, 
                admin_password, phone, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'trial', NOW())
        ");
        
        $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        $stmt->execute([
            $companyName,
            $subdomain,
            $adminName,
            $adminEmail,
            $hashedPassword,
            $phone
        ]);
        
        $tenantId = $platformConn->lastInsertId();
        
        // Store payment method ID for future billing
        $paymentMethodId = $input['payment_method_id'] ?? null;
        $gatewaySubscriptionId = $input['subscription_id'] ?? null;
        $gatewayCustomerId = null;
        
        // For trial signups, we store the payment method for later charging
        // The actual charge will happen after trial ends via cron job
        
        // Create subscription record
        $stmt = $platformConn->prepare("
            INSERT INTO tenant_subscriptions (
                tenant_id, plan_name, billing_cycle, status,
                current_period_start, current_period_end,
                trial_start, trial_end, gateway_subscription_id,
                gateway_customer_id, payment_gateway, created_at
            ) VALUES (?, ?, ?, 'trialing', NOW(), ?, NOW(), ?, ?, ?, ?, NOW())
        ");
        
        $nextBillingDate = date('Y-m-d H:i:s', strtotime("+$trialDays days"));
        
        $stmt->execute([
            $tenantId,
            $plan,
            $billing,
            $nextBillingDate,
            $trialEndDate,
            $gatewaySubscriptionId,
            $gatewayCustomerId,
            $paymentMethod
        ]);
        
        $subscriptionId = $platformConn->lastInsertId();
        
        // Store payment method for future billing
        if ($paymentMethodId) {
            $stmt = $platformConn->prepare("
                INSERT INTO payment_methods (
                    tenant_id, payment_gateway, gateway_payment_method_id,
                    is_default, created_at
                ) VALUES (?, ?, ?, 1, NOW())
            ");
            
            $stmt->execute([
                $tenantId,
                $paymentMethod,
                $paymentMethodId
            ]);
        }
        
        // Create tenant database
        $tenantDbName = "epaper_tenant_$tenantId";
        $platformConn->exec("CREATE DATABASE IF NOT EXISTS `$tenantDbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // Initialize tenant database schema
        $tenantConn = $dbManager->getTenantConnection($tenantId);
        
        // Read and execute schema
        $schemaFile = __DIR__ . '/../../ePaper/ePaper.sql';
        if (file_exists($schemaFile)) {
            $schema = file_get_contents($schemaFile);
            
            // Split into individual queries
            $queries = array_filter(
                array_map('trim', explode(';', $schema)),
                function($query) {
                    return !empty($query) && !preg_match('/^--/', $query) && !preg_match('/^\/\*/', $query);
                }
            );
            
            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    try {
                        $tenantConn->exec($query);
                    } catch (PDOException $e) {
                        // Log but continue - some queries might fail if tables already exist
                        logError('Schema query failed', [
                            'tenant_id' => $tenantId,
                            'error' => $e->getMessage(),
                            'query' => substr($query, 0, 100)
                        ]);
                    }
                }
            }
        }
        
        // Create admin user in tenant database
        $stmt = $tenantConn->prepare("
            INSERT INTO admin (username, password, email, created_at, updated_at)
            VALUES (?, ?, ?, NOW(), NOW())
        ");
        
        $adminUsername = $subdomain . '_admin';
        $stmt->execute([
            $adminUsername,
            $hashedPassword,
            $adminEmail
        ]);
        
        // Create default settings
        $settingsToCreate = [
            ['site_name', $companyName],
            ['admin_email', $adminEmail],
            ['timezone', 'UTC'],
            ['date_format', 'Y-m-d'],
            ['time_format', 'H:i:s']
        ];
        
        foreach ($settingsToCreate as $setting) {
            try {
                $stmt = $tenantConn->prepare("
                    INSERT INTO settings (setting_key, setting_value)
                    VALUES (?, ?)
                ");
                $stmt->execute($setting);
            } catch (PDOException $e) {
                // Setting might already exist, skip
            }
        }
        
        // Create tenant directory structure for path-based routing
        $tenantDir = __DIR__ . "/../../tenants/$subdomain";
        if (!is_dir($tenantDir)) {
            mkdir($tenantDir, 0777, true);
            
            // Create admin directory
            mkdir("$tenantDir/admin", 0777, true);
            
            // Create public directory
            mkdir("$tenantDir/public", 0777, true);
            
            // Create uploads directory
            mkdir("$tenantDir/uploads", 0777, true);
            mkdir("$tenantDir/uploads/editions", 0777, true);
            mkdir("$tenantDir/uploads/categories", 0777, true);
            mkdir("$tenantDir/uploads/clips", 0777, true);
            mkdir("$tenantDir/uploads/areamaps", 0777, true);
        }
        
        // Create tenant config.php
        $configContent = "<?php
// Tenant Configuration for: $companyName
define('TENANT_ID', $tenantId);
define('TENANT_SUBDOMAIN', '$subdomain');
define('TENANT_DB_NAME', '$tenantDbName');

// Database Configuration
\$host = 'localhost';
\$db = '$tenantDbName';
\$user = 'root';
\$pass = '';

// Path-based URL structure
define('BASE_URL', '" . PLATFORM_BASE_URL . "$subdomain/');
define('ADMIN_URL', '" . PLATFORM_BASE_URL . "$subdomain/admin/');

// Initialize database connection
try {
    \$pdo = new PDO(\"mysql:host=\$host;dbname=\$db;charset=utf8mb4\", \$user, \$pass);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException \$e) {
    die(\"Database connection failed: \" . \$e->getMessage());
}
?>";
        file_put_contents("$tenantDir/config.php", $configContent);
        
        // Copy ePaper files to tenant directories
        $ePaperPath = __DIR__ . "/../../ePaper";
        
        // Copy admin files
        recursiveCopy("$ePaperPath/admin", "$tenantDir/admin");
        
        // Copy public files  
        recursiveCopy("$ePaperPath/public", "$tenantDir/public");
        
        // Copy includes for admin
        if (is_dir("$ePaperPath/admin/includes")) {
            recursiveCopy("$ePaperPath/admin/includes", "$tenantDir/admin/includes");
        }
        
        // Copy includes for public
        if (is_dir("$ePaperPath/public/includes")) {
            recursiveCopy("$ePaperPath/public/includes", "$tenantDir/admin/includes");
        }
        
        // Update public index.php to use tenant config
        $publicIndexContent = "<?php
// Tenant Public Homepage - Auto-generated
\$page_title = \"$companyName ePaper\";

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load tenant-specific config
require_once __DIR__ . '/../config.php';

// Function to get the latest featured edition URL
function get_latest_featured_edition_url() {
    global \$pdo;
    try {
        // First try to get the latest featured edition
        \$stmt = \$pdo->prepare(\"
            SELECT id FROM editions 
            WHERE is_featured = 1 
            ORDER BY edition_date DESC, created_at DESC 
            LIMIT 1
        \");
        \$stmt->execute();
        \$featured = \$stmt->fetch(PDO::FETCH_ASSOC);
        
        if (\$featured) {
            return \"edition.php?id=\" . \$featured['id'];
        }
        
        // If no featured edition, get the latest edition overall
        \$stmt = \$pdo->prepare(\"
            SELECT id FROM editions 
            ORDER BY edition_date DESC, created_at DESC 
            LIMIT 1
        \");
        \$stmt->execute();
        \$latest = \$stmt->fetch(PDO::FETCH_ASSOC);
        
        if (\$latest) {
            return \"edition.php?id=\" . \$latest['id'];
        }
        
        // Fallback to categories page if no editions exist
        return \"categories.php\";
    } catch (Exception \$e) {
        // Fallback to categories page on error
        return \"categories.php\";
    }
}

// Redirect to the latest featured edition
\$redirect_url = get_latest_featured_edition_url();
header('Location: ' . \$redirect_url);
exit;
?>";
        file_put_contents("$tenantDir/public/index.php", $publicIndexContent);
        
        // Update admin index.php to use tenant config  
        $adminIndexPath = "$tenantDir/admin/index.php";
        if (file_exists($adminIndexPath)) {
            $adminIndexContent = file_get_contents($adminIndexPath);
            // Replace config path to use tenant config
            $adminIndexContent = preg_replace(
                "/(require_once|include_once|require|include)\\s+['\"]\\.\\.\/config\\.php['\"]/",
                "$1 __DIR__ . '/../config.php'",
                $adminIndexContent
            );
            file_put_contents($adminIndexPath, $adminIndexContent);
        }
        
        // Update all PHP files in admin directory to use correct config path
        $adminFiles = glob("$tenantDir/admin/*.php");
        foreach ($adminFiles as $file) {
            $content = file_get_contents($file);
            // Replace relative config includes with absolute path to tenant config
            $content = preg_replace(
                "/(require_once|include_once|require|include)\\s+['\"]\\.\\.\/config\\.php['\"]/",
                "$1 __DIR__ . '/../config.php'",
                $content
            );
            file_put_contents($file, $content);
        }
        
        // Update all PHP files in public directory to use correct config path
        $publicFiles = glob("$tenantDir/public/*.php");
        foreach ($publicFiles as $file) {
            $content = file_get_contents($file);
            // Replace relative config includes with absolute path to tenant config
            $content = preg_replace(
                "/(require_once|include_once|require|include)\\s+['\"]\\.\\.\/config\\.php['\"]/",
                "$1 __DIR__ . '/../config.php'",
                $content
            );
            file_put_contents($file, $content);
        }
        
        // Create .htaccess for tenant admin
        $htaccessContent = "# Tenant Admin .htaccess
RewriteEngine On
RewriteBase /tenants/$subdomain/admin/

# Route all requests to index.php
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L]
";
        file_put_contents("$tenantDir/admin/.htaccess", $htaccessContent);
        
        // Create .htaccess for tenant public
        $htaccessPublicContent = "# Tenant Public .htaccess
RewriteEngine On
RewriteBase /tenants/$subdomain/public/

# Route all requests to index.php
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L]
";
        file_put_contents("$tenantDir/public/.htaccess", $htaccessPublicContent);
        
        // Commit transaction
        $platformConn->commit();
        
        // Send welcome email (simplified - no external dependencies)
        $to = $adminEmail;
        $subject = "Welcome to ePaper SaaS - Your $plan Plan";
        
        // Generate path-based URLs
        $tenantUrl = PLATFORM_BASE_URL . $subdomain . '/';
        $tenantAdminUrl = PLATFORM_BASE_URL . $subdomain . '/admin/';
        
        $message = "
        <html>
        <body>
            <h2>Welcome to ePaper SaaS, $adminName!</h2>
            <p>Your account has been successfully created.</p>
            <p><strong>Company:</strong> $companyName</p>
            <p><strong>Tenant Name:</strong> $subdomain</p>
            <p><strong>Plan:</strong> " . ucfirst($plan) . " ($billing)</p>
            <p><strong>Trial ends:</strong> " . date('F j, Y', strtotime($trialEndDate)) . "</p>
            <p><strong>Public URL:</strong> <a href='$tenantUrl'>$tenantUrl</a></p>
            <p><strong>Admin URL:</strong> <a href='$tenantAdminUrl'>$tenantAdminUrl</a></p>
            <p><strong>Username:</strong> $adminUsername</p>
            <hr>
            <p>You have 14 days of free trial. After that, we'll charge $$price per $billing.</p>
            <p>You can cancel anytime before the trial ends with no charges.</p>
        </body>
        </html>
        ";
        
        $headers = "From: ePaper SaaS <noreply@epaper-saas.com>\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        // Try to send email (won't fail if mail server not configured)
        @mail($to, $subject, $message, $headers);
        
        // Return success response
        sendResponse(true, 'Account created successfully!', [
            'tenant_id' => $tenantId,
            'tenant_name' => $subdomain,
            'trial_end' => $trialEndDate,
            'tenant_url' => $tenantUrl,
            'login_url' => $tenantAdminUrl,
            'username' => $adminUsername
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction
        $platformConn->rollBack();
        
        // Log error
        logError('Transaction failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        throw $e;
    }
    
} catch (Exception $e) {
    // Log error
    logError('Payment processing error', [
        'error' => $e->getMessage(),
        'input' => isset($input) ? $input : []
    ]);
    
    sendResponse(false, 'An error occurred: ' . $e->getMessage());
}
