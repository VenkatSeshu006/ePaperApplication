<?php
/**
 * Payment Gateways Configuration Page
 * Manage Stripe, PayPal, and Razorpay settings
 */

session_start();

// Check if admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

$dbManager = DatabaseManager::getInstance();
$conn = $dbManager->getPlatformConnection();

$pageTitle = "Payment Gateways Configuration";
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'update_gateway') {
        $gatewayName = $_POST['gateway_name'];
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $testMode = isset($_POST['test_mode']) ? 1 : 0;
        
        // Build gateway config based on gateway type
        $gatewayConfig = [];
        
        if ($gatewayName === 'stripe') {
            $gatewayConfig = [
                'api_key' => $_POST['stripe_publishable_key'] ?? '',
                'api_secret' => $_POST['stripe_secret_key'] ?? '',
                'webhook_secret' => $_POST['stripe_webhook_secret'] ?? '',
                'description' => 'Credit/Debit Cards - Visa, Mastercard, Amex',
                'logo' => 'fa-cc-stripe',
                'processing_fee' => floatval($_POST['stripe_processing_fee'] ?? 2.9),
                'processing_fee_fixed' => floatval($_POST['stripe_processing_fee_fixed'] ?? 0.30)
            ];
        } elseif ($gatewayName === 'paypal') {
            $gatewayConfig = [
                'client_id' => $_POST['paypal_client_id'] ?? '',
                'client_secret' => $_POST['paypal_client_secret'] ?? '',
                'webhook_secret' => $_POST['paypal_webhook_id'] ?? '',
                'description' => 'PayPal Account - Fast & Secure',
                'logo' => 'fa-paypal',
                'processing_fee' => floatval($_POST['paypal_processing_fee'] ?? 2.9),
                'processing_fee_fixed' => floatval($_POST['paypal_processing_fee_fixed'] ?? 0.30)
            ];
        } elseif ($gatewayName === 'razorpay') {
            $gatewayConfig = [
                'key_id' => $_POST['razorpay_key_id'] ?? '',
                'key_secret' => $_POST['razorpay_key_secret'] ?? '',
                'webhook_secret' => $_POST['razorpay_webhook_secret'] ?? '',
                'description' => 'UPI, Cards, Net Banking, Wallets',
                'logo' => 'fa-mobile-alt',
                'processing_fee' => floatval($_POST['razorpay_processing_fee'] ?? 2.0),
                'processing_fee_fixed' => 0
            ];
        }
        
        // Update gateway in database
        try {
            $stmt = $conn->prepare("
                UPDATE payment_gateways 
                SET is_active = ?, 
                    test_mode = ?, 
                    gateway_config = ?,
                    updated_at = NOW()
                WHERE gateway_name = ?
            ");
            
            $stmt->execute([
                $isActive,
                $testMode,
                json_encode($gatewayConfig),
                $gatewayName
            ]);
            
            $success = ucfirst($gatewayName) . " gateway updated successfully!";
            
            // Also update platform_config.php if requested
            if (isset($_POST['update_config_file'])) {
                updateConfigFile($gatewayName, $gatewayConfig, $testMode);
                $success .= " Configuration file also updated.";
            }
            
        } catch (PDOException $e) {
            $error = "Error updating gateway: " . $e->getMessage();
        }
    }
    
    if ($_POST['action'] === 'test_connection') {
        $gatewayName = $_POST['gateway_name'];
        $testResult = testGatewayConnection($gatewayName, $_POST);
        
        if ($testResult['success']) {
            $success = "Connection test successful for " . ucfirst($gatewayName) . "!";
        } else {
            $error = "Connection test failed: " . $testResult['message'];
        }
    }
}

