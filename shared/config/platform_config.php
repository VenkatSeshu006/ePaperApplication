<?php
/**
 * ePaper SaaS Platform Configuration
 * Central configuration for the entire SaaS platform
 */

// Environment Configuration
define('ENVIRONMENT', 'development'); // development, staging, production

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_CHARSET', 'utf8mb4');

// Platform Database (for tenants, subscriptions, billing)
define('PLATFORM_DB_NAME', 'epaper_saas_platform');

// Platform Domain Configuration
define('PLATFORM_DOMAIN', 'aumverse.local');
define('PLATFORM_PROTOCOL', 'http');

// Tenant URL Structure - Path-based instead of subdomain
define('TENANT_URL_STRUCTURE', 'path'); // 'path' or 'subdomain'

// Base URLs and Paths
define('PLATFORM_BASE_URL', 'http://aumverse.local/');
define('PLATFORM_ADMIN_URL', PLATFORM_BASE_URL . 'platform-admin/');

// Tenant URLs - Path-based: aumverse.local/tenant_name
define('TENANT_BASE_URL', PLATFORM_BASE_URL . '{tenant_name}/');
define('TENANT_ADMIN_URL', PLATFORM_BASE_URL . '{tenant_name}/admin/');

// Directory Paths
define('ROOT_PATH', dirname(dirname(__DIR__)) . '/');
define('PLATFORM_ADMIN_PATH', ROOT_PATH . 'platform-admin/');
define('TENANT_TEMPLATE_PATH', ROOT_PATH . 'ePaper/');
define('TENANTS_PATH', ROOT_PATH . 'tenants/');
define('SHARED_PATH', ROOT_PATH . 'shared/');

// SaaS Settings
define('MAX_TENANTS_PER_SERVER', 1000);
define('DEFAULT_TENANT_STORAGE_LIMIT', 5368709120); // 5GB in bytes
define('PLATFORM_TIMEZONE', 'America/New_York');

// Subscription Plans
define('SUBSCRIPTION_PLANS', [
    'basic' => [
        'name' => 'Basic',
        'price_monthly' => 29.99,
        'price_yearly' => 299.99,
        'storage_limit' => 5368709120, // 5GB
        'max_editions' => 50,
        'max_categories' => 10,
        'analytics_retention_days' => 90,
        'features' => ['basic_analytics', 'standard_support']
    ],
    'professional' => [
        'name' => 'Professional',
        'price_monthly' => 79.99,
        'price_yearly' => 799.99,
        'storage_limit' => 21474836480, // 20GB
        'max_editions' => 200,
        'max_categories' => 50,
        'analytics_retention_days' => 365,
        'features' => ['advanced_analytics', 'priority_support', 'custom_branding', 'api_access']
    ],
    'enterprise' => [
        'name' => 'Enterprise',
        'price_monthly' => 199.99,
        'price_yearly' => 1999.99,
        'storage_limit' => 107374182400, // 100GB
        'max_editions' => -1, // unlimited
        'max_categories' => -1, // unlimited
        'analytics_retention_days' => -1, // unlimited
        'features' => ['full_analytics', 'dedicated_support', 'white_label', 'api_access', 'custom_domain', 'sso']
    ]
]);

// Payment Gateway Configuration
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_...');
define('STRIPE_SECRET_KEY', 'sk_test_...');
define('PAYPAL_CLIENT_ID', '');
define('PAYPAL_CLIENT_SECRET', '');

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_FROM_EMAIL', 'noreply@yourplatform.com');
define('SMTP_FROM_NAME', 'ePaper SaaS Platform');

// Security Settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// File Upload Settings
define('MAX_FILE_SIZE', 52428800); // 50MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_TEMP_DIR', sys_get_temp_dir());

// Logging
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR
define('LOG_FILE_PATH', ROOT_PATH . 'logs/');

// Maintenance Mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'Platform is under maintenance. Please try again later.');

// Timezone
date_default_timezone_set(PLATFORM_TIMEZONE);

// Error Reporting
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Load URL Helper Utility
require_once __DIR__ . '/../utils/URLHelper.php';
?>