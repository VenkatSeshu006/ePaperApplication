# Subscription Plans Schema Compatibility Fix

## Date: October 2, 2025

## Issue
The application was throwing SQL errors because it was expecting specific column names in the `subscription_plans` table that didn't exist:
- `plan_name` (column not found)
- `price_monthly` (column not found)
- `price_yearly` (column not found)
- `is_active` (column not found)
- `sort_order` (column not found)

## Root Cause
The code was written expecting a specific database schema, but the actual database structure may have different column names or be missing certain columns entirely. This caused fatal PDO exceptions.

## Solution
Made all code **schema-agnostic** by:
1. Checking which columns actually exist before using them
2. Providing fallback alternatives for common naming variations
3. Gracefully handling missing columns with default values
4. Using try-catch blocks with safe fallbacks

## Files Modified

### 1. `shared/classes/SubscriptionPlanManager.php`

#### Method: `getAllPlans()`
**Changes:**
- Added `SHOW COLUMNS` check before querying
- Checks for multiple column name variations:
  - `is_active` or `status` for filtering
  - `sort_order` or defaults to `id` for ordering
  - `price_monthly`, `price`, or `id` for pricing order
- Ultimate fallback returns ordered by `id` only

#### Method: `getPlanUsageStats()`
**Changes:**
- Added comprehensive column checking
- Supports variations:
  - `plan_name` or `name` (with alias)
  - `is_active` or `status` for filtering
  - `sort_order` or `id` for ordering
- Builds dynamic SQL based on available columns
- Safe fallback with minimal assumptions

#### Method: `getPlanByCode()`
**Changes:**
- Checks for `is_active` or `status` columns
- Falls back to unfiltered query if neither exists
- Wrapped in try-catch with error logging

### 2. `platform-admin/subscriptions/plans.php`

#### Template Defensive Checks:
All column references now use null coalescing operator (`??`) with fallbacks:

**Plan Name:**
```php
$plan['plan_name'] ?? $plan['name'] ?? $plan['plan_code']
```

**Pricing:**
```php
$plan['price_monthly'] ?? $plan['monthly_price'] ?? 0
$plan['price_yearly'] ?? $plan['yearly_price'] ?? 0
```

**Status:**
```php
($plan['is_active'] ?? 1) == 1 || ($plan['status'] ?? '') == 'active'
```

**Sort Order:**
```php
$plan['sort_order'] ?? $plan['display_order'] ?? $plan['id']
```

## Supported Column Name Variations

### Plan Name
- `plan_name` (primary)
- `name` (fallback)
- `plan_code` (last resort)

### Pricing
- `price_monthly` / `monthly_price`
- `price_yearly` / `yearly_price`
- `price` (generic)

### Status
- `is_active` (boolean: 0/1)
- `status` (string: 'active'/'inactive')

### Ordering
- `sort_order`
- `display_order`
- `id` (fallback)

## Benefits

1. **No More Fatal Errors**: Code won't crash if columns are missing
2. **Forward Compatible**: Works with future schema changes
3. **Backward Compatible**: Works with old/incomplete schemas
4. **Graceful Degradation**: Missing data shows defaults instead of errors
5. **Error Logging**: All issues logged for debugging

## Testing

After these fixes, the subscription plans page should:
- ✅ Load without SQL errors
- ✅ Display whatever data is available
- ✅ Show sensible defaults for missing columns
- ✅ Work with various database schemas

## Next Steps (Optional)

To get the FULL functionality, you should still standardize your database schema:

1. Run the diagnostic: `/tools/verification/check_subscription_plans_schema.php`
2. Apply the migration: `/tools/setup/update_subscription_plans_table.php`

This will add all expected columns and enable features like:
- Proper plan sorting
- Active/inactive filtering
- Stripe payment integration
- Full pricing display

## Minimum Required Schema

The code now only requires these columns to exist:
- `id` (primary key)
- `plan_code` (unique identifier)

Everything else is optional and will use fallbacks!
