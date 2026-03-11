<?php
// Comprehensive diagnostic
echo "=== NetworkMan Complete Diagnostics ===\n\n";

echo "1. Root .htaccess content:\n";
$htaccess = @file_get_contents(__DIR__ . '/.htaccess');
echo $htaccess ? "✓ Exists\n" . "---\n" . substr($htaccess, 0, 200) . "...\n" : "✗ Not found\n";

echo "\n2. Index.php exists: " . (file_exists(__DIR__ . '/index.php') ? "✓" : "✗") . "\n";

echo "\n3. Public folder files:\n";
$files = glob(__DIR__ . '/public/*.html');
foreach ($files as $f) {
    echo "   - " . basename($f) . "\n";
}

echo "\n4. API files:\n";
$files = glob(__DIR__ . '/api/*.php');
foreach ($files as $f) {
    echo "   - " . basename($f) . "\n";
}

echo "\n5. Test direct API file call:\n";
$auth_file = __DIR__ . '/api/auth.php';
echo "   auth.php exists: " . (file_exists($auth_file) ? "✓" : "✗") . "\n";
echo "   auth.php is readable: " . (is_readable($auth_file) ? "✓" : "✗") . "\n";

echo "\n6. Database test:\n";
require_once __DIR__ . '/config.php';
try {
    $conn = getDBConnection();
    $result = $conn->query("SELECT COUNT(*) as count FROM customers");
    $row = $result->fetch_assoc();
    echo "   Connection: ✓ OK\n";
    echo "   Customers: " . $row['count'] . "\n";
    $conn->close();
} catch (Exception $e) {
    echo "   Connection: ✗ FAILED\n";
}

echo "\n7. Routing simulation:\n";
$_SERVER['REQUEST_URI'] = '/networkman/api/customers';
$request_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_path = substr($request_path, strlen('/networkman'));
$request_path = '/' . trim($request_path, '/');
echo "   URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "   Parsed path: " . $request_path . "\n";
echo "   Is API route: " . (strpos($request_path, '/api/') === 0 ? "✓ YES" : "✗ NO") . "\n";

if (strpos($request_path, '/api/') === 0) {
    $api_path = substr($request_path, 5);
    $parts = explode('/', $api_path);
    $endpoint = preg_replace('/\.php$/', '', array_shift($parts));
    echo "   Endpoint: " . $endpoint . "\n";
    
    $api_map = [
        'auth' => 'auth.php',
        'customers' => 'customers.php',
        'devices' => 'customers.php',
        'payments' => 'customers.php',
        'dashboard' => 'customers.php',
        'admin' => 'admin.php',
    ];
    
    $api_file = isset($api_map[$endpoint]) ? __DIR__ . '/api/' . $api_map[$endpoint] : null;
    echo "   Mapped to: " . ($api_file ? basename($api_file) : 'NOT FOUND') . "\n";
    echo "   File exists: " . (file_exists($api_file) ? "✓" : "✗") . "\n";
}

echo "\n✓ Diagnostics complete\n";
?>
