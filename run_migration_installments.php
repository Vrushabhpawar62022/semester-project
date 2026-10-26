<?php
require 'includes/db.php';
try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `fee_installments` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `fee_id` INT NOT NULL,
      `installment_number` INT NOT NULL,
      `amount` DECIMAL(10,2) NOT NULL,
      `due_date` DATE NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`fee_id`) REFERENCES `fees`(`id`) ON DELETE CASCADE
    );
    ";
    $pdo->exec($sql);
    echo "Fee installments table created successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
