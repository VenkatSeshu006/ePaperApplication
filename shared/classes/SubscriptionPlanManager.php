<?php
/**
 * Subscription Plan Manager for ePaper SaaS Platform
 * Handles CRUD operations for subscription plans
 */

require_once __DIR__ . '/DatabaseManager.php';

class SubscriptionPlanManager {
    private $dbManager;
    
    public function __construct() {
        $this->dbManager = DatabaseManager::getInstance();
    }
    
    /**
     * Get all active subscription plans
     */
    public function getAllPlans($includeInactive = false) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            // Get all available columns to determine which ones exist
            $columnsStmt = $platformConn->query("SHOW COLUMNS FROM subscription_plans");
            $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
            
            $hasSortOrder = in_array('sort_order', $columns);
            $hasPriceMonthly = in_array('price_monthly', $columns);
            $hasPrice = in_array('price', $columns);
            $hasIsActive = in_array('is_active', $columns);
            $hasStatus = in_array('status', $columns);
            
            // Build the SELECT query
            $sql = "SELECT * FROM subscription_plans";
            
            // Build WHERE clause based on available columns
            if (!$includeInactive) {
                if ($hasIsActive) {
                    $sql .= " WHERE is_active = 1";
                } elseif ($hasStatus) {
                    $sql .= " WHERE status = 'active'";
                }
            }
            
            // Build ORDER BY clause based on available columns
            $orderBy = [];
            if ($hasSortOrder) {
                $orderBy[] = "sort_order ASC";
            }
            if ($hasPriceMonthly) {
                $orderBy[] = "price_monthly ASC";
            } elseif ($hasPrice) {
                $orderBy[] = "price ASC";
            } else {
                $orderBy[] = "id ASC"; // Fallback to ID if no price column exists
            }
            
            if (!empty($orderBy)) {
                $sql .= " ORDER BY " . implode(", ", $orderBy);
            }
            
            $stmt = $platformConn->query($sql);
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // Ultimate fallback - simplest possible query
            error_log("SubscriptionPlanManager::getAllPlans error: " . $e->getMessage());
            
