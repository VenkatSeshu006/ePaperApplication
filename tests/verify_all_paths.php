<?php
/**
 * Comprehensive path verification test
 */

require_once __DIR__ . '/../shared/config/platform_config.php';

echo "<h2>Comprehensive Path Verification</h2>\n";

$paths = [
    'ROOT_PATH' => ROOT_PATH,
    'PLATFORM_ADMIN_PATH' => PLATFORM_ADMIN_PATH,
    'TENANT_TEMPLATE_PATH' => TENANT_TEMPLATE_PATH,
    'TENANTS_PATH' => TENANTS_PATH,
    'SHARED_PATH' => SHARED_PATH
];

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr style='background: #f0f0f0;'><th>Constant</th><th>Path</th><th>Exists</th><th>Status</th></tr>\n";

$allGood = true;

foreach ($paths as $name => $path) {
    $exists = is_dir($path);
    $status = $exists ? '✅ OK' : '❌ Missing';
    
    if (!$exists) {
        $allGood = false;
    }
    
    echo "<tr>\n";
    echo "<td><strong>$name</strong></td>\n";
    echo "<td><code>" . htmlspecialchars($path) . "</code></td>\n";
    echo "<td>" . ($exists ? 'YES' : 'NO') . "</td>\n";
    echo "<td>$status</td>\n";
    echo "</tr>\n";
}

echo "</table>\n";

// Check specific important files
$importantFiles = [
    'ePaper Schema' => TENANT_TEMPLATE_PATH . 'ePaper.sql',
    'Platform Config' => SHARED_PATH . 'config/platform_config.php',
    'TenantManager' => SHARED_PATH . 'classes/TenantManager.php',
    'DatabaseManager' => SHARED_PATH . 'classes/DatabaseManager.php',
    'Platform Admin Index' => PLATFORM_ADMIN_PATH . 'index.php'
];

echo "<h3>Important Files Check</h3>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr style='background: #f0f0f0;'><th>File</th><th>Path</th><th>Exists</th><th>Size</th></tr>\n";

foreach ($importantFiles as $name => $filePath) {
    $exists = file_exists($filePath);
    $size = $exists ? filesize($filePath) : 0;
    
    if (!$exists) {
        $allGood = false;
    }
    
    echo "<tr>\n";
    echo "<td><strong>$name</strong></td>\n";
    echo "<td><code>" . htmlspecialchars($filePath) . "</code></td>\n";
    echo "<td>" . ($exists ? '✅ YES' : '❌ NO') . "</td>\n";
    echo "<td>" . ($exists ? number_format($size) . ' bytes' : 'N/A') . "</td>\n";
    echo "</tr>\n";
}

echo "</table>\n";

if ($allGood) {
    echo "<h3>🎉 All Paths and Files are Correct!</h3>\n";
    echo "<p>✅ The signup process should now work without path-related errors.</p>\n";
} else {
    echo "<h3>⚠️ Some Issues Found</h3>\n";
    echo "<p>❌ Please check the missing paths/files above.</p>\n";
}

?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
table { margin: 20px 0; }
th { padding: 8px; background: #f0f0f0; }
td { padding: 8px; }
code { background: #f0f0f0; padding: 2px 4px; border-radius: 3px; font-size: 0.9em; }
</style>