<?php

class CredentialGenerator {
    
    /**
     * Generate secure random password
     */
    public static function generatePassword($length = 12, $includeSpecialChars = true) {
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $specialChars = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $chars = $lowercase . $uppercase . $numbers;
        if ($includeSpecialChars) {
            $chars .= $specialChars;
        }
        
        $password = '';
        
        // Ensure at least one character from each required set
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        
        if ($includeSpecialChars) {
            $password .= $specialChars[random_int(0, strlen($specialChars) - 1)];
        }
        
        // Fill the rest randomly
        $remainingLength = $length - strlen($password);
        for ($i = 0; $i < $remainingLength; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        
        // Shuffle the password to randomize character positions
        return str_shuffle($password);
    }
    
    /**
     * Generate unique subdomain suggestion
     */
    public static function generateSubdomain($companyName, $maxLength = 20) {
        // Clean company name
        $subdomain = strtolower($companyName);
        $subdomain = preg_replace('/[^a-z0-9\s]/', '', $subdomain);
        $subdomain = preg_replace('/\s+/', '-', trim($subdomain));
        $subdomain = substr($subdomain, 0, $maxLength);
        $subdomain = trim($subdomain, '-');
        
        // Ensure minimum length
        if (strlen($subdomain) < 3) {
            $subdomain .= rand(100, 999);
        }
        
        return $subdomain;
    }
    
    /**
     * Generate admin credentials for new tenant
     */
    public static function generateTenantCredentials($tenantData) {
        return [
            'email' => $tenantData['admin_email'],
            'password' => self::generatePassword(12, false), // Exclude special chars for better compatibility
            'username' => $tenantData['admin_email']
        ];
    }
    
    /**
     * Generate secure API key
     */
    public static function generateApiKey($prefix = '', $length = 32) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $key = '';
        
        for ($i = 0; $i < $length; $i++) {
            $key .= $chars[random_int(0, strlen($chars) - 1)];
        }
        
        return $prefix ? $prefix . '_' . $key : $key;
    }
    
    /**
     * Generate secure token for password reset, email verification, etc.
     */
    public static function generateSecureToken($length = 64) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Validate password strength
     */
    public static function validatePasswordStrength($password, $minLength = 8) {
        $errors = [];
        
        if (strlen($password) < $minLength) {
            $errors[] = "Password must be at least {$minLength} characters long";
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'strength' => self::calculatePasswordStrength($password)
        ];
    }
    
    /**
     * Calculate password strength score (0-100)
     */
    private static function calculatePasswordStrength($password) {
        $score = 0;
        $length = strlen($password);
        
        // Length scoring
        if ($length >= 8) $score += 25;
        if ($length >= 12) $score += 15;
        if ($length >= 16) $score += 10;
        
        // Character variety
        if (preg_match('/[a-z]/', $password)) $score += 10;
        if (preg_match('/[A-Z]/', $password)) $score += 10;
        if (preg_match('/[0-9]/', $password)) $score += 10;
        if (preg_match('/[^a-zA-Z0-9]/', $password)) $score += 20;
        
        return min(100, $score);
    }
    
    /**
     * Generate temporary login token
     */
    public static function generateLoginToken($userId, $expiryHours = 24) {
        $payload = [
            'user_id' => $userId,
            'expires' => time() + ($expiryHours * 3600),
            'random' => random_bytes(16)
        ];
        
        return base64_encode(json_encode($payload));
    }
    
    /**
     * Validate login token
     */
    public static function validateLoginToken($token) {
        try {
            $payload = json_decode(base64_decode($token), true);
            
            if (!$payload || !isset($payload['user_id'], $payload['expires'])) {
                return false;
            }
            
            if (time() > $payload['expires']) {
                return false; // Token expired
            }
            
            return $payload['user_id'];
            
        } catch (Exception $e) {
            return false;
        }
    }
}

?>