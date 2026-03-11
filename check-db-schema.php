<?php
require_once(__DIR__ . '/config.php');

$conn = getDBConnection();

// Check if users table exists
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows === 0) {
    echo "ERROR: 'users' table does not exist!\n";
} else {
    echo "✓ 'users' table exists\n\n";
    
    // Get column info for users table
    $columns = $conn->query("DESCRIBE users");
    echo "Column structure:\n";
    while ($row = $columns->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")" . ($row['Null'] === 'NO' ? " NOT NULL" : "") . "\n";
    }
    
    // Check for data
    $count = $conn->query("SELECT COUNT(*) as cnt FROM users")->fetch_assoc();
    echo "\nTotal users: " . $count['cnt'] . "\n";
    
    if ($count['cnt'] > 0) {
        echo "\nExisting users:\n";
        $users = $conn->query("SELECT id, email, full_name FROM users");
        while ($user = $users->fetch_assoc()) {
            echo "  ID: " . $user['id'] . ", Email: " . $user['email'] . ", Name: " . $user['full_name'] . "\n";
        }
    }
}

$conn->close();
?>
