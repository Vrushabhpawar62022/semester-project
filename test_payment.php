<?php
require 'includes/db.php';
try {
    // Check fee_payments
    $stmt = $pdo->query("SELECT * FROM fee_payments");
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Payments in DB: " . count($payments) . "\n";
    
    // Check fee balances
    $stmt = $pdo->query("SELECT id, paid_amount FROM fees");
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($fees);
    
    // Let's add a test payment using the new schema natively.
    $fee_id = 1;
    $amount = 1000.00;
    
    // mimic admin/fees.php logic
    $pdo->beginTransaction();
    $fee = $pdo->query("SELECT student_id, total_amount, paid_amount FROM fees WHERE id = 1 FOR UPDATE")->fetch();
    
    $insert_txn = $pdo->prepare("INSERT INTO fee_payments (fee_id, student_id, amount, payment_method, transaction_ref, status, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insert_txn->execute([$fee_id, $fee['student_id'], $amount, 'Bank Transfer', 'TXN123', 'verified', 1]);
    
    $new_paid = $fee['paid_amount'] + $amount;
    $status = ($new_paid >= $fee['total_amount']) ? 'paid' : 'partial';
    
    $update = $pdo->prepare("UPDATE fees SET paid_amount = ?, status = ? WHERE id = ?");
    $update->execute([$new_paid, $status, $fee_id]);
    
    $pdo->commit();
    echo "Manual payment test successful.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
