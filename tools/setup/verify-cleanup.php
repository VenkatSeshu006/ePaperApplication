<?php
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

$db = DatabaseManager::getInstance();
$pdo = $db->getPlatformConnection();

$tenantCount = $pdo->query('SELECT COUNT(*) FROM tenants')->fetchColumn();
$subCount = $pdo->query('SELECT COUNT(*) FROM subscriptions')->fetchColumn();

echo "\n=== TENANT CLEANUP VERIFICATION ===\n\n";
echo "Tenants remaining: $tenantCount\n";
echo "Subscriptions remaining: $subCount\n\n";

if ($tenantCount == 0) {
    echo "✓ All tenants successfully removed!\n";
    echo "✓ Database is clean and ready for fresh tenants.\n";
} else {
    echo "⚠ Warning: $tenantCount tenant(s) still exist.\n";
}

echo "\n";
