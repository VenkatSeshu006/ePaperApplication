<?php
/**
 * ePaper SaaS Platform - Main Entry Point
 * Handles routing between platform admin and tenant sites
 */

// Enable error reporting for debugging
if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/TenantManager.php';

// Debug mode - set to true to see routing debug info
$debugMode = isset($_GET['debug']) && $_GET['debug'] === '1';

if ($debugMode) {
    echo "<pre>";
    echo "=== ROUTING DEBUG ===\n";
    echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
    echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "\n";
}

// Get the requested path
$requestUri = $_SERVER['REQUEST_URI'];
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Clean up path
$requestPath = trim($requestPath, '/');
$pathParts = explode('/', $requestPath);

if ($debugMode) {
    echo "Cleaned Path: $requestPath\n";
    echo "Path Parts: " . implode(' | ', $pathParts) . "\n";
    echo "===================\n";
    echo "</pre>";
}

// Skip routing for actual files (images, css, js, etc.)
$fileExtension = pathinfo($requestPath, PATHINFO_EXTENSION);
$skipExtensions = ['php', 'css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot'];
if ($fileExtension && in_array(strtolower($fileExtension), $skipExtensions) && $pathParts[0] !== 'pricing.php' && $pathParts[0] !== 'checkout.php' && $pathParts[0] !== 'signup.php') {
    // Let Apache handle actual files
    return false;
}

// Determine routing
if (empty($requestPath) || $requestPath === 'index.php') {
    // Show platform homepage/landing page
    showPlatformHomepage();
} elseif ($pathParts[0] === 'platform-admin') {
    // Route to platform admin
    routeToPlatformAdmin();
} elseif ($pathParts[0] === 'pricing.php' || $pathParts[0] === 'pricing') {
    // Route to pricing page
    include __DIR__ . '/pricing.php';
    exit;
} elseif ($pathParts[0] === 'checkout.php' || $pathParts[0] === 'checkout') {
    // Route to checkout page
    include __DIR__ . '/checkout.php';
    exit;
} elseif ($pathParts[0] === 'signup.php' || $pathParts[0] === 'signup') {
    // Route to signup page
    include __DIR__ . '/signup.php';
    exit;
} elseif (!empty($pathParts[0])) {
    // Try to route to tenant by path: /tenant_name or /tenant_name/admin
    $tenantIdentifier = $pathParts[0];
    $isAdminRequest = isset($pathParts[1]) && $pathParts[1] === 'admin';
    routeToTenantByPath($tenantIdentifier, $isAdminRequest, array_slice($pathParts, $isAdminRequest ? 2 : 1));
} else {
    // Show 404
    show404();
}

