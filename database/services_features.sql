-- ============================================
-- Service Features Table
-- For dynamic service benefits and features
-- ============================================

USE courier_management;

-- Create service_features table
CREATE TABLE IF NOT EXISTS service_features (
    feature_id INT PRIMARY KEY AUTO_INCREMENT,
    service_id INT NOT NULL,
    feature_title VARCHAR(100) NOT NULL,
    feature_icon VARCHAR(50) DEFAULT 'check-circle',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE CASCADE,
    INDEX idx_service (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert features for Express Delivery (service_id = 1)
INSERT INTO service_features (service_id, feature_title, feature_icon, display_order) VALUES
(1, 'Priority Processing', 'bolt', 1),
(1, 'Real-Time GPS Tracking', 'location-dot', 2),
(1, 'Insurance Included', 'shield-halved', 3),
(1, '24/7 Customer Support', 'headset', 4),
(1, 'Proof of Delivery', 'file-signature', 5),
(1, 'Dedicated Agent', 'user-tie', 6);

-- Insert features for Standard Delivery (service_id = 2)
INSERT INTO service_features (service_id, feature_title, feature_icon, display_order) VALUES
(2, 'Nationwide Coverage', 'earth-americas', 1),
(2, 'SMS Notifications', 'comment-sms', 2),
(2, 'Secure Handling', 'lock', 3),
(2, 'Free Packaging', 'box-open', 4),
(2, 'Track & Trace', 'route', 5),
(2, 'Flexible Pickup', 'truck-pickup', 6);

-- Insert features for Economy Delivery (service_id = 3)
INSERT INTO service_features (service_id, feature_title, feature_icon, display_order) VALUES
(3, 'Budget-Friendly Rates', 'tag', 1),
(3, 'All Cities Coverage', 'map-location-dot', 2),
(3, 'Basic Tracking', 'magnifying-glass-location', 3),
(3, 'Reliable Service', 'handshake', 4),
(3, 'Multiple Drop Points', 'building', 5),
(3, 'No Hidden Charges', 'circle-check', 6);

-- Insert features for Same Day Delivery (service_id = 4)
INSERT INTO service_features (service_id, feature_title, feature_icon, display_order) VALUES
(4, 'Ultra-Fast Delivery', 'rocket', 1),
(4, 'Live Tracking', 'satellite-dish', 2),
(4, 'Premium Insurance', 'shield-halved', 3),
(4, 'VIP Support', 'crown', 4),
(4, 'Signature Required', 'signature', 5),
(4, 'Temperature Control', 'temperature-half', 6);

-- Insert features for Overnight Delivery (service_id = 5)
INSERT INTO service_features (service_id, feature_title, feature_icon, display_order) VALUES
(5, 'Next Day Guarantee', 'calendar-check', 1),
(5, 'Evening Pickup Available', 'moon', 2),
(5, 'Early Morning Delivery', 'sunrise', 3),
(5, 'Priority Handling', 'hand-holding-heart', 4),
(5, 'Full Insurance Coverage', 'umbrella', 5),
(5, 'Direct Route', 'plane-departure', 6);

-- ============================================
-- Service Statistics Table (Optional)
-- ============================================
CREATE TABLE IF NOT EXISTS service_stats (
    stat_id INT PRIMARY KEY AUTO_INCREMENT,
    service_id INT NOT NULL,
    total_deliveries INT DEFAULT 0,
    successful_deliveries INT DEFAULT 0,
    average_rating DECIMAL(3,2) DEFAULT 5.00,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE CASCADE,
    UNIQUE KEY unique_service (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert service statistics
INSERT INTO service_stats (service_id, total_deliveries, successful_deliveries, average_rating) VALUES
(1, 1247, 1235, 4.89),
(2, 3456, 3398, 4.76),
(3, 2891, 2834, 4.68),
(4, 678, 672, 4.92),
(5, 1823, 1809, 4.85);
