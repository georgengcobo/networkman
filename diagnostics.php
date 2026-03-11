<?php
// Diagnostic script to check Apache and file access
echo "=== NetworkMan Diagnostics ===\n\n";

echo "1. Checking file existence:\n";
echo "   customers.html exists: " . (file_exists('/xamppv2/htdocs/networkman/public/customers.html') ? 'YES' : 'NO') . "\n";
echo "   login.html exists: " . (file_exists('/xamppv2/htdocs/networkman/public/login.html') ? 'YES' : 'NO') . "\n";
echo "   .htaccess exists: " . (file_exists('/xamppv2/htdocs/networkman/public/.htaccess') ? 'YES' : 'NO') . "\n";

echo "\n2. Checking Apache modules:\n";
echo "   mod_rewrite: " . (extension_loaded('rewrite') || function_exists('apache_get_modules') ? 'CHECK' : 'UNKNOWN') . "\n";

if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    echo "   mod_rewrite enabled: " . (in_array('mod_rewrite', $modules) ? 'YES' : 'NO') . "\n";
}

echo "\n3. PHP Configuration:\n";
echo "   PHP Version: " . phpversion() . "\n";
echo "   Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "\n";
echo "   Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "   Request URI: " . $_SERVER['REQUEST_URI'] . "\n";

echo "\n4. Checking if files are readable:\n";
$file = '/xamppv2/htdocs/networkman/public/customers.html';
if (file_exists($file)) {
    echo "   File size: " . filesize($file) . " bytes\n";
    echo "   File readable: " . (is_readable($file) ? 'YES' : 'NO') . "\n";
    echo "   File permissions: " . substr(sprintf('%o', fileperms($file)), -4) . "\n";
}

echo "\n5. Test direct PHP output:\n";
echo "   Status: OK\n";
?>
