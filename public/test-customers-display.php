<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../api/middleware.php');

// Simulate the API request
$conn = getDBConnection();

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
    echo "Database error: " . $conn->error;
    exit;
}

$customers = [];
$total_due = 0;

while ($row = $result->fetch_assoc()) {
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

$conn->close();

// Display as HTML table
?>
<!DOCTYPE html>
<html>
<head>
    <title>Customers Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h1>Customers List</h1>
    <p>Total customers: <?php echo count($customers); ?></p>
    <p>Total due: R<?php echo number_format($total_due, 2); ?></p>
    
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Name</th>
                <th>Account #</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Devices</th>
                <th>Amount Due</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $customer): ?>
            <tr>
                <td><?php echo htmlspecialchars($customer['name']); ?></td>
                <td><?php echo htmlspecialchars($customer['account_number'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></td>
                <td><?php echo $customer['device_count']; ?></td>
                <td>R<?php echo number_format($customer['amount_due'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
