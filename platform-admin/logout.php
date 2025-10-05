<?php
session_start();

// Clear all session data
session_destroy();

// Include config to get constants
require_once __DIR__ . '/../shared/config/platform_config.php';

// Redirect to login page
header('Location: ' . PLATFORM_ADMIN_URL . 'login.php');
exit;
?>