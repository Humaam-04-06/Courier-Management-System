    -- Add approval status field to couriers table
    -- This enables the admin approval workflow for customer bookings

    USE courier_management;

    -- Add approval_status field
    ALTER TABLE couriers 
    ADD COLUMN approval_status ENUM('pending_approval', 'approved', 'rejected') DEFAULT 'approved'
    AFTER current_status;

    -- Add approval fields
    ALTER TABLE couriers
    ADD COLUMN approved_by INT NULL COMMENT 'User ID who approved',
    ADD COLUMN approved_at TIMESTAMP NULL,
    ADD COLUMN rejection_reason TEXT NULL
    AFTER approval_status;

    -- Update existing records (set all existing as approved)
    UPDATE couriers SET 
        approval_status = 'approved',
        approved_at = booking_date;

    -- Add index for better query performance
    ALTER TABLE couriers ADD INDEX idx_approval_status (approval_status);

    -- Add foreign key constraint
    ALTER TABLE couriers 
    ADD CONSTRAINT fk_approved_by FOREIGN KEY (approved_by) REFERENCES users(user_id);

    -- Success message
    SELECT 'Approval workflow fields added successfully!' as message;

