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
            $planId = $planManager->createPlan($planData);
            $success_message = "Subscription plan created successfully! Plan ID: $planId";
            
            // Clear form data on success
            $_POST = [];
        }
        
    } catch (Exception $e) {
        $error_message = 'Error creating plan: ' . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Create Subscription Plan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="plans.php">Subscription Plans</a></li>
                        <li class="breadcrumb-item active">Create Plan</li>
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
                            <h3 class="card-title">Plan Details</h3>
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
                                <br><br>
                                <a href="plans.php" class="btn btn-sm btn-primary">View All Plans</a>
                                <a href="create.php" class="btn btn-sm btn-secondary">Create Another</a>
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
                                               value="<?php echo htmlspecialchars($_POST['plan_code'] ?? ''); ?>" 
                                               required pattern="[a-z0-9_-]+" placeholder="basic, professional, enterprise">
                                        <small class="form-text text-muted">Lowercase letters, numbers, underscores, and hyphens only</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="plan_name">Plan Name *</label>
                                        <input type="text" class="form-control" id="plan_name" name="plan_name" 
                                               value="<?php echo htmlspecialchars($_POST['plan_name'] ?? ''); ?>" 
                                               required placeholder="Basic Plan">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Brief description of the plan"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Pricing -->
                            <hr>
                            <h5>Pricing</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="price_monthly">Monthly Price (₹) *</label>
                                        <input type="number" class="form-control" id="price_monthly" name="price_monthly" 
                                               value="<?php echo $_POST['price_monthly'] ?? ''; ?>" 
                                               required min="0" step="0.01" placeholder="999.00">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="price_yearly">Yearly Price (₹) *</label>
                                        <input type="number" class="form-control" id="price_yearly" name="price_yearly" 
                                               value="<?php echo $_POST['price_yearly'] ?? ''; ?>" 
                                               required min="0" step="0.01" placeholder="9999.00">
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
                                               value="<?php echo $_POST['storage_limit'] ?? '5'; ?>" 
                                               required min="1" placeholder="5">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="storage_unit">Unit</label>
                                        <select class="form-control" id="storage_unit" name="storage_unit">
                                            <option value="GB" <?php echo ($_POST['storage_unit'] ?? 'GB') === 'GB' ? 'selected' : ''; ?>>GB</option>
                                            <option value="TB" <?php echo ($_POST['storage_unit'] ?? '') === 'TB' ? 'selected' : ''; ?>>TB</option>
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
                                               value="<?php echo $_POST['max_editions'] ?? '50'; ?>" 
                                               min="1" placeholder="50">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_editions" name="unlimited_editions"
                                                   <?php echo isset($_POST['unlimited_editions']) ? 'checked' : ''; ?>>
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
                                               value="<?php echo $_POST['max_categories'] ?? '10'; ?>" 
                                               min="1" placeholder="10">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_categories" name="unlimited_categories"
                                                   <?php echo isset($_POST['unlimited_categories']) ? 'checked' : ''; ?>>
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
                                               value="<?php echo $_POST['max_users'] ?? '5'; ?>" 
                                               min="1" placeholder="5">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_users" name="unlimited_users"
                                                   <?php echo isset($_POST['unlimited_users']) ? 'checked' : ''; ?>>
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
                                               value="<?php echo $_POST['analytics_retention_days'] ?? '90'; ?>" 
                                               min="1" placeholder="90">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="unlimited_analytics" name="unlimited_analytics"
                                                   <?php echo isset($_POST['unlimited_analytics']) ? 'checked' : ''; ?>>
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
                                                   <?php echo (isset($_POST['features']) && in_array($key, $_POST['features'])) ? 'checked' : ''; ?>>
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
                                                  placeholder="Enter custom features, one per line"><?php echo htmlspecialchars($_POST['custom_features'] ?? ''); ?></textarea>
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
                                               value="<?php echo $_POST['sort_order'] ?? '0'; ?>" 
                                               min="0" placeholder="0">
                                        <small class="form-text text-muted">Lower numbers appear first</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                                   <?php echo (!isset($_POST['is_active']) || $_POST['is_active']) ? 'checked' : ''; ?>>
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
                                    <i class="fas fa-plus mr-2"></i>Create Subscription Plan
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
                                <h4 id="preview-name">Plan Name</h4>
                                <div class="pricing mb-3">
                                    <h2 class="text-primary">$<span id="preview-monthly">0.00</span></h2>
                                    <small class="text-muted">per month</small>
                                    <br>
                                    <small>$<span id="preview-yearly">0.00</span> billed yearly</small>
                                </div>
                                <ul class="list-unstyled" id="preview-features">
                                    <li>Loading...</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Guidelines</h3>
                        </div>
                        <div class="card-body">
                            <h6>Plan Code</h6>
                            <ul class="small">
                                <li>Use lowercase letters only</li>
                                <li>No spaces or special characters</li>
                                <li>Examples: basic, pro, enterprise</li>
                            </ul>
                            
                            <h6>Pricing Strategy</h6>
                            <ul class="small">
                                <li>Offer 15-25% discount for yearly billing</li>
                                <li>Consider competitor pricing</li>
                                <li>Leave room for future price increases</li>
                            </ul>
                            
                            <h6>Features</h6>
                            <ul class="small">
                                <li>Start with essential features in basic plan</li>
                                <li>Gradually add premium features</li>
                                <li>Keep enterprise features exclusive</li>
                            </ul>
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
    
    // Auto-generate plan code from name
    $('#plan_name').on('input', function() {
        var name = $(this).val();
        var code = name.toLowerCase()
                      .replace(/[^a-z0-9\s]/g, '')
                      .replace(/\s+/g, '_')
                      .substring(0, 20);
        
        if ($('#plan_code').val() === '' || $('#plan_code').data('auto-generated')) {
            $('#plan_code').val(code).data('auto-generated', true);
        }
    });
    
    $('#plan_code').on('input', function() {
        $(this).data('auto-generated', false);
    });
    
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