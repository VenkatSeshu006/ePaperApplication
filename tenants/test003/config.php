<?php
// Tenant Configuration for: test_attempt-003
define('TENANT_ID', 11);
define('TENANT_SUBDOMAIN', 'test003');
define('TENANT_DB_NAME', 'epaper_tenant_11');

// Database Configuration
$host = 'localhost';
$db = 'epaper_tenant_11';
$user = 'root';
$pass = '';

define('BASE_URL', 'http://{subdomain}.aumverse.local/test003/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>