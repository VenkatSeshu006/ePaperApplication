<?php
/**
 * Checkout Page - Payment Processing
 * Handles payment collection and tenant creation
 */

session_start();

require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/DatabaseManager.php';

// Get plan from URL
$plan = $_GET['plan'] ?? 'basic';
$billing = $_GET['billing'] ?? 'monthly';

// Validate plan
if (!isset(SUBSCRIPTION_PLANS[$plan])) {
    header('Location: pricing.php');
    exit;
}

$planDetails = SUBSCRIPTION_PLANS[$plan];
$price = ($billing === 'yearly') ? $planDetails['price_yearly'] : $planDetails['price_monthly'];

// Get database connection for checking if payment gateways are enabled
$dbManager = DatabaseManager::getInstance();
$platformConn = $dbManager->getPlatformConnection();

// Check which payment gateways are active
$stmt = $platformConn->query("SELECT gateway_name, is_active FROM payment_gateways WHERE is_active = 1");
$activeGateways = $stmt->fetchAll(PDO::FETCH_ASSOC);

$hasStripe = false;
$hasPayPal = false;
$hasRazorpay = false;

foreach ($activeGateways as $gateway) {
    if ($gateway['gateway_name'] === 'stripe') $hasStripe = true;
    if ($gateway['gateway_name'] === 'paypal') $hasPayPal = true;
    if ($gateway['gateway_name'] === 'razorpay') $hasRazorpay = true;
}

