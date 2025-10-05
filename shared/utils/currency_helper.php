<?php
/**
 * Currency Helper Functions
 * Centralized currency formatting for the platform
 */

// Platform currency configuration
define('PLATFORM_CURRENCY', 'INR');
define('PLATFORM_CURRENCY_SYMBOL', '₹');
define('PLATFORM_CURRENCY_NAME', 'Indian Rupee');

/**
 * Format currency amount with Indian Rupee symbol
 * 
 * @param float $amount The amount to format
 * @param bool $showDecimals Whether to show decimal places (default: true)
 * @return string Formatted currency string
 */
function formatCurrency($amount, $showDecimals = true) {
    if ($showDecimals) {
        return PLATFORM_CURRENCY_SYMBOL . number_format($amount, 2);
    } else {
        return PLATFORM_CURRENCY_SYMBOL . number_format($amount, 0);
    }
}

/**
 * Format currency for Indian number system (lakhs/crores)
 * 
 * @param float $amount The amount to format
 * @return string Formatted currency string in Indian format
 */
function formatCurrencyIndian($amount) {
    if ($amount >= 10000000) { // 1 Crore
        return PLATFORM_CURRENCY_SYMBOL . number_format($amount / 10000000, 2) . ' Cr';
    } elseif ($amount >= 100000) { // 1 Lakh
        return PLATFORM_CURRENCY_SYMBOL . number_format($amount / 100000, 2) . ' L';
    } elseif ($amount >= 1000) {
        return PLATFORM_CURRENCY_SYMBOL . number_format($amount / 1000, 2) . 'K';
    } else {
        return PLATFORM_CURRENCY_SYMBOL . number_format($amount, 2);
    }
}

/**
 * Get currency symbol
 * 
 * @return string Currency symbol
 */
function getCurrencySymbol() {
    return PLATFORM_CURRENCY_SYMBOL;
}

/**
 * Get currency code
 * 
 * @return string Currency code (e.g., 'INR')
 */
function getCurrencyCode() {
    return PLATFORM_CURRENCY;
}
