<?php
// admin/scholarship_apply.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    $student_id = (int)$_POST['student_id'];
    $fee_id = (int)$_POST['fee_id'];
    $scholarship_id = (int)$_POST['scholarship_id'];
    
    // Verify fee belongs to student
    $stmt = $pdo->prepare("SELECT * FROM fees WHERE id = ? AND student_id = ?");
    $stmt->execute([$fee_id, $student_id]);
    if (!$stmt->fetch()) {
        $error = "Invalid fee selection for this student.";
    } else {
        try {
            $pdo->prepare("INSERT INTO fee_discounts (fee_id, student_id, scholarship_id, status) VALUES (?, ?, ?, 'submitted')")->execute([$fee_id, $student_id, $scholarship_id]);
            $success = "Application created and submitted for review.";
            logAdminActivity($pdo, 'Created Scholarship App', 'fee_discounts', $pdo->lastInsertId(), "Fee ID: $fee_id");
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Integrity constraint violation (unique key)
                $error = "This student already has an application for this scholarship against this fee.";
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch lists for the form
$students = $pdo->query("SELECT id, first_name, last_name, enrollment_no FROM students ORDER BY first_name ASC")->fetchAll();
$scholarships = $pdo->query("SELECT * FROM scholarships WHERE status = 'active'")->fetchAll();

// Fetch fees dynamically via JS/AJAX ideally, but here we can just load all unpaid fees and filter in JS
$fees = $pdo->query("SELECT f.id, f.student_id, f.fee_category, f.total_amount, f.discount_amount FROM fees f WHERE f.status != 'paid'")->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>Manual Scholarship Application</h2>
        <p class="text-muted">Create a scholarship or concession application on behalf of a student.</p>
    </div>
    <div class="col-auto">
        <a href="scholarship_applications.php" class="btn btn-secondary">Back to Applications</a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm max-w-lg mx-auto">
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="action" value="apply">
            
            <div class="mb-3">
                <label class="form-label">Select Student</label>
                <select name="student_id" id="studentSelect" class="form-select" required onchange="filterFees()">
                    <option value="">-- Choose Student --</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['enrollment_no'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Select Fee Assessment</label>
                <select name="fee_id" id="feeSelect" class="form-select" required disabled>
                    <option value="">-- Choose Fee --</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Select Scholarship/Concession</label>
                <select name="scholarship_id" class="form-select" required>
                    <option value="">-- Choose Program --</option>
                    <?php foreach ($scholarships as $sch): ?>
                        <option value="<?= $sch['id'] ?>">
                            <?= htmlspecialchars($sch['name']) ?> 
                            (<?= $sch['discount_type'] === 'fixed' ? '₹' . $sch['discount_value'] : $sch['discount_value'] . '%' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary w-100">Submit Application</button>
        </form>
    </div>
</div>

<script>
const feesData = <?= json_encode($fees) ?>;

function filterFees() {
    const studentId = document.getElementById('studentSelect').value;
    const feeSelect = document.getElementById('feeSelect');
    
    feeSelect.innerHTML = '<option value="">-- Choose Fee --</option>';
    
    if (!studentId) {
        feeSelect.disabled = true;
        return;
    }
    
    feeSelect.disabled = false;
    
    const studentFees = feesData.filter(f => f.student_id == studentId);
    if (studentFees.length === 0) {
        feeSelect.innerHTML = '<option value="">-- No unpaid fees found --</option>';
        feeSelect.disabled = true;
    } else {
        studentFees.forEach(f => {
            const adjusted = parseFloat(f.total_amount) - parseFloat(f.discount_amount);
            const opt = document.createElement('option');
            opt.value = f.id;
            opt.textContent = `${f.fee_category} (Orig: ₹${f.total_amount}, Adj: ₹${adjusted.toFixed(2)})`;
            feeSelect.appendChild(opt);
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
