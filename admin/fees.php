<?php
// admin/fees.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'record_payment') {
        $fee_id = (int)$_POST['fee_id'];
        $amount = (float)$_POST['amount'];
        $payment_method = trim($_POST['payment_method']);
        $transaction_ref = trim($_POST['transaction_ref']);
        $verification_status = $_POST['verification_status'] === 'verified' ? 'verified' : 'pending';
        
        if ($amount <= 0) {
            $error = "Payment amount must be greater than zero.";
        } else {
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("SELECT student_id, total_amount, paid_amount FROM fees WHERE id = ? FOR UPDATE");
                $stmt->execute([$fee_id]);
                $fee = $stmt->fetch();
                
                if ($fee) {
                    $adjusted = $fee['total_amount'] - ($fee['discount_amount'] ?? 0);
                    $balance = $adjusted - $fee['paid_amount'];
                    if ($amount > $balance) {
                        throw new Exception("Amount exceeds outstanding balance.");
                    }
                    
                    // Insert transaction
                    $insert_txn = $pdo->prepare("INSERT INTO fee_payments (fee_id, student_id, amount, payment_method, transaction_ref, status, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $insert_txn->execute([$fee_id, $fee['student_id'], $amount, $payment_method, $transaction_ref, $verification_status, $_SESSION['user_id']]);
                    $txn_id = $pdo->lastInsertId();
                    
                    // Recalculate ledger if verified
                    if ($verification_status === 'verified') {
                        $new_paid = $fee['paid_amount'] + $amount;
                        
                        $status = 'pending';
                        if ($new_paid >= $adjusted) $status = ($new_paid > $adjusted) ? 'overpaid' : 'paid';
                        elseif ($new_paid > 0) $status = 'partial';
                        
                        $update = $pdo->prepare("UPDATE fees SET paid_amount = ?, status = ? WHERE id = ?");
                        $update->execute([$new_paid, $status, $fee_id]);
                    }
                    
                    $pdo->commit();
                    logAdminActivity($pdo, 'Recorded Fee Payment', 'fee_payments', $txn_id, "Amount: ₹$amount, Status: $verification_status");
                    $success = "Payment transaction recorded successfully.";
                } else {
                    $pdo->rollBack();
                    $error = "Fee record not found.";
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = $e->getMessage() ?: "Failed to record payment transaction.";
            }
        }
    } elseif ($_POST['action'] === 'assign_fee') {
        $student_id = (int)$_POST['student_id'];
        $fee_structure_id = (int)$_POST['fee_structure_id'];
        
        // Prevent duplicate assessment
        $check = $pdo->prepare("SELECT id FROM fees WHERE student_id = ? AND fee_structure_id = ?");
        $check->execute([$student_id, $fee_structure_id]);
        if ($check->fetch()) {
            $error = "Error: This fee structure is already assigned to the selected student.";
        } else {
            // Get structure details
            $fs = $pdo->prepare("SELECT fee_component, amount, due_date FROM fee_structures WHERE id = ? AND status = 'active'");
            $fs->execute([$fee_structure_id]);
            $fs_data = $fs->fetch();
            
            if ($fs_data) {
                try {
                    $insert = $pdo->prepare("INSERT INTO fees (student_id, fee_structure_id, total_amount, paid_amount, due_date, status, fee_category) VALUES (?, ?, ?, 0.00, ?, 'pending', ?)");
                    $insert->execute([$student_id, $fee_structure_id, $fs_data['amount'], $fs_data['due_date'], $fs_data['fee_component']]);
                    
                    $newFeeId = $pdo->lastInsertId();
                    logAdminActivity($pdo, 'Assigned Student Fee', 'fees', $newFeeId, "Student ID: $student_id, Amount: {$fs_data['amount']}");
                    
                    // Add notification
                    $pdo->prepare("INSERT INTO notifications (user_id, category, title, message) VALUES ((SELECT user_id FROM students WHERE id = ?), 'Fee', 'New Fee Assessed', 'A new fee of $ {$fs_data['amount']} has been assessed to your account.')")->execute([$student_id]);
                    
                    $success = "Fee successfully assigned to student.";
                } catch (Exception $e) {
                    $error = "Database error while assigning fee.";
                }
            } else {
                $error = "Invalid or inactive fee structure selected.";
            }
        }
    }
}

// Fetch all students and active fee structures for the assignment form
$students = $pdo->query("SELECT id, first_name, last_name, enrollment_no FROM students ORDER BY first_name ASC")->fetchAll();
$active_structures = $pdo->query("SELECT fs.id, fs.fee_component, fs.amount, fs.academic_year, c.name as course_name FROM fee_structures fs JOIN courses c ON fs.course_id = c.id WHERE fs.status = 'active' ORDER BY fs.academic_year DESC, c.name ASC")->fetchAll();

