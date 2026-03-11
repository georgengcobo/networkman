-- Create Database
CREATE DATABASE IF NOT EXISTS networkman;
USE networkman;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(100),
    role ENUM('admin', 'user') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    is_blocked BOOLEAN DEFAULT FALSE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
);

-- Customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    city VARCHAR(50),
    postal_code VARCHAR(20),
    account_number VARCHAR(50) UNIQUE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_phone (phone)
);

-- Status lookup table
CREATE TABLE IF NOT EXISTS contract_statuses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    status_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    is_active_contract BOOLEAN DEFAULT TRUE,
    color_code VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Devices table
CREATE TABLE IF NOT EXISTS devices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    device_name VARCHAR(100),
    device_type VARCHAR(50),
    mac_address VARCHAR(17),
    status_id INT NOT NULL,
    monthly_amount DECIMAL(10, 2),
    payment_due_day INT DEFAULT 30 COMMENT 'Day of month payment is due (1-31)',
    contract_start_date DATE,
    contract_end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (status_id) REFERENCES contract_statuses(id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_status_id (status_id)
);

-- Device status change history with comments
CREATE TABLE IF NOT EXISTS device_status_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    device_id INT NOT NULL,
    old_status_id INT,
    new_status_id INT NOT NULL,
    changed_by_user_id INT NOT NULL,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE,
    FOREIGN KEY (old_status_id) REFERENCES contract_statuses(id),
    FOREIGN KEY (new_status_id) REFERENCES contract_statuses(id),
    FOREIGN KEY (changed_by_user_id) REFERENCES users(id),
    INDEX idx_device_id (device_id),
    INDEX idx_created_at (created_at)
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    device_id INT NOT NULL,
    payment_date DATE,
    amount DECIMAL(10, 2),
    payment_method ENUM('cash', 'cheque', 'bank_transfer', 'mobile_money', 'other') DEFAULT 'cash',
    reference_number VARCHAR(50),
    notes TEXT,
    recorded_by_user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by_user_id) REFERENCES users(id),
    INDEX idx_device_id (device_id),
    INDEX idx_payment_date (payment_date)
);

-- SMS Templates table
CREATE TABLE IF NOT EXISTS sms_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_name VARCHAR(100) NOT NULL,
    template_content TEXT NOT NULL,
    variables TEXT COMMENT 'JSON array of variables like ["{customer_name}", "{amount}", "{due_date}"]',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- SMS sent logs
CREATE TABLE IF NOT EXISTS sms_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    device_id INT NOT NULL,
    phone_number VARCHAR(20),
    template_id INT,
    message_content TEXT,
    sent_by_user_id INT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    response_code VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES sms_templates(id),
    FOREIGN KEY (sent_by_user_id) REFERENCES users(id),
    INDEX idx_device_id (device_id),
    INDEX idx_status (status)
);

-- Audit logs
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100),
    entity_type VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_entity_type (entity_type),
    INDEX idx_created_at (created_at)
);

-- User sessions (for tracking who's logged in)
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    jwt_token VARCHAR(500),
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    logout_time DATETIME,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_active (is_active)
);

-- Insert default statuses
INSERT INTO contract_statuses (status_name, description, is_active_contract, color_code) VALUES
('Active - 1 Device', '1 active device', TRUE, '#28a745'),
('Active - 2 Devices', '2 active devices', TRUE, '#17a2b8'),
('Inactive - Removed', 'Contract removed by customer', FALSE, '#6c757d'),
('Inactive - Stolen', 'Device reported as stolen', FALSE, '#dc3545');

-- Insert default admin user (password: admin123 - MD5: 0192023a7bbd73250516f069df18b500)
INSERT INTO users (username, password, email, full_name, role, is_active) VALUES
('admin', '0192023a7bbd73250516f069df18b500', 'admin@networkman.local', 'Administrator', 'admin', TRUE);

-- Create indexes for performance
CREATE INDEX idx_payment_customer ON payments(device_id, payment_date);
CREATE INDEX idx_device_customer_status ON devices(customer_id, status_id);
