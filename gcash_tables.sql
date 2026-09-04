-- GCash Payment System Tables
-- Run these queries in your MySQL database

-- Create GCash OTP table for storing verification codes
CREATE TABLE IF NOT EXISTS gcash_otp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    gcash_number VARCHAR(15) NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    verified TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_gcash (user_id, gcash_number),
    INDEX idx_user_gcash (user_id, gcash_number),
    INDEX idx_expires (expires_at)
);

-- Create GCash payments table for transaction records
CREATE TABLE IF NOT EXISTS gcash_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    gcash_number VARCHAR(15) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_reference VARCHAR(50) NOT NULL UNIQUE,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id),
    INDEX idx_payment_ref (payment_reference),
    INDEX idx_status (status)
);

-- Add gcash_number column to existing orders table
ALTER TABLE orders 
ADD COLUMN gcash_number VARCHAR(15) NULL AFTER payment_method;

-- Optional: Add indexes to orders table for better performance
ALTER TABLE orders 
ADD INDEX idx_payment_method (payment_method),
ADD INDEX idx_gcash_number (gcash_number);

-- Verify tables were created
SHOW TABLES LIKE 'gcash_%';

-- Check orders table structure
DESCRIBE orders;
