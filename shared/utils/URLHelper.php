<?php
/**
 * URL Helper Utilities for ePaper SaaS Platform
 * Handles proper URL generation for different environments and tenant configurations
 */

class URLHelper {
    
    /**
     * Generate tenant admin URL
     * @param string $subdomain Tenant subdomain
     * @return string Full admin URL
     */
    public static function getTenantAdminUrl($subdomain) {
        $domain = defined('PLATFORM_DOMAIN') ? PLATFORM_DOMAIN : 'aumverse.local';
        $protocol = defined('PLATFORM_PROTOCOL') ? PLATFORM_PROTOCOL : 'http';
        
        return "{$protocol}://{$subdomain}.{$domain}/ePaper/admin";
    }
    
    /**
     * Generate tenant public URL
     * @param string $subdomain Tenant subdomain
     * @return string Full public URL
     */
    public static function getTenantPublicUrl($subdomain) {
        $domain = defined('PLATFORM_DOMAIN') ? PLATFORM_DOMAIN : 'aumverse.local';
        $protocol = defined('PLATFORM_PROTOCOL') ? PLATFORM_PROTOCOL : 'http';
        
        return "{$protocol}://{$subdomain}.{$domain}/ePaper";
    }
    
    /**
     * Generate platform admin URL
     * @param string $path Optional path to append
     * @return string Full platform admin URL
     */
    public static function getPlatformAdminUrl($path = '') {
        $baseUrl = defined('PLATFORM_ADMIN_URL') ? PLATFORM_ADMIN_URL : 'http://aumverse.local/platform-admin/';
        return $baseUrl . ltrim($path, '/');
    }
    
    /**
     * Generate platform base URL
     * @param string $path Optional path to append
     * @return string Full platform URL
     */
    public static function getPlatformUrl($path = '') {
        $baseUrl = defined('PLATFORM_BASE_URL') ? PLATFORM_BASE_URL : 'http://aumverse.local/epaper-saas/';
        return $baseUrl . ltrim($path, '/');
    }
    
    /**
     * Generate webhook URL for payment gateways
     * @param string $gateway Gateway name (paypal, stripe, razorpay)
     * @return string Full webhook URL
     */
    public static function getWebhookUrl($gateway) {
        $baseUrl = self::getPlatformUrl();
        return $baseUrl . "webhooks/{$gateway}.php";
    }
    
    /**
     * Extract subdomain from current request
     * @return string|null Subdomain or null if not found
     */
    public static function getCurrentSubdomain() {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $parts = explode('.', $host);
        
        // If we have at least 3 parts (subdomain.aumverse.local)
        if (count($parts) >= 3) {
            $subdomain = $parts[0];
            // Exclude main domain and common subdomains
            if (!in_array($subdomain, ['www', 'aumverse', 'mail', 'ftp', 'admin'])) {
                return $subdomain;
            }
        }
        
        return null;
    }
    
    /**
     * Check if current request is for a tenant
     * @return bool True if this is a tenant request
     */
    public static function isTenantRequest() {
        return self::getCurrentSubdomain() !== null;
    }
    
    /**
     * Generate signup URL for a specific plan
     * @param string $plan Plan identifier (basic, professional, enterprise)
     * @return string Full signup URL
     */
    public static function getSignupUrl($plan) {
        return self::getPlatformUrl("signup.php?plan={$plan}");
    }
    
    /**
     * Generate login URL for platform admin
     * @return string Full login URL
     */
    public static function getLoginUrl() {
        return self::getPlatformAdminUrl('login.php');
    }
    
    /**
     * Redirect to URL with proper headers
     * @param string $url Destination URL
     * @param int $statusCode HTTP status code (default 302)
     */
    public static function redirect($url, $statusCode = 302) {
        header("Location: {$url}", true, $statusCode);
        exit;
    }
    
    /**
     * Get current full URL
     * @return string Current page URL
     */
    public static function getCurrentUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'aumverse.local';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        
        return "{$protocol}://{$host}{$uri}";
    }
}
?>