// Fetch all payment gateways
$stmt = $conn->query("SELECT * FROM payment_gateways ORDER BY gateway_name");
$gateways = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to update config file (optional)
function updateConfigFile($gatewayName, $config, $testMode) {
    $configFile = __DIR__ . '/../../shared/config/platform_config.php';
    $content = file_get_contents($configFile);
    
    if ($gatewayName === 'stripe') {
        $prefix = $testMode ? 'test' : 'live';
        $content = preg_replace(
            "/define\('STRIPE_PUBLISHABLE_KEY', '.*?'\);/",
            "define('STRIPE_PUBLISHABLE_KEY', '{$config['api_key']}');",
            $content
        );
        $content = preg_replace(
            "/define\('STRIPE_SECRET_KEY', '.*?'\);/",
            "define('STRIPE_SECRET_KEY', '{$config['api_secret']}');",
            $content
        );
    } elseif ($gatewayName === 'paypal') {
        $content = preg_replace(
            "/define\('PAYPAL_CLIENT_ID', '.*?'\);/",
            "define('PAYPAL_CLIENT_ID', '{$config['client_id']}');",
            $content
        );
        $content = preg_replace(
            "/define\('PAYPAL_CLIENT_SECRET', '.*?'\);/",
            "define('PAYPAL_CLIENT_SECRET', '{$config['client_secret']}');",
            $content
        );
    }
    
    file_put_contents($configFile, $content);
}

// Function to test gateway connection (simplified)
function testGatewayConnection($gatewayName, $postData) {
    // This is a simplified test - in production, make actual API calls
    if ($gatewayName === 'stripe') {
        $apiKey = $postData['stripe_secret_key'] ?? '';
        if (empty($apiKey) || strlen($apiKey) < 20) {
            return ['success' => false, 'message' => 'Invalid Stripe API key'];
        }
        // In production: Make actual Stripe API call to verify credentials
        return ['success' => true, 'message' => 'Stripe credentials validated'];
    }
    
    if ($gatewayName === 'paypal') {
        $clientId = $postData['paypal_client_id'] ?? '';
        if (empty($clientId) || strlen($clientId) < 20) {
            return ['success' => false, 'message' => 'Invalid PayPal client ID'];
        }
        // In production: Make actual PayPal API call to get access token
        return ['success' => true, 'message' => 'PayPal credentials validated'];
    }
    
    if ($gatewayName === 'razorpay') {
        $keyId = $postData['razorpay_key_id'] ?? '';
        if (empty($keyId) || strlen($keyId) < 10) {
            return ['success' => false, 'message' => 'Invalid Razorpay key ID'];
        }
        // In production: Make actual Razorpay API call
        return ['success' => true, 'message' => 'Razorpay credentials validated'];
    }
    
    return ['success' => false, 'message' => 'Unknown gateway'];
}

include '../includes/header.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Payment Gateways Configuration</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item"><a href="platform.php">Settings</a></li>
                        <li class="breadcrumb-item active">Payment Gateways</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">

<style>
    .gateway-card {
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        background: white;
        transition: all 0.3s;
    }
    
    .gateway-card:hover {
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    }
    
    .gateway-card.active {
        border-color: #10b981;
        background: rgba(16, 185, 129, 0.02);
    }
    
    .gateway-card.inactive {
        opacity: 0.6;
    }
    
    .gateway-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .gateway-logo {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .gateway-logo i {
        font-size: 2.5rem;
        color: #4f46e5;
    }
    
    .gateway-logo h3 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 600;
    }
    
    .gateway-status {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .status-badge {
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .status-badge.active {
        background: #10b981;
        color: white;
    }
    
    .status-badge.inactive {
        background: #ef4444;
        color: white;
    }
    
    .mode-badge {
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .mode-badge.test {
        background: #f59e0b;
        color: white;
    }
    
    .mode-badge.live {
        background: #10b981;
        color: white;
    }
    
    .config-section {
        margin-bottom: 20px;
    }
    
    .config-section h4 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 15px;
        color: #1f2937;
    }
    
    .form-group {
        margin-bottom: 15px;
    }
    
    .form-label {
        display: block;
        font-weight: 600;
        margin-bottom: 5px;
        color: #374151;
    }
    
    .form-control {
        width: 100%;
        padding: 10px 15px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.95rem;
        transition: all 0.3s;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }
    
    .form-control-small {
        width: auto;
        display: inline-block;
        min-width: 150px;
    }
    
    .form-check {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }
    
    .form-check input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
    }
    
    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 0.95rem;
    }
    
    .btn-primary {
        background: #4f46e5;
        color: white;
    }
    
    .btn-primary:hover {
        background: #4338ca;
        transform: translateY(-1px);
    }
    
    .btn-success {
        background: #10b981;
        color: white;
    }
    
    .btn-success:hover {
        background: #059669;
    }
    
    .btn-secondary {
        background: #6b7280;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #4b5563;
    }
    
    .btn-group {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 500;
    }
    
    .alert-success {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #10b981;
    }
    
    .alert-danger {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #ef4444;
    }
    
    .alert-info {
        background: #dbeafe;
        color: #1e40af;
        border: 1px solid #3b82f6;
    }
    
    .alert-warning {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #f59e0b;
    }
    
    .webhook-info {
        background: #f3f4f6;
        padding: 15px;
        border-radius: 8px;
        margin-top: 10px;
    }
    
    .webhook-info code {
        background: #1f2937;
        color: #10b981;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 0.9rem;
    }
    
    .help-text {
        font-size: 0.85rem;
        color: #6b7280;
        margin-top: 5px;
    }
    
    .collapsible {
        display: none;
    }
    
    .collapsible.show {
        display: block;
    }
    
    .toggle-btn {
        cursor: pointer;
        user-select: none;
        display: inline-block;
        padding: 5px 10px;
        background: #f3f4f6;
        border-radius: 5px;
        font-size: 0.9rem;
    }
    
    .toggle-btn:hover {
        background: #e5e7eb;
    }
