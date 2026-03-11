<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/jwt.php');
require_once(__DIR__ . '/middleware.php');

ApiMiddleware::enableCORS();

$method = $_SERVER['REQUEST_METHOD'];

// Handle direct auth.php calls or RESTful routing
if ($method === 'POST') {
    // Check if using query parameter or path-based routing
    $action = isset($_GET['action']) ? $_GET['action'] : null;
    
    // If no action param, try to extract from path
    if (!$action) {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if (strpos($path, '/login') !== false) {
            $action = 'login';
        } elseif (strpos($path, '/logout') !== false) {
            $action = 'logout';
        }
    }
    
    if ($action === 'login') {
        handleLogin();
    } elseif ($action === 'logout') {
        handleLogout();
    } else {
        ApiMiddleware::sendError('Action not specified or invalid', 400);
    }
} else {
    ApiMiddleware::sendError('Method not allowed', 405);
}

function handleLogin() {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['username']) || !isset($data['password'])) {
            ApiMiddleware::sendError('Username and password required', 400);
        }
        
        $conn = getDBConnection();
        $username = $data['username'];
        $password = $data['password'];
        
        $stmt = $conn->prepare("SELECT id, username, password, email, full_name, role, is_active, is_blocked FROM users WHERE username = ?");
        
        if (!$stmt) {
            ApiMiddleware::sendError('Database error', 500);
        }
        
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            $conn->close();
            ApiMiddleware::sendError('Invalid credentials', 401);
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user['is_blocked']) {
            $conn->close();
            ApiMiddleware::sendError('User account is blocked', 403);
        }
        
        if (!$user['is_active']) {
            $conn->close();
            ApiMiddleware::sendError('User account is inactive', 403);
        }
        
        // Use password_verify for bcrypt hashed passwords
        if (!password_verify($password, $user['password'])) {
            $conn->close();
            ApiMiddleware::sendError('Invalid credentials', 401);
        }
        
        // Create JWT token
        $payload = [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + 28800 // 8 hours
        ];
        
        $token = JWT::encode($payload, JWT_SECRET);
        
        // Log session
        $ip = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        $stmt = $conn->prepare("
            INSERT INTO user_sessions (user_id, jwt_token, ip_address, user_agent)
            VALUES (?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            ApiMiddleware::sendError('Database error', 500);
        }
        
        $stmt->bind_param('isss', $user['id'], $token, $ip, $user_agent);
        $stmt->execute();
        $stmt->close();
        
        // Update last login
        $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        if ($update_stmt) {
            $update_stmt->bind_param('i', $user['id']);
            $update_stmt->execute();
            $update_stmt->close();
        }
        
        // Audit log
        ApiMiddleware::logAudit($conn, $user['id'], 'LOGIN', 'user', $user['id']);
        
        $conn->close();
        
        ApiMiddleware::sendSuccess([
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ]
        ], 'Login successful', 200);
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        ApiMiddleware::sendError('Login failed', 500);
    }
}

function handleLogout() {
    try {
        $user = ApiMiddleware::verifyJWT();
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("
            UPDATE user_sessions SET is_active = FALSE, logout_time = NOW() 
            WHERE user_id = ? AND is_active = TRUE
        ");
        
        if (!$stmt) {
            ApiMiddleware::sendError('Database error', 500);
        }
        
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->close();
        
        ApiMiddleware::logAudit($conn, $user['id'], 'LOGOUT', 'user', $user['id']);
        
        $conn->close();
        
        ApiMiddleware::sendSuccess([], 'Logout successful');
    } catch (Exception $e) {
        error_log("Logout error: " . $e->getMessage());
        ApiMiddleware::sendError('Logout failed', 500);
    }
}
?>
