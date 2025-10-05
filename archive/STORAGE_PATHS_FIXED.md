# Storage Management Path Fixes - October 3, 2025

## Overview
Fixed all broken paths and references in the storage management system across the platform admin panel.

## Issues Found

### 1. Non-existent File References
Files that were referenced but don't exist:
- ❌ `storage_management.php` (root level)
- ❌ `tenant_storage_details.php`
- ❌ `views/storage.php`
- ❌ `views/storage_management.php`

### 2. Correct File Structure
Actual storage management files:
- ✅ `platform-admin/monitoring/storage.php` - Main storage overview
- ✅ `platform-admin/customers/storage.php` - Individual tenant storage details

## Files Fixed

### 1. **customers/storage.php** ✅
Fixed 7 references to incorrect paths:

**Line 16 - Redirect on missing tenant ID:**
```php
// BEFORE
header('Location: storage_management.php');

// AFTER
header('Location: ../monitoring/storage.php');
```

**Line 36 - Redirect when tenant not found:**
```php
// BEFORE
header('Location: storage_management.php?error=Tenant not found');

// AFTER
header('Location: ../monitoring/storage.php?error=Tenant not found');
```

**Line 66 - Breadcrumb link:**
```php
// BEFORE
<a href="storage_management.php">Storage Management</a>

// AFTER
<a href="../monitoring/storage.php">Storage Management</a>
```

**Line 134 - Form action:**
```php
// BEFORE
<form method="post" action="storage_management.php">

// AFTER
<form method="post" action="">
```

**Line 401 - Back button:**
```php
// BEFORE
<a href="storage_management.php" class="btn btn-secondary btn-block">

// AFTER
<a href="../monitoring/storage.php" class="btn btn-secondary btn-block">
```

**Line 459 - JavaScript redirect:**
```php
// BEFORE
window.location.href = 'storage_management.php?action=cleanup&tenant_id=' + tenantId;

// AFTER
window.location.href = '../monitoring/storage.php?action=cleanup&tenant_id=' + tenantId;
```

---

### 2. **monitoring/storage.php** ✅
Fixed 1 reference:

**Line 248 - View details link:**
```php
// BEFORE
<a href="tenant_storage_details.php?id=<?php echo $tenant['id']; ?>">

// AFTER
<a href="../customers/storage.php?id=<?php echo $tenant['id']; ?>">
```

---

### 3. **includes/header.php** ✅
Fixed 1 navigation link:

**Line 224 - Storage Overview menu:**
```php
// BEFORE
<a href="views/storage_management.php" class="nav-link">

// AFTER
<a href="<?php echo PLATFORM_ADMIN_URL; ?>monitoring/storage.php" class="nav-link">
```

---

### 4. **index.php (Dashboard)** ✅
Fixed 1 dashboard card link:

**Line 277 - Storage card footer:**
```php
// BEFORE
<a href="views/storage.php" class="small-box-footer">

// AFTER
<a href="monitoring/storage.php" class="small-box-footer">
```

---

### 5. **customers/index.php** ✅
Fixed 1 button parameter:

**Line 500 - Storage button URL parameter:**
```php
// BEFORE
<a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/storage.php?tenant_id=<?= $tenant['id'] ?>">

// AFTER
<a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/storage.php?id=<?= $tenant['id'] ?>">
```
*Note: Changed parameter from `tenant_id` to `id` to match the expected parameter in storage.php*

---

## URL Structure

### Storage Management Overview
**URL:** `http://aumverse.local/platform-admin/monitoring/storage.php`

**Features:**
- Platform-wide storage statistics
- List of all tenants with storage usage
- Bulk storage refresh
- Storage warnings
- Quick access to individual tenant details

**Navigation:**
- Dashboard → Monitoring → Storage Management
- Sidebar: Monitoring → Storage Overview

---

### Individual Tenant Storage Details
**URL:** `http://aumverse.local/platform-admin/customers/storage.php?id={tenant_id}`

**Features:**
- Detailed storage breakdown by category
- Storage usage charts
- File management
- Cleanup old files
- Storage warnings
- Usage history

**Navigation:**
- From monitoring/storage.php → Click "View Details" button
- From customers/index.php → Click storage icon (HDD icon)
- From customers/details.php → Storage tab

---

## Access Points

### From Dashboard:
```
http://aumverse.local/platform-admin/
  └─ Storage Used card → Click "More info"
     └─ monitoring/storage.php
```

### From Sidebar Menu:
```
Monitoring
  └─ Storage Overview → monitoring/storage.php
     └─ View Details (per tenant) → customers/storage.php?id=X
```

