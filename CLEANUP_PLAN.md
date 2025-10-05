# 🧹 Project Cleanup Plan - October 5, 2025

## Files to Remove

### 1️⃣ **Platform Admin Test Files** (Safe to Remove)
- `platform-admin/customers/test-details.php` - Testing page we just created

### 2️⃣ **Tools Directory** (Keep structure, remove debug files)
- `tools/debug/debug-signup.php`
- `tools/debug/form-test.php`
- `tools/debug/signup-debug.php`
- `tools/debug/login-flow-test.html`
- `tools/fixes/quick_fix.php`
- `tools/verification/quick-test.php`
- `tools/verification/test-signup.php`
- `tools/verification/test_tenant_creation.php`
- `tools/verification/verify-urls.php`
- `tools/verification/verify_aumverse_urls.php`
- `tools/verification/verify_project.php`

### 3️⃣ **Tests Directory** (Keep for reference)
- ⚠️ KEEP: These may be useful for future testing
- `tests/test_phase5_customer_journey.php`
- `tests/test_schema_fix.php`
- `tests/test_transaction_fix.php`
- `tests/verify_all_paths.php`

### 4️⃣ **ePaper Template Files** (Keep - part of template)
- ✅ KEEP: `ePaper/admin/create_test_user.php` - Useful utility
- ✅ KEEP: `ePaper/public/area_popup_template.php` - Template file
- ✅ KEEP: `ePaper/public/popup_template.php` - Template file

### 5️⃣ **Tenant Files** (Cleanup needed)
- ⚠️ Review: Tenant directories may have copied template files
- Tenants should use shared ePaper files, not copies

### 6️⃣ **Archive Directory**
- Contains old documentation - can keep compressed

## Cleanup Actions

### Safe to Delete:
1. All `tools/debug/*` files
2. All `tools/verification/*` files
3. `tools/fixes/quick_fix.php`
4. `platform-admin/customers/test-details.php`
5. `tools/setup/cleanup-tenant.php`

### Keep:
1. `tests/*` - May be useful for future testing
2. `ePaper/*` template files
3. `tools/setup/` directory (but remove cleanup-tenant.php)
4. Documentation in `docs/`

## Expected Result:
- Root: Clean with only production files
- tools/: Empty subdirectories (can be used later)
- tests/: Keep for reference
- Reduced clutter by ~25 files
