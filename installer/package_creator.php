<?php
/**
 * ePaper SaaS Installer Package Creator
 * Creates downloadable installation packages for customers
 */

require_once __DIR__ . '/../shared/classes/TenantManager.php';
require_once __DIR__ . '/../shared/classes/EmailService.php';

class ePaperInstallerPackage {
    private $packagePath;
    private $templatePath;
    
    public function __construct() {
        $this->packagePath = __DIR__ . '/packages/';
        $this->templatePath = __DIR__ . '/templates/';
        
        // Create directories if they don't exist
        if (!is_dir($this->packagePath)) {
            mkdir($this->packagePath, 0755, true);
        }
        if (!is_dir($this->templatePath)) {
            mkdir($this->templatePath, 0755, true);
        }
    }
    
    /**
     * Create installation package for customer
     */
    public function createPackage($customerData, $subscriptionData) {
        $packageId = 'epaper_' . date('Ymd_His') . '_' . substr(md5($customerData['email']), 0, 8);
        $packageDir = $this->packagePath . $packageId . '/';
        
        // Create package directory
        mkdir($packageDir, 0755, true);
        
        // 1. Create main installer script
        $this->createMainInstaller($packageDir, $customerData, $subscriptionData);
        
        // 2. Create configuration templates
        $this->createConfigTemplates($packageDir, $customerData, $subscriptionData);
        
        // 3. Copy application files
        $this->copyApplicationFiles($packageDir);
        
        // 4. Create database schema
        $this->createDatabaseSchema($packageDir);
        
        // 5. Create setup documentation
        $this->createDocumentation($packageDir, $customerData);
        
        // 6. Create web server configs
        $this->createWebServerConfigs($packageDir, $customerData);
        
        // 7. Create backup scripts
        $this->createBackupScripts($packageDir);
        
        // 8. Create monitoring scripts
        $this->createMonitoringScripts($packageDir);
        
        // 9. Create ZIP package
        $zipFile = $this->createZipPackage($packageDir, $packageId);
        
        return [
            'package_id' => $packageId,
            'download_url' => $this->getDownloadUrl($packageId),
            'zip_file' => $zipFile,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days'))
        ];
    }
    
