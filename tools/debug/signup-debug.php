<?php
// Debug version with enhanced error reporting and logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the shared configuration
require_once 'shared/config/platform_config.php';

// Include required classes
require_once 'shared/classes/DatabaseManager.php';
require_once 'shared/classes/TenantManager.php';
require_once 'shared/classes/SubscriptionPlanManager.php';
require_once 'shared/classes/EmailService.php';

// Debug: Log all form submissions
if ($_POST) {
    $debug_log = "=== FORM SUBMISSION DEBUG ===\n";
    $debug_log .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
    $debug_log .= "POST Data: " . print_r($_POST, true) . "\n";
    $debug_log .= "GET Data: " . print_r($_GET, true) . "\n";
    $debug_log .= "=== END DEBUG ===\n\n";
    file_put_contents('debug_signup.log', $debug_log, FILE_APPEND);
}

$error = '';
$success = false;

// Get plan from URL parameter
$plan = $_GET['plan'] ?? '';
$valid_plans = ['basic', 'professional', 'enterprise'];

if (!in_array($plan, $valid_plans)) {
    $error = 'Invalid or missing plan. Please select a valid plan.';
    $plan = 'basic'; // Default fallback
}

// Debug: Show what plan is selected
echo "<!-- DEBUG: Plan selected: $plan -->\n";

try {
    $planManager = new SubscriptionPlanManager();
    $plans = $planManager->getAllPlans();
    
    if (!isset($plans[$plan])) {
        throw new Exception("Plan '$plan' not found in database");
    }
    
    $selectedPlan = $plans[$plan];
    
    // Debug: Show plan details
    echo "<!-- DEBUG: Plan details: " . print_r($selectedPlan, true) . " -->\n";
    
} catch (Exception $e) {
    $error = "Error loading plan details: " . $e->getMessage();
    echo "<!-- DEBUG ERROR: $error -->\n";
}

