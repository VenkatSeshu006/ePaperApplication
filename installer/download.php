<?php
/**
 * Package Download Handler
 * Secure download of installation packages
 */

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

if (!isset($_GET['package'])) {
    http_response_code(400);
    die('Package ID required');
}

$packageId = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['package']);
$packagePath = __DIR__ . '/packages/';
$zipFile = $packagePath . $packageId . '.zip';

// Verify package exists
if (!file_exists($zipFile)) {
    http_response_code(404);
    die('Package not found or expired');
}

// Check if package is still valid (7 days)
$createdTime = filemtime($zipFile);
if (time() - $createdTime > (7 * 24 * 60 * 60)) {
    unlink($zipFile); // Clean up expired package
    http_response_code(410);
    die('Package has expired. Please generate a new one.');
}

// Log download
$logEntry = date('Y-m-d H:i:s') . " - Package downloaded: {$packageId} - IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
file_put_contents(__DIR__ . '/download_log.txt', $logEntry, FILE_APPEND | LOCK_EX);

// Send file
$filename = 'epaper-installer-' . $packageId . '.zip';
$filesize = filesize($zipFile);

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . $filesize);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Send file in chunks to handle large files
$file = fopen($zipFile, 'rb');
while (!feof($file)) {
    echo fread($file, 8192);
    flush();
}
fclose($file);

// Optional: Clean up after download (comment out if you want to keep packages)
// unlink($zipFile);

exit;
?>