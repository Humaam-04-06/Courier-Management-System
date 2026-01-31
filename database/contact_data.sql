-- ============================================
-- Contact Page Dynamic Data
-- Company contact information and offices
-- ============================================

USE courier_management;

-- ============================================
-- Table: company_contacts
-- Store company contact information
-- ============================================
CREATE TABLE IF NOT EXISTS company_contacts (
    contact_id INT PRIMARY KEY AUTO_INCREMENT,
    contact_type ENUM('phone', 'email', 'whatsapp', 'address', 'fax') NOT NULL,
    contact_label VARCHAR(100) NOT NULL,
    contact_value TEXT NOT NULL,
    icon VARCHAR(50) DEFAULT 'phone',
    is_primary TINYINT(1) DEFAULT 0,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: company_offices
-- Store office locations across Pakistan
-- ============================================
CREATE TABLE IF NOT EXISTS company_offices (
    office_id INT PRIMARY KEY AUTO_INCREMENT,
    office_name VARCHAR(100) NOT NULL,
    city_id INT NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    opening_hours VARCHAR(100) DEFAULT 'Mon-Sat: 9:00 AM - 6:00 PM',
    map_latitude DECIMAL(10, 8),
    map_longitude DECIMAL(11, 8),
    is_headquarters TINYINT(1) DEFAULT 0,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(city_id),
    INDEX idx_city (city_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: contact_submissions
-- Store contact form submissions
-- ============================================
CREATE TABLE IF NOT EXISTS contact_submissions (
    submission_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied', 'archived') DEFAULT 'new',
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    replied_at TIMESTAMP NULL,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Insert Company Contacts
INSERT INTO company_contacts (contact_type, contact_label, contact_value, icon, is_primary, display_order) VALUES
('phone', 'Customer Support', '+92-300-1234567', 'phone', 1, 1),
('phone', 'Sales Inquiry', '+92-321-7654321', 'phone-volume', 0, 2),
('whatsapp', 'WhatsApp Support', '+92-333-9876543', 'whatsapp', 0, 3),
('email', 'General Inquiries', 'info@courier-cms.pk', 'envelope', 1, 4),
('email', 'Customer Support', 'support@courier-cms.pk', 'headset', 0, 5),
('email', 'Business Partnerships', 'business@courier-cms.pk', 'handshake', 0, 6),
('address', 'Head Office', 'Office 301, 3rd Floor, Business Plaza, Blue Area, Islamabad, Pakistan', 'map-marker-alt', 1, 7),
('fax', 'Fax Number', '+92-51-1234567', 'fax', 0, 8);

-- Insert Company Offices (using existing cities)
INSERT INTO company_offices (office_name, city_id, address, phone, email, opening_hours, map_latitude, map_longitude, is_headquarters, display_order) VALUES
-- Islamabad (HQ) - city_id = 3
('Islamabad Headquarters', 3, 'Office 301, 3rd Floor, Business Plaza, Blue Area, Islamabad', '+92-51-1234567', 'islamabad@courier-cms.pk', 'Mon-Sat: 9:00 AM - 7:00 PM', 33.7382, 73.0842, 1, 1),

-- Karachi - city_id = 1
('Karachi Branch', 1, 'Shop 12-A, Ground Floor, Saddar Plaza, Saddar, Karachi', '+92-21-3456789', 'karachi@courier-cms.pk', 'Mon-Sat: 9:00 AM - 6:00 PM', 24.8607, 67.0011, 0, 2),

-- Lahore - city_id = 2
('Lahore Branch', 2, 'Office 205, 2nd Floor, Liberty Market, Gulberg III, Lahore', '+92-42-9876543', 'lahore@courier-cms.pk', 'Mon-Sat: 9:00 AM - 6:00 PM', 31.5204, 74.3587, 0, 3),

-- Rawalpindi - city_id = 4
('Rawalpindi Office', 4, 'Shop 45, Commercial Market, Satellite Town, Rawalpindi', '+92-51-5556677', 'rawalpindi@courier-cms.pk', 'Mon-Sat: 9:00 AM - 6:00 PM', 33.5651, 73.0169, 0, 4),

-- Faisalabad - city_id = 5
('Faisalabad Office', 5, 'Office 18, D Ground, Faisalabad', '+92-41-2223344', 'faisalabad@courier-cms.pk', 'Mon-Sat: 10:00 AM - 6:00 PM', 31.4504, 73.1350, 0, 5);

-- ============================================
-- Table: social_links
-- Store social media links
-- ============================================
CREATE TABLE IF NOT EXISTS social_links (
    social_id INT PRIMARY KEY AUTO_INCREMENT,
    platform_name VARCHAR(50) NOT NULL,
    platform_url TEXT NOT NULL,
    icon VARCHAR(50) NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Social Media Links
INSERT INTO social_links (platform_name, platform_url, icon, display_order) VALUES
('Facebook', 'https://facebook.com/', 'facebook-f', 1),
('Twitter', 'https://twitter.com/', 'twitter', 2),
('Instagram', 'https://instagram.com/', 'instagram', 3),
('LinkedIn', 'https://linkedin.com/', 'linkedin-in', 4),
('YouTube', 'https://youtube.com/', 'youtube', 5),
('WhatsApp', 'https://wa.me/', 'whatsapp', 6);

-- ============================================
-- Sample Contact Submissions (for testing)
-- ============================================
INSERT INTO contact_submissions (full_name, email, phone, subject, message, status, created_at) VALUES
('Ahmad Hassan', 'ahmad@example.com', '+92-301-1112233', 'Delivery Inquiry', 'I would like to know about your express delivery service to Lahore.', 'new', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('Ayesha Khan', 'ayesha@example.com', '+92-321-2223344', 'Pricing Question', 'What are your rates for sending documents to Karachi?', 'read', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('Bilal Ahmed', 'bilal@example.com', '+92-333-4445555', 'Business Partnership', 'We are interested in bulk shipping services. Please contact us.', 'replied', DATE_SUB(NOW(), INTERVAL 3 DAY));
