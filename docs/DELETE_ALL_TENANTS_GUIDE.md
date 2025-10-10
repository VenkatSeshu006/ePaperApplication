# 🗑️ Delete All Tenants - Documentation

**Created:** October 7, 2025  
**Script:** `delete_all_tenants.php`  
**Purpose:** Bulk deletion of all tenants from the ePaper SaaS platform

---

## ⚠️ WARNING

**THIS SCRIPT PERFORMS IRREVERSIBLE DELETIONS!**

This script will permanently delete:
- ✅ All tenant databases (`epaper_tenant_*`)
- ✅ All tenant files and uploads (in `tenants/` directory)
- ✅ All tenant records from platform database
- ✅ All subscriptions, invoices, and payment records
- ✅ All related data (cascading foreign key deletions)

**THERE IS NO UNDO OPTION!**

---

## 📋 What Gets Deleted

### For Each Tenant:

1. **Database Layer**
   - Drops `epaper_tenant_{ID}` database completely
   - All tables, data, and relationships inside

2. **File System**
   - `tenants/{subdomain}/` directory and all contents
   - All uploads (editions, categories, clips, etc.)
   - Configuration files

3. **Platform Database Records**
   - Tenant record from `tenants` table
   - Related subscriptions (CASCADE)
   - Related invoices (CASCADE)
   - Related payments (CASCADE)
   - Related webhook logs (CASCADE)
   - Audit logs are kept for compliance

---

## 🚀 How to Use

### Method 1: Browser Access

1. Navigate to: `http://aumverse.local/delete_all_tenants.php`
2. Review the list of tenants that will be deleted
3. Click the deletion button
4. Confirm by typing "DELETE" in the prompt
5. Wait for the deletion process to complete (do NOT close the browser)

### Method 2: Command Line (CLI)

```bash
cd c:\xampp\htdocs\epaper-saas
php delete_all_tenants.php
```

**Note:** CLI mode will require manual confirmation prompts.

---

## 🔍 Script Features

### Safety Features

1. **Double Confirmation Required**
   - Initial confirmation screen showing all tenants
   - JavaScript prompt requiring typing "DELETE"
   - URL parameter confirmation (`?confirm=yes`)

2. **Detailed Logging**
   - Real-time progress output
   - Success/failure tracking per tenant
   - Error details for debugging
   - Summary statistics at the end

3. **Audit Trail**
   - Each deletion logged to `audit_logs` table
   - Includes timestamp, admin ID, and tenant details
   - Preserved even after tenant deletion

### Process Flow

```
1. Load Script
   ↓
2. Fetch All Tenants from Database
   ↓
3. Display Confirmation Screen
   ├─ Show tenant count
   ├─ List all tenants
   └─ Require user confirmation
   ↓
4. User Confirms (types "DELETE")
   ↓
5. For Each Tenant:
   ├─ Drop tenant database
   ├─ Delete tenant files
   ├─ Delete platform records (CASCADE)
   ├─ Create audit log
   └─ Send deletion notification email (optional)
   ↓
6. Display Summary
   ├─ Total processed
   ├─ Success count
   ├─ Failure count
   └─ Error details
```

---

## 📊 Output Example

### Confirmation Screen
```
⚠️ DANGER: Irreversible Action

This action will PERMANENTLY DELETE all tenants including:
• All tenant databases (epaper_tenant_*)
• All tenant files and uploads
• All subscriptions, invoices, and payment records
• All tenant-related data from the platform

THIS CANNOT BE UNDONE!

┌─────────────────────────────────────────────────────────────────┐
│ Total Tenants to Delete: 2                                      │
└─────────────────────────────────────────────────────────────────┘

Tenants that will be deleted:
┌────────────┬──────────────┬─────────────────────┬────────┬──────────┐
│ Subdomain  │ Company Name │ Admin Email         │ Status │ Created  │
├────────────┼──────────────┼─────────────────────┼────────┼──────────┤
│ demo215    │ Demo Company │ demo@example.com    │ ACTIVE │ Oct 5    │
│ amrutha    │ Amrutha News │ amrutha@example.com │ ACTIVE │ Oct 6    │
└────────────┴──────────────┴─────────────────────┴────────┴──────────┘
```

### Deletion Progress
```
=== STARTING MASS TENANT DELETION ===
➡️ [2025-10-07 10:15:23] Script started at: 2025-10-07 10:15:23
➡️ [2025-10-07 10:15:23] Found 2 tenants to delete

➡️ [2025-10-07 10:15:24] [1/2] Processing tenant: Demo Company (ID: 1, Subdomain: demo215)
✅ [2025-10-07 10:15:28] ✓ Successfully deleted tenant: Demo Company

➡️ [2025-10-07 10:15:29] [2/2] Processing tenant: Amrutha News (ID: 2, Subdomain: amrutha)
✅ [2025-10-07 10:15:33] ✓ Successfully deleted tenant: Amrutha News

=== DELETION SUMMARY ===
➡️ [2025-10-07 10:15:33] Total tenants processed: 2
✅ [2025-10-07 10:15:33] Successfully deleted: 2
➡️ [2025-10-07 10:15:33] Failed: 0

✅ [2025-10-07 10:15:33] 🎉 ALL TENANTS DELETED SUCCESSFULLY!

➡️ [2025-10-07 10:15:33] Script completed at: 2025-10-07 10:15:33
```

