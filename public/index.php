<?php
/**
 * NetworkMan Public Router
 * Serves files from the public folder
 */

$request_uri = $_SERVER['REQUEST_URI'];
$request_path = parse_url($request_uri, PHP_URL_PATH);

// Remove /networkman/public from path
$base_paths = ['/networkman/public/', '/networkman/public', '/networkman/', '/networkman'];
foreach ($base_paths as $base) {
    if (strpos($request_path, $base) === 0) {
        $request_path = substr($request_path, strlen($base));
        break;
    }
}

// Normalize
$request_path = '/' . ltrim($request_path, '/');

// If root, serve login
if ($request_path === '/') {
    $request_path = '/login.html';
}

// Serve the file
$file = __DIR__ . $request_path;

// Security check
$real_file = realpath($file);
$real_dir = realpath(__DIR__);

if ($real_file && $real_dir && strpos($real_file, $real_dir) === 0 && file_exists($real_file) && is_file($real_file)) {
    // Determine MIME type
    $ext = pathinfo($real_file, PATHINFO_EXTENSION);
    $types = [
        'html' => 'text/html; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
    ];
    
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=3600');
    readfile($real_file);
    exit;
}

// Try with .html extension
if (!preg_match('/\.\w+$/', $request_path)) {
    $html_file = __DIR__ . $request_path . '.html';
    if (file_exists($html_file) && is_file($html_file)) {
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        readfile($html_file);
        exit;
    }
}

// 404
http_response_code(404);
header('Content-Type: text/html');
echo '<h1>404 - File Not Found</h1><p>' . htmlspecialchars($request_path) . '</p>';
?>

