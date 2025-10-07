# Path-Based Tenant Routing Implementation

## Overview
Changed from subdomain-based tenant routing (`http://tenant.aumverse.local/`) to path-based routing (`http://aumverse.local/tenant_name/`) for easier local development without complex DNS/host file configurations.

---

## Changes Made

### 1. Platform Configuration (`shared/config/platform_config.php`)

**BEFORE:**
```php
define('TENANT_BASE_URL', 'http://{subdomain}.aumverse.local/');
```

**AFTER:**
```php
// Tenant URL Configuration - Path-based routing (not subdomain)
// Tenants accessed via: http://aumverse.local/tenant_name
define('TENANT_BASE_URL', PLATFORM_BASE_URL); // Base for path-based tenant access
define('TENANT_URL_FORMAT', 'path'); // 'path' or 'subdomain'
```

### 2. TenantManager (`shared/classes/TenantManager.php`)

#### Added New Method: `getTenantUrl()`
```php
/**
 * Get tenant URL based on routing configuration
 * @param string $subdomain The tenant subdomain/identifier
 * @param bool $isAdmin Whether to return admin URL
 * @return string The tenant URL
 */
public function getTenantUrl($subdomain, $isAdmin = false) {
    if (defined('TENANT_URL_FORMAT') && TENANT_URL_FORMAT === 'path') {
        // Path-based routing: http://aumverse.local/tenant_name
        $url = TENANT_BASE_URL . $subdomain;
        if ($isAdmin) {
            $url .= '/admin';
        }
        return $url . '/';
    } else {
        // Subdomain-based routing: http://tenant.aumverse.local/
        $url = str_replace('{subdomain}', $subdomain, TENANT_BASE_URL);
        if ($isAdmin) {
            $url .= 'admin/';
        }
        return $url;
    }
}
```

#### Updated Tenant Creation Return:
```php
return [
    'success' => true,
    'tenant_id' => $tenantId,
    'subdomain' => $tenantData['subdomain'],
    'tenant_url' => $this->getTenantUrl($tenantData['subdomain']),      // Public URL
    'admin_url' => $this->getTenantUrl($tenantData['subdomain'], true), // Admin URL
    'credentials' => [...]
];
```

### 3. Main Router (`index.php`)

#### Updated Path Detection Logic:
```php
// Clean up path
$requestPath = trim($requestPath, '/');
$pathParts = explode('/', $requestPath);

// Determine routing
if (empty($requestPath) || $requestPath === 'index.php') {
    showPlatformHomepage();
} elseif ($pathParts[0] === 'platform-admin') {
    routeToPlatformAdmin();
} elseif ($pathParts[0] === 'pricing.php' || $pathParts[0] === 'pricing') {
    include __DIR__ . '/pricing.php';
    exit;
} elseif ($pathParts[0] === 'checkout.php' || $pathParts[0] === 'checkout') {
    include __DIR__ . '/checkout.php';
    exit;
} elseif (!empty($pathParts[0])) {
    // Try to route to tenant by path: /tenant_name or /tenant_name/admin
    $tenantIdentifier = $pathParts[0];
    $isAdminRequest = isset($pathParts[1]) && $pathParts[1] === 'admin';
    routeToTenantByPath($tenantIdentifier, $isAdminRequest, array_slice($pathParts, $isAdminRequest ? 2 : 1));
}
```

#### New Function: `routeToTenantByPath()`
```php
/**
 * Route to tenant using path-based routing
 * Example: /amrutha or /amrutha/admin
 */
function routeToTenantByPath($tenantIdentifier, $isAdminRequest = false, $additionalPath = []) {
    try {
        // Get tenant from database
        $tenantManager = new TenantManager();
        $tenant = $tenantManager->getTenantBySubdomain($tenantIdentifier);
        
        if (!$tenant) {
            show404("Tenant '$tenantIdentifier' not found");
            return;
        }
        
        // Set tenant context
        $tenantManager->setCurrentTenant($tenant['id']);
        
        // Build the ePaper application path
        $epaperBasePath = __DIR__ . '/ePaper/';
        
        if ($isAdminRequest) {
            // Admin request: /tenant_name/admin
            $adminIndexPath = $epaperBasePath . 'admin/index.php';
            
            // Define tenant-specific constants
            define('TENANT_SUBDOMAIN', $tenantIdentifier);
            define('TENANT_ID', $tenant['id']);
            define('TENANT_BASE_PATH', '/' . $tenantIdentifier . '/');
            define('TENANT_ADMIN_PATH', '/' . $tenantIdentifier . '/admin/');
            
            // Update $_SERVER vars for proper routing
            $_SERVER['SCRIPT_NAME'] = '/' . $tenantIdentifier . '/admin/index.php';
            $_SERVER['PHP_SELF'] = '/' . $tenantIdentifier . '/admin/index.php';
            
            chdir($epaperBasePath . 'admin/');
            include $adminIndexPath;
            
        } else {
            // Public request: /tenant_name
            $publicIndexPath = $epaperBasePath . 'public/index.php';
            
            // Define tenant-specific constants
            define('TENANT_SUBDOMAIN', $tenantIdentifier);
            define('TENANT_ID', $tenant['id']);
            define('TENANT_BASE_PATH', '/' . $tenantIdentifier . '/');
            
            // Update $_SERVER vars for proper routing
            $_SERVER['SCRIPT_NAME'] = '/' . $tenantIdentifier . '/index.php';
            $_SERVER['PHP_SELF'] = '/' . $tenantIdentifier . '/index.php';
            
            chdir($epaperBasePath . 'public/');
            include $publicIndexPath;
        }
        
    } catch (Exception $e) {
        show404('Error loading tenant: ' . $e->getMessage());
    }
}
```

