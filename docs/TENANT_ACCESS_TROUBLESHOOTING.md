# 🔧 Tenant Access Troubleshooting Guide

## Problem: Cannot access tenant at http://aumverse.local/amrutha/

---

## Quick Test

Open this in your browser:
```
http://aumverse.local/test_tenant_access.php
```

This will show you:
- ✅ All active tenants with test links
- ✅ System status checks
- ✅ Troubleshooting instructions

---

## Common Issues & Solutions

### Issue 1: 404 Not Found Error

**Symptoms:**
- Visiting `http://aumverse.local/amrutha/` shows 404
- Page says "Not Found" or "The requested URL was not found"

**Cause:** mod_rewrite is disabled or .htaccess is not working

**Solution:**

#### Step 1: Enable mod_rewrite in Apache

1. Open file: `C:\xampp\apache\conf\httpd.conf`

2. Find this line (around line 139):
   ```apache
   #LoadModule rewrite_module modules/mod_rewrite.so
   ```

3. Remove the `#` to uncomment it:
   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```

4. Save the file

#### Step 2: Enable AllowOverride

1. In the same `httpd.conf` file, find your DocumentRoot section (around line 240):
   ```apache
   <Directory "C:/xampp/htdocs">
       Options Indexes FollowSymLinks Includes ExecCGI
       AllowOverride None
       Require all granted
   </Directory>
   ```

2. Change `AllowOverride None` to `AllowOverride All`:
   ```apache
   <Directory "C:/xampp/htdocs">
       Options Indexes FollowSymLinks Includes ExecCGI
       AllowOverride All
       Require all granted
   </Directory>
   ```

3. Save the file

#### Step 3: Restart Apache

1. Open XAMPP Control Panel
2. Stop Apache
3. Start Apache
4. Try accessing tenant again

---

### Issue 2: Tenant Not Found Error

**Symptoms:**
- Page loads but says "Tenant 'amrutha' not found"
- You see a custom 404 page

**Cause:** Tenant doesn't exist in database or wrong identifier used

**Solution:**

1. **Check tenant exists:**
   ```
   http://aumverse.local/check_tenant.php
   ```
   
2. **Verify subdomain identifier:**
   - Company name: "Amrutha News Paper"
   - Subdomain: "amrutha" ← Use this in URL
   - NOT: "amrutha-news-paper" or "Amrutha News Paper"

3. **Use correct URL format:**
   ```
   ✅ http://aumverse.local/amrutha/
   ❌ http://aumverse.local/amrutha-news-paper/
   ❌ http://aumverse.local/Amrutha/  (case matters!)
   ```

4. **Check tenant status:**
   ```sql
   SELECT subdomain, status FROM tenants WHERE company_name LIKE '%Amrutha%';
   ```
   Status must be 'active'

---

### Issue 3: Database Connection Error

**Symptoms:**
- Page loads but shows "Database connection failed"
- White screen or PHP errors

**Cause:** Tenant database doesn't exist

**Solution:**

1. **Check tenant database exists:**
   ```
   http://aumverse.local/check_tenant.php
   ```
   Should show: "Database: EXISTS (epaper_tenant_16)"

2. **If database is missing:**
   - Tenant was created but database setup failed
   - You may need to recreate the tenant
   - Or manually create the database and import schema

3. **Verify database name:**
   ```sql
   SHOW DATABASES LIKE 'epaper_tenant_%';
   ```

---

### Issue 4: Blank Page or PHP Errors

**Symptoms:**
- Blank white page
- PHP errors visible on screen

**Cause:** File paths or configuration issues

**Solution:**

1. **Check error log:**
   ```
   C:\xampp\apache\logs\error.log
   ```

2. **Verify ePaper files exist:**
   ```
   http://aumverse.local/check_tenant.php
   ```
   Should show:
   - Public index.php: EXISTS
   - Admin index.php: EXISTS
   - Config.php: EXISTS

3. **Enable error display temporarily:**
   In `index.php`, error reporting is already enabled in development mode.

4. **Check file permissions:**
   - Make sure XAMPP can read all files in `C:\xampp\htdocs\epaper-saas\`

---

## Testing Steps

### 1. Test Platform Homepage
```
http://aumverse.local/
```
**Expected:** Platform landing page loads

### 2. Test Routing Debug
```
http://aumverse.local/test_routing_debug.php
```
**Expected:** Shows routing information

### 3. Test Tenant Public (with debug)
```
http://aumverse.local/amrutha/?debug=1
```
**Expected:** Shows routing debug info before loading tenant

### 4. Test Tenant Public (normal)
```
http://aumverse.local/amrutha/
```
**Expected:** Tenant ePaper public site loads

### 5. Test Tenant Admin
```
http://aumverse.local/amrutha/admin/
```
**Expected:** Tenant admin login page loads

---

## Verification Checklist

Use this checklist to verify everything is configured correctly:

- [ ] Apache is running in XAMPP
- [ ] mod_rewrite is enabled in httpd.conf
- [ ] AllowOverride is set to "All" in httpd.conf
- [ ] Apache has been restarted after config changes
- [ ] .htaccess file exists in C:\xampp\htdocs\epaper-saas\
- [ ] Tenant exists in database (check with check_tenant.php)
- [ ] Tenant status is 'active'
- [ ] Tenant database exists (epaper_tenant_16)
- [ ] ePaper files exist (public/index.php, admin/index.php)
- [ ] Using correct subdomain identifier in URL
- [ ] No typos in URL (case-sensitive!)

---

## URL Format Reference

### ✅ Correct URLs
```
http://aumverse.local/                      ← Platform home
http://aumverse.local/platform-admin/       ← Platform admin
http://aumverse.local/amrutha/              ← Tenant public
http://aumverse.local/amrutha/admin/        ← Tenant admin
```

### ❌ Incorrect URLs
```
http://amrutha.aumverse.local/              ← Old subdomain format
http://aumverse.local/amrutha-news-paper/   ← Wrong identifier
http://aumverse.local/Amrutha/              ← Wrong case
http://aumverse.local/amrutha               ← Missing trailing slash (might work but not recommended)
```

---

## Quick Fixes

### If nothing works:

1. **Restart everything:**
   ```
   - Stop Apache in XAMPP
   - Stop MySQL in XAMPP
   - Close XAMPP Control Panel
   - Open XAMPP Control Panel as Administrator
   - Start MySQL
   - Start Apache
   ```

2. **Clear browser cache:**
   - Press `Ctrl + Shift + Delete`
   - Clear cached images and files
   - Or try in Incognito/Private mode

3. **Check Apache error log:**
   ```
   C:\xampp\apache\logs\error.log
   ```
   Look for recent errors

4. **Verify tenant in database:**
   ```sql
   SELECT id, company_name, subdomain, status 
   FROM tenants 
   WHERE subdomain = 'amrutha';
   ```

---

## Still Having Issues?

If you've tried everything above and it still doesn't work:

1. **Run all test scripts:**
   - http://aumverse.local/check_tenant.php
   - http://aumverse.local/check_apache.php
   - http://aumverse.local/test_routing_debug.php
   - http://aumpp.local/test_tenant_access.php

2. **Check these files exist:**
   ```
   C:\xampp\htdocs\epaper-saas\.htaccess
   C:\xampp\htdocs\epaper-saas\index.php
   C:\xampp\htdocs\epaper-saas\ePaper\public\index.php
   C:\xampp\htdocs\epaper-saas\ePaper\admin\index.php
   C:\xampp\htdocs\epaper-saas\ePaper\config.php
   ```

3. **Verify Apache configuration:**
   ```
   Open: http://localhost/dashboard/
   Check: Apache is running and shows version info
   ```

4. **Test with simple rewrite:**
   Create a test file `C:\xampp\htdocs\epaper-saas\test-rewrite.php`:
   ```php
   <?php
   echo "Rewrite is working!";
   ```
   
   Then visit: `http://aumverse.local/test-rewrite`
   (without .php extension)
   
   If this shows "Rewrite is working!", then mod_rewrite is enabled.

---

**Last Updated:** October 7, 2025
**Status:** Comprehensive troubleshooting guide ready
