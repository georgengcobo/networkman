<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/middleware.php');

ApiMiddleware::enableCORS();

// Don't verify JWT for debugging
$method = $_SERVER['REQUEST_METHOD'];
$full_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($full_uri, PHP_URL_PATH);
$path_cleaned = str_replace('/networkman/api/', '', $path);

$debug_info = [
    'full_uri' => $full_uri,
    'parsed_path' => $path,
    'cleaned_path' => $path_cleaned,
    'method' => $method,
    'server_request_uri' => $_SERVER['REQUEST_URI'],
    'script_filename' => $_SERVER['SCRIPT_FILENAME'] ?? 'not set',
    'php_self' => $_SERVER['PHP_SELF'] ?? 'not set',
    'query_string' => $_SERVER['QUERY_STRING'] ?? 'not set',
    'checks' => [
        'path === "customers"' => ($path_cleaned === 'customers'),
        'path === "dashboard/stats"' => ($path_cleaned === 'dashboard/stats'),
        'strpos(path, "customers")' => strpos($path_cleaned, 'customers') !== false,
    ]
];

header('Content-Type: application/json');
echo json_encode($debug_info, JSON_PRETTY_PRINT);
?>
