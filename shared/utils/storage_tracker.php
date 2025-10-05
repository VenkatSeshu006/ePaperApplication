<?php
/**
 * Storage Tracking Utilities for Tenant Applications
 * Include this file in tenant upload functions to track storage usage
 */

require_once __DIR__ . '/../classes/StorageManager.php';

class StorageTracker {
    private static $instance = null;
    private $storageManager;
    private $tenantId;
    
    private function __construct() {
        $this->storageManager = new StorageManager();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new StorageTracker();
        }
        return self::$instance;
    }
    
    /**
     * Initialize storage tracker for current tenant
     */
    public function initialize($tenantId) {
        $this->tenantId = $tenantId;
        return $this;
    }
    
    /**
     * Check if file upload is allowed based on storage limits
     */
    public function canUpload($fileSize) {
        if (!$this->tenantId) {
            throw new Exception('Tenant ID not set. Call initialize() first.');
        }
        
        return $this->storageManager->canUploadFile($this->tenantId, $fileSize);
    }
    
    /**
     * Track file upload - call after successful upload
     */
    public function trackUpload($filePath, $fileSize = null) {
        if (!$this->tenantId) {
            throw new Exception('Tenant ID not set. Call initialize() first.');
        }
        
        if ($fileSize === null && file_exists($filePath)) {
            $fileSize = filesize($filePath);
        }
        
        // Get current storage usage
        $stats = $this->storageManager->getTenantStorageStats($this->tenantId);
        $newUsage = $stats['storage_used'] + $fileSize;
        
        // Update storage usage
        $this->storageManager->updateTenantStorageUsage($this->tenantId, $newUsage);
        
        return [
            'old_usage' => $stats['storage_used'],
            'new_usage' => $newUsage,
            'file_size' => $fileSize,
            'usage_percentage' => ($newUsage / $stats['storage_limit']) * 100
        ];
    }
    
    /**
     * Track file deletion - call after successful deletion
     */
    public function trackDeletion($fileSize) {
        if (!$this->tenantId) {
            throw new Exception('Tenant ID not set. Call initialize() first.');
        }
        
        // Get current storage usage
        $stats = $this->storageManager->getTenantStorageStats($this->tenantId);
        $newUsage = max(0, $stats['storage_used'] - $fileSize);
        
        // Update storage usage
        $this->storageManager->updateTenantStorageUsage($this->tenantId, $newUsage);
        
        return [
            'old_usage' => $stats['storage_used'],
            'new_usage' => $newUsage,
            'file_size' => $fileSize,
            'usage_percentage' => ($newUsage / $stats['storage_limit']) * 100
        ];
    }
    
    /**
     * Get current storage statistics for display
     */
    public function getStorageStats() {
        if (!$this->tenantId) {
            throw new Exception('Tenant ID not set. Call initialize() first.');
        }
        
        return $this->storageManager->getTenantStorageStats($this->tenantId);
    }
    
    /**
     * Get storage usage percentage as a simple value
     */
    public function getUsagePercentage() {
        $stats = $this->getStorageStats();
        return round($stats['usage_percentage'], 1);
    }
    
    /**
     * Check if tenant is near storage limit (for warnings)
     */
    public function isNearLimit($threshold = 75) {
        $stats = $this->getStorageStats();
        return $stats['usage_percentage'] >= $threshold;
    }
    
    /**
     * Check if tenant is over storage limit
     */
    public function isOverLimit() {
        $stats = $this->getStorageStats();
        return $stats['is_over_limit'];
    }
    
    /**
     * Format storage size for display
     */
    public function formatSize($bytes) {
        return $this->storageManager->formatStorageSize($bytes);
    }
    
    /**
     * Get formatted storage info for current tenant
     */
    public function getFormattedStorageInfo() {
        $stats = $this->getStorageStats();
        
        return [
            'used' => $this->formatSize($stats['storage_used']),
            'limit' => $this->formatSize($stats['storage_limit']),
            'available' => $this->formatSize($stats['available_space']),
            'percentage' => round($stats['usage_percentage'], 1),
            'status_class' => $stats['is_over_limit'] ? 'danger' : ($stats['is_warning_threshold'] ? 'warning' : 'success'),
            'status_text' => $stats['is_over_limit'] ? 'Over Limit' : ($stats['is_warning_threshold'] ? 'Near Limit' : 'Good')
        ];
    }
    
    /**
     * Pre-upload validation with user-friendly response
     */
    public function validateUpload($fileSize, $fileName = '') {
        $check = $this->canUpload($fileSize);
        
        if (!$check['can_upload']) {
            $response = [
                'allowed' => false,
                'message' => '',
                'details' => []
            ];
            
            switch ($check['reason']) {
                case 'Storage limit exceeded':
                    $response['message'] = 'Upload failed: Storage limit exceeded';
                    $response['details'] = [
                        'file_size' => $this->formatSize($fileSize),
                        'available_space' => $check['formatted_available'],
                        'action' => 'Delete some files or upgrade your plan'
                    ];
                    break;
                    
                case 'Tenant not found':
                    $response['message'] = 'Upload failed: Account error';
                    $response['details'] = ['action' => 'Contact support'];
                    break;
                    
                default:
                    $response['message'] = 'Upload failed: ' . $check['reason'];
                    break;
            }
            
            return $response;
        }
        
        // Upload is allowed
        $response = [
            'allowed' => true,
            'message' => 'Upload allowed'
        ];
        
        // Add warning if this upload will push over threshold
        if (isset($check['will_exceed_warning']) && $check['will_exceed_warning']) {
            $response['warning'] = 'This upload will use more than 75% of your storage limit';
            $response['new_percentage'] = round($check['new_usage_percentage'], 1);
        }
        
        return $response;
    }
}

