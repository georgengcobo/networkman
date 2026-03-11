<?php
// Simulate the exact API call that JavaScript makes
header('Content-Type: application/json');

require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../api/middleware.php');

// Create a mock user so we don't need authentication
class MockMiddleware extends ApiMiddleware {
    public static function verifyJWT() {
        return (object)[
            'id' => 1,
            'username' => 'admin',
            'role' => 'admin'
        ];
    }
}

// Set up the request
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/networkman/api/customers';

$method = 'GET';
$path = 'customers';
$conn = getDBConnection();

// Execute the exact same code as in api/customers.php
if ($method === 'GET' && $path === 'customers') {
    $query = "
        SELECT 
            c.id, c.name, c.phone, c.email, c.account_number,
            COUNT(DISTINCT d.id) as device_count,
            MAX(cs.status_name) as latest_status
        FROM customers c
        LEFT JOIN devices d ON c.id = d.customer_id AND d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)
        LEFT JOIN contract_statuses cs ON d.status_id = cs.id
        GROUP BY c.id
        ORDER BY c.name ASC
    ";
    
    $result = $conn->query($query);
    if (!$result) {
        echo json_encode(['error' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $customers = [];
    $total_due = 0;
    
    while ($row = $result->fetch_assoc()) {
        // Get all ACTIVE devices for this customer to calculate cumulative due
        $devices_result = $conn->query("
            SELECT d.id FROM devices d
            WHERE d.customer_id = " . (int)$row['id'] . " 
            AND d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1)
        ");
        $customer_due = 0;
        
        while ($device = $devices_result->fetch_assoc()) {
            $status = ApiMiddleware::calculateDevicePaymentStatus($conn, $device['id']);
            $customer_due += $status['due'];
        }
        
        $row['amount_due'] = round($customer_due, 2);
        $total_due += $customer_due;
        $customers[] = $row;
    }
    
    // EXACT response format
    $response = [
        'success' => true,
        'message' => 'Success',
        'data' => [
            'customers' => $customers,
            'total_due' => round($total_due, 2)
        ]
    ];
    
    echo json_encode($response);
}

$conn->close();
?>
