<?php
require_once 'config/database.php';

try {
    // Create GCash OTP table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gcash_otp (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            gcash_number VARCHAR(15) NOT NULL,
            otp_code VARCHAR(6) NOT NULL,
            expires_at DATETIME NOT NULL,
            verified TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_gcash (user_id, gcash_number),
            FOREIGN KEY (user_id) REFERENCES students(id) ON DELETE CASCADE
        )
    ");
    
    // Create GCash payments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gcash_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            gcash_number VARCHAR(15) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_reference VARCHAR(50) NOT NULL UNIQUE,
            status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )
    ");
    
    // Add gcash_number column to orders table if it doesn't exist
    $pdo->exec("
        ALTER TABLE orders 
        ADD COLUMN IF NOT EXISTS gcash_number VARCHAR(15) NULL
    ");
    
    echo "GCash payment tables created successfully!";
    
} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?>
