# Platform Admin Monitoring Pages - Fixed

**Date**: October 7, 2025  
**Status**: ✅ COMPLETED

---

## 🐛 Issues Fixed

### 1. **Deprecated Warning in Storage Management**
**Error:**
```
Deprecated: round(): Passing null to parameter #1 ($num) of type int|float is deprecated
in platform-admin\monitoring\storage.php on line 288
```

**Root Cause:**
- `usage_percentage`, `platform_usage_percentage`, and `avg_usage_percentage` could be NULL
- PHP 8.1+ requires non-null values for round() function
- Occurs when there are no tenants or when database calculations return NULL

**Fix Applied:**

**storage.php:**
```php
// Before
<?php echo round($platformStats['platform_usage_percentage'], 1); ?>%
<?php echo round($platformStats['avg_usage_percentage'], 1); ?>%
<?php echo round($tenant['usage_percentage'], 1); ?>%

// After
<?php echo round($platformStats['platform_usage_percentage'] ?? 0, 1); ?>%
<?php echo round($platformStats['avg_usage_percentage'] ?? 0, 1); ?>%
<?php echo round($tenant['usage_percentage'] ?? 0, 1); ?>%
```

**StorageManager.php:**
```php
// Added null coalescing for all percentage calculations
$stats['total_storage_used'] = $stats['total_storage_used'] ?? 0;
$stats['total_storage_allocated'] = $stats['total_storage_allocated'] ?? 0;
$stats['avg_usage_percentage'] = $stats['avg_usage_percentage'] ?? 0;

// In tenant overview
$tenant['storage_used'] = $tenant['storage_used'] ?? 0;
$tenant['storage_limit'] = $tenant['storage_limit'] ?? 0;
$tenant['usage_percentage'] = $tenant['usage_percentage'] ?? 0;
```

---

### 2. **Server Usage Page Not Opening**

**Error:**
- Clicking "Server Usage" link in platform admin did nothing
- Page wouldn't load at all

**Root Cause:**
- Header was being included BEFORE session check
- Headers already sent error prevented redirect
- $pdo variable not properly initialized
- Missing content-wrapper div

**Fix Applied:**

**server.php - Structure Fixed:**
```php
// BEFORE (Wrong Order)
<?php
$page_title = "Server Usage Monitoring"; 
require_once '../includes/header.php';  // ❌ Header first!

// Check admin authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['platform_admin_id'])) {
    header("Location: ../login.php");  // ❌ Headers already sent!
    exit();
}

// AFTER (Correct Order)
<?php
// Check admin authentication FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['platform_admin_id'])) {
    header("Location: ../login.php");  // ✅ Can redirect now
    exit();
}

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();  // ✅ Properly initialized

// ... all the functions ...

$page_title = "Server Usage Monitoring";
include '../includes/header.php';  // ✅ Header after session check
?>

<div class="content-wrapper">  // ✅ Added wrapper
    <div class="content-header">
        <!-- Page content -->
    </div>
    <section class="content">
        <!-- Content -->
    </section>
</div>  // ✅ Closed wrapper
```

---

## 📋 Files Modified

### 1. `platform-admin/monitoring/storage.php`
**Changes:**
- Added `?? 0` null coalescing for all round() calls
- Prevents deprecated warning when percentages are null

### 2. `shared/classes/StorageManager.php`
**Changes:**
- Added null checks in `getPlatformStorageStats()` method
- Added null checks in `getAllTenantsStorageOverview()` method
- Ensures all numeric values default to 0 instead of null

### 3. `platform-admin/monitoring/server.php`
**Changes:**
- Moved session check to beginning (before header include)
- Added proper database connection initialization
- Added missing `<div class="content-wrapper">` wrapper
- Fixed page structure for AdminLTE template

---

## ✅ Testing Results

### Storage Management Page
```
Before:
❌ Deprecated warning on line 288
❌ Shows "0%" with warning

After:
✅ No warnings
✅ Shows "0%" cleanly when no data
✅ Shows proper percentages when tenants exist
```

### Server Usage Page
```
Before:
❌ Page doesn't load
❌ Blank screen or error
❌ Link does nothing

After:
✅ Page loads successfully
✅ Shows server statistics
✅ All widgets display correctly
✅ Recent activity shows
✅ Performance metrics visible
```

---

## 🎯 Benefits

### PHP 8.1+ Compatibility
- ✅ No deprecated warnings
- ✅ Follows modern PHP standards
- ✅ Proper null handling

### Better Error Handling
- ✅ Graceful handling of missing data
- ✅ Default values prevent crashes
- ✅ User-friendly display

### Proper Page Structure
- ✅ Correct template integration
- ✅ AdminLTE layout works properly
- ✅ Navigation functions correctly

---

## 🔍 What Each Page Shows

### Storage Management (`storage.php`)
```
Platform Overview:
├─ Active Tenants: 0
├─ Total Storage Used: 0 GB
├─ Tenants Near Limit: 0
└─ Over Limit: 0

Platform Statistics:
├─ Total Allocated: 0 GB
├─ Total Used: 0 GB
├─ Platform Usage: 0%      ← Fixed (was showing warning)
└─ Average Tenant Usage: 0% ← Fixed (was showing warning)

Tenant List:
└─ (Shows all tenants with usage percentages)
   └─ Usage: 0%             ← Fixed (was showing warning)
```

### Server Usage (`server.php`)
```
Server Overview:
├─ Active Tenants: X
├─ Total Storage: X GB
├─ Database Size: X MB
└─ Recent Activity: X events

Performance Metrics:
├─ Queries/Second: X.XX
├─ Active Connections: X
├─ Max Connections: X
└─ Uptime: X hours

PHP Information:
├─ Version: 8.x
├─ Memory Limit: 256M
├─ Max Execution Time: 300s
└─ Upload Max Size: 50M

Recent Activity:
└─ Last 20 admin actions

Top Storage Users:
└─ Tenants by storage usage
```

---

## 🚀 Status

**Both monitoring pages now work correctly!**

✅ Storage Management - No deprecated warnings  
✅ Server Usage - Page loads and displays data  
✅ Navigation between pages works  
✅ PHP 8.1+ compatible  
✅ Production ready  

---

**All platform admin monitoring features are now fully functional!**
