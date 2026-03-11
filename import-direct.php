<?php
// Direct CSV import from file
require_once(__DIR__ . '/config.php');

try {
    $conn = getDBConnection();
    
    // CSV data from the attachment
    $csv_content = <<<'CSV'
Client;Pay Day of month;Package/contract;Amount
Ayanda Zulu;30;Router;500
Bee ghost;20;Unlimited;R450
BK Zungu;30;Unlimited;R450
Bongani;15;Unlimited;450
Slindelo;15;Router x  2;R1 000
Big 11;30;Fibre 100x50;1700
Fikile Nongoma ;30;Router;450
Lindani Mbatha;30;Unlimited;450
Hardware;30;Unlimited;R450
Khoza;30;Router;R450
Kwa Ntuli;30;Unlimited;R450
Kwa Nxumalo KwaNjoko ;15;Unlimited ;450
Lawyer (Dlamini) ;30;Router;R500
Lwazi;30;Unlimited;R450
Mahama;30;Unlimited;R350
Makhaya ;25;Unlimited;500
Mandisa;15;Unlimited;R450
Manyawo ejozini ;30;Router ;R500
Mapholoba;15;Unlimited;R450
Maphumulo Exam;15;Router;450
MaZulu;15;Unlimited;R500
Linda ;20;Unlimited;
Mike & Nathi;30;unlimited;R450
Sanele Mkuze River side;30;Unlimited;250
Bawinile;30;Unlimited;R450
Ngubane;20;Unlimited;R450
Njoko;30;Unlimited ;R450
Sgora ;30;Unlimited;R600
Nqobile;7;Unlimited;450
Noxolo Mkuze River Side;30;Unlimited;R250
Piyoyo;30;Router;450
Power ;30;Home & Town;800
Mtobie;25;Unlimited;R450
Sangweni ;30;Unlimited;450
Samke;30;2 users;R250
Sayi;30;Unlimited;450
Sbu;15;Unlimited;R450
Senzo Mngomezulu ;15;Unlimited;450
Nxumalo Olundi ;30;Router;500
Thabethe Lodge ;30;Unlimited;450
Scelo KwaNjoko ;30;Unlimited;450
Skhumbuzo ;30;Router;500
Gama;15;Unlimited;450
Steve;30;Router ;R500
Thembeka;15;Unlimited;250
Zanele;30;Unlimited;R450
Zifo;30;Unlimited;R450
Madam Nxumalo ;30;Unlimited;450
Thobeka;30;Unlimited;450
Sya Sibiya;30;Unlimited;450
Peter Big 11;30;Fibre 100/50mbps ;1700
Thandeka;30;unlimited ;450
Mfihlo Manzini ;30;Unlimited;450
Mzala Lodge;30;Unlimited;450
Sophumelela;15;Router;600
Magagula NUB;15;Router;600
Senzo Ejozini ;30;Router ;600
Potters Lodge ;30;Unlimited & manage;800
Melusi Emancwangeni;30;Unlimited;450
Nokwazi;30;Unlimited;450
Mthembu EMachibini ;30;Unlimited;450
Dladla;30;Unlimited;450
MaZulu EBhanganoma ;30;Router ;600
Sakhile Nyawo Emsiyane ;30;Outdoor Router ;600
Thola KwaNjoko ;30;router ;450
Mkhize;15;Router;600
Dube;15;Unlimited;450
CSV;
    
    $lines = explode("\n", $csv_content);
    $imported = 0;
    $errors = [];
    $today = date('Y-m-d');
    
    // Skip header
    foreach (array_slice($lines, 1) as $line_num => $line) {
        $line = trim($line);
        
        // Skip empty lines
        if (empty($line)) continue;
        
        // Parse CSV line (semicolon-separated)
        $data = str_getcsv($line, ';');
        
        if (count($data) < 3) continue;
        
        try {
            $name = trim($data[0]);
            $pay_day = (int)trim($data[1]);
            $package = trim($data[2]);
            $amount = trim($data[3] ?? '');
            
            // Skip if no name or amount
            if (empty($name) || empty($amount)) {
                $errors[] = "Skipped: $name - missing amount";
                continue;
            }
            
            // Clean amount (remove 'R', spaces, and convert)
            $amount = (float)str_replace(['R', ' ', ','], '', $amount);
            
            // Validate payment day
            if ($pay_day < 1 || $pay_day > 31) {
                $pay_day = 30;
            }
            
            // Check if customer exists
            $check = $conn->prepare("SELECT id FROM customers WHERE TRIM(name) = TRIM(?)");
            $check->bind_param('s', $name);
            $check->execute();
            $check_result = $check->get_result();
            
            if ($check_result->num_rows > 0) {
                // Customer exists
                $customer = $check_result->fetch_assoc();
                $customer_id = $customer['id'];
            } else {
                // Create new customer
                $insert = $conn->prepare("INSERT INTO customers (name) VALUES (?)");
                $insert->bind_param('s', $name);
                if (!$insert->execute()) {
                    throw new Exception($insert->error);
                }
                $customer_id = $insert->insert_id;
                $insert->close();
            }
            
            $check->close();
            
            // Create device/contract
            $device_name = !empty($package) ? $package : 'Service';
            $status_id = 1; // Active - 1 Device
            
            // Insert device
            $device = $conn->prepare("
                INSERT INTO devices (customer_id, device_name, status_id, monthly_amount, contract_start_date, payment_due_day)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            if (!$device->bind_param('isidsi', $customer_id, $device_name, $status_id, $amount, $today, $pay_day)) {
                throw new Exception($device->error);
            }
            
            if (!$device->execute()) {
                throw new Exception($device->error);
            }
            
            $device->close();
            $imported++;
            
        } catch (Exception $e) {
            $errors[] = "Error on line " . ($line_num + 2) . ": " . $e->getMessage();
        }
    }
    
    $conn->close();
    
    // Output results
    echo json_encode([
        'success' => true,
        'imported' => $imported,
        'total_errors' => count($errors),
        'errors' => array_slice($errors, 0, 10), // Show first 10 errors
        'message' => "$imported customers and devices imported successfully"
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_PRETTY_PRINT);
}
?>
