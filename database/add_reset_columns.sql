-- Add password reset columns to users table
-- Courier Management System

USE courier_management;

-- Add reset token columns to users table
ALTER TABLE users 
ADD COLUMN reset_token VARCHAR(64) NULL,
ADD COLUMN reset_token_expiry TIMESTAMP NULL;

-- Add index for better performance
CREATE INDEX idx_reset_token ON users(reset_token);

-- Show the updated table structure
DESCRIBE users;
