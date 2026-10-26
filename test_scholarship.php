<?php
require 'includes/db.php';
require 'includes/admin_functions.php';

try {
    // 1. Create a fee assessment
    $pdo->exec("INSERT INTO fees (student_id, fee_category, total_amount, discount_amount, paid_amount, due_date, status) VALUES (1, 'Tuition', 1000.00, 0.00, 0.00, '2027-01-01', 'pending')");
    $fee_id = $pdo->lastInsertId();
    echo "Fee created: ID $fee_id, Total: $1000\n";
    
    // 2. Create a percentage scholarship (50%, max $400)
    $pdo->exec("INSERT INTO scholarships (name, description, category, discount_type, discount_value, max_limit, start_date, end_date) VALUES ('Test Merit', 'Test', 'Merit Scholarship', 'percent', 50.00, 400.00, '2026-01-01', '2027-01-01')");
    $sch_id = $pdo->lastInsertId();
    echo "Scholarship created: ID $sch_id\n";
    
    // 3. Make an application
    $pdo->exec("INSERT INTO fee_discounts (fee_id, student_id, scholarship_id, status) VALUES ($fee_id, 1, $sch_id, 'submitted')");
    $app_id = $pdo->lastInsertId();
    echo "App created: ID $app_id\n";
    
    // 4. Test Approval Logic (simulate what scholarship_applications.php does)
    $stmt = $pdo->prepare("SELECT fd.*, f.total_amount, f.discount_amount, f.paid_amount, s.discount_type, s.discount_value, s.max_limit FROM fee_discounts fd JOIN fees f ON fd.fee_id = f.id JOIN scholarships s ON fd.scholarship_id = s.id WHERE fd.id = ?");
    $stmt->execute([$app_id]);
    $app = $stmt->fetch();
    
    $eligible_fee = $app['total_amount'] - $app['discount_amount']; // 1000
    
    $calc_discount = $app['total_amount'] * ($app['discount_value'] / 100); // 500
    if ($app['max_limit'] && $calc_discount > $app['max_limit']) {
        $calc_discount = $app['max_limit']; // drops to 400
    }
    
    echo "Calculated Discount: $" . $calc_discount . "\n";
    
    // Apply discount
    $new_discount_total = $app['discount_amount'] + $calc_discount;
    $adjusted_amount = $app['total_amount'] - $new_discount_total;
    echo "Adjusted amount: $" . $adjusted_amount . "\n";
    
    $pdo->exec("UPDATE fees SET discount_amount = $new_discount_total WHERE id = $fee_id");
    $pdo->exec("UPDATE fee_discounts SET status = 'approved', amount_applied = $calc_discount WHERE id = $app_id");
    
    // 5. Test if partial payments handle it well
    $pdo->exec("UPDATE fees SET paid_amount = 600.00 WHERE id = $fee_id");
    
    // Re-check balances
    $fee = $pdo->query("SELECT * FROM fees WHERE id = $fee_id")->fetch();
    $balance = ($fee['total_amount'] - $fee['discount_amount']) - $fee['paid_amount'];
    echo "New Balance after partial payment: $" . $balance . "\n";
    if ($balance <= 0 && $fee['paid_amount'] > 0) {
        $status = ($balance < 0) ? 'overpaid' : 'paid';
        $pdo->exec("UPDATE fees SET status = '$status' WHERE id = $fee_id");
        echo "Status set to: $status\n";
    }
    
    echo "Test completed successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
