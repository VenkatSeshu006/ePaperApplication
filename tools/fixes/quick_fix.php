<?php
/**
 * Quick Fix Script for ePaper SaaS Platform
 * Auto-generated on 2025-10-02 16:57:42
 */

echo "Applying quick fixes...\n";

// Fix 1: Update payment gateway methods
$gateways = ["StripePaymentGateway.php", "PayPalPaymentGateway.php", "RazorpayPaymentGateway.php"];
foreach ($gateways as $gateway) {
    $file = __DIR__ . "/shared/classes/" . $gateway;
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $content = str_replace(
            "} catch (Exception \$e) {\n            \$this->handleError(\$e);\n        }",
            "} catch (Exception \$e) {\n            \$this->handleError(\$e);\n            return [\"success\" => false, \"error\" => \$e->getMessage()];\n        }",
            $content
        );
        file_put_contents($file, $content);
        echo "✓ Fixed return statements in $gateway\n";
    }
}

echo "Quick fixes completed!\n";
?>