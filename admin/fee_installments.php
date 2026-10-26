<?php
// admin/fee_installments.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

if (!isset($_GET['fee_id'])) {
    header("Location: /admin/fees.php");
    exit;
}

$fee_id = (int)$_GET['fee_id'];
$success = '';
$error = '';

$stmt = $pdo->prepare("
    SELECT f.*, s.first_name, s.last_name, s.enrollment_no 
    FROM fees f 
    JOIN students s ON f.student_id = s.id 
    WHERE f.id = ?
");
$stmt->execute([$fee_id]);
$fee = $stmt->fetch();

if (!$fee) {
    die("Fee record not found.");
}

$adjusted_amount = $fee['total_amount'] - ($fee['discount_amount'] ?? 0);
$balance = $adjusted_amount - $fee['paid_amount'];

// Check existing installments
$stmt = $pdo->prepare("SELECT * FROM fee_installments WHERE fee_id = ? ORDER BY installment_number ASC");
$stmt->execute([$fee_id]);
$installments = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_plan' && empty($installments) && $balance > 0) {
        $installment_count = (int)$_POST['installment_count'];
        $amounts = $_POST['amounts']; // array
        $due_dates = $_POST['due_dates']; // array
        
        $total_plan = 0;
        foreach ($amounts as $amt) $total_plan += (float)$amt;
        
        // Validate total exactly equals balance (to 2 decimals)
        if (abs($total_plan - $balance) > 0.01) {
            $error = "Installment total ($total_plan) does not match outstanding balance ($balance).";
        } else {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare("INSERT INTO fee_installments (fee_id, installment_number, amount, due_date) VALUES (?, ?, ?, ?)");
                for ($i = 0; $i < $installment_count; $i++) {
                    $insert->execute([$fee_id, $i + 1, (float)$amounts[$i], $due_dates[$i]]);
                }
                $pdo->commit();
                logAdminActivity($pdo, 'Created Installment Plan', 'fees', $fee_id, "Installments: $installment_count");
                $success = "Installment plan created successfully.";
                
                // Refresh installments
                $stmt->execute([$fee_id]);
                $installments = $stmt->fetchAll();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to create plan: " . $e->getMessage();
            }
        }
    }
}

// Calculate dynamic statuses
$remaining_paid = $fee['paid_amount'];
foreach ($installments as &$inst) {
    if ($remaining_paid >= $inst['amount']) {
        $inst['paid'] = $inst['amount'];
        $remaining_paid -= $inst['amount'];
    } else {
        $inst['paid'] = max(0, $remaining_paid);
        $remaining_paid = 0;
    }
    
    $inst['balance'] = $inst['amount'] - $inst['paid'];
    
    // Status Logic
    if ($inst['balance'] <= 0) {
        $inst['status'] = 'paid';
    } elseif ($inst['paid'] > 0) {
        $inst['status'] = 'partially_paid';
    } elseif (strtotime($inst['due_date']) < strtotime(date('Y-m-d'))) {
        $inst['status'] = 'overdue';
    } elseif (strtotime($inst['due_date']) == strtotime(date('Y-m-d'))) {
        $inst['status'] = 'due';
    } else {
        $inst['status'] = 'upcoming';
    }
}
unset($inst);

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Installment Management</h2>
        <p class="text-muted">Manage installment plan for <strong><?= htmlspecialchars($fee['first_name'] . ' ' . $fee['last_name']) ?></strong> (<?= htmlspecialchars($fee['fee_category']) ?>)</p>
    </div>
    <div class="col-auto">
        <a href="/admin/fees.php" class="btn btn-secondary">Back to Fees</a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-primary border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Assessed</h6>
                <h4 class="fw-bold mb-0">₹<?=  number_format($fee['total_amount'], 2) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-warning border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Discount/Concession</h6>
                <h4 class="fw-bold text-warning mb-0">₹<?=  number_format($fee['discount_amount'] ?? 0, 2) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-success border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Paid</h6>
                <h4 class="fw-bold text-success mb-0">₹<?=  number_format($fee['paid_amount'], 2) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-0 border-start border-danger border-4">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Outstanding</h6>
                <h4 class="fw-bold text-danger mb-0">₹<?=  number_format($balance, 2) ?></h4>
            </div>
        </div>
    </div>
