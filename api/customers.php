<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/middleware.php');

ApiMiddleware::enableCORS();

$user = ApiMiddleware::verifyJWT();
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/networkman/api/', '', $path);

$conn = getDBConnection();

// Get all contract statuses
if ($method === 'GET' && $path === 'statuses') {
    $result = $conn->query("SELECT id, status_name, description, is_active_contract, color_code FROM contract_statuses ORDER BY status_name");
    $statuses = [];
    while ($row = $result->fetch_assoc()) {
        $statuses[] = $row;
    }
    ApiMiddleware::sendSuccess($statuses);
}

// Dashboard stats
if ($method === 'GET' && $path === 'dashboard/stats') {
    // Total customers with active devices
    $total_result = $conn->query("SELECT COUNT(DISTINCT customer_id) as count FROM devices WHERE status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)");
    $total_customers = $total_result ? $total_result->fetch_assoc() : ['count' => 0];
    
    // Get all devices with active contracts and calculate total due
    $devices_result = $conn->query("
        SELECT id FROM devices 
        WHERE status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)
    ");
    
    $total_due = 0;
    $devices_with_due = 0;
    
    while ($device = $devices_result->fetch_assoc()) {
        $status = ApiMiddleware::calculateDevicePaymentStatus($conn, $device['id']);
        if ($status['due'] > 0) {
            $devices_with_due++;
            $total_due += $status['due'];
        }
    }
    
    ApiMiddleware::sendSuccess([
        'total_customers' => (int)$total_customers['count'],
        'total_missing_payments' => (int)$devices_with_due,
        'total_amount_due' => round($total_due, 2),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

// Get all customers with active contracts
if ($method === 'GET' && $path === 'customers') {
    $query = "
        SELECT 
            c.id, c.name, c.phone, c.email, c.account_number, c.status_id,
            COUNT(DISTINCT d.id) as device_count,
            cust_status.status_name as customer_status_name
        FROM customers c
        LEFT JOIN devices d ON c.id = d.customer_id AND d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)
        LEFT JOIN contract_statuses cust_status ON c.status_id = cust_status.id
        GROUP BY c.id, c.name, c.phone, c.email, c.account_number, c.status_id, cust_status.status_name
        ORDER BY c.name ASC
    ";
    
    $result = $conn->query($query);
    if (!$result) {
        ApiMiddleware::sendError('Database error: ' . $conn->error, 500);
    }
    
    $customers = [];
    $total_due = 0;
    
    while ($row = $result->fetch_assoc()) {
        // Get all ACTIVE devices for this customer to calculate cumulative due
        $devices_result = $conn->query("
            SELECT d.id, d.payment_due_day FROM devices d
            WHERE d.customer_id = " . (int)$row['id'] . " 
            AND d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)
        ");
        $customer_due = 0;
        $payment_due_days = [];
        
        while ($device = $devices_result->fetch_assoc()) {
            $status = ApiMiddleware::calculateDevicePaymentStatus($conn, $device['id']);
            $customer_due += $status['due'];
            if ($device['payment_due_day']) {
                $payment_due_days[] = $device['payment_due_day'];
            }
        }
        
        $row['amount_due'] = round($customer_due, 2);
        $row['payment_due_days'] = implode(', ', array_unique($payment_due_days)) ?: 'N/A';
        $total_due += $customer_due;
        $customers[] = $row;
    }
    
    ApiMiddleware::sendSuccess(['customers' => $customers, 'total_due' => round($total_due, 2)]);
}

// Get customer details with devices
if ($method === 'GET' && preg_match('/^customers\/(\d+)$/', $path, $matches)) {
    $customer_id = $matches[1];
    
    $customer = $conn->query("SELECT * FROM customers WHERE id = $customer_id")->fetch_assoc();
    
    if (!$customer) {
        ApiMiddleware::sendError('Customer not found', 404);
    }
    
    $devices = $conn->query("
        SELECT d.*, cs.status_name, cs.color_code
        FROM devices d
        LEFT JOIN contract_statuses cs ON d.status_id = cs.id
        WHERE d.customer_id = $customer_id
        ORDER BY d.created_at DESC
    ");
    
    $customer['devices'] = [];
    $total_due = 0;
    while ($device = $devices->fetch_assoc()) {
        // Add payment status calculations to each device
        $payment_status = ApiMiddleware::calculateDevicePaymentStatus($conn, $device['id']);
        $device['expected_amount'] = $payment_status['expected'];
        $device['total_paid'] = $payment_status['paid'];
        $device['amount_due'] = $payment_status['due'];
        $total_due += $payment_status['due'];
        $customer['devices'][] = $device;
    }
    $customer['total_due'] = round($total_due, 2);
    
    ApiMiddleware::sendSuccess($customer);
}

// Get payment history for device
if ($method === 'GET' && preg_match('/^devices\/(\d+)\/payments$/', $path, $matches)) {
    $device_id = $matches[1];
    
    $result = $conn->query("
        SELECT p.*, u.full_name
        FROM payments p
        LEFT JOIN users u ON p.recorded_by_user_id = u.id
        WHERE p.device_id = $device_id
        ORDER BY p.payment_date DESC
    ");
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    ApiMiddleware::sendSuccess($payments);
}

// Add customer
if ($method === 'POST' && $path === 'customers') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['name'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            ApiMiddleware::sendError("$field is required", 400);
        }
    }
    
    $name = $data['name'];
    $account_number = $data['account_number'] ?? null;
    $phone = $data['phone'] ?? null;
    $email = $data['email'] ?? null;
    $address = $data['address'] ?? null;
    $city = $data['city'] ?? null;
    $postal_code = $data['postal_code'] ?? null;
    
    $stmt = $conn->prepare("
        INSERT INTO customers (name, account_number, phone, email, address, city, postal_code)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->bind_param('sssssss', $name, $account_number, $phone, $email, $address, $city, $postal_code);
    $stmt->execute();
    
    if ($stmt->error) {
        ApiMiddleware::sendError('Failed to create customer: ' . $stmt->error, 500);
    }
    
    $customer_id = $stmt->insert_id;
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'CREATE', 'customers', $customer_id, null, ['name' => $name]);
    
    ApiMiddleware::sendSuccess(['id' => $customer_id], 'Customer created successfully');
}

// Update customer
if ($method === 'PUT' && preg_match('/^customers\/(\d+)$/', $path, $matches)) {
    $customer_id = $matches[1];
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if customer exists
    $customer = $conn->query("SELECT id FROM customers WHERE id = $customer_id")->fetch_assoc();
    if (!$customer) {
        ApiMiddleware::sendError('Customer not found', 404);
    }
    
    $updates = [];
    $params = [];
    $types = '';
    
    if (isset($data['name'])) {
        $updates[] = 'name = ?';
        $params[] = $data['name'];
        $types .= 's';
    }
    
    if (isset($data['account_number'])) {
        $updates[] = 'account_number = ?';
        $params[] = $data['account_number'];
        $types .= 's';
    }
    
    if (isset($data['phone'])) {
        $updates[] = 'phone = ?';
        $params[] = $data['phone'];
        $types .= 's';
    }
    
    if (isset($data['email'])) {
        $updates[] = 'email = ?';
        $params[] = $data['email'];
        $types .= 's';
    }
    
    if (isset($data['address'])) {
        $updates[] = 'address = ?';
        $params[] = $data['address'];
        $types .= 's';
    }
    
    if (isset($data['city'])) {
        $updates[] = 'city = ?';
        $params[] = $data['city'];
        $types .= 's';
    }
    
    if (isset($data['postal_code'])) {
        $updates[] = 'postal_code = ?';
        $params[] = $data['postal_code'];
        $types .= 's';
    }
    
    if (isset($data['status_id'])) {
        $updates[] = 'status_id = ?';
        $params[] = $data['status_id'] ?: null;
        $types .= 'i';
    }
    
    if (empty($updates)) {
        ApiMiddleware::sendError('No fields to update', 400);
    }
    
    $params[] = $customer_id;
    $types .= 'i';
    
    $query = "UPDATE customers SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'UPDATE', 'customers', $customer_id, null, $data);
    
    ApiMiddleware::sendSuccess([], 'Customer updated successfully');
}

// Add device
if ($method === 'POST' && $path === 'devices') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['customer_id', 'device_name', 'status_id', 'monthly_amount', 'payment_due_day'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            ApiMiddleware::sendError("$field is required", 400);
        }
    }
    
    // Validate payment_due_day is between 1-31
    $payment_due_day = intval($data['payment_due_day']);
    if ($payment_due_day < 1 || $payment_due_day > 31) {
        ApiMiddleware::sendError('Payment due day must be between 1 and 31', 400);
    }
    
    $stmt = $conn->prepare("
        INSERT INTO devices (customer_id, device_name, device_type, mac_address, status_id, monthly_amount, payment_due_day, contract_start_date, contract_end_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $contract_start = $data['contract_start_date'] ?? date('Y-m-d');
    $contract_end = $data['contract_end_date'] ?? null;
    $device_type = $data['device_type'] ?? 'internet';
    $mac_address = $data['mac_address'] ?? null;
    
    $stmt->bind_param('isssidsss', 
        $data['customer_id'], 
        $data['device_name'], 
        $device_type,
        $mac_address,
        $data['status_id'], 
        $data['monthly_amount'],
        $payment_due_day,
        $contract_start,
        $contract_end
    );
    
    if (!$stmt->execute()) {
        ApiMiddleware::sendError('Failed to add device', 500);
    }
    
    $device_id = $stmt->insert_id;
    ApiMiddleware::logAudit($conn, $user['id'], 'CREATE', 'device', $device_id, null, $data);
    
    ApiMiddleware::sendSuccess(['device_id' => $device_id], 'Device added successfully', 201);
}

// Update device status with comment
if ($method === 'PUT' && preg_match('/^devices\/(\d+)\/status$/', $path, $matches)) {
    $device_id = $matches[1];
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['new_status_id']) || !isset($data['comment'])) {
        ApiMiddleware::sendError('new_status_id and comment are required', 400);
    }
    
    // Get old status
    $device = $conn->query("SELECT status_id FROM devices WHERE id = $device_id")->fetch_assoc();
    if (!$device) {
        ApiMiddleware::sendError('Device not found', 404);
    }
    
    // Update device status
    $stmt = $conn->prepare("UPDATE devices SET status_id = ? WHERE id = ?");
    $stmt->bind_param('ii', $data['new_status_id'], $device_id);
    $stmt->execute();
    $stmt->close();
    
    // Log status change
    $stmt = $conn->prepare("
        INSERT INTO device_status_history (device_id, old_status_id, new_status_id, changed_by_user_id, comment)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('iiiis', $device_id, $device['status_id'], $data['new_status_id'], $user['id'], $data['comment']);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'UPDATE', 'device_status', $device_id, 
        ['old_status_id' => $device['status_id']], ['new_status_id' => $data['new_status_id'], 'comment' => $data['comment']]);
    
    ApiMiddleware::sendSuccess([], 'Device status updated');
}

