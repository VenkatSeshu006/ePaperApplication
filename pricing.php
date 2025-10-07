<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing - ePaper SaaS Platform</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #10b981;
            --dark-color: #1f2937;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 0;
        }
        
        .pricing-header {
            text-align: center;
            color: white;
            margin-bottom: 50px;
        }
        
        .pricing-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .pricing-header p {
            font-size: 1.25rem;
            opacity: 0.9;
        }
        
        .billing-toggle {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            padding: 5px;
            display: inline-flex;
            margin: 30px 0;
        }
        
        .billing-toggle button {
            background: transparent;
            border: none;
            color: white;
            padding: 10px 30px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .billing-toggle button.active {
            background: white;
            color: var(--primary-color);
        }
        
        .pricing-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .pricing-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }
        
        .pricing-card.featured {
            border: 3px solid var(--primary-color);
            transform: scale(1.05);
        }
        
        .pricing-card.featured::before {
            content: "MOST POPULAR";
            position: absolute;
            top: 20px;
            right: -35px;
            background: var(--primary-color);
            color: white;
            padding: 5px 40px;
            transform: rotate(45deg);
            font-size: 12px;
            font-weight: 700;
        }
        
        .plan-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .plan-price {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 20px 0;
        }
        
        .plan-price span {
            font-size: 1.25rem;
            color: #6b7280;
            font-weight: 400;
        }
        
        .plan-description {
            color: #6b7280;
            margin-bottom: 30px;
            min-height: 48px;
        }
        
        .plan-features {
            list-style: none;
            padding: 0;
            margin: 30px 0;
        }
        
        .plan-features li {
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
            color: #4b5563;
        }
        
        .plan-features li i {
            color: var(--secondary-color);
            margin-right: 10px;
        }
        
        .plan-features li.unavailable {
            color: #d1d5db;
        }
        
        .plan-features li.unavailable i {
            color: #d1d5db;
        }
        
        .btn-select-plan {
            width: 100%;
            padding: 15px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-select-plan.btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-select-plan.btn-primary:hover {
            background: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(79, 70, 229, 0.4);
        }
        
        .btn-select-plan.btn-outline {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-select-plan.btn-outline:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .savings-badge {
            background: var(--secondary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            margin-left: 10px;
        }
        
        .faq-section {
            background: white;
            border-radius: 20px;
            padding: 50px;
            margin-top: 50px;
        }
        
        .faq-section h2 {
            text-align: center;
            margin-bottom: 40px;
            color: var(--dark-color);
        }
        
        .guarantee-badge {
            text-align: center;
            margin-top: 40px;
            color: white;
        }
        
        .guarantee-badge i {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .pricing-card.featured {
                transform: scale(1);
            }
            
            .pricing-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    
    <div class="container">
        <!-- Pricing Header -->
        <div class="pricing-header">
            <h1>Choose Your Plan</h1>
            <p>Start your digital newspaper journey today. All plans include a 14-day free trial.</p>
            
            <!-- Billing Toggle -->
            <div class="billing-toggle">
                <button class="active" id="btn-monthly" onclick="switchBilling('monthly')">
                    Monthly
                </button>
                <button id="btn-yearly" onclick="switchBilling('yearly')">
                    Yearly <span class="savings-badge">Save 17%</span>
                </button>
            </div>
        </div>
        
        <!-- Pricing Cards -->
        <div class="row g-4">
            
            <!-- Basic Plan -->
            <div class="col-md-4">
                <div class="pricing-card">
                    <div class="plan-name">Basic</div>
                    <div class="plan-price">
                        $<span class="price-amount" data-monthly="29.99" data-yearly="299.99">29.99</span>
                        <span class="billing-period">/month</span>
                    </div>
                    <div class="plan-description">
                        Perfect for small newspapers and startups
                    </div>
                    
                    <ul class="plan-features">
                        <li><i class="fas fa-check-circle"></i> 5GB Storage</li>
                        <li><i class="fas fa-check-circle"></i> 50 Editions per month</li>
                        <li><i class="fas fa-check-circle"></i> 10 Categories</li>
                        <li><i class="fas fa-check-circle"></i> Basic Analytics</li>
                        <li><i class="fas fa-check-circle"></i> Email Support</li>
                        <li><i class="fas fa-check-circle"></i> Mobile Responsive</li>
                        <li class="unavailable"><i class="fas fa-times-circle"></i> Custom Branding</li>
                        <li class="unavailable"><i class="fas fa-times-circle"></i> API Access</li>
                    </ul>
                    
                    <button class="btn-select-plan btn-outline" onclick="selectPlan('basic')">
                        Get Started
                    </button>
                </div>
            </div>
            
            <!-- Professional Plan (Featured) -->
            <div class="col-md-4">
                <div class="pricing-card featured">
                    <div class="plan-name">Professional</div>
                    <div class="plan-price">
                        $<span class="price-amount" data-monthly="79.99" data-yearly="799.99">79.99</span>
                        <span class="billing-period">/month</span>
                    </div>
                    <div class="plan-description">
                        Ideal for growing publications
                    </div>
                    
                    <ul class="plan-features">
                        <li><i class="fas fa-check-circle"></i> 20GB Storage</li>
                        <li><i class="fas fa-check-circle"></i> 200 Editions per month</li>
                        <li><i class="fas fa-check-circle"></i> 50 Categories</li>
                        <li><i class="fas fa-check-circle"></i> Advanced Analytics</li>
                        <li><i class="fas fa-check-circle"></i> Priority Support</li>
                        <li><i class="fas fa-check-circle"></i> Custom Branding</li>
                        <li><i class="fas fa-check-circle"></i> API Access</li>
                        <li><i class="fas fa-check-circle"></i> White Label Option</li>
                    </ul>
                    
                    <button class="btn-select-plan btn-primary" onclick="selectPlan('professional')">
                        Get Started
                    </button>
                </div>
            </div>
            
            <!-- Enterprise Plan -->
            <div class="col-md-4">
                <div class="pricing-card">
                    <div class="plan-name">Enterprise</div>
                    <div class="plan-price">
                        $<span class="price-amount" data-monthly="199.99" data-yearly="1999.99">199.99</span>
                        <span class="billing-period">/month</span>
                    </div>
                    <div class="plan-description">
                        For large organizations with advanced needs
                    </div>
                    
                    <ul class="plan-features">
                        <li><i class="fas fa-check-circle"></i> 100GB Storage</li>
                        <li><i class="fas fa-check-circle"></i> Unlimited Editions</li>
                        <li><i class="fas fa-check-circle"></i> Unlimited Categories</li>
                        <li><i class="fas fa-check-circle"></i> Full Analytics Suite</li>
                        <li><i class="fas fa-check-circle"></i> Dedicated Support</li>
                        <li><i class="fas fa-check-circle"></i> White Label</li>
                        <li><i class="fas fa-check-circle"></i> Custom Domain</li>
                        <li><i class="fas fa-check-circle"></i> SSO Integration</li>
                    </ul>
                    
                    <button class="btn-select-plan btn-outline" onclick="selectPlan('enterprise')">
                        Get Started
                    </button>
                </div>
            </div>
            
        </div>
        
        <!-- Guarantee Badge -->
        <div class="guarantee-badge">
            <i class="fas fa-shield-alt"></i>
            <h3>14-Day Money Back Guarantee</h3>
            <p>Try risk-free. If you're not satisfied, get a full refund within 14 days.</p>
        </div>
        
        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            
            <div class="accordion" id="faqAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            What payment methods do you accept?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            We accept all major credit cards (Visa, MasterCard, American Express), PayPal, and UPI payments through Razorpay for our Indian customers.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                            Can I change my plan later?
                        </button>
                    </h2>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Yes! You can upgrade or downgrade your plan at any time. Upgrades take effect immediately, while downgrades will apply at the end of your current billing cycle.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                            What happens after the free trial?
                        </button>
                    </h2>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            After your 14-day free trial, you'll be automatically charged for your selected plan. You can cancel anytime during the trial period without being charged.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                            Is there a setup fee?
                        </button>
                    </h2>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            No setup fees! You only pay the monthly or yearly subscription price for your chosen plan.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                            Can I cancel my subscription?
                        </button>
                    </h2>
                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Yes, you can cancel your subscription at any time from your account dashboard. You'll continue to have access until the end of your paid period.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Billing toggle
        function switchBilling(period) {
            const monthlyBtn = document.getElementById('btn-monthly');
            const yearlyBtn = document.getElementById('btn-yearly');
            const priceAmounts = document.querySelectorAll('.price-amount');
            const billingPeriods = document.querySelectorAll('.billing-period');
            
            if (period === 'monthly') {
                monthlyBtn.classList.add('active');
                yearlyBtn.classList.remove('active');
                
                priceAmounts.forEach(el => {
                    el.textContent = el.dataset.monthly;
                });
                
                billingPeriods.forEach(el => {
                    el.textContent = '/month';
                });
            } else {
                monthlyBtn.classList.remove('active');
                yearlyBtn.classList.add('active');
                
                priceAmounts.forEach(el => {
                    el.textContent = el.dataset.yearly;
                });
                
                billingPeriods.forEach(el => {
                    el.textContent = '/year';
                });
            }
        }
        
        // Plan selection
        function selectPlan(plan) {
            const billing = document.getElementById('btn-yearly').classList.contains('active') ? 'yearly' : 'monthly';
            // Redirect to checkout page with selected plan
            window.location.href = `http://aumverse.local/checkout.php?plan=${plan}&billing=${billing}`;
        }
    </script>
    
</body>
</html>
