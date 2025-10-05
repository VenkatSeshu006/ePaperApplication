-- ===================================================================
-- Phase 3: Payment Integration Database Schema
-- ===================================================================

-- Payment Gateways Configuration
CREATE TABLE payment_gateways (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gateway_name VARCHAR(50) NOT NULL UNIQUE, -- 'stripe', 'paypal', 'razorpay'
    display_name VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    test_mode BOOLEAN DEFAULT TRUE,
    gateway_config JSON, -- Store API keys, webhooks, etc.
    supported_currencies JSON, -- ['USD', 'INR', 'EUR']
    supported_countries JSON, -- ['US', 'IN', 'GB']
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Payment Plans (Extended from subscription_plans)
ALTER TABLE subscription_plans 
ADD COLUMN stripe_price_id VARCHAR(100),
ADD COLUMN paypal_plan_id VARCHAR(100),
ADD COLUMN razorpay_plan_id VARCHAR(100),
ADD COLUMN trial_days INT DEFAULT 0,
ADD COLUMN setup_fee DECIMAL(10,2) DEFAULT 0.00,
ADD COLUMN currency VARCHAR(3) DEFAULT 'USD';

-- Payment Transactions
CREATE TABLE payment_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    subscription_id INT,
    plan_id INT NOT NULL,
    gateway_name VARCHAR(50) NOT NULL,
    gateway_transaction_id VARCHAR(255), -- External gateway transaction ID
    gateway_subscription_id VARCHAR(255), -- External gateway subscription ID
    transaction_type ENUM('subscription', 'one_time', 'upgrade', 'downgrade', 'renewal') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) NOT NULL DEFAULT 'USD',
    status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50), -- 'card', 'paypal', 'upi', 'bank_transfer'
    retry_attempts INT DEFAULT 0,
    next_retry_at TIMESTAMP NULL,
    metadata JSON, -- Store additional payment data
    gateway_response JSON, -- Full gateway response
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_gateway_transaction (gateway_name, gateway_transaction_id),
    INDEX idx_status_created (status, created_at),
    INDEX idx_retry_schedule (status, next_retry_at)
);

-- Tenant Subscriptions (Enhanced)
CREATE TABLE tenant_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id INT NOT NULL UNIQUE,
    plan_id INT NOT NULL,
    gateway_name VARCHAR(50) NOT NULL,
    gateway_subscription_id VARCHAR(255), -- External gateway subscription ID
    status ENUM('trial', 'active', 'past_due', 'cancelled', 'suspended', 'expired') DEFAULT 'trial',
    current_period_start DATE NOT NULL,
    current_period_end DATE NOT NULL,
    trial_start DATE,
    trial_end DATE,
    next_billing_date DATE,
    last_payment_date DATE,
    payment_method VARCHAR(50),
    auto_renew BOOLEAN DEFAULT TRUE,
    cancel_at_period_end BOOLEAN DEFAULT FALSE,
    cancelled_at TIMESTAMP NULL,
    reminder_sent BOOLEAN DEFAULT FALSE,
    scheduled_plan_id INT NULL, -- For scheduled downgrades
    scheduled_change_date DATE NULL,
    metadata JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    FOREIGN KEY (scheduled_plan_id) REFERENCES subscription_plans(id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_status_billing (status, next_billing_date),
    INDEX idx_gateway_subscription (gateway_name, gateway_subscription_id),
    INDEX idx_renewal_reminders (status, next_billing_date, reminder_sent)
);

-- Payment Methods (for customers)
CREATE TABLE tenant_payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    gateway_name VARCHAR(50) NOT NULL,
    gateway_payment_method_id VARCHAR(255) NOT NULL,
    type VARCHAR(50) NOT NULL, -- 'card', 'bank_account', 'paypal', 'upi'
    is_default BOOLEAN DEFAULT FALSE,
    last_four VARCHAR(4), -- Last 4 digits for cards
    brand VARCHAR(50), -- 'visa', 'mastercard', 'paypal', etc.
    exp_month INT,
    exp_year INT,
    billing_details JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tenant_default (tenant_id, is_default, is_active),
    INDEX idx_tenant_active (tenant_id, is_active)
);

-- Payment Invoices
CREATE TABLE payment_invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    subscription_id INT,
    transaction_id INT,
    invoice_number VARCHAR(100) UNIQUE NOT NULL,
    gateway_invoice_id VARCHAR(255),
    amount_due DECIMAL(10,2) NOT NULL,
    amount_paid DECIMAL(10,2) DEFAULT 0.00,
    currency VARCHAR(3) NOT NULL DEFAULT 'USD',
    status ENUM('draft', 'open', 'paid', 'past_due', 'cancelled', 'uncollectible') DEFAULT 'draft',
    description TEXT,
    line_items JSON, -- Invoice line items
    due_date DATE,
    paid_at TIMESTAMP NULL,
    attempt_count INT DEFAULT 0,
    next_payment_attempt TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES tenant_subscriptions(id) ON DELETE SET NULL,
    FOREIGN KEY (transaction_id) REFERENCES payment_transactions(id) ON DELETE SET NULL,
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_due_date (due_date),
    INDEX idx_invoice_number (invoice_number)
);