---

## ⚙️ Technical Details

### Script Configuration

- **Execution Time Limit:** 600 seconds (10 minutes)
- **Memory Limit:** 512MB
- **Delay Between Deletions:** 0.1 seconds
- **Output Buffering:** Real-time (flush after each message)

### Database Operations

```php
// For each tenant:
1. DROP DATABASE `epaper_tenant_{ID}`
2. DELETE FROM tenants WHERE id = {ID}
   └─ Cascades to: subscriptions, invoices, payments, webhook_logs
```

### File Operations

```php
// Recursive directory deletion
function recursiveDelete($directory) {
    // Deletes all files and subdirectories
    // Removes empty parent directory
}

// Applied to: TENANTS_PATH . $subdomain
// Example: c:\xampp\htdocs\epaper-saas\tenants\demo215\
```

---

## 🛡️ Error Handling

### Potential Errors & Solutions

| Error | Cause | Solution |
|-------|-------|----------|
| "Database connection failed" | MySQL not running | Start XAMPP MySQL service |
| "Failed to drop database" | Insufficient permissions | Grant DROP privilege to MySQL user |
| "Failed to delete files" | Directory in use | Close any programs accessing files |
| "Tenant not found" | Already deleted | Skip, continue with next tenant |
| "Transaction failed" | Database lock | Wait and retry |

### Error Recovery

The script continues processing remaining tenants even if one fails:
- Each tenant deletion is independent
- Errors are logged but don't stop execution
- Summary shows which tenants failed
- Can be re-run to clean up failed deletions

---

## 📝 Post-Deletion Checklist

After running this script:

- [ ] Verify tenants table is empty: `SELECT COUNT(*) FROM tenants;`
- [ ] Check for orphaned databases: `SHOW DATABASES LIKE 'epaper_tenant_%';`
- [ ] Verify tenants directory: `ls tenants/` (should only contain README.md)
- [ ] Check platform admin dashboard shows 0 tenants
- [ ] Review audit logs for deletion records
- [ ] Clean up any remaining tenant directories manually if needed

---

## 🔄 Cleanup Commands (Manual)

If script fails to delete everything, use these manual cleanup commands:

### Database Cleanup
```sql
-- List all tenant databases
SHOW DATABASES LIKE 'epaper_tenant_%';

-- Drop individual tenant database
DROP DATABASE IF EXISTS epaper_tenant_1;
DROP DATABASE IF EXISTS epaper_tenant_2;

-- Drop all tenant records
DELETE FROM tenants;

-- Verify cleanup
SELECT COUNT(*) FROM tenants;
SELECT COUNT(*) FROM subscriptions;
```

### File System Cleanup (PowerShell)
```powershell
# Navigate to project root
cd c:\xampp\htdocs\epaper-saas

# List tenant directories
Get-ChildItem tenants\ -Directory

# Delete all tenant directories (keep README.md)
Get-ChildItem tenants\ -Directory | Remove-Item -Recurse -Force

# Verify cleanup
Get-ChildItem tenants\
```

---

## 🎯 Use Cases

### When to Use This Script

1. **Development/Testing**
   - Reset platform to clean state
   - Remove test tenants before production
   - Clear dummy data

2. **Platform Maintenance**
   - Major version upgrade requiring fresh start
   - Database schema changes
   - Migration to new infrastructure

3. **Emergency Cleanup**
   - Corrupted tenant data
   - Security incident requiring data wipe
   - Platform decommissioning

### When NOT to Use

- ❌ For deleting individual tenants (use admin panel instead)
- ❌ For temporary tenant suspension (use cancel subscription)
- ❌ When backups haven't been made
- ❌ In production without approval

---

## 🔐 Security Considerations

### Access Control

- Script should be deleted after use in production
- No authentication required (physical/file access assumed)
- Consider adding IP whitelist or password protection
- Remove from public web directory

### Audit Trail

- All deletions logged to `audit_logs` table
- Logs include:
  - Timestamp
  - Admin ID (0 for script)
  - Tenant details (company, subdomain, email)
  - What was deleted (database, files)
  - IP address of executor

---

## 📞 Support

If you encounter issues:

1. Check error logs: `c:\xampp\htdocs\epaper-saas\logs\`
2. Review PHP error log: `c:\xampp\php\logs\php_error_log`
3. Check MySQL error log: `c:\xampp\mysql\data\mysql_error.log`
4. Verify file permissions on `tenants/` directory
5. Ensure MySQL user has DROP database privileges

---

## ✅ Success Criteria

Script is successful when:

- ✅ All tenant databases dropped
- ✅ All tenant directories deleted
- ✅ Platform database shows 0 tenants
- ✅ No errors in deletion summary
- ✅ Audit logs show all deletions
- ✅ Platform admin dashboard reflects changes

---

**Remember:** This script is a powerful administrative tool. Use with extreme caution and always maintain backups before execution.
