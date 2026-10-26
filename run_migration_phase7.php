<?php
require 'includes/db.php';
try {
    // 1. Alter fees table to support discount_amount
    try {
        $pdo->exec("ALTER TABLE fees ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER total_amount");
        echo "Added discount_amount to fees table.\n";
    } catch (Exception $e) {
        echo "Note: discount_amount might already exist or error: " . $e->getMessage() . "\n";
    }

    // 2. Create scholarships table
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS scholarships (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        category VARCHAR(50) NOT NULL,
        discount_type ENUM('fixed', 'percent') NOT NULL,
        discount_value DECIMAL(10,2) NOT NULL,
        max_limit DECIMAL(10,2) DEFAULT NULL,
        budget DECIMAL(12,2) DEFAULT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
    ");
    echo "scholarships table created.\n";

    // 3. Create fee_discounts table
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS fee_discounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fee_id INT NOT NULL,
        student_id INT NOT NULL,
        scholarship_id INT NOT NULL,
        amount_applied DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        status ENUM('draft', 'submitted', 'under_review', 'approved', 'rejected', 'withdrawn') DEFAULT 'submitted',
        approved_by INT DEFAULT NULL,
        rejection_reason TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE RESTRICT,
        UNIQUE KEY unique_fee_scholarship (fee_id, scholarship_id)
    )
    ");
    echo "fee_discounts table created.\n";

    echo "Phase 7 Migration successful.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
