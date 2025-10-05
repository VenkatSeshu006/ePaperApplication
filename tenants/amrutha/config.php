<?php
// Tenant Configuration for: Amrutha News Paper
define('TENANT_ID', 15);
define('TENANT_SUBDOMAIN', 'amrutha');
define('TENANT_DB_NAME', 'epaper_tenant_15');

// Database Configuration
$host = 'localhost';
$db = 'epaper_tenant_15';
$user = 'root';
$pass = '';

define('BASE_URL', 'http://{subdomain}.aumverse.local/amrutha/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>