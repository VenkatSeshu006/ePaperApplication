<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/TenantManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenantData = [
        'company_name' => $_POST['company_name'] ?? '',
        'subdomain' => strtolower(trim($_POST['subdomain'] ?? '')),
        'admin_email' => $_POST['admin_email'] ?? '',
        'admin_first_name' => $_POST['admin_first_name'] ?? '',
        'admin_last_name' => $_POST['admin_last_name'] ?? '',
        'admin_password' => $_POST['admin_password'] ?? '',
        'subscription_plan' => $_POST['subscription_plan'] ?? 'basic'
    ];
    
    // Validation
    $errors = [];
    
    if (empty($tenantData['company_name'])) {
        $errors[] = 'Company name is required';
    }
    
    if (empty($tenantData['subdomain'])) {
        $errors[] = 'Subdomain is required';
    } elseif (!preg_match('/^[a-z0-9-]+$/', $tenantData['subdomain'])) {
        $errors[] = 'Subdomain can only contain lowercase letters, numbers, and hyphens';
    } elseif (strlen($tenantData['subdomain']) < 3 || strlen($tenantData['subdomain']) > 30) {
        $errors[] = 'Subdomain must be between 3 and 30 characters';
    }
    
    if (empty($tenantData['admin_email'])) {
        $errors[] = 'Admin email is required';
    } elseif (!filter_var($tenantData['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (empty($tenantData['admin_first_name'])) {
        $errors[] = 'Admin first name is required';
    }
    
    if (empty($tenantData['admin_last_name'])) {
        $errors[] = 'Admin last name is required';
    }
    
    if (empty($tenantData['admin_password'])) {
        $errors[] = 'Admin password is required';
    } elseif (strlen($tenantData['admin_password']) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    // Check if subdomain already exists
    if (empty($errors)) {
        $tenantManager = new TenantManager();
        $existingTenant = $tenantManager->getTenantBySubdomain($tenantData['subdomain']);
        if ($existingTenant) {
            $errors[] = 'Subdomain already exists. Please choose a different one.';
        }
    }
    
    if (empty($errors)) {
        try {
            $result = $tenantManager->createTenant($tenantData);
            
            if ($result['success']) {
                $success_message = "Tenant created successfully! Access URL: " . $result['admin_url'];
                
                // Clear form data
                $tenantData = [
                    'company_name' => '',
                    'subdomain' => '',
                    'admin_email' => '',
                    'admin_first_name' => '',
                    'admin_last_name' => '',
                    'admin_password' => '',
                    'subscription_plan' => 'basic'
                ];
            }
        } catch (Exception $e) {
            $error_message = 'Failed to create tenant: ' . $e->getMessage();
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

include '../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Create New Tenant</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="tenants.php">Tenants</a></li>
                        <li class="breadcrumb-item active">Create Tenant</li>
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
                            <h3 class="card-title">Tenant Information</h3>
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
                                <a href="tenants.php" class="btn btn-sm btn-primary">View All Tenants</a>
                            </div>
                        <?php endif; ?>

                        <form method="post" class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="company_name">Company Name *</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name" 
                                               value="<?php echo htmlspecialchars($tenantData['company_name'] ?? ''); ?>" 
                                               required maxlength="255" placeholder="Acme Newspaper Inc.">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="subdomain">Subdomain *</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="subdomain" name="subdomain" 
                                                   value="<?php echo htmlspecialchars($tenantData['subdomain'] ?? ''); ?>" 
                                                   required pattern="[a-z0-9-]+" maxlength="30" placeholder="acme-news"
                                                   style="text-transform: lowercase;">
                                            <div class="input-group-append">
                                                <span class="input-group-text">.yourplatform.com</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Only lowercase letters, numbers, and hyphens. 3-30 characters.</small>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <h5>Administrator Account</h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="admin_first_name">First Name *</label>
                                        <input type="text" class="form-control" id="admin_first_name" name="admin_first_name" 
                                               value="<?php echo htmlspecialchars($tenantData['admin_first_name'] ?? ''); ?>" 
                                               required maxlength="100" placeholder="John">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="admin_last_name">Last Name *</label>
                                        <input type="text" class="form-control" id="admin_last_name" name="admin_last_name" 
                                               value="<?php echo htmlspecialchars($tenantData['admin_last_name'] ?? ''); ?>" 
                                               required maxlength="100" placeholder="Doe">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="admin_email">Email Address *</label>
                                        <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                               value="<?php echo htmlspecialchars($tenantData['admin_email'] ?? ''); ?>" 
                                               required maxlength="255" placeholder="admin@acmenews.com">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="admin_password">Password *</label>
                                        <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                               required minlength="8" placeholder="Min. 8 characters">
                                        <small class="form-text text-muted">Minimum 8 characters required.</small>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <h5>Subscription Plan</h5>
                            
                            <div class="form-group">
                                <div class="row">
                                    <?php foreach (SUBSCRIPTION_PLANS as $key => $plan): ?>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio">
                                            <input class="custom-control-input" type="radio" id="plan_<?php echo $key; ?>" 
                                                   name="subscription_plan" value="<?php echo $key; ?>" 
                                                   <?php echo ($tenantData['subscription_plan'] ?? 'basic') === $key ? 'checked' : ''; ?>>
                                            <label for="plan_<?php echo $key; ?>" class="custom-control-label">
                                                <strong><?php echo $plan['name']; ?></strong><br>
                                                <span class="text-primary">$<?php echo number_format($plan['price_monthly'], 2); ?>/month</span><br>
                                                <small class="text-muted">
                                                    <?php echo formatBytes($plan['storage_limit']); ?> storage<br>
                                                    <?php echo $plan['max_editions'] == -1 ? 'Unlimited' : $plan['max_editions']; ?> editions
                                                </small>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-plus mr-2"></i>Create Tenant
                                </button>
                                <a href="tenants.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fas fa-times mr-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">What happens next?</h3>
                        </div>
                        <div class="card-body">
                            <ol class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-database text-primary mr-2"></i>
                                    <strong>Database Creation</strong><br>
                                    <small class="text-muted">A dedicated database will be created for this tenant</small>
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-folder text-warning mr-2"></i>
                                    <strong>File Structure</strong><br>
                                    <small class="text-muted">Complete application files will be copied and configured</small>
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-cog text-info mr-2"></i>
                                    <strong>Configuration</strong><br>
                                    <small class="text-muted">Tenant-specific settings will be applied automatically</small>
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-envelope text-success mr-2"></i>
                                    <strong>Welcome Email</strong><br>
                                    <small class="text-muted">Admin will receive login credentials and setup instructions</small>
                                </li>
                            </ol>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Subdomain Guidelines</h3>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li><i class="fas fa-check text-success mr-2"></i>3-30 characters long</li>
                                <li><i class="fas fa-check text-success mr-2"></i>Lowercase letters only</li>
                                <li><i class="fas fa-check text-success mr-2"></i>Numbers allowed</li>
                                <li><i class="fas fa-check text-success mr-2"></i>Hyphens allowed</li>
                                <li><i class="fas fa-times text-danger mr-2"></i>No spaces or special characters</li>
                                <li><i class="fas fa-times text-danger mr-2"></i>Cannot start or end with hyphen</li>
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
    // Auto-generate subdomain from company name
    $('#company_name').on('input', function() {
        var companyName = $(this).val();
        var subdomain = companyName
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '') // Remove special characters
            .replace(/\s+/g, '-') // Replace spaces with hyphens
            .replace(/-+/g, '-') // Replace multiple hyphens with single
            .replace(/^-|-$/g, '') // Remove leading/trailing hyphens
            .substring(0, 30); // Limit to 30 characters
        
        if ($('#subdomain').val() === '' || $('#subdomain').data('auto-generated')) {
            $('#subdomain').val(subdomain).data('auto-generated', true);
        }
    });
    
    $('#subdomain').on('input', function() {
        $(this).data('auto-generated', false);
    });
    
    // Generate random password
    $('#generate-password').on('click', function() {
        var chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        var password = '';
        for (var i = 0; i < 12; i++) {
            password += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        $('#admin_password').val(password);
    });
});
</script>

<?php
include '../includes/footer.php';

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>