$stmt = $pdo->query("
    SELECT f.*, s.enrollment_no, s.first_name, s.last_name 
    FROM fees f 
    JOIN students s ON f.student_id = s.id 
    ORDER BY f.due_date ASC
");
$fees = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Fee Management</h2>
        <p class="text-muted">Manage student fee assessments and record payments.</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignFeeModal">
            <i class="bi bi-person-plus-fill"></i> Assign Fee to Student
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">All Student Fees</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Category</th>
                                <th>Total</th>
                                <th>Discount</th>
                                <th>Paid</th>
                                <th>Balance Due</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($fees): ?>
                                <?php foreach ($fees as $fee): ?>
                                    <?php 
                                        $adjusted = $fee['total_amount'] - ($fee['discount_amount'] ?? 0);
                                        $balance = $adjusted - $fee['paid_amount'];
                                        $badgeClass = 'bg-warning text-dark';
                                        if ($fee['status'] === 'paid') $badgeClass = 'bg-success';
                                        elseif ($fee['status'] === 'overpaid') $badgeClass = 'bg-info text-dark';
                                        elseif ($fee['status'] === 'pending') $badgeClass = 'bg-danger';
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($fee['first_name'] . ' ' . $fee['last_name']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($fee['enrollment_no']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($fee['fee_category']) ?></td>
                                        <td>₹<?=  number_format($fee['total_amount'], 2) ?></td>
                                        <td class="text-success"><?= ($fee['discount_amount'] > 0) ? '-₹' . number_format($fee['discount_amount'], 2) : '-' ?></td>
                                        <td>₹<?=  number_format($fee['paid_amount'], 2) ?></td>
                                        <td class="fw-bold <?= $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-info' : 'text-success') ?>">
                                            ₹<?=  number_format(abs($balance), 2) ?><?= $balance < 0 ? ' (Cr)' : '' ?>
                                        </td>
                                        <td><span class="badge <?= $badgeClass ?>"><?= ucfirst($fee['status']) ?></span></td>
                                        <td>
                                            <?php if ($balance > 0): ?>
                                                <button type="button" class="btn btn-sm btn-outline-success mb-1" data-bs-toggle="modal" data-bs-target="#payModal<?= $fee['id'] ?>">
                                                    Record Payment
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-success mb-1" disabled><i class="bi bi-check-circle"></i> Cleared</button>
                                            <?php endif; ?>
                                            <a href="/admin/fee_installments.php?fee_id=<?= $fee['id'] ?>" class="btn btn-sm btn-outline-primary mb-1">Installments</a>
                                        </td>
                                    </tr>
                                    
                                    <!-- Modal -->
                                    <div class="modal fade" id="payModal<?= $fee['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <form method="post" class="modal-content">
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title">Record Manual Payment</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="record_payment">
                                                    <input type="hidden" name="fee_id" value="<?= $fee['id'] ?>">
                                                    <p><strong>Student:</strong> <?= htmlspecialchars($fee['first_name']) ?> (<?= htmlspecialchars($fee['enrollment_no']) ?>)</p>
                                                    <p><strong>Current Balance Due:</strong> <span class="text-danger fw-bold">₹<?=  number_format($balance, 2) ?></span></p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Payment Amount (₹)</label>
                                                        <input type="number" step="0.01" min="0.01" max="<?= $balance ?>" name="amount" class="form-control" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Payment Method</label>
                                                        <select name="payment_method" class="form-select" required>
                                                            <option value="Cash">Cash</option>
                                                            <option value="Bank Transfer">Bank Transfer</option>
                                                            <option value="UPI">UPI</option>
                                                            <option value="Cheque">Cheque</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Transaction/Reference Number</label>
                                                        <input type="text" name="transaction_ref" class="form-control" placeholder="Optional for cash">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Verification Status</label>
                                                        <select name="verification_status" class="form-select" required>
                                                            <option value="verified">Verified (Funds Confirmed)</option>
                                                            <option value="pending">Pending (Awaiting Confirmation)</option>
                                                        </select>
                                                    </div>
                                                    <small class="text-muted">A verified payment will immediately deduct the outstanding balance.</small>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success">Save Payment Record</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">No fee records found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Assign Fee Modal -->
<div class="modal fade" id="assignFeeModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">Assign Fee to Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="assign_fee">
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Select Student</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">Choose a student...</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?> (<?= htmlspecialchars($st['enrollment_no']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Select Active Fee Structure</label>
                    <select name="fee_structure_id" class="form-select" required>
                        <option value="">Choose a fee structure...</option>
                        <?php foreach ($active_structures as $fs): ?>
                            <option value="<?= $fs['id'] ?>">
                                <?= htmlspecialchars($fs['academic_year'] . ' - ' . $fs['course_name'] . ' - ' . $fs['fee_component']) ?> (₹<?=  number_format($fs['amount'], 2) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted mt-1 d-block">Only active fee structures are available for assignment.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Assign Fee</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
