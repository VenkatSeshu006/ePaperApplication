<?php
/**
 * Tenant Manager for ePaper SaaS Platform
 * Handles tenant creation, management, and context switching
 */

require_once __DIR__ . '/DatabaseManager.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/../utils/CredentialGenerator.php';

class TenantManager {
    private $dbManager;
    private $emailService;
    private $currentTenant = null;
    
    public function __construct() {
        $this->dbManager = DatabaseManager::getInstance();
        $this->emailService = new EmailService();
    }
    
    /**
     * Create a new tenant with auto-generated credentials
     */
    public function createTenant($tenantData, $autoGenerateCredentials = true) {
        $platformConn = $this->dbManager->getPlatformConnection();
        $transactionStarted = false;
        $tenantId = null;
        
        try {
            error_log("=== Starting tenant creation ===");
            error_log("Tenant data: " . json_encode($tenantData));
            
            // Auto-generate credentials if requested
            if ($autoGenerateCredentials) {
                $credentials = CredentialGenerator::generateTenantCredentials($tenantData);
                $tenantData['admin_password'] = $credentials['password'];
                $generatedPassword = $credentials['password']; // Store for email
                error_log("✓ Credentials auto-generated");
            } else {
                $generatedPassword = null;
                error_log("✓ Using provided password");
            }
            
            // Generate subdomain if not provided
            if (empty($tenantData['subdomain'])) {
                $tenantData['subdomain'] = $this->generateUniqueSubdomain($tenantData['company_name']);
                error_log("✓ Subdomain generated: " . $tenantData['subdomain']);
            }
            
            // Get storage limit from subscription plan
            error_log("Looking up plan: " . $tenantData['subscription_plan']);
            $planStmt = $platformConn->prepare("
                SELECT storage_limit_gb FROM subscription_plans 
                WHERE plan_code = ? AND status = 'active'
            ");
            $planStmt->execute([$tenantData['subscription_plan']]);
            $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
            
            // Convert GB to bytes (1 GB = 1024^3 bytes)
            $storageLimit = $plan ? ($plan['storage_limit_gb'] * 1024 * 1024 * 1024) : 5368709120; // Default 5GB
            error_log("✓ Storage limit set to: " . $storageLimit . " bytes");
            
            // Check if connection is already in a transaction
            if ($platformConn->inTransaction()) {
                error_log("WARNING: Connection already in transaction, rolling back first");
                $platformConn->rollBack();
            }
            
            // Start transaction AFTER getting plan data
            $platformConn->beginTransaction();
            $transactionStarted = true;
            error_log("✓ Transaction started");
            
            // Insert tenant record
            error_log("Inserting tenant record");
            $stmt = $platformConn->prepare("
                INSERT INTO tenants (
                    company_name, subdomain, admin_email, admin_first_name, 
                    admin_last_name, admin_password, subscription_plan,
                    storage_limit, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            
            $hashedPassword = password_hash($tenantData['admin_password'], PASSWORD_DEFAULT);
            
            $stmt->execute([
                $tenantData['company_name'],
                $tenantData['subdomain'],
                $tenantData['admin_email'],
                $tenantData['admin_first_name'],
                $tenantData['admin_last_name'],
                $hashedPassword,
                $tenantData['subscription_plan'],
                $storageLimit
            ]);
            
            $tenantId = $platformConn->lastInsertId();
            error_log("✓ Tenant record created with ID: $tenantId");
            
            // Create subscription record (within transaction, BEFORE DDL operations)
            error_log("Creating subscription record");
            $this->createSubscription($tenantId, $tenantData['subscription_plan']);
            error_log("✓ Subscription record created");
            
            // Commit transaction BEFORE DDL operations
            // DDL operations (CREATE DATABASE) cause implicit commit in MySQL
            $platformConn->commit();
            $transactionStarted = false;
            error_log("✓ Transaction committed successfully");
            
            // Now perform DDL and file operations (these are outside transaction)
            // If these fail, we'll need to manually cleanup the tenant record
            
            // Create tenant database (DDL - causes implicit commit)
            error_log("Creating tenant database");
            $this->dbManager->createTenantDatabase($tenantId);
            error_log("✓ Tenant database created");
            
            // Create tenant directory structure
            error_log("Creating tenant directories");
            $this->createTenantDirectories($tenantId);
            error_log("✓ Tenant directories created");
            
            // Copy tenant application files
            error_log("Copying tenant application files");
            $this->copyTenantApplication($tenantId);
            error_log("✓ Tenant application files copied");
            
            // Initialize tenant configuration
            error_log("Initializing tenant configuration");
            $this->initializeTenantConfig($tenantId, $tenantData);
            error_log("✓ Tenant configuration initialized");
            
            error_log("=== Tenant creation completed successfully ===");
            
            // Send welcome email with credentials if auto-generated
            if ($autoGenerateCredentials && $generatedPassword) {
                try {
                    $tenantWelcomeData = [
                        'admin_email' => $tenantData['admin_email'],
                        'admin_first_name' => $tenantData['admin_first_name'],
                        'admin_last_name' => $tenantData['admin_last_name'],
                        'company_name' => $tenantData['company_name'],
                        'subdomain' => $tenantData['subdomain']
                    ];
                    
                    $credentialsData = [
                        'email' => $tenantData['admin_email'],
                        'password' => $generatedPassword
                    ];
                    
                    $this->emailService->sendTenantWelcomeEmail($tenantWelcomeData, $credentialsData);
                } catch (Exception $e) {
                    // Log email error but don't fail tenant creation
                    error_log("Failed to send welcome email for tenant {$tenantId}: " . $e->getMessage());
                }
            }
            
            // Generate proper tenant URLs
            $tenantSubdomain = $tenantData['subdomain'];
            $tenantBaseUrl = str_replace('{tenant_name}', $tenantSubdomain, TENANT_BASE_URL);
            $tenantAdminUrl = str_replace('{tenant_name}', $tenantSubdomain, TENANT_ADMIN_URL);
            
            return [
                'success' => true,
                'tenant_id' => $tenantId,
                'subdomain' => $tenantSubdomain,
                'admin_url' => $tenantAdminUrl,
                'public_url' => $tenantBaseUrl,
                'credentials' => $autoGenerateCredentials ? [
                    'email' => $tenantData['admin_email'],
                    'password' => $generatedPassword
                ] : null
            ];
            
        } catch (Exception $e) {
            error_log("=== Tenant creation FAILED ===");
            error_log("Error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            
            // Only rollback if transaction was started and is still active
            if ($transactionStarted && $platformConn->inTransaction()) {
                try {
                    error_log("Rolling back transaction");
                    $platformConn->rollBack();
                    error_log("✓ Transaction rolled back");
                } catch (Exception $rollbackException) {
                    error_log("ERROR: Rollback failed: " . $rollbackException->getMessage());
                }
            }
            
            // Cleanup on failure
            if ($tenantId) {
                error_log("Cleaning up failed tenant: $tenantId");
                $this->cleanupFailedTenant($tenantId, $tenantData['subdomain'] ?? null);
            }
            
            throw new Exception("Failed to create tenant: " . $e->getMessage());
        }
    }
    
    /**
     * Get tenant by subdomain
     */
    public function getTenantBySubdomain($subdomain) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("
            SELECT t.*, s.plan, s.status as subscription_status, s.expires_at
            FROM tenants t
            LEFT JOIN subscriptions s ON t.id = s.tenant_id AND s.status = 'active'
            WHERE t.subdomain = ? AND t.status = 'active'
        ");
        $stmt->execute([$subdomain]);
        
        return $stmt->fetch();
    }
    
    /**
     * Get tenant by ID
     */
    public function getTenantById($tenantId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("
            SELECT t.*, s.plan, s.status as subscription_status, s.expires_at
            FROM tenants t
            LEFT JOIN subscriptions s ON t.id = s.tenant_id AND s.status = 'active'
            WHERE t.id = ? AND t.status = 'active'
        ");
        $stmt->execute([$tenantId]);
        
        return $stmt->fetch();
    }
    
    /**
     * Update tenant
     */
    public function updateTenant($tenantId, $data) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $updateFields = [];
        $params = [];
        
        $allowedFields = ['company_name', 'admin_email', 'admin_first_name', 'admin_last_name', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            return false;
        }
        
        $params[] = $tenantId;
        
        $stmt = $platformConn->prepare("
            UPDATE tenants 
            SET " . implode(', ', $updateFields) . ", updated_at = NOW()
            WHERE id = ?
        ");
        
        return $stmt->execute($params);
    }
    
    /**
     * Set current tenant context
     */
    public function setCurrentTenant($tenantId) {
        $this->currentTenant = $this->getTenantById($tenantId);
        
        if (!$this->currentTenant) {
            throw new Exception("Tenant not found or inactive");
        }
        
        // Set tenant-specific session
        $_SESSION['tenant_id'] = $tenantId;
        $_SESSION['tenant_subdomain'] = $this->currentTenant['subdomain'];
        
        return $this->currentTenant;
    }
    
    /**
     * Get current tenant
     */
    public function getCurrentTenant() {
        return $this->currentTenant;
    }
    
    /**
     * Get tenant storage usage
     */
    public function getTenantStorageUsage($tenantId) {
        // Get database size
        $dbSize = $this->dbManager->getTenantDatabaseSize($tenantId);
        
        // Get file storage size
        $fileSize = $this->calculateTenantFileStorage($tenantId);
        
        return [
            'database_size' => $dbSize,
            'file_size' => $fileSize,
            'total_size' => $dbSize + $fileSize
        ];
    }
    
    /**
     * Check if tenant has exceeded storage limit
     */
    public function hasExceededStorageLimit($tenantId) {
        $tenant = $this->getTenantById($tenantId);
        $usage = $this->getTenantStorageUsage($tenantId);
        
        return $usage['total_size'] > $tenant['storage_limit'];
    }
    
    /**
     * Create tenant directories
     */
    private function createTenantDirectories($tenantId) {
        $tenant = $this->getTenantById($tenantId);
        $tenantPath = TENANTS_PATH . $tenant['subdomain'];
        
        $directories = [
            $tenantPath,
            $tenantPath . '/uploads',
            $tenantPath . '/uploads/editions',
            $tenantPath . '/uploads/categories',
            $tenantPath . '/uploads/clips',
            $tenantPath . '/uploads/areamaps',
            $tenantPath . '/uploads/settings'
        ];
        
        foreach ($directories as $dir) {
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }
    
    /**
     * Copy tenant application files
     */
    private function copyTenantApplication($tenantId) {
        $tenant = $this->getTenantById($tenantId);
        $sourcePath = TENANT_TEMPLATE_PATH;
        $destPath = TENANTS_PATH . $tenant['subdomain'];
        
        error_log("Setting up tenant application (FAST MODE - minimal copy)");
        
        // FAST MODE: Instead of copying 145MB of files, create minimal structure
        // All tenants will share the same ePaper codebase
        
        // Create essential directories only
        $essentialDirs = [
            'admin',
            'public', 
            'uploads',
            'uploads/editions',
            'uploads/categories',
            'uploads/clips',
            'uploads/areamaps',
            'uploads/settings'
        ];
        
        foreach ($essentialDirs as $dir) {
            $dirPath = $destPath . '/' . $dir;
            if (!is_dir($dirPath)) {
                mkdir($dirPath, 0755, true);
            }
        }
        
        // Create index redirects to use shared ePaper app
        // The TenantRouter already sets session variables before calling these files
        // So we just need to redirect to the shared ePaper application
        
        // Admin index - redirect to shared admin
        $adminIndexContent = "<?php\n";
        $adminIndexContent .= "// Tenant context is already set by TenantRouter in session\n";
        $adminIndexContent .= "// Just load the shared ePaper admin application\n";
        $adminIndexContent .= "require_once __DIR__ . '/../../ePaper/admin/index.php';\n";
        file_put_contents($destPath . '/admin/index.php', $adminIndexContent);
        
        // Public index - redirect to shared public
        $publicIndexContent = "<?php\n";
        $publicIndexContent .= "// Tenant context is already set by TenantRouter in session\n";
        $publicIndexContent .= "// Just load the shared ePaper public application\n";
        $publicIndexContent .= "require_once __DIR__ . '/../../ePaper/public/index.php';\n";
        file_put_contents($destPath . '/public/index.php', $publicIndexContent);
        
        error_log("✓ Tenant application structure created in <1 second (no heavy copying!)");
    }
    
    /**
     * Initialize tenant-specific configuration
     */
    private function initializeTenantConfig($tenantId, $tenantData) {
        $tenant = $this->getTenantById($tenantId);
        $configPath = TENANTS_PATH . $tenant['subdomain'] . '/config.php';
        
        // Generate proper tenant URLs
        $tenantBaseUrl = str_replace('{tenant_name}', $tenant['subdomain'], TENANT_BASE_URL);
        
        $configContent = "<?php\n";
        $configContent .= "// Tenant Configuration for: " . $tenant['company_name'] . "\n";
        $configContent .= "define('TENANT_ID', " . $tenantId . ");\n";
        $configContent .= "define('TENANT_SUBDOMAIN', '" . $tenant['subdomain'] . "');\n";
        $configContent .= "define('TENANT_DB_NAME', 'epaper_tenant_" . $tenantId . "');\n\n";
        
        $configContent .= "// Database Configuration\n";
        $configContent .= "\$host = '" . DB_HOST . "';\n";
        $configContent .= "\$db = 'epaper_tenant_" . $tenantId . "';\n";
        $configContent .= "\$user = '" . DB_USERNAME . "';\n";
        $configContent .= "\$pass = '" . DB_PASSWORD . "';\n\n";
        
        $configContent .= "// Tenant URLs (Path-based: aumverse.local/tenant_name/)\n";
        $configContent .= "define('BASE_URL', '" . $tenantBaseUrl . "');\n";
        $configContent .= "define('ADMIN_URL', '" . $tenantBaseUrl . "admin/');\n";
        $configContent .= "define('PUBLIC_URL', '" . $tenantBaseUrl . "');\n\n";
        
        $configContent .= "try {\n";
        $configContent .= "    \$pdo = new PDO(\"mysql:host=\$host;dbname=\$db;charset=utf8mb4\", \$user, \$pass);\n";
        $configContent .= "    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n";
        $configContent .= "} catch (PDOException \$e) {\n";
        $configContent .= "    die(\"Database connection failed: \" . \$e->getMessage());\n";
        $configContent .= "}\n";
        $configContent .= "?>";
        
        file_put_contents($configPath, $configContent);
    }
    
    /**
     * Create subscription record
     */
    private function createSubscription($tenantId, $plan) {
        // Note: This method should NOT start a new transaction
        // It should be called within an existing transaction
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            // Get plan details
            $planDetails = SUBSCRIPTION_PLANS[$plan] ?? null;
            if (!$planDetails) {
                throw new Exception("Invalid subscription plan: $plan");
            }
            
            // Set trial period and dates
            $trialPeriodDays = 14;
            $currentPeriodStart = date('Y-m-d H:i:s'); // Now
            $currentPeriodEnd = date('Y-m-d H:i:s', strtotime("+{$trialPeriodDays} days"));
            $trialEnd = date('Y-m-d H:i:s', strtotime("+{$trialPeriodDays} days"));
            
            error_log("Creating subscription for tenant $tenantId:");
            error_log("  - Plan: $plan");
            error_log("  - Status: trialing (free trial)");
            error_log("  - Period: $currentPeriodStart to $currentPeriodEnd");
            error_log("  - Trial ends: $trialEnd");
            
            $stmt = $platformConn->prepare("
                INSERT INTO subscriptions (
                    tenant_id, 
                    plan, 
                    billing_cycle,
                    status, 
                    current_period_start,
                    current_period_end,
                    expires_at,
                    trial_end,
                    created_at, 
                    updated_at
                ) VALUES (?, ?, 'monthly', 'trialing', ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $result = $stmt->execute([
                $tenantId, 
                $plan, 
                $currentPeriodStart,
                $currentPeriodEnd,
                $currentPeriodEnd, // expires_at same as current_period_end
                $trialEnd
            ]);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                throw new Exception("Failed to create subscription: " . $errorInfo[2]);
            }
            
            error_log("✓ Subscription created successfully for tenant $tenantId");
            return true;
            
        } catch (Exception $e) {
            error_log("ERROR in createSubscription: " . $e->getMessage());
            throw $e; // Re-throw to be caught by parent transaction
        }
    }
    
    /**
     * Calculate tenant file storage size
     */
    private function calculateTenantFileStorage($tenantId) {
        $tenant = $this->getTenantById($tenantId);
        $tenantPath = TENANTS_PATH . $tenant['subdomain'] . '/uploads';
        
        if (!is_dir($tenantPath)) {
            return 0;
        }
        
        $size = 0;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tenantPath));
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        
        return $size;
    }
    
    /**
     * Recursive copy function with exclusions
     */
    private function recursiveCopy($src, $dst, $excludeDirs = []) {
        // Default directories to exclude
        $defaultExcludes = ['uploads', 'node_modules', '.git', '.vscode', 'vendor'];
        $excludeDirs = array_merge($defaultExcludes, $excludeDirs);
        
        $dir = opendir($src);
        if (!is_dir($dst)) {
            mkdir($dst, 0755, true);
        }
        
        while (($file = readdir($dir)) !== false) {
            if ($file != '.' && $file != '..') {
                // Skip excluded directories
                if (is_dir($src . '/' . $file) && in_array($file, $excludeDirs)) {
                    error_log("Skipping excluded directory: $file");
                    continue;
                }
                
                if (is_dir($src . '/' . $file)) {
                    $this->recursiveCopy($src . '/' . $file, $dst . '/' . $file, $excludeDirs);
                } else {
                    copy($src . '/' . $file, $dst . '/' . $file);
                }
            }
        }
        closedir($dir);
    }
    
    /**
     * Cleanup failed tenant creation
     */
    private function cleanupFailedTenant($tenantId, $subdomain) {
        try {
            if ($tenantId) {
                $this->dbManager->dropTenantDatabase($tenantId);
            }
            
            if ($subdomain) {
                $tenantPath = TENANTS_PATH . $subdomain;
                if (is_dir($tenantPath)) {
                    $this->recursiveDelete($tenantPath);
                }
            }
        } catch (Exception $e) {
            // Log cleanup failure but don't throw
            error_log("Failed to cleanup tenant: " . $e->getMessage());
        }
    }
    
    /**
     * Get tenants by subscription plan
     */
    public function getTenantsByPlan($planCode) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("
            SELECT * FROM tenants 
            WHERE subscription_plan = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$planCode]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Recursive delete function
     */
    private function recursiveDelete($dir) {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (is_dir($dir . "/" . $object)) {
                        $this->recursiveDelete($dir . "/" . $object);
                    } else {
                        unlink($dir . "/" . $object);
                    }
                }
            }
            rmdir($dir);
        }
    }
    
    /**
     * Generate unique subdomain for tenant
     */
    private function generateUniqueSubdomain($companyName) {
        $platformConn = $this->dbManager->getPlatformConnection();
        $baseSubdomain = CredentialGenerator::generateSubdomain($companyName);
        $subdomain = $baseSubdomain;
        $counter = 1;
        
        // Check for uniqueness
        while ($this->subdomainExists($subdomain)) {
            $subdomain = $baseSubdomain . $counter;
            $counter++;
        }
        
        return $subdomain;
    }
    
    /**
     * Check if subdomain already exists
     */
    private function subdomainExists($subdomain) {
        $platformConn = $this->dbManager->getPlatformConnection();
        $stmt = $platformConn->prepare("SELECT COUNT(*) FROM tenants WHERE subdomain = ?");
        $stmt->execute([$subdomain]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Public method to check if subdomain is available
     */
    public function isSubdomainAvailable($subdomain) {
        return !$this->subdomainExists($subdomain);
    }
    
    /**
     * Check if email already exists
     */
    public function emailExists($email) {
        $platformConn = $this->dbManager->getPlatformConnection();
        $stmt = $platformConn->prepare("SELECT COUNT(*) FROM tenants WHERE admin_email = ?");
        $stmt->execute([$email]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Cancel tenant subscription (keeps tenant active but stops billing)
     * @param int $tenantId The tenant ID
     * @param string $reason Reason for cancellation
     * @param bool $immediate If true, cancel immediately. If false, cancel at period end
     * @return array Result with success status and message
     */
    public function cancelSubscription($tenantId, $reason = '', $immediate = false) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            error_log("=== Starting subscription cancellation for tenant $tenantId ===");
            
            // Get tenant details
            $tenant = $this->getTenantById($tenantId);
            if (!$tenant) {
                throw new Exception("Tenant not found");
            }
            
            // Get active subscription
            $stmt = $platformConn->prepare("
                SELECT * FROM subscriptions 
                WHERE tenant_id = ? AND status != 'cancelled'
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$tenantId]);
            $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$subscription) {
                throw new Exception("No active subscription found");
            }
            
            $platformConn->beginTransaction();
            
            if ($immediate) {
                // Cancel immediately - set status to cancelled and end date to now
                $stmt = $platformConn->prepare("
                    UPDATE subscriptions 
                    SET status = 'cancelled',
                        cancelled_at = NOW(),
                        current_period_end = NOW(),
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$subscription['id']]);
                
                // Update tenant status to suspended
                $stmt = $platformConn->prepare("
                    UPDATE tenants 
                    SET status = 'suspended',
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$tenantId]);
                
                $message = "Subscription cancelled immediately. Tenant access suspended.";
                error_log("✓ Immediate cancellation completed");
                
            } else {
                // Cancel at period end - keep active until current period expires
                $stmt = $platformConn->prepare("
                    UPDATE subscriptions 
                    SET status = 'cancelled',
                        cancelled_at = NOW(),
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$subscription['id']]);
                
                // Keep tenant active until period end
                $periodEnd = $subscription['current_period_end'];
                $message = "Subscription will be cancelled at period end: " . $periodEnd;
                error_log("✓ Scheduled cancellation for end of period: $periodEnd");
            }
            
