<?php
// student/fees.php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole('student');

$studentId = getStudentId($_SESSION['user_id'], $pdo);

$stmt = $pdo->prepare("SELECT * FROM fees WHERE student_id = ? ORDER BY due_date DESC");
$stmt->execute([$studentId]);
$fees = $stmt->fetchAll();

// Fetch transactions
$txn_stmt = $pdo->prepare("
    SELECT fp.*, f.fee_category 
    FROM fee_payments fp 
    JOIN fees f ON fp.fee_id = f.id 
    WHERE fp.student_id = ? 
    ORDER BY fp.payment_date DESC
");
$txn_stmt->execute([$studentId]);
$transactions = $txn_stmt->fetchAll();

// Fetch scholarship applications
$app_stmt = $pdo->prepare("
    SELECT fd.*, s.name as scholarship_name, f.fee_category 
    FROM fee_discounts fd 
    JOIN scholarships s ON fd.scholarship_id = s.id 
    JOIN fees f ON fd.fee_id = f.id 
    WHERE fd.student_id = ?
    ORDER BY fd.created_at DESC
");
$app_stmt->execute([$studentId]);
$applications = $app_stmt->fetchAll();

// Fetch installments
$inst_stmt = $pdo->prepare("
    SELECT fi.*, f.fee_category, f.paid_amount as fee_paid_amount
    FROM fee_installments fi
    JOIN fees f ON fi.fee_id = f.id
    WHERE f.student_id = ?
    ORDER BY fi.due_date ASC
");
$inst_stmt->execute([$studentId]);
$raw_installments = $inst_stmt->fetchAll();

// Process installments logic
$installments_by_fee = [];
$fee_paid_tracker = [];
foreach ($raw_installments as $inst) {
    $fid = $inst['fee_id'];
    if (!isset($fee_paid_tracker[$fid])) {
        $fee_paid_tracker[$fid] = $inst['fee_paid_amount'];
    }
    
    if ($fee_paid_tracker[$fid] >= $inst['amount']) {
        $inst['paid'] = $inst['amount'];
        $fee_paid_tracker[$fid] -= $inst['amount'];
    } else {
        $inst['paid'] = max(0, $fee_paid_tracker[$fid]);
        $fee_paid_tracker[$fid] = 0;
    }
    
    $inst['balance'] = $inst['amount'] - $inst['paid'];
    if ($inst['balance'] <= 0) $inst['status'] = 'paid';
    elseif ($inst['paid'] > 0) $inst['status'] = 'partially_paid';
    elseif (strtotime($inst['due_date']) < strtotime(date('Y-m-d'))) $inst['status'] = 'overdue';
    elseif (strtotime($inst['due_date']) == strtotime(date('Y-m-d'))) $inst['status'] = 'due';
    else $inst['status'] = 'upcoming';
    
    $installments_by_fee[] = $inst;
}

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Fees & Payments</h2>
        <p class="text-muted">View your current fee status and payment history.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Total Assessed</th>
                                <th>Discount</th>
                                <th>Adjusted Fee</th>
                                <th>Paid Amount</th>
                                <th>Balance Due</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($fees): ?>
                                <?php foreach ($fees as $fee): ?>
                                    <?php 
                                        $adjusted_amount = $fee['total_amount'] - $fee['discount_amount'];
                                        $balance = $adjusted_amount - $fee['paid_amount'];
                                        $badgeClass = 'bg-warning text-dark';
                                        if ($fee['status'] === 'paid') $badgeClass = 'bg-success';
                                        elseif ($fee['status'] === 'overpaid') $badgeClass = 'bg-info text-dark';
                                        elseif ($fee['status'] === 'pending') $badgeClass = 'bg-danger';
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fee['fee_category']) ?></td>
                                        <td>₹<?=  number_format($fee['total_amount'], 2) ?></td>
                                        <td class="text-success"><?= $fee['discount_amount'] > 0 ? '-₹' . number_format($fee['discount_amount'], 2) : '-' ?></td>
                                        <td class="fw-bold">₹<?=  number_format($adjusted_amount, 2) ?></td>
                                        <td>₹<?=  number_format($fee['paid_amount'], 2) ?></td>
                                        <td class="<?= $balance > 0 ? 'text-danger fw-bold' : ($balance < 0 ? 'text-info fw-bold' : 'text-success') ?>">
                                            ₹<?=  number_format(abs($balance), 2) ?><?= $balance < 0 ? ' (Credit)' : '' ?>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($fee['due_date'])) ?></td>
                                        <td><span class="badge <?= $badgeClass ?>"><?= ucfirst($fee['status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No fee records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white text-muted small">
                * Note: Fee statuses are updated administratively. Please contact admin if you spot any discrepancies.
            </div>
        </div>
        </div>
    </div>
</div>

<?php if (!empty($applications)): ?>
<div class="row mt-4">
    <div class="col-md-12">
        <h4 class="mb-3">Scholarships & Concessions</h4>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date Applied</th>
                                <th>Scholarship Program</th>
                                <th>Fee Assessment</th>
                                <th>Amount Applied</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                                <?php
                                    $badge = 'bg-secondary';
                                    if ($app['status'] == 'approved') $badge = 'bg-success';
                                    if ($app['status'] == 'rejected') $badge = 'bg-danger';
                                    if ($app['status'] == 'submitted' || $app['status'] == 'under_review') $badge = 'bg-warning text-dark';
                                ?>
                                <tr>
                                    <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($app['scholarship_name']) ?></td>
                                    <td><?= htmlspecialchars($app['fee_category']) ?></td>
                                    <td class="fw-bold text-success">
                                        <?= $app['amount_applied'] > 0 ? '₹' . number_format($app['amount_applied'], 2) : '-' ?>
                                    </td>
                                    <td><span class="badge <?= $badge ?>"><?= ucfirst(str_replace('_', ' ', $app['status'])) ?></span></td>
                                    <td><?= htmlspecialchars($app['rejection_reason'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($installments_by_fee)): ?>
<div class="row mt-4">
    <div class="col-md-12">
        <h4 class="mb-3">Your Installment Plans</h4>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Fee Category</th>
                                <th>Inst #</th>
                                <th>Amount Due</th>
                                <th>Amount Paid</th>
                                <th>Balance Remaining</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($installments_by_fee as $inst): ?>
                                <?php
                                    $badge = 'bg-secondary';
                                    if ($inst['status'] == 'paid') $badge = 'bg-success';
                                    if ($inst['status'] == 'partially_paid') $badge = 'bg-info text-dark';
                                    if ($inst['status'] == 'due') $badge = 'bg-warning text-dark';
                                    if ($inst['status'] == 'overdue') $badge = 'bg-danger';
                                    if ($inst['status'] == 'upcoming') $badge = 'bg-primary';
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($inst['fee_category']) ?></td>
                                    <td><?= $inst['installment_number'] ?></td>
                                    <td class="fw-bold">₹<?=  number_format($inst['amount'], 2) ?></td>
                                    <td class="text-success">₹<?=  number_format($inst['paid'], 2) ?></td>
                                    <td class="text-danger fw-bold">₹<?=  number_format($inst['balance'], 2) ?></td>
                                    <td><?= date('M j, Y', strtotime($inst['due_date'])) ?></td>
                                    <td><span class="badge <?= $badge ?>"><?= ucfirst(str_replace('_', ' ', $inst['status'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row mt-4">
    <div class="col-md-12">
        <h4 class="mb-3">Transaction History</h4>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Ref No.</th>
                                <th>Status</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($transactions): ?>
                                <?php foreach ($transactions as $txn): ?>
                                    <?php 
                                        $badge = 'bg-secondary';
                                        if ($txn['status'] == 'verified') $badge = 'bg-success';
                                        if ($txn['status'] == 'pending') $badge = 'bg-warning text-dark';
                                        if ($txn['status'] == 'failed') $badge = 'bg-danger';
                                    ?>
                                    <tr>
                                        <td><?= date('M j, Y H:i', strtotime($txn['payment_date'])) ?></td>
                                        <td><?= htmlspecialchars($txn['fee_category']) ?></td>
                                        <td class="fw-bold">₹<?=  number_format($txn['amount'], 2) ?></td>
                                        <td><?= htmlspecialchars($txn['payment_method']) ?></td>
                                        <td><?= htmlspecialchars($txn['transaction_ref']) ?: '-' ?></td>
                                        <td><span class="badge <?= $badge ?>"><?= ucfirst($txn['status']) ?></span></td>
                                        <td>
                                            <?php if ($txn['status'] === 'verified'): ?>
                                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="alert('Receipt generation module pending.'); return false;"><i class="bi bi-download"></i> Receipt</a>
                                            <?php else: ?>
                                                <span class="text-muted small">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No transactions found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
