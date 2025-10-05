# Aumverse Local Domain Setup Guide

## Automatic Setup (Recommended)

### Option 1: Run the automated setup script
1. **Run Command Prompt as Administrator**
   - Press `Win + X` and select "Command Prompt (Admin)" or "PowerShell (Admin)"
   
2. **Navigate to setup directory**
   ```bash
   cd C:\xampp\htdocs\epaper-saas\tools\setup
   ```

3. **Run the setup script**
   ```bash
   setup_aumverse_domain.bat
   ```

## Manual Setup (If automatic fails)

### Step 1: Update Windows Hosts File
1. **Run Notepad as Administrator**
   - Press `Win + R`, type `notepad`, then press `Ctrl + Shift + Enter`

2. **Open hosts file**
   - File → Open → `C:\Windows\System32\drivers\etc\hosts`

3. **Add these lines at the bottom:**
   ```
   # ePaper SaaS - Aumverse Local Domain
   127.0.0.1    aumverse.local
   127.0.0.1    demo.aumverse.local
   127.0.0.1    test.aumverse.local
   127.0.0.1    client1.aumverse.local
   127.0.0.1    client2.aumverse.local
   ```

4. **Save the file**

### Step 2: Configure Apache Virtual Hosts
1. **Open XAMPP Apache config**
   - Navigate to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`

2. **Add this configuration:**
   ```apache
   # Main aumverse domain
   <VirtualHost *:80>
       ServerName aumverse.local
       ServerAlias www.aumverse.local
       DocumentRoot "C:/xampp/htdocs/epaper-saas"
       DirectoryIndex index.php index.html
       
       <Directory "C:/xampp/htdocs/epaper-saas">
           AllowOverride All
           Require all granted
           Options Indexes FollowSymLinks
       </Directory>
       
       RewriteEngine On
       ErrorLog "C:/xampp/apache/logs/aumverse_error.log"
       CustomLog "C:/xampp/apache/logs/aumverse_access.log" combined
   </VirtualHost>

   # Wildcard subdomain for tenants
   <VirtualHost *:80>
       ServerName aumverse.local
       ServerAlias *.aumverse.local
       DocumentRoot "C:/xampp/htdocs/epaper-saas"
       DirectoryIndex index.php index.html
       
       <Directory "C:/xampp/htdocs/epaper-saas">
           AllowOverride All
           Require all granted
           Options Indexes FollowSymLinks
       </Directory>
       
       RewriteEngine On
       RewriteCond %{HTTP_HOST} ^([^.]+)\.aumverse\.local$ [NC]
       RewriteRule ^(.*)$ /tenants/%1/$1 [L,QSA]
       
       RewriteCond %{REQUEST_FILENAME} !-f
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteRule ^tenants/([^/]+)/(.*)$ /ePaper/index.php?tenant=$1&path=$2 [L,QSA]
       
       ErrorLog "C:/xampp/apache/logs/aumverse_tenant_error.log"
       CustomLog "C:/xampp/apache/logs/aumverse_tenant_access.log" combined
   </VirtualHost>
   ```

3. **Restart Apache**
   - Open XAMPP Control Panel
   - Stop Apache and start it again

## Testing the Setup

### Main Platform URLs
- **Homepage**: http://aumverse.local/epaper-saas/
- **Signup**: http://aumverse.local/epaper-saas/signup.php?plan=basic
- **Admin Panel**: http://aumverse.local/epaper-saas/platform-admin/

### Test Tenant URLs (after creating tenants)
- **Demo Tenant**: http://demo.aumverse.local/epaper-saas/
- **Test Tenant**: http://test.aumverse.local/epaper-saas/
- **Custom Tenant**: http://[subdomain].aumverse.local/epaper-saas/

## Verification Commands

Run these in Command Prompt to verify setup:

```bash
# Test DNS resolution
ping aumverse.local
ping demo.aumverse.local

# Test web response
curl http://aumverse.local/epaper-saas/
```

## Troubleshooting

### Common Issues

1. **DNS not resolving**
   - Check hosts file has correct entries
   - Try `ipconfig /flushdns` to clear DNS cache

2. **Apache not starting**
   - Check virtual host syntax in httpd-vhosts.conf
   - Review Apache error logs

3. **404 errors**
   - Verify DocumentRoot path is correct
   - Check file permissions

### Log Files
- Apache Error Log: `C:\xampp\apache\logs\aumverse_error.log`
- Apache Access Log: `C:\xampp\apache\logs\aumverse_access.log`
- Tenant Error Log: `C:\xampp\apache\logs\aumverse_tenant_error.log`

## Benefits of This Setup

1. **Professional URLs**: Use `aumverse.local` instead of `localhost`
2. **True Multi-tenancy**: Each tenant gets own subdomain
3. **Realistic Testing**: Mimics production environment
4. **Better Development**: Easier to test tenant isolation
5. **Demo Ready**: Professional URLs for presentations

## Next Steps

After setup is complete:
1. Test the main site at http://aumverse.local/epaper-saas/
2. Try the signup process with the new domain
3. Create test tenants and verify subdomain access
4. Update any hardcoded localhost references in your code