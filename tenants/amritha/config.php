<?php
// Tenant Configuration for: Amrutha News Paper
define('TENANT_ID', 14);
define('TENANT_SUBDOMAIN', 'amritha');
define('TENANT_DB_NAME', 'epaper_tenant_14');

// Database Configuration
$host = 'localhost';
$db = 'epaper_tenant_14';
$user = 'root';
$pass = '';

define('BASE_URL', 'http://{subdomain}.aumverse.local/amritha/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>