-- Webhook Events
CREATE TABLE webhook_events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gateway_name VARCHAR(50) NOT NULL,
    event_id VARCHAR(255) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    processed BOOLEAN DEFAULT FALSE,
    attempts INT DEFAULT 0,
    max_attempts INT DEFAULT 3,
    event_data JSON,
    processing_result JSON,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    
    UNIQUE KEY unique_gateway_event (gateway_name, event_id),
    INDEX idx_processing (processed, attempts, created_at),
    INDEX idx_gateway_type (gateway_name, event_type)
);

-- Billing Cycles & Usage Tracking
CREATE TABLE billing_cycles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    subscription_id INT NOT NULL,
    cycle_start DATE NOT NULL,
    cycle_end DATE NOT NULL,
    plan_id INT NOT NULL,
    base_amount DECIMAL(10,2) NOT NULL,
    usage_amount DECIMAL(10,2) DEFAULT 0.00, -- For usage-based billing
    total_amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) NOT NULL DEFAULT 'USD',
    status ENUM('upcoming', 'active', 'completed', 'cancelled') DEFAULT 'upcoming',
    invoice_id INT,
    storage_used BIGINT DEFAULT 0, -- Storage used during this cycle
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES tenant_subscriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    FOREIGN KEY (invoice_id) REFERENCES payment_invoices(id) ON DELETE SET NULL,
    INDEX idx_tenant_cycle (tenant_id, cycle_start, cycle_end),
    INDEX idx_subscription_status (subscription_id, status)
);

-- Payment Gateway Webhooks Configuration
CREATE TABLE webhook_endpoints (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gateway_name VARCHAR(50) NOT NULL,
    endpoint_url VARCHAR(500) NOT NULL,
    events JSON, -- Array of events to listen for
    secret VARCHAR(255), -- Webhook secret for verification
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_gateway_active (gateway_name, is_active)
);

-- Proration Calculations (for plan changes)
CREATE TABLE plan_changes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    from_plan_id INT NOT NULL,
    to_plan_id INT NOT NULL,
    change_type ENUM('upgrade', 'downgrade') NOT NULL,
    effective_date DATE NOT NULL,
    proration_amount DECIMAL(10,2), -- Amount to charge/credit
    currency VARCHAR(3) NOT NULL DEFAULT 'USD',
    transaction_id INT,
    status ENUM('pending', 'applied', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    applied_at TIMESTAMP NULL,
    
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (from_plan_id) REFERENCES subscription_plans(id),
    FOREIGN KEY (to_plan_id) REFERENCES subscription_plans(id),
    FOREIGN KEY (transaction_id) REFERENCES payment_transactions(id) ON DELETE SET NULL,
    INDEX idx_tenant_status (tenant_id, status),
    INDEX idx_effective_date (effective_date)
);

-- Insert default payment gateways
INSERT INTO payment_gateways (gateway_name, display_name, is_active, test_mode, supported_currencies, supported_countries) VALUES
('stripe', 'Stripe', TRUE, TRUE, '["USD", "EUR", "GBP", "INR"]', '["US", "GB", "CA", "AU", "IN"]'),
('paypal', 'PayPal', TRUE, TRUE, '["USD", "EUR", "GBP", "CAD", "AUD"]', '["US", "GB", "CA", "AU", "DE", "FR"]'),
('razorpay', 'Razorpay (UPI/India)', TRUE, TRUE, '["INR"]', '["IN"]');

-- Insert webhook endpoints (to be configured with actual URLs)
INSERT INTO webhook_endpoints (gateway_name, endpoint_url, events, is_active) VALUES
('stripe', 'https://yoursite.com/webhooks/stripe', '["invoice.payment_succeeded", "invoice.payment_failed", "customer.subscription.updated", "customer.subscription.deleted"]', TRUE),
('paypal', 'https://yoursite.com/webhooks/paypal', '["PAYMENT.CAPTURE.COMPLETED", "BILLING.SUBSCRIPTION.ACTIVATED", "BILLING.SUBSCRIPTION.CANCELLED"]', TRUE),
('razorpay', 'https://yoursite.com/webhooks/razorpay', '["payment.captured", "payment.failed", "subscription.charged", "subscription.cancelled"]', TRUE);