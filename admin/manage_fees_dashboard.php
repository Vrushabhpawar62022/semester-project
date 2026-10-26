<?php
// admin/manage_fees_dashboard.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

// Calculate metrics
// 1. Total Fees Assessed
$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM fees");
$totalAssessed = $stmt->fetch()['total'] ?? 0;

// 2. Total Verified Fees Collected
$stmt = $pdo->query("SELECT SUM(amount) as total FROM fee_payments WHERE status = 'verified'");
$totalCollected = $stmt->fetch()['total'] ?? 0;

// 3. Outstanding Fee Balance
$outstandingBalance = max(0, $totalAssessed - $totalCollected);

// 4. Students with Pending Fees
$stmt = $pdo->query("SELECT COUNT(DISTINCT student_id) as total FROM fees WHERE status IN ('pending', 'partial')");
$studentsPending = $stmt->fetch()['total'] ?? 0;

// 5. Overdue Installments (fees past due date)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM fees WHERE due_date < CURDATE() AND status != 'paid'");
$overdueInstallments = $stmt->fetch()['total'] ?? 0;

// 6. Verified Collections This Month
$stmt = $pdo->query("SELECT SUM(amount) as total FROM fee_payments WHERE status = 'verified' AND MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
$collectionsThisMonth = $stmt->fetch()['total'] ?? 0;

// 7. Pending Online Payments
$stmt = $pdo->query("SELECT COUNT(*) as total FROM fee_payments WHERE status = 'pending'");
$pendingPayments = $stmt->fetch()['total'] ?? 0;

// 8. Refunds and Reversals
$stmt = $pdo->query("SELECT SUM(amount) as total FROM fee_payments WHERE status = 'refunded'");
$refunds = $stmt->fetch()['total'] ?? 0;

// 9. Scholarship stats
$stmt = $pdo->query("SELECT COUNT(*) as total FROM scholarships WHERE status = 'active'");
$activeScholarships = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM fee_discounts WHERE status IN ('submitted', 'under_review')");
$pendingApps = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT SUM(amount_applied) as total FROM fee_discounts WHERE status = 'approved'");
$totalConcessions = $stmt->fetch()['total'] ?? 0;

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Manage Fees Dashboard</h2>
        <p class="text-muted">Comprehensive financial overview and fee management.</p>
    </div>
    <div class="col-auto">
        <a href="/admin/fees.php" class="btn btn-primary"><i class="bi bi-person-lines-fill"></i> View Student Fees</a>
        <a href="/admin/fee_structures.php" class="btn btn-outline-success"><i class="bi bi-gear-fill"></i> Fee Structures</a>
        <a href="/admin/fee_payments.php" class="btn btn-outline-info"><i class="bi bi-cash-stack"></i> Payment Transactions</a>
        <a href="/admin/scholarships.php" class="btn btn-outline-warning"><i class="bi bi-award"></i> Scholarships</a>
        <a href="/admin/scholarship_applications.php" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text"></i> Concession Apps</a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-primary border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Fees Assessed</h6>
                <h3 class="fw-bold mb-0">₹<?=  number_format($totalAssessed, 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-success border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Verified Collected</h6>
                <h3 class="fw-bold text-success mb-0">₹<?=  number_format($totalCollected, 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-danger border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Outstanding Balance</h6>
                <h3 class="fw-bold text-danger mb-0">₹<?=  number_format($outstandingBalance, 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-info border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Collections This Month</h6>
                <h3 class="fw-bold text-info mb-0">₹<?=  number_format($collectionsThisMonth, 2) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h1 class="display-5 fw-bold text-warning mb-0"><?= $studentsPending ?></h1>
                <p class="text-muted mb-0">Students with Pending Fees</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h1 class="display-5 fw-bold text-danger mb-0"><?= $overdueInstallments ?></h1>
                <p class="text-muted mb-0">Overdue Installments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h1 class="display-5 fw-bold text-secondary mb-0"><?= $pendingPayments ?></h1>
                <p class="text-muted mb-0">Pending Online Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h3 class="fw-bold text-dark mb-0 mt-2">₹<?=  number_format($refunds, 2) ?></h3>
                <p class="text-muted mt-2 mb-0">Refunds & Reversals</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h1 class="display-5 fw-bold text-primary mb-0"><?= $activeScholarships ?></h1>
                <p class="text-muted mb-0">Active Scholarship Programs</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h1 class="display-5 fw-bold text-warning mb-0"><?= $pendingApps ?></h1>
                <p class="text-muted mb-0">Applications Pending Review</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100 bg-light border-0">
            <div class="card-body text-center">
                <h3 class="fw-bold text-success mb-0 mt-2">₹<?=  number_format($totalConcessions, 2) ?></h3>
                <p class="text-muted mt-2 mb-0">Total Approved Concessions</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Verified Transactions</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Txn Ref</th>
                                <th>Student</th>
                                <th>Method</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("
                                SELECT p.*, s.first_name, s.last_name, s.enrollment_no 
                                FROM fee_payments p 
                                JOIN students s ON p.student_id = s.id 
                                WHERE p.status = 'verified' 
                                ORDER BY p.payment_date DESC LIMIT 5
                            ");
                            $transactions = $stmt->fetchAll();
                            
                            if ($transactions): 
                                foreach ($transactions as $txn): ?>
                                <tr>
                                    <td><?= htmlspecialchars($txn['transaction_ref'] ?: 'MANUAL-'.$txn['id']) ?></td>
                                    <td><?= htmlspecialchars($txn['first_name'] . ' ' . $txn['last_name']) ?> <br><small class="text-muted"><?= htmlspecialchars($txn['enrollment_no']) ?></small></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($txn['payment_method']) ?></span></td>
                                    <td class="text-success fw-bold">₹<?=  number_format($txn['amount'], 2) ?></td>
                                    <td><?= date('M j, Y H:i', strtotime($txn['payment_date'])) ?></td>
                                </tr>
                                <?php endforeach;
                            else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No verified transactions yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
