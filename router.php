<?php
/**
 * Tenant Router Entry Point
 * This file handles routing for path-based tenant URLs
 * Example: aumverse.local/tenant_name -> routes to tenant
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load configuration
require_once __DIR__ . '/shared/config/platform_config.php';
require_once __DIR__ . '/shared/classes/TenantRouter.php';

// Initialize router
$router = TenantRouter::getInstance();

// Check if tenant is detected
if ($router->getTenantName()) {
    // Show 404 if tenant doesn't exist
    $router->show404();
    
    // Route to tenant application
    $router->routeTenant();
} else {
    // No tenant detected - could be accessing root or other platform page
    // Check if accessing specific platform pages
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $path = parse_url($requestUri, PHP_URL_PATH);
    $path = ltrim($path, '/');
    
    // If root, show homepage
    if (empty($path) || $path === 'index.php') {
        require __DIR__ . '/index.php';
        exit;
    }
    
    // Handle other platform routes normally
    // Let Apache handle it
}