// If no gateways active, use default (all enabled for development)
if (!$hasStripe && !$hasPayPal && !$hasRazorpay) {
    $hasStripe = $hasPayPal = $hasRazorpay = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ePaper SaaS Platform</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Stripe JS -->
    <?php if ($hasStripe): ?>
    <script src="https://js.stripe.com/v3/"></script>
    <?php endif; ?>
    
    <!-- PayPal SDK -->
    <?php if ($hasPayPal): ?>
    <script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=USD&intent=subscription"></script>
    <?php endif; ?>
    
    <!-- Razorpay SDK -->
    <?php if ($hasRazorpay): ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <?php endif; ?>
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #10b981;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-bg: #f9fafb;
        }
        
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 40px 0;
        }
        
        .checkout-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .checkout-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .checkout-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .checkout-header p {
            color: #6b7280;
            font-size: 1.1rem;
        }
        
        .checkout-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-bg);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .payment-method-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .payment-method-option {
            flex: 1;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .payment-method-option:hover {
            border-color: var(--primary-color);
            background: rgba(79, 70, 229, 0.02);
        }
        
        .payment-method-option.active {
            border-color: var(--primary-color);
            background: rgba(79, 70, 229, 0.05);
        }
        
        .payment-method-option.active::after {
            content: '\f058';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 10px;
            right: 10px;
            color: var(--primary-color);
            font-size: 1.5rem;
        }
        
        .payment-method-option i {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        
        .payment-method-option .method-name {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .payment-form {
            display: none;
        }
        
        .payment-form.active {
            display: block;
        }
        
        #card-element {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
            background: white;
        }
        
        #card-element.StripeElement--focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        #card-errors {
            color: var(--danger-color);
            margin-top: 10px;
            font-size: 0.9rem;
        }
        
        .order-summary {
            position: sticky;
            top: 20px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid var(--light-bg);
        }
        
        .summary-item.total {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
            border-bottom: none;
            padding-top: 20px;
        }
        
        .plan-badge {
            display: inline-block;
            background: var(--primary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }
        
        .feature-list li {
            padding: 8px 0;
            color: #6b7280;
        }
        
        .feature-list li i {
            color: var(--secondary-color);
            margin-right: 10px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1rem;
            border: none;
            background: var(--primary-color);
            color: white;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .btn-submit:hover {
            background: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(79, 70, 229, 0.4);
        }
        
        .btn-submit:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }
        
        .security-badge {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: var(--light-bg);
            border-radius: 8px;
        }
        
        .security-badge i {
            color: var(--secondary-color);
            font-size: 1.5rem;
            margin-right: 10px;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
            margin-right: 8px;
        }
        
        #paypal-button-container {
            margin-top: 20px;
        }
        
        .upi-input-group {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .upi-input-group input {
            flex: 1;
        }
        
        @media (max-width: 768px) {
            .payment-method-selector {
                flex-direction: column;
            }
            
            .checkout-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    
    <div class="container checkout-container">
        
        <!-- Header -->
        <div class="checkout-header">
            <h1><i class="fas fa-shopping-cart"></i> Complete Your Order</h1>
            <p>You're just a few steps away from launching your digital newspaper</p>
        </div>
        
        <!-- Alert Messages -->
        <div id="alert-container"></div>
        
        <div class="row">
            
            <!-- Left Column - Forms -->
            <div class="col-lg-8">
                
                <!-- Account Information -->
                <div class="checkout-card">
                    <h2 class="section-title"><i class="fas fa-user"></i> Account Information</h2>
                    
                    <form id="checkout-form">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Company Name *</label>
                                <input type="text" class="form-control" id="company-name" name="company_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Subdomain *</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="subdomain" name="subdomain" required pattern="[a-z0-9-]+" placeholder="your-paper">
                                    <span class="input-group-text">.aumverse.local</span>
                                </div>
                                <small class="text-muted">Only lowercase letters, numbers, and hyphens</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Admin Name *</label>
                                <input type="text" class="form-control" id="admin-name" name="admin_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="admin-email" name="admin_email" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" id="admin-password" name="admin_password" required minlength="8">
                                <small class="text-muted">Minimum 8 characters</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirm-password" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number (Optional)</label>
                            <input type="tel" class="form-control" id="phone" name="phone">
                        </div>
                    </form>
                </div>
                
                <!-- Payment Method -->
                <div class="checkout-card">
                    <h2 class="section-title"><i class="fas fa-credit-card"></i> Payment Method</h2>
                    
                    <div class="payment-method-selector">
                        <?php if ($hasStripe): ?>
                        <div class="payment-method-option active" data-method="stripe">
                            <i class="fab fa-cc-stripe"></i>
                            <div class="method-name">Credit Card</div>
                            <small class="text-muted">Visa, Mastercard, Amex</small>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($hasPayPal): ?>
                        <div class="payment-method-option" data-method="paypal">
                            <i class="fab fa-paypal"></i>
                            <div class="method-name">PayPal</div>
                            <small class="text-muted">Fast & Secure</small>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($hasRazorpay): ?>
                        <div class="payment-method-option" data-method="razorpay">
                            <i class="fas fa-mobile-alt"></i>
                            <div class="method-name">UPI / Cards</div>
                            <small class="text-muted">Razorpay (India)</small>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Stripe Form -->
                    <?php if ($hasStripe): ?>
                    <div id="stripe-form" class="payment-form active">
                        <div class="mb-3">
                            <label class="form-label">Card Information</label>
                            <div id="card-element"></div>
                            <div id="card-errors" role="alert"></div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cardholder Name</label>
                                <input type="text" class="form-control" id="card-name" placeholder="John Doe">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Billing ZIP Code</label>
                                <input type="text" class="form-control" id="billing-zip" placeholder="12345">
                            </div>
                        </div>
                        
                        <button type="button" class="btn-submit" id="stripe-submit">
                            <i class="fas fa-lock"></i> Pay $<?php echo number_format($price, 2); ?> Securely
                        </button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- PayPal Form -->
                    <?php if ($hasPayPal): ?>
                    <div id="paypal-form" class="payment-form">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Click the PayPal button below to complete your payment securely.
                        </div>
                        <div id="paypal-button-container"></div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Razorpay Form -->
                    <?php if ($hasRazorpay): ?>
                    <div id="razorpay-form" class="payment-form">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Pay using UPI, Credit/Debit Cards, Net Banking, or Wallets.
                        </div>
                        
                        <button type="button" class="btn-submit" id="razorpay-submit">
                            <i class="fas fa-mobile-alt"></i> Pay ₹<?php echo number_format($price * 83, 2); ?> with Razorpay
                        </button>
                    </div>
                    <?php endif; ?>
                    
                    <div class="security-badge">
                        <i class="fas fa-shield-alt"></i>
                        <strong>Secure Payment</strong> - Your payment information is encrypted and secure
                    </div>
                </div>
                
            </div>
            
            <!-- Right Column - Order Summary -->
            <div class="col-lg-4">
                <div class="checkout-card order-summary">
                    <h2 class="section-title">Order Summary</h2>
                    
                    <div class="summary-item">
                        <span>
                            <strong><?php echo ucfirst($plan); ?> Plan</strong>
                            <br>
                            <span class="plan-badge"><?php echo ucfirst($billing); ?></span>
                        </span>
                        <span><strong>$<?php echo number_format($price, 2); ?></strong></span>
                    </div>
                    
                    <div class="summary-item">
                        <span>14-Day Free Trial</span>
                        <span class="text-success"><strong>FREE</strong></span>
                    </div>
                    
                    <div class="summary-item">
                        <span>Setup Fee</span>
                        <span class="text-success"><strong>$0.00</strong></span>
                    </div>
                    
                    <div class="summary-item total">
                        <span>Due Today</span>
                        <span class="text-success">$0.00</span>
                    </div>
                    
                    <div class="alert alert-success mt-3">
                        <i class="fas fa-calendar-check"></i> Your first payment of <strong>$<?php echo number_format($price, 2); ?></strong> will be charged on <strong><?php echo date('M j, Y', strtotime('+14 days')); ?></strong>
                    </div>
                    
                    <h3 class="section-title" style="font-size: 1.2rem; margin-top: 30px;">What's Included</h3>
                    <ul class="feature-list">
                        <?php
                        $features = [
                            'basic' => [
                                '5GB Storage Space',
                                '50 Editions per month',
                                '10 Categories',
                                'Basic Analytics Dashboard',
                                'Email Support'
                            ],
                            'professional' => [
                                '20GB Storage Space',
                                '200 Editions per month',
                                '50 Categories',
                                'Advanced Analytics',
                                'Priority Support',
                                'Custom Branding',
                                'API Access'
                            ],
                            'enterprise' => [
                                '100GB Storage Space',
                                'Unlimited Editions',
                                'Unlimited Categories',
                                'Full Analytics Suite',
                                'Dedicated Support',
                                'White Label',
                                'Custom Domain',
                                'SSO Integration'
                            ]
                        ];
                        
                        foreach ($features[$plan] as $feature) {
                            echo "<li><i class='fas fa-check-circle'></i> $feature</li>";
                        }
                        ?>
                    </ul>
                    
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-info-circle"></i> Cancel anytime during the trial with no charges
                    </div>
                </div>
            </div>
            
        </div>
        
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Configuration
        const config = {
            plan: '<?php echo $plan; ?>',
            billing: '<?php echo $billing; ?>',
            price: <?php echo $price; ?>,
            stripeKey: '<?php echo STRIPE_PUBLISHABLE_KEY; ?>'
        };
        
        let selectedPaymentMethod = 'stripe';
        let stripe, cardElement;
        
        // Initialize Stripe
        <?php if ($hasStripe): ?>
        stripe = Stripe(config.stripeKey);
        const elements = stripe.elements();
        cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#1f2937',
                    '::placeholder': {
                        color: '#9ca3af'
                    }
                }
            }
        });
        cardElement.mount('#card-element');
        
        cardElement.on('change', function(event) {
            const displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });
        <?php endif; ?>
        
        // Payment method selection
        document.querySelectorAll('.payment-method-option').forEach(option => {
            option.addEventListener('click', function() {
                // Update active state
                document.querySelectorAll('.payment-method-option').forEach(el => el.classList.remove('active'));
                this.classList.add('active');
                
                // Show corresponding form
                selectedPaymentMethod = this.dataset.method;
                document.querySelectorAll('.payment-form').forEach(form => form.classList.remove('active'));
                document.getElementById(selectedPaymentMethod + '-form').classList.add('active');
            });
        });
        
        // Form validation
        function validateForm() {
            const companyName = document.getElementById('company-name').value.trim();
            const subdomain = document.getElementById('subdomain').value.trim();
            const adminName = document.getElementById('admin-name').value.trim();
            const adminEmail = document.getElementById('admin-email').value.trim();
            const password = document.getElementById('admin-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            if (!companyName || !subdomain || !adminName || !adminEmail || !password) {
                showAlert('danger', 'Please fill in all required fields');
                return false;
            }
            
            // Validate subdomain format
            if (!/^[a-z0-9-]+$/.test(subdomain)) {
                showAlert('danger', 'Subdomain can only contain lowercase letters, numbers, and hyphens');
                return false;
            }
            
            // Validate email
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(adminEmail)) {
                showAlert('danger', 'Please enter a valid email address');
                return false;
            }
            
            // Validate password
            if (password.length < 8) {
                showAlert('danger', 'Password must be at least 8 characters long');
                return false;
            }
            
            if (password !== confirmPassword) {
                showAlert('danger', 'Passwords do not match');
                return false;
            }
            
            return true;
        }
        
        // Get form data
        function getFormData() {
            return {
                company_name: document.getElementById('company-name').value.trim(),
                subdomain: document.getElementById('subdomain').value.trim(),
                admin_name: document.getElementById('admin-name').value.trim(),
                admin_email: document.getElementById('admin-email').value.trim(),
                admin_password: document.getElementById('admin-password').value,
                phone: document.getElementById('phone').value.trim(),
                plan: config.plan,
                billing: config.billing,
                payment_method: selectedPaymentMethod
            };
        }
        
        // Show alert message
        function showAlert(type, message) {
            const alertContainer = document.getElementById('alert-container');
            const alert = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class="fas fa-${type === 'danger' ? 'exclamation-circle' : type === 'success' ? 'check-circle' : 'info-circle'}"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            alertContainer.innerHTML = alert;
            alertContainer.scrollIntoView({ behavior: 'smooth' });
        }
        
        // Stripe Payment Handler
        <?php if ($hasStripe): ?>
        document.getElementById('stripe-submit').addEventListener('click', async function() {
            if (!validateForm()) return;
            
            const button = this;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
            
            try {
                // Create payment method
                const {paymentMethod, error} = await stripe.createPaymentMethod({
                    type: 'card',
                    card: cardElement,
                    billing_details: {
                        name: document.getElementById('card-name').value,
                        email: document.getElementById('admin-email').value
                    }
                });
                
                if (error) {
                    showAlert('danger', error.message);
                    button.disabled = false;
                    button.innerHTML = '<i class="fas fa-lock"></i> Pay $' + config.price.toFixed(2) + ' Securely';
                    return;
                }
                
                // Send to server
                const formData = getFormData();
                formData.payment_method_id = paymentMethod.id;
                
                const response = await fetch('api/payment/process.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showAlert('success', 'Payment successful! Setting up your account...');
                    setTimeout(() => {
                        window.location.href = 'http://aumverse.local/signup-success.php?tenant=' + formData.subdomain;
                    }, 2000);
                } else {
                    showAlert('danger', result.message || 'Payment failed. Please try again.');
                    button.disabled = false;
                    button.innerHTML = '<i class="fas fa-lock"></i> Pay $' + config.price.toFixed(2) + ' Securely';
                }
                
            } catch (error) {
                console.error('Error:', error);
                showAlert('danger', 'An error occurred. Please try again.');
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-lock"></i> Pay $' + config.price.toFixed(2) + ' Securely';
            }
        });
        <?php endif; ?>
        
        // PayPal Payment Handler
        <?php if ($hasPayPal): ?>
        paypal.Buttons({
            createSubscription: function(data, actions) {
                if (!validateForm()) {
                    return Promise.reject();
                }
                
                // In production, you would create a subscription plan first
                return actions.subscription.create({
                    'plan_id': 'P-XXXXXXXXXXXXX' // Replace with actual plan ID
                });
            },
            onApprove: async function(data, actions) {
                const formData = getFormData();
                formData.subscription_id = data.subscriptionID;
                
                try {
                    const response = await fetch('api/payment/process.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showAlert('success', 'Payment successful! Setting up your account...');
                        setTimeout(() => {
                            window.location.href = 'http://aumverse.local/signup-success.php?tenant=' + formData.subdomain;
                        }, 2000);
                    } else {
                        showAlert('danger', result.message || 'Payment failed. Please try again.');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showAlert('danger', 'An error occurred. Please try again.');
                }
            },
            onError: function(err) {
                console.error('PayPal Error:', err);
                showAlert('danger', 'PayPal payment failed. Please try again.');
            }
        }).render('#paypal-button-container');
        <?php endif; ?>
        
        // Razorpay Payment Handler
        <?php if ($hasRazorpay): ?>
        document.getElementById('razorpay-submit').addEventListener('click', function() {
            if (!validateForm()) return;
            
            const formData = getFormData();
            const options = {
                key: 'rzp_test_XXXXXXXXXXXX', // Replace with actual key
                amount: config.price * 8300, // Amount in paise (INR)
                currency: 'INR',
                name: 'ePaper SaaS Platform',
                description: config.plan + ' Plan - ' + config.billing,
                prefill: {
                    name: formData.admin_name,
                    email: formData.admin_email,
                    contact: formData.phone
                },
                theme: {
                    color: '#4f46e5'
                },
                handler: async function(response) {
                    formData.payment_id = response.razorpay_payment_id;
                    formData.signature = response.razorpay_signature;
                    
                    try {
                        const apiResponse = await fetch('api/payment/process.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(formData)
                        });
                        
                        const result = await apiResponse.json();
                        
                        if (result.success) {
                            showAlert('success', 'Payment successful! Setting up your account...');
                            setTimeout(() => {
                                window.location.href = 'http://aumverse.local/signup-success.php?tenant=' + formData.subdomain;
                            }, 2000);
                        } else {
                            showAlert('danger', result.message || 'Payment failed. Please try again.');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        showAlert('danger', 'An error occurred. Please try again.');
                    }
                }
            };
            
            const rzp = new Razorpay(options);
            rzp.open();
        });
        <?php endif; ?>
        
        // Auto-fill subdomain from company name
        document.getElementById('company-name').addEventListener('input', function() {
            const subdomain = this.value
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .substring(0, 30);
            
            const subdomainInput = document.getElementById('subdomain');
            if (!subdomainInput.value) {
                subdomainInput.value = subdomain;
            }
        });
    </script>
    
</body>
</html>
