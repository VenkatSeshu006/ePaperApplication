# Customer List Actions - Testing Guide

## Overview
Updated customer list page (index.php) with improved Cancel Subscription and Delete Tenant functionality.

## Changes Made

### 1. Action Buttons (Lines ~508-530)
**Replaced:**
- Old: Simple suspend/delete buttons with POST forms
- New: Cancel Subscription + Delete Tenant + Reactivate buttons with AJAX

**New Button Structure:**
```html
<!-- Active Customers -->
- View (Blue) - View details
- Cancel (Orange/Warning) - Cancel subscription
- Delete (Red/Danger) - Permanently delete

<!-- Suspended/Cancelled Customers -->
- View (Blue) - View details  
- Reactivate (Green/Success) - Restore access
- Delete (Red/Danger) - Permanently delete
```

### 2. Modals Replaced (Lines ~577-680)

**Removed Old Modals:**
- Suspend Modal (with POST form)
- Old Delete Modal (soft delete only)
- Old Reactivate Modal (with POST form)

**Added New Modals:**

**a) Cancel Subscription Modal (`#cancelSubscriptionModal`)**
- Two cancellation options:
  - Immediate: Suspend access right away
  - End of Period: Continue until billing period ends
- Optional reason field for internal notes
- Uses AJAX to call `tenant_actions.php`

**b) Delete Tenant Modal (`#deleteTenantModal`)**
- Permanent deletion warning (red alert)
- Checkboxes to select what to delete:
  - ☑ Delete tenant database
  - ☑ Delete all uploaded files
- Text confirmation: Must type "DELETE" to enable button
- Uses AJAX to call `tenant_actions.php`

### 3. JavaScript Functions (Lines ~687-850)

**New Functions:**

```javascript
showCancelSubscriptionModal(tenantId, customerName)
  └─> Shows modal with cancel options
  
confirmCancelSubscription()
  └─> Sends AJAX request to cancel_subscription endpoint
  └─> Shows SweetAlert2 loading and success/error messages
  
showDeleteTenantModal(tenantId, customerName)
  └─> Shows deletion modal with DELETE confirmation
  
confirmDeleteTenant()
  └─> Shows double confirmation via SweetAlert2
  └─> Sends AJAX request to delete_tenant endpoint
  └─> Handles success/error with reload
  
reactivateTenantAjax(tenantId, customerName)
  └─> SweetAlert2 confirmation dialog
  └─> Sends AJAX to reactivate_tenant endpoint
```

**Input Validation:**
```javascript
$('#deleteConfirmText').on('input', function() {
    const confirmText = $(this).val().trim();
    $('#confirmDeleteBtn').prop('disabled', confirmText !== 'DELETE');
});
```
- Delete button stays disabled until user types exactly "DELETE"

### 4. Removed Old Code

**Deleted POST Handlers (Lines 1-130):**
- Old `suspendTenant()` function (soft suspend)
- Old `reactivateTenant()` function (basic reactivation)
- Old `deleteTenant()` function (only marked as cancelled)
- POST action processing switch statement

**Why Removed:**
- Now using `TenantManager` class methods via AJAX API
- More consistent with details.php implementation
- Better user experience (no page reload)
- Proper permanent deletion capability

## API Integration

All actions now use: `platform-admin/controllers/tenant_actions.php`

**Endpoints:**
1. `cancel_subscription` - Calls `TenantManager->cancelSubscription()`
2. `delete_tenant` - Calls `TenantManager->deleteTenant()`
3. `reactivate_tenant` - Calls `TenantManager->reactivateTenant()`

## Testing Steps

### Test Cancel Subscription
1. Go to platform-admin/customers/
2. Find an ACTIVE customer
3. Click orange "Cancel" button
4. Choose cancellation type:
   - Test "Immediate" option
   - Test "End of Period" option
5. Add optional reason
6. Click "Cancel Subscription"
7. **Verify:**
   - SweetAlert2 shows "Processing..."
   - Success message appears
   - Page reloads with updated status
   - Email sent to customer
   - Check database: subscriptions table updated

### Test Delete Tenant
1. Go to platform-admin/customers/
2. Find ANY customer (test with inactive one first!)
3. Click red "Delete" button
4. **Verify modal shows:**
   - Red warning banner
   - List of what will be deleted
   - Two checkboxes (checked by default)
   - Text input field
5. Type "DELETE" (must be exact)
6. **Verify:**
   - Delete button becomes enabled
7. Click "Permanently Delete"
8. **Verify:**
   - Second SweetAlert2 confirmation appears
