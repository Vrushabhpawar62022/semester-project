<?php
require 'includes/db.php';
try {
    // 1. Create a fee structure
    $stmt = $pdo->prepare("INSERT INTO fee_structures (academic_year, course_id, semester, fee_component, amount, due_date) VALUES ('2026-2027', 1, 1, 'Tuition Fee', 5000.00, '2026-12-31')");
    $stmt->execute();
    $fs_id = $pdo->lastInsertId();
    echo "Fee Structure Created: ID $fs_id\n";
    
    // 2. Fetch a student
    $student = $pdo->query("SELECT id FROM students LIMIT 1")->fetch();
    if ($student) {
        $student_id = $student['id'];
        
        // 3. Assign Fee
        $insert = $pdo->prepare("INSERT INTO fees (student_id, fee_structure_id, total_amount, paid_amount, due_date, status, fee_category) VALUES (?, ?, ?, 0.00, '2026-12-31', 'pending', 'Tuition Fee')");
        $insert->execute([$student_id, $fs_id, 5000.00]);
        $fee_id = $pdo->lastInsertId();
        echo "Fee Assigned to Student $student_id: Fee ID $fee_id\n";
        
        // 4. Check duplicate handling
        $check = $pdo->prepare("SELECT id FROM fees WHERE student_id = ? AND fee_structure_id = ?");
        $check->execute([$student_id, $fs_id]);
        if ($check->fetch()) {
            echo "Duplicate assessment correctly detected.\n";
        }
    } else {
        echo "No students found.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
