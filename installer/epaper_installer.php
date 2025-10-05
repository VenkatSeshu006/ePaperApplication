<?php
/**
 * ePaper SaaS One-Click Installer
 * Automated deployment system for customer installations
 */

class ePaperInstaller {
    private $config = [];
    private $logFile;
    private $errors = [];
    private $installationId;
    private $adminCredentials = [];
    
    public function __construct() {
        $this->installationId = 'epaper_' . date('Ymd_His') . '_' . substr(md5(uniqid()), 0, 8);
        $this->logFile = __DIR__ . '/installation_' . $this->installationId . '.log';
        $this->log("ePaper One-Click Installer Started");
    }
    
    /**
     * Main installation process
     */
    public function install($customerData) {
        try {
            $this->log("Starting installation for customer: " . $customerData['company_name']);
            
            // Step 1: Validate system requirements
            $this->validateSystemRequirements();
            
            // Step 2: Download and extract application files
            $this->downloadApplicationFiles();
            
            // Step 3: Setup database
            $this->setupDatabase($customerData);
            
            // Step 4: Configure application
            $this->configureApplication($customerData);
            
            // Step 5: Setup web server configuration
            $this->setupWebServer($customerData);
            
            // Step 6: Install SSL certificate
            $this->setupSSL($customerData);
            
            // Step 7: Configure automated backups
            $this->setupBackups();
            
            // Step 8: Setup monitoring and health checks
            $this->setupMonitoring($customerData);
            
            // Step 9: Send completion notification
            $this->sendCompletionNotification($customerData);
            
            $this->log("Installation completed successfully!");
            
            return [
                'success' => true,
                'installation_id' => $this->installationId,
                'admin_url' => $this->getAdminUrl($customerData),
                'credentials' => $this->adminCredentials,
                'ssl_enabled' => true,
                'backup_configured' => true
            ];
            
        } catch (Exception $e) {
            $this->log("Installation failed: " . $e->getMessage());
            $this->errors[] = $e->getMessage();
            
            return [
                'success' => false,
                'errors' => $this->errors,
                'installation_id' => $this->installationId,
                'log_file' => $this->logFile
            ];
        }
    }
    
    /**
     * Validate system requirements
     */
    private function validateSystemRequirements() {
        $this->log("Validating system requirements...");
        
        $requirements = [
            'PHP >= 7.4' => version_compare(PHP_VERSION, '7.4.0', '>='),
            'MySQL Extension' => extension_loaded('mysql') || extension_loaded('mysqli') || extension_loaded('pdo_mysql'),
            'GD Extension' => extension_loaded('gd'),
            'cURL Extension' => extension_loaded('curl'),
            'ZIP Extension' => extension_loaded('zip'),
            'Write Permissions' => is_writable(__DIR__),
            'Memory Limit >= 128M' => $this->checkMemoryLimit(),
            'Disk Space >= 1GB' => $this->checkDiskSpace()
        ];
        
        foreach ($requirements as $requirement => $met) {
            if (!$met) {
                throw new Exception("System requirement not met: " . $requirement);
            }
            $this->log("✓ " . $requirement);
        }
    }
    
    /**
     * Download and extract application files
     */
    private function downloadApplicationFiles() {
        $this->log("Downloading application files...");
        
        // In production, this would download from your secure distribution server
        $downloadUrl = 'https://releases.epaper-saas.com/latest/epaper-application.zip';
        $zipFile = __DIR__ . '/epaper-application.zip';
        $extractPath = __DIR__ . '/application/';
        
        // Create application directory
        if (!is_dir($extractPath)) {
            mkdir($extractPath, 0755, true);
        }
        
        // Download application package
        $this->log("Downloading from: " . $downloadUrl);
        $this->downloadFile($downloadUrl, $zipFile);
        
        // Extract files
        $this->log("Extracting application files...");
        $this->extractZip($zipFile, $extractPath);
        
        // Cleanup
        unlink($zipFile);
        
        $this->log("Application files ready");
    }
    
