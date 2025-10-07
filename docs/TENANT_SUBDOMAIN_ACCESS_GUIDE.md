# Tenant Subdomain Access Guide

## Current Setup

### Domain Structure
- **Main Platform**: `http://aumverse.local`
- **Tenant Subdomains**: `http://[subdomain].aumverse.local`
- **Example**: `http://amrutha.aumverse.local`

## Correct URLs for Tenant: amrutha

### ✅ Correct URLs (These should work):

1. **Tenant Home/Public Area**:
   ```
   http://amrutha.aumverse.local
   ```
   This loads the tenant's public ePaper interface

2. **Tenant Admin Panel**:
   ```
   http://amrutha.aumverse.local/admin
   ```
   This loads the tenant's admin dashboard

3. **Debug Page** (for testing):
   ```
   http://amrutha.aumverse.local/debug.php
   ```
   This shows tenant configuration and paths

### ❌ Incorrect URLs (These will NOT work):

```
http://amrutha.aumverse.local/ePaper          ❌ Wrong - don't add /ePaper
http://amrutha.aumverse.local/ePaper/admin    ❌ Wrong - use /admin instead
```

## How It Works

### Apache Rewrite Rules
The virtual host configuration in Apache automatically routes subdomain requests:

```apache
# When you visit: http://amrutha.aumverse.local
# Apache rewrites it to: /tenants/amrutha/

# The tenant's index.php then redirects to the shared ePaper application
# with the tenant context
```

### Directory Structure
```
epaper-saas/
├── ePaper/                    ← Shared application (all tenants use this)
│   ├── admin/
│   ├── public/
│   └── config.php
├── tenants/
│   └── amrutha/              ← Tenant-specific files
│       ├── config.php        ← Tenant configuration (TENANT_ID, DB name)
│       ├── index.php         ← Redirects to ePaper public
│       ├── admin/
│       │   └── index.php     ← Redirects to ePaper admin
│       ├── uploads/          ← Tenant-specific uploads
│       └── debug.php         ← Debug information
```

## Testing Steps

### 1. Test Debug Page
```
Visit: http://amrutha.aumverse.local/debug.php
```
This should show:
- ✅ Server variables
- ✅ Tenant configuration loaded
- ✅ TENANT_ID, TENANT_SUBDOMAIN, TENANT_DB_NAME

### 2. Test Public Area
```
Visit: http://amrutha.aumverse.local
```
This should redirect to the ePaper public interface with tenant context

### 3. Test Admin Area
```
Visit: http://amrutha.aumverse.local/admin
```
This should redirect to the ePaper admin panel with tenant context

## Troubleshooting

### Issue: "File not found" or 404 Error

**Solution**: Make sure you're using the correct URL without `/ePaper` in the path

```
✅ Correct:   http://amrutha.aumverse.local
❌ Incorrect: http://amrutha.aumverse.local/ePaper
```

### Issue: Page loads but shows wrong tenant data

**Solution**: Check the tenant configuration

1. Open: `c:\xampp\htdocs\epaper-saas\tenants\amrutha\config.php`
2. Verify:
   - TENANT_ID is correct
   - TENANT_DB_NAME matches database
   - Database connection works

### Issue: Apache shows "File not found"

**Solution**: Check Apache configuration

1. Open: `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
2. Verify the wildcard subdomain virtual host exists:
   ```apache
   <VirtualHost *:80>
       ServerName aumverse.local
       ServerAlias *.aumverse.local
       DocumentRoot "C:/xampp/htdocs/epaper-saas"
       ...
   </VirtualHost>
   ```
3. Restart Apache: `C:\xampp\xampp_stop.exe && C:\xampp\xampp_start.exe`

### Issue: "amrutha.aumverse.local" doesn't resolve

**Solution**: Check hosts file

1. Open (as Administrator): `C:\Windows\System32\drivers\etc\hosts`
2. Verify this line exists:
   ```
   127.0.0.1    amrutha.aumverse.local
   ```
3. Save and try again

## File Updates Made

### 1. `/tenants/amrutha/index.php`
```php
<?php
// Load tenant configuration
require_once __DIR__ . '/config.php';

// Set tenant context
$_SESSION['tenant_id'] = TENANT_ID;
$_SESSION['tenant_subdomain'] = TENANT_SUBDOMAIN;

// Redirect to ePaper public
header('Location: /ePaper/public/index.php?tenant=' . TENANT_ID);
exit;
```

### 2. `/tenants/amrutha/admin/index.php`
```php
<?php
// Load tenant configuration
require_once dirname(__DIR__) . '/config.php';

// Set tenant context
session_start();
$_SESSION['tenant_id'] = TENANT_ID;
$_SESSION['tenant_subdomain'] = TENANT_SUBDOMAIN;

// Redirect to ePaper admin
header('Location: /ePaper/admin/index.php?tenant=' . TENANT_ID);
exit;
```

### 3. `/tenants/amrutha/.htaccess`
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /

    # Admin area
    RewriteCond %{REQUEST_URI} ^/admin
    RewriteRule ^admin/(.*)$ /ePaper/admin/$1 [L,QSA]

    # Public area
    RewriteCond %{REQUEST_URI} !^/admin
    RewriteCond %{REQUEST_URI} !^/uploads
    RewriteRule ^(.*)$ /ePaper/public/$1 [L,QSA]

    # Uploads directory
    RewriteCond %{REQUEST_URI} ^/uploads
    RewriteRule ^uploads/(.*)$ uploads/$1 [L]
</IfModule>
```

## Quick Test Command

Run this in PowerShell to test if the domain resolves:

```powershell
Test-NetConnection -ComputerName amrutha.aumverse.local -Port 80
```

Or test with curl:

```powershell
curl http://amrutha.aumverse.local/debug.php
```

## Next Steps

1. ✅ Access: `http://amrutha.aumverse.local/debug.php` - Verify configuration
2. ✅ Access: `http://amrutha.aumverse.local` - Test public area
3. ✅ Access: `http://amrutha.aumverse.local/admin` - Test admin area
4. ✅ Login with tenant admin credentials
5. ✅ Upload content and test full functionality

---

**Created**: October 7, 2025
**Tenant**: amrutha
**Status**: Ready for testing
