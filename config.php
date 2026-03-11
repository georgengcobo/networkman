<?php
// Suppress PHP error display - errors will be logged instead
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Debug mode - set to true to see detailed error messages in responses
define('DEBUG_MODE', false); // Set to true for deployment troubleshooting

// Set JSON response header globally
header('Content-Type: application/json');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Sivloith!@1');
define('DB_NAME', 'networkman');

// JWT Secret Key
define('JWT_SECRET', 'your_super_secret_jwt_key_change_this_in_production');

// App settings
define('APP_NAME', 'NetworkMan');
define('APP_URL', 'http://localhost/networkman');

// SMS API settings (you'll provide endpoint)
define('SMS_API_ENDPOINT', '');
define('SMS_API_KEY', '');

// Session timeout
define('SESSION_TIMEOUT', 3600); // 1 hour

// CORS settings
define('ALLOWED_ORIGINS', ['http://localhost', 'http://localhost:8000', 'http://127.0.0.1']);

// Set custom error handler to prevent PHP warnings from being displayed
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Log the error but don't display it
    error_log("[$errno] $errstr in $errfile on line $errline");
    return true;
});

// Create database connection
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            $error_msg = $conn->connect_error;
            error_log("DB Connection Error: $error_msg | Host: " . DB_HOST . " | User: " . DB_USER . " | Database: " . DB_NAME);
            
            http_response_code(500);
            $response = ['error' => 'Database connection failed'];
            
            // Add detailed error info in development/debugging
            if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
                $response['debug'] = [
                    'connect_error' => $error_msg,
                    'host' => DB_HOST,
                    'user' => DB_USER,
                    'database' => DB_NAME
                ];
            }
            
            echo json_encode($response);
            exit();
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        error_log("DB Connection Exception: " . $e->getMessage());
        http_response_code(500);
        $response = ['error' => 'Database connection failed'];
        
        if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
            $response['debug'] = ['exception' => $e->getMessage()];
        }
        
        echo json_encode($response);
        exit();
    }
}
?>