### 4. ePaper Configuration (`ePaper/config.php`)

#### Updated to Support Path-Based Tenants:
```php
// Load platform configuration if available
if (file_exists(__DIR__ . '/../shared/config/platform_config.php')) {
    require_once __DIR__ . '/../shared/config/platform_config.php';
}

// Determine which database to use
if (defined('TENANT_ID') && TENANT_ID) {
    // Path-based tenant routing - get database from tenant context
    $db = 'epaper_tenant_' . TENANT_ID;
    $_SESSION['tenant_id'] = TENANT_ID;
    $_SESSION['tenant_subdomain'] = defined('TENANT_SUBDOMAIN') ? TENANT_SUBDOMAIN : '';
    $_SESSION['tenant_db_name'] = $db;
} elseif (isset($_SESSION['tenant_db_name'])) {
    // Session-based database (for logged-in tenants)
    $db = $_SESSION['tenant_db_name'];
} else {
    // Default database
    $db = 'saas';
}

// Set BASE_URL based on tenant context
if (defined('TENANT_BASE_PATH')) {
    define('BASE_URL', 'http://aumverse.local' . TENANT_BASE_PATH);
} else {
    define('BASE_URL', 'http://aumverse.local/ePaper/');
}
```

---

## URL Structure

### Platform URLs (Unchanged)
- **Platform Homepage**: `http://aumverse.local/`
- **Platform Admin**: `http://aumverse.local/platform-admin/`
- **Pricing Page**: `http://aumverse.local/pricing.php`
- **Checkout Page**: `http://aumverse.local/checkout.php`
- **Signup Page**: `http://aumverse.local/signup.php`

### Tenant URLs (NEW - Path-Based)

#### Public Tenant Site:
```
http://aumverse.local/[tenant_name]/
```
**Example**: `http://aumverse.local/amrutha/`

#### Tenant Admin Panel:
```
http://aumverse.local/[tenant_name]/admin/
```
**Example**: `http://aumverse.local/amrutha/admin/`

---

## Benefits of Path-Based Routing

### ✅ Advantages:
1. **No DNS Configuration**: No need to add wildcard DNS entries
2. **No Hosts File Updates**: No need to add every tenant to Windows hosts file
3. **Simpler Local Development**: Works immediately on XAMPP/WAMP
4. **Easier Testing**: Can test multiple tenants without switching domains
5. **Better for Shared Hosting**: Many shared hosts don't support wildcard subdomains

### ⚠️ Considerations:
1. URLs are longer: `/tenant_name/admin` vs `tenant.domain.com/admin`
2. Tenant name is visible in URL (less "professional" looking)
3. Requires .htaccess or index.php routing (already implemented)

---

## Testing the Implementation

### 1. Access Tenant Public Site
```
URL: http://aumverse.local/amrutha/
Expected: Tenant's public ePaper site loads
Database: Uses epaper_tenant_[ID] database
```

### 2. Access Tenant Admin Panel
```
URL: http://aumverse.local/amrutha/admin/
Expected: Tenant's admin login page
Login: Use tenant admin credentials
```

### 3. Verify Tenant Context
Check that the correct database is being used:
- Session should contain `tenant_id`
- Session should contain `tenant_subdomain` = 'amrutha'
- Session should contain `tenant_db_name` = 'epaper_tenant_X'

### 4. Check URL Generation
All links within tenant pages should use:
- `http://aumverse.local/amrutha/` for public links
- `http://aumverse.local/amrutha/admin/` for admin links

---

## Troubleshooting

### Issue: 404 Not Found
**Check:**
1. Tenant exists in database: `SELECT * FROM tenants WHERE subdomain = 'amrutha'`
2. ePaper files exist at: `C:\xampp\htdocs\epaper-saas\ePaper\`
3. Index.php routing is working

### Issue: Database Connection Error
**Check:**
1. Tenant database exists: `epaper_tenant_[ID]`
2. TENANT_ID constant is defined in routing
3. config.php is loading correct database

### Issue: Broken Links/Assets
**Check:**
1. BASE_URL is correctly set in config.php
2. All links use relative paths or BASE_URL constant
3. Asset paths use correct tenant base path

### Issue: Session Not Persisting
**Check:**
1. Tenant context is set in routing
2. Session variables are being set in config.php
3. Session is started before accessing tenant

---

## Migration from Subdomain to Path

If you need to support both methods:

1. Keep `TENANT_URL_FORMAT` config option
2. Check format in `getTenantUrl()` method
3. Route accordingly in index.php

```php
if (TENANT_URL_FORMAT === 'subdomain') {
    // Use subdomain routing
} else {
    // Use path-based routing
}
```

---

## Production Considerations

For production, you may want subdomain-based routing:

1. Set `TENANT_URL_FORMAT` to `'subdomain'`
2. Configure wildcard DNS: `*.yourdomain.com` → server IP
3. Configure Apache/Nginx virtual hosts for wildcard subdomain
4. Update TenantManager to use subdomain routing

---

## Summary

✅ **Path-Based Routing Implemented**
- Tenants accessed via: `http://aumverse.local/tenant_name/`
- Admin accessed via: `http://aumverse.local/tenant_name/admin/`
- No subdomain configuration needed
- Works immediately on local XAMPP setup
- Easy to test and develop

🎉 **Ready to Test!**

Try accessing your tenant:
- Public: `http://aumverse.local/amrutha/`
- Admin: `http://aumverse.local/amrutha/admin/`

---

**Last Updated**: October 7, 2025
**Status**: ✅ IMPLEMENTED & READY FOR TESTING
