<?php
// admin/scholarship_applications.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $app_id = (int)$_POST['app_id'];
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT fd.*, f.total_amount, f.discount_amount, f.paid_amount, s.discount_type, s.discount_value, s.max_limit, s.status as sch_status 
                                FROM fee_discounts fd 
                                JOIN fees f ON fd.fee_id = f.id 
                                JOIN scholarships s ON fd.scholarship_id = s.id 
                                WHERE fd.id = ? FOR UPDATE");
        $stmt->execute([$app_id]);
        $app = $stmt->fetch();
        
        if (!$app) {
            throw new Exception("Application not found.");
        }
        
        if ($_POST['action'] === 'approve' && $app['status'] !== 'approved') {
            if ($app['sch_status'] !== 'active') {
                throw new Exception("Cannot approve: Scholarship program is currently inactive.");
            }
            
            // Calculate discount amount
            $eligible_fee = $app['total_amount'] - $app['discount_amount']; // Remaining undiscounted fee
            
            if ($app['discount_type'] === 'fixed') {
                $calc_discount = $app['discount_value'];
            } else { // percent
                $calc_discount = $app['total_amount'] * ($app['discount_value'] / 100);
                if ($app['max_limit'] && $calc_discount > $app['max_limit']) {
                    $calc_discount = $app['max_limit'];
                }
            }
            
            // Cannot exceed the eligible fee amount
            if ($calc_discount > $eligible_fee) {
                $calc_discount = $eligible_fee;
            }
            
            if ($calc_discount <= 0) {
                throw new Exception("Calculated discount is zero or negative. Application invalid.");
            }
            
            // Update the fee discount record
            $updateApp = $pdo->prepare("UPDATE fee_discounts SET status = 'approved', amount_applied = ?, approved_by = ? WHERE id = ?");
            $updateApp->execute([$calc_discount, $_SESSION['user_id'], $app_id]);
            
            // Update the fees table
            $new_discount_total = $app['discount_amount'] + $calc_discount;
            $adjusted_amount = $app['total_amount'] - $new_discount_total;
            $new_balance = $adjusted_amount - $app['paid_amount'];
            
            $new_status = 'pending';
            if ($new_balance <= 0 && $app['paid_amount'] > 0) {
                $new_status = ($new_balance < 0) ? 'overpaid' : 'paid';
            } elseif ($app['paid_amount'] > 0) {
                $new_status = 'partial';
            }
            
            $updateFee = $pdo->prepare("UPDATE fees SET discount_amount = ?, status = ? WHERE id = ?");
            $updateFee->execute([$new_discount_total, $new_status, $app['fee_id']]);
            
            $pdo->commit();
            logAdminActivity($pdo, 'Approved Scholarship', 'fee_discounts', $app_id, "Applied $" . $calc_discount);
            $success = "Application approved and discount applied successfully.";
            
        } elseif ($_POST['action'] === 'reject' && $app['status'] !== 'approved') {
            $reason = trim($_POST['rejection_reason']);
            if (empty($reason)) {
                throw new Exception("Rejection reason is required.");
            }
            
            $updateApp = $pdo->prepare("UPDATE fee_discounts SET status = 'rejected', rejection_reason = ?, approved_by = ? WHERE id = ?");
            $updateApp->execute([$reason, $_SESSION['user_id'], $app_id]);
            
            $pdo->commit();
            $success = "Application rejected.";
        } else {
            $pdo->rollBack();
            $error = "Invalid action or application already processed.";
        }
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Fetch all applications
$stmt = $pdo->query("
    SELECT fd.*, s.name as scholarship_name, s.category, st.first_name, st.last_name, st.enrollment_no, f.fee_category, f.total_amount, f.discount_amount, f.paid_amount 
    FROM fee_discounts fd 
    JOIN scholarships s ON fd.scholarship_id = s.id 
    JOIN students st ON fd.student_id = st.id 
    JOIN fees f ON fd.fee_id = f.id
    ORDER BY fd.created_at DESC
");
$applications = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Scholarship Applications</h2>
        <p class="text-muted">Review, approve, or reject student scholarship and concession applications.</p>
    </div>
    <div class="col-auto">
        <a href="scholarship_apply.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Create Manual Application</a>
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
                        <th>Scholarship Program</th>
                        <th>Fee Assessment</th>
                        <th>Applied Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($applications): ?>
                        <?php foreach ($applications as $app): ?>
                            <?php
                                $badge = 'bg-secondary';
                                if ($app['status'] == 'approved') $badge = 'bg-success';
                                if ($app['status'] == 'rejected') $badge = 'bg-danger';
                                if ($app['status'] == 'submitted' || $app['status'] == 'under_review') $badge = 'bg-warning text-dark';
                                
                                $adjusted = $app['total_amount'] - $app['discount_amount'];
                            ?>
                            <tr>
                                <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($app['enrollment_no']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($app['scholarship_name']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($app['category']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($app['fee_category']) ?><br>
                                    <small class="text-muted">Orig: ₹<?=  number_format($app['total_amount'], 2) ?> | Adj: ₹<?=  number_format($adjusted, 2) ?></small>
                                </td>
                                <td class="fw-bold text-success">
                                    <?= $app['amount_applied'] > 0 ? '₹' . number_format($app['amount_applied'], 2) : '-' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $badge ?>"><?= ucfirst(str_replace('_', ' ', $app['status'])) ?></span>
                                    <?php if ($app['status'] === 'rejected' && $app['rejection_reason']): ?>
                                        <i class="bi bi-info-circle ms-1" title="<?= htmlspecialchars($app['rejection_reason']) ?>"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($app['status'] === 'submitted' || $app['status'] === 'under_review' || $app['status'] === 'draft'): ?>
                                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#approveModal<?= $app['id'] ?>">Approve</button>
                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $app['id'] ?>">Reject</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            
                            <!-- Approve Modal -->
                            <div class="modal fade" id="approveModal<?= $app['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="post" class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Approve Application</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                            <p>Are you sure you want to approve this application for <strong><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></strong>?</p>
                                            <p>The system will automatically calculate the eligible discount and apply it to the student's fee assessment ledger.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success">Confirm Approval</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <!-- Reject Modal -->
                            <div class="modal fade" id="rejectModal<?= $app['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="post" class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Reject Application</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Reason for Rejection</label>
                                                <textarea name="rejection_reason" class="form-control" rows="3" required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger">Reject Application</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No applications found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
