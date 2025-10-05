<?php
/**
 * Apache Virtual Host Template
 * Used by the one-click installer to configure Apache for new tenants
 */

$domain = $config['domain'];
$appPath = $config['app_path'];
$sslCertPath = $config['ssl_cert_path'] ?? "/etc/ssl/certs/{$domain}.crt";
$sslKeyPath = $config['ssl_key_path'] ?? "/etc/ssl/private/{$domain}.key";

return "
<VirtualHost *:80>
    ServerName {$domain}
    DocumentRoot {$appPath}public/
    
    <Directory {$appPath}public/>
        AllowOverride All
        Require all granted
        DirectoryIndex index.php index.html
        
        # Security headers
        Header always set X-Content-Type-Options nosniff
        Header always set X-Frame-Options DENY
        Header always set X-XSS-Protection \"1; mode=block\"
        Header always set Strict-Transport-Security \"max-age=31536000; includeSubDomains\"
    </Directory>
    
    # Redirect HTTP to HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    
    # Logging
    ErrorLog /var/log/apache2/{$domain}_error.log
    CustomLog /var/log/apache2/{$domain}_access.log combined
</VirtualHost>

<VirtualHost *:443>
    ServerName {$domain}
    DocumentRoot {$appPath}public/
    
    <Directory {$appPath}public/>
        AllowOverride All
        Require all granted
        DirectoryIndex index.php index.html
        
        # Security headers
        Header always set X-Content-Type-Options nosniff
        Header always set X-Frame-Options DENY
        Header always set X-XSS-Protection \"1; mode=block\"
        Header always set Strict-Transport-Security \"max-age=31536000; includeSubDomains\"
    </Directory>
    
    # SSL Configuration
    SSLEngine on
    SSLCertificateFile {$sslCertPath}
    SSLCertificateKeyFile {$sslKeyPath}
    
    # Modern SSL configuration
    SSLProtocol all -SSLv3 -TLSv1 -TLSv1.1
    SSLCipherSuite ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384
    SSLHonorCipherOrder off
    SSLSessionTickets off
    
    # OCSP Stapling
    SSLUseStapling on
    SSLStaplingResponderTimeout 5
    SSLStaplingReturnResponderErrors off
    
    # Logging
    ErrorLog /var/log/apache2/{$domain}_ssl_error.log
    CustomLog /var/log/apache2/{$domain}_ssl_access.log combined
</VirtualHost>
";
?>