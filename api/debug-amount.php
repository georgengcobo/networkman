<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/middleware.php');

ApiMiddleware::enableCORS();

// Simple test - no JWT required
$conn = getDBConnection();

// Get first 5 customers with all data
$result = $conn->query("
    SELECT 
        c.id, c.name,
        COUNT(d.id) as device_count,
        SUM(d.monthly_amount) as total_monthly,
        SUM(CASE WHEN d.status_id IN (SELECT id FROM contract_statuses WHERE is_active_contract = 1) 
                 AND d.id NOT IN (SELECT device_id FROM payments WHERE YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE()))
            THEN d.monthly_amount ELSE 0 END) as amount_due
    FROM customers c
    LEFT JOIN devices d ON c.id = d.customer_id
    GROUP BY c.id
    LIMIT 5
");

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode([
    'debug' => true,
    'total_rows' => count($data),
    'sample_data' => $data
], JSON_PRETTY_PRINT);
?>