            try {
                $sql = "SELECT * FROM subscription_plans ORDER BY id ASC";
                $stmt = $platformConn->query($sql);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                // If even that fails, return empty array
                error_log("SubscriptionPlanManager::getAllPlans ultimate fallback error: " . $e2->getMessage());
                return [];
            }
        }
    }
    
    /**
     * Get subscription plan by ID
     */
    public function getPlanById($planId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("SELECT * FROM subscription_plans WHERE id = ?");
        $stmt->execute([$planId]);
        
        return $stmt->fetch();
    }
    
    /**
     * Get subscription plan by code
     */
    public function getPlanByCode($planCode) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            // Check if is_active column exists
            $columnsStmt = $platformConn->query("SHOW COLUMNS FROM subscription_plans");
            $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
            $hasIsActive = in_array('is_active', $columns);
            $hasStatus = in_array('status', $columns);
            
            if ($hasIsActive) {
                $stmt = $platformConn->prepare("SELECT * FROM subscription_plans WHERE plan_code = ? AND is_active = 1");
            } elseif ($hasStatus) {
                $stmt = $platformConn->prepare("SELECT * FROM subscription_plans WHERE plan_code = ? AND status = 'active'");
            } else {
                $stmt = $platformConn->prepare("SELECT * FROM subscription_plans WHERE plan_code = ?");
            }
            
            $stmt->execute([$planCode]);
            return $stmt->fetch();
            
        } catch (PDOException $e) {
            error_log("SubscriptionPlanManager::getPlanByCode error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create new subscription plan
     */
    public function createPlan($planData) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            // Get all available columns to determine which ones exist
            $columnsStmt = $platformConn->query("SHOW COLUMNS FROM subscription_plans");
            $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Map field names to possible column variations
            $fieldMap = [
                'plan_name' => ['plan_name', 'name'],
                'price_monthly' => ['price_monthly', 'monthly_price'],
                'price_yearly' => ['price_yearly', 'yearly_price'],
                'is_active' => ['is_active', 'status'],
                'sort_order' => ['sort_order', 'display_order']
            ];
            
            // Determine which columns actually exist
            $actualColumns = [];
            $actualColumns['plan_code'] = 'plan_code'; // This must exist
            
            foreach ($fieldMap as $logicalName => $possibleNames) {
                foreach ($possibleNames as $colName) {
                    if (in_array($colName, $columns)) {
                        $actualColumns[$logicalName] = $colName;
                        break;
                    }
                }
            }
            
            // Check if plan code already exists
            $existing = $this->getPlanByCode($planData['plan_code']);
            if ($existing) {
                throw new Exception("Plan code already exists");
            }
            
            // Build dynamic INSERT query
            $insertColumns = ['plan_code'];
            $placeholders = ['?'];
            $values = [$planData['plan_code']];
            
            // Add plan name
            if (isset($actualColumns['plan_name'])) {
                $insertColumns[] = $actualColumns['plan_name'];
                $placeholders[] = '?';
                $values[] = $planData['plan_name'] ?? $planData['name'] ?? $planData['plan_code'];
            }
            
            // Add description if column exists
            if (in_array('description', $columns)) {
                $insertColumns[] = 'description';
                $placeholders[] = '?';
                $values[] = $planData['description'] ?? null;
            }
            
            // Add monthly price
            if (isset($actualColumns['price_monthly'])) {
                $insertColumns[] = $actualColumns['price_monthly'];
                $placeholders[] = '?';
                $values[] = $planData['price_monthly'] ?? $planData['monthly_price'] ?? 0;
            }
            
            // Add yearly price
            if (isset($actualColumns['price_yearly'])) {
                $insertColumns[] = $actualColumns['price_yearly'];
                $placeholders[] = '?';
                $values[] = $planData['price_yearly'] ?? $planData['yearly_price'] ?? 0;
            }
            
            // Add storage limit if column exists
            if (in_array('storage_limit', $columns)) {
                $insertColumns[] = 'storage_limit';
                $placeholders[] = '?';
                $values[] = $planData['storage_limit'] ?? 5368709120; // 5GB default
            }
            
            // Add other optional columns
            $optionalFields = [
                'max_editions' => 50,
                'max_categories' => 10,
                'max_users' => 5,
                'analytics_retention_days' => 90
            ];
            
            foreach ($optionalFields as $field => $default) {
                if (in_array($field, $columns)) {
                    $insertColumns[] = $field;
                    $placeholders[] = '?';
                    $values[] = $planData[$field] ?? $default;
                }
            }
            
            // Add features if column exists
            if (in_array('features', $columns)) {
                $insertColumns[] = 'features';
                $placeholders[] = '?';
                $values[] = isset($planData['features']) ? json_encode($planData['features']) : null;
            }
            
            // Add stripe price IDs if columns exist
            if (in_array('stripe_price_id_monthly', $columns)) {
                $insertColumns[] = 'stripe_price_id_monthly';
                $placeholders[] = '?';
                $values[] = $planData['stripe_price_id_monthly'] ?? null;
            }
            
            if (in_array('stripe_price_id_yearly', $columns)) {
                $insertColumns[] = 'stripe_price_id_yearly';
                $placeholders[] = '?';
                $values[] = $planData['stripe_price_id_yearly'] ?? null;
            }
            
            // Add is_active/status
            if (isset($actualColumns['is_active'])) {
                $insertColumns[] = $actualColumns['is_active'];
                $placeholders[] = '?';
                if ($actualColumns['is_active'] === 'status') {
                    $values[] = ($planData['is_active'] ?? 1) ? 'active' : 'inactive';
                } else {
                    $values[] = $planData['is_active'] ?? 1;
                }
            }
            
            // Add sort_order
            if (isset($actualColumns['sort_order'])) {
                $insertColumns[] = $actualColumns['sort_order'];
                $placeholders[] = '?';
                $values[] = $planData['sort_order'] ?? $planData['display_order'] ?? 0;
            }
            
            $sql = "INSERT INTO subscription_plans (" . implode(', ', $insertColumns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $platformConn->prepare($sql);
            $result = $stmt->execute($values);
            
            if ($result) {
                return $platformConn->lastInsertId();
            }
            
            throw new Exception("Failed to create subscription plan");
            
        } catch (PDOException $e) {
            error_log("SubscriptionPlanManager::createPlan error: " . $e->getMessage());
            throw new Exception("Error creating subscription plan: " . $e->getMessage());
        }
    }
    
    /**
     * Update subscription plan
     */
    public function updatePlan($planId, $planData) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        // Check if plan exists
        $existingPlan = $this->getPlanById($planId);
        if (!$existingPlan) {
            throw new Exception("Subscription plan not found");
        }
        
        // Check if plan code is being changed and if it conflicts
        if (isset($planData['plan_code']) && $planData['plan_code'] !== $existingPlan['plan_code']) {
            $conflictPlan = $this->getPlanByCode($planData['plan_code']);
            if ($conflictPlan && $conflictPlan['id'] != $planId) {
                throw new Exception("Plan code already exists");
            }
        }
        
        // Build update query
        $updateFields = [];
        $params = [];
        
        $allowedFields = [
            'plan_code', 'plan_name', 'description', 'price_monthly', 'price_yearly',
            'storage_limit', 'max_editions', 'max_categories', 'max_users',
            'analytics_retention_days', 'stripe_price_id_monthly', 'stripe_price_id_yearly',
            'is_active', 'sort_order'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($planData[$field])) {
                $updateFields[] = "$field = ?";
                $params[] = $planData[$field];
            }
        }
        
        // Handle features separately
        if (isset($planData['features'])) {
            $updateFields[] = "features = ?";
            $params[] = is_array($planData['features']) ? json_encode($planData['features']) : $planData['features'];
        }
        
        if (empty($updateFields)) {
            throw new Exception("No fields to update");
        }
        
        $params[] = $planId;
        
        try {
            $stmt = $platformConn->prepare("
                UPDATE subscription_plans 
                SET " . implode(', ', $updateFields) . ", updated_at = NOW()
                WHERE id = ?
            ");
            
            return $stmt->execute($params);
            
        } catch (Exception $e) {
            throw new Exception("Error updating subscription plan: " . $e->getMessage());
        }
    }
    
    /**
     * Delete subscription plan (soft delete by marking inactive)
     */
    public function deletePlan($planId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        // Check if plan exists
        $plan = $this->getPlanById($planId);
        if (!$plan) {
            throw new Exception("Subscription plan not found");
        }
        
        // Check if plan is being used by any tenants
        $stmt = $platformConn->prepare("
            SELECT COUNT(*) as count 
            FROM tenants 
            WHERE subscription_plan = ? AND status = 'active'
        ");
        $stmt->execute([$plan['plan_code']]);
        $usage = $stmt->fetch();
        
        if ($usage['count'] > 0) {
            throw new Exception("Cannot delete plan. It is currently being used by " . $usage['count'] . " active tenant(s)");
        }
        
        // Soft delete by marking as inactive
        $stmt = $platformConn->prepare("UPDATE subscription_plans SET is_active = 0, updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$planId]);
    }
    
    /**
     * Get plan usage statistics
     */
    public function getPlanUsageStats() {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            // Get all available columns to determine which ones exist
            $columnsStmt = $platformConn->query("SHOW COLUMNS FROM subscription_plans");
            $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
            
            $hasPlanName = in_array('plan_name', $columns);
            $hasName = in_array('name', $columns);
            $hasIsActive = in_array('is_active', $columns);
            $hasStatus = in_array('status', $columns);
            $hasSortOrder = in_array('sort_order', $columns);
            
            // Build SELECT clause
            $planNameField = $hasPlanName ? 'sp.plan_name' : ($hasName ? 'sp.name as plan_name' : 'sp.plan_code as plan_name');
            
            // Build WHERE clause
            $whereClause = '';
            if ($hasIsActive) {
                $whereClause = "WHERE sp.is_active = 1";
            } elseif ($hasStatus) {
                $whereClause = "WHERE sp.status = 'active'";
            }
            
            // Build ORDER BY clause
            $orderByClause = $hasSortOrder ? "ORDER BY sp.sort_order ASC" : "ORDER BY sp.id ASC";
            
            // Build GROUP BY clause
            $groupByFields = "sp.id, sp.plan_code";
            if ($hasPlanName) {
                $groupByFields .= ", sp.plan_name";
            } elseif ($hasName) {
                $groupByFields .= ", sp.name";
            }
            
            $sql = "
                SELECT 
                    sp.plan_code,
                    $planNameField,
                    COUNT(t.id) as tenant_count,
                    SUM(CASE WHEN t.status = 'active' THEN 1 ELSE 0 END) as active_tenants,
                    AVG(t.storage_used) as avg_storage_used,
                    SUM(t.storage_used) as total_storage_used
                FROM subscription_plans sp
                LEFT JOIN tenants t ON sp.plan_code = t.subscription_plan
                $whereClause
                GROUP BY $groupByFields
                $orderByClause
            ";
            
            $stmt = $platformConn->query($sql);
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // Ultimate fallback - simple query
            error_log("SubscriptionPlanManager::getPlanUsageStats error: " . $e->getMessage());
            
            try {
                $sql = "
                    SELECT 
                        sp.plan_code,
                        sp.plan_code as plan_name,
                        COUNT(t.id) as tenant_count,
                        SUM(CASE WHEN t.status = 'active' THEN 1 ELSE 0 END) as active_tenants,
                        AVG(t.storage_used) as avg_storage_used,
                        SUM(t.storage_used) as total_storage_used
                    FROM subscription_plans sp
                    LEFT JOIN tenants t ON sp.plan_code = t.subscription_plan
                    GROUP BY sp.id, sp.plan_code
                    ORDER BY sp.id ASC
                ";
                
                $stmt = $platformConn->query($sql);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                // If even that fails, return empty array
                error_log("SubscriptionPlanManager::getPlanUsageStats ultimate fallback error: " . $e2->getMessage());
                return [];
            }
        }
    }
    
    /**
     * Format storage size
     */
    public function formatStorageSize($bytes) {
        if ($bytes == -1) return 'Unlimited';
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * Get formatted plan features
     */
    public function getFormattedFeatures($plan) {
        $features = [];
        
        // Storage
        $features[] = $this->formatStorageSize($plan['storage_limit']) . ' Storage';
        
        // Editions
        $features[] = ($plan['max_editions'] == -1 ? 'Unlimited' : $plan['max_editions']) . ' Editions';
        
        // Categories
        $features[] = ($plan['max_categories'] == -1 ? 'Unlimited' : $plan['max_categories']) . ' Categories';
        
        // Users
        $features[] = ($plan['max_users'] == -1 ? 'Unlimited' : $plan['max_users']) . ' Users';
        
        // Analytics
        $features[] = ($plan['analytics_retention_days'] == -1 ? 'Unlimited' : $plan['analytics_retention_days'] . ' days') . ' Analytics';
        
        // Additional features from JSON
        if (!empty($plan['features'])) {
            $jsonFeatures = json_decode($plan['features'], true);
            if (is_array($jsonFeatures)) {
                foreach ($jsonFeatures as $feature) {
                    $features[] = ucwords(str_replace('_', ' ', $feature));
                }
            }
        }
        
        return $features;
    }
    
    /**
     * Check if tenant can perform action based on plan limits
     */
    public function checkPlanLimit($tenantId, $limitType) {
        // This will be used to enforce plan limits
        // Implementation depends on the specific limit being checked
        return true; // Placeholder
    }
    
    /**
     * Format feature name for display
     */
    public function formatFeature($feature) {
        $featureMap = [
            'basic_analytics' => 'Basic Analytics',
            'advanced_analytics' => 'Advanced Analytics',
            'full_analytics' => 'Full Analytics Suite',
            'email_support' => 'Email Support',
            'priority_support' => 'Priority Support',
            'dedicated_support' => 'Dedicated Support',
            'api_access' => 'API Access',
            'custom_branding' => 'Custom Branding',
            'white_label' => 'White Label',
            'custom_domain' => 'Custom Domain',
            'sso' => 'Single Sign-On (SSO)',
            'advanced_security' => 'Advanced Security',
            'custom_integrations' => 'Custom Integrations'
        ];
        
        return $featureMap[$feature] ?? ucwords(str_replace(['_', '-'], ' ', $feature));
    }
    
    /**
     * Get current subscription for a tenant
     */
    public function getCurrentSubscription($tenantId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("
            SELECT s.*, sp.name as plan_name, sp.price_monthly as plan_price
            FROM subscriptions s
            JOIN subscription_plans sp ON s.plan_code = sp.plan_code
            WHERE s.tenant_id = ? AND s.status = 'active'
            ORDER BY s.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$tenantId]);
        
        return $stmt->fetch();
    }
    
    /**
     * Get all active plans
     */
    public function getActivePlans() {
        return $this->getAllPlans(false);
    }
    
    /**
     * Update subscription plan for tenant
     */
    public function updateSubscriptionPlan($tenantId, $newPlanCode, $effectiveType = 'immediate') {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            $platformConn->beginTransaction();
            
            // Get current subscription
            $currentSub = $this->getCurrentSubscription($tenantId);
            if (!$currentSub) {
                throw new Exception('No active subscription found');
            }
            
            // Get new plan details
            $newPlan = $this->getPlanByCode($newPlanCode);
            if (!$newPlan) {
                throw new Exception('Invalid plan code');
            }
            
            if ($effectiveType === 'immediate') {
                // End current subscription
                $stmt = $platformConn->prepare("
                    UPDATE subscriptions 
                    SET status = 'cancelled', updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$currentSub['id']]);
                
                // Create new subscription
                $stmt = $platformConn->prepare("
                    INSERT INTO subscriptions (tenant_id, plan_code, status, starts_at, expires_at, created_at)
                    VALUES (?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 1 MONTH), NOW())
                ");
                $stmt->execute([$tenantId, $newPlanCode]);
            } else {
                // Schedule change for end of cycle
                $stmt = $platformConn->prepare("
                    UPDATE subscriptions 
                    SET pending_plan_code = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$newPlanCode, $currentSub['id']]);
            }
            
            $platformConn->commit();
            
            return [
                'success' => true, 
                'message' => 'Subscription plan updated successfully'
            ];
            
        } catch (Exception $e) {
            $platformConn->rollBack();
            return [
                'success' => false, 
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Cancel subscription
     */
    public function cancelSubscription($tenantId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            $stmt = $platformConn->prepare("
                UPDATE subscriptions 
                SET status = 'cancelled', cancelled_at = NOW(), updated_at = NOW()
                WHERE tenant_id = ? AND status = 'active'
            ");
            $stmt->execute([$tenantId]);
            
            if ($stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Subscription cancelled successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'No active subscription found to cancel'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Renew subscription
     */
    public function renewSubscription($tenantId) {
        $platformConn = $this->dbManager->getPlatformConnection();
        
        try {
            $platformConn->beginTransaction();
            
            $currentSub = $this->getCurrentSubscription($tenantId);
            if (!$currentSub) {
                throw new Exception('No active subscription found');
            }
            
            // Check if there's a pending plan change
            $newPlanCode = $currentSub['pending_plan_code'] ?: $currentSub['plan_code'];
            
            // Extend expiration date
            $stmt = $platformConn->prepare("
                UPDATE subscriptions 
                SET expires_at = DATE_ADD(expires_at, INTERVAL 1 MONTH),
                    plan_code = ?,
                    pending_plan_code = NULL,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$newPlanCode, $currentSub['id']]);
            
            $platformConn->commit();
            
            return [
                'success' => true,
                'message' => 'Subscription renewed successfully'
            ];
            
        } catch (Exception $e) {
            $platformConn->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>