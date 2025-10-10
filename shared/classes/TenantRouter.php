<?php
/**
 * Tenant Router
 * Handles tenant detection and routing from URL paths
 * Supports path-based tenant URLs: aumverse.local/tenant_name
 */

class TenantRouter {
    private static $instance = null;
    private $tenantName = null;
    private $tenantData = null;
    private $isAdminArea = false;
    private $requestUri = null;
    
    private function __construct() {
        $this->detectTenant();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Detect tenant from URL path
     */
    private function detectTenant() {
        // Get request URI
        $this->requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Remove query string
        $path = parse_url($this->requestUri, PHP_URL_PATH);
        
        // Remove leading slash
        $path = ltrim($path, '/');
        
        // Split path into segments
        $segments = explode('/', $path);
        
        // Skip platform-specific paths
        $platformPaths = ['platform-admin', 'api', 'shared', 'assets', 'docs', 'installer'];
        if (in_array($segments[0], $platformPaths)) {
            return;
        }
        
        // First segment should be tenant name
        if (!empty($segments[0]) && $segments[0] !== 'index.php') {
            $potentialTenant = $segments[0];
            
            // Validate tenant name format
            if (preg_match('/^[a-z0-9-]+$/', $potentialTenant)) {
                $this->tenantName = $potentialTenant;
                
                // Check if accessing admin area
                if (isset($segments[1]) && $segments[1] === 'admin') {
                    $this->isAdminArea = true;
                }
                
                // Load tenant data from database
                $this->loadTenantData();
            }
        }
    }
    
    /**
     * Load tenant data from database
     */
    private function loadTenantData() {
        if (!$this->tenantName) {
            return;
        }
        
        try {
            require_once __DIR__ . '/../config/platform_config.php';
            
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . PLATFORM_DB_NAME . ";charset=" . DB_CHARSET,
                DB_USERNAME,
                DB_PASSWORD
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $stmt = $pdo->prepare("SELECT * FROM tenants WHERE subdomain = ? AND status = 'active'");
            $stmt->execute([$this->tenantName]);
            $this->tenantData = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("TenantRouter: Database error - " . $e->getMessage());
        }
    }
    
    /**
     * Get current tenant name
     */
    public function getTenantName() {
        return $this->tenantName;
    }
    
    /**
     * Get tenant data
     */
    public function getTenantData() {
        return $this->tenantData;
    }
    
    /**
     * Check if tenant exists and is active
     */
    public function isValidTenant() {
        return $this->tenantData !== null && $this->tenantData !== false;
    }
    
    /**
     * Check if in admin area
     */
    public function isAdminArea() {
        return $this->isAdminArea;
    }
    
    /**
     * Get tenant database name
     */
    public function getTenantDatabaseName() {
        if (!$this->tenantData) {
            return null;
        }
        $tenantId = $this->tenantData['id'] ?? null;
        return $tenantId ? 'epaper_tenant_' . $tenantId : null;
    }
    
    /**
     * Get tenant ID
     */
    public function getTenantId() {
        return $this->tenantData['id'] ?? null;
    }
    
    /**
     * Get tenant base URL
     */
    public function getTenantBaseUrl() {
        if (!$this->tenantName) {
            return null;
        }
        return PLATFORM_BASE_URL . $this->tenantName . '/';
    }
    
    /**
     * Get tenant admin URL
     */
    public function getTenantAdminUrl() {
        if (!$this->tenantName) {
            return null;
        }
        return PLATFORM_BASE_URL . $this->tenantName . '/admin/';
    }
    
    /**
     * Generate tenant URL
     */
    public static function generateTenantUrl($tenantName, $path = '') {
        $url = PLATFORM_BASE_URL . $tenantName . '/';
        if ($path) {
            $url .= ltrim($path, '/');
        }
        return $url;
    }
    
    /**
     * Generate tenant admin URL
     */
    public static function generateTenantAdminUrl($tenantName, $path = '') {
        $url = PLATFORM_BASE_URL . $tenantName . '/admin/';
        if ($path) {
            $url .= ltrim($path, '/');
        }
        return $url;
    }
    
    /**
     * Redirect to tenant if detected
     */
    public function routeTenant() {
        if ($this->tenantName && $this->isValidTenant()) {
            // Set tenant in session
            $_SESSION['tenant_name'] = $this->tenantName;
            $_SESSION['tenant_id'] = $this->getTenantId();
            $_SESSION['tenant_db_name'] = $this->getTenantDatabaseName();
            
            // Determine which file to load
            $tenantPath = TENANTS_PATH . $this->tenantName;
            
            if ($this->isAdminArea) {
                // Admin area
                $adminIndexPath = $tenantPath . '/admin/index.php';
                if (file_exists($adminIndexPath)) {
                    // Change to tenant admin directory
                    chdir($tenantPath . '/admin');
                    require $adminIndexPath;
                    exit;
                }
            } else {
                // Public area
                $publicIndexPath = $tenantPath . '/public/index.php';
                if (file_exists($publicIndexPath)) {
                    // Change to tenant public directory
                    chdir($tenantPath . '/public');
                    require $publicIndexPath;
                    exit;
                }
            }
            
            // If we get here, tenant exists but files are missing
            http_response_code(503);
            die("Tenant application not found. Please contact support.");
        }
    }
    
    /**
     * Show tenant not found error
     */
    public function show404() {
        if ($this->tenantName && !$this->isValidTenant()) {
            http_response_code(404);
            echo '<!DOCTYPE html>
<html>
<head>
    <title>Tenant Not Found</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        h1 { color: #e74c3c; }
        p { color: #7f8c8d; }
        a { color: #3498db; text-decoration: none; }
    </style>
</head>
<body>
    <h1>Tenant Not Found</h1>
    <p>The tenant "' . htmlspecialchars($this->tenantName) . '" does not exist or is not active.</p>
    <p><a href="' . PLATFORM_BASE_URL . '">Return to Home</a></p>
</body>
</html>';
            exit;
        }
    }
}
