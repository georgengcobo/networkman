<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/jwt.php');

class ApiMiddleware {
    
    public static function enableCORS() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }
    
    public static function verifyJWT() {
        try {
            $headers = getallheaders();
            
            if (!isset($headers['Authorization'])) {
                self::sendError('Authorization header missing', 401);
            }
            
            $auth_header = $headers['Authorization'];
            $parts = explode(' ', $auth_header);
            
            if (count($parts) != 2 || $parts[0] != 'Bearer') {
                self::sendError('Invalid authorization header', 401);
            }
            
            $token = $parts[1];
            
            $payload = JWT::decode($token, JWT_SECRET);
            return $payload;
        } catch (Exception $e) {
            self::sendError('Invalid or expired token', 401);
        }
    }
    
    public static function requireRole($user_data, $required_role) {
        if ($user_data['role'] != $required_role && $user_data['role'] != 'admin') {
            self::sendError('Insufficient permissions', 403);
        }
    }
    
    public static function logAudit($conn, $user_id, $action, $entity_type, $entity_id, $old_values = null, $new_values = null) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            $old_json = $old_values ? json_encode($old_values) : null;
            $new_json = $new_values ? json_encode($new_values) : null;
            
            $stmt = $conn->prepare("
                INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if (!$stmt) {
                error_log("Audit log prepare error: " . $conn->error);
                return;
            }
            
            $stmt->bind_param('issiisss', $user_id, $action, $entity_type, $entity_id, $old_json, $new_json, $ip, $user_agent);
            
            if (!$stmt->execute()) {
                error_log("Audit log execute error: " . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("Audit log exception: " . $e->getMessage());
        }
    }
    
    public static function sendError($message, $code = 400) {
        http_response_code($code);
        echo json_encode(['error' => $message, 'code' => $code]);
        exit();
    }
    
    public static function sendSuccess($data, $message = 'Success', $code = 200) {
        http_response_code($code);
        echo json_encode(['success' => true, 'message' => $message, 'data' => $data]);
        exit();
    }

    /**
     * Calculate expected payment amount from contract start date to a given date
     * Takes into account payment_due_day each month
     * 
     * @param DateTime|string $contract_start_date - When the contract started
     * @param int $payment_due_day - Day of month payment is due (1-31)
     * @param decimal $monthly_amount - Monthly payment amount
     * @param DateTime|string $calculate_until - Calculate up to this date (defaults to today)
     * @return decimal - Expected total amount payable
     */
    public static function calculateExpectedPayment($contract_start_date, $payment_due_day, $monthly_amount, $calculate_until = null) {
        if (!$contract_start_date || !$monthly_amount) {
            return 0;
        }

        // Convert to DateTime objects if strings
        $start = $contract_start_date instanceof DateTime ? 
            $contract_start_date : 
            new DateTime($contract_start_date);
        
        $until = $calculate_until instanceof DateTime ? 
            $calculate_until : 
            ($calculate_until ? new DateTime($calculate_until) : new DateTime());
        
        // Count how many payment due dates have passed
        $payment_count = 0;
        $current_month = new DateTime($start->format('Y-m-01'));
        
        while ($current_month <= $until) {
            // Create the payment due date for this month
            $payment_date = new DateTime($current_month->format('Y-m-01'));
            // Set the day (cap at 28 to avoid month overflow issues)
            $day = min($payment_due_day, 28);
            $payment_date->setDate($current_month->format('Y'), $current_month->format('m'), $day);
            
            // If payment due date has passed (on or before the until date)
            if ($payment_date <= $until && $payment_date >= $start) {
                $payment_count++;
            }
            
            // Move to next month
            $current_month->modify('+1 month');
        }
        
        return $payment_count * $monthly_amount;
    }

    /**
     * Calculate amount due for a device based on cumulative payment history
     * 
     * @param mysqli $conn - Database connection
     * @param int $device_id - Device ID
     * @return array - ['expected' => decimal, 'paid' => decimal, 'due' => decimal]
     */
    public static function calculateDevicePaymentStatus($conn, $device_id) {
        // Get device details
        $device_result = $conn->query("
            SELECT d.monthly_amount, d.contract_start_date, d.payment_due_day, d.contract_end_date
            FROM devices d
            WHERE d.id = $device_id
        ");
        
        if (!$device_result || $device_result->num_rows === 0) {
            return ['expected' => 0, 'paid' => 0, 'due' => 0];
        }
        
        $device = $device_result->fetch_assoc();
        $payment_due_day = $device['payment_due_day'] ?? 30;
        
        // Calculate expected amount from contract start to today (or contract end if set)
        $calculate_until = $device['contract_end_date'] ? 
            new DateTime($device['contract_end_date']) : 
            new DateTime();
        
        $expected = self::calculateExpectedPayment(
            $device['contract_start_date'],
            $payment_due_day,
            $device['monthly_amount'],
            $calculate_until
        );
        
        // Get total paid
        $paid_result = $conn->query("
            SELECT COALESCE(SUM(amount), 0) as total_paid
            FROM payments
            WHERE device_id = $device_id
        ");
        
        $paid = $paid_result ? $paid_result->fetch_assoc()['total_paid'] : 0;
        
        // Calculate due (expected - paid, cannot be negative)
        $due = max(0, $expected - $paid);
        
        return [
            'expected' => (float)$expected,
            'paid' => (float)$paid,
            'due' => (float)$due
        ];
    }
}
?>
