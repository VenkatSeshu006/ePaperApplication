<?php
/**
 * Database Manager for ePaper SaaS Platform
 * Handles platform database connection and tenant database management
 */

require_once __DIR__ . '/../config/platform_config.php';

class DatabaseManager {
    private static $instance = null;
    private $platformConnection = null;
    private $tenantConnections = [];
    
    private function __construct() {}
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get platform database connection
     */
    public function getPlatformConnection() {
        if ($this->platformConnection === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . PLATFORM_DB_NAME . ";charset=" . DB_CHARSET;
                $this->platformConnection = new PDO($dsn, DB_USERNAME, DB_PASSWORD);
                $this->platformConnection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->platformConnection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                throw new Exception("Platform database connection failed: " . $e->getMessage());
            }
        }
        return $this->platformConnection;
    }
    
    /**
     * Get tenant database connection
     */
    public function getTenantConnection($tenantId) {
        if (!isset($this->tenantConnections[$tenantId])) {
            $tenantDbName = "epaper_tenant_" . $tenantId;
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . $tenantDbName . ";charset=" . DB_CHARSET;
                $this->tenantConnections[$tenantId] = new PDO($dsn, DB_USERNAME, DB_PASSWORD);
                $this->tenantConnections[$tenantId]->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->tenantConnections[$tenantId]->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                throw new Exception("Tenant database connection failed: " . $e->getMessage());
            }
        }
        return $this->tenantConnections[$tenantId];
    }
    
    /**
     * Create tenant database
     */
    public function createTenantDatabase($tenantId) {
        $tenantDbName = "epaper_tenant_" . $tenantId;
        
        try {
            // Create database
            $platformConn = $this->getPlatformConnection();
            $platformConn->exec("CREATE DATABASE IF NOT EXISTS `$tenantDbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Copy schema from template
            $this->copyTenantSchema($tenantDbName);
            
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to create tenant database: " . $e->getMessage());
        }
    }
    
    /**
     * Copy schema from ePaper template to new tenant database
     */
    private function copyTenantSchema($tenantDbName) {
        $schemaFile = TENANT_TEMPLATE_PATH . 'ePaper.sql';
        
        if (!file_exists($schemaFile)) {
            throw new Exception("Template schema file not found");
        }
        
        $sql = file_get_contents($schemaFile);
        
        // Connect to tenant database
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . $tenantDbName . ";charset=" . DB_CHARSET;
        $tenantConn = new PDO($dsn, DB_USERNAME, DB_PASSWORD);
        $tenantConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Execute schema
        $tenantConn->exec($sql);
    }
    
    /**
     * Drop tenant database
     */
    public function dropTenantDatabase($tenantId) {
        $tenantDbName = "epaper_tenant_" . $tenantId;
        
        try {
            $platformConn = $this->getPlatformConnection();
            $platformConn->exec("DROP DATABASE IF EXISTS `$tenantDbName`");
            
            // Remove from connections cache
            unset($this->tenantConnections[$tenantId]);
            
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to drop tenant database: " . $e->getMessage());
        }
    }
    
    /**
     * Check if tenant database exists
     */
    public function tenantDatabaseExists($tenantId) {
        $tenantDbName = "epaper_tenant_" . $tenantId;
        
        try {
            $platformConn = $this->getPlatformConnection();
            $stmt = $platformConn->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?");
            $stmt->execute([$tenantDbName]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get tenant database size in bytes
     */
    public function getTenantDatabaseSize($tenantId) {
        $tenantDbName = "epaper_tenant_" . $tenantId;
        
        try {
            $platformConn = $this->getPlatformConnection();
            $stmt = $platformConn->prepare("
                SELECT SUM(data_length + index_length) as size_bytes 
                FROM information_schema.tables 
                WHERE table_schema = ?
            ");
            $stmt->execute([$tenantDbName]);
            $result = $stmt->fetch();
            
            return $result['size_bytes'] ?: 0;
        } catch (Exception $e) {
            return 0;
        }
    }
}
?>