<?php
// admin/fee_payments.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $payment_id = (int)$_POST['payment_id'];
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT * FROM fee_payments WHERE id = ? FOR UPDATE");
        $stmt->execute([$payment_id]);
        $payment = $stmt->fetch();
        
        if ($payment) {
            $fee_stmt = $pdo->prepare("SELECT * FROM fees WHERE id = ? FOR UPDATE");
            $fee_stmt->execute([$payment['fee_id']]);
            $fee = $fee_stmt->fetch();
            
            if ($_POST['action'] === 'verify' && $payment['status'] === 'pending') {
                // Mark verified and update fee ledger
                $pdo->prepare("UPDATE fee_payments SET status = 'verified' WHERE id = ?")->execute([$payment_id]);
                
                if ($fee) {
                    $new_paid = $fee['paid_amount'] + $payment['amount'];
                    $status = ($new_paid >= $fee['total_amount']) ? 'paid' : 'partial';
                    $pdo->prepare("UPDATE fees SET paid_amount = ?, status = ? WHERE id = ?")->execute([$new_paid, $status, $fee['id']]);
                }
                
                $pdo->commit();
                logAdminActivity($pdo, 'Verified Payment', 'fee_payments', $payment_id, "Amount: {$payment['amount']}");
                $success = "Payment verified successfully.";
                
            } elseif ($_POST['action'] === 'reject' && $payment['status'] === 'pending') {
                $pdo->prepare("UPDATE fee_payments SET status = 'failed' WHERE id = ?")->execute([$payment_id]);
                $pdo->commit();
                $success = "Payment rejected.";
                
            } elseif ($_POST['action'] === 'refund' && $payment['status'] === 'verified') {
                // Refund and update ledger
                $pdo->prepare("UPDATE fee_payments SET status = 'refunded' WHERE id = ?")->execute([$payment_id]);
                
                if ($fee) {
                    $new_paid = max(0, $fee['paid_amount'] - $payment['amount']);
                    $status = ($new_paid >= $fee['total_amount']) ? 'paid' : (($new_paid > 0) ? 'partial' : 'pending');
                    $pdo->prepare("UPDATE fees SET paid_amount = ?, status = ? WHERE id = ?")->execute([$new_paid, $status, $fee['id']]);
                }
                
                $pdo->commit();
                logAdminActivity($pdo, 'Refunded Payment', 'fee_payments', $payment_id, "Amount: {$payment['amount']}");
                $success = "Payment refunded successfully.";
            } else {
                $pdo->rollBack();
                $error = "Invalid action for current payment status.";
            }
        } else {
            $pdo->rollBack();
            $error = "Payment record not found.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch all payments
$stmt = $pdo->query("
    SELECT fp.*, s.first_name, s.last_name, s.enrollment_no, f.fee_category
    FROM fee_payments fp 
    JOIN students s ON fp.student_id = s.id 
    JOIN fees f ON fp.fee_id = f.id
    ORDER BY fp.payment_date DESC
");
$payments = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Payment Transactions</h2>
        <p class="text-muted">Review, verify, and refund student payments.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Student</th>
                        <th>Fee Category</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Ref/Txn No</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($payments): ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= date('M j, Y H:i', strtotime($p['payment_date'])) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($p['enrollment_no']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($p['fee_category']) ?></td>
                                <td class="fw-bold">₹<?=  number_format($p['amount'], 2) ?></td>
                                <td><?= htmlspecialchars($p['payment_method']) ?></td>
                                <td><?= htmlspecialchars($p['transaction_ref']) ?: '<span class="text-muted">N/A</span>' ?></td>
                                <td>
                                    <?php
                                        $badge = 'bg-secondary';
                                        if ($p['status'] == 'verified') $badge = 'bg-success';
                                        if ($p['status'] == 'pending') $badge = 'bg-warning text-dark';
                                        if ($p['status'] == 'failed') $badge = 'bg-danger';
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= ucfirst($p['status']) ?></span>
                                </td>
                                <td>
                                    <?php if ($p['status'] === 'pending'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="action" value="verify">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Verify</button>
                                        </form>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this payment?');">Reject</button>
                                        </form>
                                    <?php elseif ($p['status'] === 'verified'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="action" value="refund">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Refund this payment? The ledger will be updated.');">Issue Refund</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No transactions found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
