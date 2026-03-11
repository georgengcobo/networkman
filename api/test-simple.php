<?php
// Quick test - does routing work?
header('Content-Type: application/json');

$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

// Simple response
echo json_encode([
    'status' => 'OK',
    'uri' => $uri,
    'path' => $path,
    'file' => __FILE__,
    'message' => 'If you see this, routing is working!'
]);
?>