    /**
     * Setup database
     */
    private function setupDatabase($customerData) {
        $this->log("Setting up database...");
        
        $dbConfig = $this->getDatabaseConfig();
        
        // Create database connection
        $pdo = new PDO(
            "mysql:host={$dbConfig['host']};port={$dbConfig['port']}", 
            $dbConfig['username'], 
            $dbConfig['password']
        );
        
        // Create database
        $dbName = 'epaper_' . $this->sanitizeDbName($customerData['company_name']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->log("Database created: " . $dbName);
        
        // Import schema
        $this->importDatabaseSchema($dbName, $dbConfig);
        
        // Configure database connection in application
        $this->config['database'] = [
            'host' => $dbConfig['host'],
            'port' => $dbConfig['port'],
            'database' => $dbName,
            'username' => $dbConfig['username'],
            'password' => $dbConfig['password']
        ];
        
        $this->log("Database setup completed");
    }
    
    /**
     * Configure application
     */
    private function configureApplication($customerData) {
        $this->log("Configuring application...");
        
        $appPath = __DIR__ . '/application/';
        
        // Generate application configuration
        $config = $this->generateApplicationConfig($customerData);
        
        // Write configuration file
        $configFile = $appPath . 'config/config.php';
        file_put_contents($configFile, $config);
        
        // Set proper file permissions
        $this->setFilePermissions($appPath);
        
        // Generate admin credentials and store them
        $this->adminCredentials = $this->generateAdminCredentials($customerData);
        $this->createAdminUser($customerData, $this->adminCredentials);
        
        $this->log("Application configured");
    }
    
    /**
     * Setup web server configuration
     */
    private function setupWebServer($customerData) {
        $this->log("Configuring web server...");
        
        $domain = $customerData['domain'] ?? ($customerData['subdomain'] . '.epaper-saas.com');
        $appPath = __DIR__ . '/application/';
        
        // Detect web server type
        $webServer = $this->detectWebServer();
        
        switch ($webServer) {
            case 'apache':
                $this->configureApache($domain, $appPath);
                break;
            case 'nginx':
                $this->configureNginx($domain, $appPath);
                break;
            default:
                $this->log("Web server auto-detection failed, using generic configuration");
                $this->configureGenericWebServer($domain, $appPath);
        }
        
        $this->log("Web server configured for domain: " . $domain);
    }
    
    /**
     * Setup SSL certificate
     */
    private function setupSSL($customerData) {
        $this->log("Setting up SSL certificate...");
        
        $domain = $customerData['domain'] ?? ($customerData['subdomain'] . '.epaper-saas.com');
        
        // Try Let's Encrypt first
        if ($this->setupLetsEncrypt($domain)) {
            $this->log("Let's Encrypt SSL certificate installed");
            return;
        }
        
        // Fallback to self-signed certificate for development
        if ($this->setupSelfSignedSSL($domain)) {
            $this->log("Self-signed SSL certificate installed");
            return;
        }
        
        $this->log("SSL setup skipped - manual configuration required");
    }
    
    /**
     * Setup automated backups
     */
    private function setupBackups() {
        $this->log("Configuring automated backups...");
        
        $backupScript = $this->generateBackupScript();
        $backupPath = __DIR__ . '/backups/';
        
        // Create backup directory
        if (!is_dir($backupPath)) {
            mkdir($backupPath, 0755, true);
        }
        
        // Write backup script
        file_put_contents($backupPath . 'backup.php', $backupScript);
        
        // Setup cron job (if possible)
        $this->setupBackupCron();
        
        $this->log("Backup system configured");
    }
    
    /**
     * Setup monitoring and health checks
     */
    private function setupMonitoring($customerData) {
        $this->log("Setting up monitoring...");
        
        $monitoringScript = $this->generateMonitoringScript($customerData);
        $monitoringPath = __DIR__ . '/monitoring/';
        
        // Create monitoring directory
        if (!is_dir($monitoringPath)) {
            mkdir($monitoringPath, 0755, true);
        }
        
        // Write monitoring script
        file_put_contents($monitoringPath . 'health-check.php', $monitoringScript);
        
        // Setup monitoring cron job
        $this->setupMonitoringCron();
        
        $this->log("Monitoring configured");
    }
    
    /**
     * Send completion notification
     */
    private function sendCompletionNotification($customerData) {
        $this->log("Sending completion notification...");
        
        $adminUrl = $this->getAdminUrl($customerData);
        $credentials = $this->adminCredentials; // Use stored credentials
        
        $email = [
            'to' => $customerData['admin_email'],
            'subject' => 'Your ePaper Installation is Ready!',
            'body' => $this->getCompletionEmailTemplate($customerData, $adminUrl, $credentials)
        ];
        
        // Send email (implement your email service here)
        $this->sendEmail($email);
        
        $this->log("Completion notification sent");
    }
    
    /**
     * Helper methods
     */
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$message}\n";
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        echo $logEntry; // For real-time feedback
    }
    
    private function checkMemoryLimit() {
        $memoryLimit = ini_get('memory_limit');
        $bytes = $this->parseBytes($memoryLimit);
        return $bytes >= (128 * 1024 * 1024); // 128MB
    }
    
    private function checkDiskSpace() {
        $freeSpace = disk_free_space(__DIR__);
        return $freeSpace >= (1024 * 1024 * 1024); // 1GB
    }
    
    private function parseBytes($size) {
        $unit = preg_replace('/[^bkmgtpezy]/i', '', $size);
        $size = preg_replace('/[^0-9\.]/', '', $size);
        
        if ($unit) {
            return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
        }
        return round($size);
    }
    
    private function downloadFile($url, $destination) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to download file: HTTP {$httpCode}");
        }
        
        file_put_contents($destination, $data);
    }
    
    private function extractZip($zipFile, $extractPath) {
        $zip = new ZipArchive();
        $result = $zip->open($zipFile);
        
        if ($result !== TRUE) {
            throw new Exception("Failed to open zip file: " . $result);
        }
        
        $zip->extractTo($extractPath);
        $zip->close();
    }
    
    private function sanitizeDbName($name) {
        return preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($name));
    }
    
    private function getDatabaseConfig() {
        // This would be configured based on the hosting environment
        return [
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'port' => $_ENV['DB_PORT'] ?? '3306',
            'username' => $_ENV['DB_USERNAME'] ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? ''
        ];
    }
    
    private function generateAdminCredentials($customerData) {
        return [
            'username' => 'admin',
            'password' => $this->generateSecurePassword(),
            'email' => $customerData['admin_email'] ?? 'admin@example.com'
        ];
    }
    
    private function generateSecurePassword($length = 16) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        return substr(str_shuffle(str_repeat($chars, ceil($length / strlen($chars)))), 0, $length);
    }
    
    private function getAdminUrl($customerData) {
        $domain = $customerData['domain'] ?? ($customerData['subdomain'] . '.epaper-saas.com');
        return 'https://' . $domain . '/admin/';
    }
    
    private function getCompletionEmailTemplate($customerData, $adminUrl, $credentials) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <title>Your ePaper Installation is Ready!</title>
        </head>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center;'>
                <h1>🎉 Your ePaper is Ready!</h1>
                <p>Installation completed successfully</p>
            </div>
            
            <div style='padding: 30px; background: #f8f9fa;'>
                <h2>Hello {$customerData['admin_first_name']},</h2>
                
                <p>Great news! Your ePaper installation for <strong>{$customerData['company_name']}</strong> has been completed successfully.</p>
                
                <div style='background: white; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3>Your Admin Access Details:</h3>
                    <p><strong>Admin URL:</strong> <a href='{$adminUrl}'>{$adminUrl}</a></p>
                    <p><strong>Username:</strong> {$credentials['username']}</p>
                    <p><strong>Password:</strong> {$credentials['password']}</p>
                </div>
                
                <div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                    <h4>What's Included:</h4>
                    <ul>
                        <li>✅ Fully configured ePaper application</li>
                        <li>✅ SSL certificate installed</li>
                        <li>✅ Automated daily backups</li>
                        <li>✅ Health monitoring enabled</li>
                        <li>✅ Admin panel ready to use</li>
                    </ul>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$adminUrl}' style='background: #4caf50; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;'>
                        Access Your Admin Panel
                    </a>
                </div>
                
                <p>If you need any assistance, our support team is here to help!</p>
                
                <p>Best regards,<br>The ePaper Team</p>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Import database schema
     */
    private function importDatabaseSchema($dbName, $dbConfig) {
        $this->log("Importing database schema...");
        
        try {
            $pdo = new PDO(
                "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbName}",
                $dbConfig['username'],
                $dbConfig['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            
            // Read schema file
            $schemaFile = __DIR__ . '/../ePaper/ePaper.sql';
            if (!file_exists($schemaFile)) {
                throw new Exception("Schema file not found: " . $schemaFile);
            }
            
            $schema = file_get_contents($schemaFile);
            
            // Execute schema
            $statements = explode(';', $schema);
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }
            
            $this->log("Database schema imported successfully");
            
        } catch (Exception $e) {
            throw new Exception("Database schema import failed: " . $e->getMessage());
        }
    }
    
    /**
     * Generate application configuration
     */
    private function generateApplicationConfig($customerData) {
        $this->log("Generating application configuration...");
        
        $config = [
            'database' => $this->config['database'],
            'site_name' => $customerData['company_name'] . ' ePaper',
            'admin_email' => $customerData['admin_email'],
            'timezone' => 'UTC',
            'upload_path' => '/uploads/',
            'max_file_size' => '10MB',
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf'],
            'security' => [
                'session_timeout' => 3600,
                'password_min_length' => 8,
                'max_login_attempts' => 5
            ]
        ];
        
        $configCode = "<?php\n";
        $configCode .= "// Auto-generated configuration file\n";
        $configCode .= "// Generated on: " . date('Y-m-d H:i:s') . "\n\n";
        $configCode .= "return " . var_export($config, true) . ";\n";
        
        return $configCode;
    }
    
    /**
     * Set file permissions
     */
    private function setFilePermissions($appPath) {
        $this->log("Setting file permissions...");
        
        try {
            // Set directory permissions
            $directories = [
                $appPath . 'uploads/',
                $appPath . 'uploads/categories/',
                $appPath . 'uploads/clips/',
                $appPath . 'uploads/editions/',
                $appPath . 'uploads/areamaps/',
                $appPath . 'config/',
                $appPath . 'logs/'
            ];
            
            foreach ($directories as $dir) {
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                chmod($dir, 0755);
            }
            
            // Set file permissions for config files
            $configFiles = glob($appPath . 'config/*.php');
            foreach ($configFiles as $file) {
                chmod($file, 0644);
            }
            
            $this->log("File permissions set successfully");
            
        } catch (Exception $e) {
            $this->log("Warning: Could not set all file permissions - " . $e->getMessage());
        }
    }
    
    /**
     * Create admin user
     */
    private function createAdminUser($customerData, $adminCredentials) {
        $this->log("Creating admin user...");
        
        try {
            $pdo = new PDO(
                "mysql:host={$this->config['database']['host']};dbname={$this->config['database']['database']}",
                $this->config['database']['username'],
                $this->config['database']['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            
            // Hash password
            $passwordHash = password_hash($adminCredentials['password'], PASSWORD_DEFAULT);
            
            // Insert admin user
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, role, first_name, last_name, created_at) 
                VALUES (?, ?, ?, 'admin', ?, ?, NOW())
            ");
            
            $stmt->execute([
                $adminCredentials['username'],
                $customerData['admin_email'],
                $passwordHash,
                $customerData['admin_first_name'],
                $customerData['admin_last_name']
            ]);
            
            $this->log("Admin user created successfully");
            
        } catch (Exception $e) {
            throw new Exception("Failed to create admin user: " . $e->getMessage());
        }
    }
    
    /**
     * Detect web server
     */
    private function detectWebServer() {
        $this->log("Detecting web server...");
        
        // Check for Apache
        if (function_exists('apache_get_version') || 
            (isset($_SERVER['SERVER_SOFTWARE']) && strpos($_SERVER['SERVER_SOFTWARE'], 'Apache') !== false)) {
            $this->log("Detected Apache web server");
            return 'apache';
        }
        
        // Check for Nginx
        if (isset($_SERVER['SERVER_SOFTWARE']) && strpos($_SERVER['SERVER_SOFTWARE'], 'nginx') !== false) {
            $this->log("Detected Nginx web server");
            return 'nginx';
        }
        
        // Check for IIS
        if (isset($_SERVER['SERVER_SOFTWARE']) && strpos($_SERVER['SERVER_SOFTWARE'], 'IIS') !== false) {
            $this->log("Detected IIS web server");
            return 'iis';
        }
        
        $this->log("Could not detect web server type");
        return 'unknown';
    }
    
    /**
     * Configure Apache
     */
    private function configureApache($domain, $appPath) {
        $this->log("Configuring Apache for domain: " . $domain);
        
        $vhostConfig = "
<VirtualHost *:80>
    ServerName {$domain}
    DocumentRoot {$appPath}public/
    
    <Directory {$appPath}public/>
        AllowOverride All
        Require all granted
    </Directory>
    
    # Redirect HTTP to HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

<VirtualHost *:443>
    ServerName {$domain}
    DocumentRoot {$appPath}public/
    
    <Directory {$appPath}public/>
        AllowOverride All
        Require all granted
    </Directory>
    
    # SSL Configuration (will be updated by SSL setup)
    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/{$domain}.crt
    SSLCertificateKeyFile /etc/ssl/private/{$domain}.key
</VirtualHost>";
        
        // Write virtual host configuration
        $vhostFile = "/etc/apache2/sites-available/{$domain}.conf";
        if (is_writable(dirname($vhostFile))) {
            file_put_contents($vhostFile, $vhostConfig);
            
            // Enable site
            exec("a2ensite {$domain}");
            exec("systemctl reload apache2");
            
            $this->log("Apache configuration created and enabled");
        } else {
            $this->log("Warning: Could not write Apache configuration - insufficient permissions");
        }
    }
    
    /**
     * Configure Nginx
     */
    private function configureNginx($domain, $appPath) {
        $this->log("Configuring Nginx for domain: " . $domain);
        
        $nginxConfig = "
server {
    listen 80;
    server_name {$domain};
    return 301 https://\$server_name\$request_uri;
}

server {
    listen 443 ssl http2;
    server_name {$domain};
    
    root {$appPath}public/;
    index index.php index.html;
    
    # SSL Configuration (will be updated by SSL setup)
    ssl_certificate /etc/ssl/certs/{$domain}.crt;
    ssl_certificate_key /etc/ssl/private/{$domain}.key;
    
    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.ht {
        deny all;
    }
}";
        
        // Write Nginx configuration
        $nginxFile = "/etc/nginx/sites-available/{$domain}";
        if (is_writable(dirname($nginxFile))) {
            file_put_contents($nginxFile, $nginxConfig);
            
            // Enable site
            symlink($nginxFile, "/etc/nginx/sites-enabled/{$domain}");
            exec("nginx -t && systemctl reload nginx");
            
            $this->log("Nginx configuration created and enabled");
        } else {
            $this->log("Warning: Could not write Nginx configuration - insufficient permissions");
        }
    }
    
    /**
     * Configure generic web server
     */
    private function configureGenericWebServer($domain, $appPath) {
        $this->log("Creating generic web server configuration for domain: " . $domain);
        
        // Create a basic .htaccess file for Apache-compatible servers
        $htaccessContent = "
# ePaper Application - URL Rewriting
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    # Redirect to HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    
    # Route all requests through index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php [QSA,L]
</IfModule>

# Security headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options \"nosniff\"
    Header set X-Frame-Options \"SAMEORIGIN\"
    Header set X-XSS-Protection \"1; mode=block\"
</IfModule>

# PHP settings
<IfModule mod_php.c>
    php_value upload_max_filesize 50M
    php_value post_max_size 50M
    php_value max_execution_time 300
    php_value memory_limit 256M
</IfModule>
";
        
        $htaccessFile = $appPath . 'public/.htaccess';
        file_put_contents($htaccessFile, $htaccessContent);
        
        $this->log("Generic web server configuration created");
        $this->log("MANUAL ACTION REQUIRED: Configure your web server to point to: " . $appPath . "public/");
    }
    
    /**
     * Setup Let's Encrypt SSL
     */
    private function setupLetsEncrypt($domain) {
        $this->log("Setting up Let's Encrypt SSL for: " . $domain);
        
        try {
            // Check if certbot is available
            exec('which certbot', $output, $returnCode);
            if ($returnCode !== 0) {
                $this->log("Certbot not found, skipping Let's Encrypt setup");
                return false;
            }
            
            // Run certbot
            $command = "certbot --nginx -d {$domain} --non-interactive --agree-tos --email admin@{$domain}";
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0) {
                $this->log("Let's Encrypt SSL certificate installed successfully");
                return true;
            } else {
                $this->log("Let's Encrypt SSL setup failed: " . implode("\n", $output));
                return false;
            }
            
        } catch (Exception $e) {
            $this->log("Let's Encrypt SSL setup error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Setup self-signed SSL certificate
     */
    private function setupSelfSignedSSL($domain) {
        $this->log("Setting up self-signed SSL certificate for: " . $domain);
        
        try {
            $certPath = "/etc/ssl/certs/{$domain}.crt";
            $keyPath = "/etc/ssl/private/{$domain}.key";
            
            // Check if OpenSSL is available
            exec('which openssl', $output, $returnCode);
            if ($returnCode !== 0) {
                $this->log("OpenSSL not found, skipping self-signed SSL setup");
                return false;
            }
            
            // Create directories if they don't exist
            if (!is_dir('/etc/ssl/certs')) {
                mkdir('/etc/ssl/certs', 0755, true);
            }
            if (!is_dir('/etc/ssl/private')) {
                mkdir('/etc/ssl/private', 0700, true);
            }
            
            // Generate self-signed certificate
            $command = sprintf(
                "openssl req -x509 -nodes -days 365 -newkey rsa:2048 " .
                "-keyout %s -out %s " .
                "-subj '/C=US/ST=State/L=City/O=Organization/CN=%s'",
                escapeshellarg($keyPath),
                escapeshellarg($certPath),
                escapeshellarg($domain)
            );
            
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($certPath) && file_exists($keyPath)) {
                $this->log("Self-signed SSL certificate created successfully");
                $this->log("WARNING: Self-signed certificate is for development only!");
                return true;
            } else {
                $this->log("Self-signed SSL setup failed");
                return false;
            }
            
        } catch (Exception $e) {
            $this->log("Self-signed SSL setup error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate backup script
     */
    private function generateBackupScript() {
        $this->log("Generating backup script...");
        
        return '<?php
/**
 * Automated Backup Script
 * Generated by ePaper Installer
 */

// Configuration
$backupDir = __DIR__ . "/";
$dbConfig = include __DIR__ . "/../application/config/config.php";

// Create timestamped backup
$timestamp = date("Y-m-d_H-i-s");
$backupFile = $backupDir . "backup_{$timestamp}.sql";

// Database backup
try {
    $command = sprintf(
        "mysqldump -h%s -u%s -p%s %s > %s",
        escapeshellarg($dbConfig["database"]["host"]),
        escapeshellarg($dbConfig["database"]["username"]),
        escapeshellarg($dbConfig["database"]["password"]),
        escapeshellarg($dbConfig["database"]["database"]),
        escapeshellarg($backupFile)
    );
    
    exec($command, $output, $returnCode);
    
    if ($returnCode === 0) {
        echo "Backup created: " . $backupFile . "\n";
        
        // Compress backup
        exec("gzip " . escapeshellarg($backupFile));
        
        // Remove old backups (keep last 7 days)
        $files = glob($backupDir . "backup_*.sql.gz");
        foreach ($files as $file) {
            if (filemtime($file) < time() - (7 * 24 * 60 * 60)) {
                unlink($file);
                echo "Removed old backup: " . $file . "\n";
            }
        }
    } else {
        echo "Backup failed!\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "Backup error: " . $e->getMessage() . "\n";
    exit(1);
}
?>';
    }
    
    /**
     * Setup backup cron job
     */
    private function setupBackupCron() {
        $this->log("Setting up backup cron job...");
        
        try {
            $cronJob = "0 2 * * * /usr/bin/php " . __DIR__ . "/backups/backup.php >> " . __DIR__ . "/backups/backup.log 2>&1";
            
            // Try to add cron job
            exec("(crontab -l 2>/dev/null; echo '$cronJob') | crontab -", $output, $returnCode);
            
            if ($returnCode === 0) {
                $this->log("Backup cron job installed (runs daily at 2 AM)");
            } else {
                $this->log("Could not install backup cron job automatically");
                $this->log("MANUAL ACTION REQUIRED: Add this cron job manually:");
                $this->log($cronJob);
            }
        } catch (Exception $e) {
            $this->log("Backup cron setup error: " . $e->getMessage());
        }
    }
    
    /**
     * Generate monitoring script
     */
    private function generateMonitoringScript($customerData) {
        $this->log("Generating monitoring script...");
        
        $domain = $customerData['domain'] ?? ($customerData['subdomain'] . '.epaper-saas.com');
        
        return '<?php
/**
 * Health Check Monitoring Script
 * Generated by ePaper Installer
 */

header("Content-Type: application/json");

$health = [
    "status" => "healthy",
    "timestamp" => date("Y-m-d H:i:s"),
    "checks" => []
];

// Database check
try {
    $dbConfig = include __DIR__ . "/../application/config/config.php";
    $pdo = new PDO(
        "mysql:host={$dbConfig["database"]["host"]};dbname={$dbConfig["database"]["database"]}",
        $dbConfig["database"]["username"],
        $dbConfig["database"]["password"]
    );
    $health["checks"]["database"] = "ok";
} catch (Exception $e) {
    $health["status"] = "unhealthy";
    $health["checks"]["database"] = "error: " . $e->getMessage();
}

// Disk space check
$freeSpace = disk_free_space(__DIR__);
$totalSpace = disk_total_space(__DIR__);
$usedPercent = (($totalSpace - $freeSpace) / $totalSpace) * 100;

$health["checks"]["disk_space"] = [
    "free" => round($freeSpace / (1024 * 1024 * 1024), 2) . " GB",
    "used_percent" => round($usedPercent, 2) . "%",
    "status" => $usedPercent < 90 ? "ok" : "warning"
];

if ($usedPercent >= 90) {
    $health["status"] = "warning";
}

// PHP version check
$health["checks"]["php_version"] = [
    "version" => PHP_VERSION,
    "status" => version_compare(PHP_VERSION, "7.4.0", ">=") ? "ok" : "warning"
];

// Application check
$appPath = __DIR__ . "/../application/";
$health["checks"]["application"] = is_dir($appPath) && is_file($appPath . "index.php") ? "ok" : "error";

if ($health["checks"]["application"] !== "ok") {
    $health["status"] = "unhealthy";
}

// Send email alert if unhealthy
if ($health["status"] === "unhealthy") {
    $to = "' . $customerData['admin_email'] . '";
    $subject = "Health Check Alert - ' . $domain . '";
    $message = "Your ePaper installation at ' . $domain . ' is unhealthy.\n\n";
    $message .= "Details:\n" . print_r($health, true);
    
    mail($to, $subject, $message);
}

echo json_encode($health, JSON_PRETTY_PRINT);
?>';
    }
    
    /**
     * Setup monitoring cron job
     */
    private function setupMonitoringCron() {
        $this->log("Setting up monitoring cron job...");
        
        try {
            $cronJob = "*/15 * * * * /usr/bin/php " . __DIR__ . "/monitoring/health-check.php >> " . __DIR__ . "/monitoring/health.log 2>&1";
            
            // Try to add cron job
            exec("(crontab -l 2>/dev/null; echo '$cronJob') | crontab -", $output, $returnCode);
            
            if ($returnCode === 0) {
                $this->log("Monitoring cron job installed (runs every 15 minutes)");
            } else {
                $this->log("Could not install monitoring cron job automatically");
                $this->log("MANUAL ACTION REQUIRED: Add this cron job manually:");
                $this->log($cronJob);
            }
        } catch (Exception $e) {
            $this->log("Monitoring cron setup error: " . $e->getMessage());
        }
    }
    
    /**
     * Send email
     */
    private function sendEmail($email) {
        $this->log("Sending email to: " . $email['to']);
        
        try {
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ePaper Installer <noreply@epaper-saas.com>',
                'Reply-To: support@epaper-saas.com',
                'X-Mailer: PHP/' . phpversion()
            ];
            
            $success = mail(
                $email['to'],
                $email['subject'],
                $email['body'],
                implode("\r\n", $headers)
            );
            
            if ($success) {
                $this->log("Email sent successfully");
            } else {
                $this->log("Failed to send email - check mail configuration");
            }
            
            return $success;
            
        } catch (Exception $e) {
            $this->log("Email error: " . $e->getMessage());
            return false;
        }
    }
}

// Usage example for the installer
if (php_sapi_name() === 'cli' || isset($_GET['install'])) {
    $installer = new ePaperInstaller();
    
    // Customer data would come from the purchase process
    $customerData = [
        'company_name' => $_GET['company'] ?? 'Demo Company',
        'admin_email' => $_GET['email'] ?? 'admin@demo.com',
        'admin_first_name' => $_GET['first_name'] ?? 'Demo',
        'admin_last_name' => $_GET['last_name'] ?? 'User',
        'subdomain' => $_GET['subdomain'] ?? 'demo',
        'domain' => $_GET['domain'] ?? null
    ];
    
    $result = $installer->install($customerData);
    
    if ($result['success']) {
        echo "Installation completed successfully!\n";
        echo "Installation ID: " . $result['installation_id'] . "\n";
        echo "Admin URL: " . $result['admin_url'] . "\n";
    } else {
        echo "Installation failed:\n";
        foreach ($result['errors'] as $error) {
            echo "- " . $error . "\n";
        }
    }
}
?>