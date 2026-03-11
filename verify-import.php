<?php
require_once __DIR__ . '/config.php';
$conn = getDBConnection();

// Get customer count
$result = $conn->query('SELECT COUNT(*) as count FROM customers');
$row = $result->fetch_assoc();
echo "Total Customers: " . $row['count'] . "\n";

// Get device count
$result = $conn->query('SELECT COUNT(*) as count FROM devices');
$row = $result->fetch_assoc();
echo "Total Devices: " . $row['count'] . "\n";

// Show sample data
echo "\nSample customers with devices:\n";
$result = $conn->query('
    SELECT c.id, c.name, COUNT(d.id) as device_count, SUM(d.monthly_amount) as total_monthly
    FROM customers c
    LEFT JOIN devices d ON c.id = d.customer_id
    GROUP BY c.id
    LIMIT 10
');

while ($row = $result->fetch_assoc()) {
    echo "- " . $row['name'] . ": " . $row['device_count'] . " device(s), R" . number_format($row['total_monthly'], 2) . "/month\n";
}

// Show devices with payment days
echo "\nDevices with payment due days:\n";
$result = $conn->query('
    SELECT c.name, d.device_name, d.monthly_amount, d.payment_due_day
    FROM devices d
    JOIN customers c ON d.customer_id = c.id
    LIMIT 10
');

while ($row = $result->fetch_assoc()) {
    echo "- " . $row['name'] . " (" . $row['device_name'] . "): R" . $row['monthly_amount'] . " due on day " . $row['payment_due_day'] . "\n";
}

$conn->close();
?>
