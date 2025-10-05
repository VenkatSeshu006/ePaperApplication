<?php
/**
 * Storage Expansion Manager
 * Handles smooth storage limit increases during plan upgrades
 */

require_once __DIR__ . '/DatabaseManager.php';
require_once __DIR__ . '/EmailService.php';

class StorageExpansionManager {
    private $dbManager;
    private $emailService;
    
    public function __construct() {
        $this->dbManager = DatabaseManager::getInstance();
        $this->emailService = new EmailService();
    }
    
    /**
     * Expand tenant storage limit safely
     */
    public function expandTenantStorage($tenantId, $newStorageLimit, $planName = null) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            // Get current tenant info
            $stmt = $platformConn->prepare("SELECT * FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            $tenant = $stmt->fetch();
            
            if (!$tenant) {
                throw new Exception("Tenant not found");
            }
            
            $oldLimit = $tenant['storage_limit'];
            
            // Validate expansion (should only increase, not decrease)
            if ($newStorageLimit <= $oldLimit) {
                return [
                    'success' => false,
                    'message' => 'New storage limit must be greater than current limit'
                ];
            }
            
            // Update tenant storage limit
            $stmt = $platformConn->prepare("
                UPDATE tenants 
                SET storage_limit = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$newStorageLimit, $tenantId]);
            
            // Log the storage expansion
            $this->logStorageExpansion($tenantId, $oldLimit, $newStorageLimit, $planName);
            
            // Check if tenant was previously over limit and send notification
            $currentUsage = $this->getCurrentStorageUsage($tenantId);
            $wasOverLimit = $currentUsage > $oldLimit;
            $nowUnderLimit = $currentUsage <= $newStorageLimit;
            
            if ($wasOverLimit && $nowUnderLimit) {
                $this->sendStorageExpansionNotification($tenant, $oldLimit, $newStorageLimit, $planName);
            }
            
            // Update tenant config if exists
            $this->updateTenantConfig($tenantId, $newStorageLimit);
            
