<?php
/**
 * Storage Limit Enforcement for Tenant Uploads
 * Include this file before any file upload operations in tenant applications
 */

// Only run storage checks if we're in a tenant context (not platform admin)
if (!defined('STORAGE_ENFORCEMENT_LOADED')) {
    define('STORAGE_ENFORCEMENT_LOADED', true);
    
    // Load storage tracking utilities
    require_once __DIR__ . '/../../../shared/utils/storage_tracker.php';
    
    class UploadEnforcer {
        private static $instance = null;
        private $storageTracker = null;
        private $tenantId = null;
        
        public static function getInstance() {
            if (self::$instance === null) {
                self::$instance = new UploadEnforcer();
            }
            return self::$instance;
        }
        
        /**
         * Initialize the upload enforcer
         */
        public function __construct() {
            try {
                $this->storageTracker = initStorageTracking();
                $this->tenantId = getCurrentTenantId();
            } catch (Exception $e) {
                error_log("Storage enforcement initialization failed: " . $e->getMessage());
            }
        }
        
        /**
         * Check if upload is allowed before processing
         */
        public function validateUpload($fileKey = null) {
            if (!$this->storageTracker || !$this->tenantId) {
                // If storage tracking isn't available, allow upload but log warning
                error_log("Storage tracking unavailable - upload allowed without limit check");
                return ['allowed' => true, 'warning' => 'Storage limits not enforced'];
            }
            
            // Get file info
            $file = $fileKey ? $_FILES[$fileKey] : current($_FILES);
            
            if (!$file || !isset($file['size'])) {
                return ['allowed' => false, 'message' => 'No valid file uploaded'];
            }
            
            // Check if upload is allowed
            $validation = $this->storageTracker->validateUpload($file['size'], $file['name']);
            
            return $validation;
        }
        
        /**
         * Track successful upload
         */
        public function trackUpload($filePath, $fileSize = null) {
            if ($this->storageTracker && $this->tenantId) {
                try {
                    return $this->storageTracker->trackUpload($filePath, $fileSize);
                } catch (Exception $e) {
                    error_log("Failed to track upload: " . $e->getMessage());
                }
            }
            return false;
        }
        
        /**
         * Track file deletion
         */
        public function trackDeletion($filePath) {
            if ($this->storageTracker && $this->tenantId && file_exists($filePath)) {
                try {
                    $fileSize = filesize($filePath);
                    return $this->storageTracker->trackDeletion($fileSize);
                } catch (Exception $e) {
                    error_log("Failed to track deletion: " . $e->getMessage());
                }
            }
            return false;
        }
        
        /**
         * Get storage info for display
         */
        public function getStorageInfo() {
            if ($this->storageTracker) {
                return $this->storageTracker->getFormattedStorageInfo();
            }
            
            return [
                'used' => '0 B',
                'limit' => 'Unknown',
                'available' => 'Unknown',
                'percentage' => 0,
                'status_class' => 'secondary',
                'status_text' => 'Unavailable'
            ];
        }
        
        /**
         * Generate storage warning HTML for UI
         */
        public function getStorageWarningHtml() {
            $info = $this->getStorageInfo();
            
            if ($info['percentage'] >= 100) {
                return '<div class="alert alert-danger"><strong>Storage Full!</strong> You have exceeded your storage limit. Please delete some files or upgrade your plan.</div>';
            } elseif ($info['percentage'] >= 90) {
                return '<div class="alert alert-warning"><strong>Storage Almost Full!</strong> You are using ' . $info['percentage'] . '% of your storage limit.</div>';
            } elseif ($info['percentage'] >= 75) {
                return '<div class="alert alert-info"><strong>Storage Notice:</strong> You are using ' . $info['percentage'] . '% of your storage limit.</div>';
            }
            
            return '';
        }
        
        /**
         * Get storage usage widget HTML
         */
        public function getStorageWidgetHtml() {
            $info = $this->getStorageInfo();
            
            $html = '<div class="storage-widget card">';
            $html .= '<div class="card-header"><h6><i class="fas fa-hdd mr-2"></i>Storage Usage</h6></div>';
            $html .= '<div class="card-body">';
            $html .= '<div class="progress mb-2" style="height: 8px;">';
            $html .= '<div class="progress-bar bg-' . $info['status_class'] . '" style="width: ' . min($info['percentage'], 100) . '%"></div>';
            $html .= '</div>';
            $html .= '<small class="text-muted">';
            $html .= $info['used'] . ' of ' . $info['limit'] . ' used (' . $info['percentage'] . '%)';
            $html .= '</small>';
            $html .= '</div>';
            $html .= '</div>';
            
            return $html;
        }
    }
    
    // Global instance for easy access
    $GLOBALS['uploadEnforcer'] = UploadEnforcer::getInstance();
    
    /**
     * Global functions for easy integration
     */
    
    function enforceStorageLimit($fileKey = null) {
        global $uploadEnforcer;
        return $uploadEnforcer->validateUpload($fileKey);
    }
    
    function trackFileUploadSuccess($filePath, $fileSize = null) {
        global $uploadEnforcer;
        return $uploadEnforcer->trackUpload($filePath, $fileSize);
    }
    
    function trackFileDelete($filePath) {
        global $uploadEnforcer;
        return $uploadEnforcer->trackDeletion($filePath);
    }
    
    function getStorageStatus() {
        global $uploadEnforcer;
        return $uploadEnforcer->getStorageInfo();
    }
    
    function showStorageWarning() {
        global $uploadEnforcer;
        return $uploadEnforcer->getStorageWarningHtml();
    }
    
    function showStorageWidget() {
        global $uploadEnforcer;
        return $uploadEnforcer->getStorageWidgetHtml();
    }
    
    /**
     * Enhanced move_uploaded_file with storage enforcement
     */
    function move_uploaded_file_with_storage_check($source, $destination, $fileKey = null) {
        // Validate storage before upload
        $validation = enforceStorageLimit($fileKey);
        
        if (!$validation['allowed']) {
            // Create response for AJAX or form handling
            $errorResponse = [
                'success' => false,
                'error' => $validation['message'],
                'details' => $validation['details'] ?? []
            ];
            
            // If this is an AJAX request, return JSON
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode($errorResponse);
                exit;
            }
            
            // For regular form submissions, set session error
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['upload_error'] = $validation['message'];
            $_SESSION['upload_error_details'] = $validation['details'] ?? [];
            
            return false;
        }
        
        // Proceed with upload
        $uploadSuccess = move_uploaded_file($source, $destination);
        
        if ($uploadSuccess) {
            // Track the successful upload
            trackFileUploadSuccess($destination);
            
            // Check if there are warnings to display
            if (isset($validation['warning'])) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['upload_warning'] = $validation['warning'];
            }
        }
        
        return $uploadSuccess;
    }
    
    /**
     * Enhanced unlink with storage tracking
     */
    function unlink_with_storage_tracking($filename) {
        // Track deletion before removing file
        trackFileDelete($filename);
        
        return unlink($filename);
    }
    
    /**
     * Pre-upload file size validation (for JavaScript)
     */
    function getMaxUploadSize() {
        global $uploadEnforcer;
        $info = $uploadEnforcer->getStorageInfo();
        
        // Convert available space to bytes for JavaScript validation
        $available = $info['available'] ?? '0 B';
        
        // Simple parsing - you might want to make this more robust
        if (strpos($available, 'GB') !== false) {
            $size = floatval($available) * 1024 * 1024 * 1024;
        } elseif (strpos($available, 'MB') !== false) {
            $size = floatval($available) * 1024 * 1024;
        } elseif (strpos($available, 'KB') !== false) {
            $size = floatval($available) * 1024;
        } else {
            $size = floatval($available);
        }
        
        return max(0, $size);
    }
    
    /**
     * JavaScript helper for client-side validation
     */
    function getStorageValidationJS() {
        $maxSize = getMaxUploadSize();
        $storageInfo = getStorageStatus();
        
        return "
        <script>
        window.storageEnforcement = {
            maxUploadSize: {$maxSize},
            currentUsage: {$storageInfo['percentage']},
            isOverLimit: " . ($storageInfo['percentage'] >= 100 ? 'true' : 'false') . ",
            isNearLimit: " . ($storageInfo['percentage'] >= 90 ? 'true' : 'false') . ",
            
            validateFile: function(file) {
                if (this.isOverLimit) {
                    return {
                        valid: false,
                        message: 'Storage limit exceeded. Please delete some files first.'
                    };
                }
                
                if (file.size > this.maxUploadSize) {
                    return {
                        valid: false,
                        message: 'File too large. Available space: ' + this.formatSize(this.maxUploadSize)
                    };
                }
                
                var newUsage = this.currentUsage + ((file.size / this.maxUploadSize) * 100);
                if (newUsage >= 90) {
                    return {
                        valid: true,
                        warning: 'This upload will use over 90% of your storage limit.'
                    };
                }
                
                return { valid: true };
            },
            
            formatSize: function(bytes) {
                if (bytes === 0) return '0 B';
                var k = 1024;
                var sizes = ['B', 'KB', 'MB', 'GB'];
                var i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }
        };
        
        // Auto-validate file inputs
        document.addEventListener('DOMContentLoaded', function() {
            var fileInputs = document.querySelectorAll('input[type=\"file\"]');
            fileInputs.forEach(function(input) {
                input.addEventListener('change', function(e) {
                    var file = e.target.files[0];
                    if (file) {
                        var validation = window.storageEnforcement.validateFile(file);
                        
                        // Remove previous messages
                        var existingMsg = input.parentNode.querySelector('.storage-validation-message');
                        if (existingMsg) existingMsg.remove();
                        
                        if (!validation.valid) {
                            var errorDiv = document.createElement('div');
                            errorDiv.className = 'alert alert-danger storage-validation-message mt-2';
                            errorDiv.innerHTML = '<small>' + validation.message + '</small>';
                            input.parentNode.appendChild(errorDiv);
                            input.value = ''; // Clear the file input
                        } else if (validation.warning) {
                            var warningDiv = document.createElement('div');
                            warningDiv.className = 'alert alert-warning storage-validation-message mt-2';
                            warningDiv.innerHTML = '<small>' + validation.warning + '</small>';
                            input.parentNode.appendChild(warningDiv);
                        }
                    }
                });
            });
        });
        </script>
        ";
    }
}
?>