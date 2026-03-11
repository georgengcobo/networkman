<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/middleware.php');

ApiMiddleware::enableCORS();

$user = ApiMiddleware::verifyJWT();
ApiMiddleware::requireRole($user, 'admin');

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/networkman/api/', '', $path);

$conn = getDBConnection();

// Get all users
if ($method === 'GET' && $path === 'admin/users') {
    $result = $conn->query("
        SELECT id, username, email, full_name, role, is_active, is_blocked, last_login, created_at
        FROM users
        ORDER BY created_at DESC
    ");
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    ApiMiddleware::sendSuccess($users);
}

// Get active sessions
if ($method === 'GET' && $path === 'admin/sessions') {
    $result = $conn->query("
        SELECT 
            us.id, u.id as user_id, u.username, u.full_name, u.email, 
            us.ip_address, us.login_time, us.last_activity, us.is_active
        FROM user_sessions us
        JOIN users u ON us.user_id = u.id
        WHERE us.is_active = TRUE
        ORDER BY us.login_time DESC
    ");
    
    $sessions = [];
    while ($row = $result->fetch_assoc()) {
        $sessions[] = $row;
    }
    
    ApiMiddleware::sendSuccess($sessions);
}

// Add user
if ($method === 'POST' && $path === 'admin/users') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['username', 'password', 'email', 'full_name'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            ApiMiddleware::sendError("$field is required", 400);
        }
    }
    
    // Check if user exists
    $check = $conn->query("SELECT id FROM users WHERE username = '" . $conn->real_escape_string($data['username']) . "'");
    if ($check->num_rows > 0) {
        ApiMiddleware::sendError('Username already exists', 400);
    }
    
    $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT);
    $role = $data['role'] ?? 'user';
    
    $stmt = $conn->prepare("
        INSERT INTO users (username, password, email, full_name, role, is_active)
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    $stmt->bind_param('sssss', $data['username'], $hashed_password, $data['email'], $data['full_name'], $role);
    
    if (!$stmt->execute()) {
        ApiMiddleware::sendError('Failed to create user', 500);
    }
    
    ApiMiddleware::logAudit($conn, $user['id'], 'CREATE', 'user', $stmt->insert_id, null, $data);
    
    ApiMiddleware::sendSuccess(['user_id' => $stmt->insert_id], 'User created successfully', 201);
}

// Update user
if ($method === 'PUT' && preg_match('/^admin\/users\/(\d+)$/', $path, $matches)) {
    $user_id = $matches[1];
    $data = json_decode(file_get_contents('php://input'), true);
    
    $updates = [];
    $params = [];
    $types = '';
    
    if (isset($data['email'])) {
        $updates[] = 'email = ?';
        $params[] = $data['email'];
        $types .= 's';
    }
    
    if (isset($data['full_name'])) {
        $updates[] = 'full_name = ?';
        $params[] = $data['full_name'];
        $types .= 's';
    }
    
    if (isset($data['role'])) {
        $updates[] = 'role = ?';
        $params[] = $data['role'];
        $types .= 's';
    }
    
    if (isset($data['is_active'])) {
        $updates[] = 'is_active = ?';
        $params[] = intval($data['is_active']);
        $types .= 'i';
    }
    
    if (empty($updates)) {
        ApiMiddleware::sendError('No fields to update', 400);
    }
    
    $params[] = $user_id;
    $types .= 'i';
    
    $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'UPDATE', 'user', $user_id, null, $data);
    
    ApiMiddleware::sendSuccess([], 'User updated');
}

// Change password
if ($method === 'POST' && preg_match('/^admin\/users\/(\d+)\/change-password$/', $path, $matches)) {
    $target_user_id = $matches[1];
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['new_password'])) {
        ApiMiddleware::sendError('new_password is required', 400);
    }
    
    $hashed_password = password_hash($data['new_password'], PASSWORD_BCRYPT);
    
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param('si', $hashed_password, $target_user_id);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'UPDATE', 'user_password', $target_user_id);
    
    ApiMiddleware::sendSuccess([], 'Password changed successfully');
}

// Block/Unblock user
if ($method === 'POST' && preg_match('/^admin\/users\/(\d+)\/block$/', $path, $matches)) {
    $target_user_id = $matches[1];
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['is_blocked'])) {
        ApiMiddleware::sendError('is_blocked is required', 400);
    }
    
    $is_blocked = $data['is_blocked'] ? 1 : 0;
    
    $stmt = $conn->prepare("UPDATE users SET is_blocked = ? WHERE id = ?");
    $stmt->bind_param('ii', $is_blocked, $target_user_id);
    $stmt->execute();
    $stmt->close();
    
    $action = $is_blocked ? 'BLOCK' : 'UNBLOCK';
    ApiMiddleware::logAudit($conn, $user['id'], $action, 'user', $target_user_id);
    
    ApiMiddleware::sendSuccess([], 'User ' . ($is_blocked ? 'blocked' : 'unblocked'));
}

