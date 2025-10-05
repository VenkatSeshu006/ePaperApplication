<?php
require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/DatabaseManager.php';

try {
    $dbManager = DatabaseManager::getInstance();
    $platformConn = $dbManager->getPlatformConnection();
    
    echo "<h2>Creating Payment System Tables...</h2>";
    
    // Array of SQL statements to create payment tables
    $createTableStatements = [
        
        // 1. Subscription Plans Table
        "CREATE TABLE IF NOT EXISTS `subscription_plans` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `description` text,
            `price` decimal(10,2) NOT NULL,
            `billing_cycle` enum('monthly','annual') NOT NULL DEFAULT 'monthly',
            `storage_limit_gb` int(11) NOT NULL DEFAULT 1,
            `max_users` int(11) NOT NULL DEFAULT 1,
            `features` json,
            `stripe_price_id` varchar(100),
            `paypal_plan_id` varchar(100),
            `razorpay_plan_id` varchar(100),
            `trial_days` int(11) DEFAULT 0,
            `setup_fee` decimal(10,2) DEFAULT 0.00,
            `currency` varchar(3) DEFAULT 'USD',
            `status` enum('active','inactive') DEFAULT 'active',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `name` (`name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // 2. Tenant Subscriptions Table
        "CREATE TABLE IF NOT EXISTS `tenant_subscriptions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(11) NOT NULL,
            `plan_id` int(11) NOT NULL,
            `status` enum('active','cancelled','suspended','expired') DEFAULT 'active',
            `current_period_start` datetime NOT NULL,
            `current_period_end` datetime NOT NULL,
            `cancel_at_period_end` boolean DEFAULT false,
            `cancelled_at` datetime NULL,
            `trial_start` datetime NULL,
            `trial_end` datetime NULL,
            `stripe_subscription_id` varchar(100),
            `paypal_subscription_id` varchar(100),
            `razorpay_subscription_id` varchar(100),
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `tenant_id` (`tenant_id`),
            KEY `plan_id` (`plan_id`),
            KEY `status` (`status`),
            FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
            FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // 3. Payment Transactions Table
        "CREATE TABLE IF NOT EXISTS `payment_transactions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(11) NOT NULL,
            `subscription_id` int(11),
            `plan_id` int(11),
            `amount` decimal(10,2) NOT NULL,
            `currency` varchar(3) DEFAULT 'USD',
            `status` enum('pending','completed','failed','cancelled','refunded') DEFAULT 'pending',
            `gateway_name` enum('stripe','paypal','razorpay') NOT NULL,
            `gateway_transaction_id` varchar(100),
            `payment_method` varchar(50),
            `description` text,
            `metadata` json,
            `failure_reason` text,
            `refunded_amount` decimal(10,2) DEFAULT 0.00,
            `refunded_at` datetime NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `tenant_id` (`tenant_id`),
            KEY `subscription_id` (`subscription_id`),
            KEY `plan_id` (`plan_id`),
            KEY `status` (`status`),
            KEY `gateway_name` (`gateway_name`),
            KEY `gateway_transaction_id` (`gateway_transaction_id`),
            KEY `created_at` (`created_at`),
            FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
            FOREIGN KEY (`subscription_id`) REFERENCES `tenant_subscriptions` (`id`) ON DELETE SET NULL,
            FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // 4. Payment Methods Table
        "CREATE TABLE IF NOT EXISTS `payment_methods` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(11) NOT NULL,
            `gateway_name` enum('stripe','paypal','razorpay') NOT NULL,
            `gateway_payment_method_id` varchar(100) NOT NULL,
            `type` varchar(50) NOT NULL,
            `last_four` varchar(4),
            `brand` varchar(50),
            `exp_month` int(2),
            `exp_year` int(4),
            `is_default` boolean DEFAULT false,
            `status` enum('active','inactive','expired') DEFAULT 'active',
            `metadata` json,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `tenant_id` (`tenant_id`),
            KEY `gateway_name` (`gateway_name`),
            KEY `gateway_payment_method_id` (`gateway_payment_method_id`),
            KEY `is_default` (`is_default`),
            FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // 5. Billing Cycles Table
        "CREATE TABLE IF NOT EXISTS `billing_cycles` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `subscription_id` int(11) NOT NULL,
            `period_start` datetime NOT NULL,
            `period_end` datetime NOT NULL,
            `amount_due` decimal(10,2) NOT NULL,
            `amount_paid` decimal(10,2) DEFAULT 0.00,
            `status` enum('pending','paid','failed','cancelled') DEFAULT 'pending',
            `due_date` datetime NOT NULL,
            `paid_at` datetime NULL,
            `invoice_number` varchar(50),
            `attempt_count` int(11) DEFAULT 0,
            `last_attempt_at` datetime NULL,
            `next_attempt_at` datetime NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `subscription_id` (`subscription_id`),
            KEY `status` (`status`),
            KEY `due_date` (`due_date`),
            KEY `invoice_number` (`invoice_number`),
            FOREIGN KEY (`subscription_id`) REFERENCES `tenant_subscriptions` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // 6. Webhook Logs Table
        "CREATE TABLE IF NOT EXISTS `webhook_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `gateway_name` enum('stripe','paypal','razorpay') NOT NULL,
            `event_id` varchar(100),
            `event_type` varchar(100) NOT NULL,
            `payload` longtext NOT NULL,
            `signature` text,
            `status` enum('pending','processed','failed','ignored') DEFAULT 'pending',
            `processed_at` datetime NULL,
            `error_message` text,
            `retry_count` int(11) DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `gateway_name` (`gateway_name`),
            KEY `event_id` (`event_id`),
            KEY `event_type` (`event_type`),
            KEY `status` (`status`),
            KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    
    // Execute each CREATE TABLE statement
    foreach ($createTableStatements as $index => $sql) {
        try {
            $platformConn->exec($sql);
            echo "<p>✅ Table " . ($index + 1) . " created successfully</p>";
        } catch (PDOException $e) {
            echo "<p>❌ Error creating table " . ($index + 1) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // Insert default subscription plans
    echo "<h3>Inserting Default Subscription Plans...</h3>";
    
    $defaultPlans = [
        [
            'name' => 'Starter',
            'description' => 'Perfect for small news websites',
            'price' => 29.99,
            'billing_cycle' => 'monthly',
            'storage_limit_gb' => 5,
            'max_users' => 3,
            'features' => json_encode(['Basic Analytics', 'Email Support', '5GB Storage', 'Up to 3 Users']),
            'trial_days' => 14
        ],
        [
            'name' => 'Professional',
            'description' => 'Ideal for growing publications',
            'price' => 79.99,
            'billing_cycle' => 'monthly',
            'storage_limit_gb' => 25,
            'max_users' => 10,
            'features' => json_encode(['Advanced Analytics', 'Priority Support', '25GB Storage', 'Up to 10 Users', 'Custom Branding']),
            'trial_days' => 14
        ],
        [
            'name' => 'Enterprise',
            'description' => 'For large media organizations',
            'price' => 199.99,
            'billing_cycle' => 'monthly',
            'storage_limit_gb' => 100,
            'max_users' => 50,
            'features' => json_encode(['Full Analytics Suite', '24/7 Support', '100GB Storage', 'Up to 50 Users', 'Custom Branding', 'API Access']),
            'trial_days' => 30
        ]
    ];
    
    $insertPlanStmt = $platformConn->prepare("
        INSERT INTO subscription_plans (name, description, price, billing_cycle, storage_limit_gb, max_users, features, trial_days) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        description = VALUES(description),
        price = VALUES(price),
        billing_cycle = VALUES(billing_cycle),
        storage_limit_gb = VALUES(storage_limit_gb),
        max_users = VALUES(max_users),
        features = VALUES(features),
        trial_days = VALUES(trial_days)
    ");
    
    foreach ($defaultPlans as $plan) {
        try {
            $insertPlanStmt->execute([
                $plan['name'],
                $plan['description'],
                $plan['price'],
                $plan['billing_cycle'],
                $plan['storage_limit_gb'],
                $plan['max_users'],
                $plan['features'],
                $plan['trial_days']
            ]);
            echo "<p>✅ Inserted plan: {$plan['name']}</p>";
        } catch (PDOException $e) {
            echo "<p>❌ Error inserting plan {$plan['name']}: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h2>✅ Payment System Setup Complete!</h2>";
    echo "<p><a href='../../platform-admin/login.php'>Go to Platform Admin Login</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Setup Failed</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>