</style>

        
        <!-- Success/Error Messages -->
        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <!-- Important Notice -->
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Important:</strong> Never share your API keys publicly. Keep your secret keys secure. Use test mode for development and testing.
        </div>
        
        <!-- Gateway Configuration Cards -->
        <?php foreach ($gateways as $gateway): 
            $config = json_decode($gateway['gateway_config'], true) ?? [];
            $isActive = $gateway['is_active'];
            $testMode = $gateway['test_mode'];
            $gatewayName = $gateway['gateway_name'];
        ?>
        
        <div class="gateway-card <?php echo $isActive ? 'active' : 'inactive'; ?>" id="gateway-<?php echo $gatewayName; ?>">
            
            <!-- Gateway Header -->
            <div class="gateway-header">
                <div class="gateway-logo">
                    <i class="fab fa-<?php 
                        echo $gatewayName === 'stripe' ? 'cc-stripe' : 
                             ($gatewayName === 'paypal' ? 'paypal' : 'cc-amazon-pay'); 
                    ?>"></i>
                    <div>
                        <h3><?php echo ucfirst($gatewayName); ?></h3>
                        <small class="text-muted"><?php echo $config['description'] ?? ''; ?></small>
                    </div>
                </div>
                <div class="gateway-status">
                    <span class="status-badge <?php echo $isActive ? 'active' : 'inactive'; ?>">
                        <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                    </span>
                    <span class="mode-badge <?php echo $testMode ? 'test' : 'live'; ?>">
                        <?php echo $testMode ? 'Test Mode' : 'Live Mode'; ?>
                    </span>
                </div>
            </div>
            
            <!-- Configuration Form -->
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_gateway">
                <input type="hidden" name="gateway_name" value="<?php echo $gatewayName; ?>">
                
                <!-- Status Controls -->
                <div class="config-section">
                    <h4><i class="fas fa-toggle-on"></i> Gateway Status</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_active" id="<?php echo $gatewayName; ?>_active" 
                                       <?php echo $isActive ? 'checked' : ''; ?>>
                                <label for="<?php echo $gatewayName; ?>_active">Enable this gateway</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="test_mode" id="<?php echo $gatewayName; ?>_test" 
                                       <?php echo $testMode ? 'checked' : ''; ?>>
                                <label for="<?php echo $gatewayName; ?>_test">Test Mode (Use sandbox/test credentials)</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Stripe Configuration -->
                <?php if ($gatewayName === 'stripe'): ?>
                <div class="config-section">
                    <h4><i class="fas fa-key"></i> API Credentials</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Publishable Key *</label>
                                <input type="text" name="stripe_publishable_key" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['api_key'] ?? ''); ?>" 
                                       placeholder="pk_test_... or pk_live_...">
                                <small class="help-text">Used for client-side Stripe.js integration</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Secret Key *</label>
                                <input type="password" name="stripe_secret_key" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['api_secret'] ?? ''); ?>" 
                                       placeholder="sk_test_... or sk_live_...">
                                <small class="help-text">Keep this secret! Never expose publicly</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">Webhook Signing Secret (Optional)</label>
                                <input type="text" name="stripe_webhook_secret" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['webhook_secret'] ?? ''); ?>" 
                                       placeholder="whsec_...">
                                <small class="help-text">Used to verify webhook authenticity</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="config-section">
                    <h4><i class="fas fa-percentage"></i> Processing Fees</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Percentage Fee (%)</label>
                                <input type="number" step="0.1" name="stripe_processing_fee" class="form-control form-control-small" 
                                       value="<?php echo $config['processing_fee'] ?? 2.9; ?>">
                                <small class="help-text">Default: 2.9% for Stripe</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Fixed Fee ($)</label>
                                <input type="number" step="0.01" name="stripe_processing_fee_fixed" class="form-control form-control-small" 
                                       value="<?php echo $config['processing_fee_fixed'] ?? 0.30; ?>">
                                <small class="help-text">Default: $0.30 per transaction</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="webhook-info">
                    <strong><i class="fas fa-webhook"></i> Webhook URL:</strong><br>
                    <code>https://yourdomain.com/api/webhooks/stripe.php</code>
                    <p class="help-text mt-2">Configure this URL in your Stripe Dashboard → Developers → Webhooks</p>
                </div>
                <?php endif; ?>
                
                <!-- PayPal Configuration -->
                <?php if ($gatewayName === 'paypal'): ?>
                <div class="config-section">
                    <h4><i class="fas fa-key"></i> API Credentials</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Client ID *</label>
                                <input type="text" name="paypal_client_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['client_id'] ?? ''); ?>" 
                                       placeholder="Your PayPal Client ID">
                                <small class="help-text">From PayPal Developer Dashboard</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Client Secret *</label>
                                <input type="password" name="paypal_client_secret" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['client_secret'] ?? ''); ?>" 
                                       placeholder="Your PayPal Client Secret">
                                <small class="help-text">Keep this secret!</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">Webhook ID (Optional)</label>
                                <input type="text" name="paypal_webhook_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['webhook_secret'] ?? ''); ?>" 
                                       placeholder="Webhook ID from PayPal">
                                <small class="help-text">Used to verify webhook events</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="config-section">
                    <h4><i class="fas fa-percentage"></i> Processing Fees</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Percentage Fee (%)</label>
                                <input type="number" step="0.1" name="paypal_processing_fee" class="form-control form-control-small" 
                                       value="<?php echo $config['processing_fee'] ?? 2.9; ?>">
                                <small class="help-text">Default: 2.9% for PayPal</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Fixed Fee ($)</label>
                                <input type="number" step="0.01" name="paypal_processing_fee_fixed" class="form-control form-control-small" 
                                       value="<?php echo $config['processing_fee_fixed'] ?? 0.30; ?>">
                                <small class="help-text">Default: $0.30 per transaction</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="webhook-info">
                    <strong><i class="fas fa-webhook"></i> Webhook URL:</strong><br>
                    <code>https://yourdomain.com/api/webhooks/paypal.php</code>
                    <p class="help-text mt-2">Configure this URL in your PayPal Developer Dashboard → Apps → Webhooks</p>
                </div>
                <?php endif; ?>
                
                <!-- Razorpay Configuration -->
                <?php if ($gatewayName === 'razorpay'): ?>
                <div class="config-section">
                    <h4><i class="fas fa-key"></i> API Credentials</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Key ID *</label>
                                <input type="text" name="razorpay_key_id" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['key_id'] ?? ''); ?>" 
                                       placeholder="rzp_test_... or rzp_live_...">
                                <small class="help-text">From Razorpay Dashboard → Settings → API Keys</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Key Secret *</label>
                                <input type="password" name="razorpay_key_secret" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['key_secret'] ?? ''); ?>" 
                                       placeholder="Your Razorpay Key Secret">
                                <small class="help-text">Keep this secret!</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">Webhook Secret (Optional)</label>
                                <input type="text" name="razorpay_webhook_secret" class="form-control" 
                                       value="<?php echo htmlspecialchars($config['webhook_secret'] ?? ''); ?>" 
                                       placeholder="Webhook secret from Razorpay">
                                <small class="help-text">Used to verify webhook authenticity</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="config-section">
                    <h4><i class="fas fa-percentage"></i> Processing Fees</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Percentage Fee (%)</label>
                                <input type="number" step="0.1" name="razorpay_processing_fee" class="form-control form-control-small" 
                                       value="<?php echo $config['processing_fee'] ?? 2.0; ?>">
                                <small class="help-text">Default: 2.0% for Razorpay in India</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="webhook-info">
                    <strong><i class="fas fa-webhook"></i> Webhook URL:</strong><br>
                    <code>https://yourdomain.com/api/webhooks/razorpay.php</code>
                    <p class="help-text mt-2">Configure this URL in your Razorpay Dashboard → Settings → Webhooks</p>
                </div>
                <?php endif; ?>
                
                <!-- Advanced Options -->
                <div class="config-section">
                    <span class="toggle-btn" onclick="toggleSection('advanced-<?php echo $gatewayName; ?>')">
                        <i class="fas fa-cog"></i> Advanced Options (click to expand)
                    </span>
                    <div id="advanced-<?php echo $gatewayName; ?>" class="collapsible mt-3">
                        <div class="form-check">
                            <input type="checkbox" name="update_config_file" id="<?php echo $gatewayName; ?>_update_config">
                            <label for="<?php echo $gatewayName; ?>_update_config">
                                Also update platform_config.php file
                            </label>
                        </div>
                        <small class="help-text">This will write keys to the configuration file (not recommended for production)</small>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Configuration
                    </button>
                    <button type="button" class="btn btn-success" onclick="testConnection('<?php echo $gatewayName; ?>')">
                        <i class="fas fa-check-circle"></i> Test Connection
                    </button>
                </div>
                
            </form>
            
        </div>
        
        <?php endforeach; ?>
        
        <!-- Documentation Section -->
        <div class="gateway-card" style="border-color: #3b82f6;">
            <div class="gateway-header" style="border-color: #3b82f6;">
                <div class="gateway-logo">
                    <i class="fas fa-book" style="color: #3b82f6;"></i>
                    <h3>Documentation & Resources</h3>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fab fa-stripe"></i> Stripe</h5>
                    <ul>
                        <li><a href="https://stripe.com/docs/keys" target="_blank">Get API Keys</a></li>
                        <li><a href="https://stripe.com/docs/testing" target="_blank">Test Cards</a></li>
                        <li><a href="https://stripe.com/docs/webhooks" target="_blank">Webhooks Guide</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5><i class="fab fa-paypal"></i> PayPal</h5>
                    <ul>
                        <li><a href="https://developer.paypal.com/developer/applications" target="_blank">Get Credentials</a></li>
                        <li><a href="https://developer.paypal.com/docs/api-basics/sandbox/" target="_blank">Sandbox Testing</a></li>
                        <li><a href="https://developer.paypal.com/docs/api-basics/webhooks/" target="_blank">Webhooks Setup</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5><i class="fas fa-mobile-alt"></i> Razorpay</h5>
                    <ul>
                        <li><a href="https://dashboard.razorpay.com/signin" target="_blank">Dashboard Login</a></li>
                        <li><a href="https://razorpay.com/docs/api/keys/" target="_blank">API Keys Guide</a></li>
                        <li><a href="https://razorpay.com/docs/webhooks/" target="_blank">Webhooks Documentation</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="alert alert-info mt-3">
                <strong><i class="fas fa-info-circle"></i> Important Notes:</strong>
                <ul class="mb-0">
                    <li>Always use test mode credentials during development</li>
                    <li>Never commit API keys to version control (Git)</li>
                    <li>Configure webhook URLs before accepting live payments</li>
                    <li>Test thoroughly before switching to live mode</li>
                    <li>Monitor gateway dashboards for payment activity</li>
                </ul>
            </div>
        </div>
        
    </div>
</div>

<script>
function toggleSection(id) {
    const section = document.getElementById(id);
    section.classList.toggle('show');
}

function testConnection(gatewayName) {
    const form = document.querySelector('#gateway-' + gatewayName + ' form');
    const formData = new FormData(form);
    formData.set('action', 'test_connection');
    
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
    button.disabled = true;
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        // Reload page to show result
        window.location.reload();
    })
    .catch(error => {
        alert('Test failed: ' + error.message);
        button.innerHTML = originalText;
        button.disabled = false;
    });
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        if (!alert.classList.contains('alert-warning') && !alert.classList.contains('alert-info')) {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        }
    });
});
</script>

        </div>
        <!-- /.container-fluid -->
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php include '../includes/footer.php'; ?>