</div>

<?php if (empty($installments) && $balance > 0): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Create Installment Plan</h5>
        </div>
        <div class="card-body">
            <form method="post" id="planForm">
                <input type="hidden" name="action" value="create_plan">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Number of Installments</label>
                        <select class="form-select" id="installmentCount" name="installment_count" onchange="generateRows()">
                            <option value="2">2 Installments</option>
                            <option value="3">3 Installments</option>
                            <option value="4">4 Installments</option>
                            <option value="5">5 Installments</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table" id="installmentsTable">
                        <thead>
                            <tr>
                                <th>Installment #</th>
                                <th>Amount (₹)</th>
                                <th>Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Rows generated by JS -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th><span id="planTotal">0.00</span> / <?= $balance ?></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <button type="submit" class="btn btn-primary" id="savePlanBtn" disabled>Save Installment Plan</button>
            </form>
        </div>
    </div>
    <script>
        const balance = <?= $balance ?>;
        function generateRows() {
            const count = document.getElementById('installmentCount').value;
            const tbody = document.querySelector('#installmentsTable tbody');
            tbody.innerHTML = '';
            
            let baseAmount = Math.floor((balance / count) * 100) / 100;
            let remainder = Math.round((balance - (baseAmount * count)) * 100) / 100;
            
            for (let i = 0; i < count; i++) {
                let amt = baseAmount;
                if (i === count - 1) amt += remainder; // Add remainder to last installment
                
                // Add 30 days per installment for default date
                let d = new Date();
                d.setDate(d.getDate() + (30 * (i+1)));
                let dateStr = d.toISOString().split('T')[0];
                
                tbody.innerHTML += `
                    <tr>
                        <td>${i + 1}</td>
                        <td><input type="number" step="0.01" min="0.01" name="amounts[]" class="form-control amount-input" value="${amt.toFixed(2)}" onchange="updateTotal()" required></td>
                        <td><input type="date" name="due_dates[]" class="form-control" value="${dateStr}" required></td>
                    </tr>
                `;
            }
            updateTotal();
        }
        
        function updateTotal() {
            const inputs = document.querySelectorAll('.amount-input');
            let total = 0;
            inputs.forEach(inp => total += parseFloat(inp.value || 0));
            document.getElementById('planTotal').innerText = total.toFixed(2);
            
            document.getElementById('savePlanBtn').disabled = Math.abs(total - balance) > 0.01;
            
            if(Math.abs(total - balance) > 0.01) {
                document.getElementById('planTotal').classList.add('text-danger');
            } else {
                document.getElementById('planTotal').classList.remove('text-danger');
                document.getElementById('planTotal').classList.add('text-success');
            }
        }
        
        document.addEventListener('DOMContentLoaded', generateRows);
    </script>
<?php elseif (!empty($installments)): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Installment Schedule</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Installment Amount</th>
                            <th>Allocated Paid</th>
                            <th>Balance Remaining</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($installments as $inst): ?>
                            <?php
                                $badge = 'bg-secondary';
                                if ($inst['status'] == 'paid') $badge = 'bg-success';
                                if ($inst['status'] == 'partially_paid') $badge = 'bg-info text-dark';
                                if ($inst['status'] == 'due') $badge = 'bg-warning text-dark';
                                if ($inst['status'] == 'overdue') $badge = 'bg-danger';
                                if ($inst['status'] == 'upcoming') $badge = 'bg-primary';
                            ?>
                            <tr>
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
        <div class="card-footer bg-light text-muted small">
            Verified payments are automatically allocated sequentially to the earliest unpaid installment.
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-success">This fee assessment is fully paid. No installment plan required.</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
