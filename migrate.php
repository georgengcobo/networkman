<?php
// Migration to add payment_due_day to devices table
require_once(__DIR__ . '/config.php');

try {
    $conn = getDBConnection();
    
    // Check if column already exists
    $result = $conn->query("SHOW COLUMNS FROM devices LIKE 'payment_due_day'");
    
    if ($result->num_rows == 0) {
        // Add the column
        $sql = "ALTER TABLE devices ADD COLUMN payment_due_day INT DEFAULT 30 COMMENT 'Day of month payment is due (1-31, defaults to 30)'";
        
        if ($conn->query($sql)) {
            echo json_encode(['success' => true, 'message' => 'Migration completed: payment_due_day column added']);
        } else {
            throw new Exception("Migration failed: " . $conn->error);
        }
    } else {
        echo json_encode(['success' => true, 'message' => 'Column already exists']);
    }
    
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
