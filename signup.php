<?php
/**
 * Subscription Signup Handler
 * Handles customer registration and subscription creation
 */

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Increase execution time for tenant creation (file copying takes time)
set_time_limit(300); // 5 minutes

require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/DatabaseManager.php';
require_once __DIR__ . '/shared/classes/TenantManager.php';
require_once __DIR__ . '/shared/classes/SubscriptionPlanManager.php';
require_once __DIR__ . '/shared/classes/PaymentGatewayManager.php';
require_once __DIR__ . '/shared/classes/EmailService.php';
require_once __DIR__ . '/shared/utils/currency_helper.php';

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleSubscriptionSignup();
}

function handleSubscriptionSignup() {
    global $error; // Make error variable global so it can be accessed in the HTML
    
    try {
        // Debug: Log that function was called
        error_log("=== SIGNUP PROCESS STARTED ===");
        error_log("POST data: " . print_r($_POST, true));
        
        // Validate required fields
        $requiredFields = ['plan', 'company_name', 'admin_name', 'admin_email', 'admin_password', 'subdomain'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                error_log("Missing field: $field");
                throw new Exception("Please fill in all required fields. Missing: " . ucwords(str_replace('_', ' ', $field)));
            }
        }

        $plan = $_POST['plan'];
        $companyName = trim($_POST['company_name']);
        $adminName = trim($_POST['admin_name']);
        $adminEmail = trim($_POST['admin_email']);
        $adminPassword = $_POST['admin_password'];
        $subdomain = strtolower(trim($_POST['subdomain']));

        error_log("Processing signup for: Company=$companyName, Email=$adminEmail, Subdomain=$subdomain");

        // Split admin name into first and last name
        $nameParts = explode(' ', $adminName, 2);
        $adminFirstName = $nameParts[0];
        $adminLastName = isset($nameParts[1]) ? $nameParts[1] : '';

        // Validate plan exists
        if (!isset(SUBSCRIPTION_PLANS[$plan])) {
            error_log("Invalid plan selected: $plan");
            throw new Exception("Invalid subscription plan selected.");
        }
        error_log("Plan validated: $plan");

        // Validate email format
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("Invalid email format: $adminEmail");
            throw new Exception("Please enter a valid email address.");
        }
        error_log("Email format validated");

        // Validate subdomain format
        if (!preg_match('/^[a-z0-9][a-z0-9-]*[a-z0-9]$/', $subdomain) || strlen($subdomain) < 3) {
            error_log("Invalid subdomain format: $subdomain");
            throw new Exception("Subdomain must be at least 3 characters and contain only letters, numbers, and hyphens.");
        }
        error_log("Subdomain format validated");

        // Initialize managers
        error_log("Initializing managers");
        $tenantManager = new TenantManager();
        $subscriptionManager = new SubscriptionPlanManager();
        $emailService = new EmailService();
        error_log("Managers initialized successfully");

        // Check if subdomain is available
        error_log("Checking subdomain availability: $subdomain");
        if (!$tenantManager->isSubdomainAvailable($subdomain)) {
            error_log("Subdomain already taken: $subdomain");
            throw new Exception("Subdomain '$subdomain' is already taken. Please choose another.");
        }
        error_log("Subdomain is available");

        // Check if email is already registered
        error_log("Checking email uniqueness: $adminEmail");
        if ($tenantManager->emailExists($adminEmail)) {
            error_log("Email already registered: $adminEmail");
            throw new Exception("An account with this email address already exists.");
        }
        error_log("Email is available");

        // Create tenant
        error_log("Creating tenant for: $companyName");
        $tenantData = [
            'company_name' => $companyName,
            'subdomain' => $subdomain,
            'admin_first_name' => $adminFirstName,
            'admin_last_name' => $adminLastName,
            'admin_email' => $adminEmail,
            'admin_password' => $adminPassword, // Will be hashed by TenantManager
            'subscription_plan' => $plan
        ];

        $tenantResult = $tenantManager->createTenant($tenantData, false); // Don't auto-generate credentials
        
        if (!$tenantResult || !isset($tenantResult['tenant_id'])) {
            error_log("Failed to create tenant - no tenant_id returned");
            throw new Exception("Failed to create your account. Please try again or contact support.");
        }
        
        $tenantId = $tenantResult['tenant_id'];
        error_log("✓ Tenant created successfully with ID: $tenantId");

        // Send welcome email (simple version for now)
        try {
            error_log("Attempting to send welcome email to: $adminEmail");
            $to = $adminEmail;
            $subject = "Welcome to ePaper SaaS Platform";
            $message = "Hello $adminName,\n\nYour account has been created successfully!\n\nSubdomain: $subdomain\nEmail: $adminEmail\n\nYou can login at: " . PLATFORM_BASE_URL . "login.php\n\nBest regards,\nePaper SaaS Team";
            $headers = "From: noreply@epapersaas.com";
            
            mail($to, $subject, $message, $headers);
            error_log("✓ Welcome email sent successfully");
        } catch (Exception $e) {
            // Email failed, but continue
            error_log("⚠ Failed to send welcome email: " . $e->getMessage());
        }

        // Redirect to success page
        error_log("=== SIGNUP PROCESS COMPLETED SUCCESSFULLY ===");
        error_log("Redirecting to success page for tenant: $subdomain");
        header('Location: signup-success.php?tenant=' . urlencode($subdomain) . '&email=' . urlencode($adminEmail));
        exit;

    } catch (Exception $e) {
        error_log("=== SIGNUP PROCESS FAILED ===");
        error_log("Error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $error = $e->getMessage();

    } catch (Exception $e) {
        error_log("Signup error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $error = $e->getMessage();
    }
}

/**
 * Helper function to format bytes into readable format
 */
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// Get selected plan from URL parameter
$selectedPlan = $_GET['plan'] ?? 'basic';
if (!isset(SUBSCRIPTION_PLANS[$selectedPlan])) {
    $selectedPlan = 'basic';
}

$planDetails = SUBSCRIPTION_PLANS[$selectedPlan];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - ePaper SaaS Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .signup-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        .signup-card {
            background: white;
            border-radius: 15px;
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
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="container">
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
                                    
                                    <div class="text-center mb-4">
                                        <h6 class="fw-bold"><?php echo $planDetails['name']; ?> Plan</h6>
                                        <div class="h4 text-primary fw-bold">
                                            <?php echo formatCurrency($planDetails['price_monthly'], false); ?>
                                            <small class="text-muted fs-6">/month</small>
                                        </div>
                                    </div>

                                    <ul class="list-unstyled">
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            <?php echo formatBytes($planDetails['storage_limit']); ?> Storage
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            <?php echo $planDetails['max_editions'] == -1 ? 'Unlimited' : $planDetails['max_editions']; ?> Editions
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            <?php echo $planDetails['max_categories'] == -1 ? 'Unlimited' : $planDetails['max_categories']; ?> Categories
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            <?php 
                                            $features = implode(', ', array_map(function($f) { 
                                                return ucwords(str_replace('_', ' ', $f)); 
                                            }, $planDetails['features']));
                                            echo $features;
                                            ?>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Signup Form -->
                            <div class="col-md-8 p-4">
                                <h3 class="mb-4">Create Your Account</h3>
                                
                                <?php if (isset($error) && !empty($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="fas fa-exclamation-circle me-2"></i>
                                        <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <!-- Loading Overlay -->
                                <div id="loadingOverlay" style="display: none; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.95); z-index: 1000; border-radius: 15px;">
                                    <div class="d-flex flex-column align-items-center justify-content-center h-100">
                                        <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <h5 class="text-primary">Creating Your Account...</h5>
                                        <p class="text-muted">Please wait while we set up your ePaper platform</p>
                                        <div class="progress" style="width: 300px; height: 8px;">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>

                                <form method="POST" action="signup.php?plan=<?php echo urlencode($selectedPlan); ?>" id="signupForm" onsubmit="showLoading()">
                                    <input type="hidden" name="plan" value="<?php echo htmlspecialchars($selectedPlan); ?>">
                                    
                                    <div class="mb-3">
                                        <label for="company_name" class="form-label">Company Name</label>
                                        <input type="text" class="form-control" id="company_name" name="company_name" 
                                               value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>" 
                                               required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="subdomain" class="form-label">Subdomain</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="subdomain" name="subdomain" 
                                                   value="<?php echo isset($_POST['subdomain']) ? htmlspecialchars($_POST['subdomain']) : ''; ?>" 
                                                   pattern="[a-z0-9][a-z0-9-]*[a-z0-9]" minlength="3" required>
                                            <span class="input-group-text">.<?php echo PLATFORM_DOMAIN; ?></span>
                                        </div>
                                        <small class="form-text text-muted">Choose a unique subdomain for your ePaper site</small>
                                    </div>

                                    <div class="mb-3">
                                        <label for="admin_name" class="form-label">Admin Name</label>
                                        <input type="text" class="form-control" id="admin_name" name="admin_name" 
                                               value="<?php echo isset($_POST['admin_name']) ? htmlspecialchars($_POST['admin_name']) : ''; ?>" 
                                               required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="admin_email" class="form-label">Admin Email</label>
                                        <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                               value="<?php echo isset($_POST['admin_email']) ? htmlspecialchars($_POST['admin_email']) : ''; ?>" 
                                               required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="admin_password" class="form-label">Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                                   minlength="<?php echo PASSWORD_MIN_LENGTH; ?>" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                <i class="fas fa-eye" id="passwordIcon"></i>
                                            </button>
                                        </div>
                                        <small class="form-text text-muted">Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters</small>
                                    </div>

                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="terms" required>
                                        <label class="form-check-label" for="terms">
                                            I agree to the <a href="#" target="_blank">Terms of Service</a> and 
                                            <a href="#" target="_blank">Privacy Policy</a>
                                        </label>
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100 py-2">
                                        <i class="fas fa-rocket me-2"></i>
                                        Start My Free Trial
                                    </button>
                                </form>

                                <div class="text-center mt-3">
                                    <small class="text-muted">
                                        Already have an account? <a href="login.php">Sign In</a>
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
        function showLoading() {
            // Show loading overlay when form is submitted
            document.getElementById('loadingOverlay').style.display = 'block';
            // Disable submit button to prevent double submission
            const submitBtn = document.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating Account...';
            return true; // Allow form submission to continue
        }

        function togglePassword() {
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
            const companyName = this.value.toLowerCase()
                .replace(/[^a-z0-9\s]/g, '')
                .replace(/\s+/g, '-')
                .substring(0, 20);
            
            if (companyName && !document.getElementById('subdomain').value) {
                document.getElementById('subdomain').value = companyName;
            }
        });

        // Validate subdomain format
        document.getElementById('subdomain').addEventListener('input', function() {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9-]/g, '');
        });
    </script>
</body>
</html>
