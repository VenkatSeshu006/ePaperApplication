<?php
/**
 * Signup Success Page
 * Shows success message and next steps after successful registration
 */

require_once __DIR__ . '/shared/config/platform_config.php';

$subdomain = $_GET['tenant'] ?? '';
$email = $_GET['email'] ?? '';

if (empty($subdomain)) {
    header('Location: index.php');
    exit;
}

// Generate proper tenant URLs
$tenantPublicUrl = URLHelper::getTenantPublicUrl($subdomain);
$tenantAdminUrl = URLHelper::getTenantAdminUrl($subdomain);
$loginUrl = PLATFORM_BASE_URL . 'login.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to ePaper SaaS - Account Created Successfully</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .success-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            padding: 2rem 0;
        }
        .success-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            padding: 3rem;
        }
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1.5rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
        }
        .step-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            height: 100%;
        }
        .step-number {
            background: #667eea;
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin: 0 auto 1rem auto;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="success-card">
                        <i class="fas fa-check-circle success-icon"></i>
                        <h1 class="fw-bold mb-3">🎉 Welcome to ePaper SaaS!</h1>
                        <h4 class="text-muted mb-4">Your account has been created successfully</h4>
                        
                        <div class="alert alert-success mb-4">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Success!</strong> Your account is now active and ready to use.
                            <?php if (!empty($email)): ?>
                                <br><small>Confirmation email sent to: <strong><?php echo htmlspecialchars($email); ?></strong></small>
                            <?php endif; ?>
                        </div>

                        <!-- Login Credentials Box -->
                        <div class="alert alert-info mb-4">
                            <h6 class="fw-bold mb-2">
                                <i class="fas fa-key me-2"></i>
                                Your Login Credentials
                            </h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Email:</small>
                                    <div class="fw-bold"><?php echo htmlspecialchars($email); ?></div>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Password:</small>
                                    <div class="fw-bold">The password you just created</div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Action Button -->
                        <div class="d-grid gap-2 mb-4">
                            <a href="<?php echo $loginUrl; ?>" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Login Now to Your Dashboard
                            </a>
                        </div>

                        <!-- Account Details -->
                        <div class="row text-start mb-4">
                            <div class="col-md-6">
                                <div class="step-card">
                                    <h6 class="fw-bold mb-2">
                                        <i class="fas fa-globe text-primary me-2"></i>
                                        Your Newspaper URL
                                    </h6>
                                    <p class="mb-0">
                                        <a href="<?php echo $tenantPublicUrl; ?>" target="_blank" class="text-decoration-none">
                                            <?php echo $tenantPublicUrl; ?>
                                        </a>
                                    </p>
                                    <small class="text-muted">Your public newspaper website</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="step-card">
                                    <h6 class="fw-bold mb-2">
                                        <i class="fas fa-user-shield text-primary me-2"></i>
                                        Admin Dashboard
                                    </h6>
                                    <p class="mb-0">
                                        <a href="<?php echo $tenantAdminUrl; ?>" target="_blank" class="text-decoration-none">
                                            <?php echo $tenantAdminUrl; ?>
                                        </a>
                                    </p>
                                    <small class="text-muted">Manage your content and settings</small>
                                </div>
                            </div>
                        </div>

                        <!-- Next Steps -->
                        <h5 class="fw-bold mb-4">What's Next?</h5>
                        <div class="row mb-4">
                            <div class="col-md-4 mb-3">
                                <div class="step-card">
                                    <div class="step-number">1</div>
                                    <h6 class="fw-bold">Login to Dashboard</h6>
                                    <p class="small text-muted">Click the "Login Now" button above to access your admin dashboard</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="step-card">
                                    <div class="step-number">2</div>
                                    <h6 class="fw-bold">Setup Your Newspaper</h6>
                                    <p class="small text-muted">Customize branding, add categories, and upload your first edition</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="step-card">
                                    <div class="step-number">3</div>
                                    <h6 class="fw-bold">Go Live</h6>
                                    <p class="small text-muted">Publish your newspaper and share with readers</p>
                                </div>
                            </div>
                        </div>

                        <!-- Important Note -->
                        <div class="alert alert-warning mb-4">
                            <h6 class="fw-bold mb-2">
                                <i class="fas fa-info-circle me-2"></i>
                                Important: Save Your Login Information
                            </h6>
                            <ul class="mb-0 small">
                                <li><strong>Login URL:</strong> <a href="<?php echo $loginUrl; ?>" target="_blank"><?php echo $loginUrl; ?></a></li>
                                <li><strong>Your Email:</strong> <?php echo htmlspecialchars($email); ?></li>
                                <li><strong>Subdomain:</strong> <?php echo htmlspecialchars($subdomain); ?></li>
                            </ul>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center mb-3">
                            <a href="<?php echo $loginUrl; ?>" 
                               class="btn btn-primary btn-lg me-md-2">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Login Now
                            </a>
                            <a href="<?php echo $tenantPublicUrl; ?>" 
                               class="btn btn-outline-primary btn-lg" target="_blank">
                                <i class="fas fa-eye me-2"></i>
                                Preview Your Site
                            </a>
                        </div>

                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Login Instructions:</strong> Use your email address and password to login at 
                            <a href="<?php echo PLATFORM_BASE_URL; ?>login.php" class="alert-link"><?php echo PLATFORM_BASE_URL; ?>login.php</a>
                        </div>

                        <hr class="my-4">

                        <!-- Support Information -->
                        <div class="row text-start">
                            <div class="col-md-6">
                                <h6 class="fw-bold">
                                    <i class="fas fa-life-ring text-primary me-2"></i>
                                    Need Help?
                                </h6>
                                <ul class="list-unstyled small">
                                    <li><a href="#" class="text-decoration-none">📖 Getting Started Guide</a></li>
                                    <li><a href="#" class="text-decoration-none">❓ FAQ</a></li>
                                    <li><a href="#" class="text-decoration-none">💬 Contact Support</a></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold">
                                    <i class="fas fa-calendar text-primary me-2"></i>
                                    Trial Information
                                </h6>
                                <ul class="list-unstyled small">
                                    <li>✅ 14 days free trial</li>
                                    <li>✅ No credit card required</li>
                                    <li>✅ Cancel anytime</li>
                                    <li>✅ Full feature access</li>
                                </ul>
                            </div>
                        </div>

                        <div class="mt-4">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Your data is secure and backed up daily
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh page to check if tenant is ready (optional)
        let checkCount = 0;
        function checkTenantReady() {
            if (checkCount < 3) { // Check up to 3 times
                fetch('<?php echo TENANT_BASE_URL . $subdomain; ?>')
                    .then(response => {
                        if (response.ok) {
                            // Tenant is ready, maybe show a notification
                            console.log('Tenant is ready!');
                        }
                    })
                    .catch(() => {
                        // Still setting up
                    });
                checkCount++;
                if (checkCount < 3) {
                    setTimeout(checkTenantReady, 5000); // Check again in 5 seconds
                }
            }
        }
        
        // Start checking after 10 seconds
        setTimeout(checkTenantReady, 10000);
    </script>
</body>
</html>