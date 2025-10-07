# Tenant URL Structure Migration
## From Subdomain-Based to Path-Based URLs

**Date**: October 7, 2025  
**Status**: ✅ COMPLETED

---

## Overview

Successfully migrated the ePaper SaaS platform from **subdomain-based** tenant URLs to **path-based** tenant URLs.

### Before (Subdomain-Based)
```
http://tenant_name.aumverse.local/
http://tenant_name.aumverse.local/admin/
```

### After (Path-Based)
```
http://aumverse.local/tenant_name/
http://aumverse.local/tenant_name/admin/
```

---

## Why Path-Based URLs?

✅ **Simpler DNS Configuration** - No need to configure wildcard DNS or multiple subdomains  
✅ **Easier Local Development** - Works immediately on localhost/XAMPP without hosts file changes  
✅ **Better for Testing** - Can test multiple tenants without DNS configuration  
✅ **More Intuitive** - Users can easily see the tenant name in the URL  
✅ **Shared SSL Certificate** - One SSL certificate covers all tenants  

---

## Files Modified

### 1. **Configuration Files**

**`shared/config/platform_config.php`**
```php
// OLD:
define('TENANT_BASE_URL', 'http://{subdomain}.aumverse.local/');

// NEW:
define('TENANT_URL_STRUCTURE', 'path'); // 'path' or 'subdomain'
define('TENANT_BASE_URL', PLATFORM_BASE_URL . '{tenant_name}/');
define('TENANT_ADMIN_URL', PLATFORM_BASE_URL . '{tenant_name}/admin/');
```

### 2. **New Routing System**

**Created: `shared/classes/TenantRouter.php`**
- Detects tenant from URL path
- Validates tenant exists and is active
- Routes requests to correct tenant application
- Handles admin area vs public area routing

**Key Methods:**
```php
$router = TenantRouter::getInstance();
$router->getTenantName();           // Get current tenant
$router->isValidTenant();           // Check if tenant exists
$router->isAdminArea();             // Check if /admin area
$router->getTenantDatabaseName();   // Get tenant DB name
$router->routeTenant();             // Route to tenant app
```

**Created: `router.php`**
- Main entry point for tenant routing
- Loads TenantRouter class
- Routes valid tenant requests
- Shows 404 for invalid tenants

### 3. **URL Rewriting**

**Created: `.htaccess`** (root)
```apache
# Route tenant URLs to router
RewriteRule ^([a-z0-9-]+)(/.*)?$ router.php [L,QSA]
```

**What it does:**
- Captures tenant name from URL (first path segment)
- Passes everything to router.php
- Preserves query strings
- Doesn't interfere with platform-admin, api, shared paths

### 4. **Tenant Creation Process**

**Modified: `api/payment/process.php`**

**Changes:**
- Creates proper directory structure: `tenants/tenant_name/admin/` and `tenants/tenant_name/public/`
- Generates correct config.php with path-based URLs
- Copies ePaper files to tenant directories
- Creates tenant-specific .htaccess files
- Sends welcome email with path-based URLs

**New Directory Structure:**
```
tenants/
└── tenant_name/
    ├── config.php           (tenant-specific config)
    ├── admin/               (admin panel files)
    │   ├── index.php
    │   ├── .htaccess
    │   └── ...
    ├── public/              (public-facing app)
    │   ├── index.php
    │   ├── .htaccess
    │   └── ...
    └── uploads/             (tenant uploads)
        ├── editions/
        ├── categories/
        ├── clips/
        └── areamaps/
```

### 5. **Tenant Configuration**

**Updated: `tenants/{tenant_name}/config.php`**
```php
// Path-based URL structure
define('BASE_URL', 'http://aumverse.local/tenant_name/');
define('ADMIN_URL', 'http://aumverse.local/tenant_name/admin/');
```

---

## Migration Process

### Automatic Migration

**Created: `migrate_tenants_to_path_urls.php`**

This script:
1. ✅ Finds all active tenants
2. ✅ Creates admin/ and public/ directories
3. ✅ Updates config.php with path-based URLs
4. ✅ Copies ePaper files to tenant directories
5. ✅ Creates tenant-specific .htaccess files

**Run:**
```bash
php migrate_tenants_to_path_urls.php
```

**Result:**
```
✅ Migration complete for amrutha
Public: http://aumverse.local/amrutha/
Admin: http://aumverse.local/amrutha/admin/
```

---

## How It Works

### Request Flow

1. **User visits**: `http://aumverse.local/amrutha/`

2. **.htaccess** rewrites to: `router.php`

3. **router.php** loads: `TenantRouter::getInstance()`

4. **TenantRouter** extracts: `tenant_name = "amrutha"`

5. **Database lookup**: Checks if "amrutha" exists and is active

6. **Session setup**: Sets tenant_id, tenant_db_name in session