// Process form submission
if ($_POST && !$error) {
    try {
        echo "<!-- DEBUG: Processing form submission -->\n";
        
        // Validate required fields
        $required_fields = ['company_name', 'subdomain', 'admin_name', 'admin_email', 'admin_password'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Field '$field' is required");
            }
        }
        
        echo "<!-- DEBUG: All required fields present -->\n";
        
        // Initialize managers
        $tenantManager = new TenantManager();
        $emailService = new EmailService();
        
        echo "<!-- DEBUG: Managers initialized -->\n";
        
        // Check if subdomain is available
        $subdomain = strtolower(trim($_POST['subdomain']));
        if ($tenantManager->subdomainExists($subdomain)) {
            throw new Exception("Subdomain '$subdomain' is already taken. Please choose a different one.");
        }
        
        echo "<!-- DEBUG: Subdomain available -->\n";
        
        // Create tenant
        $tenantData = [
            'company_name' => trim($_POST['company_name']),
            'subdomain' => $subdomain,
            'plan_id' => $selectedPlan['id'],
            'admin_name' => trim($_POST['admin_name']),
            'admin_email' => trim($_POST['admin_email']),
            'admin_password' => $_POST['admin_password']
        ];
        
        echo "<!-- DEBUG: Creating tenant with data: " . print_r($tenantData, true) . " -->\n";
        
        $result = $tenantManager->createTenant($tenantData);
        
        echo "<!-- DEBUG: Tenant creation result: " . print_r($result, true) . " -->\n";
        
        if ($result && isset($result['tenant_id'])) {
            $tenantId = $result['tenant_id'];
            
            // Send welcome email
            try {
                $emailService->sendWelcomeEmail(
                    $_POST['admin_email'],
                    $_POST['admin_name'],
                    $subdomain,
                    $selectedPlan['name']
                );
                echo "<!-- DEBUG: Welcome email sent -->\n";
            } catch (Exception $e) {
                echo "<!-- DEBUG: Email failed: " . $e->getMessage() . " -->\n";
                // Continue even if email fails
            }
            
            // Redirect to success page
            header("Location: signup-success.php?tenant_id=$tenantId");
            exit;
        } else {
            throw new Exception("Failed to create tenant account");
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        echo "<!-- DEBUG ERROR: $error -->\n";
        
        // Log the error
        $error_log = "ERROR: " . date('Y-m-d H:i:s') . " - " . $error . "\n";
        $error_log .= "POST Data: " . print_r($_POST, true) . "\n\n";
        file_put_contents('signup_errors.log', $error_log, FILE_APPEND);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - ePaper SaaS Platform (DEBUG)</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .signup-container {
            padding: 2rem 0;
        }
        .signup-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .plan-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
        }
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 1rem;
            margin: 1rem 0;
            font-family: monospace;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="container">
            
            <!-- Debug Information -->
            <div class="row justify-content-center mb-4">
                <div class="col-lg-10">
                    <div class="debug-info">
                        <h5>DEBUG Information:</h5>
                        <p><strong>Current Plan:</strong> <?php echo htmlspecialchars($plan); ?></p>
                        <p><strong>Valid Plans:</strong> <?php echo implode(', ', $valid_plans); ?></p>
                        <p><strong>URL:</strong> <?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?></p>
                        <p><strong>Method:</strong> <?php echo $_SERVER['REQUEST_METHOD']; ?></p>
                        <?php if ($_POST): ?>
                        <p><strong>POST Data Received:</strong> Yes (<?php echo count($_POST); ?> fields)</p>
                        <?php endif; ?>
                        <?php if ($error): ?>
                        <div class="alert alert-danger mt-2">
                            <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="signup-card">
                        <div class="row">
                            <!-- Plan Summary -->
                            <div class="col-md-4 p-4">
                                <div class="plan-summary h-100">
                                    <h5 class="fw-bold text-center mb-3">
                                        <i class="fas fa-newspaper text-primary me-2"></i>
                                        ePaper SaaS
                                    </h5>
                                    
                                    <?php if (isset($selectedPlan)): ?>
                                    <div class="text-center mb-3">
                                        <h6 class="text-muted">Selected Plan</h6>
                                        <h4 class="fw-bold text-primary"><?php echo htmlspecialchars($selectedPlan['name']); ?></h4>
                                        <div class="h5 mb-0">
                                            $<?php echo $selectedPlan['price']; ?>
                                            <small class="text-muted fs-6">/month</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Storage:</span>
                                            <strong><?php echo formatBytes($selectedPlan['storage_limit']); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Users:</span>
                                            <strong><?php echo $selectedPlan['user_limit'] == -1 ? 'Unlimited' : $selectedPlan['user_limit']; ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Support:</span>
                                            <strong><?php echo ucfirst($selectedPlan['support_level']); ?></strong>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <div class="alert alert-warning">
                                        <small>Plan details not available</small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="text-center mt-3">
                                        <a href="index.php" class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-arrow-left me-1"></i>Change Plan
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Signup Form -->
                            <div class="col-md-8 p-4">
                                <h3 class="fw-bold mb-1">Create Your Account</h3>
                                <p class="text-muted mb-4">Start your free trial today</p>

                                <form method="POST" id="signupForm">
                                    <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan); ?>">
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="company_name" class="form-label">Company Name *</label>
                                            <input type="text" class="form-control" id="company_name" name="company_name" 
                                                   value="<?php echo htmlspecialchars($_POST['company_name'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="subdomain" class="form-label">Subdomain *</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="subdomain" name="subdomain" 
                                                       value="<?php echo htmlspecialchars($_POST['subdomain'] ?? ''); ?>" 
                                                       required pattern="[a-z0-9][a-z0-9-]*[a-z0-9]" 
                                                       title="Only lowercase letters, numbers, and hyphens">
                                                <span class="input-group-text">.epaper.local</span>
                                            </div>
                                            <small class="text-muted">This will be your unique URL</small>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="admin_name" class="form-label">Admin Name *</label>
                                            <input type="text" class="form-control" id="admin_name" name="admin_name" 
                                                   value="<?php echo htmlspecialchars($_POST['admin_name'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="admin_email" class="form-label">Admin Email *</label>
                                            <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                                   value="<?php echo htmlspecialchars($_POST['admin_email'] ?? ''); ?>" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="admin_password" class="form-label">Password *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                                   minlength="8" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                <i class="fas fa-eye" id="passwordIcon"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Minimum 8 characters</small>
                                    </div>

                                    <div class="mb-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="terms" required>
                                            <label class="form-check-label" for="terms">
                                                I agree to the <a href="#" target="_blank">Terms of Service</a> and 
                                                <a href="#" target="_blank">Privacy Policy</a> *
                                            </label>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-3" id="submitBtn">
                                        <i class="fas fa-rocket me-2"></i>
                                        Start Free Trial (DEBUG)
                                    </button>
                                </form>

                                <div class="text-center">
                                    <small class="text-muted">
                                        Already have an account? 
                                        <a href="platform-admin/" class="text-decoration-none">Sign in here</a>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        console.log('DEBUG: JavaScript loaded');
        
        function togglePassword() {
            console.log('DEBUG: togglePassword called');
            const passwordInput = document.getElementById('admin_password');
            const passwordIcon = document.getElementById('passwordIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                passwordIcon.className = 'fas fa-eye';
            }
        }

        // Auto-generate subdomain from company name
        document.getElementById('company_name').addEventListener('input', function() {
            console.log('DEBUG: Company name changed:', this.value);
            const companyName = this.value.toLowerCase()
                .replace(/[^a-z0-9\s]/g, '')
                .replace(/\s+/g, '-')
                .substring(0, 20);
            
            if (companyName && !document.getElementById('subdomain').value) {
                document.getElementById('subdomain').value = companyName;
                console.log('DEBUG: Auto-generated subdomain:', companyName);
            }
        });

        // Validate subdomain format
        document.getElementById('subdomain').addEventListener('input', function() {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9-]/g, '');
            console.log('DEBUG: Subdomain formatted:', this.value);
        });
        
        // Debug form submission
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            console.log('DEBUG: Form submit event triggered');
            console.log('DEBUG: Form data:', new FormData(this));
            
            // Check if all required fields are filled
            const requiredFields = ['company_name', 'subdomain', 'admin_name', 'admin_email', 'admin_password'];
            let allFilled = true;
            
            requiredFields.forEach(field => {
                const input = document.querySelector(`[name="${field}"]`);
                if (!input.value.trim()) {
                    console.log('DEBUG: Missing required field:', field);
                    allFilled = false;
                }
            });
            
            // Check terms checkbox
            const termsCheck = document.getElementById('terms');
            if (!termsCheck.checked) {
                console.log('DEBUG: Terms not checked');
                allFilled = false;
            }
            
            if (!allFilled) {
                console.log('DEBUG: Form validation failed');
                e.preventDefault();
                alert('Please fill all required fields and accept the terms.');
                return false;
            }
            
            console.log('DEBUG: Form validation passed, submitting...');
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
            document.getElementById('submitBtn').disabled = true;
        });
        
        console.log('DEBUG: All event listeners attached');
    </script>
</body>
</html>

<?php
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>