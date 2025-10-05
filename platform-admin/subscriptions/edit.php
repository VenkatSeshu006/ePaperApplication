<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/SubscriptionPlanManager.php';
require_once __DIR__ . '/../../shared/utils/currency_helper.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$planManager = new SubscriptionPlanManager();
$error_message = '';
$success_message = '';

// Get plan ID
$planId = intval($_GET['id'] ?? 0);
if (!$planId) {
    header('Location: plans.php');
    exit;
}

// Load existing plan
try {
    $plan = $planManager->getPlanById($planId);
    if (!$plan) {
        header('Location: plans.php?error=Plan not found');
        exit;
    }
} catch (Exception $e) {
    header('Location: plans.php?error=' . urlencode($e->getMessage()));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Prepare plan data
        $planData = [
            'plan_code' => strtolower(trim($_POST['plan_code'] ?? '')),
            'plan_name' => trim($_POST['plan_name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'price_monthly' => floatval($_POST['price_monthly'] ?? 0),
            'price_yearly' => floatval($_POST['price_yearly'] ?? 0),
            'storage_limit' => intval($_POST['storage_limit'] ?? 0),
            'max_editions' => intval($_POST['max_editions'] ?? 0),
            'max_categories' => intval($_POST['max_categories'] ?? 0),
            'max_users' => intval($_POST['max_users'] ?? 0),
            'analytics_retention_days' => intval($_POST['analytics_retention_days'] ?? 0),
            'sort_order' => intval($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Handle unlimited values (-1)
        if (isset($_POST['unlimited_editions'])) $planData['max_editions'] = -1;
        if (isset($_POST['unlimited_categories'])) $planData['max_categories'] = -1;
        if (isset($_POST['unlimited_users'])) $planData['max_users'] = -1;
        if (isset($_POST['unlimited_analytics'])) $planData['analytics_retention_days'] = -1;
        
        // Convert storage from GB to bytes
        if ($_POST['storage_unit'] === 'GB') {
            $planData['storage_limit'] = $planData['storage_limit'] * 1024 * 1024 * 1024;
        } elseif ($_POST['storage_unit'] === 'TB') {
            $planData['storage_limit'] = $planData['storage_limit'] * 1024 * 1024 * 1024 * 1024;
        }
        
        // Handle features
        $features = [];
        if (isset($_POST['features']) && is_array($_POST['features'])) {
            $features = array_filter($_POST['features']);
        }
        
        // Add custom features
        if (!empty($_POST['custom_features'])) {
            $customFeatures = array_map('trim', explode("\n", $_POST['custom_features']));
            $customFeatures = array_filter($customFeatures);
            $features = array_merge($features, $customFeatures);
        }
        
        $planData['features'] = $features;
        
        // Validation
        $errors = [];
        
        if (empty($planData['plan_code'])) {
            $errors[] = 'Plan code is required';
        } elseif (!preg_match('/^[a-z0-9_-]+$/', $planData['plan_code'])) {
            $errors[] = 'Plan code can only contain lowercase letters, numbers, underscores, and hyphens';
        }
        
        if (empty($planData['plan_name'])) {
            $errors[] = 'Plan name is required';
        }
        
        if ($planData['price_monthly'] <= 0) {
            $errors[] = 'Monthly price must be greater than 0';
        }
        
        if ($planData['price_yearly'] <= 0) {
            $errors[] = 'Yearly price must be greater than 0';
        }
        
        if ($planData['storage_limit'] <= 0) {
            $errors[] = 'Storage limit must be greater than 0';
        }
        
        if (!empty($errors)) {
            $error_message = implode('<br>', $errors);
        } else {
            $planManager->updatePlan($planId, $planData);
            $success_message = "Subscription plan updated successfully!";
            
            // Reload plan data
            $plan = $planManager->getPlanById($planId);
        }
        
    } catch (Exception $e) {
        $error_message = 'Error updating plan: ' . $e->getMessage();
    }
}

// Prepare form data
$formData = $_POST ?: [];
if (empty($formData)) {
    // Use existing plan data with defensive fallbacks
    $formData = [
        'plan_code' => $plan['plan_code'] ?? '',
        'plan_name' => $plan['plan_name'] ?? $plan['name'] ?? '',
        'description' => $plan['description'] ?? '',
        'price_monthly' => $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0,
        'price_yearly' => $plan['price_yearly'] ?? $plan['yearly_price'] ?? 0,
        'sort_order' => $plan['sort_order'] ?? $plan['display_order'] ?? 0,
        'is_active' => $plan['is_active'] ?? (($plan['status'] ?? 'active') === 'active' ? 1 : 0)
    ];
    
    // Convert storage to display units
    $storageBytes = $plan['storage_limit'] ?? 5368709120; // 5GB default
    if ($storageBytes >= 1024 * 1024 * 1024 * 1024) {
        $formData['storage_limit'] = $storageBytes / (1024 * 1024 * 1024 * 1024);
        $formData['storage_unit'] = 'TB';
    } else {
        $formData['storage_limit'] = $storageBytes / (1024 * 1024 * 1024);
        $formData['storage_unit'] = 'GB';
    }
    
    // Handle unlimited values
    $formData['max_editions'] = $plan['max_editions'] == -1 ? '' : $plan['max_editions'];
    $formData['max_categories'] = $plan['max_categories'] == -1 ? '' : $plan['max_categories'];
    $formData['max_users'] = $plan['max_users'] == -1 ? '' : $plan['max_users'];
    $formData['analytics_retention_days'] = $plan['analytics_retention_days'] == -1 ? '' : $plan['analytics_retention_days'];
    
    $formData['unlimited_editions'] = $plan['max_editions'] == -1;
    $formData['unlimited_categories'] = $plan['max_categories'] == -1;
    $formData['unlimited_users'] = $plan['max_users'] == -1;
    $formData['unlimited_analytics'] = $plan['analytics_retention_days'] == -1;
    
    // Handle features
    $planFeatures = json_decode($plan['features'], true) ?: [];
    $standardFeatures = [
        'basic_analytics', 'advanced_analytics', 'full_analytics',
        'email_support', 'priority_support', 'dedicated_support',
        'api_access', 'custom_branding', 'white_label', 'custom_domain',
        'sso', 'advanced_security', 'custom_integrations'
    ];
    
    $formData['features'] = array_intersect($planFeatures, $standardFeatures);
    $customFeatures = array_diff($planFeatures, $standardFeatures);
    $formData['custom_features'] = implode("\n", $customFeatures);
}

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Edit Subscription Plan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="plans.php">Subscription Plans</a></li>
                        <li class="breadcrumb-item active">Edit: <?php echo htmlspecialchars($plan['plan_name'] ?? $plan['name'] ?? $plan['plan_code'] ?? 'Plan'); ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                Plan Details
                                <span class="badge badge-<?php echo $plan['is_active'] ? 'success' : 'secondary'; ?> ml-2">
                                    <?php echo $plan['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </h3>
                        </div>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger mx-3 mt-3" role="alert">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                <?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success_message): ?>
                            <div class="alert alert-success mx-3 mt-3" role="alert">
                                <i class="fas fa-check-circle mr-2"></i>
                                <?php echo $success_message; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" class="card-body">
                            <!-- Basic Information -->
                            <h5>Basic Information</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="plan_code">Plan Code *</label>
                                        <input type="text" class="form-control" id="plan_code" name="plan_code" 
                                               value="<?php echo htmlspecialchars($formData['plan_code']); ?>" 
                                               required pattern="[a-z0-9_-]+">
                                        <small class="form-text text-muted">Lowercase letters, numbers, underscores, and hyphens only</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="plan_name">Plan Name *</label>
                                        <input type="text" class="form-control" id="plan_name" name="plan_name" 
                                               value="<?php echo htmlspecialchars($formData['plan_name'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($formData['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Pricing -->
                            <hr>
                            <h5>Pricing</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="price_monthly">Monthly Price (₹) *</label>
                                        <input type="number" class="form-control" id="price_monthly" name="price_monthly" 
                                               value="<?php echo $formData['price_monthly']; ?>" 
                                               required min="0" step="0.01">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="price_yearly">Yearly Price (₹) *</label>
                                        <input type="number" class="form-control" id="price_yearly" name="price_yearly" 
                                               value="<?php echo $formData['price_yearly']; ?>" 
                                               required min="0" step="0.01">
                                        <small class="form-text text-muted">
                                            Savings: <span id="yearly_savings">0%</span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Limits -->
                            <hr>
                            <h5>Plan Limits</h5>
                            
                            <!-- Storage Limit -->
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="storage_limit">Storage Limit *</label>
                                        <input type="number" class="form-control" id="storage_limit" name="storage_limit" 
                                               value="<?php echo $formData['storage_limit']; ?>" required min="1">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="storage_unit">Unit</label>
                                        <select class="form-control" id="storage_unit" name="storage_unit">
                                            <option value="GB" <?php echo $formData['storage_unit'] === 'GB' ? 'selected' : ''; ?>>GB</option>
                                            <option value="TB" <?php echo $formData['storage_unit'] === 'TB' ? 'selected' : ''; ?>>TB</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Other Limits -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="max_editions">Max Editions</label>
                                        <input type="number" class="form-control" id="max_editions" name="max_editions" 
                                               value="<?php echo $formData['max_editions']; ?>" min="1"
                                               <?php echo $formData['unlimited_editions'] ? 'disabled' : ''; ?>>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_editions" name="unlimited_editions"
                                                   <?php echo $formData['unlimited_editions'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="unlimited_editions">
                                                Unlimited Editions
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="max_categories">Max Categories</label>
                                        <input type="number" class="form-control" id="max_categories" name="max_categories" 
                                               value="<?php echo $formData['max_categories']; ?>" min="1"
                                               <?php echo $formData['unlimited_categories'] ? 'disabled' : ''; ?>>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_categories" name="unlimited_categories"
                                                   <?php echo $formData['unlimited_categories'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="unlimited_categories">
                                                Unlimited Categories
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="max_users">Max Users</label>
                                        <input type="number" class="form-control" id="max_users" name="max_users" 
                                               value="<?php echo $formData['max_users']; ?>" min="1"
                                               <?php echo $formData['unlimited_users'] ? 'disabled' : ''; ?>>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_users" name="unlimited_users"
                                                   <?php echo $formData['unlimited_users'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="unlimited_users">
                                                Unlimited Users
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="analytics_retention_days">Analytics Retention (Days)</label>
                                        <input type="number" class="form-control" id="analytics_retention_days" name="analytics_retention_days" 
                                               value="<?php echo $formData['analytics_retention_days']; ?>" min="1"
                                               <?php echo $formData['unlimited_analytics'] ? 'disabled' : ''; ?>>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_analytics" name="unlimited_analytics"
                                                   <?php echo $formData['unlimited_analytics'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="unlimited_analytics">
                                                Unlimited Analytics
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Features -->
                            <hr>
                            <h5>Features</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <label>Standard Features</label>
                                    <?php 
                                    $standardFeatures = [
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
                                    ?>
                                    
                                    <div class="feature-checkboxes">
                                        <?php foreach ($standardFeatures as $key => $label): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="features[]" 
                                                   value="<?php echo $key; ?>" id="feature_<?php echo $key; ?>"
                                                   <?php echo in_array($key, $formData['features']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="feature_<?php echo $key; ?>">
                                                <?php echo $label; ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="custom_features">Custom Features</label>
                                        <textarea class="form-control" id="custom_features" name="custom_features" rows="6" 
                                                  placeholder="Enter custom features, one per line"><?php echo htmlspecialchars($formData['custom_features']); ?></textarea>
                                        <small class="form-text text-muted">One feature per line</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Settings -->
                            <hr>
                            <h5>Settings</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="sort_order">Sort Order</label>
                                        <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                               value="<?php echo $formData['sort_order']; ?>" min="0">
                                        <small class="form-text text-muted">Lower numbers appear first</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                                   <?php echo $formData['is_active'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_active">
                                                Plan is Active
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save mr-2"></i>Update Subscription Plan
                                </button>
                                <a href="plans.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fas fa-times mr-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Plan Preview</h3>
                        </div>
                        <div class="card-body" id="plan-preview">
                            <div class="text-center">
                                <?php 
                                $previewName = $plan['plan_name'] ?? $plan['name'] ?? $plan['plan_code'] ?? 'Plan';
                                $previewMonthly = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                                $previewYearly = $plan['price_yearly'] ?? $plan['yearly_price'] ?? 0;
                                ?>
                                <h4 id="preview-name"><?php echo htmlspecialchars($previewName); ?></h4>
                                <div class="pricing mb-3">
                                    <h2 class="text-primary">₹<span id="preview-monthly"><?php echo number_format($previewMonthly, 2); ?></span></h2>
                                    <small class="text-muted">per month</small>
                                    <br>
                                    <small>₹<span id="preview-yearly"><?php echo number_format($previewYearly, 2); ?></span> billed yearly</small>
                                </div>
                                <ul class="list-unstyled" id="preview-features">
                                    <!-- Will be populated by JavaScript -->
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Plan Statistics</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <div class="info-box bg-info">
                                        <span class="info-box-icon"><i class="fas fa-users"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Active Tenants</span>
                                            <span class="info-box-number"><?php echo $plan['tenant_count'] ?? 0; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12">
                                    <div class="info-box bg-success">
                                        <span class="info-box-icon"><i class="fas fa-rupee-sign"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Monthly Revenue</span>
                                            <?php 
                                            $monthlyPrice = $plan['price_monthly'] ?? $plan['monthly_price'] ?? 0;
                                            $revenue = ($plan['tenant_count'] ?? 0) * $monthlyPrice;
                                            ?>
                                            <span class="info-box-number"><?php echo formatCurrency($revenue); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <h6>Last Modified</h6>
                            <p class="text-muted small">
                                <?php echo date('M j, Y g:i A', strtotime($plan['updated_at'] ?? $plan['created_at'])); ?>
                            </p>
                            
                            <h6>Created</h6>
                            <p class="text-muted small">
                                <?php echo date('M j, Y g:i A', strtotime($plan['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
$(document).ready(function() {
    // Calculate yearly savings
    function updateYearlySavings() {
        var monthly = parseFloat($('#price_monthly').val()) || 0;
        var yearly = parseFloat($('#price_yearly').val()) || 0;
        var yearlyFromMonthly = monthly * 12;
        var savings = 0;
        
        if (yearlyFromMonthly > 0 && yearly > 0) {
            savings = ((yearlyFromMonthly - yearly) / yearlyFromMonthly) * 100;
        }
        
        $('#yearly_savings').text(Math.round(savings) + '%');
    }
    
    // Update preview
    function updatePreview() {
        var name = $('#plan_name').val() || 'Plan Name';
        var monthly = parseFloat($('#price_monthly').val()) || 0;
        var yearly = parseFloat($('#price_yearly').val()) || 0;
        
        $('#preview-name').text(name);
        $('#preview-monthly').text(monthly.toFixed(2));
        $('#preview-yearly').text(yearly.toFixed(2));
        
        // Update features
        var features = [];
        
        // Storage
        var storage = $('#storage_limit').val() || 0;
        var unit = $('#storage_unit').val();
        features.push(storage + unit + ' Storage');
        
        // Editions
        if ($('#unlimited_editions').is(':checked')) {
            features.push('Unlimited Editions');
        } else {
            features.push(($('#max_editions').val() || 0) + ' Editions');
        }
        
        // Categories  
        if ($('#unlimited_categories').is(':checked')) {
            features.push('Unlimited Categories');
        } else {
            features.push(($('#max_categories').val() || 0) + ' Categories');
        }
        
        // Users
        if ($('#unlimited_users').is(':checked')) {
            features.push('Unlimited Users');
        } else {
            features.push(($('#max_users').val() || 0) + ' Users');
        }
        
        // Selected features
        $('input[name="features[]"]:checked').each(function() {
            var label = $(this).next('label').text();
            features.push(label);
        });
        
        var featureHtml = '';
        features.forEach(function(feature) {
            featureHtml += '<li><i class="fas fa-check text-success mr-2"></i>' + feature + '</li>';
        });
        
        $('#preview-features').html(featureHtml);
    }
    
    // Handle unlimited checkboxes
    $('[id^="unlimited_"]').on('change', function() {
        var input = $(this).closest('.form-group').find('input[type="number"]');
        if ($(this).is(':checked')) {
            input.prop('disabled', true).val('');
        } else {
            input.prop('disabled', false);
        }
        updatePreview();
    });
    
    // Bind events
    $('#price_monthly, #price_yearly').on('input', function() {
        updateYearlySavings();
        updatePreview();
    });
    
    $('input, select, textarea').on('input change', updatePreview);
    
    // Initial updates
    updateYearlySavings();
    updatePreview();
});
</script>

<style>
.feature-checkboxes {
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid #ddd;
    padding: 10px;
    border-radius: 5px;
}

.feature-checkboxes .form-check {
    margin-bottom: 5px;
}

#plan-preview {
    position: sticky;
    top: 20px;
}
</style>

<?php include '../includes/footer.php'; ?>