            // Log the cancellation in audit logs
            $stmt = $platformConn->prepare("
                INSERT INTO audit_logs (
                    admin_id, action, target_type, target_id, 
                    details, ip_address, created_at
                ) VALUES (?, 'subscription_cancelled', 'tenant', ?, ?, ?, NOW())
            ");
            
            $adminId = $_SESSION['platform_admin_id'] ?? 0;
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
            $details = json_encode([
                'subscription_id' => $subscription['id'],
                'plan' => $subscription['plan'],
                'immediate' => $immediate,
                'reason' => $reason,
                'cancelled_at' => date('Y-m-d H:i:s')
            ]);
            
            $stmt->execute([$adminId, $tenantId, $details, $ipAddress]);
            
            $platformConn->commit();
            
            // Send cancellation email
            try {
                $emailData = [
                    'company_name' => $tenant['company_name'],
                    'admin_email' => $tenant['admin_email'],
                    'admin_first_name' => $tenant['admin_first_name'],
                    'plan' => $subscription['plan'],
                    'cancellation_type' => $immediate ? 'immediate' : 'end_of_period',
                    'period_end' => $subscription['current_period_end'],
                    'reason' => $reason
                ];
                
                $this->emailService->sendSubscriptionCancellationEmail($emailData);
                error_log("✓ Cancellation email sent");
            } catch (Exception $e) {
                error_log("WARNING: Failed to send cancellation email: " . $e->getMessage());
            }
            
            return [
                'success' => true,
                'message' => $message,
                'tenant_id' => $tenantId,
                'subscription_id' => $subscription['id'],
                'immediate' => $immediate
            ];
            
        } catch (Exception $e) {
            if ($platformConn->inTransaction()) {
                $platformConn->rollBack();
            }
            error_log("ERROR: Subscription cancellation failed: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to cancel subscription: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Completely delete a tenant and all associated data
     * WARNING: This is a destructive operation that cannot be undone
     * @param int $tenantId The tenant ID to delete
     * @param bool $deleteDatabase Whether to drop the tenant database
     * @param bool $deleteFiles Whether to delete tenant files
     * @return array Result with success status and message
     */
    public function deleteTenant($tenantId, $deleteDatabase = true, $deleteFiles = true) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            error_log("=== Starting COMPLETE tenant deletion for tenant $tenantId ===");
            error_log("WARNING: This will permanently delete all tenant data!");
            
            // Get tenant details before deletion
            $tenant = $this->getTenantById($tenantId);
            if (!$tenant) {
                throw new Exception("Tenant not found");
            }
            
            $subdomain = $tenant['subdomain'];
            $companyName = $tenant['company_name'];
            
            error_log("Deleting tenant: $companyName (subdomain: $subdomain)");
            
            // Step 1: Delete tenant database
            if ($deleteDatabase) {
                $dbName = 'epaper_tenant_' . $tenantId;
                error_log("Dropping database: $dbName");
                
                try {
                    $platformConn->exec("DROP DATABASE IF EXISTS `$dbName`");
                    error_log("✓ Database dropped successfully");
                } catch (Exception $e) {
                    error_log("WARNING: Failed to drop database: " . $e->getMessage());
                    throw new Exception("Failed to drop tenant database: " . $e->getMessage());
                }
            }
            
            // Step 2: Delete tenant files
            if ($deleteFiles) {
                $tenantPath = TENANTS_PATH . $subdomain;
                error_log("Deleting tenant directory: $tenantPath");
                
                if (is_dir($tenantPath)) {
                    try {
                        $this->recursiveDelete($tenantPath);
                        error_log("✓ Tenant directory deleted successfully");
                    } catch (Exception $e) {
                        error_log("WARNING: Failed to delete tenant directory: " . $e->getMessage());
                        throw new Exception("Failed to delete tenant files: " . $e->getMessage());
                    }
                } else {
                    error_log("NOTE: Tenant directory not found (may have been deleted already)");
                }
            }
            
            // Step 3: Delete platform records (will cascade to related tables due to FOREIGN KEY constraints)
            // This will automatically delete: subscriptions, invoices, payments, webhook_logs, etc.
            $platformConn->beginTransaction();
            
            // Log the deletion BEFORE deleting the tenant record
            $stmt = $platformConn->prepare("
                INSERT INTO audit_logs (
                    admin_id, action, target_type, target_id, 
                    details, ip_address, created_at
                ) VALUES (?, 'tenant_deleted', 'tenant', ?, ?, ?, NOW())
            ");
            
            $adminId = $_SESSION['platform_admin_id'] ?? 0;
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
            $details = json_encode([
                'company_name' => $companyName,
                'subdomain' => $subdomain,
                'admin_email' => $tenant['admin_email'],
                'database_deleted' => $deleteDatabase,
                'files_deleted' => $deleteFiles,
                'deleted_at' => date('Y-m-d H:i:s')
            ]);
            
            $stmt->execute([$adminId, $tenantId, $details, $ipAddress]);
            error_log("✓ Audit log created");
            
            // Now delete the tenant record (CASCADE will delete related records)
            $stmt = $platformConn->prepare("DELETE FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            error_log("✓ Tenant record deleted from platform database");
            
            $platformConn->commit();
            
            // Send deletion notification email
            try {
                $emailData = [
                    'company_name' => $companyName,
                    'admin_email' => $tenant['admin_email'],
                    'admin_first_name' => $tenant['admin_first_name'],
                    'subdomain' => $subdomain,
                    'deleted_at' => date('Y-m-d H:i:s')
                ];
                
                $this->emailService->sendTenantDeletionEmail($emailData);
                error_log("✓ Deletion notification email sent");
            } catch (Exception $e) {
                error_log("WARNING: Failed to send deletion email: " . $e->getMessage());
            }
            
            error_log("=== Tenant deletion completed successfully ===");
            
            return [
                'success' => true,
                'message' => "Tenant '$companyName' has been completely deleted.",
                'tenant_id' => $tenantId,
                'subdomain' => $subdomain,
                'database_deleted' => $deleteDatabase,
                'files_deleted' => $deleteFiles
            ];
            
        } catch (Exception $e) {
            if ($platformConn->inTransaction()) {
                $platformConn->rollBack();
            }
            error_log("ERROR: Tenant deletion failed: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to delete tenant: ' . $e->getMessage()
            ];
        }
    }
}
?>