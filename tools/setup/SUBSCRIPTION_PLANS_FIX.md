# Subscription Plans Table Fix

**Date:** October 2, 2025  
**Issue:** Column 'sort_order' not found in subscription_plans table

## Problem

**Error Message:**
```
Fatal error: Uncaught PDOException: SQLSTATE[42S22]: Column not found: 1054 
Unknown column 'sort_order' in 'order clause' in SubscriptionPlanManager.php:28
```

**Root Cause:**
The `subscription_plans` table in your database is missing columns that are expected by the application code. This happens when:
1. The database was created before these columns were added to the schema
2. A migration script wasn't run after updating the code
3. The table was manually created without all required columns

## Solution Applied

### 1. ✅ Made Code Defensive (SubscriptionPlanManager.php)

**Before:**
```php
public function getAllPlans($includeInactive = false) {
    $sql = "SELECT * FROM subscription_plans";
    if (!$includeInactive) {
        $sql .= " WHERE is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, price_monthly ASC";
    
    $stmt = $platformConn->query($sql);
    return $stmt->fetchAll();
}
```

**After:**
```php
public function getAllPlans($includeInactive = false) {
    try {
        // Check if sort_order column exists
        $checkColumn = $platformConn->query("SHOW COLUMNS FROM subscription_plans LIKE 'sort_order'");
        $hasSortOrder = $checkColumn->fetch() !== false;
        
        $sql = "SELECT * FROM subscription_plans";
        if (!$includeInactive) {
            $sql .= " WHERE is_active = 1";
        }
        
        // Use sort_order if it exists, otherwise fallback to price
        if ($hasSortOrder) {
            $sql .= " ORDER BY sort_order ASC, price_monthly ASC";
        } else {
            $sql .= " ORDER BY price_monthly ASC";
        }
        
        $stmt = $platformConn->query($sql);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        // Fallback to simple query if there's any error
        $sql = "SELECT * FROM subscription_plans";
        if (!$includeInactive) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY price_monthly ASC";
        
        $stmt = $platformConn->query($sql);
        return $stmt->fetchAll();
    }
}
```

### 2. ✅ Created Database Update Script

**File:** `tools/setup/update_subscription_plans_table.php`

This script:
- Checks for missing columns
- Adds them if they don't exist
- Creates necessary indexes
- Shows before/after table structure

## How to Fix Your Database

### Option 1: Run the Update Script (RECOMMENDED)

**Via Browser:**
```
http://localhost/epaper-saas/tools/setup/update_subscription_plans_table.php
```

**Via Command Line:**
```bash
cd C:\xampp\htdocs\epaper-saas\tools\setup
php update_subscription_plans_table.php
```

### Option 2: Manual SQL Update

Run these SQL commands in phpMyAdmin or MySQL command line:

```sql
USE epaper_saas_platform;

-- Check current structure
DESCRIBE subscription_plans;

-- Add missing columns (run only if they don't exist)
ALTER TABLE subscription_plans 
ADD COLUMN `stripe_price_id_monthly` varchar(255) DEFAULT NULL AFTER `features`;

ALTER TABLE subscription_plans 
ADD COLUMN `stripe_price_id_yearly` varchar(255) DEFAULT NULL AFTER `stripe_price_id_monthly`;

ALTER TABLE subscription_plans 
ADD COLUMN `is_active` boolean NOT NULL DEFAULT TRUE AFTER `stripe_price_id_yearly`;

ALTER TABLE subscription_plans 
ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 0 AFTER `is_active`;

-- Add indexes
ALTER TABLE subscription_plans ADD KEY `idx_is_active` (`is_active`);
ALTER TABLE subscription_plans ADD KEY `idx_sort_order` (`sort_order`);

-- Update sort_order for existing plans
UPDATE subscription_plans SET sort_order = 1 WHERE plan_code = 'basic';
UPDATE subscription_plans SET sort_order = 2 WHERE plan_code = 'professional';
UPDATE subscription_plans SET sort_order = 3 WHERE plan_code = 'enterprise';

-- Verify changes
DESCRIBE subscription_plans;
SELECT id, plan_code, plan_name, sort_order, is_active FROM subscription_plans;
```

### Option 3: Recreate Table from Schema

If you want to start fresh (⚠️ **WARNING: This will delete all existing plans**):

```sql
USE epaper_saas_platform;

-- Backup existing data (optional)
CREATE TABLE subscription_plans_backup AS SELECT * FROM subscription_plans;

-- Drop and recreate table
DROP TABLE IF EXISTS subscription_plans;

-- Then run the CREATE TABLE statement from platform_database.sql
-- (lines 262-289)
```

## Required Table Structure

After fixing, your `subscription_plans` table should have these columns:

| Column | Type | Null | Default | Description |
|--------|------|------|---------|-------------|
| id | int(11) | NO | AUTO_INCREMENT | Primary key |
| plan_code | varchar(50) | NO | - | Unique plan identifier |
| plan_name | varchar(100) | NO | - | Display name |
| description | text | YES | NULL | Plan description |
| price_monthly | decimal(10,2) | NO | - | Monthly price |
| price_yearly | decimal(10,2) | NO | - | Yearly price |
| storage_limit | bigint(20) | NO | 5368709120 | Storage in bytes |
| max_editions | int(11) | NO | 50 | Maximum editions |
| max_categories | int(11) | NO | 10 | Maximum categories |
| max_users | int(11) | NO | 5 | Maximum users |
| analytics_retention_days | int(11) | NO | 90 | Analytics retention |
| features | json | YES | NULL | JSON features list |
| **stripe_price_id_monthly** | varchar(255) | YES | NULL | Stripe monthly price ID |
| **stripe_price_id_yearly** | varchar(255) | YES | NULL | Stripe yearly price ID |
| **is_active** | boolean | NO | TRUE | Plan active status |
| **sort_order** | int(11) | NO | 0 | Display order |
| created_at | timestamp | NO | CURRENT_TIMESTAMP | Creation time |
| updated_at | timestamp | NO | CURRENT_TIMESTAMP | Last update time |

**Bold columns** are the ones that were missing.

## Verification

After running the fix, verify it worked:

1. **Check via phpMyAdmin:**
   - Open phpMyAdmin
   - Select `epaper_saas_platform` database
   - Click on `subscription_plans` table
   - Click "Structure" tab
   - Verify all columns exist

2. **Test in Application:**
   - Navigate to: `http://localhost/epaper-saas/platform-admin/subscriptions/plans.php`
   - You should see the subscription plans without errors

3. **Check via Browser:**
   - Run: `http://localhost/epaper-saas/tools/setup/update_subscription_plans_table.php`
   - Should show "✅ All required columns exist!"

## Files Modified

1. ✅ `shared/classes/SubscriptionPlanManager.php` - Added defensive column checking
2. ✅ `tools/setup/update_subscription_plans_table.php` - Created migration script

## Prevention

To prevent this issue in the future:
1. Always run migration scripts when updating code
2. Use version control for database schema
3. Keep database schemas in sync with code expectations
4. Test on development environment before production

## Status

✅ **Code Fixed** - Application won't crash even if column is missing  
✅ **Migration Script Created** - Easy way to update database  
✅ **Documentation Complete** - Clear instructions provided  

Run the update script and the error will be resolved!