// Delete device
if ($method === 'DELETE' && preg_match('/^devices\/(\d+)$/', $path, $matches)) {
    $device_id = $matches[1];
    
    $stmt = $conn->prepare("DELETE FROM devices WHERE id = ?");
    $stmt->bind_param('i', $device_id);
    $stmt->execute();
    $stmt->close();
    
    ApiMiddleware::logAudit($conn, $user['id'], 'DELETE', 'device', $device_id);
    
    ApiMiddleware::sendSuccess([], 'Device deleted');
}

// Add payment
if ($method === 'POST' && $path === 'payments') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['device_id', 'payment_date', 'amount'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            ApiMiddleware::sendError("$field is required", 400);
        }
    }
    
    $stmt = $conn->prepare("
        INSERT INTO payments (device_id, payment_date, amount, payment_method, reference_number, notes, recorded_by_user_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $payment_method = $data['payment_method'] ?? 'cash';
    $reference = $data['reference_number'] ?? null;
    $notes = $data['notes'] ?? null;
    
    $stmt->bind_param('isdsiss',
        $data['device_id'],
        $data['payment_date'],
        $data['amount'],
        $payment_method,
        $reference,
        $notes,
        $user['id']
    );
    
    if (!$stmt->execute()) {
        ApiMiddleware::sendError('Failed to record payment', 500);
    }
    
    ApiMiddleware::logAudit($conn, $user['id'], 'CREATE', 'payment', $stmt->insert_id, null, $data);
    
    ApiMiddleware::sendSuccess(['payment_id' => $stmt->insert_id], 'Payment recorded successfully', 201);
}

$conn->close();
ApiMiddleware::sendError('Endpoint not found', 404);
?>