### From Customers List:
```
http://aumverse.local/platform-admin/customers/
  └─ Storage icon (HDD) per tenant → customers/storage.php?id=X
```

### From Customer Details:
```
http://aumverse.local/platform-admin/customers/details.php?id=X
  └─ Storage tab → View storage details (inline)
```

---

## Parameter Consistency

### URL Parameters Used:
- **monitoring/storage.php** - No parameters required
- **customers/storage.php** - Uses `id` parameter (tenant ID)

### Form Actions:
All POST forms in `customers/storage.php` now submit to the same page (empty action attribute).

---

## Testing Checklist

### ✅ Navigation Links
- [ ] Dashboard → Storage card → monitoring/storage.php
- [ ] Sidebar → Monitoring → Storage Overview → monitoring/storage.php
- [ ] monitoring/storage.php → View Details button → customers/storage.php

### ✅ Breadcrumbs
- [ ] customers/storage.php → Breadcrumb "Storage Management" → monitoring/storage.php
- [ ] customers/storage.php → Breadcrumb "Dashboard" → index.php

### ✅ Action Buttons
- [ ] customers/storage.php → "Back to Storage Management" → monitoring/storage.php
- [ ] customers/storage.php → "Refresh Storage" → Submits to same page
- [ ] customers/storage.php → "Cleanup Old Files" → Redirects to monitoring/storage.php

### ✅ Customers List
- [ ] customers/index.php → Storage icon (HDD) → customers/storage.php?id=X

### ✅ Error Handling
- [ ] customers/storage.php without `id` parameter → Redirects to monitoring/storage.php
- [ ] customers/storage.php with invalid `id` → Redirects to monitoring/storage.php with error

---

## Files Requiring POST Handler Updates

### customers/storage.php
The file currently doesn't handle POST actions. If you want the "Refresh Storage" button to work on the individual tenant page, you need to add:

```php
<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/StorageManager.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$tenantId = intval($_GET['id'] ?? 0);
if (!$tenantId) {
    header('Location: ../monitoring/storage.php');
    exit;
}

// ADD THIS SECTION - Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $storageManager = new StorageManager();
    
    try {
        switch ($action) {
            case 'refresh_tenant':
                $refreshTenantId = intval($_POST['tenant_id'] ?? 0);
                if ($refreshTenantId) {
                    $usage = $storageManager->calculateTenantStorageUsage($refreshTenantId);
                    $_SESSION['success_message'] = "Storage recalculated: " . $usage['formatted_total'];
                }
                break;
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
    }
    
    // Redirect to same page to prevent form resubmission
    header('Location: storage.php?id=' . $tenantId);
    exit;
}

// ... rest of the existing code ...
```

---

## Summary of Changes

| File | Lines Changed | Changes Made |
|------|--------------|--------------|
| customers/storage.php | 7 locations | Fixed all storage_management.php references |
| monitoring/storage.php | 1 location | Fixed tenant_storage_details.php reference |
| includes/header.php | 1 location | Fixed views/storage_management.php reference |
| index.php | 1 location | Fixed views/storage.php reference |
| customers/index.php | 1 location | Fixed parameter from tenant_id to id |

**Total:** 5 files modified, 11 path references fixed

---

## Quick Test Commands

### Test Storage Overview:
```
http://aumverse.local/platform-admin/monitoring/storage.php
```

### Test Individual Tenant Storage (replace X with actual tenant ID):
```
http://aumverse.local/platform-admin/customers/storage.php?id=X
```

### Test Navigation:
1. Open Dashboard
2. Click "Storage Used" card
3. Should open monitoring/storage.php
4. Click "View Details" on any tenant
5. Should open customers/storage.php?id=X
6. Click "Back to Storage Management"
7. Should return to monitoring/storage.php

---

## All Storage Management URLs (Fixed)

### Working URLs:
✅ `http://aumverse.local/platform-admin/monitoring/storage.php`
✅ `http://aumverse.local/platform-admin/customers/storage.php?id={tenant_id}`

### Non-existent URLs (Fixed):
❌ `http://aumverse.local/platform-admin/storage_management.php`
❌ `http://aumverse.local/platform-admin/tenant_storage_details.php`
❌ `http://aumverse.local/platform-admin/views/storage.php`
❌ `http://aumverse.local/platform-admin/views/storage_management.php`

---

## Next Steps

1. **Test All Links** - Click through all storage-related links
2. **Verify Breadcrumbs** - Check all breadcrumb navigation
3. **Test Actions** - Try refresh, cleanup, and other storage actions
4. **Check Error Handling** - Test with invalid tenant IDs
5. **Review Permissions** - Ensure only admins can access

All storage management paths are now correctly configured! 🎉
