<?php
// Emergency password reset script
// Usage: http://localhost/networkman/reset-admin.php

require_once(__DIR__ . '/config.php');

try {
    $conn = getDBConnection();
    
    // Generate new password hash for "admin123" using MD5
    $new_password = 'admin123';
    $hashed_password = md5($new_password);
    
    // Update admin user
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param('s', $hashed_password);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Admin password has been reset to: admin123',
        'username' => 'admin',
        'password' => 'admin123'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