function showPlatformHomepage() {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ePaper SaaS Platform - Digital Newspaper Solution</title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
        <style>
            .hero-section {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 100px 0;
            }
            .feature-icon {
                font-size: 3rem;
                color: #667eea;
                margin-bottom: 1rem;
            }
            .pricing-card {
                border: none;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                border-radius: 15px;
                transition: transform 0.3s;
            }
            .pricing-card:hover {
                transform: translateY(-5px);
            }
            .btn-primary {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
                border-radius: 25px;
            }
        </style>
    </head>
    <body>
        <!-- Navigation -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-bold" href="#">
                    <i class="fas fa-newspaper text-primary"></i> ePaper SaaS
                </a>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="platform-admin/">Platform Admin</a>
                    <a class="btn btn-primary ms-2" href="#contact">Get Started</a>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero-section text-center">
            <div class="container">
                <h1 class="display-4 fw-bold mb-4">Transform Your Digital Newspaper Publishing</h1>
                <p class="lead mb-5">Powerful SaaS platform for digital newspaper management with multi-tenancy, subscription billing, and advanced features.</p>
                <a href="#features" class="btn btn-light btn-lg me-3">Learn More</a>
                <a href="#pricing" class="btn btn-outline-light btn-lg">View Pricing</a>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="py-5">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="fw-bold">Powerful Features</h2>
                    <p class="text-muted">Everything you need to run a successful digital newspaper platform</p>
                </div>
                <div class="row g-4">
                    <div class="col-md-4 text-center">
                        <i class="fas fa-users feature-icon"></i>
                        <h4>Multi-Tenant Architecture</h4>
                        <p class="text-muted">Isolated tenant environments with custom domains and branding</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <i class="fas fa-credit-card feature-icon"></i>
                        <h4>Subscription Billing</h4>
                        <p class="text-muted">Automated billing with Stripe integration and multiple pricing plans</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <i class="fas fa-chart-bar feature-icon"></i>
                        <h4>Advanced Analytics</h4>
                        <p class="text-muted">Comprehensive analytics and reporting for platform insights</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <i class="fas fa-newspaper feature-icon"></i>
                        <h4>Digital Publishing</h4>
                        <p class="text-muted">Complete digital newspaper management with clipping and sharing</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <i class="fas fa-hdd feature-icon"></i>
                        <h4>Storage Management</h4>
                        <p class="text-muted">Intelligent storage quotas and usage tracking per tenant</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <i class="fas fa-life-ring feature-icon"></i>
                        <h4>24/7 Support</h4>
                        <p class="text-muted">Dedicated support with ticketing system and priority assistance</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pricing Section -->
        <section id="pricing" class="py-5 bg-light">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="fw-bold">Simple, Transparent Pricing</h2>
                    <p class="text-muted">Choose the plan that fits your needs</p>
                </div>
                <div class="row g-4">
                    <?php foreach (SUBSCRIPTION_PLANS as $key => $plan): ?>
                    <div class="col-md-4">
                        <div class="card pricing-card h-100">
                            <div class="card-body text-center p-4">
                                <h5 class="card-title fw-bold"><?php echo $plan['name']; ?></h5>
                                <div class="display-6 fw-bold text-primary mb-3">
                                    $<?php echo number_format($plan['price_monthly'], 0); ?>
                                    <small class="text-muted fs-6">/month</small>
                                </div>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i><?php echo formatBytes($plan['storage_limit']); ?> Storage</li>
                                    <li><i class="fas fa-check text-success me-2"></i><?php echo $plan['max_editions'] == -1 ? 'Unlimited' : $plan['max_editions']; ?> Editions</li>
                                    <li><i class="fas fa-check text-success me-2"></i><?php echo $plan['max_categories'] == -1 ? 'Unlimited' : $plan['max_categories']; ?> Categories</li>
                                    <li><i class="fas fa-check text-success me-2"></i><?php echo $plan['analytics_retention_days'] == -1 ? 'Unlimited' : $plan['analytics_retention_days'] . ' days'; ?> Analytics</li>
                                </ul>
                                <a href="signup.php?plan=<?php echo $key; ?>" class="btn btn-primary w-100">Get Started</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="py-5">
            <div class="container">
                <div class="text-center">
                    <h2 class="fw-bold mb-4">Ready to Get Started?</h2>
                    <p class="lead mb-4">Contact us to set up your digital newspaper platform today</p>
                    <a href="mailto:sales@epaperplatform.com" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-envelope me-2"></i>Contact Sales
                    </a>
                    <a href="platform-admin/" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-cog me-2"></i>Platform Admin
                    </a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-dark text-white py-4">
            <div class="container">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-newspaper me-2"></i>ePaper SaaS Platform</h6>
                        <p class="small text-muted">Digital newspaper publishing solution</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small>&copy; <?php echo date('Y'); ?> ePaper SaaS Platform. All rights reserved.</small>
                    </div>
                </div>
            </div>
        </footer>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}

function routeToPlatformAdmin() {
    $adminPath = __DIR__ . '/platform-admin/';
    
    // Get the admin-specific path
    $requestUri = $_SERVER['REQUEST_URI'];
    $adminRequest = str_replace('/epaper-saas/platform-admin/', '', $requestUri);
    
    if (empty($adminRequest) || $adminRequest === 'index.php') {
        include $adminPath . 'index.php';
    } else {
        $filePath = $adminPath . $adminRequest;
        if (file_exists($filePath) && is_file($filePath)) {
            include $filePath;
        } else {
            show404();
        }
    }
}

