# Tenant URL Configuration Guide

**Platform Domain**: `aumverse.local`  
**URL Structure**: Path-based (not subdomain-based)

---

## 🌐 URL Structure Overview

This platform uses **path-based tenant URLs** instead of subdomains.

### ✅ Correct URL Format:
```
http://aumverse.local/{tenant_name}/
```

### ❌ NOT Using (Subdomain Format):
```
http://{tenant_name}.aumverse.local/
```

---

## 📋 Example URLs

For a tenant with subdomain: **aumverse**

### Public ePaper (Reader View):
```
http://aumverse.local/aumverse/
```

### Admin Panel:
```
http://aumverse.local/aumverse/admin/
```

### Platform Admin:
```
http://aumverse.local/platform-admin/
```

---

## 🔧 How It Works

### 1. **URL Routing**
The `.htaccess` file at the root handles URL rewriting:

```apache
# Routes tenant URLs to router.php
# Pattern: /tenant_name or /tenant_name/anything
RewriteRule ^([a-z0-9-]+)(/.*)?$ router.php [L,QSA]
```

**What happens:**
- User visits: `http://aumverse.local/aumverse/`
- Apache rewrites to: `router.php` (internally)
- Router detects tenant: `aumverse`
- Loads tenant's application

### 2. **Tenant Detection**
`TenantRouter.php` handles tenant detection:

```php
// URL: http://aumverse.local/aumverse/admin/login.php
// 
// Parsing:
// Segment [0]: "aumverse"  → Tenant name
// Segment [1]: "admin"     → Admin area flag
// Segment [2]: "login.php" → Target file
```

### 3. **Tenant Configuration**
Each tenant gets a `config.php` file in their directory:

```php
// Location: tenants/aumverse/config.php

define('TENANT_ID', 1);
define('TENANT_SUBDOMAIN', 'aumverse');
define('BASE_URL', 'http://aumverse.local/aumverse/');
define('ADMIN_URL', 'http://aumverse.local/aumverse/admin/');
define('PUBLIC_URL', 'http://aumverse.local/aumverse/');
```

---

## 📁 Directory Structure

```
epaper-saas/
├── .htaccess                    # URL routing rules
├── router.php                   # Tenant routing logic
├── platform-admin/              # Platform administration
├── ePaper/                      # Shared ePaper application (template)
├── tenants/                     # Tenant-specific data
│   └── aumverse/                # Example tenant
│       ├── config.php           # Tenant configuration
│       ├── admin/               # Redirects to ePaper admin
│       │   └── index.php
│       ├── public/              # Redirects to ePaper public
│       │   └── index.php
│       └── uploads/             # Tenant's uploaded files
│           ├── editions/
│           ├── categories/
│           ├── clips/
│           ├── areamaps/
│           └── settings/
└── shared/                      # Shared classes & utilities
    ├── classes/
    │   ├── TenantRouter.php     # Routing engine
    │   ├── TenantManager.php    # Tenant creation
    │   └── ...
    └── config/
        └── platform_config.php  # Platform settings
```

---

## 🚀 Accessing Tenants

### Method 1: Direct URL (Recommended)
Just type the URL in your browser:
```
http://aumverse.local/aumverse/admin/
```

### Method 2: Through Platform Admin
1. Login to platform admin: `http://aumverse.local/platform-admin/`
2. Go to Customers
3. Click on tenant name
4. Click "Visit Tenant Admin" button

---

## 🛠️ Configuration Files

### Platform Config
**File**: `shared/config/platform_config.php`

```php
// Platform Domain Configuration
define('PLATFORM_DOMAIN', 'aumverse.local');
define('PLATFORM_PROTOCOL', 'http');

// Tenant URL Structure - Path-based
define('TENANT_URL_STRUCTURE', 'path');

// Base URLs
define('PLATFORM_BASE_URL', 'http://aumverse.local/');
define('PLATFORM_ADMIN_URL', 'http://aumverse.local/platform-admin/');

// Tenant URL Templates (replaced with actual tenant name)
define('TENANT_BASE_URL', PLATFORM_BASE_URL . '{tenant_name}/');
define('TENANT_ADMIN_URL', PLATFORM_BASE_URL . '{tenant_name}/admin/');
```

### URL Generation in Code

```php
// Generate tenant URL
$tenantName = 'aumverse';
$baseUrl = str_replace('{tenant_name}', $tenantName, TENANT_BASE_URL);
// Result: http://aumverse.local/aumverse/

// Generate admin URL
$adminUrl = str_replace('{tenant_name}', $tenantName, TENANT_ADMIN_URL);
// Result: http://aumverse.local/aumverse/admin/
```

---

## 🔐 Login Credentials

### Platform Admin
- **URL**: http://aumverse.local/platform-admin/
- **Username**: (configured during setup)
- **Password**: (configured during setup)