    /**
     * Create main installer script
     */
    private function createMainInstaller($packageDir, $customerData, $subscriptionData) {
        $installerContent = '<?php
/**
 * ePaper One-Click Installer for ' . $customerData['company_name'] . '
 * Generated on: ' . date('Y-m-d H:i:s') . '
 */

echo "=== ePaper Installation Starting ===\n";
echo "Customer: ' . $customerData['company_name'] . '\n";
echo "Plan: ' . $subscriptionData['plan_name'] . '\n";
echo "Generated: ' . date('Y-m-d H:i:s') . '\n\n";

// Check if running via web or CLI
$isWeb = !empty($_SERVER["HTTP_HOST"]);
if ($isWeb) {
    echo "<pre>";
    echo "<h1>ePaper Installation</h1>";
}

// Step 1: System Requirements Check
echo "Checking system requirements...\n";
$requirements = [
    "PHP >= 7.4" => version_compare(PHP_VERSION, "7.4.0", ">="),
    "MySQL Extension" => extension_loaded("mysqli") || extension_loaded("pdo_mysql"),
    "GD Extension" => extension_loaded("gd"),
    "cURL Extension" => extension_loaded("curl"),
    "ZIP Extension" => extension_loaded("zip"),
    "Write Permissions" => is_writable(__DIR__),
];

$failed = false;
foreach ($requirements as $req => $met) {
    if ($met) {
        echo "✓ $req\n";
    } else {
        echo "✗ $req - FAILED\n";
        $failed = true;
    }
}

if ($failed) {
    die("System requirements not met. Please fix the issues above and try again.\n");
}

echo "\nSystem requirements met! Proceeding with installation...\n\n";

// Step 2: Database Configuration
echo "Setting up database...\n";

// Get database configuration from user input or environment
$dbConfig = [
    "host" => $_ENV["DB_HOST"] ?? getInput("Database Host (default: localhost): ", "localhost"),
    "username" => $_ENV["DB_USERNAME"] ?? getInput("Database Username: "),
    "password" => $_ENV["DB_PASSWORD"] ?? getInput("Database Password: "),
    "database" => $_ENV["DB_NAME"] ?? "epaper_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $customerData['company_name'])) . '"
];

// Test database connection
try {
    $pdo = new PDO("mysql:host={$dbConfig[\"host\"]}", $dbConfig["username"], $dbConfig["password"]);
    echo "✓ Database connection successful\n";
} catch (Exception $e) {
    die("✗ Database connection failed: " . $e->getMessage() . "\n");
}

// Create database
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbConfig[\"database\"]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created: {$dbConfig[\"database\"]}\n";
} catch (Exception $e) {
    die("✗ Failed to create database: " . $e->getMessage() . "\n");
}

// Import schema
echo "Importing database schema...\n";
$schema = file_get_contents(__DIR__ . "/database/schema.sql");
$pdo->exec("USE `{$dbConfig[\"database\"]}`");
$pdo->exec($schema);
echo "✓ Database schema imported\n";

// Step 3: Application Configuration
echo "\nConfiguring application...\n";

$configContent = generateConfig($dbConfig, [
    "company_name" => "' . $customerData['company_name'] . '",
    "admin_email" => "' . $customerData['email'] . '",
    "domain" => getInput("Your domain (e.g., yourdomain.com): "),
    "storage_limit" => ' . ($subscriptionData['storage_limit'] ?? 5368709120) . ',
    "max_users" => ' . ($subscriptionData['max_users'] ?? 5) . ',
    "plan_code" => "' . $subscriptionData['plan_code'] . '"
]);

file_put_contents(__DIR__ . "/config/config.php", $configContent);
echo "✓ Configuration file created\n";

// Create admin user
$adminPassword = generatePassword();
$adminPasswordHash = password_hash($adminPassword, PASSWORD_DEFAULT);

$pdo->prepare("INSERT INTO admin_users (username, email, password, first_name, last_name, created_at) VALUES (?, ?, ?, ?, ?, NOW())")
   ->execute([
       "admin",
       "' . $customerData['email'] . '",
       $adminPasswordHash,
       "' . $customerData['first_name'] . '",
       "' . $customerData['last_name'] . '"
   ]);

echo "✓ Admin user created\n";

// Step 4: File Permissions
echo "\nSetting file permissions...\n";
setPermissions(__DIR__);
echo "✓ File permissions set\n";

// Step 5: Installation Complete
echo "\n=== Installation Complete! ===\n";
echo "Your ePaper installation is ready!\n\n";
echo "Admin Login Details:\n";
echo "Username: admin\n";
echo "Password: $adminPassword\n";
echo "Admin URL: https://your-domain.com/admin/\n\n";

echo "Next Steps:\n";
echo "1. Point your domain to this directory\n";
echo "2. Configure SSL certificate (recommended)\n";
echo "3. Set up automated backups\n";
echo "4. Login to admin panel and customize settings\n\n";

// Save credentials to file for reference
file_put_contents(__DIR__ . "/ADMIN_CREDENTIALS.txt", 
    "ePaper Admin Credentials\n" .
    "========================\n" .
    "Username: admin\n" .
    "Password: $adminPassword\n" .
    "Email: ' . $customerData['email'] . '\n" .
    "Generated: " . date("Y-m-d H:i:s") . "\n\n" .
    "IMPORTANT: Delete this file after noting down the credentials!\n"
);

if ($isWeb) {
    echo "</pre>";
    echo "<div style=\"background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;\">";
    echo "<h3>Installation Successful!</h3>";
    echo "<p>Your admin credentials have been saved to <code>ADMIN_CREDENTIALS.txt</code></p>";
    echo "<p><strong>Please delete this file after noting down your credentials!</strong></p>";
    echo "</div>";
}

// Helper functions
function getInput($prompt, $default = "") {
    if (!empty($_ENV["AUTOMATED_INSTALL"])) {
        return $default;
    }
    
    echo $prompt;
    $handle = fopen("php://stdin", "r");
    $input = trim(fgets($handle));
    fclose($handle);
    
    return empty($input) ? $default : $input;
}

function generatePassword($length = 16) {
    return bin2hex(random_bytes($length / 2));
}

function generateConfig($dbConfig, $appConfig) {
    return "<?php
// ePaper Configuration
// Generated: " . date("Y-m-d H:i:s") . "

// Database Configuration
define(\"DB_HOST\", \"{$dbConfig[\"host\"]}\");
define(\"DB_USERNAME\", \"{$dbConfig[\"username\"]}\");
define(\"DB_PASSWORD\", \"{$dbConfig[\"password\"]}\");
define(\"DB_NAME\", \"{$dbConfig[\"database\"]}\");

// Application Configuration
define(\"COMPANY_NAME\", \"{$appConfig[\"company_name\"]}\");
define(\"ADMIN_EMAIL\", \"{$appConfig[\"admin_email\"]}\");
define(\"DOMAIN\", \"{$appConfig[\"domain\"]}\");
define(\"STORAGE_LIMIT\", {$appConfig[\"storage_limit\"]});
define(\"MAX_USERS\", {$appConfig[\"max_users\"]});
define(\"PLAN_CODE\", \"{$appConfig[\"plan_code\"]}\");

// Security
define(\"SECRET_KEY\", \"" . bin2hex(random_bytes(32)) . "\");
define(\"ENCRYPTION_KEY\", \"" . base64_encode(random_bytes(32)) . "\");

// Paths
define(\"BASE_PATH\", __DIR__ . \"/\");
define(\"UPLOAD_PATH\", BASE_PATH . \"uploads/\");
define(\"BACKUP_PATH\", BASE_PATH . \"backups/\");

// Email Configuration (configure your SMTP settings)
define(\"SMTP_HOST\", \"\");
define(\"SMTP_USERNAME\", \"\");
define(\"SMTP_PASSWORD\", \"\");
define(\"SMTP_PORT\", 587);
define(\"SMTP_ENCRYPTION\", \"tls\");

// Feature Flags
define(\"ENABLE_BACKUPS\", true);
define(\"ENABLE_MONITORING\", true);
define(\"ENABLE_SSL\", true);
?>";
}

function setPermissions($dir) {
    $dirs = [\"uploads\", \"backups\", \"logs\", \"temp\"];
    foreach ($dirs as $subdir) {
        $path = $dir . \"/\" . $subdir;
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
        chmod($path, 0755);
    }
}

echo "\nInstaller completed successfully!\n";
?>';

        file_put_contents($packageDir . 'install.php', $installerContent);
    }
    
    /**
     * Create configuration templates
     */
    private function createConfigTemplates($packageDir, $customerData, $subscriptionData) {
        $configDir = $packageDir . 'config/';
        mkdir($configDir, 0755, true);
        
        // Create .htaccess for Apache
        $htaccessContent = '
# ePaper Security Configuration
Options -Indexes
DirectoryIndex index.php

# Rewrite Rules
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Security Headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"

# File Access Control
<Files "*.php">
    Order allow,deny
    Allow from all
</Files>

<Files "config.php">
    Order deny,allow
    Deny from all
</Files>
        ';
        
        file_put_contents($packageDir . '.htaccess', $htaccessContent);
        
        // Create nginx configuration template
        $nginxConfig = '
server {
    listen 80;
    listen [::]:80;
    server_name ' . ($customerData['domain'] ?? 'your-domain.com') . ';
    
    # Redirect HTTP to HTTPS
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name ' . ($customerData['domain'] ?? 'your-domain.com') . ';
    
    root ' . $packageDir . ';
    index index.php index.html;
    
    # SSL Configuration
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512;
    
    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    
    # PHP Handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Static Files
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    # Security
    location ~ /\. {
        deny all;
    }
    
    location ~ /config/ {
        deny all;
    }
}
        ';
        
        file_put_contents($configDir . 'nginx.conf', $nginxConfig);
    }
    
    /**
     * Copy application files
     */
    private function copyApplicationFiles($packageDir) {
        $sourceDir = __DIR__ . '/../ePaper/';
        $targetDir = $packageDir . 'application/';
        
        mkdir($targetDir, 0755, true);
        
        // Copy essential application files
        $this->recursiveCopy($sourceDir, $targetDir);
        
        // Create required directories
        $dirs = ['uploads', 'logs', 'temp', 'backups'];
        foreach ($dirs as $dir) {
            $dirPath = $targetDir . $dir;
            if (!is_dir($dirPath)) {
                mkdir($dirPath, 0755, true);
            }
        }
    }
    
    /**
     * Create database schema
     */
    private function createDatabaseSchema($packageDir) {
        $dbDir = $packageDir . 'database/';
        mkdir($dbDir, 0755, true);
        
        // Read the main database schema
        $schemaFile = __DIR__ . '/../ePaper.sql';
        if (file_exists($schemaFile)) {
            $schema = file_get_contents($schemaFile);
        } else {
            // Create basic schema if main file doesn't exist
            $schema = $this->generateBasicSchema();
        }
        
        file_put_contents($dbDir . 'schema.sql', $schema);
    }
    
    /**
     * Create documentation
     */
    private function createDocumentation($packageDir, $customerData) {
        $readmeContent = '# ePaper Installation Package for ' . $customerData['company_name'] . '

## Quick Installation

1. Upload all files to your web server
2. Run the installer: `php install.php` (CLI) or visit `install.php` in your browser
3. Follow the prompts to configure your database
4. Access your admin panel with the generated credentials

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- At least 1GB disk space
- SSL certificate (recommended)

## Manual Installation Steps

If you prefer manual installation:

1. **Database Setup**
   - Create a MySQL database
   - Import `database/schema.sql`
   - Update database credentials in `config/config.php`

2. **Web Server Configuration**
   - For Apache: Use the included `.htaccess` file
   - For Nginx: Use the configuration in `config/nginx.conf`

3. **File Permissions**
   - Set write permissions on: `uploads/`, `logs/`, `temp/`, `backups/`

4. **SSL Setup**
   - Install SSL certificate for your domain
   - Update web server configuration

## Configuration

Main configuration file: `config/config.php`

Key settings:
- Database connection
- Domain settings
- Storage limits
- Email configuration

## Security

- Change default admin password immediately
- Configure proper file permissions
- Enable SSL/HTTPS
- Regularly update the application

## Support

For support, contact: ' . $customerData['email'] . '
Generated: ' . date('Y-m-d H:i:s') . '

## License

This installation is licensed to: ' . $customerData['company_name'] . '
';

        file_put_contents($packageDir . 'README.md', $readmeContent);
        
        // Create installation checklist
        $checklistContent = '# Installation Checklist

## Pre-Installation
- [ ] Web server (Apache/Nginx) installed
- [ ] PHP 7.4+ installed with required extensions
- [ ] MySQL 5.7+ installed and running
- [ ] Domain/subdomain configured
- [ ] SSL certificate ready (optional but recommended)

## Installation
- [ ] Files uploaded to web server
- [ ] Run `php install.php` or visit install.php in browser
- [ ] Database configured and schema imported
- [ ] Admin user created
- [ ] File permissions set correctly

## Post-Installation
- [ ] Access admin panel successfully
- [ ] Change default admin password
- [ ] Configure email settings
- [ ] Test file uploads
- [ ] Set up automated backups
- [ ] Configure monitoring (optional)
- [ ] SSL certificate installed and working

## Verification
- [ ] Admin panel accessible via HTTPS
- [ ] File uploads working
- [ ] Email notifications working
- [ ] Backups being created
- [ ] Performance acceptable

Installation Date: _____________
Completed by: _________________
';

        file_put_contents($packageDir . 'INSTALLATION_CHECKLIST.md', $checklistContent);
    }
    
    /**
     * Create web server configuration files
     */
    private function createWebServerConfigs($packageDir, $customerData) {
        // Already handled in createConfigTemplates
    }
    
    /**
     * Create backup scripts
     */
    private function createBackupScripts($packageDir) {
        $backupDir = $packageDir . 'scripts/';
        mkdir($backupDir, 0755, true);
        
        $backupScript = '#!/bin/bash
# ePaper Automated Backup Script

# Configuration
BACKUP_DIR="./backups"
DB_NAME="your_database_name"
DB_USER="your_db_username"
DB_PASS="your_db_password"
RETENTION_DAYS=30

# Create backup directory
mkdir -p $BACKUP_DIR

# Create backup filename with timestamp
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="epaper_backup_$TIMESTAMP"

# Backup database
echo "Backing up database..."
mysqldump -u$DB_USER -p$DB_PASS $DB_NAME > "$BACKUP_DIR/${BACKUP_FILE}.sql"

# Backup files
echo "Backing up files..."
tar -czf "$BACKUP_DIR/${BACKUP_FILE}_files.tar.gz" \
    --exclude="./backups" \
    --exclude="./logs" \
    --exclude="./temp" \
    .

# Remove old backups
echo "Cleaning up old backups..."
find $BACKUP_DIR -name "epaper_backup_*" -type f -mtime +$RETENTION_DAYS -delete

echo "Backup completed: $BACKUP_FILE"
';

        file_put_contents($backupDir . 'backup.sh', $backupScript);
        chmod($backupDir . 'backup.sh', 0755);
        
        // PHP backup script for Windows/servers without bash
        $phpBackupScript = '<?php
/**
 * ePaper PHP Backup Script
 */

$config = [
    "backup_dir" => __DIR__ . "/../backups/",
    "db_host" => "localhost",
    "db_name" => "your_database_name", 
    "db_user" => "your_db_username",
    "db_pass" => "your_db_password",
    "retention_days" => 30
];

$timestamp = date("Ymd_His");
$backupFile = "epaper_backup_" . $timestamp;

// Create backup directory
if (!is_dir($config["backup_dir"])) {
    mkdir($config["backup_dir"], 0755, true);
}

// Backup database
echo "Backing up database...\n";
$dumpCommand = sprintf(
    "mysqldump -h%s -u%s -p%s %s > %s",
    $config["db_host"],
    $config["db_user"], 
    $config["db_pass"],
    $config["db_name"],
    $config["backup_dir"] . $backupFile . ".sql"
);
exec($dumpCommand);

// Backup files
echo "Backing up files...\n";
$tarCommand = sprintf(
    "tar -czf %s --exclude=./backups --exclude=./logs --exclude=./temp .",
    $config["backup_dir"] . $backupFile . "_files.tar.gz"
);
exec($tarCommand);

// Cleanup old backups
echo "Cleaning up old backups...\n";
$files = glob($config["backup_dir"] . "epaper_backup_*");
foreach ($files as $file) {
    if (filemtime($file) < strtotime("-{$config["retention_days"]} days")) {
        unlink($file);
    }
}

echo "Backup completed: " . $backupFile . "\n";
?>';

        file_put_contents($backupDir . 'backup.php', $phpBackupScript);
    }
    
    /**
     * Create monitoring scripts
     */
    private function createMonitoringScripts($packageDir) {
        $scriptsDir = $packageDir . 'scripts/';
        
        $healthCheckScript = '<?php
/**
 * ePaper Health Check Script
 */

$checks = [
    "database" => checkDatabase(),
    "disk_space" => checkDiskSpace(),
    "file_permissions" => checkFilePermissions(),
    "ssl_certificate" => checkSSL(),
    "application" => checkApplication()
];

$allPassed = true;
foreach ($checks as $check => $result) {
    $status = $result["status"] ? "✓" : "✗";
    echo "$status $check: {$result["message"]}\n";
    
    if (!$result["status"]) {
        $allPassed = false;
    }
}

if ($allPassed) {
    echo "\n✓ All health checks passed!\n";
    exit(0);
} else {
    echo "\n✗ Some health checks failed!\n";
    exit(1);
}

function checkDatabase() {
    try {
        $pdo = new PDO("mysql:host=localhost", "username", "password");
        return ["status" => true, "message" => "Database connection OK"];
    } catch (Exception $e) {
        return ["status" => false, "message" => "Database connection failed"];
    }
}

function checkDiskSpace() {
    $freeSpace = disk_free_space(".");
    $minSpace = 1024 * 1024 * 100; // 100MB
    
    if ($freeSpace > $minSpace) {
        return ["status" => true, "message" => "Disk space OK (" . formatBytes($freeSpace) . " free)"];
    } else {
        return ["status" => false, "message" => "Low disk space (" . formatBytes($freeSpace) . " free)"];
    }
}

function checkFilePermissions() {
    $dirs = ["uploads", "logs", "temp", "backups"];
    foreach ($dirs as $dir) {
        if (!is_writable($dir)) {
            return ["status" => false, "message" => "Directory not writable: $dir"];
        }
    }
    return ["status" => true, "message" => "File permissions OK"];
}

function checkSSL() {
    if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
        return ["status" => true, "message" => "SSL enabled"];
    } else {
        return ["status" => false, "message" => "SSL not enabled"];
    }
}

function checkApplication() {
    if (file_exists("config/config.php")) {
        return ["status" => true, "message" => "Application configured"];
    } else {
        return ["status" => false, "message" => "Application not configured"];
    }
}

function formatBytes($bytes) {
    $units = ["B", "KB", "MB", "GB"];
    $factor = floor((strlen($bytes) - 1) / 3);
    return sprintf("%.2f", $bytes / pow(1024, $factor)) . @$units[$factor];
}
?>';

        file_put_contents($scriptsDir . 'health-check.php', $healthCheckScript);
    }
    
    /**
     * Create ZIP package
     */
    private function createZipPackage($packageDir, $packageId) {
        $zipFile = $this->packagePath . $packageId . '.zip';
        
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            throw new Exception("Cannot create zip file: " . $zipFile);
        }
        
        $this->addDirectoryToZip($zip, $packageDir, '');
        $zip->close();
        
        return $zipFile;
    }
    
    /**
     * Helper methods
     */
    private function recursiveCopy($src, $dst) {
        $dir = opendir($src);
        @mkdir($dst);
        
        while (($file = readdir($dir)) !== false) {
            if ($file != '.' && $file != '..') {
                if (is_dir($src . '/' . $file)) {
                    $this->recursiveCopy($src . '/' . $file, $dst . '/' . $file);
                } else {
                    copy($src . '/' . $file, $dst . '/' . $file);
                }
            }
        }
        closedir($dir);
    }
    
    private function addDirectoryToZip($zip, $dir, $base) {
        $handle = opendir($dir);
        while (($file = readdir($handle)) !== false) {
            if ($file != '.' && $file != '..') {
                $filePath = $dir . $file;
                $relativePath = $base . $file;
                
                if (is_dir($filePath)) {
                    $zip->addEmptyDir($relativePath);
                    $this->addDirectoryToZip($zip, $filePath . '/', $relativePath . '/');
                } else {
                    $zip->addFile($filePath, $relativePath);
                }
            }
        }
        closedir($handle);
    }
    
    private function generateBasicSchema() {
        return '
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES admin_users(id)
);
        ';
    }
    
    private function getDownloadUrl($packageId) {
        return 'https://your-domain.com/installer/download.php?package=' . $packageId;
    }
}

// Usage example
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $packageCreator = new ePaperInstallerPackage();
    
    $customerData = [
        'company_name' => $_POST['company_name'],
        'email' => $_POST['email'], 
        'first_name' => $_POST['first_name'],
        'last_name' => $_POST['last_name'],
        'domain' => $_POST['domain'] ?? null
    ];
    
    $subscriptionData = [
        'plan_name' => $_POST['plan_name'],
        'plan_code' => $_POST['plan_code'],
        'storage_limit' => $_POST['storage_limit'],
        'max_users' => $_POST['max_users']
    ];
    
    $package = $packageCreator->createPackage($customerData, $subscriptionData);
    
    header('Content-Type: application/json');
    echo json_encode($package);
}
?>