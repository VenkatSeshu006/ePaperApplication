<?php
/**
 * Cron Job for Automated Renewal Processing
 * Run this script daily to process subscription renewals
 * 
 * Usage: php renewal_cron.php
 * Cron example: 0 2 * * * php /path/to/renewal_cron.php
 */

require_once '../shared/config/platform_config.php';
require_once '../shared/classes/AutomatedRenewalSystem.php';

// Set up error reporting for cron
ini_set('log_errors', 1);
ini_set('error_log', dirname(__FILE__) . '/renewal_cron.log');

try {
    echo "Starting automated renewal processing at " . date('Y-m-d H:i:s') . "\n";
    
    // Initialize renewal system
    $renewalSystem = new AutomatedRenewalSystem($pdo);
    
    // Process renewals
    echo "Processing subscription renewals...\n";
    $renewalResults = $renewalSystem->processRenewals();
    
    echo "Renewals processed: {$renewalResults['renewals_processed']}\n";
    echo "Retries processed: {$renewalResults['retries_processed']}\n";
    echo "Total due: {$renewalResults['total_due']}\n";
    
    if (!empty($renewalResults['errors'])) {
        echo "Errors encountered: " . count($renewalResults['errors']) . "\n";
        foreach ($renewalResults['errors'] as $error) {
            echo "  - Subscription {$error['subscription_id']}: {$error['error']}\n";
        }
    }
    
    // Send renewal reminders
    echo "\nSending renewal reminders...\n";
    $remindersSent = $renewalSystem->sendRenewalReminders();
    echo "Renewal reminders sent: {$remindersSent}\n";
    
    echo "\nAutomated renewal processing completed at " . date('Y-m-d H:i:s') . "\n";
    echo "----------------------------------------\n";
    
} catch (Exception $e) {
    $errorMsg = "Renewal cron job failed: " . $e->getMessage();
    echo $errorMsg . "\n";
    error_log($errorMsg);
    exit(1);
}
?>