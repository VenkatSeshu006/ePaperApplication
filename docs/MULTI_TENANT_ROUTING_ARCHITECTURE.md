# Multi-Tenant Routing Architecture - Complete Guide

**Date**: October 7, 2025  
**Status**: ✅ WORKING

---

## 🎯 How Multi-Tenant Access Works

This platform uses **session-based tenant isolation** with a **shared codebase**.

### Key Principle:
✅ **One ePaper application shared by all tenants**  
✅ **Tenant context stored in PHP sessions**  
✅ **Database connection switches based on session**  

---

## 🔄 Complete Request Flow

### Example: User visits `http://aumverse.local/demo215/admin/`

```
1. Apache receives request
   └─ URL: /demo215/admin/

2. .htaccess rewrites to router.php
   └─ Pattern: ^([a-z0-9-]+)(/.*)?$ → router.php

3. router.php initializes TenantRouter
   └─ TenantRouter::getInstance()

4. TenantRouter detects tenant from URL
   ├─ Parses path segments
   ├─ Segment[0]: "demo215" → Tenant name
   ├─ Segment[1]: "admin" → Admin area flag
   └─ Queries database: SELECT * FROM tenants WHERE subdomain='demo215'

5. TenantRouter sets session variables
   ├─ $_SESSION['tenant_name'] = 'demo215'
   ├─ $_SESSION['tenant_id'] = 1
   └─ $_SESSION['tenant_db_name'] = 'epaper_tenant_1'

6. TenantRouter routes to tenant file
   └─ require tenants/demo215/admin/index.php

7. Tenant's admin/index.php (simple redirect)
   └─ require ePaper/admin/index.php

8. ePaper/admin/index.php starts
   └─ require ePaper/config.php

9. ePaper/config.php checks session
   ├─ if (isset($_SESSION['tenant_db_name']))
   ├─    $db = $_SESSION['tenant_db_name'];  ← Uses tenant DB!
   └─ else
        $db = 'saas';  ← Fallback

10. PDO connects to tenant database
    └─ new PDO("mysql:host=$host;dbname=epaper_tenant_1;...")

11. ePaper application runs with tenant's data
    └─ All queries go to epaper_tenant_1 database ✅
```

---

## 📁 File Structure

```
epaper-saas/
├── .htaccess                              # URL rewriting rules
├── router.php                              # Tenant routing entry point
│
├── ePaper/                                 # SHARED APPLICATION (used by all tenants)
│   ├── config.php                          # Session-aware config
│   ├── admin/
│   │   ├── index.php                       # Shared admin dashboard
│   │   ├── views/
│   │   └── controllers/
│   └── public/
│       ├── index.php                       # Shared public frontend
│       └── ...
│
├── tenants/                                # TENANT-SPECIFIC DATA
│   ├── demo215/                            # Tenant: demo215
│   │   ├── config.php                      # Tenant config (not used by routing)
│   │   ├── admin/
│   │   │   └── index.php                   # Simple redirect to ePaper
│   │   ├── public/
│   │   │   └── index.php                   # Simple redirect to ePaper
│   │   └── uploads/                        # Tenant's uploaded files
│   │       ├── editions/
│   │       ├── categories/
│   │       └── ...
│   │
│   └── aumverse/                           # Tenant: aumverse
│       ├── config.php
│       ├── admin/index.php
│       ├── public/index.php
│       └── uploads/
│
└── shared/
    └── classes/
        └── TenantRouter.php                # Routing logic
```

---

## 🔑 Critical Files Explained

### 1. `.htaccess` (Root)
**Purpose**: Rewrites tenant URLs to router.php

```apache
# Route tenant URLs to router
RewriteRule ^([a-z0-9-]+)(/.*)?$ router.php [L,QSA]
```

**Example**:
- `/demo215/admin/` → router.php
- `/aumverse/` → router.php

---

### 2. `router.php`
**Purpose**: Entry point for all tenant requests

```php
<?php
session_start();

require_once 'shared/config/platform_config.php';
require_once 'shared/classes/TenantRouter.php';

$router = TenantRouter::getInstance();

if ($router->getTenantName()) {
    $router->show404();      // If tenant doesn't exist
    $router->routeTenant();  // Route to tenant app
}
```

**Key Actions**:
1. Starts PHP session
2. Initializes TenantRouter
3. Checks if tenant exists
4. Routes to tenant's entry file

---

### 3. `TenantRouter.php`
**Purpose**: Detects tenant and sets session context

```php
class TenantRouter {
    private $tenantName = null;
    private $tenantData = null;
    private $isAdminArea = false;
    
    private function detectTenant() {
        // Parse URL: /demo215/admin/ 
        // → tenantName = 'demo215'
        // → isAdminArea = true
        
        // Query database
        $this->tenantData = SELECT * FROM tenants WHERE subdomain = 'demo215';
    }
    
    public function routeTenant() {
        // Set session variables
        $_SESSION['tenant_name'] = $this->tenantName;
        $_SESSION['tenant_id'] = $this->tenantData['id'];
        $_SESSION['tenant_db_name'] = 'epaper_tenant_' . $this->tenantData['id'];
        
        // Route to tenant file
        if ($this->isAdminArea) {
            require 'tenants/demo215/admin/index.php';
        } else {
            require 'tenants/demo215/public/index.php';
        }
    }
}
```

