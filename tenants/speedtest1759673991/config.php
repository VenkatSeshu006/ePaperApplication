<?php
// Tenant Configuration for: Speed Test Company
define('TENANT_ID', 12);
define('TENANT_SUBDOMAIN', 'speedtest1759673991');
define('TENANT_DB_NAME', 'epaper_tenant_12');

// Database Configuration
$host = 'localhost';
$db = 'epaper_tenant_12';
$user = 'root';
$pass = '';

define('BASE_URL', 'http://{subdomain}.aumverse.local/speedtest1759673991/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>