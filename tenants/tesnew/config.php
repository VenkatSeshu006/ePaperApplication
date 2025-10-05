<?php
// Tenant Configuration for: test_attemp_news
define('TENANT_ID', 13);
define('TENANT_SUBDOMAIN', 'tesnew');
define('TENANT_DB_NAME', 'epaper_tenant_13');

// Database Configuration
$host = 'localhost';
$db = 'epaper_tenant_13';
$user = 'root';
$pass = '';

define('BASE_URL', 'http://{subdomain}.aumverse.local/tesnew/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>