### Tenant Admin (Example: aumverse)
- **URL**: http://aumverse.local/aumverse/admin/
- **Email**: admin@aumverse.local (or email used during creation)
- **Password**: (password set during tenant creation)

---

## 📝 Apache/XAMPP Configuration

### Requirements:
1. **mod_rewrite** must be enabled
2. **AllowOverride All** for the directory

### XAMPP httpd.conf:
```apache
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

# Enable mod_rewrite (uncomment if commented)
LoadModule rewrite_module modules/mod_rewrite.so
```

### Hosts File (Optional):
If you need to add the domain to your hosts file:

**Windows**: `C:\Windows\System32\drivers\etc\hosts`
```
127.0.0.1  aumverse.local
```

---

## 🐛 Troubleshooting

### Issue: Tenant URL shows 404
**Cause**: .htaccess not being read or mod_rewrite not enabled

**Fix**:
1. Check XAMPP httpd.conf has `AllowOverride All`
2. Ensure mod_rewrite is loaded
3. Restart Apache

### Issue: Tenant admin page blank
**Cause**: Router not finding tenant files

**Fix**:
1. Check tenant directory exists: `tenants/{subdomain}/`
2. Check config.php exists in tenant directory
3. Check database: `SELECT * FROM tenants WHERE subdomain = 'aumverse'`

### Issue: Wrong URLs in tenant application
**Cause**: BASE_URL not set correctly in tenant config.php

**Fix**:
Regenerate tenant config or manually edit:
```php
// tenants/aumverse/config.php
define('BASE_URL', 'http://aumverse.local/aumverse/');
define('ADMIN_URL', 'http://aumverse.local/aumverse/admin/');
```

---

## 🔄 Migration from Subdomain to Path-Based

If you previously used subdomain-based URLs, here's what changed:

### Before (Subdomain):
```
http://aumverse.aumverse.local/
http://aumverse.aumverse.local/admin/
```

### After (Path-based):
```
http://aumverse.local/aumverse/
http://aumverse.local/aumverse/admin/
```

### Benefits of Path-Based:
✅ No DNS/wildcard configuration needed  
✅ Easier to set up in development  
✅ Works on localhost without hosts file entries  
✅ Simpler Apache configuration  
✅ Better for shared hosting environments  

---

## 📊 URL Examples for Different Tenants

```
Tenant: aumverse
├─ Public: http://aumverse.local/aumverse/
├─ Admin:  http://aumverse.local/aumverse/admin/
└─ Login:  http://aumverse.local/aumverse/admin/login.php

Tenant: dailynews
├─ Public: http://aumverse.local/dailynews/
├─ Admin:  http://aumverse.local/dailynews/admin/
└─ Login:  http://aumverse.local/dailynews/admin/login.php

Tenant: techblog
├─ Public: http://aumverse.local/techblog/
├─ Admin:  http://aumverse.local/techblog/admin/
└─ Login:  http://aumverse.local/techblog/admin/login.php
```

---

## ✅ Verification Checklist

After creating a tenant, verify:

- [ ] Tenant record exists in database
  ```sql
  SELECT * FROM epaper_saas_platform.tenants WHERE subdomain = 'aumverse';
  ```

- [ ] Tenant database exists
  ```sql
  SHOW DATABASES LIKE 'epaper_tenant_%';
  ```

- [ ] Tenant directory exists
  ```
  Check: C:/xampp/htdocs/epaper-saas/tenants/aumverse/
  ```

- [ ] Config file has correct URLs
  ```
  Check: tenants/aumverse/config.php
  Look for: define('BASE_URL', 'http://aumverse.local/aumverse/');
  ```

- [ ] Can access public URL
  ```
  Visit: http://aumverse.local/aumverse/
  Should show: ePaper public frontend
  ```

- [ ] Can access admin URL
  ```
  Visit: http://aumverse.local/aumverse/admin/
  Should show: Admin login page
  ```

---

## 🎯 Quick Access Commands

```bash
# View all tenants
mysql -u root -e "SELECT id, subdomain, company_name, status FROM epaper_saas_platform.tenants;"

# Check tenant database
mysql -u root -e "SHOW DATABASES LIKE 'epaper_tenant_%';"

# View tenant config
type C:\xampp\htdocs\epaper-saas\tenants\aumverse\config.php

# Test tenant URL (PowerShell)
Invoke-WebRequest -Uri "http://aumverse.local/aumverse/" -UseBasicParsing
```

---

## 📚 Related Files

- `.htaccess` - URL rewriting rules
- `router.php` - Tenant routing entry point
- `shared/classes/TenantRouter.php` - Routing logic
- `shared/classes/TenantManager.php` - Tenant creation
- `shared/config/platform_config.php` - Platform configuration
- `tenants/{subdomain}/config.php` - Tenant-specific config

---

**All tenants follow this URL pattern automatically when created!** ✅