**Key Actions**:
1. Parses URL to extract tenant name
2. Queries database for tenant info
3. Sets session variables (tenant_id, tenant_db_name)
4. Routes to tenant's entry file

---

### 4. `tenants/{name}/admin/index.php`
**Purpose**: Simple redirect to shared ePaper admin

```php
<?php
// Tenant context is already set by TenantRouter in session
// Just load the shared ePaper admin application
require_once __DIR__ . '/../../ePaper/admin/index.php';
```

**That's it!** No config loading needed - session already has everything.

---

### 5. `ePaper/config.php`
**Purpose**: Session-aware database configuration

```php
<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';

// CHECK SESSION FOR TENANT DATABASE
if (isset($_SESSION['tenant_db_name'])) {
    $db = $_SESSION['tenant_db_name'];  // e.g., 'epaper_tenant_1'
} else {
    $db = 'saas';  // Fallback for non-tenant access
}

// Connect to the appropriate database
$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
```

**This is the magic!** The same ePaper code connects to different databases based on session.

---

### 6. `ePaper/admin/index.php`
**Purpose**: Shared admin dashboard

```php
<?php
require_once 'includes/header.php';
require_once '../config.php';  // Loads session-aware config

// Now $pdo is connected to the correct tenant database!
// All queries automatically go to the tenant's database
```

---

## 🗄️ Database Isolation

### Platform Database: `epaper_saas_platform`
```sql
Tables:
├── tenants               # Tenant accounts
├── subscriptions         # Subscription plans
├── transactions          # Payment history
└── platform_admins       # Platform administrators
```

### Tenant Databases: `epaper_tenant_{ID}`
```sql
Database per tenant:
├── epaper_tenant_1       # Tenant ID 1 (demo215)
│   ├── users
│   ├── editions
│   ├── categories
│   └── ...
│
├── epaper_tenant_2       # Tenant ID 2 (aumverse)
│   ├── users
│   ├── editions
│   └── ...
```

**Complete isolation!** No tenant can access another tenant's data.

---

## 🔒 Security & Isolation

### Session-Based Isolation
```php
// Tenant A visits their site
$_SESSION['tenant_id'] = 1;
$_SESSION['tenant_db_name'] = 'epaper_tenant_1';
// All queries → epaper_tenant_1

// Tenant B visits their site (different session)
$_SESSION['tenant_id'] = 2;
$_SESSION['tenant_db_name'] = 'epaper_tenant_2';
// All queries → epaper_tenant_2
```

### File Storage Isolation
```
tenants/demo215/uploads/    # Tenant 1 files
tenants/aumverse/uploads/   # Tenant 2 files
```

Each tenant has their own uploads directory - no file sharing.

---

## 🎨 How Multiple Tenants Work Simultaneously

### Scenario: Two users accessing different tenants

**User 1**: Visits `http://aumverse.local/demo215/admin/`
```php
Session 1:
$_SESSION['tenant_name'] = 'demo215';
$_SESSION['tenant_id'] = 1;
$_SESSION['tenant_db_name'] = 'epaper_tenant_1';

ePaper loads → Connects to epaper_tenant_1 ✅
```

**User 2**: Visits `http://aumverse.local/aumverse/admin/` (same time)
```php
Session 2 (different session):
$_SESSION['tenant_name'] = 'aumverse';
$_SESSION['tenant_id'] = 2;
$_SESSION['tenant_db_name'] = 'epaper_tenant_2';

ePaper loads → Connects to epaper_tenant_2 ✅
```

**Both work simultaneously!** PHP sessions keep them isolated.

---

## ✅ What Makes This Work

1. **✅ URL Routing**: .htaccess + router.php
2. **✅ Tenant Detection**: TenantRouter parses URL
3. **✅ Session Storage**: Tenant context in $_SESSION
4. **✅ Session-Aware Config**: ePaper/config.php checks session
5. **✅ Database Switching**: PDO connects to tenant's database
6. **✅ Shared Codebase**: One ePaper app for all tenants
7. **✅ Isolated Storage**: Separate uploads/ folders per tenant

---

## 🧪 Testing Multi-Tenant Access

### Create Multiple Test Tenants:
```sql
INSERT INTO tenants (company_name, subdomain, admin_email, ...) VALUES
('Demo Company', 'demo215', 'admin@demo.local', ...),
('Aumverse News', 'aumverse', 'admin@aumverse.local', ...),
('Tech Blog', 'techblog', 'admin@tech.local', ...);
```

### Access Each Tenant:
```
http://aumverse.local/demo215/admin/
http://aumverse.local/aumverse/admin/
http://aumverse.local/techblog/admin/
```

### Verify Isolation:
1. Login to tenant A
2. Upload an edition
3. Open tenant B in a different browser
4. Verify tenant B doesn't see tenant A's data ✅

---

## 🎯 Summary

### Architecture:
- **Shared codebase**: One ePaper application
- **Session-based routing**: Tenant context in $_SESSION
- **Database per tenant**: Complete data isolation
- **Path-based URLs**: aumverse.local/tenant_name/

### Benefits:
✅ **Easy maintenance**: Update one codebase, all tenants get it  
✅ **Complete isolation**: Database + files per tenant  
✅ **Scalable**: Add unlimited tenants  
✅ **Efficient**: No file duplication  
✅ **Secure**: Session-based isolation  

---

**This is a true multi-tenant SaaS architecture!** 🚀

Every tenant gets their own isolated environment while sharing the same application code.
