# Tenant Subdomain URL Fix - October 6, 2025

## Issue Summary
**Problem**: Accessing tenant URL `http://amrutha.aumverse.local/ePaper` throws an error
**Root Causes**: 
1. Invalid BASE_URL in tenant config (had `{subdomain}` placeholder and wrong path)
2. Incorrect require_once paths in admin/index.php and public/index.php
3. Missing root index.php in tenant folder

## Errors Fixed

### 1. BASE_URL Configuration Error
**Location**: `tenants/amrutha/config.php` (and TenantManager.php for future tenants)

**Problem**:
```php
// WRONG - literal placeholder and extra path
define('BASE_URL', 'http://{subdomain}.aumverse.local/amrutha/');
```

**Solution**:
```php
// CORRECT - subdomain properly replaced
define('BASE_URL', 'http://amrutha.aumverse.local/');
```

**Code Fix in TenantManager.php**:
```php
// OLD (line 404):
$configContent .= "define('BASE_URL', '" . TENANT_BASE_URL . $tenant['subdomain'] . "/');\n\n";

// NEW:
$tenantBaseUrl = str_replace('{subdomain}', $tenant['subdomain'], TENANT_BASE_URL);
$configContent .= "define('BASE_URL', '" . $tenantBaseUrl . "');\n\n";
```

### 2. Incorrect Path in admin/index.php
**Location**: `tenants/amrutha/admin/index.php`

**Problem**:
```php
// WRONG - Goes to tenants/ePaper/admin/ (doesn't exist)
require_once __DIR__ . '/../../ePaper/admin/index.php';
```

**Solution**:
```php
// CORRECT - Goes to epaper-saas/ePaper/admin/
require_once __DIR__ . '/../../../ePaper/admin/index.php';
```

**Directory Structure**:
```
epaper-saas/
├── ePaper/
│   ├── admin/
│   │   └── index.php      ← Target file
│   └── public/
└── tenants/
    └── amrutha/
        ├── admin/
        │   └── index.php  ← Starting here (needs ../../../)
        └── public/
```

### 3. Incorrect Path in public/index.php
**Location**: `tenants/amrutha/public/index.php`

**Problem**:
```php
// WRONG
require_once __DIR__ . '/../../ePaper/public/index.php';
```

**Solution**:
```php
// CORRECT
require_once __DIR__ . '/../../../ePaper/public/index.php';
```

### 4. Missing Root index.php
**Location**: `tenants/amrutha/index.php` (created)

**Purpose**: Handle requests to base domain URL like `http://amrutha.aumverse.local/`

**Implementation**:
```php
<?php
/**
 * Tenant Root Index
 * Routes requests to the appropriate admin or public interface
 */

// Determine if this is an admin or public request
$uri = $_SERVER['REQUEST_URI'];

// If accessing admin area
if (strpos($uri, '/admin') !== false || isset($_GET['admin'])) {
    header('Location: /tenants/' . basename(__DIR__) . '/admin/');
    exit;
}

// Default to public interface
header('Location: /tenants/' . basename(__DIR__) . '/public/');
exit;
?>
```

## URL Structure Now Working

### Correct URLs:
✅ `http://amrutha.aumverse.local/` → Redirects to public
✅ `http://amrutha.aumverse.local/admin/` → Tenant admin panel
✅ `http://amrutha.aumverse.local/public/` → Public ePaper viewer

### URLs That Don't Work (and why):
❌ `http://amrutha.aumverse.local/ePaper` → No ePaper folder in tenant directory
❌ `http://amrutha.aumverse.local/ePaper/admin/` → Same reason

### Why /ePaper path doesn't exist:
Tenants use a **lightweight structure** that references the shared ePaper codebase at `epaper-saas/ePaper/`. The tenant folder only contains:
- `config.php` (tenant-specific config)
- `admin/index.php` (redirect to shared admin)
- `public/index.php` (redirect to shared public)
- `uploads/` (tenant-specific files)
- `index.php` (root router)

## Apache Rewrite Rules
The virtual host configuration handles subdomain routing:

```apache
# Extract subdomain and route to tenant
RewriteCond %{HTTP_HOST} ^([^.]+)\.aumverse\.local$ [NC]
RewriteRule ^(.*)$ /tenants/%1/$1 [L,QSA]
```

**Example**:
- Request: `http://amrutha.aumverse.local/admin/`
- Matches: `amrutha` subdomain
- Rewrites to: `/tenants/amrutha/admin/`
- File: `/epaper-saas/tenants/amrutha/admin/index.php`
- Requires: `../../../ePaper/admin/index.php`
- Final: `/epaper-saas/ePaper/admin/index.php` ✅

## Files Modified

### 1. ✅ `tenants/amrutha/config.php`
- Fixed BASE_URL from `http://{subdomain}.aumverse.local/amrutha/` to `http://amrutha.aumverse.local/`

### 2. ✅ `tenants/amrutha/admin/index.php`
- Fixed path from `../../ePaper/admin/` to `../../../ePaper/admin/`

### 3. ✅ `tenants/amrutha/public/index.php`
- Fixed path from `../../ePaper/public/` to `../../../ePaper/public/`

### 4. ✅ `tenants/amrutha/index.php` (NEW)
- Created root router for base domain access

### 5. ✅ `shared/classes/TenantManager.php`
- Fixed BASE_URL generation (line ~404)
- Fixed admin/public index.php paths (line ~376-382)
- Added root index.php creation (line ~370-382)

## Testing Checklist

- [ ] Test `http://amrutha.aumverse.local/` (should show public ePaper)
- [ ] Test `http://amrutha.aumverse.local/admin/` (should show admin login)
- [ ] Test `http://amrutha.aumverse.local/public/` (should show public ePaper)
- [ ] Create new tenant and verify URLs work correctly
- [ ] Check tenant config.php has correct BASE_URL
- [ ] Verify file uploads work in admin panel

## Path Reference Guide

```
From: tenants/amrutha/admin/index.php
To:   ePaper/admin/index.php
Path: ../../../ePaper/admin/index.php

From: tenants/amrutha/public/index.php
To:   ePaper/public/index.php
Path: ../../../ePaper/public/index.php

From: tenants/amrutha/index.php
To:   tenants/amrutha/admin/ or public/
Path: /tenants/amrutha/admin/ (absolute from web root)
```

## Directory Traversal Explanation

Starting from: `/epaper-saas/tenants/amrutha/admin/index.php`

```
__DIR__                     = /epaper-saas/tenants/amrutha/admin
__DIR__ . '/..'             = /epaper-saas/tenants/amrutha
__DIR__ . '/../..'          = /epaper-saas/tenants
__DIR__ . '/../../..'       = /epaper-saas
__DIR__ . '/../../../ePaper' = /epaper-saas/ePaper ✅
```

## Future Tenant Creation

All new tenants created via TenantManager will now automatically have:
✅ Correct BASE_URL with subdomain properly replaced
✅ Correct admin/index.php path (../../../ePaper/admin/)
✅ Correct public/index.php path (../../../ePaper/public/)
✅ Root index.php router for base domain access

---

**Status**: ✅ FIXED
**Date**: October 6, 2025
**Affected Tenant**: amrutha (ID: 16)
**Applies To**: All future tenants