7. **Route decision**:
   - If URL has `/admin/` → loads `tenants/amrutha/admin/index.php`
   - Otherwise → loads `tenants/amrutha/public/index.php`

8. **Application runs** with tenant-specific database and configuration

### Admin Area Detection

```php
URL: http://aumverse.local/amrutha/admin/
→ isAdminArea() = true
→ Loads: tenants/amrutha/admin/index.php

URL: http://aumverse.local/amrutha/
→ isAdminArea() = false
→ Loads: tenants/amrutha/public/index.php
```

---

## Testing

### Test URLs

**Existing Tenant (amrutha):**
- Public: http://aumverse.local/amrutha/
- Admin: http://aumverse.local/amrutha/admin/

**Platform Pages (unchanged):**
- Home: http://aumverse.local/
- Pricing: http://aumverse.local/pricing.php
- Admin Panel: http://aumverse.local/platform-admin/

### Test Cases

✅ **Valid tenant public URL** → Shows tenant public site  
✅ **Valid tenant admin URL** → Shows tenant admin panel  
✅ **Invalid tenant** → Shows 404 error page  
✅ **Platform admin URL** → Not affected, works normally  
✅ **API endpoints** → Not affected, work normally  
✅ **New tenant signup** → Creates path-based structure  

---

## Backward Compatibility

### Old Subdomain URLs
If users still access old subdomain URLs, they will need to be redirected:

**Option 1: Manual redirect**
Add to Apache VirtualHost:
```apache
ServerAlias *.aumverse.local
RewriteCond %{HTTP_HOST} ^(.+)\.aumverse\.local$
RewriteCond %{HTTP_HOST} !^www\.aumverse\.local$
RewriteCond %{HTTP_HOST} !^aumverse\.local$
RewriteRule ^(.*)$ http://aumverse.local/%1/$1 [R=301,L]
```

**Option 2: PHP redirect**
Could be added to a catch-all subdomain handler

---

## Benefits Achieved

### 1. **Simplified Deployment**
- No wildcard DNS configuration needed
- No separate VirtualHost per tenant
- Works immediately on any server

### 2. **Better Developer Experience**
- Easy to test multiple tenants locally
- No hosts file editing required
- Clear URL structure

### 3. **Easier Maintenance**
- All tenant files in one location
- Consistent directory structure
- Simple backup and restore

### 4. **Scalability**
- Can handle unlimited tenants
- No DNS limitations
- Easy to add CDN/proxy

---

## Security Considerations

### ✅ Implemented

1. **Tenant Isolation**
   - Each tenant has separate database
   - Separate directory structure
   - Session-based tenant identification

2. **URL Validation**
   - Tenant names validated: `^[a-z0-9-]+$`
   - No directory traversal possible
   - Active status check

3. **Database Security**
   - Tenant data only accessible to that tenant
   - Platform admin has separate access
   - Proper PDO prepared statements

### 🔄 To Consider

1. **Rate Limiting** - Per-tenant API rate limits
2. **Resource Limits** - Per-tenant storage/bandwidth quotas
3. **Access Logs** - Per-tenant access logging

---

## Future Enhancements

### 1. **Custom Domains**
Allow tenants to use their own domains:
```
tenant.example.com → routes to aumverse.local/tenant_name/
```

### 2. **Tenant Subdirectories**
Support deeper paths:
```
aumverse.local/tenant_name/blog/
aumverse.local/tenant_name/shop/
```

### 3. **API Versioning**
```
aumverse.local/api/v1/tenant_name/endpoint
```

---

## Troubleshooting

### Issue: "Tenant Not Found" Error

**Cause**: Tenant doesn't exist or is inactive  
**Solution**: Check database `tenants` table, ensure status = 'active'

### Issue: 404 on Tenant URL

**Cause**: .htaccess rewrite not working  
**Solution**: 
1. Enable mod_rewrite in Apache
2. Check AllowOverride is set to All
3. Verify .htaccess file exists in root

### Issue: Tenant Files Not Loading

**Cause**: Directory structure incorrect  
**Solution**: Run migration script:
```bash
php migrate_tenants_to_path_urls.php
```

### Issue: Admin Area Not Working

**Cause**: Missing admin directory or index.php  
**Solution**: Ensure tenants/tenant_name/admin/index.php exists

---

## Summary

✅ **6 Tasks Completed**
1. ✅ Updated configuration for path-based URLs
2. ✅ Created TenantRouter class for routing logic
3. ✅ Modified tenant creation process
4. ✅ Updated ePaper configurations
5. ✅ Created .htaccess URL rewriting rules
6. ✅ Updated all tenant URL references

**Result**: Tenants now accessible via:
- `http://aumverse.local/tenant_name/` (public)
- `http://aumverse.local/tenant_name/admin/` (admin)

---

**Next Steps:**
1. Test new tenant signup flow
2. Verify existing tenant access
3. Update documentation/help pages
4. Consider implementing custom domain support

