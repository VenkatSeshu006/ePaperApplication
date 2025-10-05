<?php
/**
 * Payment Gateway Return Statement Fixer
 * Ensures all catch blocks have proper return statements
 */

echo "=== Payment Gateway Return Statement Fixer ===\n\n";

$gatewayFiles = [
    'shared/classes/StripePaymentGateway.php',
    'shared/classes/PayPalPaymentGateway.php',
    'shared/classes/RazorpayPaymentGateway.php'
];

foreach ($gatewayFiles as $file) {
    echo "Processing: $file\n";
    
    $content = file_get_contents($file);
    $originalContent = $content;
    
    // Find catch blocks that don't have return statements
    $pattern = '/(\}\s*catch\s*\([^)]+\)\s*\{[^}]*\$this->handleError[^}]*)((?!\breturn\b)[^}]*)\}/s';
    
    $content = preg_replace_callback($pattern, function($matches) {
        $catchBlock = $matches[0];
        
        // Check if it already has a return statement
        if (strpos($catchBlock, 'return') !== false) {
            return $catchBlock; // Already has return, don't modify
        }
        
        // Add return statement before the closing brace
        $fixedBlock = rtrim($catchBlock, '}');
        $fixedBlock .= "\n            return ['status' => 'error', 'message' => 'Payment processing failed'];";
        $fixedBlock .= "\n        }";
        
        return $fixedBlock;
    }, $content);
    
    // Alternative pattern for catch blocks with just handleError calls
    $pattern2 = '/(\}\s*catch\s*\([^)]+\)\s*\{\s*\$this->handleError\([^)]+\);\s*)\}/s';
    
    $content = preg_replace($pattern2, '$1' . "\n            return ['status' => 'error', 'message' => 'Payment processing failed'];\n        }", $content);
    
    // Write back if changed
    if ($content !== $originalContent) {
        file_put_contents($file, $content);
        echo "   ✓ Fixed return statements\n";
    } else {
        echo "   - No changes needed\n";
    }
}

echo "\nPayment gateway fixes completed!\n";
?>