            return [
                'success' => true,
                'message' => 'Storage limit expanded successfully',
                'old_limit' => $oldLimit,
                'new_limit' => $newStorageLimit,
                'current_usage' => $currentUsage
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to expand storage: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Check if tenant storage needs expansion based on usage
     */
    public function checkStorageExpansionNeeds($tenantId, $warningThreshold = 90) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("SELECT * FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            $tenant = $stmt->fetch();
            
            if (!$tenant) {
                return null;
            }
            
            $currentUsage = $this->getCurrentStorageUsage($tenantId);
            $currentLimit = $tenant['storage_limit'];
            $usagePercent = $currentLimit > 0 ? ($currentUsage / $currentLimit) * 100 : 0;
            
            return [
                'tenant_id' => $tenantId,
                'current_usage' => $currentUsage,
                'current_limit' => $currentLimit,
                'usage_percent' => $usagePercent,
                'needs_warning' => $usagePercent >= $warningThreshold,
                'over_limit' => $currentUsage > $currentLimit,
                'recommended_expansion' => $usagePercent >= $warningThreshold ? 
                    $this->calculateRecommendedExpansion($currentUsage, $currentLimit) : null
            ];
            
        } catch (Exception $e) {
            error_log("Storage expansion check failed for tenant {$tenantId}: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get current storage usage for tenant
     */
    private function getCurrentStorageUsage($tenantId) {
        // Get file storage usage
        $fileUsage = $this->getFileStorageUsage($tenantId);
        
        // Get database storage usage
        $dbUsage = $this->getDatabaseStorageUsage($tenantId);
        
        return $fileUsage + $dbUsage;
    }
    
    /**
     * Get file storage usage
     */
    private function getFileStorageUsage($tenantId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("SELECT subdomain FROM tenants WHERE id = ?");
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch();
        
        if (!$tenant) {
            return 0;
        }
        
        $tenantPath = TENANTS_PATH . $tenant['subdomain'];
        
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
     * Get database storage usage
     */
    private function getDatabaseStorageUsage($tenantId) {
        try {
            $tenantConn = $this->dbManager->getTenantConnection($tenantId);
            
            $stmt = $tenantConn->query("
                SELECT ROUND(SUM(data_length + index_length), 0) as database_size
                FROM information_schema.tables 
                WHERE table_schema = DATABASE()
            ");
            
            $result = $stmt->fetch();
            return $result['database_size'] ?? 0;
            
        } catch (Exception $e) {
            error_log("Failed to get database storage for tenant {$tenantId}: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Calculate recommended storage expansion
     */
    private function calculateRecommendedExpansion($currentUsage, $currentLimit) {
        // Recommend 150% of current usage or 50% increase from current limit, whichever is higher
        $recommendation1 = $currentUsage * 1.5;
        $recommendation2 = $currentLimit * 1.5;
        
        $recommended = max($recommendation1, $recommendation2);
        
        // Round up to nearest GB
        return ceil($recommended / (1024 * 1024 * 1024)) * (1024 * 1024 * 1024);
    }
    
    /**
     * Log storage expansion for audit trail
     */
    private function logStorageExpansion($tenantId, $oldLimit, $newLimit, $planName) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("
                INSERT INTO audit_logs (
                    tenant_id, action, details, created_at
                ) VALUES (?, ?, ?, NOW())
            ");
            
            $details = json_encode([
                'action' => 'storage_expansion',
                'old_limit' => $oldLimit,
                'new_limit' => $newLimit,
                'plan_name' => $planName,
                'expansion_gb' => round(($newLimit - $oldLimit) / (1024*1024*1024), 2)
            ]);
            
            $stmt->execute([
                $tenantId,
                'storage_expansion',
                $details
            ]);
            
        } catch (Exception $e) {
            error_log("Failed to log storage expansion: " . $e->getMessage());
        }
    }
    
    /**
     * Send storage expansion notification
     */
    private function sendStorageExpansionNotification($tenant, $oldLimit, $newLimit, $planName) {
        try {
            $oldLimitGB = round($oldLimit / (1024*1024*1024), 1);
            $newLimitGB = round($newLimit / (1024*1024*1024), 1);
            
            $subject = "Storage Limit Expanded - {$tenant['company_name']}";
            
            $htmlContent = $this->getStorageExpansionEmailTemplate(
                $tenant, $oldLimitGB, $newLimitGB, $planName
            );
            
            $textContent = $this->getStorageExpansionTextTemplate(
                $tenant, $oldLimitGB, $newLimitGB, $planName
            );
            
            $this->emailService->sendEmail(
                $tenant['admin_email'],
                $tenant['admin_first_name'] . ' ' . $tenant['admin_last_name'],
                $subject,
                $htmlContent,
                $textContent
            );
            
        } catch (Exception $e) {
            error_log("Failed to send storage expansion notification: " . $e->getMessage());
        }
    }
    
    /**
     * Update tenant configuration with new storage limit
     */
    private function updateTenantConfig($tenantId, $newStorageLimit) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("SELECT subdomain FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            $tenant = $stmt->fetch();
            
            if (!$tenant) {
                return;
            }
            
            $configPath = TENANTS_PATH . $tenant['subdomain'] . '/config.php';
            
            if (file_exists($configPath)) {
                $config = file_get_contents($configPath);
                
                // Update storage limit in config
                $pattern = "/define\s*\(\s*['\"]STORAGE_LIMIT['\"]\s*,\s*\d+\s*\)/";
                $replacement = "define('STORAGE_LIMIT', {$newStorageLimit})";
                
                if (preg_match($pattern, $config)) {
                    $config = preg_replace($pattern, $replacement, $config);
                } else {
                    // Add storage limit if not exists
                    $config .= "\ndefine('STORAGE_LIMIT', {$newStorageLimit});\n";
                }
                
                file_put_contents($configPath, $config);
            }
            
        } catch (Exception $e) {
            error_log("Failed to update tenant config: " . $e->getMessage());
        }
    }
    
    /**
     * Get storage expansion email template
     */
    private function getStorageExpansionEmailTemplate($tenant, $oldLimitGB, $newLimitGB, $planName) {
        $planText = $planName ? " as part of your {$planName} plan upgrade" : '';
        
        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='margin: 0; font-size: 28px;'>Storage Expanded!</h1>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Your storage limit has been increased</p>
            </div>
            
            <div style='padding: 30px; background: #f8f9fa; border-radius: 0 0 10px 10px;'>
                <div style='background: white; padding: 25px; border-radius: 8px; margin-bottom: 20px;'>
                    <h2 style='color: #333; margin-top: 0;'>Hello {$tenant['admin_first_name']},</h2>
                    
                    <p style='color: #666; line-height: 1.6;'>
                        Great news! Your storage limit for <strong>{$tenant['company_name']}</strong> 
                        has been expanded{$planText}.
                    </p>
                    
                    <div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <div style='display: flex; justify-content: space-between; align-items: center;'>
                            <div style='text-align: center; flex: 1;'>
                                <div style='font-size: 24px; font-weight: bold; color: #1976d2;'>{$oldLimitGB}GB</div>
                                <div style='color: #666; font-size: 14px;'>Previous Limit</div>
                            </div>
                            <div style='flex: 0 0 40px; text-align: center;'>
                                <span style='font-size: 20px; color: #4caf50;'>→</span>
                            </div>
                            <div style='text-align: center; flex: 1;'>
                                <div style='font-size: 24px; font-weight: bold; color: #4caf50;'>{$newLimitGB}GB</div>
                                <div style='color: #666; font-size: 14px;'>New Limit</div>
                            </div>
                        </div>
                    </div>
                    
                    <p style='color: #666; line-height: 1.6;'>
                        You can now upload more content, create additional editions, and expand your ePaper without 
                        worrying about storage constraints. All your existing content remains unchanged and accessible.
                    </p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . TENANT_BASE_URL . $tenant['subdomain'] . "/admin/' 
                           style='background: #4caf50; color: white; padding: 12px 30px; text-decoration: none; 
                                  border-radius: 25px; font-weight: bold; display: inline-block;'>
                            Access Your Admin Panel
                        </a>
                    </div>
                </div>
                
                <div style='text-align: center; color: #999; font-size: 12px;'>
                    <p>If you have any questions, please contact our support team.</p>
                    <p>© " . date('Y') . " ePaper SaaS Platform. All rights reserved.</p>
                </div>
            </div>
        </div>";
    }
    
    /**
     * Get storage expansion text template
     */
    private function getStorageExpansionTextTemplate($tenant, $oldLimitGB, $newLimitGB, $planName) {
        $planText = $planName ? " as part of your {$planName} plan upgrade" : '';
        
        return "
Storage Expanded!

Hello {$tenant['admin_first_name']},

Great news! Your storage limit for {$tenant['company_name']} has been expanded{$planText}.

Previous Limit: {$oldLimitGB}GB
New Limit: {$newLimitGB}GB

You can now upload more content, create additional editions, and expand your ePaper without worrying about storage constraints. All your existing content remains unchanged and accessible.

Access your admin panel: " . TENANT_BASE_URL . $tenant['subdomain'] . "/admin/

If you have any questions, please contact our support team.

© " . date('Y') . " ePaper SaaS Platform. All rights reserved.
        ";
    }
    
    /**
     * Perform maintenance check for all tenants' storage
     */
    public function performStorageMaintenanceCheck() {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->query("
                SELECT id, company_name, admin_email, storage_limit, subdomain
                FROM tenants 
                WHERE status = 'active'
            ");
            
            $tenants = $stmt->fetchAll();
            $results = [];
            
            foreach ($tenants as $tenant) {
                $check = $this->checkStorageExpansionNeeds($tenant['id']);
                if ($check && $check['needs_warning']) {
                    $results[] = $check;
                    
                    // Send warning email if over 90% usage
                    if ($check['usage_percent'] >= 90) {
                        $this->emailService->sendStorageWarningEmail($tenant, $check);
                    }
                }
            }
            
            return $results;
            
        } catch (Exception $e) {
            error_log("Storage maintenance check failed: " . $e->getMessage());
            return [];
        }
    }
}

?>