// Delete user
if ($method === 'DELETE' && preg_match('/^admin\/users\/(\d+)$/', $path, $matches)) {
    $target_user_id = $matches[1];
    
    // Prevent deleting the only admin
    $admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc();
    if ($admin_count['count'] <= 1) {
        ApiMiddleware::sendError('Cannot delete the only admin user', 400);
    }
    
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param('i', $target_user_id);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'DELETE', 'user', $target_user_id);
    
    ApiMiddleware::sendSuccess([], 'User deleted');
}

// Get status lookup
if ($method === 'GET' && $path === 'admin/statuses') {
    $result = $conn->query("SELECT * FROM contract_statuses ORDER BY status_name ASC");
    
    $statuses = [];
    while ($row = $result->fetch_assoc()) {
        $statuses[] = $row;
    }
    
    ApiMiddleware::sendSuccess($statuses);
}

// Add status
if ($method === 'POST' && $path === 'admin/statuses') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['status_name'])) {
        ApiMiddleware::sendError('status_name is required', 400);
    }
    
    $is_active = $data['is_active_contract'] ?? true;
    $color_code = $data['color_code'] ?? '#6c757d';
    
    $stmt = $conn->prepare("
        INSERT INTO contract_statuses (status_name, description, is_active_contract, color_code)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param('ssis', $data['status_name'], $data['description'], $is_active, $color_code);
    
    if (!$stmt->execute()) {
        ApiMiddleware::sendError('Failed to add status', 500);
    }
    
    ApiMiddleware::logAudit($conn, $user['id'], 'CREATE', 'contract_status', $stmt->insert_id, null, $data);
    
    ApiMiddleware::sendSuccess(['status_id' => $stmt->insert_id], 'Status added', 201);
}

// Delete status
if ($method === 'DELETE' && preg_match('/^admin\/statuses\/(\d+)$/', $path, $matches)) {
    $status_id = $matches[1];
    
    $stmt = $conn->prepare("DELETE FROM contract_statuses WHERE id = ?");
    $stmt->bind_param('i', $status_id);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'DELETE', 'contract_status', $status_id);
    
    ApiMiddleware::sendSuccess([], 'Status deleted');
}

// Get SMS templates
if ($method === 'GET' && $path === 'admin/sms-templates') {
    $result = $conn->query("SELECT * FROM sms_templates ORDER BY template_name ASC");
    
    $templates = [];
    while ($row = $result->fetch_assoc()) {
        $templates[] = $row;
    }
    
    ApiMiddleware::sendSuccess($templates);
}

// Send SMS reminder
if ($method === 'POST' && $path === 'send-sms') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['device_id']) || !isset($data['template_id'])) {
        ApiMiddleware::sendError('device_id and template_id are required', 400);
    }
    
    // Get device and customer info
    $query = "SELECT d.id, d.monthly_amount, c.name, c.phone, cs.status_name 
              FROM devices d 
              JOIN customers c ON d.customer_id = c.id
              LEFT JOIN contract_statuses cs ON d.status_id = cs.id
              WHERE d.id = " . $data['device_id'];
    $device = $conn->query($query)->fetch_assoc();
    
    if (!$device) {
        ApiMiddleware::sendError('Device not found', 404);
    }
    
    // Get template
    $template = $conn->query("SELECT * FROM sms_templates WHERE id = " . $data['template_id'])->fetch_assoc();
    
    if (!$template) {
        ApiMiddleware::sendError('Template not found', 404);
    }
    
    // Parse template variables
    $message = $template['template_content'];
    $message = str_replace('{customer_name}', $device['name'], $message);
    $message = str_replace('{amount}', $device['monthly_amount'], $message);
    $message = str_replace('{status}', $device['status_name'], $message);
    
    // Log SMS
    $stmt = $conn->prepare("
        INSERT INTO sms_logs (device_id, phone_number, template_id, message_content, sent_by_user_id, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->bind_param('isssi', $data['device_id'], $device['phone'], $data['template_id'], $message, $user['id']);
    $stmt->execute();
    $sms_id = $stmt->insert_id;
    $stmt->close();
    
    // TODO: Call your SMS API endpoint here with $message and $device['phone']
    // For now, just mark as sent
    $update = $conn->prepare("UPDATE sms_logs SET status = 'sent' WHERE id = ?");
    $update->bind_param('i', $sms_id);
    $update->execute();
    $update->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'SEND_SMS', 'sms_log', $sms_id, null, ['template_id' => $data['template_id']]);
    
    ApiMiddleware::sendSuccess(['sms_id' => $sms_id, 'message' => $message, 'phone' => $device['phone']], 'SMS queued for sending');
}

