-- ============================================
-- Courier Management System Database
-- 100% Dynamic Data - Pakistani Context
-- ============================================

CREATE DATABASE IF NOT EXISTS courier_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE courier_management;

-- ============================================
-- Table: users (Admin, Agent, Customer)
-- ============================================
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    role ENUM('admin', 'agent', 'customer') NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    profile_image VARCHAR(255) DEFAULT 'default-avatar.png',
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: cities (Pakistani Cities)
-- ============================================
CREATE TABLE cities (
    city_id INT PRIMARY KEY AUTO_INCREMENT,
    city_name VARCHAR(100) NOT NULL,
    province VARCHAR(50) NOT NULL,
    postal_code VARCHAR(10),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: services (Courier Service Types)
-- ============================================
CREATE TABLE services (
    service_id INT PRIMARY KEY AUTO_INCREMENT,
    service_name VARCHAR(100) NOT NULL,
    description TEXT,
    base_rate DECIMAL(10,2) NOT NULL,
    rate_per_kg DECIMAL(10,2) NOT NULL,
    estimated_days INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    icon VARCHAR(50) DEFAULT 'box',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: customers (Extended Customer Info)
-- ============================================
CREATE TABLE customers (
    customer_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    address TEXT,
    city_id INT,
    postal_code VARCHAR(10),
    cnic VARCHAR(20),
    total_bookings INT DEFAULT 0,
    total_spent DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: agents (Extended Agent Info)
-- ============================================
CREATE TABLE agents (
    agent_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    employee_code VARCHAR(20) UNIQUE NOT NULL,
    city_id INT,
    address TEXT,
    cnic VARCHAR(20),
    salary DECIMAL(10,2),
    total_handled INT DEFAULT 0,
    performance_rating DECIMAL(3,2) DEFAULT 5.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (city_id) REFERENCES cities(city_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: couriers (Main Courier/Consignment)
-- ============================================
CREATE TABLE couriers (
    courier_id INT PRIMARY KEY AUTO_INCREMENT,
    tracking_number VARCHAR(20) UNIQUE NOT NULL,
    
    -- Sender Information
    sender_name VARCHAR(100) NOT NULL,
    sender_phone VARCHAR(20) NOT NULL,
    sender_email VARCHAR(100),
    sender_address TEXT NOT NULL,
    sender_city_id INT NOT NULL,
    
    -- Receiver Information
    receiver_name VARCHAR(100) NOT NULL,
    receiver_phone VARCHAR(20) NOT NULL,
    receiver_email VARCHAR(100),
    receiver_address TEXT NOT NULL,
    receiver_city_id INT NOT NULL,
    
    -- Package Details
    weight DECIMAL(10,2) NOT NULL COMMENT 'Weight in KG',
    length DECIMAL(10,2) COMMENT 'Length in CM',
    width DECIMAL(10,2) COMMENT 'Width in CM',
    height DECIMAL(10,2) COMMENT 'Height in CM',
    package_type VARCHAR(50) DEFAULT 'Document',
    description TEXT,
    
    -- Service & Pricing
    service_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    payment_status ENUM('pending', 'partial', 'paid') DEFAULT 'pending',
    payment_method VARCHAR(50),
    
    -- Status & Assignment
    current_status ENUM('pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'cancelled', 'returned') DEFAULT 'pending',
    assigned_agent_id INT,
    created_by INT NOT NULL COMMENT 'User ID who created',
    customer_id INT,
    
    -- Dates
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    pickup_date DATETIME,
    estimated_delivery DATETIME,
    actual_delivery DATETIME,
    
    -- Additional
    notes TEXT,
    is_fragile TINYINT(1) DEFAULT 0,
    insurance_value DECIMAL(10,2) DEFAULT 0.00,
    
    FOREIGN KEY (sender_city_id) REFERENCES cities(city_id),
    FOREIGN KEY (receiver_city_id) REFERENCES cities(city_id),
    FOREIGN KEY (service_id) REFERENCES services(service_id),
    FOREIGN KEY (assigned_agent_id) REFERENCES agents(agent_id),
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    
    INDEX idx_tracking (tracking_number),
    INDEX idx_status (current_status),
    INDEX idx_booking_date (booking_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: courier_tracking (Tracking History)
-- ============================================
CREATE TABLE courier_tracking (
    tracking_id INT PRIMARY KEY AUTO_INCREMENT,
    courier_id INT NOT NULL,
    status ENUM('pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'cancelled', 'returned') NOT NULL,
    location VARCHAR(100),
    remarks TEXT,
    updated_by INT NOT NULL COMMENT 'User ID who updated',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(user_id),
    INDEX idx_courier (courier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: invoices (Billing)
-- ============================================
CREATE TABLE invoices (
    invoice_id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    courier_id INT NOT NULL,
    customer_id INT,
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    invoice_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    due_date DATE,
    payment_status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',
    notes TEXT,
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
    INDEX idx_invoice_number (invoice_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: sms_logs (SMS Notifications)
-- ============================================
CREATE TABLE sms_logs (
    sms_id INT PRIMARY KEY AUTO_INCREMENT,
    courier_id INT,
    recipient_phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_by INT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE SET NULL,
    FOREIGN KEY (sent_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: pricing (Distance-based Pricing)
-- ============================================
CREATE TABLE pricing (
    pricing_id INT PRIMARY KEY AUTO_INCREMENT,
    from_city_id INT NOT NULL,
    to_city_id INT NOT NULL,
    service_id INT NOT NULL,
    base_rate DECIMAL(10,2) NOT NULL,
    per_kg_rate DECIMAL(10,2) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_city_id) REFERENCES cities(city_id),
    FOREIGN KEY (to_city_id) REFERENCES cities(city_id),
    FOREIGN KEY (service_id) REFERENCES services(service_id),
    UNIQUE KEY unique_route (from_city_id, to_city_id, service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: settings (System Settings)
-- ============================================
CREATE TABLE settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Insert Users (Admin: admin@cms.com / Admin@123)
INSERT INTO users (full_name, email, password, phone, role, last_login) VALUES
('Admin Rashid', 'admin@cms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-300-1234567', 'admin', NOW()),
('Agent Asif Khan', 'asif.khan@cms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-321-7654321', 'agent', NOW()),
('Agent Fatima Ali', 'fatima.ali@cms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-333-9876543', 'agent', NOW()),
('Ahmad Hassan', 'ahmad.hassan@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-301-1112233', 'customer', NOW()),
('Ayesha Malik', 'ayesha.malik@yahoo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-345-2223344', 'customer', NOW()),
('Bilal Raza', 'bilal.raza@outlook.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-312-5556677', 'customer', NOW()),
('Sara Ahmed', 'sara.ahmed@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-334-6667788', 'customer', NOW()),
('Usman Tariq', 'usman.tariq@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+92-323-7778899', 'customer', NOW());

-- Insert Pakistani Cities
INSERT INTO cities (city_name, province, postal_code) VALUES
('Karachi', 'Sindh', '74000'),
('Lahore', 'Punjab', '54000'),
('Islamabad', 'Islamabad Capital Territory', '44000'),
('Rawalpindi', 'Punjab', '46000'),
('Faisalabad', 'Punjab', '38000'),
('Multan', 'Punjab', '60000'),
('Peshawar', 'Khyber Pakhtunkhwa', '25000'),
('Quetta', 'Balochistan', '87000'),
('Sialkot', 'Punjab', '51310'),
('Gujranwala', 'Punjab', '52250'),
('Hyderabad', 'Sindh', '71000'),
('Sukkur', 'Sindh', '65200'),
('Abbottabad', 'Khyber Pakhtunkhwa', '22010'),
('Mardan', 'Khyber Pakhtunkhwa', '23200'),
('Sargodha', 'Punjab', '40100'),
('Bahawalpur', 'Punjab', '63100'),
('Gujrat', 'Punjab', '50700'),
('Sheikhupura', 'Punjab', '39350'),
('Jhang', 'Punjab', '35200'),
('Rahim Yar Khan', 'Punjab', '64200');

-- Insert Services
INSERT INTO services (service_name, description, base_rate, rate_per_kg, estimated_days, icon) VALUES
('Express Delivery', 'Fast delivery within 24-48 hours for urgent shipments', 500.00, 150.00, 2, 'rocket'),
('Standard Delivery', 'Regular delivery within 3-5 business days', 300.00, 80.00, 4, 'truck'),
('Economy Delivery', 'Budget-friendly option, delivery in 5-7 days', 200.00, 50.00, 6, 'box'),
('Same Day Delivery', 'Ultra-fast delivery within same day (limited cities)', 1000.00, 200.00, 1, 'lightning'),
('Overnight Delivery', 'Next day delivery service', 700.00, 120.00, 1, 'moon');

-- Insert Agents
INSERT INTO agents (user_id, employee_code, city_id, address, cnic, salary, total_handled) VALUES
(2, 'AGT-001', 1, 'Gulshan-e-Iqbal, Block 13-D, Karachi', '42101-1234567-1', 45000.00, 87),
(3, 'AGT-002', 2, 'Model Town, Lahore', '35202-9876543-2', 42000.00, 63);

-- Insert Customers
INSERT INTO customers (user_id, address, city_id, postal_code, cnic, total_bookings, total_spent) VALUES
(4, 'House 234, Street 5, F-10/3, Islamabad', 3, '44000', '61101-2345678-9', 12, 18500.00),
(5, 'Flat 5B, Clifton Block 8, Karachi', 1, '75600', '42301-3456789-0', 8, 12300.00),
(6, 'Plaza 45, Mall Road, Lahore', 2, '54000', '35401-4567890-1', 15, 24700.00),
(7, 'House 12, Satellite Town, Rawalpindi', 4, '46000', '37201-5678901-2', 5, 7800.00),
(8, 'Shop 88, D Ground, Faisalabad', 5, '38000', '33601-6789012-3', 9, 13200.00);

-- Insert Sample Couriers (Rich, Dynamic Data)
INSERT INTO couriers (tracking_number, sender_name, sender_phone, sender_email, sender_address, sender_city_id, 
                      receiver_name, receiver_phone, receiver_email, receiver_address, receiver_city_id,
                      weight, length, width, height, package_type, description, service_id, total_amount, 
                      paid_amount, payment_status, payment_method, current_status, assigned_agent_id, 
                      created_by, customer_id, pickup_date, estimated_delivery, is_fragile) VALUES

('CMS2025001234', 'Ahmad Hassan', '+92-301-1112233', 'ahmad.hassan@gmail.com', 'House 234, F-10/3, Islamabad', 3,
 'Bilal Raza', '+92-312-5556677', 'bilal.raza@outlook.com', 'Plaza 45, Mall Road, Lahore', 2,
 2.50, 30, 25, 15, 'Document', 'Important legal documents', 1, 875.00, 875.00, 'paid', 'Cash', 'delivered', 2, 4, 1,
 DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 0),

('CMS2025001235', 'Ayesha Malik', '+92-345-2223344', 'ayesha.malik@yahoo.com', 'Flat 5B, Clifton, Karachi', 1,
 'Sara Ahmed', '+92-334-6667788', 'sara.ahmed@gmail.com', 'House 12, Satellite Town, Rawalpindi', 4,
 5.00, 40, 35, 25, 'Electronics', 'Laptop and accessories', 2, 700.00, 700.00, 'paid', 'Online', 'in_transit', 1, 5, 2,
 DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY), 1),

('CMS2025001236', 'Usman Tariq', '+92-323-7778899', 'usman.tariq@gmail.com', 'Shop 88, D Ground, Faisalabad', 5,
 'Ahmad Hassan', '+92-301-1112233', 'ahmad.hassan@gmail.com', 'House 234, F-10/3, Islamabad', 3,
 1.20, 20, 15, 10, 'Document', 'Certificate and educational documents', 3, 260.00, 260.00, 'paid', 'Cash', 'delivered', 2, 8, 3,
 DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 0),

('CMS2025001237', 'Bilal Raza', '+92-312-5556677', 'bilal.raza@outlook.com', 'Plaza 45, Mall Road, Lahore', 2,
 'Ayesha Malik', '+92-345-2223344', 'ayesha.malik@yahoo.com', 'Flat 5B, Clifton, Karachi', 1,
 3.80, 35, 30, 20, 'Clothing', 'Fashion apparel and accessories', 2, 604.00, 604.00, 'paid', 'Card', 'out_for_delivery', 1, 6, 2,
 DATE_SUB(NOW(), INTERVAL 1 DAY), NOW(), 0),

('CMS2025001238', 'Sara Ahmed', '+92-334-6667788', 'sara.ahmed@gmail.com', 'House 12, Satellite Town, Rawalpindi', 4,
 'Usman Tariq', '+92-323-7778899', 'usman.tariq@gmail.com', 'Shop 88, D Ground, Faisalabad', 5,
 0.80, 15, 12, 8, 'Document', 'Contract papers', 5, 796.00, 0.00, 'pending', NULL, 'pending', 2, 7, 4,
 NULL, DATE_ADD(NOW(), INTERVAL 1 DAY), 0),

('CMS2025001239', 'Ahmad Hassan', '+92-301-1112233', 'ahmad.hassan@gmail.com', 'House 234, F-10/3, Islamabad', 3,
 'Sara Ahmed', '+92-334-6667788', 'sara.ahmed@gmail.com', 'House 12, Satellite Town, Rawalpindi', 4,
 7.50, 50, 40, 35, 'Electronics', 'Desktop computer and monitor', 1, 1625.00, 1625.00, 'paid', 'Online', 'picked_up', 2, 4, 1,
 NOW(), DATE_ADD(NOW(), INTERVAL 2 DAY), 1),

('CMS2025001240', 'Ayesha Malik', '+92-345-2223344', 'ayesha.malik@yahoo.com', 'Flat 5B, Clifton, Karachi', 1,
 'Bilal Raza', '+92-312-5556677', 'bilal.raza@outlook.com', 'Plaza 45, Mall Road, Lahore', 2,
 12.00, 60, 50, 40, 'Household', 'Kitchen appliances', 3, 800.00, 400.00, 'partial', 'Cash', 'in_transit', 1, 5, 2,
 DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_ADD(NOW(), INTERVAL 3 DAY), 0),

('CMS2025001241', 'Bilal Raza', '+92-312-5556677', 'bilal.raza@outlook.com', 'Plaza 45, Mall Road, Lahore', 2,
 'Ahmad Hassan', '+92-301-1112233', 'ahmad.hassan@gmail.com', 'House 234, F-10/3, Islamabad', 3,
 2.00, 25, 20, 12, 'Books', 'Educational books and materials', 2, 460.00, 460.00, 'paid', 'Card', 'delivered', 2, 6, 1,
 DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 0),

('CMS2025001242', 'Usman Tariq', '+92-323-7778899', 'usman.tariq@gmail.com', 'Shop 88, D Ground, Faisalabad', 5,
 'Ayesha Malik', '+92-345-2223344', 'ayesha.malik@yahoo.com', 'Flat 5B, Clifton, Karachi', 1,
 4.50, 40, 30, 22, 'Gift Items', 'Birthday gift hamper', 1, 1175.00, 1175.00, 'paid', 'Online', 'delivered', 1, 8, 2,
 DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), 1),

('CMS2025001243', 'Sara Ahmed', '+92-334-6667788', 'sara.ahmed@gmail.com', 'House 12, Satellite Town, Rawalpindi', 4,
 'Bilal Raza', '+92-312-5556677', 'bilal.raza@outlook.com', 'Plaza 45, Mall Road, Lahore', 2,
 6.20, 45, 35, 28, 'Sports Equipment', 'Cricket bat and accessories', 2, 796.00, 796.00, 'paid', 'Cash', 'in_transit', 2, 7, 3,
 DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY), 0);

-- Insert Tracking History (Dynamic Timeline)
INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at) VALUES
-- Tracking for CMS2025001234 (Delivered)
(1, 'pending', 'Islamabad Hub', 'Booking received and confirmed', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'picked_up', 'Islamabad Hub', 'Package picked up by courier agent', 2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'in_transit', 'Lahore Hub', 'Package arrived at Lahore hub', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'out_for_delivery', 'Mall Road Area, Lahore', 'Out for final delivery', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'delivered', 'Mall Road, Lahore', 'Successfully delivered to recipient', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Tracking for CMS2025001235 (In Transit)
(2, 'pending', 'Karachi Hub', 'Booking confirmed', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'picked_up', 'Clifton, Karachi', 'Picked up from sender location', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'in_transit', 'Lahore Hub', 'Package in transit to Rawalpindi', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Tracking for CMS2025001236 (Delivered)
(3, 'pending', 'Faisalabad Hub', 'Order placed', 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 'picked_up', 'D Ground, Faisalabad', 'Package collected', 2, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 'in_transit', 'Islamabad Hub', 'Reached destination city', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'delivered', 'F-10/3, Islamabad', 'Package delivered successfully', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Tracking for CMS2025001237 (Out for Delivery)
(4, 'pending', 'Lahore Hub', 'Booking received', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'picked_up', 'Mall Road, Lahore', 'Package picked up', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'in_transit', 'Karachi Hub', 'In transit to Karachi', 1, NOW()),
(4, 'out_for_delivery', 'Clifton, Karachi', 'Out for delivery', 1, NOW()),

-- Tracking for CMS2025001238 (Pending)
(5, 'pending', 'Rawalpindi Hub', 'Waiting for pickup', 1, NOW()),

-- Tracking for CMS2025001239 (Picked Up)
(6, 'pending', 'Islamabad Hub', 'Order confirmed', 1, NOW()),
(6, 'picked_up', 'F-10/3, Islamabad', 'Picked up successfully', 2, NOW()),

-- Tracking for CMS2025001240 (In Transit)
(7, 'pending', 'Karachi Hub', 'Booking processed', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 'picked_up', 'Clifton, Karachi', 'Package collected', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 'in_transit', 'Lahore Hub', 'Currently in transit', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Tracking for CMS2025001241 (Delivered)
(8, 'pending', 'Lahore Hub', 'Order placed', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(8, 'picked_up', 'Mall Road, Lahore', 'Picked up', 2, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(8, 'in_transit', 'Islamabad Hub', 'In transit', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8, 'delivered', 'F-10/3, Islamabad', 'Delivered', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- Tracking for CMS2025001242 (Delivered)
(9, 'pending', 'Faisalabad Hub', 'Confirmed', 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(9, 'picked_up', 'D Ground, Faisalabad', 'Picked up', 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(9, 'in_transit', 'Karachi Hub', 'In transit', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(9, 'delivered', 'Clifton, Karachi', 'Successfully delivered', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),

-- Tracking for CMS2025001243 (In Transit)
(10, 'pending', 'Rawalpindi Hub', 'Order received', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(10, 'picked_up', 'Satellite Town, Rawalpindi', 'Picked up', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(10, 'in_transit', 'Lahore Hub', 'Currently in transit', 2, NOW());

-- Insert Sample Invoices
INSERT INTO invoices (invoice_number, courier_id, customer_id, subtotal, tax_amount, total_amount, payment_status, notes) VALUES
('INV-2025-0001', 1, 1, 875.00, 0.00, 875.00, 'paid', 'Express delivery - Paid in full'),
('INV-2025-0002', 2, 2, 700.00, 0.00, 700.00, 'paid', 'Standard delivery with insurance'),
('INV-2025-0003', 3, 3, 260.00, 0.00, 260.00, 'paid', 'Economy delivery'),
('INV-2025-0004', 4, 3, 604.00, 0.00, 604.00, 'paid', 'Standard delivery'),
('INV-2025-0005', 5, 4, 796.00, 0.00, 796.00, 'unpaid', 'Overnight delivery - Payment pending'),
('INV-2025-0006', 6, 1, 1625.00, 0.00, 1625.00, 'paid', 'Express delivery - Fragile item'),
('INV-2025-0007', 7, 2, 800.00, 0.00, 800.00, 'partial', 'Partial payment received'),
('INV-2025-0008', 8, 3, 460.00, 0.00, 460.00, 'paid', 'Standard delivery'),
('INV-2025-0009', 9, 5, 1175.00, 0.00, 1175.00, 'paid', 'Express delivery with insurance'),
('INV-2025-0010', 10, 4, 796.00, 0.00, 796.00, 'paid', 'Standard delivery');

-- Insert Sample SMS Logs
INSERT INTO sms_logs (courier_id, recipient_phone, message, status, sent_by, sent_at) VALUES
(1, '+92-312-5556677', 'Your package CMS2025001234 has been delivered successfully. Thank you for choosing our service!', 'sent', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, '+92-334-6667788', 'Your package CMS2025001235 is in transit and will arrive within 2 days.', 'sent', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, '+92-345-2223344', 'Your package CMS2025001237 is out for delivery today.', 'sent', 1, NOW()),
(6, '+92-334-6667788', 'Your package CMS2025001239 has been picked up and is being processed.', 'sent', 1, NOW());

-- Insert Sample Pricing Rules
INSERT INTO pricing (from_city_id, to_city_id, service_id, base_rate, per_kg_rate) VALUES
-- Karachi to other cities
(1, 2, 1, 500.00, 150.00), (1, 2, 2, 300.00, 80.00), (1, 2, 3, 200.00, 50.00),
(1, 3, 1, 550.00, 160.00), (1, 3, 2, 320.00, 85.00), (1, 3, 3, 220.00, 55.00),
(1, 4, 1, 530.00, 155.00), (1, 4, 2, 310.00, 82.00), (1, 4, 3, 210.00, 52.00),
-- Lahore to other cities
(2, 1, 1, 500.00, 150.00), (2, 1, 2, 300.00, 80.00), (2, 1, 3, 200.00, 50.00),
(2, 3, 1, 450.00, 140.00), (2, 3, 2, 280.00, 75.00), (2, 3, 3, 180.00, 48.00),
(2, 5, 1, 400.00, 130.00), (2, 5, 2, 250.00, 70.00), (2, 5, 3, 170.00, 45.00),
-- Islamabad to other cities
(3, 1, 1, 550.00, 160.00), (3, 1, 2, 320.00, 85.00), (3, 1, 3, 220.00, 55.00),
(3, 2, 1, 450.00, 140.00), (3, 2, 2, 280.00, 75.00), (3, 2, 3, 180.00, 48.00),
(3, 4, 1, 300.00, 100.00), (3, 4, 2, 200.00, 60.00), (3, 4, 3, 150.00, 40.00);

-- Insert System Settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('site_name', 'Swift Courier Pakistan', 'Website name'),
('site_email', 'info@swiftcourier.pk', 'Contact email'),
('site_phone', '+92-300-1234567', 'Contact phone'),
('site_address', 'Head Office: 123 Main Boulevard, Gulberg III, Lahore, Pakistan', 'Office address'),
('currency', 'PKR', 'Currency code'),
('tax_rate', '0', 'Tax percentage'),
('tracking_prefix', 'CMS', 'Tracking number prefix'),
('min_weight', '0.1', 'Minimum weight in KG'),
('max_weight', '50', 'Maximum weight in KG'),
('sms_enabled', '1', 'Enable SMS notifications'),
('email_enabled', '1', 'Enable email notifications'),
('booking_enabled', '1', 'Enable online booking');

-- ============================================
-- Create Views for Quick Access
-- ============================================

CREATE VIEW v_courier_details AS
SELECT 
    c.courier_id,
    c.tracking_number,
    c.sender_name,
    c.sender_phone,
    sc.city_name AS sender_city,
    c.receiver_name,
    c.receiver_phone,
    rc.city_name AS receiver_city,
    c.weight,
    c.package_type,
    s.service_name,
    c.total_amount,
    c.current_status,
    c.booking_date,
    c.estimated_delivery,
    CONCAT(u.full_name) AS created_by_name,
    CONCAT(ag_user.full_name) AS agent_name
FROM couriers c
LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
LEFT JOIN services s ON c.service_id = s.service_id
LEFT JOIN users u ON c.created_by = u.user_id
LEFT JOIN agents ag ON c.assigned_agent_id = ag.agent_id
LEFT JOIN users ag_user ON ag.user_id = ag_user.user_id;

-- ============================================
-- Sample Login Credentials
-- ============================================
-- All passwords: Admin@123
-- 
-- Admin:    admin@cms.com / Admin@123
-- Agent:    asif.khan@cms.com / Admin@123
-- Agent:    fatima.ali@cms.com / Admin@123
-- Customer: ahmad.hassan@gmail.com / Admin@123
-- Customer: ayesha.malik@yahoo.com / Admin@123
-- ============================================
