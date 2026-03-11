<?php
// Customer import script
require_once(__DIR__ . '/config.php');

// Get the CSV file from the request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csvFile'])) {
    try {
        $file = $_FILES['csvFile']['tmp_name'];
        
        if (!is_uploaded_file($file)) {
            throw new Exception('Invalid file upload');
        }
        
        $conn = getDBConnection();
        $imported = 0;
        $errors = [];
        
        // Read CSV file
        $handle = fopen($file, 'r');
        $header = null;
        $row_num = 0;
        
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $row_num++;
            
            // Skip empty rows
            if (empty($data[0])) continue;
            
            // Parse header
            if ($header === null) {
                $header = $data;
                continue;
            }
            
            try {
                // Map CSV columns
                $name = trim($data[0]);
                $pay_day = (int)trim($data[1]);
                $package = trim($data[2]);
                $amount = trim($data[3]);
                
                // Clean amount (remove 'R' and spaces)
                $amount = (float)str_replace(['R', ' '], '', $amount);
                
                if (empty($name) || empty($amount)) {
                    $errors[] = "Row $row_num: Missing required fields (name or amount)";
                    continue;
                }
                
                // Check if customer exists
                $check = $conn->prepare("SELECT id FROM customers WHERE name = ?");
                $check->bind_param('s', $name);
                $check->execute();
                $check_result = $check->get_result();
                
                if ($check_result->num_rows > 0) {
                    // Customer exists, get ID
                    $customer = $check_result->fetch_assoc();
                    $customer_id = $customer['id'];
                } else {
                    // Create new customer
                    $stmt = $conn->prepare("INSERT INTO customers (name) VALUES (?)");
                    $stmt->bind_param('s', $name);
                    $stmt->execute();
                    $customer_id = $stmt->insert_id;
                    $stmt->close();
                }
                
                $check->close();
                
                // Create device/contract
                $device_name = !empty($package) ? $package : 'Service';
                $status_id = 1; // Active - 1 Device
                $today = date('Y-m-d');
                
                $device_stmt = $conn->prepare("
                    INSERT INTO devices (customer_id, device_name, status_id, monthly_amount, contract_start_date, payment_due_day)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                // Validate payment due day
                if ($pay_day < 1 || $pay_day > 31) {
                    $pay_day = 30;
                }
                
                $device_stmt->bind_param('isidsi', $customer_id, $device_name, $status_id, $amount, $today, $pay_day);
                $device_stmt->execute();
                $device_stmt->close();
                
                $imported++;
            } catch (Exception $e) {
                $errors[] = "Row $row_num: " . $e->getMessage();
            }
        }
        
        fclose($handle);
        $conn->close();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'imported' => $imported,
            'errors' => $errors,
            'message' => "$imported customers/devices imported successfully"
        ]);
    } catch (Exception $e) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    // Display upload form
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Import Customers</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-5">
            <div class="row">
                <div class="col-md-6 offset-md-3">
                    <div class="card">
                        <div class="card-header">
                            <h5>Import Customers from CSV</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label for="csvFile" class="form-label">Select CSV File</label>
                                    <input type="file" class="form-control" id="csvFile" name="csvFile" accept=".csv" required>
                                    <small class="text-muted">CSV format: Client;Pay Day;Package;Amount</small>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Import</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
