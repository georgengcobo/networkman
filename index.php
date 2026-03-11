<?php
/**
 * NetworkMan - Simplified Unified Router
 * Handles all routing for API and public content
 */

error_reporting(0);
ini_set('display_errors', 0);

$request_uri = $_SERVER['REQUEST_URI'];
$request_path = parse_url($request_uri, PHP_URL_PATH);

// Remove the /networkman base path
$base_path = '/networkman';
if (strpos($request_path, $base_path) === 0) {
    $request_path = substr($request_path, strlen($base_path));
}

// Normalize path
$request_path = '/' . trim($request_path, '/');

// ROUTE: /api/* 
if (strpos($request_path, '/api/') === 0) {
    $api_path = substr($request_path, 5); // Remove '/api/'
    $parts = explode('/', $api_path);
    $endpoint = preg_replace('/\.php$/', '', array_shift($parts));
    
    $api_map = [
        'auth' => 'auth.php',
        'customers' => 'customers.php',
        'devices' => 'customers.php',
        'payments' => 'customers.php',
        'dashboard' => 'customers.php',
        'statuses' => 'customers.php',
        'admin' => 'admin.php',
        'users' => 'admin.php',
        'sms' => 'admin.php',
        'debug' => 'debug.php',
    ];
    
    $api_file = isset($api_map[$endpoint]) ? __DIR__ . '/api/' . $api_map[$endpoint] : null;
    
    if ($api_file && file_exists($api_file)) {
        $_SERVER['PATH_INFO'] = '/' . $api_path;
        require $api_file;
        exit;
    }
    
    header('Content-Type: application/json');
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'API endpoint not found']);
    exit;
}

// ROUTE: / or /public/*
$file_path = trim($request_path, '/');
if (empty($file_path)) $file_path = 'login.html';

$public_file = __DIR__ . '/public/' . $file_path;

// Check if file exists
if (file_exists($public_file) && is_file($public_file)) {
    $ext = pathinfo($public_file, PATHINFO_EXTENSION);
    $types = [
        'html' => 'text/html; charset=UTF-8',
        'js' => 'application/javascript',
        'css' => 'text/css',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
    ];
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    readfile($public_file);
    exit;
}

// Try with .html extension
if (!preg_match('/\.\w+$/', $file_path)) {
    $html_file = __DIR__ . '/public/' . $file_path . '.html';
    if (file_exists($html_file)) {
        header('Content-Type: text/html; charset=UTF-8');
        readfile($html_file);
        exit;
    }
}

// 404
header('Content-Type: text/html');
http_response_code(404);
echo '<h1>404 - Not Found</h1>';
?>
