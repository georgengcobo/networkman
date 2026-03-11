<?php
// Test direct API call without routing through index.php
header('Content-Type: application/json');

echo json_encode([
    'message' => 'Testing direct API call',
    'request_uri' => $_SERVER['REQUEST_URI'],
    'request_method' => $_SERVER['REQUEST_METHOD'],
    'path_info' => $_SERVER['PATH_INFO'] ?? 'not set',
    'script_filename' => $_SERVER['SCRIPT_FILENAME'],
    'document_root' => $_SERVER['DOCUMENT_ROOT']
]);
?>