function routeToTenant($subdomain) {
    try {
        $tenantManager = new TenantManager();
        $tenant = $tenantManager->getTenantBySubdomain($subdomain);
        
        if (!$tenant) {
            show404('Tenant not found');
            return;
        }
        
        // Set tenant context
        $tenantManager->setCurrentTenant($tenant['id']);
        
        // Include tenant application
        $tenantPath = TENANTS_PATH . $subdomain . '/';
        
        if (!is_dir($tenantPath)) {
            show404('Tenant application not found');
            return;
        }
        
        // Change to tenant directory and include their application
        chdir($tenantPath);
        include $tenantPath . 'index.php';
        
    } catch (Exception $e) {
        show404('Error loading tenant: ' . $e->getMessage());
    }
}

/**
 * Route to tenant using path-based routing
 * Example: /amrutha or /amrutha/admin
 */
function routeToTenantByPath($tenantIdentifier, $isAdminRequest = false, $additionalPath = []) {
    try {
        $tenantManager = new TenantManager();
        $tenant = $tenantManager->getTenantBySubdomain($tenantIdentifier);
        
        if (!$tenant) {
            show404("Tenant '$tenantIdentifier' not found");
            return;
        }
        
        // Set tenant context
        $tenantManager->setCurrentTenant($tenant['id']);
        
        // Build the ePaper application path
        $epaperBasePath = __DIR__ . '/ePaper/';
        
        if ($isAdminRequest) {
            // Admin request: /tenant_name/admin
            $adminIndexPath = $epaperBasePath . 'admin/index.php';
            
            if (!file_exists($adminIndexPath)) {
                show404('Tenant admin application not found');
                return;
            }
            
            // Set up environment for ePaper admin
            $_SERVER['SCRIPT_NAME'] = '/' . $tenantIdentifier . '/admin/index.php';
            $_SERVER['PHP_SELF'] = '/' . $tenantIdentifier . '/admin/index.php';
            
            // Define tenant-specific constants
            define('TENANT_SUBDOMAIN', $tenantIdentifier);
            define('TENANT_ID', $tenant['id']);
            define('TENANT_BASE_PATH', '/' . $tenantIdentifier . '/');
            define('TENANT_ADMIN_PATH', '/' . $tenantIdentifier . '/admin/');
            
            // Change working directory and include admin
            chdir($epaperBasePath . 'admin/');
            include $adminIndexPath;
            
        } else {
            // Public request: /tenant_name
            $publicIndexPath = $epaperBasePath . 'public/index.php';
            
            if (!file_exists($publicIndexPath)) {
                show404('Tenant public application not found');
                return;
            }
            
            // Set up environment for ePaper public
            $_SERVER['SCRIPT_NAME'] = '/' . $tenantIdentifier . '/index.php';
            $_SERVER['PHP_SELF'] = '/' . $tenantIdentifier . '/index.php';
            
            // Define tenant-specific constants
            define('TENANT_SUBDOMAIN', $tenantIdentifier);
            define('TENANT_ID', $tenant['id']);
            define('TENANT_BASE_PATH', '/' . $tenantIdentifier . '/');
            
            // Change working directory and include public site
            chdir($epaperBasePath . 'public/');
            include $publicIndexPath;
        }
        
    } catch (Exception $e) {
        show404('Error loading tenant: ' . $e->getMessage());
    }
}

function trySubdomainRouting() {
    // For subdomain-based routing (would require server configuration)
    $host = $_SERVER['HTTP_HOST'];
    $subdomain = explode('.', $host)[0];
    
    // For now, just show 404
    show404();
}

function show404($message = 'Page Not Found') {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>404 - Page Not Found</title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
        <style>
            .error-page {
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
            }
        </style>
    </head>
    <body>
        <div class="error-page">
            <div class="text-center">
                <h1 class="display-1">404</h1>
                <h2><?php echo htmlspecialchars($message); ?></h2>
                <p class="lead">The page you're looking for doesn't exist.</p>
                <a href="/" class="btn btn-light btn-lg">Go Home</a>
            </div>
        </div>
    </body>
    </html>
    <?php
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>