// Get detailed payment report by date range
if ($method === 'GET' && preg_match('/^admin\/reports\/payment-details/', $path)) {
    $start_date = $_GET['start_date'] ?? null;
    $end_date = $_GET['end_date'] ?? null;
    
    $where_clause = "1=1";
    if ($start_date) {
        $where_clause .= " AND p.payment_date >= '" . $conn->real_escape_string($start_date) . "'";
    }
    if ($end_date) {
        $where_clause .= " AND p.payment_date <= '" . $conn->real_escape_string($end_date) . "'";
    }
    
    $query = "
        SELECT 
            p.id,
            c.name as customer_name,
            d.device_name,
            p.payment_date,
            p.amount,
            p.payment_method,
            p.reference_number,
            p.notes,
            u.full_name as recorded_by
        FROM payments p
        JOIN devices d ON p.device_id = d.id
        JOIN customers c ON d.customer_id = c.id
        JOIN users u ON p.recorded_by_user_id = u.id
        WHERE $where_clause
        ORDER BY p.payment_date DESC
    ";
    
    $result = $conn->query($query);
    if (!$result) {
        ApiMiddleware::sendError('Database error: ' . $conn->error, 500);
    }
    
    $payments = [];
    $total_amount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
        $total_amount += $row['amount'];
    }
    
    ApiMiddleware::sendSuccess([
        'payments' => $payments,
        'total_amount' => round($total_amount, 2),
        'payment_count' => count($payments)
    ]);
}

// Get customer report with revenue breakdown
if ($method === 'GET' && $path === 'admin/reports/customer-metrics') {
    // Get total customers and breakdown by status
    $summary = $conn->query("
        SELECT 
            COUNT(DISTINCT c.id) as total_customers,
            COUNT(DISTINCT CASE WHEN d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1) THEN c.id END) as active_customers,
            SUM(CASE WHEN d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1) THEN 1 ELSE 0 END) as active_devices,
            SUM(CASE WHEN d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1) THEN d.monthly_amount ELSE 0 END) as total_revenue
        FROM customers c
        LEFT JOIN devices d ON c.id = d.customer_id
    ")->fetch_assoc();
    
    // Get customer details with metrics
    $query = "
        SELECT 
            c.id,
            c.name,
            COUNT(DISTINCT d.id) as device_count,
            COUNT(DISTINCT CASE WHEN d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1) THEN d.id END) as active_devices,
            SUM(CASE WHEN d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1) THEN d.monthly_amount ELSE 0 END) as monthly_revenue,
            COALESCE(SUM(p.amount), 0) as total_paid
        FROM customers c
        LEFT JOIN devices d ON c.id = d.customer_id
        LEFT JOIN payments p ON d.id = p.device_id
        GROUP BY c.id
        ORDER BY c.name ASC
    ";
    
    $result = $conn->query($query);
    if (!$result) {
        ApiMiddleware::sendError('Database error: ' . $conn->error, 500);
    }
    
    $customers = [];
    $total_revenue = 0;
    $total_paid_all = 0;
    
    while ($row = $result->fetch_assoc()) {
        $monthly_revenue = $row['monthly_revenue'] ?? 0;
        $total_paid = $row['total_paid'] ?? 0;
        
        // Calculate expected total and amount due
        $devices_result = $conn->query("
            SELECT d.id FROM devices d
            WHERE d.customer_id = " . $row['id'] . "
            AND d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)
        ");
        
        $amount_due = 0;
        while ($device = $devices_result->fetch_assoc()) {
            $status = ApiMiddleware::calculateDevicePaymentStatus($conn, $device['id']);
            $amount_due += $status['due'];
        }
        
        $row['amount_due'] = round($amount_due, 2);
        $row['total_paid'] = round($total_paid, 2);
        $row['monthly_revenue'] = round($monthly_revenue, 2);
        
        $customers[] = $row;
        $total_revenue += $monthly_revenue;
        $total_paid_all += $total_paid;
    }
    
    ApiMiddleware::sendSuccess([
        'summary' => $summary,
        'customers' => $customers,
        'total_monthly_revenue' => round($total_revenue, 2),
        'total_paid_all_time' => round($total_paid_all, 2),
        'total_amount_due' => round($total_revenue + (($total_paid_all - $total_revenue) > 0 ? 0 : ($total_revenue - $total_paid_all)), 2)
    ]);
}

$conn->close();
ApiMiddleware::sendError('Endpoint not found', 404);
?>