/**
 * Helper function to get tenant ID from current context
 * This should be implemented based on your tenant context system
 */
function getCurrentTenantId() {
    // This is a placeholder - implement based on your tenant routing system
    // For example, you might get it from:
    // - Session data
    // - Subdomain parsing
    // - Database lookup based on current domain
    
    if (isset($_SESSION['tenant_id'])) {
        return $_SESSION['tenant_id'];
    }
    
    // Extract from subdomain
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $subdomain = explode('.', $host)[0];
    
    if ($subdomain && $subdomain !== 'aumverse' && $subdomain !== 'www') {
        // Get tenant ID from subdomain
        try {
            $dbManager = DatabaseManager::getInstance();
            $platformConn = $dbManager->getPlatformConnection();
            
            $stmt = $platformConn->prepare("SELECT id FROM tenants WHERE subdomain = ?");
            $stmt->execute([$subdomain]);
            
            $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
            return $tenant ? $tenant['id'] : null;
        } catch (Exception $e) {
            error_log("Error getting tenant ID: " . $e->getMessage());
            return null;
        }
    }
    
    return null;
}

/**
 * Simple function to initialize storage tracking for current tenant
 */
function initStorageTracking() {
    $tenantId = getCurrentTenantId();
    if ($tenantId) {
        return StorageTracker::getInstance()->initialize($tenantId);
    }
    return null;
}

/**
 * Quick function to check if upload is allowed
 */
function canUploadFile($fileSize) {
    $tracker = initStorageTracking();
    if ($tracker) {
        return $tracker->validateUpload($fileSize);
    }
    
    return ['allowed' => false, 'message' => 'Storage tracking not available'];
}

/**
 * Quick function to track file upload
 */
function trackFileUpload($filePath, $fileSize = null) {
    $tracker = initStorageTracking();
    if ($tracker) {
        return $tracker->trackUpload($filePath, $fileSize);
    }
    
    return false;
}

/**
 * Quick function to track file deletion
 */
function trackFileDeletion($fileSize) {
    $tracker = initStorageTracking();
    if ($tracker) {
        return $tracker->trackDeletion($fileSize);
    }
    
    return false;
}

/**
 * Get storage info for display in tenant interface
 */
function getStorageInfo() {
    $tracker = initStorageTracking();
    if ($tracker) {
        return $tracker->getFormattedStorageInfo();
    }
    
    return [
        'used' => '0 B',
        'limit' => '0 B', 
        'available' => '0 B',
        'percentage' => 0,
        'status_class' => 'secondary',
        'status_text' => 'Unknown'
    ];
}
?>