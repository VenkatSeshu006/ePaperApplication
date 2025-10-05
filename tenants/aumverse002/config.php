<?php
// Tenant Configuration for: AumVerse_002
define('TENANT_ID', 4);
define('TENANT_SUBDOMAIN', 'aumverse002');
define('TENANT_DB_NAME', 'epaper_tenant_4');

// Database Configuration
$host = 'localhost';
$db = 'epaper_tenant_4';
$user = 'root';
$pass = '';

define('BASE_URL', 'http://aumverse002.aumverse.local/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>