<?php
require 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE `fees` ADD COLUMN `fee_structure_id` INT NULL DEFAULT NULL AFTER `student_id`");
    $pdo->exec("ALTER TABLE `fees` ADD CONSTRAINT `fk_fees_structure` FOREIGN KEY (`fee_structure_id`) REFERENCES `fee_structures`(`id`) ON DELETE SET NULL");
    echo "Migration successful.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