9. Confirm deletion
10. **Verify:**
    - "Deleting..." loading message
    - Success message after completion
    - Page reloads, customer removed from list
    - Database dropped (if checked)
    - Files deleted (if checked)
    - Email sent to customer

### Test Reactivate
1. Find a SUSPENDED or CANCELLED customer
2. Click green "Reactivate" button
3. **Verify:**
   - SweetAlert2 confirmation dialog
4. Click "Yes, reactivate!"
5. **Verify:**
   - Processing message
   - Success notification
   - Page reloads with status = active
   - Subscriptions reactivated
   - Email sent

### Test Edge Cases

**Delete Button Validation:**
- Type "delete" (lowercase) → Button stays disabled ✓
- Type "DEL" → Button stays disabled ✓
- Type "DELETE " (with space) → Button stays disabled ✓
- Type "DELETE" exactly → Button enables ✓

**Cancel Type Selection:**
- Immediate: Check tenant status becomes 'suspended' immediately
- End of Period: Check subscription_ends_at is set correctly

**Error Handling:**
- Network error → SweetAlert2 error message
- Server error → Shows error from API
- Invalid tenant ID → Shows error message

## Differences from Details Page

**Similar:**
- Both use same API endpoints
- Both use SweetAlert2 for notifications
- Both have DELETE text confirmation
- Both show loading states

**Different:**
- List page: Buttons in table rows, vertical button group
- Details page: Buttons in "Dangerous Actions" collapsed card
- List page: Auto-refresh every 30 seconds
- Details page: No auto-refresh

## Browser Console Checks

Open browser console (F12) and verify:

**On Cancel:**
```
POST /platform-admin/controllers/tenant_actions.php
{action: "cancel_subscription", tenant_id: "1", immediate: true, reason: "..."}
Response: {success: true, message: "..."}
```

**On Delete:**
```
POST /platform-admin/controllers/tenant_actions.php
{action: "delete_tenant", tenant_id: "1", delete_database: true, delete_files: true}
Response: {success: true, message: "Tenant deleted successfully"}
```

**On Reactivate:**
```
POST /platform-admin/controllers/tenant_actions.php
{action: "reactivate_tenant", tenant_id: "1"}
Response: {success: true, message: "..."}
```

## Known Issues & Limitations

1. **Auto-refresh:** Page reloads every 30 seconds
   - May interrupt if modals are open
   - Code checks for `.modal.show` to prevent this

2. **No Undo:** Permanent deletion cannot be reversed
   - Make sure customers are backed up
   - Consider testing on development environment first

3. **Email Dependency:** Requires EmailService configured
   - If email fails, action still completes
   - Check logs for email errors

## Files Modified

1. `platform-admin/customers/index.php` (857 lines)
   - Removed: Old POST handlers (130 lines)
   - Removed: Old modals (3 modals)
   - Added: New cancel/delete modals (2 modals)
   - Updated: Action buttons HTML
   - Updated: JavaScript functions (AJAX-based)

## Dependencies

**Required:**
- jQuery (already loaded via AdminLTE)
- Bootstrap 4 modals (already loaded)
- SweetAlert2 (already in header.php and footer.php)
- tenant_actions.php API controller (already exists)
- TenantManager class (already exists)

**No new dependencies added!** ✓

## Rollback Instructions

If issues occur, restore from git:
```bash
cd c:\xampp\htdocs\epaper-saas
git checkout platform-admin/customers/index.php
```

Or manually restore:
- Add back POST handlers at top
- Add back helper functions (suspendTenant, deleteTenant, reactivateTenant)
- Replace modals with old POST form versions
- Replace JavaScript functions with simple modal show functions

## Production Checklist

Before deploying:
- [ ] Test all three actions (cancel, delete, reactivate)
- [ ] Verify emails are sent correctly
- [ ] Test DELETE text confirmation
- [ ] Test both cancel types (immediate vs end of period)
- [ ] Check database changes after each action
- [ ] Verify file deletion works
- [ ] Test with actual customer data (on staging first!)
- [ ] Check browser console for errors
- [ ] Test on different browsers (Chrome, Firefox, Edge)
- [ ] Verify admin permissions work correctly

## Security Notes

**Cancel Subscription:**
- Checks admin session
- Validates tenant_id exists
- Logs action in audit table

**Delete Tenant:**
- Double confirmation required (modal + SweetAlert2)
- Must type "DELETE" exactly
- Irreversible action
- Logged in audit trail
- Admin session required

**Reactivate:**
- Only works on suspended/cancelled tenants
- Checks subscription validity
- Restores only non-expired subscriptions
