<?php
/**
 * Storage Manager for ePaper SaaS Platform
 * Handles storage usage tracking, quota enforcement, and storage statistics
 */

require_once __DIR__ . '/DatabaseManager.php';

class StorageManager {
    private $dbManager;
    
    public function __construct() {
        $this->dbManager = DatabaseManager::getInstance();
    }
    
    /**
     * Calculate total storage usage for a tenant
     */
    public function calculateTenantStorageUsage($tenantId) {
        try {
            $tenantConn = $this->dbManager->getTenantConnection($tenantId);
            $uploadPaths = $this->getTenantUploadPaths($tenantId);
            
            $totalSize = 0;
            $breakdown = [
                'editions' => 0,
                'categories' => 0,
                'clips' => 0,
                'settings' => 0,
                'areamaps' => 0,
                'other' => 0
            ];
            
            foreach ($uploadPaths as $type => $path) {
                if (is_dir($path)) {
                    $size = $this->calculateDirectorySize($path);
                    $breakdown[$type] = $size;
                    $totalSize += $size;
                }
            }
            
            // Update tenant storage usage in platform database
            $this->updateTenantStorageUsage($tenantId, $totalSize);
            
            return [
                'total_size' => $totalSize,
                'breakdown' => $breakdown,
                'formatted_total' => $this->formatStorageSize($totalSize),
                'last_calculated' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            error_log("Error calculating storage for tenant $tenantId: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get tenant upload directory paths
     */
    private function getTenantUploadPaths($tenantId) {
        $tenantInfo = $this->getTenantInfo($tenantId);
        $tenantBasePath = __DIR__ . '/../../tenants/' . $tenantInfo['subdomain'] . '/uploads';
        
        return [
            'editions' => $tenantBasePath . '/editions',
            'categories' => $tenantBasePath . '/categories',
            'clips' => $tenantBasePath . '/clips',
            'settings' => $tenantBasePath . '/settings',
            'areamaps' => $tenantBasePath . '/areamaps'
        ];
    }
    
    /**
     * Calculate directory size recursively
     */
    private function calculateDirectorySize($directory) {
        $size = 0;
        
        if (!is_dir($directory)) {
            return 0;
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        
        return $size;
    }
    
    /**
     * Update tenant storage usage in platform database
     */
    public function updateTenantStorageUsage($tenantId, $storageUsed) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("
                UPDATE tenants 
                SET storage_used = ?, last_storage_check = NOW() 
                WHERE id = ?
            ");
            
            return $stmt->execute([$storageUsed, $tenantId]);
            
        } catch (Exception $e) {
            error_log("Error updating storage usage for tenant $tenantId: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get tenant storage statistics
     */
    public function getTenantStorageStats($tenantId) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("
                SELECT 
                    storage_used,
                    storage_limit,
                    last_storage_check,
                    storage_warning_sent,
                    (storage_used / storage_limit * 100) as usage_percentage
                FROM tenants 
                WHERE id = ?
            ");
            $stmt->execute([$tenantId]);
            
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($stats) {
                $stats['formatted_used'] = $this->formatStorageSize($stats['storage_used']);
                $stats['formatted_limit'] = $this->formatStorageSize($stats['storage_limit']);
                $stats['available_space'] = $stats['storage_limit'] - $stats['storage_used'];
                $stats['formatted_available'] = $this->formatStorageSize($stats['available_space']);
                $stats['is_over_limit'] = $stats['storage_used'] > $stats['storage_limit'];
                $stats['is_near_limit'] = $stats['usage_percentage'] >= 90;
                $stats['is_warning_threshold'] = $stats['usage_percentage'] >= 75;
            }
            
            return $stats;
            
        } catch (Exception $e) {
            error_log("Error getting storage stats for tenant $tenantId: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Check if tenant can upload a file of given size
     */
    public function canUploadFile($tenantId, $fileSize) {
        try {
            $stats = $this->getTenantStorageStats($tenantId);
            
            if (!$stats) {
                return ['can_upload' => false, 'reason' => 'Tenant not found'];
            }
            
            $newTotal = $stats['storage_used'] + $fileSize;
            
            if ($newTotal > $stats['storage_limit']) {
                return [
                    'can_upload' => false,
                    'reason' => 'Storage limit exceeded',
                    'required_space' => $fileSize,
                    'available_space' => $stats['available_space'],
                    'formatted_required' => $this->formatStorageSize($fileSize),
                    'formatted_available' => $stats['formatted_available']
                ];
            }
            
            return [
                'can_upload' => true,
                'new_usage_percentage' => ($newTotal / $stats['storage_limit']) * 100,
                'will_exceed_warning' => (($newTotal / $stats['storage_limit']) * 100) >= 75
            ];
            
        } catch (Exception $e) {
            error_log("Error checking upload capacity for tenant $tenantId: " . $e->getMessage());
            return ['can_upload' => false, 'reason' => 'System error'];
        }
    }
    
    /**
     * Get all tenants storage overview for platform admin
     */
    public function getAllTenantsStorageOverview() {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("
                SELECT 
                    t.id,
                    t.company_name,
                    t.subdomain,
                    t.storage_used,
                    t.storage_limit,
                    t.last_storage_check,
                    t.storage_warning_sent,
                    t.status,
                    sp.name as plan_name,
                    (t.storage_used / t.storage_limit * 100) as usage_percentage
                FROM tenants t
                LEFT JOIN subscription_plans sp ON t.subscription_plan = sp.plan_code
                ORDER BY usage_percentage DESC, t.storage_used DESC
            ");
            $stmt->execute();
            
            $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format storage sizes
            foreach ($tenants as &$tenant) {
                // Ensure numeric values are not null
                $tenant['storage_used'] = $tenant['storage_used'] ?? 0;
                $tenant['storage_limit'] = $tenant['storage_limit'] ?? 0;
                $tenant['usage_percentage'] = $tenant['usage_percentage'] ?? 0;
                
                $tenant['formatted_used'] = $this->formatStorageSize($tenant['storage_used']);
                $tenant['formatted_limit'] = $this->formatStorageSize($tenant['storage_limit']);
                $tenant['is_over_limit'] = $tenant['storage_used'] > $tenant['storage_limit'];
                $tenant['is_near_limit'] = $tenant['usage_percentage'] >= 90;
                $tenant['is_warning_threshold'] = $tenant['usage_percentage'] >= 75;
            }
            
            return $tenants;
            
        } catch (Exception $e) {
            error_log("Error getting all tenants storage overview: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Calculate platform-wide storage statistics
     */
    public function getPlatformStorageStats() {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("
                SELECT 
                    COUNT(*) as total_tenants,
                    SUM(storage_used) as total_storage_used,
                    SUM(storage_limit) as total_storage_allocated,
                    AVG(storage_used / storage_limit * 100) as avg_usage_percentage,
                    COUNT(CASE WHEN storage_used > storage_limit THEN 1 END) as over_limit_count,
                    COUNT(CASE WHEN storage_used / storage_limit * 100 >= 90 THEN 1 END) as near_limit_count,
                    COUNT(CASE WHEN storage_used / storage_limit * 100 >= 75 THEN 1 END) as warning_threshold_count
                FROM tenants 
                WHERE status = 'active'
            ");
            $stmt->execute();
            
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($stats) {
                // Ensure numeric values are not null
                $stats['total_storage_used'] = $stats['total_storage_used'] ?? 0;
                $stats['total_storage_allocated'] = $stats['total_storage_allocated'] ?? 0;
                $stats['avg_usage_percentage'] = $stats['avg_usage_percentage'] ?? 0;
                
                $stats['formatted_total_used'] = $this->formatStorageSize($stats['total_storage_used']);
                $stats['formatted_total_allocated'] = $this->formatStorageSize($stats['total_storage_allocated']);
                $stats['platform_usage_percentage'] = $stats['total_storage_allocated'] > 0 
                    ? ($stats['total_storage_used'] / $stats['total_storage_allocated']) * 100 
                    : 0;
            }
            
            return $stats;
            
        } catch (Exception $e) {
            error_log("Error getting platform storage stats: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Refresh storage usage for all tenants (cron job function)
     */
    public function refreshAllTenantsStorage($limit = null) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            $sql = "SELECT id FROM tenants WHERE status = 'active'";
            if ($limit) {
                $sql .= " LIMIT " . intval($limit);
            }
            
            $stmt = $platformConn->prepare($sql);
            $stmt->execute();
            
            $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $results = [];
            
            foreach ($tenants as $tenant) {
                try {
                    $usage = $this->calculateTenantStorageUsage($tenant['id']);
                    $results[] = [
                        'tenant_id' => $tenant['id'],
                        'success' => true,
                        'storage_used' => $usage['total_size'],
                        'formatted_size' => $usage['formatted_total']
                    ];
                } catch (Exception $e) {
                    $results[] = [
                        'tenant_id' => $tenant['id'],
                        'success' => false,
                        'error' => $e->getMessage()
                    ];
                }
            }
            
            return $results;
            
        } catch (Exception $e) {
            error_log("Error refreshing all tenants storage: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Send storage warning notifications
     */
    public function sendStorageWarnings() {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            // Get tenants over 75% usage who haven't been warned
            $stmt = $platformConn->prepare("
                SELECT 
                    id, company_name, admin_email, subdomain,
                    storage_used, storage_limit,
                    (storage_used / storage_limit * 100) as usage_percentage
                FROM tenants 
                WHERE status = 'active' 
                AND storage_used / storage_limit * 100 >= 75
                AND (storage_warning_sent = 0 OR last_storage_check > DATE_SUB(NOW(), INTERVAL 7 DAY))
            ");
            $stmt->execute();
            
            $tenantsToWarn = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $notifications = [];
            
            foreach ($tenantsToWarn as $tenant) {
                // Here you would integrate with your email system
                $notifications[] = [
                    'tenant_id' => $tenant['id'],
                    'company_name' => $tenant['company_name'],
                    'email' => $tenant['admin_email'],
                    'usage_percentage' => round($tenant['usage_percentage'], 1),
                    'formatted_used' => $this->formatStorageSize($tenant['storage_used']),
                    'formatted_limit' => $this->formatStorageSize($tenant['storage_limit'])
                ];
                
                // Mark as warned
                $updateStmt = $platformConn->prepare("
                    UPDATE tenants SET storage_warning_sent = 1 WHERE id = ?
                ");
                $updateStmt->execute([$tenant['id']]);
            }
            
            return $notifications;
            
        } catch (Exception $e) {
            error_log("Error sending storage warnings: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Clean up old files for over-limit tenants
     */
    public function cleanupOldFiles($tenantId, $daysOld = 30) {
        try {
            $uploadPaths = $this->getTenantUploadPaths($tenantId);
            $deletedSize = 0;
            $deletedFiles = [];
            
            $cutoffDate = time() - ($daysOld * 24 * 60 * 60);
            
            foreach ($uploadPaths as $type => $path) {
                if (is_dir($path)) {
                    $iterator = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
                    );
                    
                    foreach ($iterator as $file) {
                        if ($file->isFile() && $file->getMTime() < $cutoffDate) {
                            $fileSize = $file->getSize();
                            $filePath = $file->getPathname();
                            
                            if (unlink($filePath)) {
                                $deletedSize += $fileSize;
                                $deletedFiles[] = [
                                    'path' => $filePath,
                                    'size' => $fileSize,
                                    'type' => $type
                                ];
                            }
                        }
                    }
                }
            }
            
            // Update storage usage after cleanup
            if ($deletedSize > 0) {
                $currentStats = $this->getTenantStorageStats($tenantId);
                $newUsage = max(0, $currentStats['storage_used'] - $deletedSize);
                $this->updateTenantStorageUsage($tenantId, $newUsage);
            }
            
            return [
                'deleted_files_count' => count($deletedFiles),
                'deleted_size' => $deletedSize,
                'formatted_deleted_size' => $this->formatStorageSize($deletedSize),
                'files' => $deletedFiles
            ];
            
        } catch (Exception $e) {
            error_log("Error cleaning up files for tenant $tenantId: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Format storage size for display
     */
    public function formatStorageSize($bytes) {
        if ($bytes == 0) return '0 B';
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * Get tenant info from platform database
     */
    private function getTenantInfo($tenantId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("
            SELECT subdomain, company_name 
            FROM tenants 
            WHERE id = ?
        ");
        $stmt->execute([$tenantId]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Set storage limit for tenant based on subscription plan
     */
    public function updateTenantStorageLimit($tenantId, $planCode) {
        try {
            $platformConn = $this->dbManager->getPlatformConnection();
            
            // Get storage limit from subscription plan
            $stmt = $platformConn->prepare("
                SELECT storage_limit 
                FROM subscription_plans 
                WHERE plan_code = ? AND is_active = 1
            ");
            $stmt->execute([$planCode]);
            
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($plan) {
                $updateStmt = $platformConn->prepare("
                    UPDATE tenants 
                    SET storage_limit = ?, subscription_plan = ? 
                    WHERE id = ?
                ");
                
                return $updateStmt->execute([
                    $plan['storage_limit'], 
                    $planCode, 
                    $tenantId
                ]);
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Error updating storage limit for tenant $tenantId: " . $e->getMessage());
            throw $e;
        }
    }
}
?>