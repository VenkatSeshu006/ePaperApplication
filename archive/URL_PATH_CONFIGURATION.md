# URL Path Configuration Update - October 3, 2025

## Overview
Updated all URL paths to work with the Apache Virtual Host configuration where `aumverse.local` points directly to the project root.

## Server Configuration

### Apache Virtual Host
- **Server Name:** `aumverse.local`
- **Document Root:** `C:/xampp/htdocs/epaper-saas`
- **Subdomain Pattern:** `*.aumverse.local`

### What This Means
When you access `http://aumverse.local/`, Apache automatically serves files from `C:/xampp/htdocs/epaper-saas/`.

**Therefore:** URLs should **NOT** include `/epaper-saas/` in the path!

---

## Files Updated

### 1. Platform Configuration ✅
**File:** `shared/config/platform_config.php`

**Changes:**
```php
// BEFORE (❌ WRONG - includes /epaper-saas/)
define('PLATFORM_BASE_URL', 'http://aumverse.local/epaper-saas/');
define('PLATFORM_ADMIN_URL', PLATFORM_BASE_URL . 'platform-admin/');
define('TENANT_BASE_URL', 'http://{subdomain}.aumverse.local/epaper-saas/');

// AFTER (✅ CORRECT - no /epaper-saas/)
define('PLATFORM_BASE_URL', 'http://aumverse.local/');
define('PLATFORM_ADMIN_URL', PLATFORM_BASE_URL . 'platform-admin/');
define('TENANT_BASE_URL', 'http://{subdomain}.aumverse.local/');
```

---

### 2. ePaper Template Configuration ✅
**File:** `ePaper/config.php`

**Changes:**
```php
// BEFORE
define('BASE_URL', 'http://aumverse.local/epaper-saas/ePaper/');

// AFTER
define('BASE_URL', 'http://aumverse.local/ePaper/');
```

---

### 3. URL Helper Utility ✅
**File:** `shared/utils/URLHelper.php`

**Changes:**
```php
// BEFORE - getTenantAdminUrl()
return "{$protocol}://{$subdomain}.{$domain}/epaper-saas/ePaper/admin";

// AFTER
return "{$protocol}://{$subdomain}.{$domain}/ePaper/admin";

// BEFORE - getTenantPublicUrl()
return "{$protocol}://{$subdomain}.{$domain}/epaper-saas/ePaper";

// AFTER
return "{$protocol}://{$subdomain}.{$domain}/ePaper";

// BEFORE - getPlatformAdminUrl() fallback
$baseUrl = 'http://aumverse.local/epaper-saas/platform-admin/';

// AFTER
$baseUrl = 'http://aumverse.local/platform-admin/';
```

---

### 4. Tenant Configuration ✅
**File:** `tenants/aumverse002/config.php`

**Changes:**
```php
// BEFORE
define('BASE_URL', 'http://{subdomain}.aumverse.local/epaper-saas/aumverse002/');

// AFTER
define('BASE_URL', 'http://aumverse002.aumverse.local/');
```

---

## URL Structure Reference

### Main Platform URLs
| Purpose | URL |
|---------|-----|
| Platform Home | `http://aumverse.local/` |
| Platform Admin | `http://aumverse.local/platform-admin/` |
| Signup Page | `http://aumverse.local/signup.php` |
| ePaper Template | `http://aumverse.local/ePaper/` |

### Tenant URLs
| Purpose | URL Pattern | Example |
|---------|-------------|---------|
| Tenant Home | `http://{subdomain}.aumverse.local/` | `http://aumverse002.aumverse.local/` |
| Tenant Admin | `http://{subdomain}.aumverse.local/ePaper/admin/` | `http://aumverse002.aumverse.local/ePaper/admin/` |
| Tenant Public | `http://{subdomain}.aumverse.local/ePaper/public/` | `http://aumverse002.aumverse.local/ePaper/public/` |

---

## Testing Checklist

### ✅ Platform Pages
- [ ] **Home:** `http://aumverse.local/`
- [ ] **Signup:** `http://aumverse.local/signup.php`
- [ ] **Admin Login:** `http://aumverse.local/platform-admin/login.php`
- [ ] **Admin Dashboard:** `http://aumverse.local/platform-admin/`
- [ ] **Subscriptions:** `http://aumverse.local/platform-admin/subscriptions/`
- [ ] **Customers:** `http://aumverse.local/platform-admin/customers/`
- [ ] **Analytics:** `http://aumverse.local/platform-admin/billing/analytics.php`

### ✅ ePaper Template
- [ ] **Public:** `http://aumverse.local/ePaper/public/`
- [ ] **Admin:** `http://aumverse.local/ePaper/admin/`

### ✅ Tenant Pages (aumverse002)
- [ ] **Home:** `http://aumverse002.aumverse.local/`
- [ ] **Admin:** `http://aumverse002.aumverse.local/ePaper/admin/`
- [ ] **Public:** `http://aumverse002.aumverse.local/ePaper/public/`

---

## Common Issues & Solutions

### Issue 1: 404 Not Found
**Symptom:** Page shows "404 Not Found"

