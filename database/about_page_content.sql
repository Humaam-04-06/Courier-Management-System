-- ============================================
-- About Page Dynamic Content
-- Company information, milestones, and core values
-- ============================================

USE courier_management;

-- ============================================
-- Table: company_info (About Us Content)
-- ============================================
CREATE TABLE IF NOT EXISTS company_info (
    info_id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(100) NOT NULL,
    tagline VARCHAR(255),
    about_text TEXT,
    mission TEXT,
    vision TEXT,
    founded_year INT,
    ceo_name VARCHAR(100),
    headquarters VARCHAR(255),
    email VARCHAR(100),
    phone VARCHAR(20),
    website VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: company_milestones (Timeline/History)
-- ============================================
CREATE TABLE IF NOT EXISTS company_milestones (
    milestone_id INT PRIMARY KEY AUTO_INCREMENT,
    year INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    achievement_type ENUM('award', 'expansion', 'milestone', 'partnership') DEFAULT 'milestone',
    icon VARCHAR(50) DEFAULT 'trophy',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: company_values (Core Values)
-- ============================================
CREATE TABLE IF NOT EXISTS company_values (
    value_id INT PRIMARY KEY AUTO_INCREMENT,
    value_name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'star',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Insert Company Information
INSERT INTO company_info (company_name, tagline, about_text, mission, vision, founded_year, ceo_name, headquarters, email, phone, website) VALUES
('SwiftCourier', 'Pakistan\'s Most Trusted Delivery Partner', 
'SwiftCourier was founded with a vision to revolutionize the courier and logistics industry in Pakistan. What started as a small delivery service in Karachi has now grown into a nationwide network spanning 20+ cities. We pride ourselves on our commitment to reliability, speed, and customer satisfaction. Our team of dedicated professionals works tirelessly to ensure every package reaches its destination safely and on time.',
'To provide fast, reliable, and affordable courier services that connect businesses and individuals across Pakistan. We strive to exceed customer expectations through innovative solutions, professional service, and real-time tracking technology.',
'To become Pakistan\'s leading courier and logistics company by setting new standards in speed, reliability, and customer service. We envision a future where every package reaches its destination safely and on time, powered by cutting-edge technology.',
2020,
'Muhammad Ahmed Khan',
'Karachi, Pakistan',
'info@swiftcourier.pk',
'+92-300-1234567',
'www.swiftcourier.pk');

-- Insert Company Milestones
INSERT INTO company_milestones (year, title, description, achievement_type, icon, display_order) VALUES
(2020, 'Company Founded', 'SwiftCourier was established in Karachi with a vision to transform Pakistan\'s courier industry', 'milestone', 'flag-checkered', 1),
(2021, 'Expanded to 10 Cities', 'Rapid expansion across major cities including Lahore, Islamabad, Faisalabad, and Multan', 'expansion', 'map-marked-alt', 2),
(2022, 'Best Courier Award', 'Awarded "Best Emerging Courier Service" by Pakistan Logistics Association', 'award', 'trophy', 3),
(2023, '10,000+ Deliveries', 'Successfully completed 10,000+ deliveries with 95% on-time rate', 'milestone', 'box-open', 4),
(2024, 'Nationwide Coverage', 'Extended services to 20+ cities with real-time tracking technology', 'expansion', 'globe-asia', 5),
(2025, 'Mobile App Launch', 'Launched iOS and Android apps for seamless booking and tracking', 'milestone', 'mobile-alt', 6);

-- Insert Core Values
INSERT INTO company_values (value_name, description, icon, display_order) VALUES
('Customer First', 'Our customers are at the heart of everything we do. We listen, understand, and deliver beyond expectations.', 'user-check', 1),
('Integrity', 'We operate with honesty, transparency, and accountability in all our business dealings.', 'handshake', 2),
('Excellence', 'We pursue excellence in every delivery, striving for continuous improvement and innovation.', 'award', 3),
('Reliability', 'We build trust through consistent, dependable service that our customers can count on.', 'shield-alt', 4),
('Innovation', 'We embrace technology and innovation to provide cutting-edge logistics solutions.', 'lightbulb', 5),
('Teamwork', 'We believe in the power of collaboration and respect among our diverse team members.', 'users', 6);

-- ============================================
-- VERIFICATION QUERIES
-- ============================================

-- Check inserted data
SELECT * FROM company_info;
SELECT * FROM company_milestones ORDER BY year;
SELECT * FROM company_values ORDER BY display_order;
