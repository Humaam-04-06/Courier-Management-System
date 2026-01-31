-- ============================================
-- NLP Conversations Table
-- Stores chat conversation logs for analytics
-- ============================================

CREATE TABLE IF NOT EXISTS nlp_conversations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_role VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    is_response TINYINT(1) DEFAULT 0,
    intent VARCHAR(50),
    confidence DECIMAL(3,2),
    action_taken VARCHAR(50),
    link_provided VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for performance
    INDEX idx_user_id (user_id),
    INDEX idx_user_role (user_role),
    INDEX idx_created_at (created_at),
    INDEX idx_intent (intent),
    INDEX idx_is_response (is_response),
    
    -- Foreign key constraint (optional)
    CONSTRAINT fk_nlp_user_id FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Sample Data (Optional)
-- ============================================

-- Insert sample conversation logs for testing
INSERT INTO nlp_conversations (user_id, user_role, message, is_response, intent, confidence, action_taken, link_provided) VALUES
(1, 'admin', 'show me all couriers', 0, 'view_couriers', 0.85, 'navigate', 'admin/manage-couriers.php'),
(1, 'admin', 'Here are all the couriers in the system. You can view, edit, and manage them from this page.', 1, 'view_couriers', 0.85, 'navigate', 'admin/manage-couriers.php'),
(2, 'agent', 'how to update courier status', 0, 'update_status', 0.90, 'navigate', 'agent/my-couriers.php'),
(2, 'agent', 'You can update courier status from your assigned couriers list. Click on any courier to update its status.', 1, 'update_status', 0.90, 'navigate', 'agent/my-couriers.php'),
(3, 'customer', 'track my package', 0, 'track_shipment', 0.95, 'navigate', 'customer/track-courier.php'),
(3, 'customer', 'You can track your package here. Enter your tracking number to see the current status.', 1, 'track_shipment', 0.95, 'navigate', 'customer/track-courier.php');

-- ============================================
-- Analytics Views (Optional)
-- ============================================

-- View for conversation statistics
CREATE OR REPLACE VIEW nlp_conversation_stats AS
SELECT 
    user_role,
    COUNT(*) as total_conversations,
    COUNT(DISTINCT user_id) as unique_users,
    AVG(confidence) as avg_confidence,
    COUNT(CASE WHEN is_response = 0 THEN 1 END) as user_messages,
    COUNT(CASE WHEN is_response = 1 THEN 1 END) as assistant_responses,
    COUNT(CASE WHEN link_provided IS NOT NULL THEN 1 END) as navigation_actions,
    DATE(created_at) as conversation_date
FROM nlp_conversations 
GROUP BY user_role, DATE(created_at)
ORDER BY conversation_date DESC;

-- View for intent analysis
CREATE OR REPLACE VIEW nlp_intent_analysis AS
SELECT 
    intent,
    user_role,
    COUNT(*) as frequency,
    AVG(confidence) as avg_confidence,
    COUNT(CASE WHEN action_taken = 'navigate' THEN 1 END) as navigation_count,
    COUNT(CASE WHEN action_taken = 'export' THEN 1 END) as export_count,
    COUNT(CASE WHEN action_taken = 'help' THEN 1 END) as help_count
FROM nlp_conversations 
WHERE intent IS NOT NULL
GROUP BY intent, user_role
ORDER BY frequency DESC;

-- View for user engagement
CREATE OR REPLACE VIEW nlp_user_engagement AS
SELECT 
    u.user_id,
    u.full_name,
    u.role,
    COUNT(nc.id) as total_messages,
    COUNT(CASE WHEN nc.is_response = 0 THEN 1 END) as user_queries,
    COUNT(CASE WHEN nc.is_response = 1 THEN 1 END) as assistant_responses,
    MAX(nc.created_at) as last_interaction,
    MIN(nc.created_at) as first_interaction,
    COUNT(DISTINCT DATE(nc.created_at)) as active_days
FROM users u
LEFT JOIN nlp_conversations nc ON u.user_id = nc.user_id
GROUP BY u.user_id, u.full_name, u.role
HAVING total_messages > 0
ORDER BY total_messages DESC;

-- ============================================
-- Cleanup Procedures (Optional)
-- ============================================

-- Procedure to clean old conversations (older than 90 days)
DELIMITER //
CREATE PROCEDURE CleanOldNLPConversations()
BEGIN
    DELETE FROM nlp_conversations 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
    
    SELECT ROW_COUNT() as deleted_records;
END //
DELIMITER ;

-- Procedure to get conversation analytics
DELIMITER //
CREATE PROCEDURE GetNLPConversationAnalytics(
    IN start_date DATE,
    IN end_date DATE
)
BEGIN
    SELECT 
        user_role,
        COUNT(*) as total_conversations,
        COUNT(DISTINCT user_id) as unique_users,
        AVG(confidence) as avg_confidence,
        COUNT(CASE WHEN action_taken = 'navigate' THEN 1 END) as navigation_actions,
        COUNT(CASE WHEN action_taken = 'export' THEN 1 END) as export_actions,
        COUNT(CASE WHEN action_taken = 'help' THEN 1 END) as help_actions
    FROM nlp_conversations 
    WHERE DATE(created_at) BETWEEN start_date AND end_date
    GROUP BY user_role
    ORDER BY total_conversations DESC;
END //
DELIMITER ;