**Possible Causes:**
1. URL includes `/epaper-saas/` (old path)
2. Virtual host not configured
3. Apache not restarted after config changes

**Solution:**
```powershell
# Restart Apache
cd C:\xampp
.\apache_stop.bat
.\apache_start.bat

# Or restart entire XAMPP
.\xampp-control.exe
```

---

### Issue 2: Subdomain Not Working
**Symptom:** Subdomain shows main site or 404

**Check:**
1. `hosts` file includes wildcard: `127.0.0.1 *.aumverse.local`
2. Virtual host has `ServerAlias *.aumverse.local`
3. Rewrite rules are enabled

**Verify hosts file:**
```powershell
Get-Content C:\Windows\System32\drivers\etc\hosts | Select-String "aumverse"
```

Should show:
```
127.0.0.1 aumverse.local
127.0.0.1 aumverse002.aumverse.local
```

---

### Issue 3: CSS/JS Not Loading
**Symptom:** Page loads but looks broken, no styles

**Possible Causes:**
1. Asset paths still use old `/epaper-saas/` prefix
2. BASE_URL not updated in config files

**Check Browser Console:**
- Press `F12` → Console tab
- Look for 404 errors on asset files
- Check the failing URL paths

---

### Issue 4: Internal Links Broken
**Symptom:** Clicking links shows 404 or wrong pages

**Solution:**
Check these files for hardcoded paths:
- `includes/header.php`
- `includes/footer.php`
- Navigation menus
- Form action attributes

---

## File Path Reference

### Physical File Paths (on server)
```
C:\xampp\htdocs\epaper-saas\
├── index.php                          # Main platform landing
├── signup.php                         # Signup form
├── platform-admin\                    # Platform admin
│   ├── index.php
│   ├── login.php
│   ├── subscriptions\
│   └── customers\
├── ePaper\                            # Template application
│   ├── admin\
│   ├── public\
│   └── config.php
├── tenants\                           # Tenant instances
│   └── aumverse002\
│       ├── admin\
│       ├── public\
│       └── config.php
└── shared\                            # Shared resources
    ├── classes\
    ├── config\
    └── utils\
```

### URL Mapping (via Apache)
```
http://aumverse.local/                 → C:\xampp\htdocs\epaper-saas\
http://aumverse.local/index.php        → C:\xampp\htdocs\epaper-saas\index.php
http://aumverse.local/platform-admin/  → C:\xampp\htdocs\epaper-saas\platform-admin\
http://aumverse002.aumverse.local/     → C:\xampp\htdocs\epaper-saas\tenants\aumverse002\
```

---

## Verification Commands

### Test Platform Access
```powershell
# Test main domain
curl http://aumverse.local/

# Test admin page
curl http://aumverse.local/platform-admin/

# Test signup
curl http://aumverse.local/signup.php
```

### Test Tenant Access
```powershell
# Test tenant subdomain
curl http://aumverse002.aumverse.local/

# Test tenant admin
curl http://aumverse002.aumverse.local/ePaper/admin/
```

### Check Configuration
```powershell
# View Apache config
Get-Content C:\xampp\apache\conf\extra\httpd-vhosts.conf | Select-String -Pattern "aumverse" -Context 3

# View hosts file
Get-Content C:\Windows\System32\drivers\etc\hosts | Select-String "aumverse"

# Check if Apache is running
Get-Process | Where-Object {$_.Name -eq "httpd"}
```

---

## Summary

### What Changed
✅ Removed `/epaper-saas/` from all URL definitions
✅ Updated platform base URL
✅ Updated tenant base URLs
✅ Updated URL helper functions
✅ Updated ePaper template config
✅ Updated tenant configs

### What Stayed the Same
- Physical file paths (still in `C:\xampp\htdocs\epaper-saas\`)
- Database configuration
- Apache DocumentRoot
- Virtual host configuration

### Key Principle
**Virtual Host DocumentRoot = URL Root**

```
DocumentRoot: C:/xampp/htdocs/epaper-saas
URL Access:   http://aumverse.local/

Therefore: http://aumverse.local/ → C:/xampp/htdocs/epaper-saas/
```

---

## Next Steps

1. **Test All URLs** using the checklist above
2. **Clear Browser Cache** to avoid cached redirects
3. **Check Error Logs** if any issues:
   - `C:\xampp\apache\logs\aumverse_error.log`
   - `C:\xampp\apache\logs\error.log`
   - `C:\xampp\php\logs\php_error_log`
4. **Update any hardcoded paths** in templates if found

---

## Quick Start Testing

Open these URLs in your browser to verify everything works:

1. ✅ **Main Platform:** http://aumverse.local/
2. ✅ **Platform Admin:** http://aumverse.local/platform-admin/login.php
3. ✅ **Signup Page:** http://aumverse.local/signup.php?plan=basic
4. ✅ **Analytics:** http://aumverse.local/platform-admin/billing/analytics.php
5. ✅ **Tenant (if exists):** http://aumverse002.aumverse.local/

All URLs should load without 404 errors! 🎉
